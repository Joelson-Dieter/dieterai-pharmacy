<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Expense extends Model
{
    protected $fillable = [
        'expense_number',
        'expense_date',
        'due_date',
        'expense_category_id',
        'supplier_id',
        'payee_name',
        'payee_type',
        'description',
        'reference_number',
        'notes',
        'internal_notes',
        'currency',
        'exchange_rate',
        'subtotal',
        'discount_amount',
        'vat_rate',
        'vat_amount',
        'withholding_tax_rate',
        'withholding_tax_amount',
        'total_amount',
        'amount_paid',
        'balance_due',
        'payment_status',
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
            'expense_date' => 'date',
            'due_date' => 'date',
            'exchange_rate' => 'decimal:6',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'vat_rate' => 'decimal:4',
            'vat_amount' => 'decimal:2',
            'withholding_tax_rate' => 'decimal:4',
            'withholding_tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'balance_due' => 'decimal:2',
            'posted_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function category(): BelongsTo
    {
        return $this->belongsTo(
            ExpenseCategory::class,
            'expense_category_id'
        );
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ExpensePayment::class);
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

    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->where('payment_status', 'unpaid');
    }

    public function scopePartiallyPaid(Builder $query): Builder
    {
        return $query->where('payment_status', 'partially_paid');
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('payment_status', 'paid');
    }

    public function scopeBetweenDates(
        Builder $query,
        $startDate,
        $endDate
    ): Builder {
        return $query->whereBetween('expense_date', [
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
            && (float) $this->total_amount > 0;
    }

    public function canBeVoided(): bool
    {
        return $this->isPosted();
    }

    /*
    |--------------------------------------------------------------------------
    | Amount Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Total cash actually paid through posted payments.
     */
    public function getCashPaidAttribute(): float
    {
        return round(
            (float) $this->payments()
                ->where('status', 'posted')
                ->sum('amount'),
            2
        );
    }

    /**
     * Total WHT actually withheld through posted payments.
     */
    public function getWithholdingTaxPaidAttribute(): float
    {
        return round(
            (float) $this->payments()
                ->where('status', 'posted')
                ->sum('withholding_tax_amount'),
            2
        );
    }

    /**
     * Recalculate cash paid, WHT withheld and supplier balance.
     */
    public function recalculatePaymentTotals(bool $save = true): void
    {
        $cashPaid = $this->cash_paid;
        $withholdingTaxPaid = $this->withholding_tax_paid;

        $total = round((float) $this->total_amount, 2);

        $settled = round(
            $cashPaid + $withholdingTaxPaid,
            2
        );

        $balance = round(
            max(0, $total - $settled),
            2
        );

        // This field represents cash paid only.
        $this->amount_paid = $cashPaid;

        // WHT withheld also settles part of the supplier's balance.
        $this->balance_due = $balance;

        $this->payment_status = match (true) {
            $settled <= 0 => 'unpaid',
            $balance <= 0 => 'paid',
            default => 'partially_paid',
        };

        if ($save) {
            $this->save();
        }
    }

    public function getFormattedTotalAttribute(): string
    {
        return $this->currency . ' ' . number_format(
            (float) $this->total_amount,
            2
        );
    }

    public function getFormattedBalanceAttribute(): string
    {
        return $this->currency . ' ' . number_format(
            (float) $this->balance_due,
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

    public function getPaymentStatusLabelAttribute(): string
    {
        return match ($this->payment_status) {
            'unpaid' => 'Unpaid',
            'partially_paid' => 'Partially Paid',
            'paid' => 'Paid',
            default => ucfirst(str_replace('_', ' ', $this->payment_status)),
        };
    }
    /*
    |--------------------------------------------------------------------------
    | Recurring Expense Relationship
    |--------------------------------------------------------------------------
    */

    public function recurringExpense(): BelongsTo
    {
        return $this->belongsTo(
            RecurringExpense::class,
            'recurring_expense_id'
        );
    }

    public function isRecurring(): bool
    {
        return $this->recurring_expense_id !== null;
    }
}
