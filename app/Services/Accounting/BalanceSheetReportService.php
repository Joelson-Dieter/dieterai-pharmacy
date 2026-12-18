<?php

namespace App\Services\Accounting;

use App\Models\Account;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BalanceSheetReportService
{
    public function __construct(
        protected ProfitAndLossReportService $profitAndLossService
    ) {
    }

    /**
     * Generate a Balance Sheet as at a specified date.
     *
     * Includes posted journal entries only.
     * Uses the calendar year (January to December) as the financial year.
     */
    public function generate(string $asAtDate): array
    {
        try {
            $date = Carbon::parse($asAtDate)->startOfDay();
        } catch (\Throwable $exception) {
            throw new InvalidArgumentException(
                'Please provide a valid Balance Sheet date.'
            );
        }

        if ($date->toDateString() > now()->toDateString()) {
            throw new InvalidArgumentException(
                'The Balance Sheet date cannot be in the future.'
            );
        }

        $dateString = $date->toDateString();

        /*
        |--------------------------------------------------------------------------
        | 1. Retrieve active posting accounts
        |--------------------------------------------------------------------------
        |
        | Parent accounts are excluded because their balances are represented
        | by their individual posting accounts.
        |
        */

        $accounts = Account::query()
            ->where('is_active', true)
            ->whereIn('account_type', [
                'asset',
                'liability',
                'equity',
            ])
            ->whereDoesntHave('children')
            ->orderBy('code')
            ->get();

        $accountIds = $accounts->pluck('id');

        /*
        |--------------------------------------------------------------------------
        | 2. Calculate balances from posted journal entries
        |--------------------------------------------------------------------------
        |
        | Balance Sheet accounts carry their balances forward.
        | Therefore, all posted entries up to the reporting date are included.
        |
        */

        $balances = DB::table('journal_entry_lines')
            ->join(
                'journal_entries',
                'journal_entries.id',
                '=',
                'journal_entry_lines.journal_entry_id'
            )
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.entry_date', '<=', $dateString)
            ->whereIn('journal_entry_lines.account_id', $accountIds)
            ->select(
                'journal_entry_lines.account_id',
                DB::raw('COALESCE(SUM(journal_entry_lines.debit), 0) AS total_debit'),
                DB::raw('COALESCE(SUM(journal_entry_lines.credit), 0) AS total_credit')
            )
            ->groupBy('journal_entry_lines.account_id')
            ->get()
            ->keyBy('account_id');

        /*
        |--------------------------------------------------------------------------
        | 3. Separate account balances
        |--------------------------------------------------------------------------
        */

        $assetAccounts = [];
        $liabilityAccounts = [];
        $equityAccounts = [];

        $totalAssets = 0;
        $totalLiabilities = 0;
        $totalEquity = 0;

        $currentYearEarningsAccount = 0;

        foreach ($accounts as $account) {
            $balance = $balances->get($account->id);

            $debit = (float) ($balance->total_debit ?? 0);
            $credit = (float) ($balance->total_credit ?? 0);

            $normalBalance = strtolower(
                trim((string) $account->normal_balance)
            );

            /*
             * Validate normal balance instead of silently treating
             * unexpected values as credit-normal.
             */
            if (!in_array($normalBalance, ['debit', 'credit'], true)) {
                throw new InvalidArgumentException(
                    "Account {$account->code} has an invalid normal balance."
                );
            }

            $amount = $normalBalance === 'debit'
                ? $debit - $credit
                : $credit - $debit;

            $amount = round($amount, 2);

            $row = [
                'id' => $account->id,
                'code' => $account->code,
                'name' => $account->name,
                'amount' => $amount,
            ];

            /*
            |--------------------------------------------------------------------------
            | Assets
            |--------------------------------------------------------------------------
            */

            if ($account->account_type === 'asset') {
                $assetAccounts[] = $row;
                $totalAssets += $amount;

                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Liabilities
            |--------------------------------------------------------------------------
            */

            if ($account->account_type === 'liability') {
                $liabilityAccounts[] = $row;
                $totalLiabilities += $amount;

                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Current Year Earnings Account
            |--------------------------------------------------------------------------
            |
            | Account 3040 is presented together with the unclosed
            | current-year Profit and Loss result below.
            |
            */

            if ((string) $account->code === '3040') {
                $currentYearEarningsAccount += $amount;

                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Other Equity Accounts
            |--------------------------------------------------------------------------
            */

            $equityAccounts[] = $row;
            $totalEquity += $amount;
        }

        /*
        |--------------------------------------------------------------------------
        | 4. Calculate current-year profit or loss
        |--------------------------------------------------------------------------
        |
        | This assumes a January-December financial year.
        |
        | Account 3040 contains earnings already transferred through
        | closing journals. The Profit and Loss report supplies any
        | remaining unclosed current-year result.
        |
        | IMPORTANT:
        | This addition assumes closing journals correctly clear the
        | corresponding income and expense account balances.
        |
        */

        $yearStart = $date->copy()
            ->startOfYear()
            ->toDateString();

        $profitAndLoss = $this->profitAndLossService->generate(
            $yearStart,
            $dateString
        );

        $currentYearProfit = round(
            (float) ($profitAndLoss['net_profit'] ?? 0),
            2
        );

        $currentYearEarningsAccount = round(
            $currentYearEarningsAccount,
            2
        );

        /*
         * Combined current-year earnings:
         * - Amount already transferred to account 3040.
         * - Remaining unclosed current-year profit or loss.
         */
        $currentYearEarnings = round(
            $currentYearEarningsAccount + $currentYearProfit,
            2
        );

        $equityAccounts[] = [
            'id' => null,
            'code' => 'CURRENT-YEAR',
            'name' => 'Current Year Profit / (Loss)',
            'amount' => $currentYearEarnings,
        ];

        $totalEquity += $currentYearEarnings;

        /*
        |--------------------------------------------------------------------------
        | 5. Calculate financial position totals
        |--------------------------------------------------------------------------
        */

        $totalAssets = round($totalAssets, 2);
        $totalLiabilities = round($totalLiabilities, 2);
        $totalEquity = round($totalEquity, 2);

        $totalLiabilitiesAndEquity = round(
            $totalLiabilities + $totalEquity,
            2
        );

        /*
         * Positive difference means assets exceed liabilities and equity.
         * Negative difference means liabilities and equity exceed assets.
         */
        $difference = round(
            $totalAssets - $totalLiabilitiesAndEquity,
            2
        );

        /*
        |--------------------------------------------------------------------------
        | 6. Return report
        |--------------------------------------------------------------------------
        */

        return [
            'as_at_date' => $dateString,

            // Account breakdowns
            'asset_accounts' => $assetAccounts,
            'liability_accounts' => $liabilityAccounts,
            'equity_accounts' => $equityAccounts,

            // Main totals
            'total_assets' => $totalAssets,
            'total_liabilities' => $totalLiabilities,
            'total_equity' => $totalEquity,

            // Current-year earnings
            'current_year_profit' => $currentYearProfit,
            'current_year_earnings_account' => $currentYearEarningsAccount,
            'current_year_earnings' => $currentYearEarnings,

            // Balance Sheet equation
            'total_liabilities_and_equity' => $totalLiabilitiesAndEquity,

            // Balance verification
            'difference' => $difference,
            'is_balanced' => abs($difference) < 0.01,

            // Profitability indicators
            'is_profitable' => $currentYearEarnings > 0,
            'is_loss' => $currentYearEarnings < 0,
            'is_break_even' => $currentYearEarnings == 0,

            // Account counts
            'total_asset_accounts' => count($assetAccounts),
            'total_liability_accounts' => count($liabilityAccounts),
            'total_equity_accounts' => count($equityAccounts),
        ];
    }
}
