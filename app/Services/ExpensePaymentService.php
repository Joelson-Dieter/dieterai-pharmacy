<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Expense;
use App\Models\ExpensePayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpensePaymentService
{
    public function __construct(
        protected AccountingService $accountingService
    ) {
    }

    /**
     * Post a cash payment, WHT settlement, or combined settlement.
     */
    public function post(
        ExpensePayment $payment,
        ?int $userId = null
    ): ExpensePayment {
        return DB::transaction(function () use ($payment, $userId) {

            // Lock the expense first to prevent concurrent settlements.
            $expense = Expense::query()
                ->whereKey($payment->expense_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPayment = ExpensePayment::query()
                ->whereKey($payment->getKey())
                ->where('expense_id', $expense->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $expense->isPosted()) {
                throw ValidationException::withMessages([
                    'expense' => 'Only posted expenses can receive settlements.',
                ]);
            }

            if (! $lockedPayment->canBePosted()) {
                throw ValidationException::withMessages([
                    'payment' => 'This payment cannot be posted.',
                ]);
            }

            if ($lockedPayment->currency !== $expense->currency) {
                throw ValidationException::withMessages([
                    'currency' => 'Payment currency must match the expense currency.',
                ]);
            }

            $cashAmount = round((float) $lockedPayment->amount, 2);

            $whtAmount = round(
                (float) $lockedPayment->withholding_tax_amount,
                2
            );

            if ($cashAmount < 0 || $whtAmount < 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Cash payment and withholding tax cannot be negative.',
                ]);
            }

            if (round($cashAmount + $whtAmount, 2) <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Enter a cash payment or withholding tax amount.',
                ]);
            }

            /*
             * Retrieve previously posted settlements.
             */
            $postedPayments = $expense->payments()
                ->where('status', 'posted');

            $alreadyPaid = round(
                (float) (clone $postedPayments)->sum('amount'),
                2
            );

            $alreadyWithheld = round(
                (float) (clone $postedPayments)->sum(
                    'withholding_tax_amount'
                ),
                2
            );

            $total = round((float) $expense->total_amount, 2);

            /*
             * WHT cannot exceed the amount recorded on the expense.
             */
            $allowedWht = round(
                (float) $expense->withholding_tax_amount,
                2
            );

            $remainingWht = round(
                max(0, $allowedWht - $alreadyWithheld),
                2
            );

            if ($whtAmount > $remainingWht) {
                throw ValidationException::withMessages([
                    'withholding_tax_amount' =>
                        'WHT exceeds the remaining withholding tax available for this expense. Remaining WHT: '
                        . number_format($remainingWht, 2) . '.',
                ]);
            }

            /*
             * Outstanding supplier balance is reduced by both cash
             * payments and withholding tax settlements.
             */
            $outstanding = round(
                max(0, $total - $alreadyPaid - $alreadyWithheld),
                2
            );

            if ($outstanding <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'This expense has already been fully settled.',
                ]);
            }

            $newSettlement = round(
                $cashAmount + $whtAmount,
                2
            );

            if ($newSettlement > $outstanding) {
                throw ValidationException::withMessages([
                    'amount' =>
                        'Cash payment plus WHT exceeds the outstanding supplier balance of '
                        . number_format($outstanding, 2) . '.',
                ]);
            }

            /*
             * Validate the General Ledger accounts before posting.
             */
            $cashAccount = null;

            if ($cashAmount > 0) {
                $cashAccount = $this->getPaymentAccount(
                    $lockedPayment->payment_method
                );
            }

            $payableAccount = $this->getAccount(
                '2110',
                'liability'
            );

            $whtAccount = null;

            if ($whtAmount > 0) {
                $whtAccount = $this->getAccount(
                    '2170',
                    'liability'
                );
            }

            /*
             * Convert settlement amounts to the accounting base currency.
             * Use the expense exchange rate consistently.
             */
            $exchangeRate = (float) $expense->exchange_rate;

            if ($exchangeRate <= 0) {
                throw ValidationException::withMessages([
                    'exchange_rate' =>
                        'The expense exchange rate must be greater than zero.',
                ]);
            }

            $baseCash = round(
                $cashAmount * $exchangeRate,
                2
            );

            $baseWht = round(
                $whtAmount * $exchangeRate,
                2
            );

            $baseSettlement = round(
                $baseCash + $baseWht,
                2
            );

            if ($baseSettlement <= 0) {
                throw ValidationException::withMessages([
                    'amount' =>
                        'The converted settlement amount must be greater than zero.',
                ]);
            }

            /*
             * Check for an existing journal before changing payment status.
             */
            $existingJournal = $this->accountingService->findSourceJournal(
                ExpensePayment::class,
                (int) $lockedPayment->id,
                'expense_payment_posted'
            );

            if (
                $existingJournal
                && $existingJournal->status !== 'posted'
            ) {
                throw ValidationException::withMessages([
                    'accounting' =>
                        'An existing expense payment journal is not posted. Review its accounting record before continuing.',
                ]);
            }

            /*
             * Create the General Ledger journal if one does not exist.
             *
             * Debit Accounts Payable.
             * Credit Cash, Bank or M-Pesa.
             * Credit WHT Payable where applicable.
             */
            if (! $existingJournal) {
                $lines = [
                    [
                        'account_id' => $payableAccount->id,
                        'description' => 'Settlement of expense '
                            . $expense->expense_number,
                        'debit' => $baseSettlement,
                        'credit' => 0,
                    ],
                ];

                if ($baseCash > 0 && $cashAccount) {
                    $lines[] = [
                        'account_id' => $cashAccount->id,
                        'description' => 'Expense payment via '
                            . strtoupper(str_replace(
                                '_',
                                ' ',
                                (string) $lockedPayment->payment_method
                            )),
                        'debit' => 0,
                        'credit' => $baseCash,
                    ];
                }

                if ($baseWht > 0 && $whtAccount) {
                    $lines[] = [
                        'account_id' => $whtAccount->id,
                        'description' => 'Withholding tax deducted on expense '
                            . $expense->expense_number,
                        'debit' => 0,
                        'credit' => $baseWht,
                    ];
                }

                $this->accountingService->record([
                    'entry_date' => $lockedPayment->payment_date
                        ? $lockedPayment->payment_date->toDateString()
                        : now()->toDateString(),

                    'description' => 'Expense payment '
                        . $lockedPayment->payment_number
                        . ' - '
                        . $expense->expense_number,

                    'source_type' => ExpensePayment::class,
                    'source_id' => $lockedPayment->id,
                    'event_key' => 'expense_payment_posted',

                    'metadata' => [
                        'expense_id' => $expense->id,
                        'expense_number' => $expense->expense_number,
                        'payment_number' => $lockedPayment->payment_number,
                        'payment_method' => $lockedPayment->payment_method,
                        'currency' => $expense->currency,
                        'exchange_rate' => $exchangeRate,
                        'original_cash_amount' => $cashAmount,
                        'original_wht_amount' => $whtAmount,
                        'base_cash_amount' => $baseCash,
                        'base_wht_amount' => $baseWht,
                        'base_settlement_amount' => $baseSettlement,
                        'posted_by' => $userId,
                    ],

                    'lines' => $lines,
                ]);
            }

            /*
             * Mark the payment as posted only after accounting succeeds.
             */
            $lockedPayment->update([
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => $userId,
                'updated_by' => $userId,
            ]);

            // Refresh expense payment totals.
            $expense->recalculatePaymentTotals();

            return $lockedPayment->fresh();
        });
    }

    /**
     * Void a posted settlement and restore the supplier balance.
     */
    public function void(
        ExpensePayment $payment,
        string $reason,
        ?int $userId = null
    ): ExpensePayment {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'void_reason' => 'A reason is required to void a payment.',
            ]);
        }

        return DB::transaction(function () use (
            $payment,
            $reason,
            $userId
        ) {

            // Maintain the same lock order as the posting operation.
            $expense = Expense::query()
                ->whereKey($payment->expense_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPayment = ExpensePayment::query()
                ->whereKey($payment->getKey())
                ->where('expense_id', $expense->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedPayment->canBeVoided()) {
                throw ValidationException::withMessages([
                    'payment' => 'Only posted payments can be voided.',
                ]);
            }

            /*
             * A posted payment must have a valid posted journal.
             * Do not change its status if the accounting record is missing.
             */
            $journal = $this->accountingService->findSourceJournal(
                ExpensePayment::class,
                (int) $lockedPayment->id,
                'expense_payment_posted'
            );

            if (! $journal) {
                throw ValidationException::withMessages([
                    'accounting' =>
                        'The original payment journal is missing. The payment cannot be voided until its accounting record is reviewed.',
                ]);
            }

            if ($journal->status !== 'posted') {
                throw ValidationException::withMessages([
                    'accounting' =>
                        'The original payment journal is not posted. Review its accounting record before voiding this payment.',
                ]);
            }

            /*
             * Reverse the original payment journal first.
             */
            $this->accountingService->reverseJournal(
                $journal,
                'Expense payment voided: ' . $reason
            );

            /*
             * Update payment status only after successful reversal.
             */
            $lockedPayment->update([
                'status' => 'voided',
                'voided_at' => now(),
                'voided_by' => $userId,
                'void_reason' => $reason,
                'updated_by' => $userId,
            ]);

            // Voided cash and WHT are excluded from recalculated totals.
            $expense->recalculatePaymentTotals();

            return $lockedPayment->fresh();
        });
    }

    /**
     * Retrieve an active GL account and verify its account type.
     */
    private function getAccount(
        string $code,
        ?string $expectedType = null
    ): Account {
        $account = Account::query()
            ->where('code', $code)
            ->where('is_active', true)
            ->first();

        if (! $account) {
            throw ValidationException::withMessages([
                'accounting' =>
                    "Required accounting account {$code} is missing or inactive.",
            ]);
        }

        if (
            $expectedType !== null
            && $account->account_type !== $expectedType
        ) {
            throw ValidationException::withMessages([
                'accounting' =>
                    "Accounting account {$code} must be classified as {$expectedType}. Review its Chart of Accounts configuration.",
            ]);
        }

        return $account;
    }

    /**
     * Resolve the payment method to its GL receiving account.
     */
    private function getPaymentAccount(?string $method): Account
    {
        $code = match (strtolower(trim((string) $method))) {
            'cash' => '1110',

            'mpesa', 'm-pesa', 'm_pesa' => '1130',

            'bank', 'bank_transfer', 'bank transfer',
            'card', 'credit_card', 'debit_card' => '1120',

            default => null,
        };

        if (! $code) {
            throw ValidationException::withMessages([
                'payment_method' =>
                    'This payment method has no configured General Ledger receiving account. Please use Cash, M-Pesa, Bank Transfer or Card.',
            ]);
        }

        return $this->getAccount($code, 'asset');
    }
}
