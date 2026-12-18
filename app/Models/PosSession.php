<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PosSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_number',
        'pos_register_id',
        'status',
        'opening_float',
        'opened_at',
        'opened_by',
        'opening_notes',
        'cash_sales_total',
        'cash_refunds_total',
        'cash_in_total',
        'cash_out_total',
        'expected_cash',
        'actual_cash',
        'cash_variance',
        'closed_at',
        'closed_by',
        'closing_notes',
    ];

    protected function casts(): array
    {
        return [
            'opening_float' => 'decimal:2',
            'cash_sales_total' => 'decimal:2',
            'cash_refunds_total' => 'decimal:2',
            'cash_in_total' => 'decimal:2',
            'cash_out_total' => 'decimal:2',
            'expected_cash' => 'decimal:2',
            'actual_cash' => 'decimal:2',
            'cash_variance' => 'decimal:2',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Model Events
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::creating(function (PosSession $session) {
            if (blank($session->session_number)) {
                $session->session_number = 'PSES-' .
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

    public function register(): BelongsTo
    {
        return $this->belongsTo(PosRegister::class, 'pos_register_id');
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function cashMovements(): HasMany
    {
        return $this->hasMany(PosCashMovement::class, 'pos_session_id');
    }

    public function customerAccountPayments(): HasMany
    {
        return $this->hasMany(
            CustomerAccountPayment::class,
            'pos_session_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', 'open');
    }

    public function scopeClosed(Builder $query): Builder
    {
        return $query->where('status', 'closed');
    }

    public function scopeForRegister(
        Builder $query,
        int $registerId
    ): Builder {
        return $query->where('pos_register_id', $registerId);
    }

    public function scopeForCashier(
        Builder $query,
        int $cashierId
    ): Builder {
        return $query->where('opened_by', $cashierId);
    }

    public function scopeOpenedBetween(
        Builder $query,
        $startDate,
        $endDate
    ): Builder {
        return $query->whereBetween('opened_at', [
            $startDate,
            $endDate,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Reconciliation Calculations
    |--------------------------------------------------------------------------
    */

    public function calculateExpectedCash(): float
    {
        return round(
            (float) $this->opening_float
            + (float) $this->cash_sales_total
            - (float) $this->cash_refunds_total
            + (float) $this->cash_in_total
            - (float) $this->cash_out_total,
            2
        );
    }

    public function calculateCashVariance(float $actualCash): float
    {
        return round(
            $actualCash - $this->calculateExpectedCash(),
            2
        );
    }

    public function refreshReconciliationTotals(): void
    {
        $this->expected_cash = $this->calculateExpectedCash();

        if ($this->actual_cash !== null) {
            $this->cash_variance = $this->calculateCashVariance(
                (float) $this->actual_cash
            );
        }

        $this->save();
    }

    /*
    |--------------------------------------------------------------------------
    | Session Status Helpers
    |--------------------------------------------------------------------------
    */

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }

    public function canAcceptTransactions(): bool
    {
        return $this->isOpen();
    }

    public function canBeClosed(): bool
    {
        return $this->isOpen();
    }

    /*
    |--------------------------------------------------------------------------
    | Reconciliation Helpers
    |--------------------------------------------------------------------------
    */

    public function hasVariance(): bool
    {
        return $this->cash_variance !== null
            && abs((float) $this->cash_variance) >= 0.01;
    }

    public function getVarianceLabelAttribute(): string
    {
        if ($this->cash_variance === null) {
            return 'Not reconciled';
        }

        if ((float) $this->cash_variance > 0) {
            return 'Cash surplus';
        }

        if ((float) $this->cash_variance < 0) {
            return 'Cash shortage';
        }

        return 'Balanced';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'open' => 'Open',
            'closed' => 'Closed',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'open' => 'green',
            'closed' => 'slate',
            default => 'amber',
        };
    }
}
