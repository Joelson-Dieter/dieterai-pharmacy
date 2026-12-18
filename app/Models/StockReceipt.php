<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockReceipt extends Model
{
    use HasFactory;

    protected $fillable = [
        'receipt_number',
        'supplier_id',
        'supplier_invoice_number',
        'purchase_order_number',
        'delivery_note_number',
        'received_at',
        'status',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'total_amount',
        'notes',
        'received_by',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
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

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockReceiptItem::class)
            ->orderBy('sort_order')
            ->orderBy('id');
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

    public function scopeConfirmed(Builder $query): Builder
    {
        return $query->where('status', 'confirmed');
    }

    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', 'cancelled');
    }

    public function scopeForSupplier(
        Builder $query,
        int $supplierId
    ): Builder {
        return $query->where('supplier_id', $supplierId);
    }

    public function scopeReceivedBetween(
        Builder $query,
        $from,
        $to
    ): Builder {
        return $query->whereBetween('received_at', [$from, $to]);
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

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function canBeEdited(): bool
    {
        return $this->isDraft();
    }

    public function canBeConfirmed(): bool
    {
        return $this->isDraft()
            && $this->items()->exists();
    }

    public function canBeCancelled(): bool
    {
        return $this->isDraft();
    }

    /*
    |--------------------------------------------------------------------------
    | Quantity Accessors
    |--------------------------------------------------------------------------
    */

    /**
     * Number of receipt lines.
     */
    public function getTotalItemsAttribute(): int
    {
        if ($this->relationLoaded('items')) {
            return $this->items->count();
        }

        return $this->items()->count();
    }

    /**
     * Total quantity delivered, including free units.
     */
    public function getTotalDeliveredQuantityAttribute(): float
    {
        if ($this->relationLoaded('items')) {
            return round(
                (float) $this->items->sum(
                    fn (StockReceiptItem $item) =>
                        $item->total_delivered_quantity
                ),
                3
            );
        }

        $totals = $this->items()
            ->selectRaw(
                'COALESCE(SUM(quantity_received + quantity_free), 0) as total'
            )
            ->value('total');

        return round((float) $totals, 3);
    }

    /**
     * Total accepted quantity that enters inventory.
     */
    public function getTotalAcceptedQuantityAttribute(): float
    {
        if ($this->relationLoaded('items')) {
            return round(
                (float) $this->items->sum(
                    fn (StockReceiptItem $item) =>
                        $item->accepted_quantity
                ),
                3
            );
        }

        $totals = $this->items()
            ->selectRaw(
                'COALESCE(SUM(quantity_received + quantity_free - quantity_rejected), 0) as total'
            )
            ->value('total');

        return round(max(0, (float) $totals), 3);
    }

    /**
     * Total quantity rejected by the pharmacy.
     */
    public function getTotalRejectedQuantityAttribute(): float
    {
        if ($this->relationLoaded('items')) {
            return round(
                (float) $this->items->sum('quantity_rejected'),
                3
            );
        }

        return round(
            (float) $this->items()->sum('quantity_rejected'),
            3
        );
    }

    /**
     * Backward-compatible total quantity accessor.
     *
     * Represents total delivered quantity, not accepted stock.
     */
    public function getTotalQuantityAttribute(): float
    {
        return $this->total_delivered_quantity;
    }

    /*
    |--------------------------------------------------------------------------
    | Financial Accessors
    |--------------------------------------------------------------------------
    */

    public function getTotalDiscountAttribute(): float
    {
        return (float) $this->discount_amount;
    }

    public function getTotalTaxAttribute(): float
    {
        return (float) $this->tax_amount;
    }

    public function getFormattedTotalAttribute(): string
    {
        return 'KSh ' . number_format(
            (float) $this->total_amount,
            2
        );
    }

    /*
    |--------------------------------------------------------------------------
    | General Helpers
    |--------------------------------------------------------------------------
    */

    public function getIsStandaloneAttribute(): bool
    {
        return true;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'confirmed' => 'Confirmed',
            'cancelled' => 'Cancelled',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'warning',
            'confirmed' => 'success',
            'cancelled' => 'danger',
            default => 'secondary',
        };
    }
}
