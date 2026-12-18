@extends('layouts.app')

@section('title', 'General Ledger')
@section('page-title', 'General Ledger')

@section('content')

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                General Ledger
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                View all posted financial transactions across your pharmacy accounts.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('accounting.accounts.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50 transition">
                <i data-lucide="list" class="w-4 h-4"></i>
                Chart of Accounts
            </a>

            <a href="{{ route('accounting.journals.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#1034A6] text-white text-sm font-semibold hover:bg-[#0b2785] transition">
                <i data-lucide="book-open" class="w-4 h-4"></i>
                Journal Entries
            </a>
        </div>
    </div>


    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-slate-500 font-medium">Total Debits</p>
                    <h3 class="text-2xl font-bold text-slate-800 mt-2">
                        KSh {{ number_format($summary['total_debit'] ?? 0, 2) }}
                    </h3>
                </div>
                <div class="w-11 h-11 rounded-xl bg-blue-50 text-[#1034A6] flex items-center justify-center">
                    <i data-lucide="arrow-down-left" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-xs text-slate-400 mt-3">Posted debit transactions matching your filters</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-slate-500 font-medium">Total Credits</p>
                    <h3 class="text-2xl font-bold text-slate-800 mt-2">
                        KSh {{ number_format($summary['total_credit'] ?? 0, 2) }}
                    </h3>
                </div>
                <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-700 flex items-center justify-center">
                    <i data-lucide="arrow-up-right" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-xs text-slate-400 mt-3">Posted credit transactions matching your filters</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-slate-500 font-medium">Ledger Transactions</p>
                    <h3 class="text-2xl font-bold text-slate-800 mt-2">
                        {{ number_format($summary['transactions'] ?? 0) }}
                    </h3>
                </div>
                <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
                    <i data-lucide="receipt-text" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-xs text-slate-400 mt-3">Number of posted journal lines</p>
        </div>

    </div>


    {{-- Filters --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">

        <div class="flex items-center gap-2 mb-4">
            <i data-lucide="filter" class="w-4 h-4 text-[#1034A6]"></i>
            <h2 class="font-semibold text-slate-800">Filter Transactions</h2>
        </div>

        <form method="GET" action="{{ route('accounting.ledger.index') }}"
              class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-3">

            <div class="xl:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">
                    Search
                </label>
                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="text"
                           name="search"
                           value="{{ $filters['search'] ?? '' }}"
                           placeholder="Reference, account or description..."
                           class="w-full pl-9 pr-3 py-2.5 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-[#1034A6]/20 focus:border-[#1034A6]">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">
                    Account
                </label>
                <select name="account_id"
                        class="w-full px-3 py-2.5 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-[#1034A6]/20 focus:border-[#1034A6]">
                    <option value="">All Accounts</option>
                    @foreach($accounts as $account)
                        <option value="{{ $account->id }}"
                            @selected(($filters['account_id'] ?? '') == $account->id)>
                            {{ $account->code }} - {{ $account->name }}
                        </option>
                    @endforeach
                </select>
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

            <div class="xl:col-span-5 flex flex-wrap items-center gap-2 pt-1">
                <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#1034A6] text-white text-sm font-semibold hover:bg-[#0b2785] transition">
                    <i data-lucide="search" class="w-4 h-4"></i>
                    Apply Filters
                </button>

                <a href="{{ route('accounting.ledger.index') }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg border border-slate-300 text-slate-600 text-sm font-semibold hover:bg-slate-50 transition">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                    Reset
                </a>
            </div>

        </form>
    </div>


    {{-- Transactions Table --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-bold text-slate-800">Financial Transactions</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Showing posted journal lines from all accounting sources.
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
                        <th class="px-4 py-3 text-left font-semibold">Account</th>
                        <th class="px-4 py-3 text-left font-semibold">Description</th>
                        <th class="px-4 py-3 text-left font-semibold">Source</th>
                        <th class="px-4 py-3 text-right font-semibold">Debit (KSh)</th>
                        <th class="px-4 py-3 text-right font-semibold">Credit (KSh)</th>
                        <th class="px-4 py-3 text-center font-semibold">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($transactions as $line)

                        @php
                            $journal = $line->journalEntry;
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

                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-800">
                                    {{ $line->account?->name ?? 'Unknown Account' }}
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    {{ $line->account?->code ?? '—' }}
                                </div>
                            </td>

                            <td class="px-4 py-3 text-slate-600 max-w-xs">
                                <div class="truncate" title="{{ $line->description ?: $journal?->description }}">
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
                                        No ledger transactions found
                                    </h3>
                                    <p class="text-sm text-slate-500 mt-1 max-w-md">
                                        Posted accounting transactions will appear here automatically.
                                        Try changing your filters or check whether journal entries have been posted.
                                    </p>
                                </div>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

                @if($transactions->count())
                    <tfoot class="bg-slate-50 border-t border-slate-200">
                        <tr>
                            <td colspan="5" class="px-4 py-3 text-right font-bold text-slate-700">
                                Filtered Totals
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-slate-900">
                                {{ number_format($summary['total_debit'] ?? 0, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-slate-900">
                                {{ number_format($summary['total_credit'] ?? 0, 2) }}
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif

            </table>
        </div>

        @if($transactions->hasPages())
            <div class="px-5 py-4 border-t border-slate-200">
                {{ $transactions->links() }}
            </div>
        @endif

    </div>

</div>

@endsection
