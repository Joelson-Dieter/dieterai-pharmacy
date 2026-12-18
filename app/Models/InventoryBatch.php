<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;


class InventoryBatch extends Model
{
    protected $fillable = [
        'batch_code',
        'medicine_id',
        'supplier_id',
        'batch_number',
        'barcode',
        'manufacturing_date',
        'expiry_date',
        'received_quantity',
        'available_quantity',
        'reserved_quantity',
        'purchase_price',
        'selling_price',
        'received_date',
        'supplier_invoice_number',
        'purchase_order_number',
        'storage_location',
        'status',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'manufacturing_date' => 'date',
            'expiry_date' => 'date',
            'received_date' => 'date',
            'received_quantity' => 'decimal:3',
            'available_quantity' => 'decimal:3',
            'reserved_quantity' => 'decimal:3',
            'purchase_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (InventoryBatch $batch) {
            if (empty($batch->batch_code)) {
                $batch->batch_code = 'TMP-' . strtoupper(Str::random(12));
            }
        });

        static::created(function (InventoryBatch $batch) {
            if (str_starts_with($batch->batch_code, 'TMP-')) {
                $batch->batch_code = 'BAT-' .
                    str_pad($batch->id, 6, '0', STR_PAD_LEFT);

                $batch->saveQuietly();
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function receiptItems(): HasMany
    {
        return $this->hasMany(StockReceiptItem::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function dispensingItems(): HasMany
    {
        return $this->hasMany(DispensingItem::class);
    }

    public function adjustmentItems(): HasMany
    {
        return $this->hasMany(StockAdjustmentItem::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', 'active')
            ->whereDate('expiry_date', '>=', today())
            ->where('available_quantity', '>', 0);
    }

    public function scopeExpiringSoon(
        Builder $query,
        int $days = 90
    ): Builder {
        return $query->where('status', 'active')
            ->whereDate('expiry_date', '>=', today())
            ->whereDate('expiry_date', '<=', today()->addDays($days));
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereDate('expiry_date', '<', today());
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    public function getIsExpiredAttribute(): bool
    {
        return $this->expiry_date !== null
            && $this->expiry_date->lt(today());
    }

    public function getIsExpiringSoonAttribute(): bool
    {
        return $this->expiry_date !== null
            && !$this->is_expired
            && $this->expiry_date->lte(today()->addDays(90));
    }

    public function getStockValueAttribute(): float
    {
        return (float) $this->available_quantity
            * (float) $this->purchase_price;
    }

    public function getTotalPhysicalQuantityAttribute(): float
    {
        return (float) $this->available_quantity
            + (float) $this->reserved_quantity;
    }

    /*
    |--------------------------------------------------------------------------
    | Business Logic
    |--------------------------------------------------------------------------
    */

    public function isAvailableForDispensing(): bool
    {
        return $this->status === 'active'
            && !$this->is_expired
            && (float) $this->available_quantity > 0;
    }
  public function expiryAlerts(): HasMany
{
    return $this->hasMany(ExpiryAlert::class);
}

  public function expiryActions(): HasMany
  {
    return $this->hasMany(ExpiryAction::class);
  }
}
