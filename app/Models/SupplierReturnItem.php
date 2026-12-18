<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierReturnItem extends Model
{
    protected $fillable = [
        'supplier_return_id',
        'medicine_id',
        'inventory_batch_id',
        'medicine_code',
        'medicine_name',
        'strength',
        'batch_number',
        'expiry_date',
        'quantity',
        'unit',
        'unit_cost',
        'line_total',
        'return_reason',
        'item_condition',
        'description',
        'notes',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'line_total' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function supplierReturn(): BelongsTo
    {
        return $this->belongsTo(SupplierReturn::class);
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
    | Calculation Helpers
    |--------------------------------------------------------------------------
    */

    public function calculateLineTotal(): float
    {
        return round(
            (float) $this->quantity * (float) $this->unit_cost,
            2
        );
    }

    public function updateLineTotal(): void
    {
        $this->line_total = $this->calculateLineTotal();

        $this->save();
    }

    /*
    |--------------------------------------------------------------------------
    | Display Helpers
    |--------------------------------------------------------------------------
    */

    public function getFormattedUnitCostAttribute(): string
    {
        return 'KES ' . number_format(
            (float) $this->unit_cost,
            2
        );
    }

    public function getFormattedLineTotalAttribute(): string
    {
        return 'KES ' . number_format(
            (float) $this->line_total,
            2
        );
    }

    public function getFormattedQuantityAttribute(): string
    {
        return number_format(
            (float) $this->quantity,
            3
        );
    }
}
