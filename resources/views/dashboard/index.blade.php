@extends('layouts.app')

@section('title', 'Financial Dashboard')
@section('page-heading', 'Financial Dashboard')
@section('breadcrumb', 'Finance & Accounts')

@section('content')

@php
    $formatMoney = fn ($amount) => 'KSh ' . number_format((float) $amount, 2);
    $formatNumber = fn ($amount) => number_format((float) $amount, 2);

    $chartLabels = $salesChartLabels ?? [];
    $chartRevenue = $salesChartRevenue ?? [];
    $chartExpenses = $expenseChartAmounts ?? [];
    $chartTransactions = $salesChartTransactions ?? [];

    $expenseSummary = $expenseSummary ?? [];
    $paymentSummary = $paymentSummary ?? [];
    $financialPosition = $financialPosition ?? [];

    $expenseTotal = (float) ($expenseSummary['total'] ?? 0);
    $operatingExpenses = (float) ($expenseSummary['operating'] ?? 0);
    $financeCosts = (float) ($expenseSummary['finance_costs'] ?? 0);
    $stockLosses = (float) ($expenseSummary['stock_losses'] ?? 0);
    $otherExpenses = (float) ($expenseSummary['other_expenses'] ?? 0);
    $expenseCashPaid = (float) ($paymentSummary['cash_paid'] ?? 0);
    $withholdingTax = (float) ($paymentSummary['withholding_tax'] ?? 0);
    $expenseOutstanding = (float) ($expenseSummary['outstanding'] ?? 0);
    $overdueExpenses = (float) ($expenseSummary['overdue'] ?? 0);

    $periodRevenue = (float) ($periodRevenue ?? 0);
    $periodCollections = (float) ($periodCollections ?? 0);
    $periodCustomerCredit = (float) ($periodCustomerCredit ?? 0);

    $revenueLessOperatingExpenses = $periodRevenue - $operatingExpenses;

    $chartMaximum = max(array_merge([1], $chartRevenue, $chartExpenses));
    $expenseMaximum = max(1, $expenseTotal);

    $periodOptions = [
        'today' => 'Today',
        'week' => 'This Week',
        'month' => 'This Month',
        'last_month' => 'Last Month',
        'quarter' => 'This Quarter',
        'year' => 'This Year',
        'custom' => 'Custom Period',
    ];

    $classificationLabels = [
        'operating_expense' => 'Operating Expenses',
        'finance_cost' => 'Finance Costs',
        'stock_loss' => 'Stock Losses',
        'other_expense' => 'Other Expenses',
    ];

    $classificationColors = [
        'operating_expense' => 'bg-blue-600',
        'finance_cost' => 'bg-violet-500',
        'stock_loss' => 'bg-amber-500',
        'other_expense' => 'bg-slate-500',
    ];

    $classificationTextColors = [
        'operating_expense' => 'text-blue-700',
        'finance_cost' => 'text-violet-700',
        'stock_loss' => 'text-amber-700',
        'other_expense' => 'text-slate-700',
    ];
@endphp

<div class="space-y-6">

    {{-- PAGE HEADER --}}
    <div class="pharmacy-page-header mb-2">

        <div>
            <h1 class="pharmacy-page-title">Dashboard</h1>

            <p class="pharmacy-page-subtitle">
                Monitor pharmacy revenue, collections, expenses, outstanding balances and financial activity.
            </p>

            <div class="flex flex-wrap items-center gap-3 mt-3 text-xs text-slate-500">

                <span class="flex items-center gap-2">
                    <i data-lucide="calendar-days" class="w-4 h-4"></i>
                    {{ $today }}
                </span>

                <span class="flex items-center gap-2">
                    <i data-lucide="calendar-range" class="w-4 h-4"></i>
                    {{ $periodLabel ?? 'This Month' }}
                </span>

            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">

            <span class="pharmacy-badge pharmacy-badge-success">
                <span class="w-1.5 h-1.5 rounded-full bg-green-600 mr-1.5"></span>
                Live Financial Data
            </span>

            <button type="button"
                onclick="window.location.reload()"
                class="pharmacy-btn pharmacy-btn-outline">

                <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                Refresh

            </button>

        </div>

    </div>

    {{-- WELCOME PANEL --}}
    <div class="relative overflow-hidden rounded-xl p-6 md:p-7"
        style="background:linear-gradient(110deg,#102F85 0%,#1034A6 60%,#526FAD 100%);">

        <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-5">

            <div class="max-w-3xl">

                <div class="text-blue-100 text-xs font-semibold uppercase tracking-widest mb-2">
                    DIETERAI PHARMACY MANAGEMENT
                </div>

                <h2 class="text-white text-2xl md:text-3xl font-bold tracking-tight">
                    Financial Performance Overview
                </h2>

                <p class="text-blue-100 text-sm mt-3 leading-6 max-w-2xl">
                    Review your pharmacy's sales performance, cash collections, operating expenses,
                    payment obligations and financial trends from one central dashboard.
                </p>

                <div class="flex flex-wrap items-center gap-3 mt-5">

                    <span class="text-xs text-white/90 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-green-400"></span>
                        Single-location pharmacy
                    </span>

                    <span class="text-xs text-white/80">
                        {{ $currentMonth }}
                    </span>

                    <span class="text-xs text-white/80">
                        Reporting period: {{ $dateFrom }} to {{ $dateTo }}
                    </span>

                </div>

            </div>

            <div class="hidden md:flex items-center justify-center w-24 h-24 rounded-2xl border border-white/20 bg-white/10">
                <i data-lucide="chart-no-axes-combined" class="w-14 h-14 text-white"></i>
            </div>

        </div>

        <div class="absolute -right-10 -bottom-24 w-64 h-64 rounded-full border border-white/10"></div>
        <div class="absolute -right-4 -bottom-16 w-44 h-44 rounded-full border border-white/10"></div>

    </div>

    

