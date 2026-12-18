<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PosSale extends Model
{
    protected $fillable = [
        'sale_number',
        'pos_session_id',
        'customer_id',
        'sale_status',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'total_amount',
        'amount_paid',
        'balance_due',
        'payment_status',
        'notes',
        'sold_at',
        'created_by',
        'completed_by',
        'voided_by',
        'voided_at',
        'void_reason',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'balance_due' => 'decimal:2',
        'sold_at' => 'datetime',
        'voided_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (PosSale $sale) {
            if (empty($sale->sale_number)) {
                $sale->sale_number = 'SALE-' .
                    now()->format('Ymd') . '-' .
                    strtoupper(substr((string) Str::ulid(), -8));
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function session(): BelongsTo
    {
        return $this->belongsTo(PosSession::class, 'pos_session_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(PatientCustomer::class, 'customer_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PosSaleItem::class, 'pos_sale_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PosSalePayment::class, 'pos_sale_id');
    }

    public function paymentAllocations(): HasMany
    {
        return $this->hasMany(
            CustomerPaymentAllocation::class,
            'pos_sale_id'
        );
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(PosSaleAuditLog::class, 'pos_sale_id')
            ->orderBy('performed_at');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('sale_status', 'draft');
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('sale_status', 'completed');
    }

    public function scopeCredit(Builder $query): Builder
    {
        return $query->where('sale_status', 'credit');
    }

    public function scopeVoided(Builder $query): Builder
    {
        return $query->where('sale_status', 'voided');
    }

    /**
     * Outstanding credit sales, including older records that were
     * incorrectly stored as completed while still having a balance.
     */
    public function scopeOutstanding(Builder $query): Builder
    {
        return $query->whereIn('sale_status', ['credit', 'completed'])
            ->where('balance_due', '>', 0);
    }

    public function scopeForSession(Builder $query, int $sessionId): Builder
    {
        return $query->where('pos_session_id', $sessionId);
    }

    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if (blank($search)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($search) {
            $q->where('sale_number', 'like', "%{$search}%")
                ->orWhereHas('customer', function (Builder $customerQuery) use ($search) {
                    $customerQuery->where(function (Builder $nameQuery) use ($search) {
                        $nameQuery->where('first_name', 'like', "%{$search}%")
                            ->orWhere('middle_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
                });
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function isDraft(): bool
    {
        return $this->sale_status === 'draft';
    }

    public function isCompleted(): bool
    {
        return $this->sale_status === 'completed';
    }

    public function isCredit(): bool
    {
        return $this->sale_status === 'credit';
    }

    public function isVoided(): bool
    {
        return $this->sale_status === 'voided';
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function isFullyPaid(): bool
    {
        return (float) $this->balance_due <= 0;
    }

    public function hasOutstandingBalance(): bool
    {
        return (float) $this->balance_due > 0;
    }
}
