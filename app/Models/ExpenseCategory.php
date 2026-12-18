<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class ExpenseCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'description',
        'classification',
        'account_id',
        'is_active',
        'sort_order',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'account_id' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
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
        return $query->where('is_active', true);
    }

    public function scopeInactive(Builder $query): Builder
    {
        return $query->where('is_active', false);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    public function scopeForClassification(
        Builder $query,
        string $classification
    ): Builder {
        return $query->where('classification', $classification);
    }

    /*
    |--------------------------------------------------------------------------
    | Classification Helpers
    |--------------------------------------------------------------------------
    */

    public function getClassificationLabelAttribute(): string
    {
        return match ($this->classification) {
            'operating_expense' => 'Operating Expense',
            'finance_cost' => 'Finance Cost',
            'stock_loss' => 'Stock Loss',
            'other_expense' => 'Other Expense',
            default => 'Unclassified',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->is_active ? 'Active' : 'Inactive';
    }

    public function getStatusColorAttribute(): string
    {
        return $this->is_active ? 'success' : 'secondary';
    }

    /*
    |--------------------------------------------------------------------------
    | Constants
    |--------------------------------------------------------------------------
    */

    public const CLASSIFICATIONS = [
        'operating_expense' => 'Operating Expense',
        'finance_cost' => 'Finance Cost',
        'stock_loss' => 'Stock Loss',
        'other_expense' => 'Other Expense',
    ];

    public static function classifications(): array
    {
        return self::CLASSIFICATIONS;
    }
}
