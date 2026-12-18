<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StockReconciliation extends Model
{
    use HasFactory;

    protected $fillable = [
        'reconciliation_number',
        'title',
        'reconciliation_type',
        'medicine_category_id',
        'status',
        'blind_count',
        'description',
        'counting_instructions',
        'review_notes',
        'started_at',
        'submitted_at',
        'reviewed_at',
        'completed_at',
        'cancelled_at',
        'stock_adjustment_id',
        'created_by',
        'assigned_to',
        'submitted_by',
        'reviewed_by',
        'completed_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'blind_count' => 'boolean',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function items(): HasMany
    {
        return $this->hasMany(StockReconciliationItem::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(
            MedicineCategory::class,
            'medicine_category_id'
        );
    }

    public function stockAdjustment(): BelongsTo
    {
        return $this->belongsTo(
            StockAdjustment::class,
            'stock_adjustment_id'
        );
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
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

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopeCounting($query)
    {
        return $query->where('status', 'counting');
    }

    public function scopeSubmitted($query)
    {
        return $query->where('status', 'submitted');
    }

    public function scopeUnderReview($query)
    {
        return $query->where('status', 'under_review');
    }

    public function scopeAdjustmentPending($query)
    {
        return $query->where('status', 'adjustment_pending');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeForType($query, string $type)
    {
        return $query->where('reconciliation_type', $type);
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

    public function isCounting(): bool
    {
        return $this->status === 'counting';
    }

    public function isSubmitted(): bool
    {
        return $this->status === 'submitted';
    }

    public function isUnderReview(): bool
    {
        return $this->status === 'under_review';
    }

    public function isAdjustmentPending(): bool
    {
        return $this->status === 'adjustment_pending';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function canBeEdited(): bool
    {
        return in_array($this->status, ['draft', 'counting'], true);
    }

    public function canBeSubmitted(): bool
    {
        return $this->status === 'counting'
            && $this->items()->exists();
    }

    public function canBeReviewed(): bool
    {
        return in_array(
            $this->status,
            ['submitted', 'under_review'],
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Summary Accessors
    |--------------------------------------------------------------------------
    */

    public function getTotalItemsAttribute(): int
    {
        return $this->items()->count();
    }

    public function getCountedItemsAttribute(): int
    {
        return $this->items()
            ->whereNotNull('final_count_quantity')
            ->count();
    }

    public function getPendingCountItemsAttribute(): int
    {
        return $this->items()
            ->whereNull('final_count_quantity')
            ->count();
    }

    public function getVarianceItemsAttribute(): int
    {
        return $this->items()
            ->whereNotNull('variance_quantity')
            ->where('variance_quantity', '!=', 0)
            ->count();
    }

    public function getTotalVarianceValueAttribute(): float
    {
        return (float) $this->items()
            ->sum('variance_value');
    }

    public function getTotalVarianceQuantityAttribute(): float
    {
        return (float) $this->items()
            ->sum('variance_quantity');
    }
}
