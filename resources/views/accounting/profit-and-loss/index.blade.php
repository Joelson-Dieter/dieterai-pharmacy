@extends('layouts.app')

@section('title', 'Profit & Loss Statement')

@section('content')

@php
    $grossRevenue = (float) ($report['gross_revenue'] ?? 0);
    $discounts = (float) ($report['sales_discounts_and_returns'] ?? 0);
    $netRevenue = (float) ($report['net_revenue'] ?? 0);
    $costOfSales = (float) ($report['total_cost_of_sales'] ?? 0);
    $grossProfit = (float) ($report['gross_profit'] ?? 0);

    $operatingExpenses = (float) ($report['total_operating_expenses'] ?? 0);
    $financeCosts = (float) ($report['total_finance_costs'] ?? 0);
    $stockLosses = (float) ($report['total_stock_losses'] ?? 0);
    $otherExpenses = (float) ($report['total_other_expenses'] ?? 0);

    $totalOtherExpenses = $financeCosts + $stockLosses + $otherExpenses;

    $netProfit = (float) ($report['net_profit'] ?? (
        $grossProfit - $operatingExpenses - $totalOtherExpenses
    ));

    $isLoss = (bool) ($report['is_loss'] ?? ($netProfit < -0.005));
    $isBreakEven = (bool) ($report['is_break_even'] ?? (abs($netProfit) < 0.005));

    $money = fn ($amount) => number_format((float) $amount, 2);

    $accountRows = function ($accounts) {
        return is_iterable($accounts ?? []) ? $accounts : [];
    };

    $accountAmount = function ($account) {
        return (float) ($account['amount'] ?? $account['balance'] ?? 0);
    };

    $expenseSections = [
        [
            'title' => 'Operating Expenses',
            'accounts' => $report['operating_expense_accounts'] ?? [],
            'total' => $operatingExpenses,
            'empty' => 'No operating expenses recorded for this period.',
        ],
        [
            'title' => 'Finance Costs',
            'accounts' => $report['finance_cost_accounts'] ?? [],
            'total' => $financeCosts,
            'empty' => 'No finance costs recorded for this period.',
        ],
        [
            'title' => 'Stock Losses',
            'accounts' => $report['stock_loss_accounts'] ?? [],
            'total' => $stockLosses,
            'empty' => 'No stock losses recorded for this period.',
        ],
        [
            'title' => 'Other Expenses',
            'accounts' => $report['other_expense_accounts'] ?? [],
            'total' => $otherExpenses,
            'empty' => 'No other expenses recorded for this period.',
        ],
    ];

    $hasAdditionalExpenseSections =
        $financeCosts != 0
        || $stockLosses != 0
        || $otherExpenses != 0
        || !empty($report['finance_cost_accounts'])
        || !empty($report['stock_loss_accounts'])
        || !empty($report['other_expense_accounts']);

    $expenseTotal = $operatingExpenses + $totalOtherExpenses;
