<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\StockReceipt;
use App\Models\Supplier;
use App\Services\StockReceiptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockReceiptController extends Controller
{
    public function __construct(
        protected StockReceiptService $stockReceiptService
    ) {
    }

    /**
     * Display stock receipts.
     */
    public function index(Request $request): View
    {
        $query = StockReceipt::query()
            ->with(['supplier', 'receiver'])
            ->withCount('items')
            ->latest('received_at');

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('receipt_number', 'like', "%{$search}%")
                    ->orWhere('supplier_invoice_number', 'like', "%{$search}%")
                    ->orWhere('purchase_order_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', function ($supplierQuery) use ($search) {
                        $supplierQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('received_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('received_at', '<=', $request->date_to);
        }

        $receipts = $query->paginate(15)->withQueryString();

        $totalReceipts = StockReceipt::count();

        $draftReceipts = StockReceipt::where('status', 'draft')->count();

        $confirmedReceipts = StockReceipt::where('status', 'confirmed')->count();

        return view('stock-receipts.index', compact(
            'receipts',
            'totalReceipts',
            'draftReceipts',
            'confirmedReceipts'
        ));
    }

    /**
     * Show the stock receipt creation form.
     */
    public function create(): View
    {
        $suppliers = Supplier::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $medicines = Medicine::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('stock-receipts.create', compact(
            'suppliers',
            'medicines'
        ));
    }

    /**
     * Store a new draft stock receipt.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateReceipt($request);

        $receipt = DB::transaction(function () use ($validated, $request) {

            $receipt = StockReceipt::create([
                'receipt_number' => 'TMP-' . strtoupper(Str::random(12)),
                'supplier_id' => $validated['supplier_id'] ?? null,
                'supplier_invoice_number' => $validated['supplier_invoice_number'] ?? null,
                'purchase_order_number' => $validated['purchase_order_number'] ?? null,
                'delivery_note_number' => $validated['delivery_note_number'] ?? null,
                'received_at' => $validated['received_at'],
                'status' => 'draft',
                'subtotal' => 0,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'total_amount' => 0,
                'notes' => $validated['notes'] ?? null,
                'received_by' => $request->user()->id,
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);

            $receipt->receipt_number = 'GRN-'
                . str_pad((string) $receipt->id, 8, '0', STR_PAD_LEFT);

            $receipt->save();

            $this->saveReceiptItems(
                $receipt,
                $validated['items']
            );

            return $receipt;
        });

        return redirect()
            ->route('stock-receipts.show', $receipt)
            ->with('success', 'Stock receipt saved successfully as a draft.');
    }

    /**
     * Display a stock receipt.
     */
    public function show(StockReceipt $stockReceipt): View
    {
        $stockReceipt->load([
            'supplier',
            'receiver',
            'creator',
            'updater',
            'items.medicine',
            'items.inventoryBatch',
        ]);

        return view('stock-receipts.show', compact('stockReceipt'));
    }

    /**
     * Show the edit form for a draft receipt.
     */
    public function edit(StockReceipt $stockReceipt): View
    {
        abort_unless($stockReceipt->canBeEdited(), 403);

        $stockReceipt->load('items.medicine');

        $suppliers = Supplier::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $medicines = Medicine::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('stock-receipts.edit', compact(
            'stockReceipt',
            'suppliers',
            'medicines'
        ));
    }

    /**
     * Update a draft receipt.
     */
    public function update(
        Request $request,
        StockReceipt $stockReceipt
    ): RedirectResponse {
        abort_unless($stockReceipt->canBeEdited(), 403);

        $validated = $this->validateReceipt($request);

        DB::transaction(function () use (
            $validated,
            $request,
            $stockReceipt
        ) {

            $receipt = StockReceipt::query()
                ->whereKey($stockReceipt->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$receipt->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft receipts can be edited.',
                ]);
            }

            $receipt->update([
                'supplier_id' => $validated['supplier_id'] ?? null,
                'supplier_invoice_number' => $validated['supplier_invoice_number'] ?? null,
                'purchase_order_number' => $validated['purchase_order_number'] ?? null,
                'delivery_note_number' => $validated['delivery_note_number'] ?? null,
                'received_at' => $validated['received_at'],
                'notes' => $validated['notes'] ?? null,
                'updated_by' => $request->user()->id,
            ]);

            $receipt->items()->delete();

            $this->saveReceiptItems(
                $receipt,
                $validated['items']
            );
        });

        return redirect()
            ->route('stock-receipts.show', $stockReceipt)
            ->with('success', 'Draft stock receipt updated successfully.');
    }

    /**
     * Confirm a stock receipt.
     */
    public function confirm(
        Request $request,
        StockReceipt $stockReceipt
    ): RedirectResponse {
        $this->stockReceiptService->confirm(
            $stockReceipt,
            $request->user()
        );

        return redirect()
            ->route('stock-receipts.show', $stockReceipt)
            ->with(
                'success',
                'Stock receipt confirmed and inventory quantities updated successfully.'
            );
    }

    /**
     * Validate stock receipt data.
     */
    private function validateReceipt(Request $request): array
    {
        return $request->validate([
            'supplier_id' => [
                'nullable',
                'integer',
                'exists:suppliers,id',
            ],

            'supplier_invoice_number' => [
                'nullable',
                'string',
                'max:100',
            ],

            'purchase_order_number' => [
                'nullable',
                'string',
                'max:100',
            ],

            'delivery_note_number' => [
                'nullable',
                'string',
                'max:100',
            ],

            'received_at' => [
                'required',
                'date',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'items' => [
                'required',
                'array',
                'min:1',
            ],

            'items.*.medicine_id' => [
                'required',
                'integer',
                'exists:medicines,id',
            ],

            'items.*.batch_number' => [
                'required',
                'string',
                'max:100',
            ],

            'items.*.manufacturing_date' => [
                'nullable',
                'date',
            ],

            'items.*.expiry_date' => [
                'required',
                'date',
                'after_or_equal:today',
            ],

            'items.*.quantity_received' => [
                'required',
                'numeric',
                'min:0',
            ],

            'items.*.quantity_free' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'items.*.quantity_rejected' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'items.*.unit_purchase_price' => [
                'required',
                'numeric',
                'min:0',
            ],

            'items.*.unit_selling_price' => [
                'required',
                'numeric',
                'min:0',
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

            'items.*.quantity_unit' => [
                'nullable',
                'string',
                'max:50',
            ],

            'items.*.notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);
    }

    /**
     * Save receipt items and calculate receipt totals.
     */
    private function saveReceiptItems(
        StockReceipt $receipt,
        array $items
    ): void {
        $subtotal = 0;
        $discountTotal = 0;
        $taxTotal = 0;

        foreach ($items as $index => $item) {

            $quantityReceived = (float) $item['quantity_received'];
            $quantityFree = (float) ($item['quantity_free'] ?? 0);
            $quantityRejected = (float) ($item['quantity_rejected'] ?? 0);

            $discount = (float) ($item['discount_amount'] ?? 0);
            $tax = (float) ($item['tax_amount'] ?? 0);
            $purchasePrice = (float) $item['unit_purchase_price'];

            if ($quantityRejected > $quantityReceived + $quantityFree) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity_rejected" =>
                        'Rejected quantity cannot exceed the total quantity received, including free units.',
                ]);
            }

            if (
                $quantityReceived + $quantityFree - $quantityRejected <= 0
            ) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity_received" =>
                        'The item must have a positive accepted quantity.',
                ]);
            }

            $lineSubtotal = $quantityReceived * $purchasePrice;

            if ($discount > $lineSubtotal) {
                throw ValidationException::withMessages([
                    "items.{$index}.discount_amount" =>
                        'Discount cannot exceed the billed purchase amount.',
                ]);
            }

            $lineTotal = max(0, $lineSubtotal - $discount + $tax);

            $receipt->items()->create([
                'medicine_id' => $item['medicine_id'],
                'batch_number' => trim($item['batch_number']),
                'manufacturing_date' => $item['manufacturing_date'] ?? null,
                'expiry_date' => $item['expiry_date'],
                'quantity_received' => $quantityReceived,
                'quantity_free' => $quantityFree,
                'quantity_rejected' => $quantityRejected,
                'unit_purchase_price' => $purchasePrice,
                'unit_selling_price' => $item['unit_selling_price'],
                'discount_amount' => $discount,
                'tax_amount' => $tax,
                'line_total' => $lineTotal,
                'quantity_unit' => $item['quantity_unit'] ?? null,
                'notes' => $item['notes'] ?? null,
                'sort_order' => $index,
            ]);

            $subtotal += $lineSubtotal;
            $discountTotal += $discount;
            $taxTotal += $tax;
        }

        $receipt->update([
            'subtotal' => round($subtotal, 2),
            'discount_amount' => round($discountTotal, 2),
            'tax_amount' => round($taxTotal, 2),
            'total_amount' => round(
                $subtotal - $discountTotal + $taxTotal,
                2
            ),
        ]);
    }
}
