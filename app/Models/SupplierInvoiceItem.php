<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierInvoiceItem extends Model
{
    protected $fillable = [
        'supplier_invoice_id',
        'item_type',
        'medicine_id',
        'medicine_code',
        'item_name',
        'description',
        'strength',
        'unit',
        'quantity',
        'unit_price',
        'discount_percentage',
        'discount_amount',
        'tax_name',
        'tax_rate',
        'tax_amount',
        'line_subtotal',
        'line_total',
        'supplier_item_reference',
        'sort_order',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'discount_percentage' => 'decimal:3',
            'discount_amount' => 'decimal:2',
            'tax_rate' => 'decimal:3',
            'tax_amount' => 'decimal:2',
            'line_subtotal' => 'decimal:2',
            'line_total' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function supplierInvoice(): BelongsTo
    {
        return $this->belongsTo(SupplierInvoice::class);
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Calculations
    |--------------------------------------------------------------------------
    */

    /**
     * Calculate and assign line amounts.
     *
     * Tax is calculated after the discount.
     * The tax rate is expressed as a percentage.
     */
    public function calculateAmounts(): void
    {
        $quantity = (float) $this->quantity;
        $unitPrice = (float) $this->unit_price;
        $discountPercentage = (float) $this->discount_percentage;
        $taxRate = (float) $this->tax_rate;

        if ($quantity < 0 || $unitPrice < 0) {
            throw new \InvalidArgumentException(
                'Quantity and unit price cannot be negative.'
            );
        }

        if ($discountPercentage < 0 || $discountPercentage > 100) {
            throw new \InvalidArgumentException(
                'Discount percentage must be between 0 and 100.'
            );
        }

        if ($taxRate < 0 || $taxRate > 100) {
            throw new \InvalidArgumentException(
                'Tax rate must be between 0 and 100.'
            );
        }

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
        $this->line_total = round($taxableAmount + $tax, 2);
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    public function getCalculatedSubtotalAttribute(): float
    {
        return round(
            (float) $this->quantity * (float) $this->unit_price,
            2
        );
    }

    public function getNetAmountAttribute(): float
    {
        return round(
            max(
                0,
                (float) $this->line_subtotal -
                (float) $this->discount_amount
            ),
            2
        );
    }

    public function getCalculatedLineTotalAttribute(): float
    {
        return round(
            (float) $this->line_subtotal
            - (float) $this->discount_amount
            + (float) $this->tax_amount,
            2
        );
    }

    public function getIsMedicineAttribute(): bool
    {
        return $this->item_type === 'medicine';
    }
}
