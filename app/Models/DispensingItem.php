<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DispensingItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'dispensing_id',
        'medicine_id',
        'prescription_item_id',
        'inventory_batch_id',
        'batch_number',
        'expiry_date',
        'quantity_prescribed',
        'quantity_dispensed',
        'quantity_unit',
        'unit_price',
        'discount_amount',
        'tax_amount',
        'line_total',
        'dosage_instructions',
        'pharmacist_notes',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'quantity_prescribed' => 'decimal:3',
            'quantity_dispensed' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function dispensing(): BelongsTo
    {
        return $this->belongsTo(Dispensing::class);
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function prescriptionItem(): BelongsTo
    {
        return $this->belongsTo(PrescriptionItem::class);
    }

    /**
     * Inventory batch relationship will be added
     * after the Inventory batch model is confirmed.
     */

    public function getTotalQuantityAttribute(): float
    {
        return (float) $this->quantity_dispensed;
    }

    public function getUnitPriceValueAttribute(): float
    {
        return (float) $this->unit_price;
    }

    public function getLineTotalValueAttribute(): float
    {
        return (float) $this->line_total;
    }
    public function inventoryBatch(): BelongsTo
{
    return $this->belongsTo(InventoryBatch::class);
}
}
