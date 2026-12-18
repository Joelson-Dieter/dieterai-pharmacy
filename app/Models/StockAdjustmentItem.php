<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAdjustmentItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'stock_adjustment_id',
        'medicine_id',
        'inventory_batch_id',
        'system_quantity',
        'counted_quantity',
        'adjustment_quantity',
        'unit_cost',
        'adjustment_value',
        'reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'system_quantity' => 'decimal:3',
            'counted_quantity' => 'decimal:3',
            'adjustment_quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'adjustment_value' => 'decimal:2',
        ];
    }

    public function stockAdjustment(): BelongsTo
    {
        return $this->belongsTo(StockAdjustment::class);
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function inventoryBatch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class);
    }

    public function getCalculatedAdjustmentQuantityAttribute(): float
    {
        return (float) $this->counted_quantity
            - (float) $this->system_quantity;
    }

    public function getIsStockIncreaseAttribute(): bool
    {
        return (float) $this->adjustment_quantity > 0;
    }

    public function getIsStockDecreaseAttribute(): bool
    {
        return (float) $this->adjustment_quantity < 0;
    }

    public function getIsUnchangedAttribute(): bool
    {
        return (float) $this->adjustment_quantity === 0.0;
    }
}
