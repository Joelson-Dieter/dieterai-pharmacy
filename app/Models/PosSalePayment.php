<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PosSalePayment extends Model
{
    protected $fillable = [
        'pos_sale_id',
        'payment_number',
        'payment_method',
        'payment_status',
        'amount',
        'transaction_reference',
        'provider_reference',
        'payer_reference',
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
        static::creating(function (PosSalePayment $payment) {
            if (empty($payment->payment_number)) {
                $payment->payment_number = 'PAY-' .
                    now()->format('Ymd') . '-' .
                    strtoupper(substr((string) Str::ulid(), -8));
            }

            if (empty($payment->payment_status)) {
                $payment->payment_status = 'pending';
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function sale(): BelongsTo
    {
        return $this->belongsTo(PosSale::class, 'pos_sale_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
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

    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('payment_status', 'failed');
    }

    public function scopeByMethod(Builder $query, string $method): Builder
    {
        return $query->where('payment_method', $method);
    }

    public function scopeMpesa(Builder $query): Builder
    {
        return $query->where('payment_method', 'mpesa');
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

    public function isPending(): bool
    {
        return $this->payment_status === 'pending';
    }

    public function isFailed(): bool
    {
        return $this->payment_status === 'failed';
    }

    public function isCash(): bool
    {
        return $this->payment_method === 'cash';
    }

    public function isMpesa(): bool
    {
        return $this->payment_method === 'mpesa';
    }
}
