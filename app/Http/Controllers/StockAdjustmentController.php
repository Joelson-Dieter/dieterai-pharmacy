<?php

namespace App\Http\Controllers;

use App\Models\InventoryBatch;
use App\Models\Medicine;
use App\Models\StockAdjustment;
use App\Models\StockReconciliation;
use App\Services\StockAdjustmentService;
use App\Services\StockReconciliationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockAdjustmentController extends Controller
{
    public function __construct(
        protected StockAdjustmentService $stockAdjustmentService,
        protected StockReconciliationService $stockReconciliationService
    ) {
    }

    /**
     * Display stock adjustments.
     */
    public function index(Request $request): View
    {
        $query = StockAdjustment::query()
            ->with(['requester', 'approver'])
            ->withCount('items')
            ->latest('adjusted_at');

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('adjustment_number', 'like', "%{$search}%")
                    ->orWhere('reason', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('adjustment_type')) {
            $query->where('adjustment_type', $request->adjustment_type);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('adjusted_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('adjusted_at', '<=', $request->date_to);
        }

        $adjustments = $query->paginate(15)->withQueryString();

        $totalAdjustments = StockAdjustment::count();

        $draftAdjustments = StockAdjustment::where(
            'status',
            'draft'
        )->count();

        $pendingAdjustments = StockAdjustment::where(
            'status',
            'pending_approval'
        )->count();

        $approvedAdjustments = StockAdjustment::where(
            'status',
            'approved'
        )->count();

        return view('stock-adjustments.index', compact(
            'adjustments',
            'totalAdjustments',
            'draftAdjustments',
            'pendingAdjustments',
            'approvedAdjustments'
        ));
    }

    /**
     * Show the adjustment creation form.
     */
    public function create(): View
    {
        $medicines = Medicine::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $batches = InventoryBatch::query()
            ->with('medicine')
            ->where('status', 'active')
            ->orderBy('expiry_date')
            ->get();

        return view('stock-adjustments.create', compact(
            'medicines',
            'batches'
        ));
    }

    /**
     * Store a new draft stock adjustment.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAdjustment($request);

        $adjustment = DB::transaction(function () use (
            $validated,
            $request
        ) {
            $adjustment = StockAdjustment::create([
                'adjustment_number' => 'TMP-' . strtoupper(Str::random(12)),
                'adjustment_type' => $validated['adjustment_type'],
                'status' => 'draft',
                'reason' => $validated['reason'],
                'description' => $validated['description'] ?? null,
                'adjusted_at' => $validated['adjusted_at'],
                'requested_by' => $request->user()->id,
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);

            $adjustment->adjustment_number = 'ADJ-'
                . str_pad(
                    (string) $adjustment->id,
                    8,
                    '0',
                    STR_PAD_LEFT
                );

            $adjustment->save();

            $this->saveAdjustmentItems(
                $adjustment,
                $validated['items']
            );

            return $adjustment;
        });

        return redirect()
            ->route('stock-adjustments.show', $adjustment)
            ->with(
                'success',
                'Stock adjustment saved successfully as a draft.'
            );
    }

    /**
     * Display adjustment details.
     */
    public function show(StockAdjustment $stockAdjustment): View
    {
        $stockAdjustment->load([
            'requester',
            'approver',
            'creator',
            'updater',
            'items.medicine',
            'items.inventoryBatch',
        ]);

        // Support both variable names used by the details view.
        $adjustment = $stockAdjustment;

        return view('stock-adjustments.show', compact(
            'stockAdjustment',
            'adjustment'
        ));
    }

    /**
     * Show the edit form for a draft adjustment.
     */
    public function edit(StockAdjustment $stockAdjustment): View
    {
        abort_unless($stockAdjustment->canBeEdited(), 403);

        $stockAdjustment->load([
            'items.medicine',
            'items.inventoryBatch',
        ]);

        $medicines = Medicine::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $batches = InventoryBatch::query()
            ->with('medicine')
            ->where('status', 'active')
            ->orderBy('expiry_date')
            ->get();

        return view('stock-adjustments.edit', compact(
            'stockAdjustment',
            'medicines',
            'batches'
        ));
    }

    /**
     * Update a draft adjustment.
     */
    public function update(
        Request $request,
        StockAdjustment $stockAdjustment
    ): RedirectResponse {
        abort_unless($stockAdjustment->canBeEdited(), 403);

        $validated = $this->validateAdjustment($request);

        DB::transaction(function () use (
            $validated,
            $request,
            $stockAdjustment
        ) {
            $adjustment = StockAdjustment::query()
                ->whereKey($stockAdjustment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$adjustment->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft adjustments can be edited.',
                ]);
            }

            $adjustment->update([
                'adjustment_type' => $validated['adjustment_type'],
                'reason' => $validated['reason'],
                'description' => $validated['description'] ?? null,
                'adjusted_at' => $validated['adjusted_at'],
                'updated_by' => $request->user()->id,
            ]);

            $adjustment->items()->delete();

            $this->saveAdjustmentItems(
                $adjustment,
                $validated['items']
            );
        });

        return redirect()
            ->route('stock-adjustments.show', $stockAdjustment)
            ->with(
                'success',
                'Draft stock adjustment updated successfully.'
            );
    }

    /**
     * Submit a draft adjustment for approval.
     */
    public function submit(
        Request $request,
        StockAdjustment $stockAdjustment
    ): RedirectResponse {
        $this->stockAdjustmentService->submit(
            $stockAdjustment,
            $request->user()
        );

        return redirect()
            ->route('stock-adjustments.show', $stockAdjustment)
            ->with(
                'success',
                'Stock adjustment submitted for approval.'
            );
    }

    /**
     * Approve an adjustment and update inventory.
     *
     * If the adjustment belongs to a stock reconciliation,
     * complete that reconciliation after successful approval.
     */
    public function approve(
        Request $request,
        StockAdjustment $stockAdjustment
    ): RedirectResponse {
        $validated = $request->validate([
            'approval_notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        DB::transaction(function () use (
            $request,
            $stockAdjustment,
            $validated
        ) {
            $this->stockAdjustmentService->approve(
                $stockAdjustment,
                $request->user(),
                $validated['approval_notes'] ?? null
            );

            $reconciliation = StockReconciliation::query()
                ->where(
                    'stock_adjustment_id',
                    $stockAdjustment->id
                )
                ->lockForUpdate()
                ->first();

            if ($reconciliation) {
                $this->stockReconciliationService
                    ->completeAfterAdjustmentApproval(
                        $reconciliation,
                        $request->user()
                    );
            }
        });

        return redirect()
            ->route('stock-adjustments.show', $stockAdjustment)
            ->with(
                'success',
                'Stock adjustment approved and inventory updated.'
            );
    }

    /**
     * Reject an adjustment.
     */
    public function reject(
        Request $request,
        StockAdjustment $stockAdjustment
    ): RedirectResponse {
        $validated = $request->validate([
            'approval_notes' => [
                'required',
                'string',
                'min:3',
                'max:2000',
            ],
        ]);

        $this->stockAdjustmentService->reject(
            $stockAdjustment,
            $request->user(),
            $validated['approval_notes']
        );

        return redirect()
            ->route('stock-adjustments.show', $stockAdjustment)
            ->with(
                'success',
                'Stock adjustment rejected. Inventory quantities were not changed.'
            );
    }

    /**
     * Validate stock adjustment data.
     */
    private function validateAdjustment(Request $request): array
    {
        return $request->validate([
            'adjustment_type' => [
                'required',
                'string',
                'in:physical_count,damage,expiry,loss,theft,correction,stock_gain,other',
            ],

            'reason' => [
                'required',
                'string',
                'max:100',
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'adjusted_at' => [
                'required',
                'date',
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

            'items.*.inventory_batch_id' => [
                'required',
                'integer',
                'exists:inventory_batches,id',
            ],

            'items.*.counted_quantity' => [
                'required',
                'numeric',
                'min:0',
            ],

            'items.*.reason' => [
                'nullable',
                'string',
                'max:100',
            ],

            'items.*.notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);
    }

    /**
     * Save adjustment items.
     */
    private function saveAdjustmentItems(
        StockAdjustment $adjustment,
        array $items
    ): void {
        $seenBatches = [];

        foreach ($items as $index => $item) {
            $batchId = (int) $item['inventory_batch_id'];

            if (in_array($batchId, $seenBatches, true)) {
                throw ValidationException::withMessages([
                    "items.{$index}.inventory_batch_id" =>
                        'A batch can only appear once in the same adjustment.',
                ]);
            }

            $seenBatches[] = $batchId;

            $batch = InventoryBatch::query()
                ->whereKey($batchId)
                ->firstOrFail();

            if (
                (int) $batch->medicine_id !==
                (int) $item['medicine_id']
            ) {
                throw ValidationException::withMessages([
                    "items.{$index}.inventory_batch_id" =>
                        'The selected batch does not belong to the selected medicine.',
                ]);
            }

            $systemQuantity = (float) $batch->available_quantity;
            $countedQuantity = (float) $item['counted_quantity'];

            $difference = round(
                $countedQuantity - $systemQuantity,
                3
            );

            $unitCost = (float) $batch->purchase_price;

            $adjustment->items()->create([
                'medicine_id' => $batch->medicine_id,
                'inventory_batch_id' => $batch->id,
                'system_quantity' => $systemQuantity,
                'counted_quantity' => $countedQuantity,
                'adjustment_quantity' => $difference,
                'unit_cost' => $unitCost,
                'adjustment_value' => round(
                    abs($difference) * $unitCost,
                    2
                ),
                'reason' => $item['reason'] ?? null,
                'notes' => $item['notes'] ?? null,
            ]);
        }
    }
}
