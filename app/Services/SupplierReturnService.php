<?php

namespace App\Services;

use App\Models\InventoryBatch;
use App\Models\Medicine;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use App\Models\SupplierReturnItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class SupplierReturnService
{
    /*
    |--------------------------------------------------------------------------
    | Create Draft
    |--------------------------------------------------------------------------
    */

    public function createDraft(array $data, int $userId): SupplierReturn
    {
        return DB::transaction(function () use ($data, $userId) {
            $this->validateSupplier((int) $data['supplier_id']);

            $return = SupplierReturn::create([
                'return_number' => $this->generateReturnNumber(),
                'supplier_id' => $data['supplier_id'],
                'return_date' => $data['return_date'],
                'status' => 'draft',
                'supplier_reference' => $data['supplier_reference'] ?? null,
                'supplier_authorisation_number' => $data['supplier_authorisation_number'] ?? null,
                'return_reason' => $data['return_reason'],
                'description' => $data['description'] ?? null,
                'delivery_method' => $data['delivery_method'] ?? null,
                'delivery_reference' => $data['delivery_reference'] ?? null,
                'expected_collection_date' => $data['expected_collection_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'internal_notes' => $data['internal_notes'] ?? null,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            $this->replaceItems($return, $data['items'] ?? []);

            $return->recalculateTotals();

            return $return->fresh([
                'supplier',
                'items.medicine',
                'items.inventoryBatch',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Update Draft
    |--------------------------------------------------------------------------
    */

    public function updateDraft(
        SupplierReturn $supplierReturn,
        array $data,
        int $userId
    ): SupplierReturn {
        return DB::transaction(function () use (
            $supplierReturn,
            $data,
            $userId
        ) {
            $return = SupplierReturn::query()
                ->lockForUpdate()
                ->findOrFail($supplierReturn->id);

            if (!$return->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft supplier returns can be edited.',
                ]);
            }

            $this->validateSupplier((int) $data['supplier_id']);

            $return->fill([
                'supplier_id' => $data['supplier_id'],
                'return_date' => $data['return_date'],
                'supplier_reference' => $data['supplier_reference'] ?? null,
                'supplier_authorisation_number' => $data['supplier_authorisation_number'] ?? null,
                'return_reason' => $data['return_reason'],
                'description' => $data['description'] ?? null,
                'delivery_method' => $data['delivery_method'] ?? null,
                'delivery_reference' => $data['delivery_reference'] ?? null,
                'expected_collection_date' => $data['expected_collection_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'internal_notes' => $data['internal_notes'] ?? null,
                'updated_by' => $userId,
            ]);

            $return->save();

            $this->replaceItems($return, $data['items'] ?? []);

            $return->recalculateTotals();

            return $return->fresh([
                'supplier',
                'items.medicine',
                'items.inventoryBatch',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Submit For Approval
    |--------------------------------------------------------------------------
    */

    public function submit(
        SupplierReturn $supplierReturn,
        int $userId
    ): SupplierReturn {
        return DB::transaction(function () use ($supplierReturn, $userId) {
            $return = SupplierReturn::query()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($supplierReturn->id);

            if (!$return->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft returns can be submitted.',
                ]);
            }

            if ($return->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'Add at least one item before submitting the return.',
                ]);
            }

            foreach ($return->items as $item) {
                $batch = InventoryBatch::query()
                    ->lockForUpdate()
                    ->findOrFail($item->inventory_batch_id);

                $this->validateBatchForReturn(
                    $batch,
                    $return,
                    $item,
                    false
                );
            }

            $return->update([
                'status' => 'pending_approval',
                'submitted_at' => now(),
                'submitted_by' => $userId,
                'updated_by' => $userId,
            ]);

            return $return->fresh([
                'supplier',
                'items.medicine',
                'items.inventoryBatch',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Approve
    |--------------------------------------------------------------------------
    */

    public function approve(
        SupplierReturn $supplierReturn,
        int $userId,
        ?string $approvalNotes = null
    ): SupplierReturn {
        return DB::transaction(function () use (
            $supplierReturn,
            $userId,
            $approvalNotes
        ) {
            $return = SupplierReturn::query()
                ->lockForUpdate()
                ->findOrFail($supplierReturn->id);

            if (!$return->isPendingApproval()) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending returns can be approved.',
                ]);
            }

            if ((int) $return->submitted_by === $userId) {
                throw ValidationException::withMessages([
                    'approval' => 'The person who submitted a return cannot approve the same return.',
                ]);
            }

            $return->update([
                'status' => 'approved',
                'approved_at' => now(),
                'approved_by' => $userId,
                'approval_notes' => $approvalNotes,
                'updated_by' => $userId,
            ]);

            return $return->fresh([
                'supplier',
                'items.medicine',
                'items.inventoryBatch',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Reject
    |--------------------------------------------------------------------------
    */

    public function reject(
        SupplierReturn $supplierReturn,
        int $userId,
        string $reason
    ): SupplierReturn {
        return DB::transaction(function () use (
            $supplierReturn,
            $userId,
            $reason
        ) {
            $return = SupplierReturn::query()
                ->lockForUpdate()
                ->findOrFail($supplierReturn->id);

            if (!$return->isPendingApproval()) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending returns can be rejected.',
                ]);
            }

            if ((int) $return->submitted_by === $userId) {
                throw ValidationException::withMessages([
                    'rejection' => 'The person who submitted a return cannot reject the same return.',
                ]);
            }

            if (trim($reason) === '') {
                throw ValidationException::withMessages([
                    'rejection_reason' => 'A rejection reason is required.',
                ]);
            }

            $return->update([
                'status' => 'rejected',
                'rejected_at' => now(),
                'rejected_by' => $userId,
                'rejection_reason' => $reason,
                'updated_by' => $userId,
            ]);

            return $return->fresh([
                'supplier',
                'items.medicine',
                'items.inventoryBatch',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Process Approved Return
    |--------------------------------------------------------------------------
    |
    | This is the only operation in this service that reduces inventory.
    |
    */

    public function process(
        SupplierReturn $supplierReturn,
        int $userId
    ): SupplierReturn {
        return DB::transaction(function () use ($supplierReturn, $userId) {
            $return = SupplierReturn::query()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($supplierReturn->id);

            if (!$return->isApproved()) {
                throw ValidationException::withMessages([
                    'status' => 'Only approved supplier returns can be processed.',
                ]);
            }

            if ($return->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'This return has no items to process.',
                ]);
            }

            foreach ($return->items as $item) {
                $batch = InventoryBatch::query()
                    ->lockForUpdate()
                    ->findOrFail($item->inventory_batch_id);

                $this->validateBatchForReturn(
                    $batch,
                    $return,
                    $item,
                    true
                );

                $quantityBefore = (float) $batch->available_quantity;
                $quantityToReturn = (float) $item->quantity;
                $quantityAfter = round(
                    $quantityBefore - $quantityToReturn,
                    3
                );

                if ($quantityAfter < 0) {
                    throw ValidationException::withMessages([
                        'items' => "Insufficient stock for {$item->medicine_name}, batch {$item->batch_number}.",
                    ]);
                }

                // Reduce available inventory only after all checks pass.
                $batch->available_quantity = $quantityAfter;
                $batch->save();

                $this->recordStockMovement(
                    $return,
                    $item,
                    $batch,
                    $quantityBefore,
                    $quantityToReturn,
                    $quantityAfter,
                    $userId
                );
            }

            $return->update([
                'status' => 'processed',
                'processed_at' => now(),
                'processed_by' => $userId,
                'updated_by' => $userId,
            ]);

            return $return->fresh([
                'supplier',
                'items.medicine',
                'items.inventoryBatch',
                'processor',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Cancel
    |--------------------------------------------------------------------------
    */

    public function cancel(
        SupplierReturn $supplierReturn,
        int $userId,
        string $reason
    ): SupplierReturn {
        return DB::transaction(function () use (
            $supplierReturn,
            $userId,
            $reason
        ) {
            $return = SupplierReturn::query()
                ->lockForUpdate()
                ->findOrFail($supplierReturn->id);

            if (!$return->canBeCancelled()) {
                throw ValidationException::withMessages([
                    'status' => 'This supplier return cannot be cancelled.',
                ]);
            }

            if (trim($reason) === '') {
                throw ValidationException::withMessages([
                    'cancellation_reason' => 'A cancellation reason is required.',
                ]);
            }

            $return->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancelled_by' => $userId,
                'cancellation_reason' => $reason,
                'updated_by' => $userId,
            ]);

            return $return->fresh([
                'supplier',
                'items.medicine',
                'items.inventoryBatch',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Replace Draft Items
    |--------------------------------------------------------------------------
    */

    protected function replaceItems(
        SupplierReturn $return,
        array $items
    ): void {
        if (empty($items)) {
            throw ValidationException::withMessages([
                'items' => 'At least one return item is required.',
            ]);
        }

        $return->items()->delete();

        $seenBatches = [];

        foreach ($items as $index => $itemData) {
            $batchId = (int) ($itemData['inventory_batch_id'] ?? 0);

            if (!$batchId) {
                throw ValidationException::withMessages([
                    "items.{$index}.inventory_batch_id" => 'Select an inventory batch.',
                ]);
            }

            if (isset($seenBatches[$batchId])) {
                throw ValidationException::withMessages([
                    "items.{$index}.inventory_batch_id" => 'A batch can only appear once in a return. Combine its quantities into one line.',
                ]);
            }

            $seenBatches[$batchId] = true;

            $batch = InventoryBatch::query()
                ->lockForUpdate()
                ->find($batchId);

            if (!$batch) {
                throw ValidationException::withMessages([
                    "items.{$index}.inventory_batch_id" => 'The selected inventory batch does not exist.',
                ]);
            }

            if ((int) $batch->medicine_id !== (int) ($itemData['medicine_id'] ?? 0)) {
                throw ValidationException::withMessages([
                    "items.{$index}.medicine_id" => 'The selected medicine does not match the selected batch.',
                ]);
            }

            $this->validateBatchSupplier($batch, $return);

            $quantity = (float) ($itemData['quantity'] ?? 0);

            if (!is_finite($quantity) || $quantity <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" => 'Return quantity must be greater than zero.',
                ]);
            }

            $availableForReturn = max(
                0,
                (float) $batch->available_quantity -
                (float) $batch->reserved_quantity
            );

            if ($quantity > $availableForReturn) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" =>
                        "Return quantity exceeds the unreserved stock available for batch {$batch->batch_number}.",
                ]);
            }

            $medicine = Medicine::findOrFail($batch->medicine_id);

            $unitCost = (float) $batch->purchase_price;
            $lineTotal = round($quantity * $unitCost, 2);

            SupplierReturnItem::create([
                'supplier_return_id' => $return->id,
                'medicine_id' => $medicine->id,
                'inventory_batch_id' => $batch->id,
                'medicine_code' => $medicine->medicine_code,
                'medicine_name' => $medicine->name,
                'strength' => $medicine->strength,
                'batch_number' => $batch->batch_number,
                'expiry_date' => $batch->expiry_date,
                'quantity' => $quantity,
                'unit' => $itemData['unit'] ?? $medicine->base_unit,
                'unit_cost' => $unitCost,
                'line_total' => $lineTotal,
                'return_reason' => $itemData['return_reason'] ?? $return->return_reason,
                'item_condition' => $itemData['item_condition'] ?? null,
                'description' => $itemData['description'] ?? null,
                'notes' => $itemData['notes'] ?? null,
                'sort_order' => $itemData['sort_order'] ?? $index,
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Supplier
    |--------------------------------------------------------------------------
    */

    protected function validateSupplier(int $supplierId): Supplier
    {
        $supplier = Supplier::query()->find($supplierId);

        if (!$supplier) {
            throw ValidationException::withMessages([
                'supplier_id' => 'The selected supplier does not exist.',
            ]);
        }

        return $supplier;
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Batch Ownership
    |--------------------------------------------------------------------------
    */

    protected function validateBatchSupplier(
        InventoryBatch $batch,
        SupplierReturn $return
    ): void {
        if (
            !$batch->supplier_id ||
            (int) $batch->supplier_id !== (int) $return->supplier_id
        ) {
            throw ValidationException::withMessages([
                'items' =>
                    "Batch {$batch->batch_number} is not recorded against the selected supplier. It cannot be returned to this supplier.",
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Batch Before Submission / Processing
    |--------------------------------------------------------------------------
    */

    protected function validateBatchForReturn(
        InventoryBatch $batch,
        SupplierReturn $return,
        SupplierReturnItem $item,
        bool $checkUnreservedQuantity
    ): void {
        $this->validateBatchSupplier($batch, $return);

        if ((int) $batch->medicine_id !== (int) $item->medicine_id) {
            throw ValidationException::withMessages([
                'items' => "The medicine and batch details no longer match for {$item->medicine_name}.",
            ]);
        }

        $available = (float) $batch->available_quantity;
        $reserved = (float) $batch->reserved_quantity;
        $quantity = (float) $item->quantity;

        $unreserved = max(0, $available - $reserved);

        if ($checkUnreservedQuantity && $quantity > $unreserved) {
            throw ValidationException::withMessages([
                'items' =>
                    "Insufficient unreserved stock to process {$item->medicine_name}, batch {$item->batch_number}. Available for return: " .
                    number_format($unreserved, 3) . '.',
            ]);
        }

        if (!$checkUnreservedQuantity && $quantity > $unreserved) {
            throw ValidationException::withMessages([
                'items' =>
                    "The requested return quantity for {$item->medicine_name}, batch {$item->batch_number} is no longer available.",
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Record Inventory Movement
    |--------------------------------------------------------------------------
    */

    protected function recordStockMovement(
        SupplierReturn $return,
        SupplierReturnItem $item,
        InventoryBatch $batch,
        float $quantityBefore,
        float $quantityOut,
        float $quantityAfter,
        int $userId
    ): void {
        $movement = StockMovement::create([
            'movement_number' => 'MOV-TMP-' . strtoupper((string) Str::ulid()),
            'medicine_id' => $item->medicine_id,
            'inventory_batch_id' => $batch->id,
            'movement_type' => 'supplier_return',
            'quantity_before' => $quantityBefore,
            'quantity_in' => 0,
            'quantity_out' => $quantityOut,
            'quantity_after' => $quantityAfter,
            'unit_cost' => (float) $item->unit_cost,
            'total_cost' => (float) $item->line_total,
            'reference_type' => SupplierReturn::class,
            'reference_id' => $return->id,
            'movement_date' => now(),
            'description' => "Supplier return {$return->return_number} to {$return->supplier->name}. Batch {$item->batch_number}.",
            'performed_by' => $userId,
            'created_by' => $userId,
        ]);

        $movement->update([
            'movement_number' => 'MOV-' . str_pad(
                (string) $movement->id,
                8,
                '0',
                STR_PAD_LEFT
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Return Number
    |--------------------------------------------------------------------------
    */

    protected function generateReturnNumber(): string
    {
        do {
            $number = 'SRET-' . now()->format('Ymd') . '-' .
                strtoupper(substr((string) Str::ulid(), -8));
        } while (
            SupplierReturn::withTrashed()
                ->where('return_number', $number)
                ->exists()
        );

        return $number;
    }
}
