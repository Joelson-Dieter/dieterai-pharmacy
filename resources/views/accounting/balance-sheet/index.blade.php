@extends('layouts.app')

@section('title', 'Balance Sheet')

@section('content')
@php
    $money = fn ($amount) => number_format((float) $amount, 2);

    $formatBalance = function ($amount) use ($money) {
        $amount = (float) $amount;

        return $amount < 0
            ? '(' . $money(abs($amount)) . ')'
            : $money($amount);
    };

    $sections = [
        [
            'title' => 'Assets',
            'description' => 'Resources owned or controlled by the business.',
            'accounts' => $report['asset_accounts'] ?? [],
            'total' => $report['total_assets'] ?? 0,
            'color' => 'blue',
        ],
        [
            'title' => 'Liabilities',
            'description' => 'Amounts owed by the business.',
            'accounts' => $report['liability_accounts'] ?? [],
            'total' => $report['total_liabilities'] ?? 0,
            'color' => 'amber',
        ],
        [
            'title' => 'Equity',
            'description' => 'The owner’s interest in the business.',
            'accounts' => $report['equity_accounts'] ?? [],
            'total' => $report['total_equity'] ?? 0,
            'color' => 'violet',
        ],
    ];
@endphp

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-800">
                Balance Sheet
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Financial position of your business as at the selected date.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('reports.balance-sheet.print', request()->query()) }}"
               target="_blank"
               class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v8H6z"/>
                </svg>
                Print
            </a>

            <a href="{{ route('reports.balance-sheet.csv', request()->query()) }}"
               class="inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#0B277E]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v4h14v-4"/>
                </svg>
                Export CSV
            </a>
        </div>
    </div>

    {{-- Date Filter --}}
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <form method="GET"
              action="{{ route('reports.balance-sheet.index') }}"
              class="flex flex-col gap-3 sm:flex-row sm:items-end">

            <div class="w-full sm:max-w-xs">
                <label for="as_at_date"
                       class="mb-1.5 block text-sm font-semibold text-slate-700">
                    Balance Sheet As At
                </label>

                <input type="date"
                       id="as_at_date"
                       name="as_at_date"
                       value="{{ $asAtDate }}"
                       max="{{ now()->toDateString() }}"
                       required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 shadow-sm outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
            </div>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0B277E]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 1 0 0-15 7.5 7.5 0 0 0 0 15z"/>
                </svg>
                Generate Report
            </button>
        </form>
    </div>

    {{-- Financial Position Summary --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Assets</p>
                <span class="rounded-lg bg-blue-50 p-2 text-blue-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M3 7h18M5 7V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v2M5 7v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7"/>
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tabular-nums text-slate-800">
                {{ $money($report['total_assets'] ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Business resources</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Liabilities</p>
                <span class="rounded-lg bg-amber-50 p-2 text-amber-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tabular-nums text-slate-800">
                {{ $money($report['total_liabilities'] ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Business obligations</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Equity</p>
                <span class="rounded-lg bg-violet-50 p-2 text-violet-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V6m0 12v-2m9-4a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tabular-nums text-slate-800">
                {{ $money($report['total_equity'] ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Owner's interest</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Liabilities + Equity</p>
                <span class="rounded-lg bg-slate-100 p-2 text-slate-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 5H5v4m0 0 5-5m-5 5 5 5m5-4h4v4m0 0-5-5m5 5-5 5"/>
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tabular-nums text-slate-800">
                {{ $money($report['total_liabilities_and_equity'] ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Total funding and obligations</p>
        </div>

    </div>

    {{-- Balance Verification --}}
    <div class="rounded-xl border p-5 shadow-sm
        {{ ($report['is_balanced'] ?? false) ? 'border-emerald-200 bg-emerald-50/60' : 'border-red-200 bg-red-50/60' }}">

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 rounded-full p-2
                    {{ ($report['is_balanced'] ?? false) ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                    @if($report['is_balanced'] ?? false)
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="m5 13 4 4L19 7"/>
                        </svg>
                    @else
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 9v4m0 4h.01M10.3 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.7 3.86a2 2 0 0 0-3.4 0z"/>
                        </svg>
                    @endif
                </span>

                <div>
                    <h3 class="font-bold
                        {{ ($report['is_balanced'] ?? false) ? 'text-emerald-800' : 'text-red-800' }}">
                        {{ ($report['is_balanced'] ?? false) ? 'Balance Sheet is Balanced' : 'Balance Sheet is Not Balanced' }}
                    </h3>

                    <p class="mt-1 text-sm
                        {{ ($report['is_balanced'] ?? false) ? 'text-emerald-700' : 'text-red-700' }}">
                        {{ ($report['is_balanced'] ?? false)
                            ? 'Total assets equal total liabilities plus equity.'
                            : 'There is a difference between total assets and total liabilities plus equity. Review the accounts and journal postings.' }}
                    </p>
                </div>
            </div>

            <div class="sm:text-right">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                    Balancing Difference
                </p>
                <p class="mt-1 text-xl font-bold tabular-nums
                    {{ ($report['is_balanced'] ?? false) ? 'text-emerald-800' : 'text-red-800' }}">
                    {{ $formatBalance($report['difference'] ?? 0) }}
                </p>
            </div>
        </div>
    </div>

    {{-- Account Breakdown --}}
    <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">

        {{-- Assets --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 bg-slate-50 px-5 py-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="font-bold text-slate-800">Assets</h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            What the business owns or controls
                        </p>
                    </div>
                    <span class="rounded-lg bg-blue-100 px-3 py-1.5 text-sm font-bold text-blue-800">
                        {{ $money($report['total_assets'] ?? 0) }}
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-white text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 text-left font-semibold">Account</th>
                            <th class="px-5 py-3 text-right font-semibold">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($report['asset_accounts'] ?? [] as $account)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <div class="font-medium text-slate-800">
                                        {{ $account['name'] }}
                                    </div>
                                    <div class="mt-0.5 text-xs text-slate-500">
                                        {{ $account['code'] }}
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums text-slate-700">
                                    {{ $formatBalance($account['amount'] ?? 0) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="px-5 py-8 text-center text-slate-400">
                                    No asset balances found for this date.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="border-t-2 border-slate-200 bg-slate-50">
                        <tr>
                            <td class="px-5 py-4 font-bold text-slate-800">Total Assets</td>
                            <td class="px-5 py-4 text-right font-bold tabular-nums text-slate-900">
                                {{ $money($report['total_assets'] ?? 0) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Liabilities --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 bg-slate-50 px-5 py-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="font-bold text-slate-800">Liabilities</h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Amounts owed by the business
                        </p>
                    </div>
                    <span class="rounded-lg bg-amber-100 px-3 py-1.5 text-sm font-bold text-amber-800">
                        {{ $money($report['total_liabilities'] ?? 0) }}
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-white text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 text-left font-semibold">Account</th>
                            <th class="px-5 py-3 text-right font-semibold">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($report['liability_accounts'] ?? [] as $account)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <div class="font-medium text-slate-800">
                                        {{ $account['name'] }}
                                    </div>
                                    <div class="mt-0.5 text-xs text-slate-500">
                                        {{ $account['code'] }}
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums text-slate-700">
                                    {{ $formatBalance($account['amount'] ?? 0) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="px-5 py-8 text-center text-slate-400">
                                    No liability balances found for this date.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="border-t-2 border-slate-200 bg-slate-50">
                        <tr>
                            <td class="px-5 py-4 font-bold text-slate-800">Total Liabilities</td>
                            <td class="px-5 py-4 text-right font-bold tabular-nums text-slate-900">
                                {{ $money($report['total_liabilities'] ?? 0) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Equity --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
            <div class="border-b border-slate-200 bg-slate-50 px-5 py-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="font-bold text-slate-800">Equity</h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Owner's capital, retained earnings and current-year result
                        </p>
                    </div>
                    <span class="rounded-lg bg-violet-100 px-3 py-1.5 text-sm font-bold text-violet-800">
                        {{ $money($report['total_equity'] ?? 0) }}
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-white text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 text-left font-semibold">Account</th>
                            <th class="px-5 py-3 text-right font-semibold">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($report['equity_accounts'] ?? [] as $account)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <div class="font-medium text-slate-800">
                                        {{ $account['name'] }}
                                    </div>
                                    <div class="mt-0.5 text-xs text-slate-500">
                                        {{ $account['code'] }}
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums text-slate-700">
                                    {{ $formatBalance($account['amount'] ?? 0) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="px-5 py-8 text-center text-slate-400">
                                    No equity balances found for this date.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="border-t-2 border-slate-200 bg-slate-50">
                        <tr>
                            <td class="px-5 py-4 font-bold text-slate-800">Total Equity</td>
                            <td class="px-5 py-4 text-right font-bold tabular-nums text-slate-900">
                                {{ $money($report['total_equity'] ?? 0) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

    </div>

    {{-- Final Financial Position --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="font-bold text-slate-800">Financial Position Summary</h2>
            <p class="mt-1 text-xs text-slate-500">
                Balance Sheet equation: Assets = Liabilities + Equity
            </p>
        </div>

        <div class="space-y-3 p-5">
            <div class="flex items-center justify-between gap-4">
                <span class="text-sm text-slate-600">Total Assets</span>
                <span class="font-semibold tabular-nums text-slate-800">
                    {{ $money($report['total_assets'] ?? 0) }}
                </span>
            </div>

            <div class="flex items-center justify-between gap-4">
                <span class="text-sm text-slate-600">Total Liabilities</span>
                <span class="font-semibold tabular-nums text-slate-800">
                    {{ $money($report['total_liabilities'] ?? 0) }}
                </span>
            </div>

            <div class="flex items-center justify-between gap-4">
                <span class="text-sm text-slate-600">Total Equity</span>
                <span class="font-semibold tabular-nums text-slate-800">
                    {{ $money($report['total_equity'] ?? 0) }}
                </span>
            </div>

            <div class="border-t border-slate-200 pt-3">
                <div class="flex items-center justify-between gap-4">
                    <span class="font-bold text-slate-800">
                        Total Liabilities + Equity
                    </span>
                    <span class="text-lg font-bold tabular-nums text-slate-900">
                        {{ $money($report['total_liabilities_and_equity'] ?? 0) }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- Profit / Loss Indicator --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h3 class="font-bold text-slate-800">Current-Year Performance</h3>
        <p class="mt-1 text-sm text-slate-500">
            Profit or loss included in the equity calculation up to the reporting date.
        </p>

        <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                    Current-Year Profit / Loss
                </p>
                <p class="mt-1 text-2xl font-bold tabular-nums
                    {{ ($report['current_year_profit'] ?? 0) < 0 ? 'text-red-700' : 'text-emerald-700' }}">
                    {{ $formatBalance($report['current_year_profit'] ?? 0) }}
                </p>
            </div>

            <span class="inline-flex w-fit rounded-full px-3 py-1.5 text-xs font-bold
                {{ ($report['is_loss'] ?? false)
                    ? 'bg-red-100 text-red-700'
                    : (($report['is_profitable'] ?? false)
                        ? 'bg-emerald-100 text-emerald-700'
                        : 'bg-slate-100 text-slate-600') }}">
                {{ ($report['is_loss'] ?? false)
                    ? 'Operating at a Loss'
                    : (($report['is_profitable'] ?? false)
                        ? 'Operating at a Profit'
                        : 'Break Even') }}
            </span>
        </div>
    </div>

    {{-- Report Footer --}}
    <div class="flex flex-col gap-1 border-t border-slate-200 pt-4 text-xs text-slate-400 sm:flex-row sm:items-center sm:justify-between">
        <span>
            Balance Sheet as at {{ \Carbon\Carbon::parse($asAtDate)->format('d M Y') }}
        </span>
        <span>
            Generated {{ now()->format('d M Y, h:i A') }}
        </span>
    </div>

</div>
@endsection
