@extends('layouts.app')

@section('title', 'Cash Flow Statement')

@section('content')

@php
    $openingCash = (float) ($report['opening_cash'] ?? 0);

    $operatingCashFlow = (float) ($report['net_operating_cash_flow'] ?? 0);
    $investingCashFlow = (float) ($report['net_investing_cash_flow'] ?? 0);
    $financingCashFlow = (float) ($report['net_financing_cash_flow'] ?? 0);
    $unclassifiedCashFlow = (float) ($report['net_unclassified_cash_flow'] ?? 0);

    $netCashMovement = (float) ($report['net_cash_movement'] ?? (
        $operatingCashFlow
        + $investingCashFlow
        + $financingCashFlow
        + $unclassifiedCashFlow
    ));

    $closingCash = (float) ($report['closing_cash'] ?? (
        $openingCash + $netCashMovement
    ));

    $actualClosingCash = (float) ($report['actual_closing_cash'] ?? 0);

    $reconciliationDifference = (float) ($report['reconciliation_difference'] ?? 0);
    $isReconciled = (bool) ($report['is_reconciled'] ?? false);

    $money = fn ($amount) => number_format((float) ($amount ?? 0), 2);

    $activitySections = [
        [
            'key' => 'operating_activities',
            'title' => 'Operating Activities',
            'description' => 'Cash received and paid through normal pharmacy operations.',
            'net' => $operatingCashFlow,
            'empty' => 'No operating cash movements recorded.',
        ],
        [
            'key' => 'investing_activities',
            'title' => 'Investing Activities',
            'description' => 'Cash movements relating to fixed assets and investments.',
            'net' => $investingCashFlow,
            'empty' => 'No investing cash movements recorded.',
        ],
        [
            'key' => 'financing_activities',
            'title' => 'Financing Activities',
            'description' => 'Owner contributions, drawings, borrowings and loan repayments.',
            'net' => $financingCashFlow,
            'empty' => 'No financing cash movements recorded.',
        ],
        [
            'key' => 'unclassified_activities',
            'title' => 'Unclassified Movements',
            'description' => 'Cash movements requiring accounting classification review.',
            'net' => $unclassifiedCashFlow,
            'empty' => 'No unclassified cash movements recorded.',
        ],
    ];

    $transactions = is_iterable($report['transactions'] ?? [])
        ? $report['transactions']
        : [];

    $cashBalances = is_iterable($report['cash_account_balances'] ?? [])
        ? $report['cash_account_balances']
        : [];

    $transactionCount = (int) ($report['transaction_count'] ?? count($transactions));

    $hasUnclassifiedMovements = abs($unclassifiedCashFlow) >= 0.005;

    $netMovementIsNegative = $netCashMovement < -0.005;

    $accountBalanceTotal = 0;

    foreach ($cashBalances as $balance) {
        $accountBalanceTotal += (float) ($balance['closing_balance'] ?? 0);
    }
