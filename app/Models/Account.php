<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    protected $fillable = [
        'code',
        'name',
        'account_type',
        'normal_balance',
        'parent_id',
        'is_system',
        'allow_manual_entries',
        'is_active',
        'description',
    ];

    protected $casts = [
        'is_system' => 'boolean',
        'allow_manual_entries' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Account::class, 'parent_id');
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalEntryLine::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('account_type', $type);
    }

    public function isDebitNormal(): bool
    {
        return $this->normal_balance === 'debit';
    }

    public function isCreditNormal(): bool
    {
        return $this->normal_balance === 'credit';
    }

    public function getBalanceAttribute(): float
    {
        $totals = $this->journalLines()
            ->whereHas('journalEntry', function ($query) {
                $query->where('status', 'posted');
            })
            ->selectRaw('COALESCE(SUM(debit), 0) as total_debit')
            ->selectRaw('COALESCE(SUM(credit), 0) as total_credit')
            ->first();

        $debit = (float) $totals->total_debit;
        $credit = (float) $totals->total_credit;

        return $this->normal_balance === 'debit'
            ? $debit - $credit
            : $credit - $debit;
    }
    public function cashDepositsReceived()
    {
        return $this->hasMany(CashDeposit::class, 'destination_account_id');
    }

    public function cashDepositsTransferred()
    {
        return $this->hasMany(CashDeposit::class, 'source_account_id');
    }
}
