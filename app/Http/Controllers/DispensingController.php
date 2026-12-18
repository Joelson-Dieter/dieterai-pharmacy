<?php

namespace App\Http\Controllers;

use App\Models\Dispensing;
use App\Models\DispensingItem;
use App\Models\InventoryBatch;
use App\Models\Medicine;
use App\Models\PatientCustomer;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DispensingController extends Controller
{
    /**
     * Display dispensing records.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));
        $status = $request->input('status');
        $paymentStatus = $request->input('payment_status');
        $type = $request->input('dispensing_type');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $query = Dispensing::query()
            ->with([
                'patientCustomer',
                'pharmacist',
                'prescription',
            ])
            ->withCount('items');

        $query->when($search, function ($q) use ($search) {
            $q->where(function ($sub) use ($search) {
                $sub->where('dispensing_number', 'like', "%{$search}%")
                    ->orWhere('receipt_number', 'like', "%{$search}%")
                    ->orWhereHas('patientCustomer', function ($patient) use ($search) {
                        $patient->where('first_name', 'like', "%{$search}%")
                            ->orWhere('middle_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        });

        $query->when($status, fn ($q) => $q->where('status', $status));
        $query->when($paymentStatus, fn ($q) => $q->where('payment_status', $paymentStatus));
        $query->when($type, fn ($q) => $q->where('dispensing_type', $type));
        $query->when($dateFrom, fn ($q) => $q->whereDate('dispensed_at', '>=', $dateFrom));
        $query->when($dateTo, fn ($q) => $q->whereDate('dispensed_at', '<=', $dateTo));

        $dispensings = $query
            ->latest('dispensed_at')
            ->paginate(15)
            ->withQueryString();

        $totalDispensings = Dispensing::count();

        $completedDispensings = Dispensing::where('status', 'completed')->count();

        $todayDispensings = Dispensing::whereDate('dispensed_at', Carbon::today())->count();

        $todaySales = Dispensing::where('status', 'completed')
            ->whereDate('dispensed_at', Carbon::today())
            ->sum('total_amount');

        $outstandingBalance = Dispensing::where('status', 'completed')
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->sum('balance_due');

        return view('dispensings.index', compact(
            'dispensings',
            'totalDispensings',
            'completedDispensings',
            'todayDispensings',
            'todaySales',
            'outstandingBalance',
            'search',
            'status',
            'paymentStatus',
            'type',
            'dateFrom',
            'dateTo'
        ));
    }

    /**
     * Show the dispensing form.
     *
     * OTC medicines must be active, non-prescription,
     * non-controlled and have eligible unexpired stock.
     *
     * Prescription medicines are loaded separately from
     * the selected approved prescription.
     */
    public function create(Request $request): View
    {
        $patients = PatientCustomer::query()
            ->where('is_active', true)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        /*
         * OTC medicine selector:
         * Only show medicines that can legally be dispensed
         * without a prescription and currently have eligible stock.
         */
        $medicines = Medicine::query()
            ->where('medicines.is_active', true)
            ->where('medicines.prescription_required', false)
            ->where('medicines.is_controlled', false)
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('inventory_batches')
                    ->whereColumn(
                        'inventory_batches.medicine_id',
                        'medicines.id'
                    )
                    ->where('inventory_batches.status', 'active')
                    ->whereDate(
                        'inventory_batches.expiry_date',
                        '>',
                        Carbon::today()
                    )
                    ->where('inventory_batches.available_quantity', '>', 0);
            })
            ->orderBy('medicines.name')
            ->get();

        $prescriptions = Prescription::query()
            ->where('status', 'approved')
            ->with('patientCustomer')
            ->latest('prescription_date')
            ->get();

        $selectedPrescription = null;

        if ($request->filled('prescription_id')) {
            $selectedPrescription = Prescription::query()
                ->where('status', 'approved')
                ->with([
                    'patientCustomer',
                    'items.medicine',
                ])
                ->findOrFail($request->integer('prescription_id'));

            foreach ($selectedPrescription->items as $item) {
                $alreadyDispensed = DispensingItem::query()
                    ->where('prescription_item_id', $item->id)
                    ->whereHas('dispensing', function ($query) {
                        $query->where('status', 'completed');
                    })
                    ->sum('quantity_dispensed');

                $item->remaining_quantity = max(
                    0,
                    round((float) $item->quantity - (float) $alreadyDispensed, 3)
                );
            }

            $selectedPrescription->setRelation(
                'items',
                $selectedPrescription->items
                    ->filter(fn ($item) => $item->remaining_quantity > 0)
                    ->values()
            );
        }

        return view('dispensings.create', compact(
            'patients',
            'medicines',
            'prescriptions',
            'selectedPrescription'
        ));
    }

    /**
     * Process dispensing and deduct inventory using FEFO.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_customer_id' => [
                'required',
                'exists:patients_customers,id',
            ],
            'prescription_id' => [
                'nullable',
                'exists:prescriptions,id',
            ],
            'dispensed_at' => [
                'required',
                'date',
            ],
            'payment_method' => [
                'nullable',
                'in:cash,mpesa,card,bank_transfer,insurance,credit',
            ],
            'amount_paid' => [
                'required',
                'numeric',
                'min:0',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'items' => [
                'required',
                'array',
                'min:1',
            ],
            'items.*.medicine_id' => [
                'required',
                'exists:medicines,id',
            ],
            'items.*.prescription_item_id' => [
                'nullable',
                'exists:prescription_items,id',
            ],
            'items.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999999',
            ],
            'items.*.discount_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'items.*.tax_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'items.*.dosage_instructions' => [
                'nullable',
                'string',
                'max:1000',
            ],
            'items.*.pharmacist_notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        /*
         * Prevent the same prescription item from being submitted
         * more than once in one dispensing request.
         */
        $prescriptionItemIds = collect($validated['items'])
            ->pluck('prescription_item_id')
            ->filter(fn ($id) => !empty($id))
            ->map(fn ($id) => (int) $id);

        if ($prescriptionItemIds->count() !== $prescriptionItemIds->unique()->count()) {
            throw ValidationException::withMessages([
                'items' => 'A prescription item cannot be added more than once to the same dispensing.',
            ]);
        }

        $dispensing = DB::transaction(function () use ($validated, $request) {
            $patient = PatientCustomer::query()
                ->where('is_active', true)
                ->lockForUpdate()
                ->findOrFail($validated['patient_customer_id']);

            $prescription = null;
            $prescriptionItems = collect();

            if (!empty($validated['prescription_id'])) {
                $prescription = Prescription::query()
                    ->lockForUpdate()
                    ->findOrFail($validated['prescription_id']);

                if ($prescription->status !== 'approved') {
                    throw ValidationException::withMessages([
                        'prescription_id' => 'Only approved prescriptions can be dispensed.',
                    ]);
                }

                if ((int) $prescription->patient_customer_id !== (int) $patient->id) {
                    throw ValidationException::withMessages([
                        'patient_customer_id' => 'The selected patient does not match the prescription.',
                    ]);
                }

                if (
                    $prescription->valid_until &&
                    $prescription->valid_until->lt(Carbon::today())
                ) {
                    throw ValidationException::withMessages([
                        'prescription_id' => 'This prescription has expired and cannot be dispensed.',
                    ]);
                }

                /*
                 * Lock all items belonging to this prescription.
                 * This protects remaining-quantity checks from concurrent dispensing.
                 */
                $prescriptionItems = PrescriptionItem::query()
                    ->where('prescription_id', $prescription->id)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');
            }

            $dispensing = Dispensing::create([
                'dispensing_number' => 'TMP-' . Str::upper(Str::random(12)),
                'receipt_number' => 'TMP-R-' . Str::upper(Str::random(12)),
                'patient_customer_id' => $patient->id,
                'prescription_id' => $prescription?->id,
                'dispensed_at' => $validated['dispensed_at'],
                'dispensing_type' => $prescription ? 'prescription' : 'otc',
                'status' => 'completed',
                'dispensed_by' => $request->user()->id,
                'subtotal' => 0,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'total_amount' => 0,
                'amount_paid' => 0,
                'balance_due' => 0,
                'payment_status' => 'unpaid',
                'payment_method' => $validated['payment_method'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);

            $dispensing->update([
                'dispensing_number' => 'DSP-' . str_pad($dispensing->id, 8, '0', STR_PAD_LEFT),
                'receipt_number' => 'RCT-' . str_pad($dispensing->id, 8, '0', STR_PAD_LEFT),
            ]);

            $subtotal = 0;
            $totalDiscount = 0;
            $totalTax = 0;
            $totalAmount = 0;
            $sortOrder = 0;

            foreach ($validated['items'] as $line) {
                $medicine = Medicine::query()
                    ->where('is_active', true)
                    ->findOrFail($line['medicine_id']);

                $quantity = round((float) $line['quantity'], 3);
                $discount = round((float) ($line['discount_amount'] ?? 0), 2);
                $tax = round((float) ($line['tax_amount'] ?? 0), 2);

                $prescriptionItem = null;

                if ($prescription) {
                    if (empty($line['prescription_item_id'])) {
                        throw ValidationException::withMessages([
                            'items' => "Select the prescription item for {$medicine->name}.",
                        ]);
                    }

                    $prescriptionItem = $prescriptionItems->get(
                        (int) $line['prescription_item_id']
                    );

                    if (
                        !$prescriptionItem ||
                        (int) $prescriptionItem->medicine_id !== (int) $medicine->id
                    ) {
                        throw ValidationException::withMessages([
                            'items' => "The selected prescription item does not match {$medicine->name}.",
                        ]);
                    }

                    $previouslyDispensed = DispensingItem::query()
                        ->where('prescription_item_id', $prescriptionItem->id)
                        ->whereHas('dispensing', function ($query) {
                            $query->where('status', 'completed');
                        })
                        ->sum('quantity_dispensed');

                    $remaining = round(
                        (float) $prescriptionItem->quantity - (float) $previouslyDispensed,
                        3
                    );

                    if ($remaining <= 0 || $quantity > $remaining) {
                        throw ValidationException::withMessages([
                            'items' => "The requested quantity for {$medicine->name} exceeds the remaining prescribed quantity of {$remaining}.",
                        ]);
                    }
                } else {
                    if (!empty($line['prescription_item_id'])) {
                        throw ValidationException::withMessages([
                            'items' => 'Prescription items cannot be used for OTC dispensing.',
                        ]);
                    }

                    if ($medicine->prescription_required || $medicine->is_controlled) {
                        throw ValidationException::withMessages([
                            'items' => "{$medicine->name} requires a valid prescription.",
                        ]);
                    }
                }

                $allocations = $this->allocateFefoBatches(
                    $medicine,
                    $quantity
                );

                $lineGross = 0;

                foreach ($allocations as $allocation) {
                    $lineGross += round(
                        $allocation['quantity'] * $allocation['unit_price'],
                        2
                    );
                }

                if ($discount > $lineGross) {
                    throw ValidationException::withMessages([
                        'items' => "The discount for {$medicine->name} cannot exceed its gross amount.",
                    ]);
                }

                $lineNetBeforeTax = round($lineGross - $discount, 2);
                $lineTotal = round($lineNetBeforeTax + $tax, 2);

                if ($lineTotal < 0) {
                    throw ValidationException::withMessages([
                        'items' => "The total for {$medicine->name} cannot be negative.",
                    ]);
                }

                $allocatedDiscount = 0;
                $allocatedTax = 0;

                foreach ($allocations as $index => $allocation) {
                    $batch = $allocation['batch'];
                    $allocatedQuantity = $allocation['quantity'];
                    $unitPrice = $allocation['unit_price'];

                    $gross = round($allocatedQuantity * $unitPrice, 2);

                    if ($index === array_key_last($allocations)) {
                        $itemDiscount = round($discount - $allocatedDiscount, 2);
                        $itemTax = round($tax - $allocatedTax, 2);
                    } else {
                        $ratio = $lineGross > 0 ? $gross / $lineGross : 0;

                        $itemDiscount = round($discount * $ratio, 2);
                        $itemTax = round($tax * $ratio, 2);

                        $allocatedDiscount += $itemDiscount;
                        $allocatedTax += $itemTax;
                    }

                    $itemTotal = round($gross - $itemDiscount + $itemTax, 2);

                    $quantityBefore = (float) $batch->available_quantity;
                    $quantityAfter = round($quantityBefore - $allocatedQuantity, 3);

                    if ($quantityAfter < 0) {
                        throw ValidationException::withMessages([
                            'items' => "Insufficient stock in batch {$batch->batch_number}.",
                        ]);
                    }

                    $batch->available_quantity = $quantityAfter;
                    $batch->save();

                    $dispensingItem = DispensingItem::create([
                        'dispensing_id' => $dispensing->id,
                        'medicine_id' => $medicine->id,
                        'prescription_item_id' => $prescriptionItem?->id,
                        'inventory_batch_id' => $batch->id,
                        'batch_number' => $batch->batch_number,
                        'expiry_date' => $batch->expiry_date,
                        'quantity_prescribed' => $prescriptionItem?->quantity,
                        'quantity_dispensed' => $allocatedQuantity,
                        'quantity_unit' => $medicine->base_unit,
                        'unit_price' => $unitPrice,
                        'discount_amount' => $itemDiscount,
                        'tax_amount' => $itemTax,
                        'line_total' => $itemTotal,
                        'dosage_instructions' => $line['dosage_instructions'] ?? $prescriptionItem?->instructions,
                        'pharmacist_notes' => $line['pharmacist_notes'] ?? null,
                        'sort_order' => ++$sortOrder,
                    ]);

                    $movement = StockMovement::create([
                        'medicine_id' => $medicine->id,
                        'inventory_batch_id' => $batch->id,
                        'movement_number' => 'TMP-' . Str::upper(Str::random(12)),
                        'movement_type' => 'dispensing',
                        'quantity_before' => $quantityBefore,
                        'quantity_in' => 0,
                        'quantity_out' => $allocatedQuantity,
                        'quantity_after' => $quantityAfter,
                        'unit_cost' => $batch->purchase_price,
                        'total_cost' => round(
                            $allocatedQuantity * (float) $batch->purchase_price,
                            2
                        ),
                        'dispensing_id' => $dispensing->id,
                        'dispensing_item_id' => $dispensingItem->id,
                        'reference_type' => Dispensing::class,
                        'reference_id' => $dispensing->id,
                        'movement_date' => $validated['dispensed_at'],
                        'description' => 'Medicine dispensed under ' . $dispensing->dispensing_number,
                        'performed_by' => $request->user()->id,
                        'created_by' => $request->user()->id,
                    ]);

                    $movement->update([
                        'movement_number' => 'MOV-' . str_pad($movement->id, 8, '0', STR_PAD_LEFT),
                    ]);
                }

                $subtotal += $lineGross;
                $totalDiscount += $discount;
                $totalTax += $tax;
                $totalAmount += $lineTotal;
            }

            $subtotal = round($subtotal, 2);
            $totalDiscount = round($totalDiscount, 2);
            $totalTax = round($totalTax, 2);
            $totalAmount = round($totalAmount, 2);

            $amountPaid = round((float) $validated['amount_paid'], 2);

            if ($amountPaid > $totalAmount) {
                throw ValidationException::withMessages([
                    'amount_paid' => 'The amount paid cannot exceed the dispensing total.',
                ]);
            }

            $balance = round($totalAmount - $amountPaid, 2);

            $paymentStatus = $balance <= 0
                ? 'paid'
                : ($amountPaid > 0 ? 'partial' : 'unpaid');

            $dispensing->update([
                'subtotal' => $subtotal,
                'discount_amount' => $totalDiscount,
                'tax_amount' => $totalTax,
                'total_amount' => $totalAmount,
                'amount_paid' => $amountPaid,
                'balance_due' => $balance,
                'payment_status' => $paymentStatus,
            ]);

            return $dispensing;
        });

        return redirect()
            ->route('dispensings.show', $dispensing)
            ->with('success', 'Dispensing completed and inventory updated successfully.');
    }

    /**
     * Display a dispensing record.
     */
    public function show(Dispensing $dispensing): View
    {
        $dispensing->load([
            'patientCustomer',
            'prescription',
            'pharmacist',
            'creator',
            'updater',
            'items.medicine',
            'items.inventoryBatch',
            'items.prescriptionItem',
        ]);

        $stockMovements = StockMovement::query()
            ->where('dispensing_id', $dispensing->id)
            ->with(['medicine', 'inventoryBatch', 'performer'])
            ->orderBy('movement_date')
            ->get();

        return view('dispensings.show', compact(
            'dispensing',
            'stockMovements'
        ));
    }

    /**
     * Allocate stock from earliest-expiring eligible batches.
     */
    private function allocateFefoBatches(
        Medicine $medicine,
        float $requestedQuantity
    ): array {
        $remaining = round($requestedQuantity, 3);
        $allocations = [];

        $batches = InventoryBatch::query()
            ->where('medicine_id', $medicine->id)
            ->where('status', 'active')
            ->whereDate('expiry_date', '>', Carbon::today())
            ->where('available_quantity', '>', 0)
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }

            $available = round((float) $batch->available_quantity, 3);
            $quantity = min($available, $remaining);

            if ($quantity <= 0) {
                continue;
            }

            $allocations[] = [
                'batch' => $batch,
                'quantity' => round($quantity, 3),
                'unit_price' => round((float) $batch->selling_price, 2),
            ];

            $remaining = round($remaining - $quantity, 3);
        }

        if ($remaining > 0) {
            throw ValidationException::withMessages([
                'items' => "Insufficient eligible, unexpired stock for {$medicine->name}. Short by {$remaining}.",
            ]);
        }

        return $allocations;
    }
}
