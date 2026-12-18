<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpiryAction extends Model
{
    protected $fillable = [
        'inventory_batch_id',
        'expiry_alert_id',
        'action_type',
        'quantity',
        'unit_cost',
        'total_value',
        'reason',
        'description',
        'reference_number',
        'action_at',
        'performed_by',
        'approved_by',
        'approved_at',
        'status',
        'approval_notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'total_value' => 'decimal:2',
            'action_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function inventoryBatch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class);
    }

    public function expiryAlert(): BelongsTo
    {
        return $this->belongsTo(ExpiryAlert::class);
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', 'rejected');
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', 'completed');
    }

    public function scopeForBatch(Builder $query, int $batchId): Builder
    {
        return $query->where('inventory_batch_id', $batchId);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('action_type', $type);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isWriteOff(): bool
    {
        return in_array($this->action_type, [
            'write_off',
            'destroy',
        ], true);
    }

    public function requiresApproval(): bool
    {
        return in_array($this->action_type, [
            'write_off',
            'destroy',
            'return_to_supplier',
        ], true);
    }
}