{{-- REPORTING PERIOD FILTER --}}
<div class="pharmacy-card">

    <div class="mb-4">
        <h3 class="pharmacy-card-title">Financial Reporting Period</h3>
        <p class="pharmacy-card-subtitle">
            Select the period used for financial summaries and expense analysis
        </p>
    </div>

    <form method="GET" action="{{ route('dashboard') }}">

        {{-- HORIZONTAL CONTROLS --}}
        <div class="flex w-full flex-row flex-nowrap items-end gap-3">

            {{-- REPORTING PERIOD --}}
            <div class="min-w-0 flex-1">
                <label for="period" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    Reporting Period
                </label>

                <select
                    name="period"
                    id="period"
                    onchange="document.getElementById('custom-date-fields').classList.toggle('hidden', this.value !== 'custom')"
                    class="block w-full min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:ring-[#1034A6]"
                >
                    @foreach($periodOptions as $key => $label)
                        <option value="{{ $key }}" @selected(($period ?? 'month') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- APPLY --}}
            <div class="w-36 flex-none">
                <button
                    type="submit"
                    class="flex w-full items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-[#1034A6] px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785]"
                >
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    APPLY
                </button>
            </div>

            {{-- RESET --}}
            <div class="w-32 flex-none">
                <a
                    href="{{ route('dashboard') }}"
                    class="flex w-full items-center justify-center gap-2 whitespace-nowrap rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                >
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    RESET
                </a>
            </div>

        </div>

        {{-- CUSTOM DATE FIELDS --}}
        <div id="custom-date-fields"
             class="{{ ($period ?? '') === 'custom' ? '' : 'hidden' }} mt-3">

            <div class="grid grid-cols-1 gap-3 border-t border-slate-100 pt-3 sm:grid-cols-2">

                <div>
                    <label for="date_from" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        From Date
                    </label>

                    <input
                        type="date"
                        name="date_from"
                        id="date_from"
                        value="{{ $dateFrom ?? '' }}"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]"
                    >
                </div>

                <div>
                    <label for="date_to" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        To Date
                    </label>

                    <input
                        type="date"
                        name="date_to"
                        id="date_to"
                        value="{{ $dateTo ?? '' }}"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]"
                    >
                </div>

            </div>
        </div>

        @error('date_from')
            <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
        @enderror

        @error('date_to')
            <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
        @enderror

    </form>
</div>


