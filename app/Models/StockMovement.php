<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'medicine_id',
        'inventory_batch_id',
        'movement_number',
        'movement_type',
        'quantity_before',
        'quantity_in',
        'quantity_out',
        'quantity_after',
        'unit_cost',
        'total_cost',
        'stock_receipt_id',
        'stock_receipt_item_id',
        'dispensing_id',
        'dispensing_item_id',
        'reference_type',
        'reference_id',
        'movement_date',
        'description',
        'performed_by',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity_before' => 'decimal:3',
            'quantity_in' => 'decimal:3',
            'quantity_out' => 'decimal:3',
            'quantity_after' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'movement_date' => 'datetime',
        ];
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function inventoryBatch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class);
    }

    public function stockReceipt(): BelongsTo
    {
        return $this->belongsTo(StockReceipt::class);
    }

    public function stockReceiptItem(): BelongsTo
    {
        return $this->belongsTo(StockReceiptItem::class);
    }

    public function dispensing(): BelongsTo
    {
        return $this->belongsTo(Dispensing::class);
    }

    public function dispensingItem(): BelongsTo
    {
        return $this->belongsTo(DispensingItem::class);
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeStockIn($query)
    {
        return $query->where('quantity_in', '>', 0);
    }

    public function scopeStockOut($query)
    {
        return $query->where('quantity_out', '>', 0);
    }

    public function scopeForMedicine($query, int $medicineId)
    {
        return $query->where('medicine_id', $medicineId);
    }

    public function scopeForBatch($query, int $batchId)
    {
        return $query->where('inventory_batch_id', $batchId);
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('movement_type', $type);
    }

    public function getIsStockInAttribute(): bool
    {
        return (float) $this->quantity_in > 0;
    }

    public function getIsStockOutAttribute(): bool
    {
        return (float) $this->quantity_out > 0;
    }

    public function getNetQuantityAttribute(): float
    {
        return (float) $this->quantity_in
            - (float) $this->quantity_out;
    }
}
