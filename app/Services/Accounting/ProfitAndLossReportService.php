<?php

namespace App\Services\Accounting;

use App\Models\Account;
use App\Models\JournalEntryLine;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class ProfitAndLossReportService
{
    /**
     * Generate a Profit and Loss report from posted journal entries.
     *
     * Reports are prepared on an accrual basis.
     */
    public function generate(string $fromDate, string $toDate): array
    {
        $from = Carbon::parse($fromDate)->startOfDay();
        $to = Carbon::parse($toDate)->endOfDay();

        if ($from->gt($to)) {
            throw new InvalidArgumentException(
                'The start date cannot be after the end date.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Cost of Sales Account Codes
        |--------------------------------------------------------------------------
        */

        $costOfSalesCodes = [
            '5110',
            '5120',
            '5130',
        ];

        /*
        |--------------------------------------------------------------------------
        | Retrieve Posting Accounts
        |--------------------------------------------------------------------------
        */

        $accounts = Account::query()
            ->where('is_active', true)
            ->whereDoesntHave('children')
            ->whereIn('account_type', [
                'income',
                'expense',
                'cost_of_goods_sold',
            ])
            ->orderBy('code')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Retrieve Expense Category Classifications
        |--------------------------------------------------------------------------
        |
        | Expense categories can identify whether an expense account
        | represents operating expenses, finance costs, stock losses
        | or other expenses.
        |
        | If the category mapping is unavailable, existing expense
        | accounts continue to be classified as operating expenses.
        |
        */

        $expenseClassifications = collect();

        if (
            Schema::hasTable('expense_categories')
            && Schema::hasColumn('expense_categories', 'account_id')
            && Schema::hasColumn('expense_categories', 'classification')
        ) {
            $expenseClassifications = DB::table('expense_categories')
                ->whereNotNull('account_id')
                ->whereIn(
                    'account_id',
                    $accounts
                        ->where('account_type', 'expense')
                        ->pluck('id')
                )
                ->select('account_id', 'classification')
                ->get()
                ->groupBy('account_id')
                ->map(function ($categories) {
                    $classifications = $categories
                        ->pluck('classification')
                        ->filter()
                        ->unique()
                        ->values();

                    // A GL account should not represent conflicting
                    // expense classifications.
                    return $classifications->count() === 1
                        ? $classifications->first()
                        : null;
                });
        }

        /*
        |--------------------------------------------------------------------------
        | Retrieve Posted Journal Totals
        |--------------------------------------------------------------------------
        */

        $accountIds = $accounts->pluck('id');

        $totals = JournalEntryLine::query()
            ->join(
                'journal_entries',
                'journal_entries.id',
                '=',
                'journal_entry_lines.journal_entry_id'
            )
            ->whereIn(
                'journal_entry_lines.account_id',
                $accountIds
            )
            ->where('journal_entries.status', 'posted')
            ->whereBetween('journal_entries.entry_date', [
                $from->toDateString(),
                $to->toDateString(),
            ])
            ->select(
                'journal_entry_lines.account_id',
                DB::raw(
                    'COALESCE(SUM(journal_entry_lines.debit), 0) as total_debit'
                ),
                DB::raw(
                    'COALESCE(SUM(journal_entry_lines.credit), 0) as total_credit'
                )
            )
            ->groupBy('journal_entry_lines.account_id')
            ->get()
            ->keyBy('account_id');

        /*
        |--------------------------------------------------------------------------
        | Initialize Report Sections
        |--------------------------------------------------------------------------
        */

        $incomeAccounts = collect();
        $discountAccounts = collect();
        $costOfSalesAccounts = collect();

        $operatingExpenseAccounts = collect();
        $financeCostAccounts = collect();
        $stockLossAccounts = collect();
        $otherExpenseAccounts = collect();

        /*
        |--------------------------------------------------------------------------
        | Classify Account Balances
        |--------------------------------------------------------------------------
        */

        foreach ($accounts as $account) {

            $row = $totals->get($account->id);

            $debit = (float) ($row->total_debit ?? 0);
            $credit = (float) ($row->total_credit ?? 0);

            /*
             * Calculate balance using normal balance.
             */

            $normalBalance = $account->normal_balance
                ?? (
                    $account->account_type === 'income'
                        ? 'credit'
                        : 'debit'
                );

            $balance = $normalBalance === 'debit'
                ? $debit - $credit
                : $credit - $debit;

            $balance = round($balance, 2);

            if (abs($balance) < 0.005) {
                continue;
            }

            /*
             * Preserve both keys for existing views and exports.
             */

            $item = [
                'id' => $account->id,
                'code' => $account->code,
                'name' => $account->name,
                'amount' => $balance,
                'balance' => $balance,
            ];

            /*
             * Sales Discounts and Returns.
             */

            if ((string) $account->code === '4900') {
                $discountAccounts->push($item);
                continue;
            }

            /*
             * Cost of Sales.
             */

            if (
                $account->account_type === 'cost_of_goods_sold'
                || in_array(
                    (string) $account->code,
                    $costOfSalesCodes,
                    true
                )
            ) {
                $costOfSalesAccounts->push($item);
                continue;
            }

            /*
             * Income.
             */

            if ($account->account_type === 'income') {
                $incomeAccounts->push($item);
                continue;
            }

            /*
             * Expense classification.
             */

            if ($account->account_type === 'expense') {

                $classification = $expenseClassifications->get(
                    $account->id
                );

                switch ($classification) {

                    case 'finance_cost':
                        $financeCostAccounts->push($item);
                        break;

                    case 'stock_loss':
                        $stockLossAccounts->push($item);
                        break;

                    case 'other_expense':
                        $otherExpenseAccounts->push($item);
                        break;

                    case 'operating_expense':
                    default:
                        $operatingExpenseAccounts->push($item);
                        break;
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Calculate Revenue
        |--------------------------------------------------------------------------
        */

        $grossRevenue = round(
            $incomeAccounts->sum('amount'),
            2
        );

        $salesDiscountsAndReturns = round(
            $discountAccounts->sum('amount'),
            2
        );

        $netRevenue = round(
            $grossRevenue - $salesDiscountsAndReturns,
            2
        );

        /*
        |--------------------------------------------------------------------------
        | Calculate Cost of Sales
        |--------------------------------------------------------------------------
        */

        $totalCostOfSales = round(
            $costOfSalesAccounts->sum('amount'),
            2
        );

        $grossProfit = round(
            $netRevenue - $totalCostOfSales,
            2
        );

        /*
        |--------------------------------------------------------------------------
        | Calculate Expense Categories
        |--------------------------------------------------------------------------
        */

        $totalOperatingExpenses = round(
            $operatingExpenseAccounts->sum('amount'),
            2
        );

        $totalFinanceCosts = round(
            $financeCostAccounts->sum('amount'),
            2
        );

        $totalStockLosses = round(
            $stockLossAccounts->sum('amount'),
            2
        );

        $totalOtherExpenses = round(
            $otherExpenseAccounts->sum('amount'),
            2
        );

        /*
        |--------------------------------------------------------------------------
        | Calculate Total Expenses
        |--------------------------------------------------------------------------
        */

        $totalExpenses = round(
            $totalOperatingExpenses
            + $totalFinanceCosts
            + $totalStockLosses
            + $totalOtherExpenses,
            2
        );

        /*
        |--------------------------------------------------------------------------
        | Calculate Net Profit
        |--------------------------------------------------------------------------
        */

        $netProfit = round(
            $grossProfit - $totalExpenses,
            2
        );

        /*
        |--------------------------------------------------------------------------
        | Profitability Indicators
        |--------------------------------------------------------------------------
        */

        $grossProfitMargin = $netRevenue > 0
            ? round(($grossProfit / $netRevenue) * 100, 2)
            : 0;

        $netProfitMargin = $netRevenue > 0
            ? round(($netProfit / $netRevenue) * 100, 2)
            : 0;

        /*
        |--------------------------------------------------------------------------
        | Return Report
        |--------------------------------------------------------------------------
        */

        return [

            'period' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],

            // Revenue
            'income_accounts' => $incomeAccounts->values(),

            'gross_revenue' => $grossRevenue,

            // Discounts
            'discount_accounts' => $discountAccounts->values(),

            'sales_discounts_and_returns' =>
                $salesDiscountsAndReturns,

            'net_revenue' => $netRevenue,

            // Cost of Sales
            'cost_of_sales_accounts' =>
                $costOfSalesAccounts->values(),

            'total_cost_of_sales' => $totalCostOfSales,

            'gross_profit' => $grossProfit,

            // Operating Expenses
            'operating_expense_accounts' =>
                $operatingExpenseAccounts->values(),

            'total_operating_expenses' =>
                $totalOperatingExpenses,

            // Finance Costs
            'finance_cost_accounts' =>
                $financeCostAccounts->values(),

            'total_finance_costs' => $totalFinanceCosts,

            // Stock Losses
            'stock_loss_accounts' =>
                $stockLossAccounts->values(),

            'total_stock_losses' => $totalStockLosses,

            // Other Expenses
            'other_expense_accounts' =>
                $otherExpenseAccounts->values(),

            'total_other_expenses' => $totalOtherExpenses,

            // Overall Expenses
            'total_expenses' => $totalExpenses,

            // Final Result
            'net_profit' => $netProfit,

            'gross_profit_margin' => $grossProfitMargin,

            'net_profit_margin' => $netProfitMargin,

            'is_profitable' => $netProfit > 0,

            'is_break_even' => abs($netProfit) < 0.005,

            'is_loss' => $netProfit < -0.005,
        ];
    }
}
