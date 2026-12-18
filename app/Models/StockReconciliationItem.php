<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockReconciliationItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'stock_reconciliation_id',
        'medicine_id',
        'inventory_batch_id',

        // Original inventory snapshot
        'batch_number',
        'expiry_date',
        'system_available_quantity',
        'reserved_quantity',
        'system_physical_quantity',

        // Physical counting
        'first_count_quantity',
        'recount_quantity',
        'final_count_quantity',

        // Calculated variance
        'variance_quantity',
        'unit_cost',
        'variance_value',

        // Counting status and accountability
        'count_status',
        'counted_by',
        'counted_at',
        'recounted_by',
        'recounted_at',

        // Investigation details
        'variance_reason',
        'notes',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',

            'system_available_quantity' => 'decimal:3',
            'reserved_quantity' => 'decimal:3',
            'system_physical_quantity' => 'decimal:3',

            'first_count_quantity' => 'decimal:3',
            'recount_quantity' => 'decimal:3',
            'final_count_quantity' => 'decimal:3',

            'variance_quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'variance_value' => 'decimal:2',

            'counted_at' => 'datetime',
            'recounted_at' => 'datetime',

            'sort_order' => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function reconciliation(): BelongsTo
    {
        return $this->belongsTo(
            StockReconciliation::class,
            'stock_reconciliation_id'
        );
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function inventoryBatch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class);
    }

    public function counter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counted_by');
    }

    public function recounter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recounted_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopePending($query)
    {
        return $query->where('count_status', 'pending');
    }

    public function scopeCounted($query)
    {
        return $query->where('count_status', 'counted');
    }

    public function scopeRequiresRecount($query)
    {
        return $query->where('count_status', 'recount_required');
    }

    public function scopeWithVariance($query)
    {
        return $query->whereNotNull('variance_quantity')
            ->where('variance_quantity', '!=', 0);
    }

    public function scopeShortages($query)
    {
        return $query->where('variance_quantity', '<', 0);
    }

    public function scopeExcesses($query)
    {
        return $query->where('variance_quantity', '>', 0);
    }

    /*
    |--------------------------------------------------------------------------
    | Counting Helpers
    |--------------------------------------------------------------------------
    */

    public function isCounted(): bool
    {
        return $this->final_count_quantity !== null;
    }

    public function requiresRecount(): bool
    {
        return $this->count_status === 'recount_required';
    }

    public function hasVariance(): bool
    {
        return $this->variance_quantity !== null
            && (float) $this->variance_quantity !== 0.0;
    }

    public function isShortage(): bool
    {
        return (float) ($this->variance_quantity ?? 0) < 0;
    }

    public function isExcess(): bool
    {
        return (float) ($this->variance_quantity ?? 0) > 0;
    }

    /*
    |--------------------------------------------------------------------------
    | Calculated Accessors
    |--------------------------------------------------------------------------
    */

    public function getCountedAvailableQuantityAttribute(): ?float
    {
        if ($this->final_count_quantity === null) {
            return null;
        }

        return round(
            (float) $this->final_count_quantity
            - (float) $this->reserved_quantity,
            3
        );
    }

    public function getVarianceTypeAttribute(): string
    {
        $variance = (float) ($this->variance_quantity ?? 0);

        if ($variance < 0) {
            return 'shortage';
        }

        if ($variance > 0) {
            return 'excess';
        }

        return 'matched';
    }
}