@endphp

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Profit &amp; Loss Statement
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Detailed summary of pharmacy revenue, cost of sales, expenses and financial performance.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.profit-and-loss.print', request()->query()) }}"
               target="_blank"
               class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Print Report
            </a>

            <a href="{{ route('reports.profit-and-loss.csv', request()->query()) }}"
               class="rounded-lg bg-[#1034A6] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0B277E]">
                Export CSV
            </a>
        </div>
    </div>

    {{-- Date Filters --}}
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <form method="GET"
              action="{{ route('reports.profit-and-loss.index') }}"
              class="grid grid-cols-1 gap-4 md:grid-cols-3">

            <div>
                <label class="mb-1 block text-sm font-semibold text-slate-700">
                    From Date
                </label>

                <input type="date"
                       name="from_date"
                       value="{{ $fromDate }}"
                       required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]">
            </div>

            <div>
                <label class="mb-1 block text-sm font-semibold text-slate-700">
                    To Date
                </label>

                <input type="date"
                       name="to_date"
                       value="{{ $toDate }}"
                       min="{{ $fromDate }}"
                       required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                        class="rounded-lg bg-[#1034A6] px-5 py-2 text-sm font-semibold text-white hover:bg-[#0B277E]">
                    Generate Report
                </button>

                <a href="{{ route('reports.profit-and-loss.index') }}"
                   class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Financial Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Gross Revenue</p>
            <p class="mt-2 text-2xl font-bold text-slate-800">
                KSh {{ $money($grossRevenue) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Total recorded income</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Net Revenue</p>
            <p class="mt-2 text-2xl font-bold text-slate-800">
                KSh {{ $money($netRevenue) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">After discounts and returns</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Gross Profit</p>
            <p class="mt-2 text-2xl font-bold {{ $grossProfit < 0 ? 'text-red-700' : 'text-green-700' }}">
                KSh {{ $money($grossProfit) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">
                Margin: {{ number_format((float) ($report['gross_profit_margin'] ?? 0), 2) }}%
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Net Profit / (Loss)</p>
            <p class="mt-2 text-2xl font-bold {{ $isLoss ? 'text-red-700' : 'text-green-700' }}">
                KSh {{ $money($netProfit) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">
                Margin: {{ number_format((float) ($report['net_profit_margin'] ?? 0), 2) }}%
            </p>
        </div>

    </div>

    {{-- Detailed Statement --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col gap-2 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-bold text-slate-800">
                    Profit &amp; Loss Report
                </h2>

                <p class="text-sm text-slate-500">
                    For the period
                    {{ \Illuminate\Support\Carbon::parse($fromDate)->format('d M Y') }}
                    to
                    {{ \Illuminate\Support\Carbon::parse($toDate)->format('d M Y') }}
                </p>
            </div>

            <span class="rounded-full px-3 py-1 text-xs font-bold
                {{ $isLoss
                    ? 'bg-red-100 text-red-700'
                    : ($isBreakEven
                        ? 'bg-amber-100 text-amber-700'
                        : 'bg-green-100 text-green-700') }}">
                {{ $isLoss ? 'LOSS' : ($isBreakEven ? 'BREAK EVEN' : 'PROFIT') }}
            </span>
        </div>

        <div class="space-y-7 p-5">

            {{-- Revenue --}}
            <section>
                <h3 class="mb-3 text-sm font-bold uppercase tracking-wide text-slate-700">
                    1. Revenue and Income
                </h3>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Account Code</th>
                                <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Account Name</th>
                                <th class="px-5 py-3 text-right text-xs font-bold uppercase text-slate-500">Amount (KSh)</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($accountRows($report['income_accounts'] ?? []) as $account)
                                <tr class="hover:bg-slate-50">
                                    <td class="whitespace-nowrap px-5 py-3 text-sm font-semibold text-slate-700">
                                        {{ $account['code'] ?? '-' }}
                                    </td>
                                    <td class="px-5 py-3 text-sm text-slate-700">
                                        {{ $account['name'] ?? '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right text-sm tabular-nums text-slate-700">
                                        {{ $money($accountAmount($account)) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-5 py-8 text-center text-sm text-slate-500">
                                        No income transactions recorded for this period.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                        <tfoot class="border-t-2 border-slate-300 bg-slate-50">
                            <tr>
                                <th colspan="2" class="px-5 py-4 text-left text-sm font-bold text-slate-800">
                                    TOTAL GROSS REVENUE
                                </th>
                                <th class="px-5 py-4 text-right text-sm font-bold text-slate-900 tabular-nums">
                                    {{ $money($grossRevenue) }}
                                </th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            {{-- Discounts and Returns --}}
            <section>
                <h3 class="mb-3 text-sm font-bold uppercase tracking-wide text-slate-700">
                    2. Sales Discounts and Returns
                </h3>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Account Code</th>
                                <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Account Name</th>
                                <th class="px-5 py-3 text-right text-xs font-bold uppercase text-slate-500">Amount (KSh)</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($accountRows($report['discount_accounts'] ?? []) as $account)
                                <tr class="hover:bg-slate-50">
                                    <td class="whitespace-nowrap px-5 py-3 text-sm font-semibold text-slate-700">
                                        {{ $account['code'] ?? '-' }}
                                    </td>
                                    <td class="px-5 py-3 text-sm text-slate-700">
                                        {{ $account['name'] ?? '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right text-sm tabular-nums text-slate-700">
                                        ({{ $money(abs($accountAmount($account))) }})
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-5 py-8 text-center text-sm text-slate-500">
                                        No separate discounts or returns posted to these accounts.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                        <tfoot class="border-t-2 border-slate-300 bg-slate-50">
                            <tr>
                                <th colspan="2" class="px-5 py-4 text-left text-sm font-bold text-slate-800">
                                    NET REVENUE
                                </th>
                                <th class="px-5 py-4 text-right text-sm font-bold text-slate-900 tabular-nums">
                                    {{ $money($netRevenue) }}
                                </th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            {{-- Cost of Sales --}}
            <section>
                <h3 class="mb-3 text-sm font-bold uppercase tracking-wide text-slate-700">
                    3. Cost of Sales
                </h3>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Account Code</th>
                                <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Account Name</th>
                                <th class="px-5 py-3 text-right text-xs font-bold uppercase text-slate-500">Amount (KSh)</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($accountRows($report['cost_of_sales_accounts'] ?? []) as $account)
                                <tr class="hover:bg-slate-50">
                                    <td class="whitespace-nowrap px-5 py-3 text-sm font-semibold text-slate-700">
                                        {{ $account['code'] ?? '-' }}
                                    </td>
                                    <td class="px-5 py-3 text-sm text-slate-700">
                                        {{ $account['name'] ?? '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right text-sm tabular-nums text-slate-700">
                                        {{ $money($accountAmount($account)) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-5 py-8 text-center text-sm text-slate-500">
                                        No cost of sales transactions recorded.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                        <tfoot class="border-t-2 border-slate-300 bg-slate-50">
                            <tr>
                                <th colspan="2" class="px-5 py-4 text-left text-sm font-bold text-slate-800">
                                    TOTAL COST OF SALES
                                </th>
                                <th class="px-5 py-4 text-right text-sm font-bold text-slate-900 tabular-nums">
                                    {{ $money($costOfSales) }}
                                </th>
                            </tr>

                            <tr class="bg-blue-50">
                                <th colspan="2" class="px-5 py-4 text-left text-sm font-bold text-[#1034A6]">
                                    GROSS PROFIT
                                </th>
                                <th class="px-5 py-4 text-right text-sm font-bold text-[#1034A6] tabular-nums">
                                    {{ $money($grossProfit) }}
                                </th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            {{-- Expenses --}}
            <section>
                <h3 class="mb-3 text-sm font-bold uppercase tracking-wide text-slate-700">
                    4. Expenses
                </h3>

                <div class="space-y-5">
                    @foreach($expenseSections as $section)
                        @php
                            $sectionAccounts = $accountRows($section['accounts']);
                            $showSection = $section['title'] === 'Operating Expenses'
                                || $hasAdditionalExpenseSections;
                        @endphp

                        @if($showSection)
                            <div>
                                <h4 class="mb-2 text-sm font-semibold text-slate-700">
                                    {{ $section['title'] }}
                                </h4>

                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-slate-200">
                                        <thead class="bg-slate-50">
                                            <tr>
                                                <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Account Code</th>
                                                <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">Expense Account</th>
                                                <th class="px-5 py-3 text-right text-xs font-bold uppercase text-slate-500">Amount (KSh)</th>
                                            </tr>
                                        </thead>

                                        <tbody class="divide-y divide-slate-100 bg-white">
                                            @forelse($sectionAccounts as $account)
                                                <tr class="hover:bg-slate-50">
                                                    <td class="whitespace-nowrap px-5 py-3 text-sm font-semibold text-slate-700">
                                                        {{ $account['code'] ?? '-' }}
                                                    </td>
                                                    <td class="px-5 py-3 text-sm text-slate-700">
                                                        {{ $account['name'] ?? '-' }}
                                                    </td>
                                                    <td class="whitespace-nowrap px-5 py-3 text-right text-sm tabular-nums text-slate-700">
                                                        {{ $money($accountAmount($account)) }}
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="3" class="px-5 py-6 text-center text-sm text-slate-500">
                                                        {{ $section['empty'] }}
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>

                                        <tfoot class="border-t-2 border-slate-300 bg-slate-50">
                                            <tr>
                                                <th colspan="2" class="px-5 py-3 text-left text-sm font-bold text-slate-800">
                                                    TOTAL {{ strtoupper($section['title']) }}
                                                </th>
                                                <th class="px-5 py-3 text-right text-sm font-bold text-slate-900 tabular-nums">
                                                    {{ $money($section['total']) }}
                                                </th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        @endif
                    @endforeach

                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-5 py-4">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm font-bold text-slate-800">
                                TOTAL EXPENSES
                            </span>
                            <span class="text-sm font-bold tabular-nums text-slate-900">
                                KSh {{ $money($expenseTotal) }}
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Net Profit / Loss --}}
            <section>
                <div class="rounded-xl border p-5
                    {{ $isLoss
                        ? 'border-red-200 bg-red-50'
                        : ($isBreakEven
                            ? 'border-amber-200 bg-amber-50'
                            : 'border-green-200 bg-green-50') }}">

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm font-bold uppercase tracking-wide
                                {{ $isLoss
                                    ? 'text-red-800'
                                    : ($isBreakEven ? 'text-amber-800' : 'text-green-800') }}">
                                {{ $isLoss
                                    ? 'YOUR PHARMACY IS RUNNING AT A LOSS'
                                    : ($isBreakEven
                                        ? 'YOUR PHARMACY IS BREAKING EVEN'
                                        : 'YOUR PHARMACY IS OPERATING AT A PROFIT') }}
                            </p>

                            <p class="mt-1 text-xs
                                {{ $isLoss
                                    ? 'text-red-700'
                                    : ($isBreakEven ? 'text-amber-700' : 'text-green-700') }}">
                                Net result after deducting cost of sales and all classified expenses.
                            </p>
                        </div>

                        <div class="text-left sm:text-right">
                            <p class="text-xs font-semibold uppercase text-slate-500">
                                Net Profit / (Loss)
                            </p>

                            <p class="mt-1 text-2xl font-extrabold tabular-nums
                                {{ $isLoss
                                    ? 'text-red-800'
                                    : ($isBreakEven ? 'text-amber-800' : 'text-green-800') }}">
                                KSh {{ $money($netProfit) }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Profitability Ratios --}}
            <section>
                <h3 class="mb-3 text-sm font-bold uppercase tracking-wide text-slate-700">
                    5. Profitability Analysis
                </h3>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <p class="text-sm font-medium text-slate-500">
                            Gross Profit Margin
                        </p>

                        <p class="mt-2 text-2xl font-bold text-slate-800">
                            {{ number_format((float) ($report['gross_profit_margin'] ?? 0), 2) }}%
                        </p>

                        <p class="mt-1 text-xs text-slate-500">
                            Gross profit divided by net revenue.
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <p class="text-sm font-medium text-slate-500">
                            Net Profit Margin
                        </p>

                        <p class="mt-2 text-2xl font-bold {{ $isLoss ? 'text-red-700' : 'text-slate-800' }}">
                            {{ number_format((float) ($report['net_profit_margin'] ?? 0), 2) }}%
                        </p>

                        <p class="mt-1 text-xs text-slate-500">
                            Net profit or loss divided by net revenue.
                        </p>
                    </div>
                </div>
            </section>

        </div>

        {{-- Report Footer --}}
        <div class="border-t border-slate-200 bg-slate-50 px-5 py-4">
            <p class="text-xs leading-5 text-slate-500">
                This report is prepared using posted accounting journal entries
                within the selected reporting period. Draft journals are excluded.
                Credit sales are recognised when recorded, and subsequent customer
                payments settle receivables rather than generate additional revenue.
            </p>
        </div>

    </div>
</div>

@endsection
