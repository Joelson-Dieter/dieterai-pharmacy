<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    /**
     * Display the pharmacy and financial dashboard.
     */
    public function index(Request $request)
    {
        $now = Carbon::now();
        $today = Carbon::today();

        /*
        |--------------------------------------------------------------------------
        | FINANCIAL REPORTING PERIOD
        |--------------------------------------------------------------------------
        */

        $period = $request->input('period', 'month');

        $allowedPeriods = [
            'today',
            'week',
            'month',
            'last_month',
            'quarter',
            'year',
            'custom',
        ];

        if (!in_array($period, $allowedPeriods, true)) {
            $period = 'month';
        }

        switch ($period) {
            case 'today':
                $periodStart = $today->copy()->startOfDay();
                $periodEnd = $today->copy()->endOfDay();
                break;

            case 'week':
                $periodStart = $now->copy()->startOfWeek()->startOfDay();
                $periodEnd = $now->copy()->endOfWeek()->endOfDay();
                break;

            case 'last_month':
                $periodStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
                $periodEnd = $now->copy()->subMonthNoOverflow()->endOfMonth();
                break;

            case 'quarter':
                $periodStart = $now->copy()->startOfQuarter()->startOfDay();
                $periodEnd = $now->copy()->endOfQuarter()->endOfDay();
                break;

            case 'year':
                $periodStart = $now->copy()->startOfYear()->startOfDay();
                $periodEnd = $now->copy()->endOfYear()->endOfDay();
                break;

            case 'custom':
                $validated = $request->validate([
                    'date_from' => ['required', 'date'],
                    'date_to' => ['required', 'date', 'after_or_equal:date_from'],
                ]);

                $periodStart = Carbon::parse($validated['date_from'])->startOfDay();
                $periodEnd = Carbon::parse($validated['date_to'])->endOfDay();
                break;

            default:
                $periodStart = $now->copy()->startOfMonth()->startOfDay();
                $periodEnd = $now->copy()->endOfMonth()->endOfDay();
                break;
        }

        $dateFrom = $periodStart->toDateString();
        $dateTo = $periodEnd->toDateString();

        $periodLabel = match ($period) {
            'today' => 'Today',
            'week' => 'This Week',
            'month' => 'This Month',
            'last_month' => 'Last Month',
            'quarter' => 'This Quarter',
            'year' => 'This Year',
            'custom' => 'Custom Period',
            default => 'This Month',
        };

        /*
        |--------------------------------------------------------------------------
        | SALES
        |--------------------------------------------------------------------------
        */

        $saleStatuses = ['completed', 'credit'];

        $validSales = DB::table('pos_sales')
            ->whereIn('sale_status', $saleStatuses)
            ->whereNotNull('sold_at');

        $todaySales = (clone $validSales)
            ->whereDate('sold_at', $today)
            ->count();

        $todayRevenue = (clone $validSales)
            ->whereDate('sold_at', $today)
            ->sum('total_amount');

        $todayCollected = (clone $validSales)
            ->whereDate('sold_at', $today)
            ->sum('amount_paid');

        $todayOutstanding = (clone $validSales)
            ->whereDate('sold_at', $today)
            ->sum('balance_due');

        $totalCustomerOutstanding = (clone $validSales)
            ->sum('balance_due');

        $monthlyRevenue = (clone $validSales)
            ->whereBetween('sold_at', [
                $now->copy()->startOfMonth(),
                $now->copy()->endOfMonth(),
            ])
            ->sum('total_amount');

        $monthlyCollected = (clone $validSales)
            ->whereBetween('sold_at', [
                $now->copy()->startOfMonth(),
                $now->copy()->endOfMonth(),
            ])
            ->sum('amount_paid');

        $monthlyOutstanding = (clone $validSales)
            ->whereBetween('sold_at', [
                $now->copy()->startOfMonth(),
                $now->copy()->endOfMonth(),
            ])
            ->sum('balance_due');

        $monthlySalesCount = (clone $validSales)
            ->whereBetween('sold_at', [
                $now->copy()->startOfMonth(),
                $now->copy()->endOfMonth(),
            ])
            ->count();

        $periodSales = (clone $validSales)
            ->whereBetween('sold_at', [$periodStart, $periodEnd]);

        $periodRevenue = (float) (clone $periodSales)->sum('total_amount');
        $periodCollections = (float) (clone $periodSales)->sum('amount_paid');
        $periodCustomerCredit = (float) (clone $periodSales)->sum('balance_due');
        $periodSalesCount = (int) (clone $periodSales)->count();

        /*
        |--------------------------------------------------------------------------
        | INVENTORY
        |--------------------------------------------------------------------------
        */

        $usableBatches = DB::table('inventory_batches')
            ->where('status', 'active')
            ->whereDate('expiry_date', '>=', $today)
            ->where('available_quantity', '>', 0);

        $totalMedicines = DB::table('medicines')
            ->where('is_active', true)
            ->count();

        $totalStockQuantity = (clone $usableBatches)
            ->sum('available_quantity');

        $inventoryValue = (clone $usableBatches)
            ->selectRaw(
                'COALESCE(SUM(available_quantity * purchase_price), 0) as stock_value'
            )
            ->value('stock_value');

        $potentialSalesValue = (clone $usableBatches)
            ->selectRaw(
                'COALESCE(SUM(available_quantity * selling_price), 0) as sales_value'
            )
            ->value('sales_value');

        /*
        |--------------------------------------------------------------------------
        | LOW STOCK MEDICINES
        |--------------------------------------------------------------------------
        */

        $medicineStock = DB::table('medicines as m')
            ->leftJoin('inventory_batches as b', function ($join) use ($today) {
                $join->on('m.id', '=', 'b.medicine_id')
                    ->where('b.status', '=', 'active')
                    ->whereDate('b.expiry_date', '>=', $today);
            })
            ->where('m.is_active', true)
            ->groupBy(
                'm.id',
                'm.name',
                'm.medicine_code',
                'm.reorder_level'
            )
            ->select(
                'm.id',
                'm.name',
                'm.medicine_code',
                'm.reorder_level'
            )
            ->selectRaw(
                'COALESCE(SUM(b.available_quantity), 0) as available_stock'
            );

        $lowStockMedicines = DB::query()
            ->fromSub(clone $medicineStock, 'medicine_stock')
            ->whereColumn('available_stock', '<=', 'reorder_level')
            ->orderBy('available_stock')
            ->get();

        $lowStockCount = $lowStockMedicines->count();

        $outOfStockCount = $lowStockMedicines
            ->filter(fn ($medicine) => (float) $medicine->available_stock <= 0)
            ->count();

        /*
        |--------------------------------------------------------------------------
        | EXPIRY MONITORING
        |--------------------------------------------------------------------------
        */

        $expiryLimit = $today->copy()->addDays(90);

        $expiredBatches = DB::table('inventory_batches')
            ->where('status', 'active')
            ->whereDate('expiry_date', '<', $today)
            ->where('available_quantity', '>', 0);

        $expiredBatchCount = (clone $expiredBatches)->count();

        $expiredMedicineCount = (clone $expiredBatches)
            ->distinct()
            ->count('medicine_id');

        $expiringBatches = DB::table('inventory_batches')
            ->where('status', 'active')
            ->whereDate('expiry_date', '>=', $today)
            ->whereDate('expiry_date', '<=', $expiryLimit)
            ->where('available_quantity', '>', 0);

        $expiringBatchCount = (clone $expiringBatches)->count();

        $expiringMedicineCount = (clone $expiringBatches)
            ->distinct()
            ->count('medicine_id');

        /*
        |--------------------------------------------------------------------------
        | EXPENSES AND FINANCIAL PERFORMANCE
        |--------------------------------------------------------------------------
        */

        $expenseSummary = [
            'total' => 0,
            'operating' => 0,
            'finance_costs' => 0,
            'stock_losses' => 0,
            'other_expenses' => 0,
            'paid' => 0,
            'outstanding' => 0,
            'unpaid_count' => 0,
            'overdue' => 0,
            'overdue_count' => 0,
            'draft_count' => 0,
            'posted_count' => 0,
        ];

        $expenseCategoryBreakdown = collect();
        $recentExpenses = collect();

        if (Schema::hasTable('expenses')) {
            $postedExpenses = DB::table('expenses')
                ->where('status', 'posted');

            $periodExpenses = (clone $postedExpenses)
                ->whereBetween('expense_date', [$dateFrom, $dateTo]);

            $expenseSummary['total'] = (float) (clone $periodExpenses)
                ->sum('total_amount');

            $expenseSummary['paid'] = (float) (clone $periodExpenses)
                ->sum('amount_paid');

            $expenseSummary['outstanding'] = (float) (clone $periodExpenses)
                ->sum('balance_due');

            $expenseSummary['draft_count'] = (int) DB::table('expenses')
                ->where('status', 'draft')
                ->whereBetween('expense_date', [$dateFrom, $dateTo])
                ->count();

            $expenseSummary['posted_count'] = (int) (clone $periodExpenses)
                ->count();

            $outstandingExpenses = (clone $postedExpenses)
                ->whereIn('payment_status', ['unpaid', 'partially_paid'])
                ->where('balance_due', '>', 0);

            $expenseSummary['unpaid_count'] = (int) (clone $outstandingExpenses)
                ->count();

            $expenseSummary['overdue'] = (float) (clone $outstandingExpenses)
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', $today)
                ->sum('balance_due');

            $expenseSummary['overdue_count'] = (int) (clone $outstandingExpenses)
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', $today)
                ->count();

            if (Schema::hasTable('expense_categories')) {
                $expenseCategoryBreakdown = (clone $periodExpenses)
                    ->leftJoin(
                        'expense_categories',
                        'expenses.expense_category_id',
                        '=',
                        'expense_categories.id'
                    )
                    ->select(
                        'expense_categories.name as category_name',
                        'expense_categories.classification'
                    )
                    ->selectRaw('SUM(expenses.total_amount) as total_amount')
                    ->groupBy(
                        'expense_categories.id',
                        'expense_categories.name',
                        'expense_categories.classification'
                    )
                    ->orderByDesc('total_amount')
                    ->get();

                $expenseSummary['operating'] = (float) $expenseCategoryBreakdown
                    ->where('classification', 'operating_expense')
                    ->sum('total_amount');

                $expenseSummary['finance_costs'] = (float) $expenseCategoryBreakdown
                    ->where('classification', 'finance_cost')
                    ->sum('total_amount');

                $expenseSummary['stock_losses'] = (float) $expenseCategoryBreakdown
                    ->where('classification', 'stock_loss')
                    ->sum('total_amount');

                $expenseSummary['other_expenses'] = (float) $expenseCategoryBreakdown
                    ->where('classification', 'other_expense')
                    ->sum('total_amount');
            }

            $recentExpenses = DB::table('expenses')
                ->leftJoin(
                    'expense_categories',
                    'expenses.expense_category_id',
                    '=',
                    'expense_categories.id'
                )
                ->where('expenses.status', 'posted')
                ->orderByDesc('expenses.expense_date')
                ->orderByDesc('expenses.id')
                ->limit(8)
                ->select(
                    'expenses.id',
                    'expenses.expense_number',
                    'expenses.expense_date',
                    'expenses.description',
                    'expenses.total_amount',
                    'expenses.amount_paid',
                    'expenses.balance_due',
                    'expenses.payment_status',
                    'expense_categories.name as category_name'
                )
                ->get();
        }

        /*
        |--------------------------------------------------------------------------
        | EXPENSE PAYMENTS AND WITHHOLDING TAX
        |--------------------------------------------------------------------------
        */

        $paymentSummary = [
            'cash_paid' => 0,
            'withholding_tax' => 0,
            'total_settlement' => 0,
        ];

        $recentExpensePayments = collect();

        if (Schema::hasTable('expense_payments')) {
            $postedPayments = DB::table('expense_payments')
                ->where('status', 'posted');

            $periodPayments = (clone $postedPayments)
                ->whereBetween('payment_date', [$dateFrom, $dateTo]);

            $paymentSummary['cash_paid'] = (float) (clone $periodPayments)
                ->sum('amount');

            $paymentSummary['withholding_tax'] = (float) (clone $periodPayments)
                ->sum('withholding_tax_amount');

            $paymentSummary['total_settlement'] =
                $paymentSummary['cash_paid'] +
                $paymentSummary['withholding_tax'];

            $recentExpensePayments = DB::table('expense_payments')
                ->join(
                    'expenses',
                    'expense_payments.expense_id',
                    '=',
                    'expenses.id'
                )
                ->where('expense_payments.status', 'posted')
                ->orderByDesc('expense_payments.payment_date')
                ->orderByDesc('expense_payments.id')
                ->limit(8)
                ->select(
                    'expense_payments.payment_number',
                    'expense_payments.payment_date',
                    'expense_payments.payment_method',
                    'expense_payments.amount',
                    'expense_payments.withholding_tax_amount',
                    'expenses.expense_number',
                    'expenses.description'
                )
                ->get();
        }

        /*
        |--------------------------------------------------------------------------
        | FINANCIAL POSITION
        |--------------------------------------------------------------------------
        */

        $financialPosition = [
            'sales_revenue' => $periodRevenue,
            'customer_collections' => $periodCollections,
            'customer_credit' => $periodCustomerCredit,
            'posted_expenses' => $expenseSummary['total'],
            'operating_expenses' => $expenseSummary['operating'],
            'stock_losses' => $expenseSummary['stock_losses'],
            'finance_costs' => $expenseSummary['finance_costs'],
            'expense_cash_paid' => $paymentSummary['cash_paid'],
            'withholding_tax' => $paymentSummary['withholding_tax'],
        ];

        /*
         * This is a revenue-versus-expense indicator, not net profit.
         * COGS, sales returns and other accounting adjustments must be
         * integrated before a true profit figure can be calculated.
         */
        $financialPosition['revenue_less_operating_expenses'] =
            $periodRevenue - $expenseSummary['operating'];

        /*
        |--------------------------------------------------------------------------
        | SALES AND EXPENSE CHART - LAST 30 DAYS
        |--------------------------------------------------------------------------
        */

        $chartStart = $today->copy()->subDays(29);

        $dailySales = DB::table('pos_sales')
            ->whereIn('sale_status', $saleStatuses)
            ->whereNotNull('sold_at')
            ->whereBetween('sold_at', [
                $chartStart->copy()->startOfDay(),
                $today->copy()->endOfDay(),
            ])
            ->selectRaw('DATE(sold_at) as activity_date')
            ->selectRaw('SUM(total_amount) as revenue')
            ->selectRaw('COUNT(*) as transactions')
            ->groupByRaw('DATE(sold_at)')
            ->get()
            ->keyBy('activity_date');

        $dailyExpenses = collect();

        if (Schema::hasTable('expenses')) {
            $dailyExpenses = DB::table('expenses')
                ->where('status', 'posted')
                ->whereBetween('expense_date', [
                    $chartStart->toDateString(),
                    $today->toDateString(),
                ])
                ->selectRaw('DATE(expense_date) as activity_date')
                ->selectRaw('SUM(total_amount) as expenses')
                ->groupByRaw('DATE(expense_date)')
                ->get()
                ->keyBy('activity_date');
        }

        $salesChartLabels = [];
        $salesChartRevenue = [];
        $salesChartTransactions = [];
        $expenseChartAmounts = [];

        for ($i = 0; $i < 30; $i++) {
            $date = $chartStart->copy()->addDays($i);
            $key = $date->format('Y-m-d');

            $salesChartLabels[] = $date->format('d M');

            $salesChartRevenue[] = round(
                (float) ($dailySales[$key]->revenue ?? 0),
                2
            );

            $salesChartTransactions[] = (int) (
                $dailySales[$key]->transactions ?? 0
            );

            $expenseChartAmounts[] = round(
                (float) ($dailyExpenses[$key]->expenses ?? 0),
                2
            );
        }

        /*
        |--------------------------------------------------------------------------
        | RECENT SALES ACTIVITY
        |--------------------------------------------------------------------------
        */

        $recentSales = DB::table('pos_sales')
            ->leftJoin('users', 'pos_sales.completed_by', '=', 'users.id')
            ->whereIn('pos_sales.sale_status', $saleStatuses)
            ->orderByDesc('pos_sales.sold_at')
            ->limit(10)
            ->select(
                'pos_sales.id',
                'pos_sales.sale_number',
                'pos_sales.sale_status',
                'pos_sales.total_amount',
                'pos_sales.amount_paid',
                'pos_sales.balance_due',
                'pos_sales.payment_status',
                'pos_sales.sold_at',
                'users.name as performed_by'
            )
            ->get();

        /*
        |--------------------------------------------------------------------------
        | DASHBOARD RESPONSE
        |--------------------------------------------------------------------------
        */

        return view('dashboard.index', [

            // Dates and filters
            'today' => $now->format('l, d F Y'),
            'currentMonth' => $now->format('F Y'),
            'currentYear' => $now->format('Y'),
            'period' => $period,
            'periodLabel' => $periodLabel,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,

            // Sales
            'todaySales' => $todaySales,
            'todayRevenue' => (float) $todayRevenue,
            'todayCollected' => (float) $todayCollected,
            'todayOutstanding' => (float) $todayOutstanding,
            'totalCustomerOutstanding' => (float) $totalCustomerOutstanding,
            'monthlyRevenue' => (float) $monthlyRevenue,
            'monthlyCollected' => (float) $monthlyCollected,
            'monthlyOutstanding' => (float) $monthlyOutstanding,
            'monthlySalesCount' => $monthlySalesCount,

            // Financial reporting
            'periodRevenue' => $periodRevenue,
            'periodCollections' => $periodCollections,
            'periodCustomerCredit' => $periodCustomerCredit,
            'periodSalesCount' => $periodSalesCount,
            'expenseSummary' => $expenseSummary,
            'paymentSummary' => $paymentSummary,
            'financialPosition' => $financialPosition,
            'expenseCategoryBreakdown' => $expenseCategoryBreakdown,
            'recentExpenses' => $recentExpenses,
            'recentExpensePayments' => $recentExpensePayments,

            // Inventory
            'totalMedicines' => $totalMedicines,
            'totalStockQuantity' => (float) $totalStockQuantity,
            'inventoryValue' => (float) $inventoryValue,
            'potentialSalesValue' => (float) $potentialSalesValue,

            // Stock alerts
            'lowStockCount' => $lowStockCount,
            'outOfStockCount' => $outOfStockCount,
            'lowStockMedicines' => $lowStockMedicines,

            // Expiry alerts
            'expiredBatchCount' => $expiredBatchCount,
            'expiredMedicineCount' => $expiredMedicineCount,
            'expiringBatchCount' => $expiringBatchCount,
            'expiringMedicineCount' => $expiringMedicineCount,

            // Charts
            'salesChartLabels' => $salesChartLabels,
            'salesChartRevenue' => $salesChartRevenue,
            'salesChartTransactions' => $salesChartTransactions,
            'expenseChartAmounts' => $expenseChartAmounts,

            // Activity
            'recentSales' => $recentSales,
        ]);
    }
}
