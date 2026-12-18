<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PurchaseOrderService
{
    /**
     * Create a new purchase order in draft status.
     */
    public function createDraft(array $data, User $user): PurchaseOrder
    {
        return DB::transaction(function () use ($data, $user) {
            $this->validateSupplier($data['supplier_id'] ?? null);

            $order = PurchaseOrder::create([
                'order_number' => $this->generateOrderNumber(),
                ...$this->orderAttributes($data),
                'status' => 'draft',
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            $this->replaceItems($order, $data['items'] ?? []);

            $order->recalculateTotals();

            return $order->fresh([
                'supplier',
                'items.medicine',
            ]);
        });
    }

    /**
     * Update an existing draft or rejected purchase order.
     */
    public function updateDraft(
        PurchaseOrder $order,
        array $data,
        User $user
    ): PurchaseOrder {
        return DB::transaction(function () use ($order, $data, $user) {
            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if (!$order->canBeEdited()) {
                throw new RuntimeException(
                    'Only draft or rejected purchase orders can be edited.'
                );
            }

            $this->validateSupplier($data['supplier_id'] ?? $order->supplier_id);

            $order->fill($this->orderAttributes($data));

            // Editing a rejected order returns it to draft.
            $order->status = 'draft';
            $order->rejection_reason = null;
            $order->rejected_by = null;
            $order->rejected_at = null;
            $order->updated_by = $user->id;

            $order->save();

            $this->replaceItems($order, $data['items'] ?? []);

            $order->recalculateTotals();

            return $order->fresh([
                'supplier',
                'items.medicine',
            ]);
        });
    }

    /**
     * Submit a draft purchase order for approval.
     */
    public function submit(
        PurchaseOrder $order,
        User $user
    ): PurchaseOrder {
        return DB::transaction(function () use ($order, $user) {
            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if (!$order->canBeSubmitted()) {
                throw new RuntimeException(
                    'This purchase order cannot be submitted. Check its status and ensure it contains items.'
                );
            }

            if (!$order->supplier()->exists()) {
                throw new RuntimeException(
                    'The selected supplier could not be found.'
                );
            }

            $this->validateOrderItems($order);

            $order->recalculateTotals();

            $order->status = 'pending_approval';
            $order->submitted_by = $user->id;
            $order->submitted_at = now();
            $order->approved_by = null;
            $order->approved_at = null;
            $order->rejected_by = null;
            $order->rejected_at = null;
            $order->rejection_reason = null;
            $order->updated_by = $user->id;

            $order->save();

            return $order->fresh([
                'supplier',
                'items.medicine',
                'submitter',
            ]);
        });
    }

    /**
     * Approve a submitted purchase order.
     */
    public function approve(
        PurchaseOrder $order,
        User $user,
        ?string $approvalNotes = null
    ): PurchaseOrder {
        return DB::transaction(function () use (
            $order,
            $user,
            $approvalNotes
        ) {
            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if (!$order->canBeApproved()) {
                throw new RuntimeException(
                    'Only purchase orders pending approval can be approved.'
                );
            }

            $this->validateOrderItems($order);

            $order->status = 'approved';
            $order->approved_by = $user->id;
            $order->approved_at = now();
            $order->approval_notes = $approvalNotes;
            $order->rejection_reason = null;
            $order->updated_by = $user->id;

            $order->save();

            return $order->fresh([
                'supplier',
                'items.medicine',
                'approver',
            ]);
        });
    }

    /**
     * Reject a submitted purchase order.
     */
    public function reject(
        PurchaseOrder $order,
        User $user,
        string $reason
    ): PurchaseOrder {
        return DB::transaction(function () use ($order, $user, $reason) {
            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if (!$order->isPendingApproval()) {
                throw new RuntimeException(
                    'Only purchase orders pending approval can be rejected.'
                );
            }

            $reason = trim($reason);

            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => 'A rejection reason is required.',
                ]);
            }

            $order->status = 'rejected';
            $order->rejection_reason = $reason;
            $order->rejected_by = $user->id;
            $order->rejected_at = now();
            $order->updated_by = $user->id;

            $order->save();

            return $order->fresh([
                'supplier',
                'items.medicine',
                'rejecter',
            ]);
        });
    }

    /**
     * Mark an approved purchase order as sent to the supplier.
     */
    public function markSent(
        PurchaseOrder $order,
        User $user,
        ?string $supplierReference = null
    ): PurchaseOrder {
        return DB::transaction(function () use (
            $order,
            $user,
            $supplierReference
        ) {
            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if (!$order->canBeSent()) {
                throw new RuntimeException(
                    'Only approved purchase orders can be marked as sent.'
                );
            }

            $order->status = 'sent';
            $order->sent_at = now();
            $order->updated_by = $user->id;

            if ($supplierReference !== null) {
                $order->supplier_reference = trim($supplierReference);
            }

            $order->save();

            return $order->fresh([
                'supplier',
                'items.medicine',
            ]);
        });
    }

    /**
     * Cancel an eligible purchase order.
     *
     * Any quantities already received remain in inventory.
     * Only outstanding quantities are effectively cancelled.
     */
    public function cancel(
        PurchaseOrder $order,
        User $user,
        string $reason
    ): PurchaseOrder {
        return DB::transaction(function () use ($order, $user, $reason) {
            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if (!$order->canBeCancelled()) {
                throw new RuntimeException(
                    'This purchase order cannot be cancelled.'
                );
            }

            $reason = trim($reason);

            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => 'A cancellation reason is required.',
                ]);
            }

            $order->status = 'cancelled';
            $order->cancellation_reason = $reason;
            $order->cancelled_by = $user->id;
            $order->cancelled_at = now();
            $order->updated_by = $user->id;

            $order->save();

            return $order->fresh([
                'supplier',
                'items.medicine',
            ]);
        });
    }

    /**
     * Update purchase order receiving status.
     *
     * This method is intended for the Stock Receiving integration.
     * It does not create batches or change inventory quantities.
     */
    public function synchronizeReceivingStatus(
        PurchaseOrder $order,
        User $user
    ): PurchaseOrder {
        return DB::transaction(function () use ($order, $user) {
            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if (!in_array($order->status, [
                'sent',
                'partially_received',
            ], true)) {
                throw new RuntimeException(
                    'Receiving progress can only be synchronized for sent or partially received purchase orders.'
                );
            }

            $items = $order->items()
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw new RuntimeException(
                    'This purchase order has no items.'
                );
            }

            $hasReceived = false;
            $hasOutstanding = false;

            foreach ($items as $item) {
                $ordered = (float) $item->ordered_quantity;
                $received = (float) $item->received_quantity;

                if ($received < 0 || $received > $ordered) {
                    throw new RuntimeException(
                        "Invalid receiving quantity for {$item->medicine_name}."
                    );
                }

                if ($received > 0) {
                    $hasReceived = true;
                }

                if ($received < $ordered) {
                    $hasOutstanding = true;
                }
            }

            if (!$hasReceived) {
                $order->status = 'sent';
            } elseif ($hasOutstanding) {
                $order->status = 'partially_received';
            } else {
                $order->status = 'received';
            }

            $order->updated_by = $user->id;
            $order->save();

            return $order->fresh([
                'supplier',
                'items.medicine',
            ]);
        });
    }

    /**
     * Close a fully received purchase order.
     */
    public function complete(
        PurchaseOrder $order,
        User $user
    ): PurchaseOrder {
        return DB::transaction(function () use ($order, $user) {
            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if (!$order->isReceived()) {
                throw new RuntimeException(
                    'Only fully received purchase orders can be completed.'
                );
            }

            $order->status = 'completed';
            $order->completed_at = now();
            $order->updated_by = $user->id;
            $order->save();

            return $order->fresh([
                'supplier',
                'items.medicine',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Private Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Generate a unique purchase order number.
     */
    private function generateOrderNumber(): string
    {
        do {
            $number = 'PO-' . (string) Str::ulid();

        } while (
            PurchaseOrder::withTrashed()
                ->where('order_number', $number)
                ->exists()
        );

        return $number;
    }

    /**
     * Validate that the supplier exists and is active.
     */
    private function validateSupplier(mixed $supplierId): Supplier
    {
        if (!$supplierId) {
            throw ValidationException::withMessages([
                'supplier_id' => 'Select a supplier for this purchase order.',
            ]);
        }

        $supplier = Supplier::query()
            ->find($supplierId);

        if (!$supplier) {
            throw ValidationException::withMessages([
                'supplier_id' => 'The selected supplier does not exist.',
            ]);
        }

        if (!$supplier->is_active) {
            throw ValidationException::withMessages([
                'supplier_id' => 'The selected supplier is inactive.',
            ]);
        }

        return $supplier;
    }

    /**
     * Prepare permitted purchase order header attributes.
     */
    private function orderAttributes(array $data): array
    {
        $shippingCost = $this->nonNegativeAmount(
            $data['shipping_cost'] ?? 0,
            'shipping_cost'
        );

        $otherCharges = $this->nonNegativeAmount(
            $data['other_charges'] ?? 0,
            'other_charges'
        );

        $exchangeRate = (float) ($data['exchange_rate'] ?? 1);

        if ($exchangeRate <= 0) {
            throw ValidationException::withMessages([
                'exchange_rate' => 'The exchange rate must be greater than zero.',
            ]);
        }

        $currency = strtoupper(trim($data['currency'] ?? 'KES'));

        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            throw ValidationException::withMessages([
                'currency' => 'Enter a valid three-letter currency code.',
            ]);
        }

        return [
            'supplier_id' => $data['supplier_id'],
            'order_date' => $data['order_date'] ?? today(),
            'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
            'currency' => $currency,
            'exchange_rate' => $exchangeRate,
            'shipping_cost' => $shippingCost,
            'other_charges' => $otherCharges,
            'supplier_reference' => $data['supplier_reference'] ?? null,
            'delivery_address' => $data['delivery_address'] ?? null,
            'delivery_contact_person' => $data['delivery_contact_person'] ?? null,
            'delivery_contact_phone' => $data['delivery_contact_phone'] ?? null,
            'payment_terms' => $data['payment_terms'] ?? null,
            'delivery_terms' => $data['delivery_terms'] ?? null,
            'notes' => $data['notes'] ?? null,
            'internal_notes' => $data['internal_notes'] ?? null,
        ];
    }

    /**
     * Replace all order lines with the submitted lines.
     */
    private function replaceItems(
        PurchaseOrder $order,
        array $items
    ): void {
        if (!is_array($items)) {
            throw ValidationException::withMessages([
                'items' => 'Purchase order items must be a valid list.',
            ]);
        }

        $order->items()->delete();

        foreach (array_values($items) as $index => $line) {
            if (!is_array($line)) {
                throw ValidationException::withMessages([
                    "items.{$index}" => 'Invalid purchase order item.',
                ]);
            }

            $medicineId = $line['medicine_id'] ?? null;

            $medicine = Medicine::query()
                ->find($medicineId);

            if (!$medicine || !$medicine->is_active) {
                throw ValidationException::withMessages([
                    "items.{$index}.medicine_id" =>
                        'Select an active medicine.',
                ]);
            }

            $quantity = (float) ($line['ordered_quantity'] ?? 0);
            $unitPrice = $this->nonNegativeAmount(
                $line['unit_price'] ?? 0,
                "items.{$index}.unit_price"
            );

            if (!is_finite($quantity) || $quantity <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.ordered_quantity" =>
                        'The ordered quantity must be greater than zero.',
                ]);
            }

            $discountPercentage = (float) (
                $line['discount_percentage'] ?? 0
            );

            $taxRate = (float) ($line['tax_rate'] ?? 0);

            if (
                !is_finite($discountPercentage)
                || $discountPercentage < 0
                || $discountPercentage > 100
            ) {
                throw ValidationException::withMessages([
                    "items.{$index}.discount_percentage" =>
                        'Discount percentage must be between 0 and 100.',
                ]);
            }

            if (
                !is_finite($taxRate)
                || $taxRate < 0
                || $taxRate > 100
            ) {
                throw ValidationException::withMessages([
                    "items.{$index}.tax_rate" =>
                        'Tax rate must be between 0 and 100.',
                ]);
            }

            $subtotal = round($quantity * $unitPrice, 2);

            $discountAmount = round(
                $subtotal * ($discountPercentage / 100),
                2
            );

            $taxableAmount = max(
                0,
                $subtotal - $discountAmount
            );

            $taxAmount = round(
                $taxableAmount * ($taxRate / 100),
                2
            );

            $lineTotal = round(
                $taxableAmount + $taxAmount,
                2
            );

            $unit = trim(
                (string) ($line['unit'] ?? $medicine->base_unit ?? 'unit')
            );

            if ($unit === '') {
                $unit = 'unit';
            }

            PurchaseOrderItem::create([
                'purchase_order_id' => $order->id,
                'medicine_id' => $medicine->id,

                // Snapshot medicine details at order creation.
                'medicine_code' => $medicine->medicine_code,
                'medicine_name' => $medicine->name,
                'strength' => $medicine->strength,
                'unit' => $unit,

                'ordered_quantity' => round($quantity, 3),
                'received_quantity' => 0,

                'unit_price' => $unitPrice,

                'discount_percentage' => $discountPercentage,
                'discount_amount' => $discountAmount,

                'tax_name' => $line['tax_name'] ?? null,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,

                'line_subtotal' => $subtotal,
                'line_total' => $lineTotal,

                'expected_delivery_date' =>
                    $line['expected_delivery_date'] ?? null,

                'description' => $line['description'] ?? null,
                'notes' => $line['notes'] ?? null,
                'sort_order' => $index,
            ]);
        }
    }

    /**
     * Validate the existing purchase order lines before submission or approval.
     */
    private function validateOrderItems(PurchaseOrder $order): void
    {
        $items = $order->items()->get();

        if ($items->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Add at least one medicine before continuing.',
            ]);
        }

        foreach ($items as $item) {
            if (
                (float) $item->ordered_quantity <= 0
                || (float) $item->unit_price < 0
            ) {
                throw new RuntimeException(
                    "Invalid quantity or price for {$item->medicine_name}."
                );
            }
        }
    }

    /**
     * Validate a non-negative monetary amount.
     */
    private function nonNegativeAmount(
        mixed $value,
        string $field
    ): float {
        if (!is_numeric($value)) {
            throw ValidationException::withMessages([
                $field => 'Enter a valid numeric amount.',
            ]);
        }

        $amount = (float) $value;

        if (!is_finite($amount) || $amount < 0) {
            throw ValidationException::withMessages([
                $field => 'The amount cannot be negative.',
            ]);
        }

        return round($amount, 2);
    }
}
