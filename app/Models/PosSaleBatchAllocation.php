<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PosSaleBatchAllocation extends Model
{
    protected $fillable = [
        'pos_sale_item_id',
        'inventory_batch_id',
        'quantity',
        'unit_cost',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'unit_cost' => 'decimal:2',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function saleItem(): BelongsTo
    {
        return $this->belongsTo(
            PosSaleItem::class,
            'pos_sale_item_id'
        );
    }

    public function inventoryBatch(): BelongsTo
    {
        return $this->belongsTo(
            InventoryBatch::class,
            'inventory_batch_id'
        );
    }
}
