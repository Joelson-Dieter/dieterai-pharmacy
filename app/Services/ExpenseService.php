<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ExpenseService
{
    public function __construct(
        protected AccountingService $accountingService
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Create Expense
    |--------------------------------------------------------------------------
    */

    public function createDraft(
        array $data,
        ?int $userId = null
    ): Expense {
        $data = $this->validateExpenseData($data);

        return DB::transaction(function () use ($data, $userId) {

            $this->ensureActiveCategory(
                (int) $data['expense_category_id']
            );

            $amounts = $this->calculateAmounts($data);

            return Expense::create(array_merge(
                $this->expenseAttributes($data),
                $amounts,
                [
                    'expense_number' => $this->generateExpenseNumber(),
                    'amount_paid' => 0,
                    'balance_due' => $amounts['total_amount'],
                    'payment_status' => 'unpaid',
                    'status' => 'draft',
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]
            ));
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Update Draft Expense
    |--------------------------------------------------------------------------
    */

    public function updateDraft(
        Expense $expense,
        array $data,
        ?int $userId = null
    ): Expense {
        $data = $this->validateExpenseData($data);

        return DB::transaction(function () use (
            $expense,
            $data,
            $userId
        ) {

            $lockedExpense = Expense::query()
                ->whereKey($expense->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedExpense->canBeEdited()) {
                throw ValidationException::withMessages([
                    'expense' => 'Only draft expenses can be edited.',
                ]);
            }

            $this->ensureActiveCategory(
                (int) $data['expense_category_id']
            );

            $amounts = $this->calculateAmounts($data);

            $lockedExpense->update(array_merge(
                $this->expenseAttributes($data),
                $amounts,
                [
                    'amount_paid' => 0,
                    'balance_due' => $amounts['total_amount'],
                    'payment_status' => 'unpaid',
                    'updated_by' => $userId,
                ]
            ));

            return $lockedExpense->fresh();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Post Expense
    |--------------------------------------------------------------------------
    |
    | Accounting treatment:
    |
    | Debit  Expense Account
    | Debit  VAT Input (when applicable and enabled)
    | Credit Accounts Payable
    |
    | Withholding tax is handled during payment allocation.
    |
    */

    public function post(
        Expense $expense,
        ?int $userId = null
    ): Expense {
        return DB::transaction(function () use ($expense, $userId) {

            $lockedExpense = Expense::query()
                ->whereKey($expense->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedExpense->canBePosted()) {
                throw ValidationException::withMessages([
                    'expense' => 'This expense cannot be posted.',
                ]);
            }

            if (
                (float) $lockedExpense->withholding_tax_amount
                > (float) $lockedExpense->total_amount
            ) {
                throw ValidationException::withMessages([
                    'withholding_tax_amount' =>
                        'Withholding tax cannot exceed the expense total.',
                ]);
            }

            $exchangeRate = (float) $lockedExpense->exchange_rate;

            if ($exchangeRate <= 0) {
                throw ValidationException::withMessages([
                    'exchange_rate' =>
                        'The exchange rate must be greater than zero.',
                ]);
            }

            /*
             * Ensure the expense category is active and mapped.
             */

            $category = ExpenseCategory::query()
                ->with('account')
                ->whereKey($lockedExpense->expense_category_id)
                ->where('is_active', true)
                ->first();

            if (! $category || ! $category->account) {
                throw ValidationException::withMessages([
                    'expense_category_id' =>
                        'This expense category has no General Ledger account assigned. Assign an expense account before posting.',
                ]);
            }

            $expenseAccount = $category->account;

            if (! $expenseAccount->is_active) {
                throw ValidationException::withMessages([
                    'expense_category_id' =>
                        'The mapped expense account is inactive.',
                ]);
            }

            if (! in_array(
                $expenseAccount->account_type,
                ['expense', 'cost_of_goods_sold'],
                true
            )) {
                throw ValidationException::withMessages([
                    'expense_category_id' =>
                        'The category must be mapped to an expense or cost-of-sales account.',
                ]);
            }

            /*
             * Calculate base currency amounts.
             */

            $netExpense = round(
                (
                    (float) $lockedExpense->subtotal
                    - (float) $lockedExpense->discount_amount
                ) * $exchangeRate,
                2
            );

            $vatAmount = round(
                (float) $lockedExpense->vat_amount * $exchangeRate,
                2
            );

            $grossAmount = round(
                (float) $lockedExpense->total_amount * $exchangeRate,
                2
            );

            if ($grossAmount <= 0) {
                throw ValidationException::withMessages([
                    'total_amount' =>
                        'The expense total must be greater than zero.',
                ]);
            }

            /*
             * Build journal entries.
             */

            $lines = [];

            if ($netExpense > 0) {
                $lines[] = [
                    'account_id' => $expenseAccount->id,
                    'description' => $lockedExpense->description,
                    'debit' => $netExpense,
                    'credit' => 0,
                ];
            }

            /*
             * VAT Input account: 1170.
             *
             * VAT is only posted when an amount has been entered
             * and the corresponding account is active.
             */

            if ($vatAmount > 0) {

                $vatAccount = Account::query()
                    ->where('code', '1170')
                    ->where('is_active', true)
                    ->first();

                if (! $vatAccount) {
                    throw ValidationException::withMessages([
                        'vat_amount' =>
                            'VAT has been entered, but VAT Input account 1170 is missing or inactive. Activate the account before posting.',
                    ]);
                }

                if ($vatAccount->account_type !== 'asset') {
                    throw ValidationException::withMessages([
                        'vat_amount' =>
                            'VAT Input account 1170 must be configured as an asset account.',
                    ]);
                }

                $lines[] = [
                    'account_id' => $vatAccount->id,
                    'description' =>
                        'Recoverable VAT on expense '
                        . $lockedExpense->expense_number,
                    'debit' => $vatAmount,
                    'credit' => 0,
                ];
            }

            /*
             * Accounts Payable: 2110.
             */

            $payableAccount = $this->getAccount('2110');

            if ($payableAccount->account_type !== 'liability') {
                throw ValidationException::withMessages([
                    'accounting' =>
                        'Accounts Payable account 2110 must be configured as a liability account.',
                ]);
            }

            $lines[] = [
                'account_id' => $payableAccount->id,
                'description' =>
                    'Accounts payable for expense '
                    . $lockedExpense->expense_number,
                'debit' => 0,
                'credit' => $grossAmount,
            ];

            /*
             * Check existing journal to prevent duplicate posting.
             */

            $existingJournal = $this->accountingService
                ->findSourceJournal(
                    Expense::class,
                    (int) $lockedExpense->id,
                    'expense_posted'
                );

            if (! $existingJournal) {

                $this->accountingService->record([
                    'entry_date' => $lockedExpense->expense_date
                        ->toDateString(),

                    'description' =>
                        'Expense recognition - '
                        . $lockedExpense->expense_number
                        . ' - '
                        . $lockedExpense->description,

                    'source_type' => Expense::class,
                    'source_id' => $lockedExpense->id,
                    'event_key' => 'expense_posted',

                    'metadata' => [
                        'expense_id' => $lockedExpense->id,
                        'expense_number' => $lockedExpense->expense_number,
                        'category_id' => $lockedExpense->expense_category_id,
                        'expense_account_id' => $expenseAccount->id,
                        'currency' => $lockedExpense->currency,
                        'exchange_rate' => $exchangeRate,
                        'subtotal' => $lockedExpense->subtotal,
                        'discount_amount' => $lockedExpense->discount_amount,
                        'vat_amount' => $lockedExpense->vat_amount,
                        'withholding_tax_amount' =>
                            $lockedExpense->withholding_tax_amount,
                        'total_amount' => $lockedExpense->total_amount,
                        'base_currency_total' => $grossAmount,
                        'posted_by' => $userId,
                    ],

                    'lines' => $lines,
                ]);

            } elseif ($existingJournal->status !== 'posted') {

                throw ValidationException::withMessages([
                    'accounting' =>
                        'An existing expense journal is not posted. Review it before continuing.',
                ]);
            }

            /*
             * Mark expense as posted.
             */

            $lockedExpense->status = 'posted';
            $lockedExpense->posted_at = now();
            $lockedExpense->posted_by = $userId;
            $lockedExpense->updated_by = $userId;

            $lockedExpense->save();

            return $lockedExpense->fresh();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Void Expense
    |--------------------------------------------------------------------------
    |
    | Posted payments must first be voided separately.
    |
    */

    public function void(
        Expense $expense,
        string $reason,
        ?int $userId = null
    ): Expense {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'void_reason' =>
                    'A reason is required to void an expense.',
            ]);
        }

        return DB::transaction(function () use (
            $expense,
            $reason,
            $userId
        ) {

            $lockedExpense = Expense::query()
                ->whereKey($expense->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedExpense->canBeVoided()) {
                throw ValidationException::withMessages([
                    'expense' =>
                        'Only posted expenses can be voided.',
                ]);
            }

            $hasPostedPayments = $lockedExpense->payments()
                ->where('status', 'posted')
                ->exists();

            if ($hasPostedPayments) {
                throw ValidationException::withMessages([
                    'expense' =>
                        'Void all posted expense payments before voiding this expense.',
                ]);
            }

            /*
             * Find original journal.
             */

            $journal = $this->accountingService->findSourceJournal(
                Expense::class,
                (int) $lockedExpense->id,
                'expense_posted'
            );

            if (! $journal || $journal->status !== 'posted') {
                throw ValidationException::withMessages([
                    'accounting' =>
                        'The original expense journal is missing or is not posted. Review the accounting record before voiding.',
                ]);
            }

            /*
             * Reverse original journal.
             */

            $this->accountingService->reverseJournal(
                $journal,
                'Expense voided: ' . $reason
            );

            /*
             * Update expense status.
             */

            $lockedExpense->update([
                'status' => 'voided',
                'voided_at' => now(),
                'voided_by' => $userId,
                'void_reason' => $reason,
                'updated_by' => $userId,
            ]);

            return $lockedExpense->fresh();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Account Helpers
    |--------------------------------------------------------------------------
    */

    private function getAccount(string $code): Account
    {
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

        return $account;
    }

    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */

    private function validateExpenseData(array $data): array
    {
        return Validator::make($data, [

            'expense_date' => [
                'required',
                'date',
            ],

            'due_date' => [
                'nullable',
                'date',
                'after_or_equal:expense_date',
            ],

            'expense_category_id' => [
                'required',
                'integer',
                'exists:expense_categories,id',
            ],

            'supplier_id' => [
                'nullable',
                'integer',
                'exists:suppliers,id',
            ],

            'payee_name' => [
                'nullable',
                'string',
                'max:180',
            ],

            'payee_type' => [
                'nullable',
                'string',
                'max:30',
            ],

            'description' => [
                'required',
                'string',
                'max:255',
            ],

            'reference_number' => [
                'nullable',
                'string',
                'max:150',
            ],

            'notes' => [
                'nullable',
                'string',
            ],

            'internal_notes' => [
                'nullable',
                'string',
            ],

            'currency' => [
                'sometimes',
                'required',
                'string',
                'size:3',
            ],

            'exchange_rate' => [
                'sometimes',
                'required',
                'numeric',
                'gt:0',
            ],

            'subtotal' => [
                'required',
                'numeric',
                'min:0',
            ],

            'discount_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'vat_rate' => [
                'nullable',
                'numeric',
                'between:0,100',
            ],

            'withholding_tax_rate' => [
                'nullable',
                'numeric',
                'between:0,100',
            ],

        ])->validate();
    }

    /*
    |--------------------------------------------------------------------------
    | Expense Calculations
    |--------------------------------------------------------------------------
    */

    private function calculateAmounts(array $data): array
    {
        $subtotal = round(
            (float) $data['subtotal'],
            2
        );

        $discount = round(
            (float) ($data['discount_amount'] ?? 0),
            2
        );

        if ($discount > $subtotal) {
            throw ValidationException::withMessages([
                'discount_amount' =>
                    'Discount cannot exceed the expense subtotal.',
            ]);
        }

        $taxableBase = round(
            $subtotal - $discount,
            2
        );

        $vatRate = (float) ($data['vat_rate'] ?? 0);

        $whtRate = (float) (
            $data['withholding_tax_rate'] ?? 0
        );

        /*
         * VAT is calculated on the discounted subtotal.
         */

        $vatAmount = round(
            $taxableBase * ($vatRate / 100),
            2
        );

        /*
         * Withholding tax is calculated on the discounted
         * pre-VAT amount.
         */

        $withholdingTaxAmount = round(
            $taxableBase * ($whtRate / 100),
            2
        );

        /*
         * Gross expense includes VAT.
         * WHT does not reduce the recognised expense.
         */

        $totalAmount = round(
            $taxableBase + $vatAmount,
            2
        );

        if ($withholdingTaxAmount > $totalAmount) {
            throw ValidationException::withMessages([
                'withholding_tax_rate' =>
                    'Calculated withholding tax cannot exceed the expense total.',
            ]);
        }

        return [
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'vat_rate' => $vatRate,
            'vat_amount' => $vatAmount,
            'withholding_tax_rate' => $whtRate,
            'withholding_tax_amount' => $withholdingTaxAmount,
            'total_amount' => $totalAmount,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Data Preparation
    |--------------------------------------------------------------------------
    */

    private function expenseAttributes(array $data): array
    {
        return [
            'expense_date' => $data['expense_date'],
            'due_date' => $data['due_date'] ?? null,

            'expense_category_id' =>
                $data['expense_category_id'],

            'supplier_id' => $data['supplier_id'] ?? null,

            'payee_name' => $data['payee_name'] ?? null,

            'payee_type' => $data['payee_type'] ?? 'other',

            'description' => $data['description'],

            'reference_number' =>
                $data['reference_number'] ?? null,

            'notes' => $data['notes'] ?? null,

            'internal_notes' =>
                $data['internal_notes'] ?? null,

            'currency' => strtoupper(
                $data['currency'] ?? 'KES'
            ),

            'exchange_rate' =>
                $data['exchange_rate'] ?? 1,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Category Validation
    |--------------------------------------------------------------------------
    */

    private function ensureActiveCategory(int $categoryId): void
    {
        $category = ExpenseCategory::query()
            ->whereKey($categoryId)
            ->where('is_active', true)
            ->first();

        if (! $category) {
            throw ValidationException::withMessages([
                'expense_category_id' =>
                    'Select an active expense category.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Expense Number Generation
    |--------------------------------------------------------------------------
    */

    private function generateExpenseNumber(): string
    {
        do {
            $number = 'EXP-'
                . now()->format('Ymd')
                . '-'
                . strtoupper(Str::random(6));

        } while (
            Expense::query()
                ->where('expense_number', $number)
                ->exists()
        );

        return $number;
    }
}
