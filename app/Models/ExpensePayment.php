<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpensePayment extends Model
{
    protected $fillable = [
        'payment_number',
        'expense_id',
        'payment_date',
        'payment_method',
        'currency',
        'exchange_rate',
        'amount',
        'withholding_tax_amount',
        'payment_reference',
        'bank_name',
        'bank_account_reference',
        'cheque_number',
        'cheque_date',
        'mpesa_transaction_code',
        'card_reference',
        'description',
        'notes',
        'internal_notes',
        'status',
        'posted_at',
        'posted_by',
        'voided_at',
        'voided_by',
        'void_reason',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'cheque_date' => 'date',
            'exchange_rate' => 'decimal:6',
            'amount' => 'decimal:2',
            'withholding_tax_amount' => 'decimal:2',
            'posted_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', 'draft');
    }

    public function scopePosted(Builder $query): Builder
    {
        return $query->where('status', 'posted');
    }

    public function scopeVoided(Builder $query): Builder
    {
        return $query->where('status', 'voided');
    }

    public function scopeForExpense(
        Builder $query,
        int $expenseId
    ): Builder {
        return $query->where('expense_id', $expenseId);
    }

    public function scopeBetweenDates(
        Builder $query,
        $startDate,
        $endDate
    ): Builder {
        return $query->whereBetween('payment_date', [
            $startDate,
            $endDate,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Status Helpers
    |--------------------------------------------------------------------------
    */

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isPosted(): bool
    {
        return $this->status === 'posted';
    }

    public function isVoided(): bool
    {
        return $this->status === 'voided';
    }

    public function canBeEdited(): bool
    {
        return $this->isDraft();
    }

    public function canBePosted(): bool
    {
        return $this->isDraft()
            && (
                (float) $this->amount > 0
                || (float) $this->withholding_tax_amount > 0
            );
    }

    public function canBeVoided(): bool
    {
        return $this->isPosted();
    }

    /*
    |--------------------------------------------------------------------------
    | Display Helpers
    |--------------------------------------------------------------------------
    */

    public function getFormattedAmountAttribute(): string
    {
        return $this->currency . ' ' . number_format(
            (float) $this->amount,
            2
        );
    }

    public function getFormattedWithholdingTaxAttribute(): string
    {
        return $this->currency . ' ' . number_format(
            (float) $this->withholding_tax_amount,
            2
        );
    }

    public function getTotalSettlementAttribute(): float
    {
        return round(
            (float) $this->amount
            + (float) $this->withholding_tax_amount,
            2
        );
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'posted' => 'Posted',
            'voided' => 'Voided',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'slate',
            'posted' => 'green',
            'voided' => 'red',
            default => 'slate',
        };
    }
}
