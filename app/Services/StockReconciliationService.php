<?php

namespace App\Services;

use App\Models\InventoryBatch;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockMovement;
use App\Models\StockReconciliation;
use App\Models\StockReconciliationItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockReconciliationService
{
    /**
     * Start a reconciliation and capture the inventory snapshot.
     *
     * Supported types:
     * full, category, medicine, spot, cycle
     *
     * Filters:
     * category_id
     * medicine_ids
     * batch_ids
     */
    public function start(
        StockReconciliation $reconciliation,
        User $user,
        array $filters = []
    ): StockReconciliation {
        return DB::transaction(function () use (
            $reconciliation,
            $user,
            $filters
        ) {
            $reconciliation = StockReconciliation::query()
                ->whereKey($reconciliation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$reconciliation->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft reconciliations can be started.',
                ]);
            }

            $allowedTypes = [
                'full',
                'category',
                'medicine',
                'spot',
                'cycle',
            ];

            if (!in_array($reconciliation->reconciliation_type, $allowedTypes, true)) {
                throw ValidationException::withMessages([
                    'reconciliation_type' => 'The selected reconciliation type is invalid.',
                ]);
            }

            $batches = InventoryBatch::query()
                ->with('medicine')
                ->whereRaw('(available_quantity + reserved_quantity) > 0')
                ->orderBy('medicine_id')
                ->orderBy('expiry_date')
                ->orderBy('id');

            switch ($reconciliation->reconciliation_type) {
                case 'category':
                    $categoryId = $filters['category_id']
                        ?? $reconciliation->medicine_category_id;

                    if (!$categoryId) {
                        throw ValidationException::withMessages([
                            'medicine_category_id' => 'Select a medicine category before starting this reconciliation.',
                        ]);
                    }

                    $batches->whereHas('medicine', function ($query) use ($categoryId) {
                        $query->where('medicine_category_id', $categoryId);
                    });

                    break;

                case 'medicine':
                    $medicineIds = $filters['medicine_ids'] ?? [];

                    if (empty($medicineIds)) {
                        throw ValidationException::withMessages([
                            'medicine_ids' => 'Select at least one medicine.',
                        ]);
                    }

                    $batches->whereIn('medicine_id', $medicineIds);

                    break;

                case 'spot':
                case 'cycle':
                    $batchIds = $filters['batch_ids'] ?? [];

                    if (empty($batchIds)) {
                        throw ValidationException::withMessages([
                            'batch_ids' => 'Select at least one inventory batch.',
                        ]);
                    }

                    $batches->whereIn('id', $batchIds);

                    break;
            }

            $selectedBatches = $batches->lockForUpdate()->get();

            if ($selectedBatches->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'No eligible inventory batches were found for this reconciliation.',
                ]);
            }

            $sortOrder = 1;

            foreach ($selectedBatches as $batch) {
                $available = round((float) $batch->available_quantity, 3);
                $reserved = round((float) $batch->reserved_quantity, 3);

                StockReconciliationItem::create([
                    'stock_reconciliation_id' => $reconciliation->id,
                    'medicine_id' => $batch->medicine_id,
                    'inventory_batch_id' => $batch->id,

                    'batch_number' => $batch->batch_number,
                    'expiry_date' => $batch->expiry_date,

                    'system_available_quantity' => $available,
                    'reserved_quantity' => $reserved,
                    'system_physical_quantity' => round(
                        $available + $reserved,
                        3
                    ),

                    'unit_cost' => $batch->purchase_price,

                    'count_status' => 'pending',
                    'sort_order' => $sortOrder++,
                ]);
            }

            $reconciliation->status = 'counting';
            $reconciliation->started_at = now();
            $reconciliation->created_by = $reconciliation->created_by
                ?: $user->id;
            $reconciliation->updated_by = $user->id;
            $reconciliation->save();

            return $reconciliation->fresh([
                'items.medicine',
                'items.inventoryBatch',
                'creator',
                'assignee',
            ]);
        });
    }

    /**
     * Record the first physical count for a reconciliation item.
     *
     * The physical quantity includes reserved stock.
     */
    public function recordCount(
        StockReconciliation $reconciliation,
        StockReconciliationItem $item,
        float $quantity,
        User $user,
        ?string $notes = null
    ): StockReconciliationItem {
        return DB::transaction(function () use (
            $reconciliation,
            $item,
            $quantity,
            $user,
            $notes
        ) {
            $reconciliation = StockReconciliation::query()
                ->whereKey($reconciliation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$reconciliation->isCounting()) {
                throw ValidationException::withMessages([
                    'status' => 'Physical counts can only be entered while reconciliation is in progress.',
                ]);
            }

            $item = $this->lockItem($reconciliation, $item);

            if ($item->count_status !== 'pending') {
                throw ValidationException::withMessages([
                    'quantity' => 'This item has already been counted or requires a recount.',
                ]);
            }

            $quantity = round($quantity, 3);

            $this->validatePhysicalQuantity($item, $quantity);

            $item->first_count_quantity = $quantity;
            $item->final_count_quantity = $quantity;

            $item->count_status = 'counted';
            $item->counted_by = $user->id;
            $item->counted_at = now();

            if ($notes !== null) {
                $item->notes = $notes;
            }

            $this->calculateVariance($item);

            $item->save();

            return $item->fresh([
                'medicine',
                'inventoryBatch',
                'counter',
            ]);
        });
    }

    /**
     * Request a recount without destroying the first count.
     *
     * This can be used during counting or during review.
     */
    public function requestRecount(
        StockReconciliation $reconciliation,
        StockReconciliationItem $item,
        User $user,
        ?string $reason = null
    ): StockReconciliationItem {
        return DB::transaction(function () use (
            $reconciliation,
            $item,
            $user,
            $reason
        ) {
            $reconciliation = StockReconciliation::query()
                ->whereKey($reconciliation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($reconciliation->status, [
                'counting',
                'under_review',
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'A recount can only be requested during counting or review.',
                ]);
            }

            $item = $this->lockItem($reconciliation, $item);

            if ($item->count_status !== 'counted') {
                throw ValidationException::withMessages([
                    'count_status' => 'Only completed counts can be sent for recount.',
                ]);
            }

            $item->count_status = 'recount_required';
            $item->recount_quantity = null;
            $item->final_count_quantity = null;
            $item->variance_quantity = null;
            $item->variance_value = 0;

            if ($reason !== null) {
                $item->variance_reason = $reason;
            }

            $item->save();

            // Return the reconciliation to counting if the recount
            // was requested during review.
            if ($reconciliation->isUnderReview()) {
                $reconciliation->status = 'counting';
                $reconciliation->updated_by = $user->id;
                $reconciliation->save();
            }

            return $item->fresh([
                'medicine',
                'inventoryBatch',
                'counter',
            ]);
        });
    }

    /**
     * Record the second physical count.
     */
    public function recordRecount(
        StockReconciliation $reconciliation,
        StockReconciliationItem $item,
        float $quantity,
        User $user,
        ?string $notes = null
    ): StockReconciliationItem {
        return DB::transaction(function () use (
            $reconciliation,
            $item,
            $quantity,
            $user,
            $notes
        ) {
            $reconciliation = StockReconciliation::query()
                ->whereKey($reconciliation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$reconciliation->isCounting()) {
                throw ValidationException::withMessages([
                    'status' => 'Recounts can only be entered while reconciliation is in progress.',
                ]);
            }

            $item = $this->lockItem($reconciliation, $item);

            if ($item->count_status !== 'recount_required') {
                throw ValidationException::withMessages([
                    'count_status' => 'This item has not been requested for recount.',
                ]);
            }

            $quantity = round($quantity, 3);

            $this->validatePhysicalQuantity($item, $quantity);

            $item->recount_quantity = $quantity;
            $item->final_count_quantity = $quantity;

            $item->count_status = 'counted';
            $item->recounted_by = $user->id;
            $item->recounted_at = now();

            if ($notes !== null) {
                $item->notes = $notes;
            }

            $this->calculateVariance($item);

            $item->save();

            return $item->fresh([
                'medicine',
                'inventoryBatch',
                'counter',
                'recounter',
            ]);
        });
    }

    /**
     * Submit the completed physical count for review.
     *
     * Inventory is not changed by this operation.
     */
    public function submit(
        StockReconciliation $reconciliation,
        User $user
    ): StockReconciliation {
        return DB::transaction(function () use ($reconciliation, $user) {
            $reconciliation = StockReconciliation::query()
                ->whereKey($reconciliation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$reconciliation->isCounting()) {
                throw ValidationException::withMessages([
                    'status' => 'Only active counting sessions can be submitted.',
                ]);
            }

            $items = StockReconciliationItem::query()
                ->where('stock_reconciliation_id', $reconciliation->id)
                ->orderBy('inventory_batch_id')
                ->orderBy('id')
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'This reconciliation has no inventory items.',
                ]);
            }

            $pendingItems = $items->filter(function ($item) {
                return $item->count_status !== 'counted'
                    || $item->final_count_quantity === null;
            });

            if ($pendingItems->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'Complete all physical counts and requested recounts before submitting.',
                ]);
            }

            foreach ($items as $item) {
                $batch = InventoryBatch::query()
                    ->whereKey($item->inventory_batch_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $currentAvailable = round(
                    (float) $batch->available_quantity,
                    3
                );

                $currentReserved = round(
                    (float) $batch->reserved_quantity,
                    3
                );

                if (
                    $currentAvailable !== round(
                        (float) $item->system_available_quantity,
                        3
                    )
                    || $currentReserved !== round(
                        (float) $item->reserved_quantity,
                        3
                    )
                ) {
                    throw ValidationException::withMessages([
                        'items' => "Stock for batch {$batch->batch_number} has changed since this reconciliation started. Refresh the stock count before submitting.",
                    ]);
                }

                if ((int) $batch->medicine_id !== (int) $item->medicine_id) {
                    throw ValidationException::withMessages([
                        'items' => 'A reconciliation item has a medicine and batch mismatch.',
                    ]);
                }

                $this->calculateVariance($item);

                $item->save();
            }

            $reconciliation->status = 'submitted';
            $reconciliation->submitted_at = now();
            $reconciliation->submitted_by = $user->id;
            $reconciliation->updated_by = $user->id;
            $reconciliation->save();

            return $reconciliation->fresh([
                'items.medicine',
                'items.inventoryBatch',
                'creator',
                'assignee',
                'submitter',
            ]);
        });
    }

    /**
     * Move a submitted reconciliation into review.
     */
    public function beginReview(
        StockReconciliation $reconciliation,
        User $user
    ): StockReconciliation {
        return DB::transaction(function () use ($reconciliation, $user) {
            $reconciliation = StockReconciliation::query()
                ->whereKey($reconciliation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$reconciliation->isSubmitted()) {
                throw ValidationException::withMessages([
                    'status' => 'Only submitted reconciliations can enter review.',
                ]);
            }

            $reconciliation->status = 'under_review';
            $reconciliation->reviewed_by = $user->id;
            $reconciliation->reviewed_at = now();
            $reconciliation->updated_by = $user->id;
            $reconciliation->save();

            return $reconciliation->fresh([
                'items.medicine',
                'items.inventoryBatch',
                'reviewer',
            ]);
        });
    }

    /**
     * Approve a reconciliation and create its stock adjustment.
     *
     * If there are no variances, the reconciliation is completed
     * without creating an unnecessary stock adjustment.
     */
    public function approveAndPrepareAdjustment(
        StockReconciliation $reconciliation,
        User $user,
        StockAdjustmentService $adjustmentService,
        ?string $approvalNotes = null
    ): StockReconciliation {
        return DB::transaction(function () use (
            $reconciliation,
            $user,
            $adjustmentService,
            $approvalNotes
        ) {
            $reconciliation = StockReconciliation::query()
                ->whereKey($reconciliation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$reconciliation->isUnderReview()) {
                throw ValidationException::withMessages([
                    'status' => 'Only reconciliations under review can be approved.',
                ]);
            }

            if ($reconciliation->stock_adjustment_id !== null) {
                throw ValidationException::withMessages([
                    'stock_adjustment' => 'A stock adjustment has already been created for this reconciliation.',
                ]);
            }

            $items = StockReconciliationItem::query()
                ->where('stock_reconciliation_id', $reconciliation->id)
                ->orderBy('inventory_batch_id')
                ->orderBy('id')
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'This reconciliation has no items to approve.',
                ]);
            }

            if ($items->contains(function ($item) {
                return $item->count_status !== 'counted'
                    || $item->final_count_quantity === null;
            })) {
                throw ValidationException::withMessages([
                    'items' => 'All items must have completed counts before approval.',
                ]);
            }

            $varianceItems = $items->filter(function ($item) {
                return round(
                    (float) $item->variance_quantity,
                    3
                ) !== 0.0;
            });

            // No discrepancies: complete without an adjustment.
            if ($varianceItems->isEmpty()) {
                $reconciliation->status = 'completed';
                $reconciliation->reviewed_by = $user->id;
                $reconciliation->reviewed_at = now();
                $reconciliation->completed_by = $user->id;
                $reconciliation->completed_at = now();
                $reconciliation->review_notes = $approvalNotes;
                $reconciliation->updated_by = $user->id;
                $reconciliation->save();

                return $reconciliation->fresh([
                    'items.medicine',
                    'items.inventoryBatch',
                    'reviewer',
                    'completer',
                ]);
            }

            // Recheck the original stock snapshot before creating
            // the adjustment.
            foreach ($varianceItems as $item) {
                $batch = InventoryBatch::query()
                    ->whereKey($item->inventory_batch_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $available = round(
                    (float) $batch->available_quantity,
                    3
                );

                $reserved = round(
                    (float) $batch->reserved_quantity,
                    3
                );

                if (
                    $available !== round(
                        (float) $item->system_available_quantity,
                        3
                    )
                    || $reserved !== round(
                        (float) $item->reserved_quantity,
                        3
                    )
                ) {
                    throw ValidationException::withMessages([
                        'items' => "Stock for batch {$batch->batch_number} has changed. This reconciliation cannot be approved using an outdated count.",
                    ]);
                }

                $countedAvailable = round(
                    (float) $item->final_count_quantity - $reserved,
                    3
                );

                if ($countedAvailable < 0) {
                    throw ValidationException::withMessages([
                        'items' => "The physical count for batch {$batch->batch_number} is lower than its reserved quantity.",
                    ]);
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Create the linked stock adjustment
            |--------------------------------------------------------------------------
            */

            $adjustment = StockAdjustment::create([
                'adjustment_number' => 'TMP-' . strtoupper(Str::random(12)),
                'adjustment_type' => 'reconciliation',
                'status' => 'draft',
                'reason' => 'Stock reconciliation ' . $reconciliation->reconciliation_number,
                'description' => 'Generated from stock reconciliation '
                    . $reconciliation->reconciliation_number
                    . ($approvalNotes ? '. Review notes: ' . $approvalNotes : ''),
                'adjusted_at' => now(),
                'requested_by' => $user->id,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            $adjustment->adjustment_number = 'ADJ-'
                . str_pad((string) $adjustment->id, 8, '0', STR_PAD_LEFT);

            $adjustment->save();

            foreach ($varianceItems as $item) {
                $reserved = (float) $item->reserved_quantity;

                $countedAvailable = round(
                    (float) $item->final_count_quantity - $reserved,
                    3
                );

                StockAdjustmentItem::create([
                    'stock_adjustment_id' => $adjustment->id,
                    'medicine_id' => $item->medicine_id,
                    'inventory_batch_id' => $item->inventory_batch_id,

                    'system_quantity' => $item->system_available_quantity,
                    'counted_quantity' => $countedAvailable,

                    // The adjustment service recalculates these
                    // values when the adjustment is submitted.
                    'adjustment_quantity' => 0,
                    'unit_cost' => $item->unit_cost,
                    'adjustment_value' => 0,

                    'reason' => 'Reconciliation '
                        . $reconciliation->reconciliation_number,

                    'notes' => $item->variance_reason
                        ?: $item->notes,
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Submit through the existing adjustment service
            |--------------------------------------------------------------------------
            */

            $adjustmentService->submit($adjustment, $user);

            $reconciliation->stock_adjustment_id = $adjustment->id;
            $reconciliation->status = 'adjustment_pending';
            $reconciliation->reviewed_by = $user->id;
            $reconciliation->reviewed_at = now();
            $reconciliation->review_notes = $approvalNotes;
            $reconciliation->updated_by = $user->id;
            $reconciliation->save();

            return $reconciliation->fresh([
                'items.medicine',
                'items.inventoryBatch',
                'stockAdjustment.items',
                'reviewer',
            ]);
        });
    }

    /**
     * Reject a reconciliation without changing inventory.
     */
    public function reject(
        StockReconciliation $reconciliation,
        User $user,
        string $reason
    ): StockReconciliation {
        return DB::transaction(function () use (
            $reconciliation,
            $user,
            $reason
        ) {
            $reconciliation = StockReconciliation::query()
                ->whereKey($reconciliation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$reconciliation->isUnderReview()) {
                throw ValidationException::withMessages([
                    'status' => 'Only reconciliations under review can be rejected.',
                ]);
            }

            if (trim($reason) === '') {
                throw ValidationException::withMessages([
                    'review_notes' => 'Provide a reason for rejecting this reconciliation.',
                ]);
            }

            $reconciliation->status = 'rejected';
            $reconciliation->reviewed_by = $user->id;
            $reconciliation->reviewed_at = now();
            $reconciliation->review_notes = $reason;
            $reconciliation->updated_by = $user->id;
            $reconciliation->save();

            return $reconciliation->fresh([
                'items.medicine',
                'items.inventoryBatch',
                'reviewer',
            ]);
        });
    }

    /**
     * Complete a reconciliation after its linked adjustment is approved.
     *
     * Call this immediately after StockAdjustmentService::approve().
     */
    public function completeAfterAdjustmentApproval(
        StockReconciliation $reconciliation,
        User $user
    ): StockReconciliation {
        return DB::transaction(function () use ($reconciliation, $user) {
            $reconciliation = StockReconciliation::query()
                ->whereKey($reconciliation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$reconciliation->isAdjustmentPending()) {
                throw ValidationException::withMessages([
                    'status' => 'This reconciliation is not awaiting a stock adjustment.',
                ]);
            }

            if (!$reconciliation->stock_adjustment_id) {
                throw ValidationException::withMessages([
                    'stock_adjustment' => 'No stock adjustment is linked to this reconciliation.',
                ]);
            }

            $adjustment = StockAdjustment::query()
                ->whereKey($reconciliation->stock_adjustment_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$adjustment->isApproved()) {
                throw ValidationException::withMessages([
                    'stock_adjustment' => 'The linked stock adjustment must be approved before completing this reconciliation.',
                ]);
            }

            $reconciliation->status = 'completed';
            $reconciliation->completed_by = $user->id;
            $reconciliation->completed_at = now();
            $reconciliation->updated_by = $user->id;
            $reconciliation->save();

            return $reconciliation->fresh([
                'items.medicine',
                'items.inventoryBatch',
                'stockAdjustment.items',
                'reviewer',
                'completer',
            ]);
        });
    }

    /**
     * Cancel a reconciliation before submission.
     */
    public function cancel(
        StockReconciliation $reconciliation,
        User $user,
        string $reason
    ): StockReconciliation {
        return DB::transaction(function () use (
            $reconciliation,
            $user,
            $reason
        ) {
            $reconciliation = StockReconciliation::query()
                ->whereKey($reconciliation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($reconciliation->status, [
                'draft',
                'counting',
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft or active counting sessions can be cancelled.',
                ]);
            }

            if (trim($reason) === '') {
                throw ValidationException::withMessages([
                    'reason' => 'Provide a reason for cancelling this reconciliation.',
                ]);
            }

            $reconciliation->status = 'cancelled';
            $reconciliation->cancelled_at = now();
            $reconciliation->review_notes = $reason;
            $reconciliation->updated_by = $user->id;
            $reconciliation->save();

            return $reconciliation->fresh();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Private Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Lock an item and ensure it belongs to the selected reconciliation.
     */
    private function lockItem(
        StockReconciliation $reconciliation,
        StockReconciliationItem $item
    ): StockReconciliationItem {
        return StockReconciliationItem::query()
            ->whereKey($item->id)
            ->where('stock_reconciliation_id', $reconciliation->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Validate a physical count against the reserved quantity.
     */
    private function validatePhysicalQuantity(
        StockReconciliationItem $item,
        float $quantity
    ): void {
        if ($quantity < 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Physical stock cannot be negative.',
            ]);
        }

        if ($quantity < (float) $item->reserved_quantity) {
            throw ValidationException::withMessages([
                'quantity' => 'Physical stock cannot be lower than the reserved quantity.',
            ]);
        }
    }

    /**
     * Calculate the variance using the physical quantity.
     *
     * Positive = excess.
     * Negative = shortage.
     */
    private function calculateVariance(
        StockReconciliationItem $item
    ): void {
        if ($item->final_count_quantity === null) {
            $item->variance_quantity = null;
            $item->variance_value = 0;

            return;
        }

        $physicalCount = (float) $item->final_count_quantity;
        $systemPhysical = (float) $item->system_physical_quantity;

        $difference = round(
            $physicalCount - $systemPhysical,
            3
        );

        $item->variance_quantity = $difference;

        $item->variance_value = round(
            abs($difference) * (float) $item->unit_cost,
            2
        );
    }
}