{{-- FINANCIAL PERFORMANCE --}}
<div class="space-y-3">

    {{-- SECTION HEADER --}}
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h3 class="text-sm font-bold text-slate-800">
                Financial Performance
            </h3>

            <p class="mt-1 text-xs text-slate-500">
                Financial position for {{ $periodLabel ?? 'the selected period' }}
            </p>
        </div>

        <span class="text-[11px] font-medium text-slate-400">
            KES · {{ $dateFrom ?? '—' }} – {{ $dateTo ?? '—' }}
        </span>
    </div>

    {{-- PERFORMANCE CARDS --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">

        {{-- SALES REVENUE --}}
        <div class="pharmacy-stat-card !p-3">
            <div class="flex items-center justify-between gap-2">
                <span class="pharmacy-stat-label">Sales Revenue</span>

                <div class="pharmacy-stat-icon !h-8 !w-8">
                    <i data-lucide="trending-up" class="h-4 w-4"></i>
                </div>
            </div>

            <div class="pharmacy-stat-value !mt-2 !text-lg">
                {{ $formatMoney($periodRevenue ?? 0) }}
            </div>

            <p class="mt-1 text-[11px] text-slate-500">
                {{ number_format($periodSalesCount ?? 0) }} recorded sales
            </p>
        </div>

        {{-- CUSTOMER COLLECTIONS --}}
        <div class="pharmacy-stat-card !p-3">
            <div class="flex items-center justify-between gap-2">
                <span class="pharmacy-stat-label">Customer Collections</span>

                <div class="pharmacy-stat-icon !h-8 !w-8"
                     style="background:#DCFCE7;color:#15803D;">
                    <i data-lucide="wallet" class="h-4 w-4"></i>
                </div>
            </div>

            <div class="pharmacy-stat-value !mt-2 !text-lg text-emerald-700">
                {{ $formatMoney($periodCollections ?? 0) }}
            </div>

            <p class="mt-1 text-[11px] text-slate-500">
                Amount collected against recorded sales
            </p>
        </div>

        {{-- OPERATING EXPENSES --}}
        <div class="pharmacy-stat-card !p-3">
            <div class="flex items-center justify-between gap-2">
                <span class="pharmacy-stat-label">Operating Expenses</span>

                <div class="pharmacy-stat-icon !h-8 !w-8"
                     style="background:#FEF3C7;color:#B45309;">
                    <i data-lucide="receipt" class="h-4 w-4"></i>
                </div>
            </div>

            <div class="pharmacy-stat-value !mt-2 !text-lg text-amber-700">
                {{ $formatMoney($operatingExpenses ?? 0) }}
            </div>

            <p class="mt-1 text-[11px] text-slate-500">
                Posted operating expense records
            </p>
        </div>

        {{-- TOTAL POSTED EXPENSES --}}
        <div class="pharmacy-stat-card !p-3">
            <div class="flex items-center justify-between gap-2">
                <span class="pharmacy-stat-label">Total Posted Expenses</span>

                <div class="pharmacy-stat-icon !h-8 !w-8"
                     style="background:#FEE2E2;color:#B91C1C;">
                    <i data-lucide="file-minus" class="h-4 w-4"></i>
                </div>
            </div>

            <div class="pharmacy-stat-value !mt-2 !text-lg text-red-700">
                {{ $formatMoney($expenseTotal ?? 0) }}
            </div>

            <p class="mt-1 text-[11px] text-slate-500">
                All posted expense classifications
            </p>
        </div>

        {{-- CUSTOMER CREDIT --}}
        <div class="pharmacy-stat-card !p-3">
            <div class="flex items-center justify-between gap-2">
                <span class="pharmacy-stat-label">Customer Credit</span>

                <div class="pharmacy-stat-icon !h-8 !w-8"
                     style="background:#FEE2E2;color:#B91C1C;">
                    <i data-lucide="user-round" class="h-4 w-4"></i>
                </div>
            </div>

            <div class="pharmacy-stat-value !mt-2 !text-lg text-red-700">
                {{ $formatMoney($periodCustomerCredit ?? 0) }}
            </div>

            <p class="mt-1 text-[11px] text-slate-500">
                Outstanding balances from selected-period sales
            </p>
        </div>

        {{-- EXPENSE CASH PAID --}}
        <div class="pharmacy-stat-card !p-3">
            <div class="flex items-center justify-between gap-2">
                <span class="pharmacy-stat-label">Expense Cash Paid</span>

                <div class="pharmacy-stat-icon !h-8 !w-8"
                     style="background:#E0E7FF;color:#4338CA;">
                    <i data-lucide="banknote" class="h-4 w-4"></i>
                </div>
            </div>

            <div class="pharmacy-stat-value !mt-2 !text-lg text-indigo-700">
                {{ $formatMoney($expenseCashPaid ?? 0) }}
            </div>

            <p class="mt-1 text-[11px] text-slate-500">
                Posted expense payment cash amounts
            </p>
        </div>

        {{-- OUTSTANDING EXPENSES --}}
        <div class="pharmacy-stat-card !p-3">
            <div class="flex items-center justify-between gap-2">
                <span class="pharmacy-stat-label">Outstanding Expenses</span>

                <div class="pharmacy-stat-icon !h-8 !w-8"
                     style="background:#FEF3C7;color:#B45309;">
                    <i data-lucide="clock" class="h-4 w-4"></i>
                </div>
            </div>

            <div class="pharmacy-stat-value !mt-2 !text-lg text-amber-700">
                {{ $formatMoney($expenseOutstanding ?? 0) }}
            </div>

            <p class="mt-1 text-[11px] text-slate-500">
                Current unpaid and partially paid expenses
            </p>
        </div>

        {{-- OVERDUE EXPENSES --}}
        <div class="pharmacy-stat-card !p-3">
            <div class="flex items-center justify-between gap-2">
                <span class="pharmacy-stat-label">Overdue Expenses</span>

                <div class="pharmacy-stat-icon !h-8 !w-8"
                     style="background:#FEE2E2;color:#B91C1C;">
                    <i data-lucide="calendar-clock" class="h-4 w-4"></i>
                </div>
            </div>

            <div class="pharmacy-stat-value !mt-2 !text-lg text-red-700">
                {{ $formatMoney($overdueExpenses ?? 0) }}
            </div>

            <p class="mt-1 text-[11px] text-slate-500">
                {{ number_format($expenseSummary['overdue_count'] ?? 0) }}
                overdue expense records
            </p>
        </div>

    </div>
</div>


    {{-- FINANCIAL POSITION --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">

        <div class="pharmacy-card xl:col-span-2">

            <div class="flex items-center justify-between mb-5">

                <div>
                    <h3 class="pharmacy-card-title">Financial Position Summary</h3>
                    <p class="pharmacy-card-subtitle">
                        Revenue, operating costs and other expense classifications
                    </p>
                </div>

                <i data-lucide="landmark" class="w-5 h-5 text-slate-400"></i>

            </div>

            <div class="space-y-4">

                <div class="flex items-center justify-between gap-3">
                    <span class="text-xs font-medium text-slate-600">Sales Revenue</span>
                    <span class="text-sm font-bold text-slate-800">{{ $formatMoney($periodRevenue) }}</span>
                </div>

                <div class="flex items-center justify-between gap-3">
                    <span class="text-xs font-medium text-slate-600">Operating Expenses</span>
                    <span class="text-sm font-semibold text-amber-700">− {{ $formatMoney($operatingExpenses) }}</span>
                </div>

                <div class="h-px bg-slate-100"></div>

                <div class="rounded-lg border border-blue-100 bg-blue-50/60 p-4">

                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold text-slate-700">
                                Revenue Less Operating Expenses
                            </p>
                            <p class="text-[10px] text-slate-500 mt-1">
                                Preliminary indicator before cost of goods sold and other adjustments
                            </p>
                        </div>

                        <p class="text-lg font-bold {{ $revenueLessOperatingExpenses >= 0 ? 'text-blue-800' : 'text-red-700' }}">
                            {{ $formatMoney($revenueLessOperatingExpenses) }}
                        </p>
                    </div>

                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">

                    <div class="rounded-lg bg-slate-50 border border-slate-100 p-3">
                        <p class="text-[10px] text-slate-500">Finance Costs</p>
                        <p class="text-sm font-bold text-violet-700 mt-1">
                            {{ $formatMoney($financeCosts) }}
                        </p>
                    </div>

                    <div class="rounded-lg bg-slate-50 border border-slate-100 p-3">
                        <p class="text-[10px] text-slate-500">Stock Losses</p>
                        <p class="text-sm font-bold text-amber-700 mt-1">
                            {{ $formatMoney($stockLosses) }}
                        </p>
                    </div>

                    <div class="rounded-lg bg-slate-50 border border-slate-100 p-3">
                        <p class="text-[10px] text-slate-500">Other Expenses</p>
                        <p class="text-sm font-bold text-slate-700 mt-1">
                            {{ $formatMoney($otherExpenses) }}
                        </p>
                    </div>

                </div>

                <div class="rounded-lg border border-amber-100 bg-amber-50/70 p-3 flex gap-3">

                    <i data-lucide="info" class="w-4 h-4 text-amber-700 flex-shrink-0 mt-0.5"></i>

                    <p class="text-[11px] leading-5 text-amber-900">
                        This is not a final net-profit calculation. Cost of goods sold, sales returns,
                        stock adjustments and other accounting entries must be incorporated before
                        a complete profit and loss statement can be produced.
                    </p>

                </div>

            </div>

        </div>

        {{-- PAYMENT POSITION --}}
        <div class="pharmacy-card">

            <div class="mb-5">
                <h3 class="pharmacy-card-title">Expense Settlement</h3>
                <p class="pharmacy-card-subtitle">
                    Cash payments and withholding tax
                </p>
            </div>

            <div class="space-y-4">

                <div class="rounded-lg bg-emerald-50 border border-emerald-100 p-4">
                    <p class="text-xs text-slate-600">Cash Paid</p>
                    <p class="text-xl font-bold text-emerald-700 mt-1">
                        {{ $formatMoney($expenseCashPaid) }}
                    </p>
                    <p class="text-[10px] text-slate-500 mt-1">
                        Actual recorded payment amounts
                    </p>
                </div>

                <div class="rounded-lg bg-violet-50 border border-violet-100 p-4">
                    <p class="text-xs text-slate-600">Withholding Tax</p>
                    <p class="text-xl font-bold text-violet-700 mt-1">
                        {{ $formatMoney($withholdingTax) }}
                    </p>
                    <p class="text-[10px] text-slate-500 mt-1">
                        Recorded tax withheld from supplier settlements
                    </p>
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <p class="text-xs text-slate-600">Total Settlement</p>
                    <p class="text-xl font-bold text-slate-800 mt-1">
                        {{ $formatMoney($paymentSummary['total_settlement'] ?? 0) }}
                    </p>
                    <p class="text-[10px] text-slate-500 mt-1">
                        Cash paid plus withholding tax
                    </p>
                </div>

                @if(\Illuminate\Support\Facades\Route::has('expenses.outstanding'))
                    <a href="{{ route('expenses.outstanding') }}"
                        class="inline-flex items-center justify-center gap-2 w-full rounded-lg bg-[#1034A6] px-4 py-2.5 text-xs font-semibold text-white hover:bg-[#0b2785] transition">

                        View Outstanding Expenses
                        <i data-lucide="arrow-up-right" class="w-4 h-4"></i>

                    </a>
                @endif

            </div>

        </div>

    </div>

    {{-- REVENUE AND EXPENSE CHART --}}
    <div class="pharmacy-card">

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">

            <div>
                <h3 class="pharmacy-card-title">Revenue & Expense Trends</h3>
                <p class="pharmacy-card-subtitle">
                    Daily sales revenue compared with posted expenses over the last 30 days
                </p>
            </div>

            <span class="pharmacy-badge pharmacy-badge-info">
                Last 30 Days
            </span>

        </div>

        <div class="rounded-lg bg-slate-50 border border-slate-100 p-4">

            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">

                <div class="flex flex-wrap items-center gap-4 text-xs text-slate-600">

                    <span class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-sm bg-blue-600"></span>
                        Sales Revenue
                    </span>

                    <span class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-sm bg-amber-500"></span>
                        Posted Expenses
                    </span>

                </div>

                <div class="text-[10px] text-slate-400">
                    KSh
                </div>

            </div>

            @if(count($chartRevenue) > 0)

                <div class="flex items-end gap-1 sm:gap-2 h-56 border-b border-l border-slate-200 px-2">

                    @foreach($chartRevenue as $index => $revenue)

                        @php
                            $expenseAmount = (float) ($chartExpenses[$index] ?? 0);

                            $revenueHeight = $chartMaximum > 0
                                ? max(1, ((float) $revenue / $chartMaximum) * 100)
                                : 1;

                            $expenseHeight = $chartMaximum > 0
                                ? max(1, ($expenseAmount / $chartMaximum) * 100)
                                : 1;
                        @endphp

                        <div class="flex-1 h-full flex items-end justify-center gap-[2px] group relative min-w-0">

                            <div class="absolute bottom-full mb-2 hidden group-hover:block z-20 whitespace-nowrap rounded-md bg-slate-800 text-white text-[10px] px-2 py-1 shadow-lg">

                                {{ $chartLabels[$index] ?? '' }}
                                <br>
                                Sales: {{ $formatMoney($revenue) }}
                                <br>
                                Expenses: {{ $formatMoney($expenseAmount) }}
                                <br>
                                Transactions: {{ $chartTransactions[$index] ?? 0 }}

                            </div>

                            <div class="w-1/2 rounded-t-sm bg-blue-600 hover:bg-blue-700 transition"
                                style="height: {{ $revenue > 0 ? $revenueHeight : 1 }}%;">
                            </div>

                            <div class="w-1/2 rounded-t-sm bg-amber-500 hover:bg-amber-600 transition"
                                style="height: {{ $expenseAmount > 0 ? $expenseHeight : 1 }}%;">
                            </div>

                        </div>

                    @endforeach

                </div>

                <div class="flex justify-between text-[10px] text-slate-400 mt-3">
                    <span>{{ $chartLabels[0] ?? '' }}</span>
                    <span>{{ $chartLabels[count($chartLabels) - 1] ?? '' }}</span>
                </div>

            @else

                <div class="flex items-center justify-center min-h-[210px] text-center">
                    <div>
                        <i data-lucide="chart-column" class="w-9 h-9 text-slate-300 mx-auto mb-3"></i>
                        <p class="text-sm font-semibold text-slate-600">
                            No financial activity available
                        </p>
                        <p class="text-xs text-slate-400 mt-1">
                            Sales and posted expenses will appear here.
                        </p>
                    </div>
                </div>

            @endif

        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-4">

            <div class="rounded-lg border border-slate-100 p-3">
                <p class="text-[10px] text-slate-500">Sales Revenue · 30 days</p>
                <p class="text-sm font-bold text-blue-700 mt-1">
                    {{ $formatMoney(array_sum($chartRevenue)) }}
                </p>
            </div>

            <div class="rounded-lg border border-slate-100 p-3">
                <p class="text-[10px] text-slate-500">Posted Expenses · 30 days</p>
                <p class="text-sm font-bold text-amber-700 mt-1">
                    {{ $formatMoney(array_sum($chartExpenses)) }}
                </p>
            </div>

            <div class="rounded-lg border border-slate-100 p-3">
                <p class="text-[10px] text-slate-500">Sales Transactions · 30 days</p>
                <p class="text-sm font-bold text-slate-800 mt-1">
                    {{ number_format(array_sum($chartTransactions)) }}
                </p>
            </div>

        </div>

    </div>

    {{-- EXPENSE CATEGORY ANALYSIS --}}
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">

        <div class="pharmacy-card">

            <div class="flex items-center justify-between gap-3 mb-5">

                <div>
                    <h3 class="pharmacy-card-title">Expense Category Breakdown</h3>
                    <p class="pharmacy-card-subtitle">
                        Posted expenses grouped by financial classification
                    </p>
                </div>

                <i data-lucide="chart-pie" class="w-5 h-5 text-slate-400"></i>

            </div>

            @if(isset($expenseCategoryBreakdown) && $expenseCategoryBreakdown->isNotEmpty())

                <div class="space-y-4">

                    @foreach($expenseCategoryBreakdown as $category)

                        @php
                            $categoryAmount = (float) $category->total_amount;
                            $percentage = $expenseTotal > 0
                                ? min(100, ($categoryAmount / $expenseTotal) * 100)
                                : 0;

                            $classification = $category->classification ?? 'other_expense';
                        @endphp

                        <div>

                            <div class="flex items-center justify-between gap-3 mb-1.5">

                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-slate-700 truncate">
                                        {{ $category->category_name ?: 'Uncategorised' }}
                                    </p>

                                    <p class="text-[10px] text-slate-400">
                                        {{ $classificationLabels[$classification] ?? 'Other Expenses' }}
                                    </p>
                                </div>

                                <div class="text-right flex-shrink-0">
                                    <p class="text-xs font-bold text-slate-800">
                                        {{ $formatMoney($categoryAmount) }}
                                    </p>
                                    <p class="text-[10px] text-slate-400">
                                        {{ number_format($percentage, 1) }}%
                                    </p>
                                </div>

                            </div>

                            <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full {{ $classificationColors[$classification] ?? 'bg-slate-500' }}"
                                    style="width: {{ $percentage }}%">
                                </div>
                            </div>

                        </div>

                    @endforeach

                </div>

                <div class="border-t border-slate-100 mt-5 pt-4 flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-600">
                        Total Posted Expenses
                    </span>
                    <span class="text-sm font-bold text-slate-800">
                        {{ $formatMoney($expenseTotal) }}
                    </span>
                </div>

            @else

                <div class="text-center py-12">
                    <i data-lucide="receipt" class="w-9 h-9 text-slate-300 mx-auto mb-3"></i>
                    <p class="text-sm font-semibold text-slate-600">No expense records</p>
                    <p class="text-xs text-slate-400 mt-1">
                        Posted expenses will be analysed here.
                    </p>
                </div>

            @endif

            @if(\Illuminate\Support\Facades\Route::has('expenses.index'))
                <div class="mt-4">
                    <a href="{{ route('expenses.index') }}"
                        class="text-xs font-semibold text-[#1034A6] hover:underline inline-flex items-center gap-1">
                        View Expense Register
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            @endif

        </div>

        {{-- FINANCIAL CONTROL SUMMARY --}}
        <div class="pharmacy-card">

            <div class="mb-5">
                <h3 class="pharmacy-card-title">Financial Control Summary</h3>
                <p class="pharmacy-card-subtitle">
                    Key financial obligations and transaction status
                </p>
            </div>

            <div class="space-y-3">

                <div class="flex items-center justify-between gap-3 rounded-lg border border-amber-100 bg-amber-50/60 p-3">

                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center">
                            <i data-lucide="clock" class="w-4 h-4"></i>
                        </div>

                        <div>
                            <p class="text-xs font-bold text-slate-700">Outstanding Expenses</p>
                            <p class="text-[10px] text-slate-500">
                                Unpaid and partially paid
                            </p>
                        </div>
                    </div>

                    <p class="text-sm font-bold text-amber-700">
                        {{ $formatMoney($expenseOutstanding) }}
                    </p>

                </div>

                <div class="flex items-center justify-between gap-3 rounded-lg border border-red-100 bg-red-50/60 p-3">

                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-red-100 text-red-700 flex items-center justify-center">
                            <i data-lucide="calendar-x" class="w-4 h-4"></i>
                        </div>

                        <div>
                            <p class="text-xs font-bold text-slate-700">Overdue Obligations</p>
                            <p class="text-[10px] text-slate-500">
                                {{ number_format($expenseSummary['overdue_count'] ?? 0) }} overdue records
                            </p>
                        </div>
                    </div>

                    <p class="text-sm font-bold text-red-700">
                        {{ $formatMoney($overdueExpenses) }}
                    </p>

                </div>

                <div class="flex items-center justify-between gap-3 rounded-lg border border-blue-100 bg-blue-50/60 p-3">

                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center">
                            <i data-lucide="users" class="w-4 h-4"></i>
                        </div>

                        <div>
                            <p class="text-xs font-bold text-slate-700">Customer Outstanding</p>
                            <p class="text-[10px] text-slate-500">
                                All recorded customer credit
                            </p>
                        </div>
                    </div>

                    <p class="text-sm font-bold text-blue-700">
                        {{ $formatMoney($totalCustomerOutstanding ?? 0) }}
                    </p>

                </div>

                <div class="flex items-center justify-between gap-3 rounded-lg border border-violet-100 bg-violet-50/60 p-3">

                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-violet-100 text-violet-700 flex items-center justify-center">
                            <i data-lucide="file-check" class="w-4 h-4"></i>
                        </div>

                        <div>
                            <p class="text-xs font-bold text-slate-700">Withholding Tax Recorded</p>
                            <p class="text-[10px] text-slate-500">
                                Posted expense payments
                            </p>
                        </div>
                    </div>

                    <p class="text-sm font-bold text-violet-700">
                        {{ $formatMoney($withholdingTax) }}
                    </p>

                </div>

                <div class="grid grid-cols-2 gap-3 pt-1">

                    <div class="rounded-lg bg-slate-50 border border-slate-100 p-3">
                        <p class="text-[10px] text-slate-500">Draft Expenses</p>
                        <p class="text-xl font-bold text-slate-700 mt-1">
                            {{ number_format($expenseSummary['draft_count'] ?? 0) }}
                        </p>
                    </div>

                    <div class="rounded-lg bg-slate-50 border border-slate-100 p-3">
                        <p class="text-[10px] text-slate-500">Posted Expenses</p>
                        <p class="text-xl font-bold text-emerald-700 mt-1">
                            {{ number_format($expenseSummary['posted_count'] ?? 0) }}
                        </p>
                    </div>

                </div>

            </div>

        </div>

    </div>

    {{-- QUICK ACTIONS --}}
    <div class="pharmacy-card">

        <div class="mb-5">
            <h3 class="pharmacy-card-title">Financial & Pharmacy Quick Actions</h3>
            <p class="pharmacy-card-subtitle">
                Access commonly used management functions
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">

            @if(\Illuminate\Support\Facades\Route::has('expenses.create'))
                <a href="{{ route('expenses.create') }}"
                    class="flex items-center gap-3 p-3 rounded-lg border border-slate-100 bg-slate-50 hover:bg-blue-50 hover:border-blue-200 transition">

                    <div class="w-10 h-10 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center">
                        <i data-lucide="receipt" class="w-5 h-5"></i>
                    </div>

                    <div>
                        <p class="text-xs font-bold text-slate-700">Record Expense</p>
                        <p class="text-[10px] text-slate-400 mt-1">Capture a business expense</p>
                    </div>

                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 ml-auto"></i>
                </a>
            @endif

            @if(\Illuminate\Support\Facades\Route::has('expenses.index'))
                <a href="{{ route('expenses.index') }}"
                    class="flex items-center gap-3 p-3 rounded-lg border border-slate-100 bg-slate-50 hover:bg-indigo-50 hover:border-indigo-200 transition">

                    <div class="w-10 h-10 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center">
                        <i data-lucide="file-text" class="w-5 h-5"></i>
                    </div>

                    <div>
                        <p class="text-xs font-bold text-slate-700">Expense Register</p>
                        <p class="text-[10px] text-slate-400 mt-1">Review expense records</p>
                    </div>

                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 ml-auto"></i>
                </a>
            @endif

            @if(\Illuminate\Support\Facades\Route::has('expenses.outstanding'))
                <a href="{{ route('expenses.outstanding') }}"
                    class="flex items-center gap-3 p-3 rounded-lg border border-slate-100 bg-slate-50 hover:bg-amber-50 hover:border-amber-200 transition">

                    <div class="w-10 h-10 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center">
                        <i data-lucide="clock" class="w-5 h-5"></i>
                    </div>

                    <div>
                        <p class="text-xs font-bold text-slate-700">Outstanding Expenses</p>
                        <p class="text-[10px] text-slate-400 mt-1">Track amounts due</p>
                    </div>

                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 ml-auto"></i>
                </a>
            @endif

            @if(\Illuminate\Support\Facades\Route::has('expense-categories.index'))
                <a href="{{ route('expense-categories.index') }}"
                    class="flex items-center gap-3 p-3 rounded-lg border border-slate-100 bg-slate-50 hover:bg-violet-50 hover:border-violet-200 transition">

                    <div class="w-10 h-10 rounded-lg bg-violet-100 text-violet-700 flex items-center justify-center">
                        <i data-lucide="folders" class="w-5 h-5"></i>
                    </div>

                    <div>
                        <p class="text-xs font-bold text-slate-700">Expense Categories</p>
                        <p class="text-[10px] text-slate-400 mt-1">Manage expense classifications</p>
                    </div>

                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 ml-auto"></i>
                </a>
            @endif

            @if(\Illuminate\Support\Facades\Route::has('pos.sales.create'))
                <a href="{{ route('pos.sales.create') }}"
                    class="flex items-center gap-3 p-3 rounded-lg border border-slate-100 bg-slate-50 hover:bg-emerald-50 hover:border-emerald-200 transition">

                    <div class="w-10 h-10 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center">
                        <i data-lucide="shopping-cart" class="w-5 h-5"></i>
                    </div>

                    <div>
                        <p class="text-xs font-bold text-slate-700">New Sale</p>
                        <p class="text-[10px] text-slate-400 mt-1">Open pharmacy POS</p>
                    </div>

                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 ml-auto"></i>
                </a>
            @endif

            @if(\Illuminate\Support\Facades\Route::has('medicines.create'))
                <a href="{{ route('medicines.create') }}"
                    class="flex items-center gap-3 p-3 rounded-lg border border-slate-100 bg-slate-50 hover:bg-blue-50 hover:border-blue-200 transition">

                    <div class="w-10 h-10 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center">
                        <i data-lucide="pill" class="w-5 h-5"></i>
                    </div>

                    <div>
                        <p class="text-xs font-bold text-slate-700">New Medicine</p>
                        <p class="text-[10px] text-slate-400 mt-1">Register a medicine</p>
                    </div>

                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 ml-auto"></i>
                </a>
            @endif

            @if(\Illuminate\Support\Facades\Route::has('stock-receipts.create'))
                <a href="{{ route('stock-receipts.create') }}"
                    class="flex items-center gap-3 p-3 rounded-lg border border-slate-100 bg-slate-50 hover:bg-indigo-50 hover:border-indigo-200 transition">

                    <div class="w-10 h-10 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center">
                        <i data-lucide="package-plus" class="w-5 h-5"></i>
                    </div>

                    <div>
                        <p class="text-xs font-bold text-slate-700">Receive Stock</p>
                        <p class="text-[10px] text-slate-400 mt-1">Record new inventory</p>
                    </div>

                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 ml-auto"></i>
                </a>
            @endif

            @if(\Illuminate\Support\Facades\Route::has('prescriptions.create'))
                <a href="{{ route('prescriptions.create') }}"
                    class="flex items-center gap-3 p-3 rounded-lg border border-slate-100 bg-slate-50 hover:bg-amber-50 hover:border-amber-200 transition">

                    <div class="w-10 h-10 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center">
                        <i data-lucide="clipboard-list" class="w-5 h-5"></i>
                    </div>

                    <div>
                        <p class="text-xs font-bold text-slate-700">New Prescription</p>
                        <p class="text-[10px] text-slate-400 mt-1">Record a prescription</p>
                    </div>

                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 ml-auto"></i>
                </a>
            @endif

        </div>

    </div>

    {{-- RECENT EXPENSES --}}
    <div class="pharmacy-card">

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">

            <div>
                <h3 class="pharmacy-card-title">Recent Expense Records</h3>
                <p class="pharmacy-card-subtitle">
                    Latest posted expenses recorded in the system
                </p>
            </div>

            @if(\Illuminate\Support\Facades\Route::has('expenses.index'))
                <a href="{{ route('expenses.index') }}"
                    class="text-xs font-semibold text-[#1034A6] hover:underline">
                    View All Expenses →
                </a>
            @endif

        </div>

        <div class="pharmacy-table-wrapper">

            <table class="pharmacy-table">

                <thead>
                    <tr>
                        <th>Expense Reference</th>
                        <th>Description</th>
                        <th>Category</th>
                        <th>Expense Date</th>
                        <th>Total Amount</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($recentExpenses ?? [] as $expense)

                        <tr>

                            <td class="font-semibold text-slate-700">
                                {{ $expense->expense_number }}
                            </td>

                            <td class="max-w-xs">
                                <p class="truncate text-slate-700">
                                    {{ $expense->description }}
                                </p>
                            </td>

                            <td>
                                {{ $expense->category_name ?: 'Uncategorised' }}
                            </td>

                            <td>
                                {{ \Illuminate\Support\Carbon::parse($expense->expense_date)->format('d M Y') }}
                            </td>

                            <td class="font-semibold text-slate-700">
                                {{ $formatMoney($expense->total_amount) }}
                            </td>

                            <td class="text-emerald-700 font-medium">
                                {{ $formatMoney($expense->amount_paid) }}
                            </td>

                            <td class="{{ (float) $expense->balance_due > 0 ? 'text-red-600 font-semibold' : 'text-slate-500' }}">
                                {{ $formatMoney($expense->balance_due) }}
                            </td>

                            <td>
                                @if($expense->payment_status === 'paid')
                                    <span class="pharmacy-badge pharmacy-badge-success">Paid</span>
                                @elseif($expense->payment_status === 'partially_paid')
                                    <span class="pharmacy-badge pharmacy-badge-warning">Partially Paid</span>
                                @else
                                    <span class="pharmacy-badge pharmacy-badge-info">Unpaid</span>
                                @endif
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" class="text-center py-10">
                                <div class="flex flex-col items-center">
                                    <i data-lucide="receipt" class="w-8 h-8 text-slate-300 mb-3"></i>
                                    <p class="text-sm font-semibold text-slate-600">No posted expenses found</p>
                                    <p class="text-xs text-slate-400 mt-1">
                                        Posted expense records will appear here.
                                    </p>
                                </div>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

    {{-- RECENT EXPENSE PAYMENTS --}}
    <div class="pharmacy-card">

        <div class="mb-5">
            <h3 class="pharmacy-card-title">Recent Expense Payments</h3>
            <p class="pharmacy-card-subtitle">
                Posted payments and withholding tax settlements
            </p>
        </div>

        <div class="pharmacy-table-wrapper">

            <table class="pharmacy-table">

                <thead>
                    <tr>
                        <th>Payment Reference</th>
                        <th>Expense Reference</th>
                        <th>Payment Date</th>
                        <th>Method</th>
                        <th>Cash Paid</th>
                        <th>Withholding Tax</th>
                        <th>Total Settlement</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($recentExpensePayments ?? [] as $payment)

                        <tr>

                            <td class="font-semibold text-slate-700">
                                {{ $payment->payment_number }}
                            </td>

                            <td>
                                {{ $payment->expense_number }}
                            </td>

                            <td>
                                {{ \Illuminate\Support\Carbon::parse($payment->payment_date)->format('d M Y') }}
                            </td>

                            <td>
                                {{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}
                            </td>

                            <td class="font-semibold text-emerald-700">
                                {{ $formatMoney($payment->amount) }}
                            </td>

                            <td class="font-semibold text-violet-700">
                                {{ $formatMoney($payment->withholding_tax_amount) }}
                            </td>

                            <td class="font-bold text-slate-800">
                                {{ $formatMoney((float) $payment->amount + (float) $payment->withholding_tax_amount) }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="text-center py-10">
                                <div class="flex flex-col items-center">
                                    <i data-lucide="wallet" class="w-8 h-8 text-slate-300 mb-3"></i>
                                    <p class="text-sm font-semibold text-slate-600">No posted expense payments</p>
                                    <p class="text-xs text-slate-400 mt-1">
                                        Expense payment activity will appear here.
                                    </p>
                                </div>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

    {{-- RECENT SALES --}}
    <div class="pharmacy-card">

        <div class="flex items-center justify-between mb-5">

            <div>
                <h3 class="pharmacy-card-title">Recent Pharmacy Sales</h3>
                <p class="pharmacy-card-subtitle">
                    Latest POS transactions, including credit sales
                </p>
            </div>

            <span class="pharmacy-badge pharmacy-badge-info">
                Sales Activity
            </span>

        </div>

        <div class="pharmacy-table-wrapper">

            <table class="pharmacy-table">

                <thead>
                    <tr>
                        <th>Sale Reference</th>
                        <th>Performed By</th>
                        <th>Date &amp; Time</th>
                        <th>Sale Amount</th>
                        <th>Amount Paid</th>
                        <th>Outstanding</th>
                        <th>Payment Status</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($recentSales ?? [] as $sale)

                        <tr>

                            <td class="font-semibold text-slate-700">
                                {{ $sale->sale_number }}
                            </td>

                            <td>
                                {{ $sale->performed_by ?: 'System' }}
                            </td>

                            <td>
                                @if($sale->sold_at)
                                    {{ \Illuminate\Support\Carbon::parse($sale->sold_at)->format('d M Y, h:i A') }}
                                @else
                                    —
                                @endif
                            </td>

                            <td class="font-semibold text-slate-700">
                                {{ $formatMoney($sale->total_amount) }}
                            </td>

                            <td class="font-medium text-emerald-700">
                                {{ $formatMoney($sale->amount_paid) }}
                            </td>

                            <td class="font-semibold {{ (float) $sale->balance_due > 0 ? 'text-red-600' : 'text-slate-500' }}">
                                {{ $formatMoney($sale->balance_due) }}
                            </td>

                            <td>

                                @if((float) $sale->balance_due <= 0)
                                    <span class="pharmacy-badge pharmacy-badge-success">Paid</span>
                                @elseif((float) $sale->amount_paid > 0)
                                    <span class="pharmacy-badge pharmacy-badge-warning">Partially Paid</span>
                                @else
                                    <span class="pharmacy-badge pharmacy-badge-info">Unpaid</span>
                                @endif

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="text-center py-10">
                                <div class="flex flex-col items-center">
                                    <i data-lucide="shopping-cart" class="w-8 h-8 text-slate-300 mb-3"></i>
                                    <p class="text-sm font-semibold text-slate-600">No POS sales recorded yet</p>
                                    <p class="text-xs text-slate-400 mt-1">
                                        POS transactions will appear here automatically.
                                    </p>
                                </div>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

    {{-- INVENTORY AND OPERATIONAL OVERVIEW --}}
    <div>

        <div class="mb-4">
            <h3 class="text-sm font-bold text-slate-800">Pharmacy Operations</h3>
            <p class="text-xs text-slate-500 mt-1">
                Inventory position and operational alerts
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">

            <div class="pharmacy-stat-card">
                <div class="flex items-center justify-between">
                    <span class="pharmacy-stat-label">Inventory Value</span>
                    <div class="pharmacy-stat-icon" style="background:#EDF1F5;color:#526B86;">
                        <i data-lucide="boxes" class="w-5 h-5"></i>
                    </div>
                </div>

                <div class="pharmacy-stat-value">
                    {{ $formatMoney($inventoryValue ?? 0) }}
                </div>

                <p class="text-[11px] text-slate-500 mt-2">
                    Potential sales: {{ $formatMoney($potentialSalesValue ?? 0) }}
                </p>
            </div>

            <div class="pharmacy-stat-card">
                <div class="flex items-center justify-between">
                    <span class="pharmacy-stat-label">Registered Medicines</span>
                    <div class="pharmacy-stat-icon">
                        <i data-lucide="pill" class="w-5 h-5"></i>
                    </div>
                </div>

                <div class="pharmacy-stat-value">
                    {{ number_format($totalMedicines ?? 0) }}
                </div>

                <p class="text-[11px] text-slate-500 mt-2">
                    {{ number_format($totalStockQuantity ?? 0, 2) }} usable stock units
                </p>
            </div>

            <div class="pharmacy-stat-card">
                <div class="flex items-center justify-between">
                    <span class="pharmacy-stat-label">Low Stock Items</span>
                    <div class="pharmacy-stat-icon" style="background:#FEF3C7;color:#B45309;">
                        <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                    </div>
                </div>

                <div class="pharmacy-stat-value">
                    {{ number_format($lowStockCount ?? 0) }}
                </div>

                <p class="text-[11px] text-slate-500 mt-2">
                    Out of stock: {{ number_format($outOfStockCount ?? 0) }}
                </p>
            </div>

            <div class="pharmacy-stat-card">
                <div class="flex items-center justify-between">
                    <span class="pharmacy-stat-label">Expiring Medicines</span>
                    <div class="pharmacy-stat-icon" style="background:#FEE2E2;color:#B91C1C;">
                        <i data-lucide="calendar-clock" class="w-5 h-5"></i>
                    </div>
                </div>

                <div class="pharmacy-stat-value">
                    {{ number_format($expiringMedicineCount ?? 0) }}
                </div>

                <p class="text-[11px] text-slate-500 mt-2">
                    Expired: {{ number_format($expiredMedicineCount ?? 0) }}
                </p>
            </div>

        </div>

    </div>

    {{-- INVENTORY ALERTS AND PRESCRIPTIONS --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

        <div class="pharmacy-card">

            <div class="flex items-center justify-between mb-5">

                <div>
                    <h3 class="pharmacy-card-title">Inventory Alerts</h3>
                    <p class="pharmacy-card-subtitle">
                        Stock and expiry risks requiring attention
                    </p>
                </div>

                <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600"></i>

            </div>

            <div class="space-y-3">

                <div class="flex items-center justify-between p-3 rounded-lg bg-amber-50/70 border border-amber-100">
                    <div>
                        <p class="text-xs font-bold text-slate-700">Low Stock Items</p>
                        <p class="text-[10px] text-slate-500 mt-1">Medicines requiring replenishment</p>
                    </div>
                    <span class="text-xs font-bold text-amber-700">
                        {{ number_format($lowStockCount ?? 0) }}
                    </span>
                </div>

                <div class="flex items-center justify-between p-3 rounded-lg bg-red-50/70 border border-red-100">
                    <div>
                        <p class="text-xs font-bold text-slate-700">Expired Medicines</p>
                        <p class="text-[10px] text-slate-500 mt-1">Expired stock requiring attention</p>
                    </div>
                    <span class="text-xs font-bold text-red-700">
                        {{ number_format($expiredMedicineCount ?? 0) }}
                    </span>
                </div>

                <div class="flex items-center justify-between p-3 rounded-lg bg-blue-50/70 border border-blue-100">
                    <div>
                        <p class="text-xs font-bold text-slate-700">Upcoming Expiries</p>
                        <p class="text-[10px] text-slate-500 mt-1">Stock expiring within 90 days</p>
                    </div>
                    <span class="text-xs font-bold text-blue-700">
                        {{ number_format($expiringMedicineCount ?? 0) }}
                    </span>
                </div>

            </div>

            @if(isset($lowStockMedicines) && $lowStockMedicines->isNotEmpty())

                <div class="mt-5 border-t border-slate-100 pt-4">

                    <h4 class="text-xs font-bold text-slate-700 mb-3">
                        Medicines Requiring Attention
                    </h4>

                    <div class="space-y-3">

                        @foreach($lowStockMedicines->take(5) as $medicine)

                            <div class="flex items-center justify-between gap-3 text-xs">

                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-700 truncate">
                                        {{ $medicine->name }}
                                    </p>
                                    <p class="text-[10px] text-slate-400">
                                        {{ $medicine->medicine_code }}
                                    </p>
                                </div>

                                <div class="text-right flex-shrink-0">
                                    <p class="font-bold {{ (float) $medicine->available_stock <= 0 ? 'text-red-600' : 'text-amber-600' }}">
                                        {{ number_format((float) $medicine->available_stock, 3) }}
                                    </p>
                                    <p class="text-[10px] text-slate-400">
                                        Reorder: {{ number_format((float) $medicine->reorder_level) }}
                                    </p>
                                </div>

                            </div>

                        @endforeach

                    </div>

                </div>

            @endif

        </div>

        <div class="pharmacy-card">

            <div class="flex items-center justify-between mb-5">

                <div>
                    <h3 class="pharmacy-card-title">Prescription Overview</h3>
                    <p class="pharmacy-card-subtitle">
                        Prescription and dispensing activity
                    </p>
                </div>

                <i data-lucide="clipboard-list" class="w-5 h-5 text-indigo-600"></i>

            </div>

            <div class="grid grid-cols-2 gap-3">

                <div class="rounded-lg bg-slate-50 border border-slate-100 p-4">
                    <p class="text-[11px] text-slate-500">Today's Prescriptions</p>
                    <p class="text-2xl font-bold text-slate-500 mt-2">—</p>
                    <p class="text-[10px] text-slate-400 mt-1">
                        Prescription data not connected
                    </p>
                </div>

                <div class="rounded-lg bg-slate-50 border border-slate-100 p-4">
                    <p class="text-[11px] text-slate-500">Pending Dispensing</p>
                    <p class="text-2xl font-bold text-slate-500 mt-2">—</p>
                    <p class="text-[10px] text-slate-400 mt-1">
                        Prescription data not connected
                    </p>
                </div>

            </div>

            <div class="mt-4 rounded-lg border border-dashed border-slate-200 p-4 text-center">
                <p class="text-xs text-slate-500">
                    Prescription figures will be connected after the prescription and dispensing records are verified.
                </p>
            </div>

        </div>

    </div>

    {{-- FOOTNOTE --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-[11px] text-slate-400 pb-2">

        <span>Dieterai Pharmacy Management System</span>

        <span>
            Financial Dashboard · {{ $currentYear }}
        </span>

    </div>

</div>

@endsection
