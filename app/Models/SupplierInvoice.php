<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SupplierInvoice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'invoice_number',
        'supplier_id',
        'supplier_invoice_number',
        'invoice_date',
        'due_date',
        'stock_receipt_id',
        'supplier_reference',
        'currency',
        'exchange_rate',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'shipping_cost',
        'other_charges',
        'grand_total',
        'paid_amount',
        'balance_due',
        'status',
        'payment_status',
        'attachment_path',
        'attachment_original_name',
        'description',
        'notes',
        'internal_notes',
        'submitted_at',
        'submitted_by',
        'approved_at',
        'approved_by',
        'approval_notes',
        'rejected_at',
        'rejected_by',
        'rejection_reason',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'due_date' => 'date',

            'exchange_rate' => 'decimal:6',

            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'other_charges' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'balance_due' => 'decimal:2',

            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function stockReceipt(): BelongsTo
    {
        return $this->belongsTo(StockReceipt::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SupplierInvoiceItem::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejecter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', 'draft');
    }

    public function scopeSubmitted(Builder $query): Builder
    {
        return $query->where('status', 'submitted');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function scopePartiallyPaid(Builder $query): Builder
    {
        return $query->where('payment_status', 'partially_paid');
    }

    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->where('payment_status', 'unpaid');
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('payment_status', 'paid');
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', today())
            ->where('balance_due', '>', 0)
            ->whereIn('status', ['approved', 'partially_paid']);
    }

    public function scopeForSupplier(
        Builder $query,
        int $supplierId
    ): Builder {
        return $query->where('supplier_id', $supplierId);
    }

    public function scopeBetweenDates(
        Builder $query,
        $from,
        $to
    ): Builder {
        return $query->whereBetween('invoice_date', [$from, $to]);
    }

    /*
    |--------------------------------------------------------------------------
    | Invoice Calculations
    |--------------------------------------------------------------------------
    */

    /**
     * Recalculate invoice totals from its line items.
     *
     * Shipping and other charges are added separately.
     * This method does not update inventory or record payments.
     */
    public function recalculateTotals(): void
    {
        $this->loadMissing('items');

        $subtotal = (float) $this->items->sum('line_subtotal');
        $discount = (float) $this->items->sum('discount_amount');
        $tax = (float) $this->items->sum('tax_amount');

        $shipping = (float) $this->shipping_cost;
        $otherCharges = (float) $this->other_charges;

        $grandTotal = max(
            0,
            $subtotal - $discount + $tax + $shipping + $otherCharges
        );

        $paidAmount = min(
            max(0, (float) $this->paid_amount),
            $grandTotal
        );

        $this->forceFill([
            'subtotal' => round($subtotal, 2),
            'discount_amount' => round($discount, 2),
            'tax_amount' => round($tax, 2),
            'grand_total' => round($grandTotal, 2),
            'paid_amount' => round($paidAmount, 2),
            'balance_due' => round(max(0, $grandTotal - $paidAmount), 2),
        ]);

        $this->syncPaymentStatus();

        $this->save();
    }

    /**
     * Synchronize payment status with invoice balance.
     */
    public function syncPaymentStatus(): void
    {
        $grandTotal = round((float) $this->grand_total, 2);
        $paidAmount = round((float) $this->paid_amount, 2);

        if ($paidAmount <= 0) {
            $paymentStatus = 'unpaid';
        } elseif ($grandTotal > 0 && $paidAmount >= $grandTotal) {
            $paymentStatus = 'paid';
        } else {
            $paymentStatus = 'partially_paid';
        }

        $this->payment_status = $paymentStatus;
        $this->balance_due = round(
            max(0, $grandTotal - $paidAmount),
            2
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Status Helpers
    |--------------------------------------------------------------------------
    */

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isSubmitted(): bool
    {
        return $this->status === 'submitted';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function isPartiallyPaid(): bool
    {
        return $this->payment_status === 'partially_paid';
    }

    public function isOverdue(): bool
    {
        return $this->due_date !== null
            && $this->due_date->lt(today())
            && (float) $this->balance_due > 0
            && in_array($this->status, ['approved'], true);
    }

    public function canBeEdited(): bool
    {
        return $this->status === 'draft';
    }

    public function canBeSubmitted(): bool
    {
        return $this->status === 'draft'
            && $this->items()->exists();
    }

    public function canBeApproved(): bool
    {
        return $this->status === 'submitted';
    }

    public function canBeRejected(): bool
    {
        return $this->status === 'submitted';
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['draft', 'submitted'], true);
    }

    public function canReceivePayment(): bool
    {
        return $this->status === 'approved'
            && (float) $this->balance_due > 0;
    }

    /*
    |--------------------------------------------------------------------------
    | Display Helpers
    |--------------------------------------------------------------------------
    */

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'submitted' => 'Awaiting Approval',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'cancelled' => 'Cancelled',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return match ($this->payment_status) {
            'unpaid' => 'Unpaid',
            'partially_paid' => 'Partially Paid',
            'paid' => 'Paid',
            default => ucfirst(str_replace('_', ' ', $this->payment_status)),
        };
    }

    public function getFormattedGrandTotalAttribute(): string
    {
        return $this->currency . ' ' .
            number_format((float) $this->grand_total, 2);
    }

    public function getFormattedBalanceDueAttribute(): string
    {
        return $this->currency . ' ' .
            number_format((float) $this->balance_due, 2);
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->isOverdue();
    }
}
