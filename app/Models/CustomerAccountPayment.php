<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CustomerAccountPayment extends Model
{
    protected $fillable = [
        'payment_number',
        'customer_id',
        'pos_session_id',
        'payment_method',
        'amount',
        'transaction_reference',
        'provider_reference',
        'payer_reference',
        'payment_status',
        'paid_at',
        'notes',
        'received_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (CustomerAccountPayment $payment) {
            if (empty($payment->payment_number)) {
                $payment->payment_number = 'CAP-' .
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

    public function customer(): BelongsTo
    {
        return $this->belongsTo(PatientCustomer::class, 'customer_id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(PosSession::class, 'pos_session_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(
            CustomerPaymentAllocation::class,
            'customer_account_payment_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('payment_status', 'completed');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('payment_status', 'pending');
    }

    public function scopeByMethod(Builder $query, string $method): Builder
    {
        return $query->where('payment_method', $method);
    }

    public function scopeForCustomer(
        Builder $query,
        int $customerId
    ): Builder {
        return $query->where('customer_id', $customerId);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function isCompleted(): bool
    {
        return $this->payment_status === 'completed';
    }

    public function isCash(): bool
    {
        return $this->payment_method === 'cash';
    }

    public function isMpesa(): bool
    {
        return $this->payment_method === 'mpesa';
    }

    public function getAllocatedAmountAttribute(): float
    {
        return (float) $this->allocations()
            ->sum('amount_allocated');
    }

    public function getUnallocatedAmountAttribute(): float
    {
        return max(
            0,
            (float) $this->amount - $this->allocated_amount
        );
    }
}
