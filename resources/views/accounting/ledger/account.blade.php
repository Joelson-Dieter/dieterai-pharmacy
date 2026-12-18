@extends('layouts.app')

@section('title', $account->name . ' - Account Ledger')
@section('page-title', 'Account Ledger')

@section('content')

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm text-slate-500 mb-2">
                <a href="{{ route('accounting.ledger.index') }}"
                   class="hover:text-[#1034A6]">
                    General Ledger
                </a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Account Details</span>
            </div>

            <h1 class="text-2xl font-bold text-slate-800">
                {{ $account->name }}
            </h1>

            <div class="flex flex-wrap items-center gap-2 mt-2">
                <span class="px-2.5 py-1 rounded-md bg-blue-50 text-[#1034A6] text-xs font-bold">
                    {{ $account->code }}
                </span>

                <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-600 text-xs font-medium">
                    {{ ucfirst($account->account_type) }}
                </span>

                <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-600 text-xs font-medium">
                    {{ ucfirst($account->normal_balance) }} Normal Balance
                </span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('accounting.ledger.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50 transition">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                General Ledger
            </a>

            <button type="button"
                    onclick="window.print()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#1034A6] text-white text-sm font-semibold hover:bg-[#0b2785] transition">
                <i data-lucide="printer" class="w-4 h-4"></i>
                Print Ledger
            </button>
        </div>
    </div>


    {{-- Account Information --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

            <div>
                <p class="text-xs font-medium text-slate-500">Account Code</p>
                <p class="text-sm font-bold text-slate-800 mt-1">
                    {{ $account->code }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-500">Account Name</p>
                <p class="text-sm font-bold text-slate-800 mt-1">
                    {{ $account->name }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-500">Account Type</p>
                <p class="text-sm font-bold text-slate-800 mt-1">
                    {{ ucfirst($account->account_type) }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-500">Normal Balance</p>
                <p class="text-sm font-bold text-slate-800 mt-1">
                    {{ ucfirst($account->normal_balance) }}
                </p>
            </div>

        </div>
    </div>


    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <p class="text-sm font-medium text-slate-500">Opening Balance</p>
            <h3 class="text-xl font-bold text-slate-800 mt-2">
                KSh {{ number_format($openingBalance ?? 0, 2) }}
            </h3>
            <p class="text-xs text-slate-400 mt-2">
                Balance before selected period
            </p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <p class="text-sm font-medium text-slate-500">Total Debits</p>
            <h3 class="text-xl font-bold text-slate-800 mt-2">
                KSh {{ number_format($summary['total_debit'] ?? 0, 2) }}
            </h3>
            <p class="text-xs text-slate-400 mt-2">
                Debit movements in selected period
            </p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <p class="text-sm font-medium text-slate-500">Total Credits</p>
            <h3 class="text-xl font-bold text-slate-800 mt-2">
                KSh {{ number_format($summary['total_credit'] ?? 0, 2) }}
            </h3>
            <p class="text-xs text-slate-400 mt-2">
                Credit movements in selected period
            </p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <p class="text-sm font-medium text-slate-500">Closing Balance</p>
            <h3 class="text-xl font-bold text-[#1034A6] mt-2">
                KSh {{ number_format($closingBalance ?? 0, 2) }}
            </h3>
            <p class="text-xs text-slate-400 mt-2">
                Current balance at period end
            </p>
        </div>

    </div>


    {{-- Filters --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">

        <div class="flex items-center gap-2 mb-4">
            <i data-lucide="filter" class="w-4 h-4 text-[#1034A6]"></i>
            <h2 class="font-semibold text-slate-800">Filter Account Transactions</h2>
        </div>

        <form method="GET"
              action="{{ route('accounting.ledger.account', $account) }}"
              class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">

            <div class="xl:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">
                    Search Transactions
                </label>

                <div class="relative">
                    <i data-lucide="search"
                       class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>

                    <input type="text"
                           name="search"
                           value="{{ $filters['search'] ?? '' }}"
                           placeholder="Search reference or description..."
                           class="w-full pl-9 pr-3 py-2.5 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-[#1034A6]/20 focus:border-[#1034A6]">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">
                    From Date
                </label>

                <input type="date"
                       name="from"
                       value="{{ $filters['from'] ?? '' }}"
                       class="w-full px-3 py-2.5 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-[#1034A6]/20 focus:border-[#1034A6]">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">
                    To Date
                </label>

                <input type="date"
                       name="to"
                       value="{{ $filters['to'] ?? '' }}"
                       class="w-full px-3 py-2.5 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-[#1034A6]/20 focus:border-[#1034A6]">
            </div>

            <div class="xl:col-span-4 flex flex-wrap gap-2">
                <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#1034A6] text-white text-sm font-semibold hover:bg-[#0b2785] transition">
                    <i data-lucide="search" class="w-4 h-4"></i>
                    Apply Filters
                </button>

                <a href="{{ route('accounting.ledger.account', $account) }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg border border-slate-300 text-slate-600 text-sm font-semibold hover:bg-slate-50 transition">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                    Reset
                </a>
            </div>

        </form>
    </div>


    {{-- Ledger Transactions --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-bold text-slate-800">Account Transactions</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Complete movement history for {{ $account->name }}.
                </p>
            </div>

            <span class="text-xs font-semibold text-slate-500">
                {{ $transactions->total() }} records
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1050px] text-sm">

                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Date</th>
                        <th class="px-4 py-3 text-left font-semibold">Reference</th>
                        <th class="px-4 py-3 text-left font-semibold">Description</th>
                        <th class="px-4 py-3 text-left font-semibold">Source</th>
                        <th class="px-4 py-3 text-right font-semibold">Debit (KSh)</th>
                        <th class="px-4 py-3 text-right font-semibold">Credit (KSh)</th>
                        <th class="px-4 py-3 text-right font-semibold">Running Balance (KSh)</th>
                        <th class="px-4 py-3 text-center font-semibold">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($transactions as $line)

                        @php
                            $journal = $line->journalEntry;
                            $balance = (float) ($line->running_balance ?? 0);
                        @endphp

                        <tr class="hover:bg-slate-50/70 transition">

                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">
                                {{ $journal?->entry_date?->format('d M Y') ?? '—' }}
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="font-semibold text-[#1034A6]">
                                    {{ $journal?->entry_number ?? '—' }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-slate-600 max-w-xs">
                                <div class="truncate"
                                     title="{{ $line->description ?: $journal?->description }}">
                                    {{ $line->description ?: ($journal?->description ?? '—') }}
                                </div>
                            </td>

                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-100 text-slate-600 text-xs font-medium">
                                    {{ $journal?->source_type
                                        ? class_basename($journal->source_type)
                                        : 'Manual Journal' }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-right whitespace-nowrap font-medium text-slate-800">
                                {{ number_format((float) $line->debit, 2) }}
                            </td>

                            <td class="px-4 py-3 text-right whitespace-nowrap font-medium text-slate-800">
                                {{ number_format((float) $line->credit, 2) }}
                            </td>

                            <td class="px-4 py-3 text-right whitespace-nowrap font-bold {{ $balance < 0 ? 'text-rose-600' : 'text-slate-800' }}">
                                {{ number_format($balance, 2) }}
                            </td>

                            <td class="px-4 py-3 text-center">
                                @if($journal)
                                    <a href="{{ route('accounting.journals.show', $journal) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 text-[#1034A6] text-xs font-semibold hover:bg-blue-50 transition">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                        View
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">Unavailable</span>
                                @endif
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" class="px-6 py-14 text-center">
                                <div class="flex flex-col items-center">
                                    <div class="w-14 h-14 rounded-full bg-slate-100 flex items-center justify-center mb-3">
                                        <i data-lucide="book-open" class="w-6 h-6 text-slate-400"></i>
                                    </div>

                                    <h3 class="font-semibold text-slate-700">
                                        No transactions found
                                    </h3>

                                    <p class="text-sm text-slate-500 mt-1 max-w-md">
                                        No posted transactions were found for this account
                                        using the selected filters.
                                    </p>
                                </div>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

                <tfoot class="bg-slate-50 border-t border-slate-200">
                    <tr>
                        <td colspan="4" class="px-4 py-3 text-right font-bold text-slate-700">
                            Period Totals
                        </td>

                        <td class="px-4 py-3 text-right font-bold text-slate-900">
                            {{ number_format($summary['total_debit'] ?? 0, 2) }}
                        </td>

                        <td class="px-4 py-3 text-right font-bold text-slate-900">
                            {{ number_format($summary['total_credit'] ?? 0, 2) }}
                        </td>

                        <td class="px-4 py-3 text-right font-bold text-[#1034A6]">
                            {{ number_format($closingBalance ?? 0, 2) }}
                        </td>

                        <td></td>
                    </tr>
                </tfoot>

            </table>
        </div>

        @if($transactions->hasPages())
            <div class="px-5 py-4 border-t border-slate-200">
                {{ $transactions->links() }}
            </div>
        @endif

    </div>

</div>

<style>
    @media print {
        body {
            background: white !important;
        }

        aside,
        nav,
        button,
        form,
        a[href*="ledger.index"] {
            display: none !important;
        }

        .shadow-sm {
            box-shadow: none !important;
        }

        .rounded-xl {
            border-radius: 0 !important;
        }
    }
</style>

@endsection
