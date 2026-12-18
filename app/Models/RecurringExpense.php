<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecurringExpense extends Model
{
    protected $fillable = [
        'recurring_number',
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
        'withholding_tax_rate',
        'frequency',
        'interval_count',
        'start_date',
        'end_date',
        'next_generation_date',
        'payment_due_days',
        'status',
        'last_generated_at',
        'generation_count',
        'paused_at',
        'completed_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'exchange_rate' => 'decimal:6',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'vat_rate' => 'decimal:4',
            'withholding_tax_rate' => 'decimal:4',
            'interval_count' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'next_generation_date' => 'date',
            'payment_due_days' => 'integer',
            'last_generated_at' => 'datetime',
            'generation_count' => 'integer',
            'paused_at' => 'datetime',
            'completed_at' => 'datetime',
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

    public function expenses(): HasMany
    {
        return $this->hasMany(
            Expense::class,
            'recurring_expense_id'
        );
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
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

    public function scopePaused(Builder $query): Builder
    {
        return $query->where('status', 'paused');
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', 'completed');
    }

    public function scopeDueForGeneration(Builder $query): Builder
    {
        return $query
            ->where('status', 'active')
            ->whereDate('next_generation_date', '<=', today())
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', today());
            });
    }

    /*
    |--------------------------------------------------------------------------
    | Status Helpers
    |--------------------------------------------------------------------------
    */

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isPaused(): bool
    {
        return $this->status === 'paused';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isDueForGeneration(): bool
    {
        if (!$this->isActive()) {
            return false;
        }

        $today = today();

        if ($this->next_generation_date->gt($today)) {
            return false;
        }

        if ($this->end_date && $this->next_generation_date->gt($this->end_date)) {
            return false;
        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Frequency Calculations
    |--------------------------------------------------------------------------
    */

    public function calculateNextGenerationDate(
        ?Carbon $fromDate = null
    ): Carbon {
        $date = ($fromDate ?? $this->next_generation_date)->copy();

        $interval = max(1, (int) $this->interval_count);

        return match ($this->frequency) {
            'weekly' => $date->addWeeks($interval),
            'monthly' => $date->addMonthsNoOverflow($interval),
            'quarterly' => $date->addMonthsNoOverflow(3 * $interval),
            'annually' => $date->addYearsNoOverflow($interval),
            default => throw new \InvalidArgumentException(
                'Unsupported recurring expense frequency.'
            ),
        };
    }

    public function advanceGenerationDate(): void
    {
        $nextDate = $this->calculateNextGenerationDate();

        if ($this->end_date && $nextDate->gt($this->end_date)) {
            $this->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            return;
        }

        $this->update([
            'next_generation_date' => $nextDate->toDateString(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Financial Calculations
    |--------------------------------------------------------------------------
    */

    public function getTaxableBaseAttribute(): float
    {
        return max(
            0,
            (float) $this->subtotal - (float) $this->discount_amount
        );
    }

    public function getVatAmountAttribute(): float
    {
        return round(
            $this->taxable_base * ((float) $this->vat_rate / 100),
            2
        );
    }

    public function getWithholdingTaxAmountAttribute(): float
    {
        return round(
            $this->taxable_base * ((float) $this->withholding_tax_rate / 100),
            2
        );
    }

    public function getTotalAmountAttribute(): float
    {
        return round(
            $this->taxable_base + $this->vat_amount,
            2
        );
    }

    public function getFormattedTotalAttribute(): string
    {
        return $this->currency . ' ' . number_format(
            $this->total_amount,
            2
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Labels
    |--------------------------------------------------------------------------
    */

    public function getFrequencyLabelAttribute(): string
    {
        $label = match ($this->frequency) {
            'weekly' => 'Weekly',
            'monthly' => 'Monthly',
            'quarterly' => 'Quarterly',
            'annually' => 'Annually',
            default => ucfirst((string) $this->frequency),
        };

        return (int) $this->interval_count > 1
            ? 'Every ' . $this->interval_count . ' ' . strtolower($label)
            : $label;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'active' => 'Active',
            'paused' => 'Paused',
            'completed' => 'Completed',
            default => ucfirst((string) $this->status),
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'active' => 'green',
            'paused' => 'yellow',
            'completed' => 'gray',
            default => 'gray',
        };
    }

    public function getPayeeDisplayAttribute(): string
    {
        return $this->supplier?->name
            ?? $this->payee_name
            ?? 'General Expense';
    }

    /*
    |--------------------------------------------------------------------------
    | Frequency Options
    |--------------------------------------------------------------------------
    */

    public static function frequencies(): array
    {
        return [
            'weekly' => 'Weekly',
            'monthly' => 'Monthly',
            'quarterly' => 'Quarterly',
            'annually' => 'Annually',
        ];
    }

    public function canBeEdited(): bool
    {
        return in_array($this->status, ['active', 'paused'], true);
    }
}
