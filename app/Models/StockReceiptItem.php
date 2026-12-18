<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockReceiptItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'stock_receipt_id',
        'medicine_id',
        'inventory_batch_id',
        'batch_number',
        'manufacturing_date',
        'expiry_date',
        'quantity_received',
        'quantity_free',
        'quantity_rejected',
        'unit_purchase_price',
        'unit_selling_price',
        'discount_amount',
        'tax_amount',
        'line_total',
        'quantity_unit',
        'notes',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'manufacturing_date' => 'date',
            'expiry_date' => 'date',

            'quantity_received' => 'decimal:3',
            'quantity_free' => 'decimal:3',
            'quantity_rejected' => 'decimal:3',

            'unit_purchase_price' => 'decimal:2',
            'unit_selling_price' => 'decimal:2',

            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',

            'sort_order' => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function stockReceipt(): BelongsTo
    {
        return $this->belongsTo(StockReceipt::class);
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function inventoryBatch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Quantity Calculations
    |--------------------------------------------------------------------------
    */

    /**
     * Total physical quantity delivered before rejected units.
     */
    public function getTotalDeliveredQuantityAttribute(): float
    {
        return round(
            (float) $this->quantity_received
            + (float) $this->quantity_free,
            3
        );
    }

    /**
     * Accepted quantity includes free units and excludes rejected units.
     */
    public function getAcceptedQuantityAttribute(): float
    {
        return max(
            0,
            round(
                $this->total_delivered_quantity
                - (float) $this->quantity_rejected,
                3
            )
        );
    }

    /**
     * Percentage of delivered stock accepted.
     */
    public function getAcceptanceRateAttribute(): float
    {
        $delivered = $this->total_delivered_quantity;

        if ($delivered <= 0) {
            return 0;
        }

        return round(
            ($this->accepted_quantity / $delivered) * 100,
            2
        );
    }

    /**
     * Determine whether this item has accepted stock.
     */
    public function getHasAcceptedStockAttribute(): bool
    {
        return $this->accepted_quantity > 0;
    }

    /*
    |--------------------------------------------------------------------------
    | Financial Calculations
    |--------------------------------------------------------------------------
    */

    /**
     * Calculate billed subtotal.
     *
     * Free units are not included in the supplier's billed quantity.
     */
    public function getCalculatedSubtotalAttribute(): float
    {
        return round(
            (float) $this->quantity_received
            * (float) $this->unit_purchase_price,
            2
        );
    }

    /**
     * Calculate line total after discount and tax.
     */
    public function getCalculatedLineTotalAttribute(): float
    {
        $subtotal = $this->calculated_subtotal;

        $discount = (float) $this->discount_amount;
        $tax = (float) $this->tax_amount;

        return round(
            max(0, $subtotal - $discount) + $tax,
            2
        );
    }

    /**
     * Calculate effective purchase cost per accepted unit.
     *
     * This includes the effect of free units and discounts.
     */
    public function getEffectiveUnitCostAttribute(): float
    {
        $acceptedQuantity = $this->accepted_quantity;

        if ($acceptedQuantity <= 0) {
            return 0;
        }

        $netCost = max(
            0,
            $this->calculated_subtotal
            - (float) $this->discount_amount
        );

        return round(
            $netCost / $acceptedQuantity,
            4
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Status Helpers
    |--------------------------------------------------------------------------
    */

    public function isLinkedToInventoryBatch(): bool
    {
        return $this->inventory_batch_id !== null;
    }

    public function hasRejectedQuantity(): bool
    {
        return (float) $this->quantity_rejected > 0;
    }

    public function hasFreeQuantity(): bool
    {
        return (float) $this->quantity_free > 0;
    }
}
