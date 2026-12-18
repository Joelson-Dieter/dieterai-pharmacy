<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrderItem extends Model
{
    protected $fillable = [
        'purchase_order_id',
        'medicine_id',
        'medicine_code',
        'medicine_name',
        'strength',
        'unit',
        'ordered_quantity',
        'received_quantity',
        'unit_price',
        'discount_percentage',
        'discount_amount',
        'tax_name',
        'tax_rate',
        'tax_amount',
        'line_subtotal',
        'line_total',
        'expected_delivery_date',
        'description',
        'notes',
        'sort_order',
    ];

    protected $casts = [
        'ordered_quantity' => 'decimal:3',
        'received_quantity' => 'decimal:3',
        'unit_price' => 'decimal:2',
        'discount_percentage' => 'decimal:3',
        'discount_amount' => 'decimal:2',
        'tax_rate' => 'decimal:3',
        'tax_amount' => 'decimal:2',
        'line_subtotal' => 'decimal:2',
        'line_total' => 'decimal:2',
        'expected_delivery_date' => 'date',
        'sort_order' => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function stockReceiptItems(): HasMany
    {
        return $this->hasMany(
            StockReceiptItem::class,
            'purchase_order_item_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Quantity Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeOutstanding(Builder $query): Builder
    {
        return $query->whereColumn(
            'received_quantity',
            '<',
            'ordered_quantity'
        );
    }

    public function scopeFullyReceived(Builder $query): Builder
    {
        return $query->whereColumn(
            'received_quantity',
            '>=',
            'ordered_quantity'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Quantity Helpers
    |--------------------------------------------------------------------------
    */

    public function getOutstandingQuantityAttribute(): float
    {
        return max(
            0,
            (float) $this->ordered_quantity
                - (float) $this->received_quantity
        );
    }

    public function getIsFullyReceivedAttribute(): bool
    {
        return (float) $this->received_quantity
            >= (float) $this->ordered_quantity;
    }

    public function getReceivingProgressAttribute(): float
    {
        $ordered = (float) $this->ordered_quantity;

        if ($ordered <= 0) {
            return 0;
        }

        return min(
            100,
            round(
                ((float) $this->received_quantity / $ordered) * 100,
                2
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Financial Calculations
    |--------------------------------------------------------------------------
    */

    public function calculateTotals(): void
    {
        $quantity = (float) $this->ordered_quantity;
        $unitPrice = (float) $this->unit_price;

        $discountPercentage = (float) $this->discount_percentage;
        $taxRate = (float) $this->tax_rate;

        $subtotal = round($quantity * $unitPrice, 2);

        $discount = round(
            $subtotal * ($discountPercentage / 100),
            2
        );

        $taxableAmount = max(0, $subtotal - $discount);

        $tax = round(
            $taxableAmount * ($taxRate / 100),
            2
        );

        $this->line_subtotal = $subtotal;
        $this->discount_amount = $discount;
        $this->tax_amount = $tax;

        $this->line_total = round(
            $taxableAmount + $tax,
            2
        );
    }
}
