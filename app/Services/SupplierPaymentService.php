<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use App\Models\SupplierPaymentAllocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SupplierPaymentService
{
    /*
    |--------------------------------------------------------------------------
    | Supported Payment Methods
    |--------------------------------------------------------------------------
    */

    public const PAYMENT_METHODS = [
        'cash',
        'bank_transfer',
        'cheque',
        'mpesa',
        'card',
        'other',
    ];

    /*
    |--------------------------------------------------------------------------
    | Accounting Account Mapping
    |--------------------------------------------------------------------------
    */

    protected const ACCOUNTS_PAYABLE = '2110';

    protected const PAYMENT_ACCOUNTS = [
        'cash' => '1110',
        'mpesa' => '1130',
        'bank_transfer' => '1120',
        'cheque' => '1120',
        'card' => '1120',
    ];

    public function __construct(
        protected AccountingService $accountingService
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Create Draft Payment
    |--------------------------------------------------------------------------
    */

    public function createDraft(
        array $data,
        int $userId
    ): SupplierPayment {
        return DB::transaction(function () use ($data, $userId) {
            $supplier = $this->getActiveSupplier(
                (int) $data['supplier_id']
            );

            $this->validatePaymentDetails($data);

            $payment = SupplierPayment::create([
                'payment_number' => $this->generatePaymentNumber(),
                'supplier_id' => $supplier->id,
                'payment_date' => $data['payment_date'],
                'payment_method' => $data['payment_method'],
                'currency' => strtoupper($data['currency'] ?? 'KES'),
                'exchange_rate' => $data['exchange_rate'] ?? 1,
                'amount' => $data['amount'],
                'allocated_amount' => 0,
                'unallocated_amount' => $data['amount'],
                'payment_reference' => $data['payment_reference'] ?? null,
                'bank_name' => $data['bank_name'] ?? null,
                'bank_account_reference' => $data['bank_account_reference'] ?? null,
                'cheque_number' => $data['cheque_number'] ?? null,
                'cheque_date' => $data['cheque_date'] ?? null,
                'mpesa_transaction_code' => $data['mpesa_transaction_code'] ?? null,
                'card_reference' => $data['card_reference'] ?? null,
                'description' => $data['description'] ?? null,
                'notes' => $data['notes'] ?? null,
                'internal_notes' => $data['internal_notes'] ?? null,
                'status' => 'draft',
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            if (array_key_exists('allocations', $data)) {
                $this->replaceAllocations(
                    $payment,
                    $data['allocations'] ?? []
                );
            }

            $payment->recalculateAllocationTotals();

            return $payment->fresh([
                'supplier',
                'allocations.supplierInvoice',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Update Draft Payment
    |--------------------------------------------------------------------------
    */

    public function updateDraft(
        SupplierPayment $payment,
        array $data,
        int $userId
    ): SupplierPayment {
        return DB::transaction(function () use ($payment, $data, $userId) {
            $payment = SupplierPayment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if (!$payment->isDraft()) {
                throw ValidationException::withMessages([
                    'payment' => 'Only draft supplier payments can be edited.',
                ]);
            }

            $supplier = $this->getActiveSupplier(
                (int) ($data['supplier_id'] ?? $payment->supplier_id)
            );

            $mergedData = array_merge(
                $payment->only([
                    'payment_date',
                    'payment_method',
                    'currency',
                    'exchange_rate',
                    'amount',
                ]),
                $data
            );

            $this->validatePaymentDetails($mergedData);

            $payment->fill([
                'supplier_id' => $supplier->id,
                'payment_date' => $data['payment_date'] ?? $payment->payment_date,
                'payment_method' => $data['payment_method'] ?? $payment->payment_method,
                'currency' => strtoupper(
                    $data['currency'] ?? $payment->currency
                ),
                'exchange_rate' => $data['exchange_rate'] ?? $payment->exchange_rate,
                'amount' => $data['amount'] ?? $payment->amount,
                'payment_reference' => $data['payment_reference'] ?? null,
                'bank_name' => $data['bank_name'] ?? null,
                'bank_account_reference' => $data['bank_account_reference'] ?? null,
                'cheque_number' => $data['cheque_number'] ?? null,
                'cheque_date' => $data['cheque_date'] ?? null,
                'mpesa_transaction_code' => $data['mpesa_transaction_code'] ?? null,
                'card_reference' => $data['card_reference'] ?? null,
                'description' => $data['description'] ?? null,
                'notes' => $data['notes'] ?? null,
                'internal_notes' => $data['internal_notes'] ?? null,
                'updated_by' => $userId,
            ]);

            $payment->save();

            if (array_key_exists('allocations', $data)) {
                $this->replaceAllocations(
                    $payment,
                    $data['allocations'] ?? []
                );
            }

            $payment->recalculateAllocationTotals();

            return $payment->fresh([
                'supplier',
                'allocations.supplierInvoice',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Replace Payment Allocations
    |--------------------------------------------------------------------------
    */

    public function replaceAllocations(
        SupplierPayment $payment,
        array $allocations
    ): SupplierPayment {
        if (!$payment->isDraft()) {
            throw ValidationException::withMessages([
                'allocations' => 'Allocations can only be changed on draft payments.',
            ]);
        }

        $normalized = [];
        $invoiceIds = [];
        $totalAllocated = 0;

        foreach ($allocations as $index => $allocation) {
            $invoiceId = (int) ($allocation['supplier_invoice_id'] ?? 0);

            $amount = round(
                (float) ($allocation['allocated_amount'] ?? 0),
                2
            );

            if ($invoiceId <= 0) {
                throw ValidationException::withMessages([
                    "allocations.{$index}.supplier_invoice_id" =>
                        'Select a valid supplier invoice.',
                ]);
            }

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    "allocations.{$index}.allocated_amount" =>
                        'The allocation amount must be greater than zero.',
                ]);
            }

            if (in_array($invoiceId, $invoiceIds, true)) {
                throw ValidationException::withMessages([
                    "allocations.{$index}.supplier_invoice_id" =>
                        'An invoice can only appear once in a payment allocation.',
                ]);
            }

            $invoiceIds[] = $invoiceId;

            $normalized[] = [
                'supplier_invoice_id' => $invoiceId,
                'allocated_amount' => $amount,
                'notes' => $allocation['notes'] ?? null,
            ];

            $totalAllocated += $amount;
        }

        $totalAllocated = round($totalAllocated, 2);

        if ($totalAllocated > (float) $payment->amount) {
            throw ValidationException::withMessages([
                'allocations' =>
                    'The total allocated amount cannot exceed the payment amount.',
            ]);
        }

        /*
         * Lock invoices in a consistent order to reduce
         * concurrent allocation conflicts.
         */

        $invoices = SupplierInvoice::query()
            ->whereIn('id', $invoiceIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($invoices->count() !== count($invoiceIds)) {
            throw ValidationException::withMessages([
                'allocations' => 'One or more selected invoices could not be found.',
            ]);
        }

        foreach ($normalized as $allocation) {
            /** @var SupplierInvoice $invoice */
            $invoice = $invoices->get(
                $allocation['supplier_invoice_id']
            );

            $this->validateInvoiceForPayment(
                $payment,
                $invoice,
                $allocation['allocated_amount'],
                false
            );
        }

        $payment->allocations()->delete();

        foreach ($normalized as $allocation) {
            SupplierPaymentAllocation::create([
                'supplier_payment_id' => $payment->id,
                'supplier_invoice_id' => $allocation['supplier_invoice_id'],
                'allocated_amount' => $allocation['allocated_amount'],
                'notes' => $allocation['notes'],
            ]);
        }

        $payment->unsetRelation('allocations');

        $payment->recalculateAllocationTotals();

        return $payment;
    }

    /*
    |--------------------------------------------------------------------------
    | Post Payment
    |--------------------------------------------------------------------------
    */

    public function post(
        SupplierPayment $payment,
        int $userId
    ): SupplierPayment {
        return DB::transaction(function () use ($payment, $userId) {
            $payment = SupplierPayment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if (!$payment->isDraft()) {
                throw ValidationException::withMessages([
                    'payment' => 'Only draft payments can be posted.',
                ]);
            }

            if ((float) $payment->amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'The payment amount must be greater than zero.',
                ]);
            }

            $allocations = SupplierPaymentAllocation::query()
                ->where('supplier_payment_id', $payment->id)
                ->orderBy('supplier_invoice_id')
                ->get();

            if ($allocations->isEmpty()) {
                throw ValidationException::withMessages([
                    'allocations' =>
                        'Allocate this payment to at least one supplier invoice before posting.',
                ]);
            }

            $totalAllocated = round(
                (float) $allocations->sum('allocated_amount'),
                2
            );

            if (
                $totalAllocated <= 0 ||
                $totalAllocated > (float) $payment->amount
            ) {
                throw ValidationException::withMessages([
                    'allocations' => 'The payment allocations are invalid.',
                ]);
            }

            $invoiceIds = $allocations
                ->pluck('supplier_invoice_id')
                ->unique()
                ->sort()
                ->values();

            $invoices = SupplierInvoice::query()
                ->whereIn('id', $invoiceIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($invoices->count() !== $invoiceIds->count()) {
                throw ValidationException::withMessages([
                    'allocations' =>
                        'One or more allocated invoices no longer exist.',
                ]);
            }

            foreach ($allocations as $allocation) {
                /** @var SupplierInvoice|null $invoice */
                $invoice = $invoices->get(
                    $allocation->supplier_invoice_id
                );

                if (!$invoice) {
                    throw ValidationException::withMessages([
                        'allocations' => 'An allocated invoice could not be found.',
                    ]);
                }

                $this->validateInvoiceForPayment(
                    $payment,
                    $invoice,
                    (float) $allocation->allocated_amount,
                    true
                );
            }

            /*
             * Apply allocations to invoice balances.
             * This is the only point at which invoice balances change.
             */

            foreach ($allocations as $allocation) {
                /** @var SupplierInvoice $invoice */
                $invoice = $invoices->get(
                    $allocation->supplier_invoice_id
                );

                $newPaidAmount = round(
                    (float) $invoice->paid_amount
                    + (float) $allocation->allocated_amount,
                    2
                );

                $grandTotal = round(
                    (float) $invoice->grand_total,
                    2
                );

                if ($newPaidAmount > $grandTotal + 0.01) {
                    throw ValidationException::withMessages([
                        'allocations' =>
                            "The allocation would overpay invoice {$invoice->invoice_number}.",
                    ]);
                }

                $invoice->paid_amount = min(
                    $newPaidAmount,
                    $grandTotal
                );

                $invoice->balance_due = round(
                    max(0, $grandTotal - (float) $invoice->paid_amount),
                    2
                );

                $invoice->syncPaymentStatus();
                $invoice->save();
            }

            $payment->allocated_amount = $totalAllocated;

            $payment->unallocated_amount = round(
                max(0, (float) $payment->amount - $totalAllocated),
                2
            );

            $payment->status = 'posted';
            $payment->posted_at = now();
            $payment->posted_by = $userId;
            $payment->updated_by = $userId;
            $payment->save();

            /*
             * Create the accounting journal in the same transaction.
             * If journal posting fails, invoice and payment changes roll back.
             */

            $this->recordPaymentJournal($payment);

            return $payment->fresh([
                'supplier',
                'allocations.supplierInvoice',
                'poster',
                'creator',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Record Payment Accounting Journal
    |--------------------------------------------------------------------------
    |
    | Debit: Accounts Payable (2110)
    | Credit: Cash, Bank or M-Pesa
    |
    | The full payment amount is recorded, including any unallocated
    | portion. An unallocated amount therefore represents a supplier
    | advance/debit balance in the supplier control account.
    |
    */

    protected function recordPaymentJournal(
        SupplierPayment $payment
    ): void {
        $existingJournal = $this->accountingService->findSourceJournal(
            SupplierPayment::class,
            (int) $payment->id,
            'supplier_payment_posted'
        );

        if ($existingJournal) {
            throw ValidationException::withMessages([
                'payment' =>
                    'An accounting journal already exists for this supplier payment.',
            ]);
        }

        $paymentMethod = strtolower(
            (string) $payment->payment_method
        );

        $creditAccountCode = self::PAYMENT_ACCOUNTS[$paymentMethod] ?? null;

        if (!$creditAccountCode) {
            throw ValidationException::withMessages([
                'payment_method' =>
                    'The payment method "other" requires an explicit accounting account mapping before posting.',
            ]);
        }

        $payableAccount = $this->getActiveAccount(
            self::ACCOUNTS_PAYABLE,
            'Accounts Payable'
        );

        $paymentAccount = $this->getActiveAccount(
            $creditAccountCode,
            'Payment account'
        );

        $amount = round(
            (float) $payment->amount,
            2
        );

        $exchangeRate = (float) $payment->exchange_rate;

        if ($amount <= 0 || $exchangeRate <= 0) {
            throw ValidationException::withMessages([
                'payment' =>
                    'The payment amount and exchange rate must be greater than zero.',
            ]);
        }

        /*
         * Convert the payment into the accounting base currency.
         * The exchange rate represents base currency per one
         * unit of the payment currency.
         */

        $baseAmount = round(
            $amount * $exchangeRate,
            2
        );

        if ($baseAmount <= 0) {
            throw ValidationException::withMessages([
                'payment' =>
                    'The converted payment amount must be greater than zero.',
            ]);
        }

        $paymentDate = date(
            'Y-m-d',
            strtotime((string) $payment->payment_date)
        );

        $this->accountingService->record([
            'entry_date' => $paymentDate,
            'description' => 'Supplier payment ' . $payment->payment_number,
            'source_type' => SupplierPayment::class,
            'source_id' => $payment->id,
            'event_key' => 'supplier_payment_posted',
            'metadata' => [
                'payment_number' => $payment->payment_number,
                'supplier_id' => $payment->supplier_id,
                'payment_method' => $paymentMethod,
                'currency' => strtoupper((string) $payment->currency),
                'exchange_rate' => $exchangeRate,
                'amount' => $amount,
                'base_amount' => $baseAmount,
                'allocated_amount' => (float) $payment->allocated_amount,
                'unallocated_amount' => (float) $payment->unallocated_amount,
                'payment_reference' => $payment->payment_reference,
            ],
            'lines' => [
                [
                    'account_id' => $payableAccount->id,
                    'debit' => $baseAmount,
                    'credit' => 0,
                    'description' => 'Settlement of supplier payable',
                ],
                [
                    'account_id' => $paymentAccount->id,
                    'debit' => 0,
                    'credit' => $baseAmount,
                    'description' => 'Supplier payment through ' . $paymentMethod,
                ],
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Void Posted Payment
    |--------------------------------------------------------------------------
    */

    public function void(
        SupplierPayment $payment,
        string $reason,
        int $userId
    ): SupplierPayment {
        return DB::transaction(function () use (
            $payment,
            $reason,
            $userId
        ) {
            $payment = SupplierPayment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if (!$payment->isPosted()) {
                throw ValidationException::withMessages([
                    'payment' => 'Only posted payments can be voided.',
                ]);
            }

            $reason = trim($reason);

            if ($reason === '') {
                throw ValidationException::withMessages([
                    'void_reason' => 'A reason is required to void a payment.',
                ]);
            }

            $allocations = SupplierPaymentAllocation::query()
                ->where('supplier_payment_id', $payment->id)
                ->orderBy('supplier_invoice_id')
                ->get();

            $invoiceIds = $allocations
                ->pluck('supplier_invoice_id')
                ->unique()
                ->sort()
                ->values();

            $invoices = SupplierInvoice::query()
                ->whereIn('id', $invoiceIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($invoices->count() !== $invoiceIds->count()) {
                throw ValidationException::withMessages([
                    'payment' =>
                        'An invoice linked to this payment could not be found. The payment cannot be safely voided.',
                ]);
            }

            /*
             * Restore the supplier invoice balances.
             */

            foreach ($allocations as $allocation) {
                /** @var SupplierInvoice $invoice */
                $invoice = $invoices->get(
                    $allocation->supplier_invoice_id
                );

                $newPaidAmount = round(
                    (float) $invoice->paid_amount
                    - (float) $allocation->allocated_amount,
                    2
                );

                if ($newPaidAmount < -0.01) {
                    throw ValidationException::withMessages([
                        'payment' =>
                            "The payment reversal would create an invalid balance on invoice {$invoice->invoice_number}.",
                    ]);
                }

                $invoice->paid_amount = max(0, $newPaidAmount);

                $invoice->balance_due = round(
                    max(
                        0,
                        (float) $invoice->grand_total
                        - (float) $invoice->paid_amount
                    ),
                    2
                );

                $invoice->syncPaymentStatus();
                $invoice->save();
            }

            /*
             * Reverse the original accounting journal.
             * The reversal and invoice balance restoration are atomic.
             */

            $journal = $this->accountingService->findSourceJournal(
                SupplierPayment::class,
                (int) $payment->id,
                'supplier_payment_posted'
            );

            if (!$journal) {
                throw ValidationException::withMessages([
                    'payment' =>
                        'The original accounting journal could not be found. The payment cannot be safely voided.',
                ]);
            }

            $this->accountingService->reverseJournal(
                $journal,
                'Void supplier payment ' . $payment->payment_number . ': ' . $reason
            );

            $payment->status = 'voided';
            $payment->voided_at = now();
            $payment->voided_by = $userId;
            $payment->void_reason = $reason;
            $payment->updated_by = $userId;
            $payment->save();

            return $payment->fresh([
                'supplier',
                'allocations.supplierInvoice',
                'poster',
                'voider',
                'creator',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Invoice Validation
    |--------------------------------------------------------------------------
    */

    protected function validateInvoiceForPayment(
        SupplierPayment $payment,
        SupplierInvoice $invoice,
        float $allocationAmount,
        bool $checkCurrentBalance
    ): void {
        if ((int) $invoice->supplier_id !== (int) $payment->supplier_id) {
            throw ValidationException::withMessages([
                'allocations' =>
                    "Invoice {$invoice->invoice_number} does not belong to the selected supplier.",
            ]);
        }

        if ($invoice->status !== 'approved') {
            throw ValidationException::withMessages([
                'allocations' =>
                    "Invoice {$invoice->invoice_number} must be approved before it can receive a payment.",
            ]);
        }

        if (
            strtoupper($invoice->currency) !==
            strtoupper($payment->currency)
        ) {
            throw ValidationException::withMessages([
                'allocations' =>
                    "Invoice {$invoice->invoice_number} has a different currency from this payment.",
            ]);
        }

        if ($allocationAmount <= 0) {
            throw ValidationException::withMessages([
                'allocations' => 'Allocation amounts must be greater than zero.',
            ]);
        }

        if ($checkCurrentBalance) {
            $balance = round((float) $invoice->balance_due, 2);

            if ($balance <= 0) {
                throw ValidationException::withMessages([
                    'allocations' =>
                        "Invoice {$invoice->invoice_number} has no outstanding balance.",
                ]);
            }

            if ($allocationAmount > $balance + 0.001) {
                throw ValidationException::withMessages([
                    'allocations' =>
                        "The allocation for invoice {$invoice->invoice_number} exceeds its outstanding balance of "
                        . number_format($balance, 2) . '.',
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Supplier Validation
    |--------------------------------------------------------------------------
    */

    protected function getActiveSupplier(int $supplierId): Supplier
    {
        $supplier = Supplier::query()
            ->whereKey($supplierId)
            ->where('is_active', true)
            ->first();

        if (!$supplier) {
            throw ValidationException::withMessages([
                'supplier_id' => 'Select a valid active supplier.',
            ]);
        }

        return $supplier;
    }

    /*
    |--------------------------------------------------------------------------
    | Accounting Account Lookup
    |--------------------------------------------------------------------------
    */

    protected function getActiveAccount(
        string $code,
        string $label
    ): Account {
        $account = Account::query()
            ->where('code', $code)
            ->where('is_active', true)
            ->first();

        if (!$account) {
            throw ValidationException::withMessages([
                'accounting' =>
                    "{$label} account ({$code}) is missing or inactive. Activate or configure it in the Chart of Accounts before posting.",
            ]);
        }

        return $account;
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Details Validation
    |--------------------------------------------------------------------------
    */

    protected function validatePaymentDetails(array $data): void
    {
        $method = $data['payment_method'] ?? null;

        if (!in_array($method, self::PAYMENT_METHODS, true)) {
            throw ValidationException::withMessages([
                'payment_method' => 'Select a valid payment method.',
            ]);
        }

        $amount = (float) ($data['amount'] ?? 0);

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'The payment amount must be greater than zero.',
            ]);
        }

        $currency = strtoupper($data['currency'] ?? 'KES');

        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            throw ValidationException::withMessages([
                'currency' => 'Enter a valid three-letter currency code.',
            ]);
        }

        $exchangeRate = (float) ($data['exchange_rate'] ?? 1);

        if ($exchangeRate <= 0) {
            throw ValidationException::withMessages([
                'exchange_rate' => 'The exchange rate must be greater than zero.',
            ]);
        }

        if (
            isset($data['payment_date']) &&
            strtotime((string) $data['payment_date']) === false
        ) {
            throw ValidationException::withMessages([
                'payment_date' => 'Enter a valid payment date.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Number Generation
    |--------------------------------------------------------------------------
    */

    protected function generatePaymentNumber(): string
    {
        do {
            $number = 'SPAY-'
                . now()->format('Ymd')
                . '-'
                . strtoupper(substr((string) Str::ulid(), -8));
        } while (
            SupplierPayment::where('payment_number', $number)->exists()
        );

        return $number;
    }
}
