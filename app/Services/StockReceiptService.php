<?php

namespace App\Services;

use App\Models\InventoryBatch;
use App\Models\StockMovement;
use App\Models\StockReceipt;
use App\Models\StockReceiptItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockReceiptService
{
    /**
     * Confirm a stock receipt and update physical inventory.
     *
     * This service:
     * - Creates or updates inventory batches.
     * - Updates available and received quantities.
     * - Maintains weighted-average batch purchase cost.
     * - Records immutable stock-in movements.
     *
     * IMPORTANT:
     * Supplier invoice approval is responsible for the accounting
     * journal that debits Inventory (1150) and credits Accounts
     * Payable (2110). This service deliberately does not create
     * another inventory journal, which would double-count stock value.
     */
    public function confirm(
        StockReceipt $receipt,
        User $user
    ): StockReceipt {
        return DB::transaction(function () use ($receipt, $user) {

            $lockedReceipt = StockReceipt::query()
                ->whereKey($receipt->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (!$lockedReceipt->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft stock receipts can be confirmed.',
                ]);
            }

            $items = StockReceiptItem::query()
                ->where('stock_receipt_id', $lockedReceipt->id)
                ->lockForUpdate()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'A stock receipt must contain at least one item.',
                ]);
            }

            $hasAcceptedStock = false;

            foreach ($items as $item) {
                $quantityReceived = (float) $item->quantity_received;
                $quantityFree = (float) $item->quantity_free;
                $quantityRejected = (float) $item->quantity_rejected;

                if (
                    $quantityReceived < 0 ||
                    $quantityFree < 0 ||
                    $quantityRejected < 0
                ) {
                    throw ValidationException::withMessages([
                        'items' =>
                            "Received, free and rejected quantities cannot be negative for batch {$item->batch_number}.",
                    ]);
                }

                $acceptedQuantity = round(
                    $quantityReceived + $quantityFree - $quantityRejected,
                    3
                );

                if (
                    $quantityRejected >
                    $quantityReceived + $quantityFree
                ) {
                    throw ValidationException::withMessages([
                        'items' =>
                            "Rejected quantity cannot exceed the received quantity for batch {$item->batch_number}.",
                    ]);
                }

                if ($acceptedQuantity < 0) {
                    throw ValidationException::withMessages([
                        'items' =>
                            "The accepted quantity cannot be negative for batch {$item->batch_number}.",
                    ]);
                }

                if ($acceptedQuantity <= 0) {
                    continue;
                }

                if ((float) $item->unit_purchase_price < 0) {
                    throw ValidationException::withMessages([
                        'items' =>
                            "The purchase price cannot be negative for batch {$item->batch_number}.",
                    ]);
                }

                $hasAcceptedStock = true;

                $this->processReceiptItem(
                    $lockedReceipt,
                    $item,
                    $acceptedQuantity,
                    $user
                );
            }

            if (!$hasAcceptedStock) {
                throw ValidationException::withMessages([
                    'items' =>
                        'At least one receipt item must have an accepted quantity greater than zero.',
                ]);
            }

            $lockedReceipt->status = 'confirmed';
            $lockedReceipt->updated_by = $user->id;
            $lockedReceipt->save();

            return $lockedReceipt->fresh([
                'supplier',
                'receiver',
                'creator',
                'updater',
                'items.medicine',
                'items.inventoryBatch',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Inventory Processing
    |--------------------------------------------------------------------------
    */

    /**
     * Process an individual receipt item.
     */
    private function processReceiptItem(
        StockReceipt $receipt,
        StockReceiptItem $item,
        float $acceptedQuantity,
        User $user
    ): void {
        $expiryDate = Carbon::parse($item->expiry_date)->startOfDay();

        if ($expiryDate->isBefore(today())) {
            throw ValidationException::withMessages([
                'items' =>
                    "Batch {$item->batch_number} has already expired and cannot be received into available stock.",
            ]);
        }

        if (
            $item->manufacturing_date !== null &&
            Carbon::parse($item->manufacturing_date)
                ->startOfDay()
                ->isAfter(today())
        ) {
            throw ValidationException::withMessages([
                'items' =>
                    "Batch {$item->batch_number} has a manufacturing date in the future.",
            ]);
        }

        if ($acceptedQuantity <= 0) {
            return;
        }

        $batch = InventoryBatch::query()
            ->where('medicine_id', $item->medicine_id)
            ->where('batch_number', $item->batch_number)
            ->lockForUpdate()
            ->first();

        if ($batch) {
            $this->increaseExistingBatch(
                $batch,
                $receipt,
                $item,
                $acceptedQuantity,
                $user
            );
        } else {
            $batch = $this->createBatch(
                $receipt,
                $item,
                $acceptedQuantity,
                $user
            );
        }

        $item->inventory_batch_id = $batch->id;
        $item->save();

        $this->recordStockMovement(
            $receipt,
            $item,
            $batch,
            $acceptedQuantity,
            $user
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Batch Creation
    |--------------------------------------------------------------------------
    */

    /**
     * Create a new inventory batch.
     */
    private function createBatch(
        StockReceipt $receipt,
        StockReceiptItem $item,
        float $acceptedQuantity,
        User $user
    ): InventoryBatch {
        return InventoryBatch::create([
            'medicine_id' => $item->medicine_id,
            'supplier_id' => $receipt->supplier_id,
            'batch_number' => $item->batch_number,
            'manufacturing_date' => $item->manufacturing_date,
            'expiry_date' => $item->expiry_date,

            'received_quantity' => $acceptedQuantity,
            'available_quantity' => $acceptedQuantity,
            'reserved_quantity' => 0,

            'purchase_price' => $item->unit_purchase_price,
            'selling_price' => $item->unit_selling_price,

            'received_date' => Carbon::parse(
                $receipt->received_at
            )->toDateString(),

            'supplier_invoice_number' => $receipt->supplier_invoice_number,
            'purchase_order_number' => $receipt->purchase_order_number,

            'status' => 'active',

            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Existing Batch Update
    |--------------------------------------------------------------------------
    */

    /**
     * Add received stock to an existing medicine batch.
     *
     * Purchase cost is recalculated using a weighted average
     * of the existing received quantity and the new accepted quantity.
     */
    private function increaseExistingBatch(
        InventoryBatch $batch,
        StockReceipt $receipt,
        StockReceiptItem $item,
        float $acceptedQuantity,
        User $user
    ): void {
        $existingExpiry = Carbon::parse(
            $batch->expiry_date
        )->toDateString();

        $incomingExpiry = Carbon::parse(
            $item->expiry_date
        )->toDateString();

        if ($existingExpiry !== $incomingExpiry) {
            throw ValidationException::withMessages([
                'items' =>
                    "Batch {$item->batch_number} already exists with a different expiry date.",
            ]);
        }

        if (
            $batch->supplier_id !== null &&
            $receipt->supplier_id !== null &&
            (int) $batch->supplier_id !== (int) $receipt->supplier_id
        ) {
            throw ValidationException::withMessages([
                'items' =>
                    "Batch {$item->batch_number} is already associated with a different supplier.",
            ]);
        }

        $oldQuantity = (float) $batch->received_quantity;
        $oldPurchasePrice = (float) $batch->purchase_price;

        $newTotalQuantity = $oldQuantity + $acceptedQuantity;

        if ($newTotalQuantity > 0) {
            $weightedAverageCost = (
                ($oldQuantity * $oldPurchasePrice) +
                (
                    $acceptedQuantity *
                    (float) $item->unit_purchase_price
                )
            ) / $newTotalQuantity;

            $batch->purchase_price = round(
                $weightedAverageCost,
                4
            );
        }

        $batch->received_quantity = round(
            $newTotalQuantity,
            3
        );

        $batch->available_quantity = round(
            (float) $batch->available_quantity + $acceptedQuantity,
            3
        );

        $batch->selling_price = $item->unit_selling_price;

        if ($batch->supplier_id === null) {
            $batch->supplier_id = $receipt->supplier_id;
        }

        $batch->updated_by = $user->id;
        $batch->save();
    }

    /*
    |--------------------------------------------------------------------------
    | Stock Movement
    |--------------------------------------------------------------------------
    */

    /**
     * Record an immutable stock-in movement.
     *
     * The movement cost represents the cost of this particular
     * receipt, not the updated weighted-average batch cost.
     */
    private function recordStockMovement(
        StockReceipt $receipt,
        StockReceiptItem $item,
        InventoryBatch $batch,
        float $acceptedQuantity,
        User $user
    ): void {
        $quantityAfter = round(
            (float) $batch->available_quantity,
            3
        );

        $quantityBefore = round(
            $quantityAfter - $acceptedQuantity,
            3
        );

        $unitCost = round(
            (float) $item->unit_purchase_price,
            4
        );

        $totalCost = round(
            $acceptedQuantity * $unitCost,
            2
        );

        $movement = StockMovement::create([
            'medicine_id' => $item->medicine_id,
            'inventory_batch_id' => $batch->id,

            'movement_number' => 'TMP-' . strtoupper(Str::random(12)),
            'movement_type' => 'purchase_receipt',

            'quantity_before' => $quantityBefore,
            'quantity_in' => $acceptedQuantity,
            'quantity_out' => 0,
            'quantity_after' => $quantityAfter,

            'unit_cost' => $unitCost,
            'total_cost' => $totalCost,

            'stock_receipt_id' => $receipt->id,
            'stock_receipt_item_id' => $item->id,

            'reference_type' => StockReceipt::class,
            'reference_id' => $receipt->id,

            'movement_date' => $receipt->received_at,

            'description' =>
                'Stock received from supplier. Receipt: ' .
                $receipt->receipt_number,

            'performed_by' => $user->id,
            'created_by' => $user->id,
        ]);

        $movement->movement_number = 'MOV-' .
            str_pad(
                (string) $movement->id,
                8,
                '0',
                STR_PAD_LEFT
            );

        $movement->save();
    }
}