@endphp

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Cash Flow Statement
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Detailed report of cash received, cash paid and changes in the pharmacy's cash position.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.cash-flow.print', request()->query()) }}"
               target="_blank"
               class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Print Report
            </a>

            <a href="{{ route('reports.cash-flow.csv', request()->query()) }}"
               class="rounded-lg bg-[#1034A6] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0B277E]">
                Export CSV
            </a>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    {{-- Date Filters --}}
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <form method="GET"
              action="{{ route('reports.cash-flow.index') }}"
              class="grid grid-cols-1 gap-4 md:grid-cols-3">

            <div>
                <label for="from_date" class="mb-1 block text-sm font-semibold text-slate-700">
                    From Date
                </label>

                <input type="date"
                       name="from_date"
                       id="from_date"
                       value="{{ $fromDate }}"
                       max="{{ $toDate }}"
                       required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]">
            </div>

            <div>
                <label for="to_date" class="mb-1 block text-sm font-semibold text-slate-700">
                    To Date
                </label>

                <input type="date"
                       name="to_date"
                       id="to_date"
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

                <a href="{{ route('reports.cash-flow.index') }}"
                   class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Financial Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">
                Opening Cash Balance
            </p>

            <p class="mt-2 text-2xl font-bold text-slate-800 tabular-nums">
                KSh {{ $money($openingCash) }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Cash at the beginning of the period
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">
                Operating Cash Flow
            </p>

            <p class="mt-2 text-2xl font-bold tabular-nums {{ $operatingCashFlow < 0 ? 'text-red-700' : 'text-green-700' }}">
                KSh {{ $money($operatingCashFlow) }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Cash from normal pharmacy operations
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">
                Net Cash Movement
            </p>

            <p class="mt-2 text-2xl font-bold tabular-nums {{ $netMovementIsNegative ? 'text-red-700' : 'text-green-700' }}">
                KSh {{ $money($netCashMovement) }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Total increase or decrease in cash
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">
                Closing Cash Balance
            </p>

            <p class="mt-2 text-2xl font-bold text-slate-800 tabular-nums">
                KSh {{ $money($closingCash) }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Cash at the end of the reporting period
            </p>
        </div>

    </div>

    {{-- Detailed Cash Flow Statement --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col gap-2 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-bold text-slate-800">
                    Cash Flow Statement
                </h2>

                <p class="text-sm text-slate-500">
                    For the period
                    {{ \Illuminate\Support\Carbon::parse($fromDate)->format('d M Y') }}
                    to
                    {{ \Illuminate\Support\Carbon::parse($toDate)->format('d M Y') }}
                </p>
            </div>

            <span class="rounded-full px-3 py-1 text-xs font-bold
                {{ $isReconciled
                    ? 'bg-green-100 text-green-700'
                    : 'bg-amber-100 text-amber-700' }}">
                {{ $isReconciled ? 'RECONCILED' : 'REVIEW REQUIRED' }}
            </span>
        </div>

        <div class="space-y-7 p-5">

            {{-- Opening Cash --}}
            <section>
                <div class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 bg-slate-50 px-5 py-4">
                    <div>
                        <p class="text-sm font-bold text-slate-800">
                            OPENING CASH AND CASH EQUIVALENTS
                        </p>

                        <p class="mt-1 text-xs text-slate-500">
                            Cash, bank and M-Pesa balances at the beginning of the period.
                        </p>
                    </div>

                    <p class="whitespace-nowrap text-sm font-bold text-slate-900 tabular-nums">
                        KSh {{ $money($openingCash) }}
                    </p>
                </div>
            </section>

            {{-- Operating, Investing, Financing and Unclassified Activities --}}
            @foreach($activitySections as $index => $section)
                @php
                    $activity = $report[$section['key']] ?? [];

                    $inflows = (float) ($activity['total_inflows'] ?? 0);
                    $outflows = (float) ($activity['total_outflows'] ?? 0);
                    $net = (float) $section['net'];
                @endphp

                <section>
                    <div class="mb-3">
                        <h3 class="text-sm font-bold uppercase tracking-wide text-slate-700">
                            {{ $index + 1 }}. {{ $section['title'] }}
                        </h3>

                        <p class="mt-1 text-xs text-slate-500">
                            {{ $section['description'] }}
                        </p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200">

                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">
                                        Description
                                    </th>

                                    <th class="px-5 py-3 text-right text-xs font-bold uppercase text-slate-500">
                                        Amount (KSh)
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100 bg-white">

                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-3 text-sm text-slate-700">
                                        Cash Inflows
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-3 text-right text-sm font-medium text-green-700 tabular-nums">
                                        {{ $money($inflows) }}
                                    </td>
                                </tr>

                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-3 text-sm text-slate-700">
                                        Cash Outflows
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-3 text-right text-sm font-medium text-red-700 tabular-nums">
                                        ({{ $money($outflows) }})
                                    </td>
                                </tr>

                            </tbody>

                            <tfoot class="border-t-2 border-slate-300 bg-slate-50">
                                <tr>
                                    <th class="px-5 py-4 text-left text-sm font-bold text-slate-800">
                                        NET {{ strtoupper($section['title']) }}
                                    </th>

                                    <th class="px-5 py-4 text-right text-sm font-bold tabular-nums {{ $net < 0 ? 'text-red-700' : 'text-slate-900' }}">
                                        {{ $money($net) }}
                                    </th>
                                </tr>
                            </tfoot>

                        </table>
                    </div>
                </section>
            @endforeach

            {{-- Net Cash Movement --}}
            <section>
                <div class="rounded-xl border border-blue-200 bg-blue-50 px-5 py-5">

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm font-bold uppercase tracking-wide text-[#1034A6]">
                                NET INCREASE / (DECREASE) IN CASH
                            </p>

                            <p class="mt-1 text-xs text-slate-600">
                                Combined operating, investing, financing and unclassified cash movements.
                            </p>
                        </div>

                        <p class="whitespace-nowrap text-2xl font-extrabold tabular-nums {{ $netMovementIsNegative ? 'text-red-700' : 'text-[#1034A6]' }}">
                            KSh {{ $money($netCashMovement) }}
                        </p>
                    </div>

                </div>
            </section>

            {{-- Closing Cash --}}
            <section>
                <div class="overflow-hidden rounded-xl border border-slate-200">

                    <div class="flex items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-5 py-4">
                        <div>
                            <p class="text-sm font-bold text-slate-800">
                                CLOSING CASH AND CASH EQUIVALENTS
                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                Opening cash balance plus net cash movement.
                            </p>
                        </div>

                        <p class="whitespace-nowrap text-lg font-extrabold text-[#1034A6] tabular-nums">
                            KSh {{ $money($closingCash) }}
                        </p>
                    </div>

                    <div class="flex items-center justify-between gap-3 px-5 py-4">
                        <span class="text-sm text-slate-600">
                            Actual closing balance from posted cash journals
                        </span>

                        <span class="whitespace-nowrap text-sm font-bold text-slate-800 tabular-nums">
                            KSh {{ $money($actualClosingCash) }}
                        </span>
                    </div>

                </div>
            </section>

            {{-- Cash Account Breakdown --}}
            <section>
                <div class="mb-3">
                    <h3 class="text-sm font-bold uppercase tracking-wide text-slate-700">
                        Cash and Cash Equivalents Breakdown
                    </h3>

                    <p class="mt-1 text-xs text-slate-500">
                        Individual balances for Cash on Hand, Bank Accounts and M-Pesa.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">

                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">
                                    Account
                                </th>

                                <th class="px-5 py-3 text-right text-xs font-bold uppercase text-slate-500">
                                    Opening Balance
                                </th>

                                <th class="px-5 py-3 text-right text-xs font-bold uppercase text-slate-500">
                                    Debit Movements
                                </th>

                                <th class="px-5 py-3 text-right text-xs font-bold uppercase text-slate-500">
                                    Credit Movements
                                </th>

                                <th class="px-5 py-3 text-right text-xs font-bold uppercase text-slate-500">
                                    Net Movement
                                </th>

                                <th class="px-5 py-3 text-right text-xs font-bold uppercase text-slate-500">
                                    Closing Balance
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($cashBalances as $balance)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-3">
                                        <p class="text-sm font-semibold text-slate-700">
                                            {{ $balance['account_name'] ?? 'Cash Account' }}
                                        </p>

                                        <p class="text-xs text-slate-400">
                                            {{ $balance['account_code'] ?? '-' }}
                                        </p>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-3 text-right text-sm text-slate-700 tabular-nums">
                                        {{ $money($balance['opening_balance'] ?? 0) }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-3 text-right text-sm text-green-700 tabular-nums">
                                        {{ $money($balance['total_inflows'] ?? 0) }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-3 text-right text-sm text-red-700 tabular-nums">
                                        {{ $money($balance['total_outflows'] ?? 0) }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-3 text-right text-sm font-medium text-slate-700 tabular-nums">
                                        {{ $money($balance['net_movement'] ?? 0) }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-3 text-right text-sm font-bold text-slate-900 tabular-nums">
                                        {{ $money($balance['closing_balance'] ?? 0) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-8 text-center text-sm text-slate-500">
                                        No cash account balances found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                        @if(count($cashBalances) > 0)
                            <tfoot class="border-t-2 border-slate-300 bg-slate-50">
                                <tr>
                                    <th colspan="5" class="px-5 py-4 text-left text-sm font-bold text-slate-800">
                                        TOTAL CASH AND CASH EQUIVALENTS
                                    </th>

                                    <th class="whitespace-nowrap px-5 py-4 text-right text-sm font-bold text-slate-900 tabular-nums">
                                        {{ $money($accountBalanceTotal) }}
                                    </th>
                                </tr>
                            </tfoot>
                        @endif

                    </table>
                </div>
            </section>

            {{-- Cash Flow Transactions --}}
            <section>
                <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-sm font-bold uppercase tracking-wide text-slate-700">
                            Detailed Cash Flow Transactions
                        </h3>

                        <p class="mt-1 text-xs text-slate-500">
                            Posted journal entries contributing to cash movements.
                        </p>
                    </div>

                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">
                        {{ $transactionCount }} Transactions
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">

                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">
                                    Date
                                </th>

                                <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">
                                    Journal Number
                                </th>

                                <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">
                                    Description
                                </th>

                                <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">
                                    Account
                                </th>

                                <th class="px-5 py-3 text-left text-xs font-bold uppercase text-slate-500">
                                    Activity
                                </th>

                                <th class="px-5 py-3 text-right text-xs font-bold uppercase text-slate-500">
                                    Cash Inflow
                                </th>

                                <th class="px-5 py-3 text-right text-xs font-bold uppercase text-slate-500">
                                    Cash Outflow
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($transactions as $transaction)
                                @php
                                    $inflow = (float) ($transaction['cash_inflow'] ?? 0);
                                    $outflow = (float) ($transaction['cash_outflow'] ?? 0);
                                @endphp

                                <tr class="hover:bg-slate-50">
                                    <td class="whitespace-nowrap px-5 py-3 text-sm text-slate-600">
                                        {{ !empty($transaction['date'])
                                            ? \Illuminate\Support\Carbon::parse($transaction['date'])->format('d M Y')
                                            : '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-3 text-sm font-semibold text-slate-700">
                                        {{ $transaction['journal_number'] ?? '-' }}
                                    </td>

                                    <td class="px-5 py-3 text-sm text-slate-700">
                                        {{ $transaction['description'] ?? '-' }}

                                        @if(!empty($transaction['source_type']))
                                            <p class="mt-1 text-xs text-slate-400">
                                                {{ class_basename($transaction['source_type']) }}

                                                @if(!empty($transaction['source_id']))
                                                    #{{ $transaction['source_id'] }}
                                                @endif
                                            </p>
                                        @endif
                                    </td>

                                    <td class="px-5 py-3 text-sm text-slate-700">
                                        {{ $transaction['account_name'] ?? '-' }}

                                        <p class="text-xs text-slate-400">
                                            {{ $transaction['account_code'] ?? '' }}
                                        </p>
                                    </td>

                                    <td class="px-5 py-3">
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                            {{ ucfirst(str_replace('_', ' ', $transaction['activity'] ?? 'unclassified')) }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-3 text-right text-sm text-green-700 tabular-nums">
                                        {{ $inflow > 0 ? $money($inflow) : '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-3 text-right text-sm text-red-700 tabular-nums">
                                        {{ $outflow > 0 ? $money($outflow) : '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-10 text-center">
                                        <p class="text-sm font-semibold text-slate-700">
                                            No cash flow transactions found
                                        </p>

                                        <p class="mt-1 text-xs text-slate-500">
                                            No posted cash movements were found for the selected period.
                                        </p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                    </table>
                </div>
            </section>

            {{-- Reconciliation --}}
            <section>
                <h3 class="mb-3 text-sm font-bold uppercase tracking-wide text-slate-700">
                    Cash Reconciliation
                </h3>

                <div class="rounded-xl border p-5
                    {{ $isReconciled
                        ? 'border-green-200 bg-green-50'
                        : 'border-amber-200 bg-amber-50' }}">

                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

                        <div>
                            <p class="text-sm font-bold
                                {{ $isReconciled ? 'text-green-800' : 'text-amber-800' }}">
                                {{ $isReconciled
                                    ? 'CASH BALANCES RECONCILED'
                                    : 'CASH RECONCILIATION REQUIRES REVIEW' }}
                            </p>

                            <p class="mt-1 text-xs
                                {{ $isReconciled ? 'text-green-700' : 'text-amber-700' }}">
                                Compares calculated closing cash with the actual posted cash account balances.
                            </p>
                        </div>

                        <div class="text-left sm:text-right">
                            <p class="text-xs font-semibold uppercase text-slate-500">
                                Reconciliation Difference
                            </p>

                            <p class="mt-1 text-xl font-extrabold tabular-nums
                                {{ $isReconciled ? 'text-green-800' : 'text-amber-800' }}">
                                KSh {{ $money($reconciliationDifference) }}
                            </p>
                        </div>

                    </div>
                </div>
            </section>

            {{-- Unclassified Warning --}}
            @if($hasUnclassifiedMovements)
                <div class="rounded-lg border border-amber-200 bg-amber-50 px-5 py-4">
                    <p class="text-sm font-bold text-amber-800">
                        Unclassified Cash Movements Require Attention
                    </p>

                    <p class="mt-1 text-xs leading-5 text-amber-700">
                        Some cash movements have not been assigned to operating, investing or financing activities.
                        Review the underlying accounts and their classifications before relying on this statement.
                    </p>
                </div>
            @endif

        </div>

        {{-- Report Footer --}}
        <div class="border-t border-slate-200 bg-slate-50 px-5 py-4">
            <p class="text-xs leading-5 text-slate-500">
                This statement is prepared using posted journal entries affecting the configured
                Cash on Hand, Bank and M-Pesa accounts. Credit sales are not treated as cash
                receipts until collected, and unpaid supplier invoices are not treated as cash
                payments. Customer debt collections and internal transfers must be classified
                correctly to avoid double-counting. Unclassified movements should be reviewed
                before relying on this report for financial decisions.
            </p>
        </div>

    </div>

</div>

@endsection
