<?php

namespace App\Services\Accounting;

use App\Models\Account;
use App\Models\JournalEntry;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class CashFlowStatementReportService
{
    /**
     * Cash and cash-equivalent account codes.
     */
    protected array $cashAccountCodes = [
        '1110',
        '1120',
        '1130',
    ];

    /**
     * Generate the direct-method cash flow statement.
     */
    public function generate(string $fromDate, string $toDate): array
    {
        $from = Carbon::parse($fromDate)->startOfDay();
        $to = Carbon::parse($toDate)->endOfDay();

        if ($from->gt($to)) {
            throw new InvalidArgumentException(
                'The starting date cannot be after the ending date.'
            );
        }

        $cashAccounts = Account::query()
            ->whereIn('code', $this->cashAccountCodes)
            ->get();

        $foundCodes = $cashAccounts
            ->pluck('code')
            ->map(fn ($code) => trim((string) $code))
            ->all();

        $missingCodes = array_diff(
            $this->cashAccountCodes,
            $foundCodes
        );

        if (! empty($missingCodes)) {
            throw new RuntimeException(
                'The following cash accounts are missing from the Chart of Accounts: '
                . implode(', ', $missingCodes)
            );
        }

        $cashAccountIds = $cashAccounts->pluck('id')->all();

        /*
        |--------------------------------------------------------------------------
        | OPENING CASH BALANCE
        |--------------------------------------------------------------------------
        */

        $openingTotals = DB::table('journal_entry_lines')
            ->join(
                'journal_entries',
                'journal_entries.id',
                '=',
                'journal_entry_lines.journal_entry_id'
            )
            ->where('journal_entries.status', 'posted')
            ->where(
                'journal_entries.entry_date',
                '<',
                $from->toDateString()
            )
            ->whereIn(
                'journal_entry_lines.account_id',
                $cashAccountIds
            )
            ->selectRaw('COALESCE(SUM(journal_entry_lines.debit), 0) as debit')
            ->selectRaw('COALESCE(SUM(journal_entry_lines.credit), 0) as credit')
            ->first();

        $openingCash = round(
            (float) $openingTotals->debit
            - (float) $openingTotals->credit,
            2
        );

        /*
        |--------------------------------------------------------------------------
        | POSTED JOURNAL ENTRIES
        |--------------------------------------------------------------------------
        */

        $journalEntries = JournalEntry::query()
            ->posted()
            ->whereBetween('entry_date', [
                $from->toDateString(),
                $to->toDateString(),
            ])
            ->whereHas('lines', function ($query) use ($cashAccountIds) {
                $query->whereIn('account_id', $cashAccountIds);
            })
            ->with(['lines.account'])
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | INITIALISE ACTIVITIES
        |--------------------------------------------------------------------------
        */

        $activities = [
            'operating' => $this->emptyActivity(),
            'investing' => $this->emptyActivity(),
            'financing' => $this->emptyActivity(),
            'unclassified' => $this->emptyActivity(),
        ];

        $transactions = [];

        /*
        |--------------------------------------------------------------------------
        | PROCESS EACH JOURNAL
        |--------------------------------------------------------------------------
        |
        | Cash debits are receipts.
        | Cash credits are payments.
        |
        | We process both sides independently instead of netting all cash
        | lines together. This prevents mixed journals from losing their
        | gross receipts and payments.
        |
        */

        foreach ($journalEntries as $entry) {
            $cashLines = $entry->lines->filter(
                fn ($line) => in_array(
                    (int) $line->account_id,
                    $cashAccountIds,
                    true
                )
            );

            $counterpartLines = $entry->lines->reject(
                fn ($line) => in_array(
                    (int) $line->account_id,
                    $cashAccountIds,
                    true
                )
            );

            $cashDebits = round(
                (float) $cashLines->sum('debit'),
                2
            );

            $cashCredits = round(
                (float) $cashLines->sum('credit'),
                2
            );

            /*
             * A journal containing only transfers between our own cash
             * accounts has no external cash flow.
             */
            if ($counterpartLines->isEmpty()) {
                continue;
            }

            /*
             * CASH RECEIPTS
             *
             * Cash debit is matched against counterpart credits.
             */
            if ($cashDebits > 0) {
                $receiptCounterparts = $counterpartLines->filter(
                    fn ($line) => (float) $line->credit > 0
                );

                $this->processCashSide(
                    $activities,
                    $transactions,
                    $entry,
                    $receiptCounterparts,
                    $cashDebits,
                    true
                );
            }

            /*
             * CASH PAYMENTS
             *
             * Cash credit is matched against counterpart debits.
             */
            if ($cashCredits > 0) {
                $paymentCounterparts = $counterpartLines->filter(
                    fn ($line) => (float) $line->debit > 0
                );

                $this->processCashSide(
                    $activities,
                    $transactions,
                    $entry,
                    $paymentCounterparts,
                    $cashCredits,
                    false
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | ACTIVITY TOTALS
        |--------------------------------------------------------------------------
        */

        foreach ($activities as $key => $activity) {
            $activities[$key] = $this->calculateActivityTotals($activity);
        }

        $operatingNet = $activities['operating']['net'];
        $investingNet = $activities['investing']['net'];
        $financingNet = $activities['financing']['net'];
        $unclassifiedNet = $activities['unclassified']['net'];

        /*
        |--------------------------------------------------------------------------
        | NET CASH MOVEMENT
        |--------------------------------------------------------------------------
        */

        $netCashMovement = round(
            $operatingNet
            + $investingNet
            + $financingNet
            + $unclassifiedNet,
            2
        );

        $closingCash = round(
            $openingCash + $netCashMovement,
            2
        );

        /*
        |--------------------------------------------------------------------------
        | ACTUAL CLOSING CASH BALANCE
        |--------------------------------------------------------------------------
        */

        $closingTotals = DB::table('journal_entry_lines')
            ->join(
                'journal_entries',
                'journal_entries.id',
                '=',
                'journal_entry_lines.journal_entry_id'
            )
            ->where('journal_entries.status', 'posted')
            ->where(
                'journal_entries.entry_date',
                '<=',
                $to->toDateString()
            )
            ->whereIn(
                'journal_entry_lines.account_id',
                $cashAccountIds
            )
            ->selectRaw('COALESCE(SUM(journal_entry_lines.debit), 0) as debit')
            ->selectRaw('COALESCE(SUM(journal_entry_lines.credit), 0) as credit')
            ->first();

        $actualClosingCash = round(
            (float) $closingTotals->debit
            - (float) $closingTotals->credit,
            2
        );

        $reconciliationDifference = round(
            $actualClosingCash - $closingCash,
            2
        );

        $isReconciled = abs($reconciliationDifference) < 0.01;

        /*
        |--------------------------------------------------------------------------
        | CASH ACCOUNT BREAKDOWN
        |--------------------------------------------------------------------------
        */

        $cashAccountBalances = $this->getCashAccountBalances(
            $cashAccounts,
            $from,
            $to
        );

        /*
        |--------------------------------------------------------------------------
        | TRANSACTION SORTING
        |--------------------------------------------------------------------------
        */

        $transactions = collect($transactions)
            ->sortBy([
                ['date', 'asc'],
                ['journal_number', 'asc'],
            ])
            ->values()
            ->all();

        /*
        |--------------------------------------------------------------------------
        | FINAL REPORT
        |--------------------------------------------------------------------------
        */

        return [
            'from_date' => $from->toDateString(),
            'to_date' => $to->toDateString(),

            'opening_cash' => $openingCash,

            'operating_activities' => $activities['operating'],
            'investing_activities' => $activities['investing'],
            'financing_activities' => $activities['financing'],
            'unclassified_activities' => $activities['unclassified'],

            'net_operating_cash_flow' => $operatingNet,
            'net_investing_cash_flow' => $investingNet,
            'net_financing_cash_flow' => $financingNet,
            'net_unclassified_cash_flow' => $unclassifiedNet,

            'net_cash_movement' => $netCashMovement,

            'closing_cash' => $closingCash,
            'actual_closing_cash' => $actualClosingCash,

            'reconciliation_difference' => $reconciliationDifference,
            'is_reconciled' => $isReconciled,

            'cash_account_balances' => $cashAccountBalances,

            'transactions' => $transactions,
            'transaction_count' => count($transactions),

            'is_balanced' => $isReconciled,

            'status' => $isReconciled
                ? 'reconciled'
                : 'requires_review',
        ];
    }

    /**
     * Process either cash receipts or cash payments.
     */
    protected function processCashSide(
        array &$activities,
        array &$transactions,
        JournalEntry $entry,
        Collection $counterpartLines,
        float $cashAmount,
        bool $isInflow
    ): void {
        $cashAmount = round($cashAmount, 2);

        if ($cashAmount <= 0) {
            return;
        }

        $counterpartTotal = $isInflow
            ? (float) $counterpartLines->sum('credit')
            : (float) $counterpartLines->sum('debit');

        /*
         * No corresponding journal lines: retain the movement as
         * unclassified instead of silently losing it.
         */
        if ($counterpartLines->isEmpty() || $counterpartTotal <= 0) {
            $amount = $isInflow ? $cashAmount : -$cashAmount;

            $this->addFlow(
                $activities,
                'unclassified',
                'Unidentified cash movement',
                $amount,
                null,
                $entry,
                'No matching counterpart journal line was found.'
            );

            $transactions[] = $this->transactionRow(
                $entry,
                'unclassified',
                $amount,
                'Unidentified cash movement'
            );

            return;
        }

        /*
         * Allocate the cash amount proportionally across counterpart
         * accounts. The final line receives any rounding remainder.
         */
        $allocationRatio = min(
            1,
            $cashAmount / $counterpartTotal
        );

        $allocatedTotal = 0;
        $lines = $counterpartLines->values();

        foreach ($lines as $index => $line) {
            $account = $line->account;

            $counterpartAmount = $isInflow
                ? (float) $line->credit
                : (float) $line->debit;

            if ($counterpartAmount <= 0) {
                continue;
            }

            $isLastLine = $index === $lines->count() - 1;

            $allocatedAmount = $isLastLine
                ? round(
                    min(
                        $cashAmount - $allocatedTotal,
                        $counterpartAmount * $allocationRatio
                    ),
                    2
                )
                : round(
                    $counterpartAmount * $allocationRatio,
                    2
                );

            if ($allocatedAmount <= 0) {
                continue;
            }

            $allocatedTotal = round(
                $allocatedTotal + $allocatedAmount,
                2
            );

            $classification = $account
                ? $this->classifyAccount($account)
                : 'unclassified';

            $accountName = $account
                ? $account->name
                : 'Unknown account';

            $accountCode = $account
                ? $account->code
                : null;

            $signedAmount = $isInflow
                ? $allocatedAmount
                : -$allocatedAmount;

            $this->addFlow(
                $activities,
                $classification,
                $accountName,
                $signedAmount,
                $account,
                $entry,
                $account ? null : 'The counterpart account could not be loaded.'
            );

            $transactions[] = $this->transactionRow(
                $entry,
                $classification,
                $signedAmount,
                $accountName,
                $accountCode
            );
        }

        /*
         * If the cash amount is greater than the matched counterpart
         * amount, show the difference as unclassified.
         */
        $unallocatedAmount = round(
            $cashAmount - $allocatedTotal,
            2
        );

        if ($unallocatedAmount > 0.009) {
            $signedAmount = $isInflow
                ? $unallocatedAmount
                : -$unallocatedAmount;

            $this->addFlow(
                $activities,
                'unclassified',
                'Unallocated cash movement',
                $signedAmount,
                null,
                $entry,
                'The cash movement exceeds the matched counterpart amount.'
            );

            $transactions[] = $this->transactionRow(
                $entry,
                'unclassified',
                $signedAmount,
                'Unallocated cash movement'
            );
        }
    }

    /**
     * Create an empty activity section.
     */
    protected function emptyActivity(): array
    {
        return [
            'inflows' => [],
            'outflows' => [],
            'total_inflows' => 0,
            'total_outflows' => 0,
            'net' => 0,
        ];
    }

    /**
     * Classify a counterpart account.
     */
    protected function classifyAccount(Account $account): string
    {
        $code = trim((string) $account->code);

        /*
         * INVESTING ACTIVITIES
         *
         * Fixed asset acquisitions and disposals.
         * Accumulated depreciation is excluded because depreciation
         * itself is a non-cash adjustment.
         */
        if (in_array($code, [
            '1210',
            '1220',
            '1230',
        ], true)) {
            return 'investing';
        }

        /*
         * FINANCING ACTIVITIES
         *
         * Business loans, owner capital and drawings.
         */
        if (in_array($code, [
            '2210',
            '3010',
            '3020',
        ], true)) {
            return 'financing';
        }

        /*
         * OPERATING WORKING CAPITAL ACCOUNTS
         */
        if (in_array($code, [
            '1140', // Accounts Receivable
            '1150', // Medicine Inventory
            '1160', // Prepaid Expenses
            '1170', // VAT Input
            '2110', // Accounts Payable
            '2120', // Customer Deposits
            '2130', // VAT Output
            '2140', // Other Tax Payable
            '2150', // Accrued Expenses
            '2160', // Salaries Payable
        ], true)) {
            return 'operating';
        }

        /*
         * REVENUE AND EXPENSE ACCOUNTS
         */
        if (
            in_array($account->account_type, [
                'income',
                'expense',
                'cost_of_goods_sold',
            ], true)
            || str_starts_with($code, '4')
            || str_starts_with($code, '5')
            || str_starts_with($code, '6')
        ) {
            return 'operating';
        }

        /*
         * Other accounts are deliberately not guessed.
         */
        return 'unclassified';
    }

    /**
     * Add a cash movement to an activity.
     */
    protected function addFlow(
        array &$activities,
        string $classification,
        string $name,
        float $amount,
        ?Account $account,
        JournalEntry $entry,
        ?string $note = null
    ): void {
        if (! isset($activities[$classification])) {
            $classification = 'unclassified';
        }

        $row = [
            'account_id' => $account?->id,
            'code' => $account?->code,
            'name' => $name,
            'amount' => round(abs($amount), 2),
            'signed_amount' => round($amount, 2),
            'entry_number' => $entry->entry_number,
            'entry_date' => $this->formatDate($entry->entry_date),
            'description' => $entry->description,
            'source_type' => $entry->source_type,
            'source_id' => $entry->source_id,
            'note' => $note,
        ];

        if ($amount >= 0) {
            $activities[$classification]['inflows'][] = $row;
        } else {
            $activities[$classification]['outflows'][] = $row;
        }
    }

    /**
     * Calculate activity totals.
     */
    protected function calculateActivityTotals(array $activity): array
    {
        $activity['total_inflows'] = round(
            collect($activity['inflows'])->sum('amount'),
            2
        );

        $activity['total_outflows'] = round(
            collect($activity['outflows'])->sum('amount'),
            2
        );

        $activity['net'] = round(
            $activity['total_inflows']
            - $activity['total_outflows'],
            2
        );

        return $activity;
    }

    /**
     * Format a detailed transaction row.
     *
     * Both the new and legacy field names are returned so that
     * existing index and print views remain compatible.
     */
    protected function transactionRow(
        JournalEntry $entry,
        string $classification,
        float $amount,
        string $accountName,
        ?string $accountCode = null
    ): array {
        $inflow = $amount > 0 ? round($amount, 2) : 0;
        $outflow = $amount < 0 ? round(abs($amount), 2) : 0;

        return [
            'date' => $this->formatDate($entry->entry_date),

            'journal_number' => $entry->entry_number,
            'entry_number' => $entry->entry_number,

            'description' => $entry->description,
            'source_type' => $entry->source_type,
            'source_id' => $entry->source_id,

            'activity' => ucfirst($classification),
            'classification' => $classification,

            'account_code' => $accountCode,
            'account_name' => $accountName,

            'cash_inflow' => $inflow,
            'cash_outflow' => $outflow,

            // Legacy aliases for existing views.
            'inflow' => $inflow,
            'outflow' => $outflow,

            'net_amount' => round($amount, 2),
        ];
    }

    /**
     * Get cash account opening, movement and closing balances.
     */
    protected function getCashAccountBalances(
        Collection $accounts,
        Carbon $from,
        Carbon $to
    ): array {
        $accountIds = $accounts->pluck('id')->all();

        $openingRows = DB::table('journal_entry_lines')
            ->join(
                'journal_entries',
                'journal_entries.id',
                '=',
                'journal_entry_lines.journal_entry_id'
            )
            ->where('journal_entries.status', 'posted')
            ->where(
                'journal_entries.entry_date',
                '<',
                $from->toDateString()
            )
            ->whereIn('journal_entry_lines.account_id', $accountIds)
            ->select('journal_entry_lines.account_id')
            ->selectRaw('COALESCE(SUM(journal_entry_lines.debit), 0) as debit')
            ->selectRaw('COALESCE(SUM(journal_entry_lines.credit), 0) as credit')
            ->groupBy('journal_entry_lines.account_id')
            ->get()
            ->keyBy('account_id');

        $periodRows = DB::table('journal_entry_lines')
            ->join(
                'journal_entries',
                'journal_entries.id',
                '=',
                'journal_entry_lines.journal_entry_id'
            )
            ->where('journal_entries.status', 'posted')
            ->whereBetween('journal_entries.entry_date', [
                $from->toDateString(),
                $to->toDateString(),
            ])
            ->whereIn('journal_entry_lines.account_id', $accountIds)
            ->select('journal_entry_lines.account_id')
            ->selectRaw('COALESCE(SUM(journal_entry_lines.debit), 0) as debit')
            ->selectRaw('COALESCE(SUM(journal_entry_lines.credit), 0) as credit')
            ->groupBy('journal_entry_lines.account_id')
            ->get()
            ->keyBy('account_id');

        $result = [];

        foreach ($accounts as $account) {
            $opening = $openingRows->get($account->id);
            $period = $periodRows->get($account->id);

            $openingDebit = (float) ($opening->debit ?? 0);
            $openingCredit = (float) ($opening->credit ?? 0);

            $debits = (float) ($period->debit ?? 0);
            $credits = (float) ($period->credit ?? 0);

            $openingBalance = round(
                $openingDebit - $openingCredit,
                2
            );

            $movement = round(
                $debits - $credits,
                2
            );

            $result[] = [
                'code' => $account->code,
                'name' => $account->name,

                'opening_balance' => $openingBalance,

                'total_inflows' => round($debits, 2),
                'total_outflows' => round($credits, 2),

                'net_movement' => $movement,

                'closing_balance' => round(
                    $openingBalance + $movement,
                    2
                ),
            ];
        }

        return $result;
    }

    /**
     * Safely format a journal date.
     */
    protected function formatDate(mixed $date): ?string
    {
        if (! $date) {
            return null;
        }

        return Carbon::parse($date)->format('Y-m-d');
    }
}
