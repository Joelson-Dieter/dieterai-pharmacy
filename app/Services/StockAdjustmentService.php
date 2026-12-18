<?php

namespace App\Services;

use App\Models\Account;
use App\Models\InventoryBatch;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockAdjustmentService
{
    public function __construct(
        protected AccountingService $accountingService
    ) {
    }

    /**
     * Submit a draft adjustment for approval.
     *
     * Submission does not change stock or create an accounting journal.
     */
    public function submit(
        StockAdjustment $adjustment,
        User $user
    ): StockAdjustment {
        return DB::transaction(function () use ($adjustment, $user) {
            $adjustment = StockAdjustment::query()
                ->whereKey($adjustment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$adjustment->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft adjustments can be submitted.',
                ]);
            }

            $items = StockAdjustmentItem::query()
                ->where('stock_adjustment_id', $adjustment->id)
                ->orderBy('id')
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'Add at least one stock adjustment item before submitting.',
                ]);
            }

            foreach ($items as $item) {
                $batch = InventoryBatch::query()
                    ->whereKey($item->inventory_batch_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $batch->medicine_id !== (int) $item->medicine_id) {
                    throw ValidationException::withMessages([
                        'items' => 'An adjustment item has a medicine and batch mismatch.',
                    ]);
                }

                $systemQuantity = (float) $batch->available_quantity;
                $countedQuantity = (float) $item->counted_quantity;

                if ($countedQuantity < 0) {
                    throw ValidationException::withMessages([
                        'items' => 'Counted stock cannot be negative.',
                    ]);
                }

                $difference = round(
                    $countedQuantity - $systemQuantity,
                    3
                );

                $item->system_quantity = $systemQuantity;
                $item->adjustment_quantity = $difference;
                $item->unit_cost = $batch->purchase_price;
                $item->adjustment_value = round(
                    abs($difference) * (float) $batch->purchase_price,
                    2
                );

                $item->save();
            }

            $adjustment->status = 'pending_approval';
            $adjustment->updated_by = $user->id;
            $adjustment->save();

            return $adjustment->fresh([
                'items.medicine',
                'items.inventoryBatch',
                'requester',
            ]);
        });
    }

    /**
     * Approve an adjustment, apply its stock differences,
     * record stock movements and post the accounting journal.
     *
     * All operations happen in one database transaction.
     */
    public function approve(
        StockAdjustment $adjustment,
        User $user,
        ?string $approvalNotes = null
    ): StockAdjustment {
        return DB::transaction(function () use (
            $adjustment,
            $user,
            $approvalNotes
        ) {
            $adjustment = StockAdjustment::query()
                ->whereKey($adjustment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$adjustment->isPendingApproval()) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending adjustments can be approved.',
                ]);
            }

            // Administrators may approve their own adjustments.
            // Other users cannot approve adjustments they requested.
            if (
                !$user->hasRole('Administrator') &&
                (int) $adjustment->requested_by === (int) $user->id
            ) {
                throw ValidationException::withMessages([
                    'approval' => 'You cannot approve your own stock adjustment.',
                ]);
            }

            // Prevent duplicate accounting recognition.
            if (
                $this->accountingService->findSourceJournal(
                    StockAdjustment::class,
                    (int) $adjustment->id,
                    'stock_adjustment_approved'
                )
            ) {
                throw ValidationException::withMessages([
                    'accounting' => 'An accounting journal already exists for this stock adjustment.',
                ]);
            }

            $items = StockAdjustmentItem::query()
                ->where('stock_adjustment_id', $adjustment->id)
                ->orderBy('inventory_batch_id')
                ->orderBy('id')
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'This adjustment has no items to approve.',
                ]);
            }

            foreach ($items as $item) {
                $batch = InventoryBatch::query()
                    ->whereKey($item->inventory_batch_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $batch->medicine_id !== (int) $item->medicine_id) {
                    throw ValidationException::withMessages([
                        'items' => 'An adjustment item has a medicine and batch mismatch.',
                    ]);
                }

                $currentQuantity = (float) $batch->available_quantity;
                $countedQuantity = (float) $item->counted_quantity;

                // Prevent approval using an outdated stock count.
                if (
                    round($currentQuantity, 3) !==
                    round((float) $item->system_quantity, 3)
                ) {
                    throw ValidationException::withMessages([
                        'items' => "Stock for batch {$batch->batch_number} has changed since this adjustment was submitted. Please create a new stock count.",
                    ]);
                }

                if ($countedQuantity < 0) {
                    throw ValidationException::withMessages([
                        'items' => 'Counted stock cannot be negative.',
                    ]);
                }

                $difference = round(
                    $countedQuantity - $currentQuantity,
                    3
                );

                if ($difference === 0.0) {
                    continue;
                }

                $reservedQuantity = (float) $batch->reserved_quantity;

                if ($countedQuantity < $reservedQuantity) {
                    throw ValidationException::withMessages([
                        'items' => "The counted quantity for batch {$batch->batch_number} cannot be lower than its reserved quantity.",
                    ]);
                }

                $quantityBefore = $currentQuantity;

                $batch->available_quantity = round(
                    $countedQuantity,
                    3
                );

                $batch->updated_by = $user->id;
                $batch->save();

                $this->recordMovement(
                    $adjustment,
                    $item,
                    $batch,
                    $quantityBefore,
                    $countedQuantity,
                    $user
                );
            }

            // Post the inventory valuation adjustment.
            // This is inside the same transaction as the stock update.
            $this->recordAccountingJournal(
                $adjustment,
                $items
            );

            $adjustment->status = 'approved';
            $adjustment->approved_by = $user->id;
            $adjustment->approved_at = now();
            $adjustment->approval_notes = $approvalNotes;
            $adjustment->updated_by = $user->id;
            $adjustment->save();

            return $adjustment->fresh([
                'items.medicine',
                'items.inventoryBatch',
                'requester',
                'approver',
            ]);
        });
    }

    /**
     * Reject an adjustment without changing stock or accounting.
     *
     * Administrators may reject their own adjustments.
     * Other users cannot reject adjustments they requested.
     */
    public function reject(
        StockAdjustment $adjustment,
        User $user,
        string $approvalNotes
    ): StockAdjustment {
        return DB::transaction(function () use (
            $adjustment,
            $user,
            $approvalNotes
        ) {
            $adjustment = StockAdjustment::query()
                ->whereKey($adjustment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$adjustment->isPendingApproval()) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending adjustments can be rejected.',
                ]);
            }

            if (
                !$user->hasRole('Administrator') &&
                (int) $adjustment->requested_by === (int) $user->id
            ) {
                throw ValidationException::withMessages([
                    'approval' => 'You cannot reject your own stock adjustment.',
                ]);
            }

            if (trim($approvalNotes) === '') {
                throw ValidationException::withMessages([
                    'approval_notes' => 'Provide a reason for rejecting this adjustment.',
                ]);
            }

            $adjustment->status = 'rejected';
            $adjustment->approved_by = $user->id;
            $adjustment->approved_at = now();
            $adjustment->approval_notes = $approvalNotes;
            $adjustment->updated_by = $user->id;
            $adjustment->save();

            return $adjustment->fresh([
                'items.medicine',
                'items.inventoryBatch',
                'requester',
                'approver',
            ]);
        });
    }

    /**
     * Record the stock movement created by an approved adjustment.
     */
    private function recordMovement(
        StockAdjustment $adjustment,
        StockAdjustmentItem $item,
        InventoryBatch $batch,
        float $quantityBefore,
        float $quantityAfter,
        User $user
    ): void {
        $difference = round(
            $quantityAfter - $quantityBefore,
            3
        );

        $quantityIn = max(0, $difference);
        $quantityOut = max(0, -$difference);
        $unitCost = (float) $item->unit_cost;

        $movement = StockMovement::create([
            'medicine_id' => $item->medicine_id,
            'inventory_batch_id' => $batch->id,
            'movement_number' => 'TMP-' . strtoupper(Str::random(12)),
            'movement_type' => 'stock_adjustment',
            'quantity_before' => $quantityBefore,
            'quantity_in' => $quantityIn,
            'quantity_out' => $quantityOut,
            'quantity_after' => $quantityAfter,
            'unit_cost' => $unitCost,
            'total_cost' => round(abs($difference) * $unitCost, 2),
            'reference_type' => StockAdjustment::class,
            'reference_id' => $adjustment->id,
            'movement_date' => $adjustment->adjusted_at ?? now(),
            'description' => 'Approved stock adjustment: '
                . $adjustment->adjustment_number,
            'performed_by' => $user->id,
            'created_by' => $user->id,
        ]);

        $movement->movement_number = 'MOV-'
            . str_pad(
                (string) $movement->id,
                8,
                '0',
                STR_PAD_LEFT
            );

        $movement->save();
    }

    /**
     * Post the accounting journal for an approved stock adjustment.
     *
     * Increase:
     *   Dr 1150 Medicine Inventory
     *   Cr 4130 Stock Adjustment Gain
     *
     * Decrease:
     *   Dr 5130 Stock Adjustment Loss
     *   Cr 1150 Medicine Inventory
     *
     * The valuation is based on the adjustment item's unit_cost.
     */
    private function recordAccountingJournal(
        StockAdjustment $adjustment,
        $items
    ): void {
        $totalIncreaseValue = 0;
        $totalDecreaseValue = 0;

        foreach ($items as $item) {
            $difference = round(
                (float) $item->adjustment_quantity,
                3
            );

            if ($difference === 0.0) {
                continue;
            }

            $unitCost = (float) $item->unit_cost;

            $value = round(
                abs($difference) * $unitCost,
                2
            );

            if ($value <= 0) {
                continue;
            }

            if ($difference > 0) {
                $totalIncreaseValue += $value;
            } else {
                $totalDecreaseValue += $value;
            }
        }

        $totalIncreaseValue = round($totalIncreaseValue, 2);
        $totalDecreaseValue = round($totalDecreaseValue, 2);

        // No journal is required when the adjustment has no financial value.
        if (
            $totalIncreaseValue <= 0 &&
            $totalDecreaseValue <= 0
        ) {
            return;
        }

        $lines = [];

        /*
         * Stock increases:
         * Debit inventory and credit stock adjustment gain.
         */
        if ($totalIncreaseValue > 0) {
            $inventoryAccount = $this->getActiveAccount(
                '1150',
                'Medicine Inventory'
            );

            $gainAccount = $this->getActiveAccount(
                '4130',
                'Stock Adjustment Gain'
            );

            $lines[] = [
                'account_id' => $inventoryAccount->id,
                'debit' => $totalIncreaseValue,
                'credit' => 0,
                'description' => 'Increase in medicine inventory from stock adjustment.',
            ];

            $lines[] = [
                'account_id' => $gainAccount->id,
                'debit' => 0,
                'credit' => $totalIncreaseValue,
                'description' => 'Stock adjustment gain.',
            ];
        }

        /*
         * Stock decreases:
         * Debit stock adjustment loss and credit inventory.
         */
        if ($totalDecreaseValue > 0) {
            $lossAccount = $this->getActiveAccount(
                '5130',
                'Stock Adjustment Loss'
            );

            $inventoryAccount = $this->getActiveAccount(
                '1150',
                'Medicine Inventory'
            );

            $lines[] = [
                'account_id' => $lossAccount->id,
                'debit' => $totalDecreaseValue,
                'credit' => 0,
                'description' => 'Stock adjustment loss.',
            ];

            $lines[] = [
                'account_id' => $inventoryAccount->id,
                'debit' => 0,
                'credit' => $totalDecreaseValue,
                'description' => 'Reduction in medicine inventory from stock adjustment.',
            ];
        }

        $this->accountingService->record([
            'entry_date' => $adjustment->adjusted_at ?? now(),
            'description' => 'Stock adjustment '
                . $adjustment->adjustment_number,
            'source_type' => StockAdjustment::class,
            'source_id' => $adjustment->id,
            'event_key' => 'stock_adjustment_approved',
            'metadata' => [
                'adjustment_number' => $adjustment->adjustment_number,
                'adjustment_id' => $adjustment->id,
                'requested_by' => $adjustment->requested_by,
                'approved_by' => $adjustment->approved_by,
                'increase_value' => $totalIncreaseValue,
                'decrease_value' => $totalDecreaseValue,
                'net_inventory_change' => round(
                    $totalIncreaseValue - $totalDecreaseValue,
                    2
                ),
                'item_count' => $items->count(),
            ],
            'lines' => $lines,
        ]);
    }

    /**
     * Retrieve an active account by its chart-of-accounts code.
     */
    private function getActiveAccount(
        string $code,
        string $accountName
    ): Account {
        $account = Account::query()
            ->where('code', $code)
            ->where('is_active', true)
            ->first();

        if (!$account) {
            throw ValidationException::withMessages([
                'accounting' => "The {$accountName} account ({$code}) is missing or inactive. Configure and activate this account before approving the stock adjustment.",
            ]);
        }

        return $account;
    }
}
