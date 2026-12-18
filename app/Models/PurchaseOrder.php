<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseOrder extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'order_number',
        'supplier_id',
        'order_date',
        'expected_delivery_date',
        'status',
        'currency',
        'exchange_rate',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'shipping_cost',
        'other_charges',
        'grand_total',
        'supplier_reference',
        'delivery_address',
        'delivery_contact_person',
        'delivery_contact_phone',
        'payment_terms',
        'delivery_terms',
        'notes',
        'internal_notes',
        'approval_notes',
        'rejection_reason',
        'cancellation_reason',
        'submitted_at',
        'approved_at',
        'rejected_at',
        'sent_at',
        'completed_at',
        'cancelled_at',
        'created_by',
        'updated_by',
        'submitted_by',
        'approved_by',
        'rejected_by',
        'cancelled_by',
    ];

    protected $casts = [
        'order_date' => 'date',
        'expected_delivery_date' => 'date',

        'exchange_rate' => 'decimal:6',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'other_charges' => 'decimal:2',
        'grand_total' => 'decimal:2',

        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'sent_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class)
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
    | Status Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', 'draft');
    }

    public function scopePendingApproval(Builder $query): Builder
    {
        return $query->where('status', 'pending_approval');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function scopeSent(Builder $query): Builder
    {
        return $query->where('status', 'sent');
    }

    public function scopePartiallyReceived(Builder $query): Builder
    {
        return $query->where('status', 'partially_received');
    }

    public function scopeReceived(Builder $query): Builder
    {
        return $query->where('status', 'received');
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', 'completed');
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', 'rejected');
    }

    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', 'cancelled');
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query
            ->whereNotNull('expected_delivery_date')
            ->whereDate('expected_delivery_date', '<', today())
            ->whereIn('status', [
                'approved',
                'sent',
                'partially_received',
            ]);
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

    public function isPendingApproval(): bool
    {
        return $this->status === 'pending_approval';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isSent(): bool
    {
        return $this->status === 'sent';
    }

    public function isPartiallyReceived(): bool
    {
        return $this->status === 'partially_received';
    }

    public function isReceived(): bool
    {
        return $this->status === 'received';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function canBeEdited(): bool
    {
        return $this->isDraft() || $this->isRejected();
    }

    public function canBeSubmitted(): bool
    {
        return $this->canBeEdited() && $this->items()->exists();
    }

    public function canBeApproved(): bool
    {
        return $this->isPendingApproval();
    }

    public function canBeSent(): bool
    {
        return $this->isApproved();
    }

    public function canReceive(): bool
    {
        return in_array($this->status, [
            'approved',
            'sent',
            'partially_received',
        ], true);
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, [
            'draft',
            'pending_approval',
            'approved',
            'sent',
            'partially_received',
        ], true);
    }

    /*
    |--------------------------------------------------------------------------
    | Receiving Progress
    |--------------------------------------------------------------------------
    */

    public function getTotalOrderedQuantityAttribute(): float
    {
        return (float) $this->items()->sum('ordered_quantity');
    }

    public function getTotalReceivedQuantityAttribute(): float
    {
        return (float) $this->items()->sum('received_quantity');
    }

    public function getTotalOutstandingQuantityAttribute(): float
    {
        return max(
            0,
            $this->total_ordered_quantity - $this->total_received_quantity
        );
    }

    public function getReceivingProgressAttribute(): float
    {
        $ordered = $this->total_ordered_quantity;

        if ($ordered <= 0) {
            return 0;
        }

        return min(
            100,
            round(
                ($this->total_received_quantity / $ordered) * 100,
                2
            )
        );
    }

    public function getItemsCountAttribute(): int
    {
        return $this->items()->count();
    }

    public function getHasOutstandingItemsAttribute(): bool
    {
        return $this->items()
            ->whereColumn('received_quantity', '<', 'ordered_quantity')
            ->exists();
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->expected_delivery_date !== null
            && $this->expected_delivery_date->isPast()
            && $this->canReceive();
    }

    /*
    |--------------------------------------------------------------------------
    | Financial Helpers
    |--------------------------------------------------------------------------
    */

    public function recalculateTotals(): void
    {
        $subtotal = (float) $this->items()
            ->sum('line_subtotal');

        $discount = (float) $this->items()
            ->sum('discount_amount');

        $tax = (float) $this->items()
            ->sum('tax_amount');

        $shipping = (float) $this->shipping_cost;
        $otherCharges = (float) $this->other_charges;

        $this->subtotal = round($subtotal, 2);
        $this->discount_amount = round($discount, 2);
        $this->tax_amount = round($tax, 2);

        $this->grand_total = round(
            $subtotal - $discount + $tax + $shipping + $otherCharges,
            2
        );

        $this->save();
    }
}
