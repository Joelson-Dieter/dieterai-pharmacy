<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MpesaC2bTransaction extends Model
{
    protected $table = 'mpesa_c2b_transactions';

    protected $fillable = [
        'transaction_id',
        'channel',
        'business_shortcode',
        'bill_reference',
        'phone_number',
        'amount',
        'transacted_at',
        'account_balance',
        'pos_sale_id',
        'pos_sale_payment_id',
        'reconciliation_status',
        'reconciliation_notes',
        'raw_payload',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'account_balance' => 'decimal:2',
            'transacted_at' => 'datetime',
            'raw_payload' => 'array',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(PosSale::class, 'pos_sale_id');
    }

    public function salePayment(): BelongsTo
    {
        return $this->belongsTo(
            PosSalePayment::class,
            'pos_sale_payment_id'
        );
    }

    public function isReceived(): bool
    {
        return $this->reconciliation_status === 'received';
    }

    public function isReconciled(): bool
    {
        return $this->reconciliation_status === 'reconciled';
    }
}
