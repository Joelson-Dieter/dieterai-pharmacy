<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PosCashMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'movement_number',
        'pos_session_id',
        'movement_type',
        'amount',
        'reference',
        'description',
        'movement_date',
        'performed_by',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'movement_date' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Model Events
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::creating(function (PosCashMovement $movement) {
            if (blank($movement->movement_number)) {
                $movement->movement_number = 'PCASH-' .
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
        return $this->belongsTo(
            PosSession::class,
            'pos_session_id'
        );
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'performed_by'
        );
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeCashIn(Builder $query): Builder
    {
        return $query->where('movement_type', 'cash_in');
    }

    public function scopeCashOut(Builder $query): Builder
    {
        return $query->where('movement_type', 'cash_out');
    }

    public function scopeForSession(
        Builder $query,
        int $sessionId
    ): Builder {
        return $query->where('pos_session_id', $sessionId);
    }

    public function scopeBetweenDates(
        Builder $query,
        $startDate,
        $endDate
    ): Builder {
        return $query->whereBetween('movement_date', [
            $startDate,
            $endDate,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Movement Helpers
    |--------------------------------------------------------------------------
    */

    public function isCashIn(): bool
    {
        return $this->movement_type === 'cash_in';
    }

    public function isCashOut(): bool
    {
        return $this->movement_type === 'cash_out';
    }

    public function getMovementTypeLabelAttribute(): string
    {
        return match ($this->movement_type) {
            'cash_in' => 'Cash In',
            'cash_out' => 'Cash Out',
            default => ucfirst(str_replace('_', ' ', $this->movement_type)),
        };
    }

    public function getMovementTypeColorAttribute(): string
    {
        return match ($this->movement_type) {
            'cash_in' => 'green',
            'cash_out' => 'red',
            default => 'slate',
        };
    }

    public function getFormattedAmountAttribute(): string
    {
        return 'KSh ' . number_format((float) $this->amount, 2);
    }

    public function signedAmount(): float
    {
        return $this->isCashIn()
            ? (float) $this->amount
            : -((float) $this->amount);
    }
}
