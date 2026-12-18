@extends('layouts.app')

@section('title', 'Cash Deposits')

@section('content')
@php
    $filters = $filters ?? [];

    $sourceLabels = [
        'cash_on_hand' => 'Cash on Hand',
        'other_receipts' => 'Other Receipts',
        'unspecified' => 'Unspecified',
    ];

    $statusStyles = [
        'draft' => 'bg-amber-50 text-amber-700',
        'confirmed' => 'bg-green-50 text-green-700',
        'cancelled' => 'bg-red-50 text-red-700',
    ];

    $hasFilters = !empty($filters['search'])
        || !empty($filters['status'])
        || !empty($filters['source_type'])
        || !empty($filters['destination_account_id'])
        || !empty($filters['date_from'])
        || !empty($filters['date_to']);
@endphp

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Cash Deposits
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Record and monitor cash deposited into bank and M-Pesa accounts.
            </p>
        </div>

        @can('cash-deposits.create')
            <a href="{{ route('cash-deposits.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="plus-circle" class="h-4 w-4"></i>
                Record New Deposit
            </a>
        @endcan
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <div class="flex items-center gap-2">
                <i data-lucide="check-circle" class="h-4 w-4"></i>
                {{ session('success') }}
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <p class="mb-1 font-semibold">Please correct the following:</p>

            <ul class="list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Statistics: Four Equal-Width Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        {{-- Confirmed Deposits --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">
                    Confirmed Deposits
                </p>

                <i data-lucide="wallet" class="h-5 w-5 text-[#1034A6]"></i>
            </div>

            <p class="mt-3 text-2xl font-bold text-slate-800">
                KSh {{ number_format((float) $summary['total'], 2) }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Total successfully deposited
            </p>
        </div>

        {{-- Confirmed Transactions --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">
                    Confirmed Transactions
                </p>

                <i data-lucide="check-circle" class="h-5 w-5 text-green-600"></i>
            </div>

            <p class="mt-3 text-2xl font-bold text-green-700">
                {{ number_format($summary['confirmed_count']) }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Successfully confirmed deposits
            </p>
        </div>

        {{-- Pending Deposits --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">
                    Pending Deposits
                </p>

                <i data-lucide="clock" class="h-5 w-5 text-amber-600"></i>
            </div>

            <p class="mt-3 text-2xl font-bold text-amber-700">
                KSh {{ number_format((float) $summary['draft'], 2) }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Awaiting confirmation
            </p>
        </div>

        {{-- Cancelled Deposits --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">
                    Cancelled Deposits
                </p>

                <i data-lucide="ban" class="h-5 w-5 text-[#738BA5]"></i>
            </div>

            <p class="mt-3 text-2xl font-bold text-slate-800">
                KSh {{ number_format((float) $summary['cancelled'], 2) }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Cancelled deposit records
            </p>
        </div>

    </div>

    {{-- Deposit Register --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        {{-- Register Header --}}
        <div class="border-b border-slate-200 p-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">
                        Cash Deposit Register
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        View deposits, their destination accounts, sources and confirmation status.
                    </p>
                </div>

                <span class="inline-flex w-fit items-center rounded-full bg-blue-50 px-3 py-1.5 text-xs font-semibold text-[#1034A6]">
                    {{ number_format($deposits->total()) }} Records
                </span>
            </div>
        </div>

        {{-- Search and Filters --}}
        <div class="border-b border-slate-200 bg-slate-50/60 p-5">

            <form method="GET"
                  action="{{ route('cash-deposits.index') }}"
                  class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-6">

                {{-- Search --}}
                <div class="relative sm:col-span-2 xl:col-span-2">
                    <i data-lucide="search"
                       class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>

                    <input
                        type="search"
                        name="search"
                        value="{{ $filters['search'] ?? '' }}"
                        placeholder="Search deposit number or reference..."
                        aria-label="Search deposits"
                        class="w-full rounded-lg border border-slate-200 bg-white py-2.5 pl-9 pr-3 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10"
                    >
                </div>

                {{-- Destination Account --}}
                <select name="destination_account_id"
                        aria-label="Filter by destination account"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-600 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">

                    <option value="">All Destination Accounts</option>

                    @foreach($accounts as $account)
                        <option value="{{ $account->id }}"
                            @selected((string) ($filters['destination_account_id'] ?? '') === (string) $account->id)>
                            {{ $account->code }} - {{ $account->name }}
                        </option>
                    @endforeach
                </select>

                {{-- Source --}}
                <select name="source_type"
                        aria-label="Filter by source"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-600 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">

                    <option value="">All Sources</option>

                    <option value="cash_on_hand"
                        @selected(($filters['source_type'] ?? '') === 'cash_on_hand')>
                        Cash on Hand
                    </option>

                    <option value="other_receipts"
                        @selected(($filters['source_type'] ?? '') === 'other_receipts')>
                        Other Receipts
                    </option>

                    <option value="unspecified"
                        @selected(($filters['source_type'] ?? '') === 'unspecified')>
                        Unspecified
                    </option>
                </select>

                {{-- Status --}}
                <select name="status"
                        aria-label="Filter by deposit status"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-600 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">

                    <option value="">All Statuses</option>

                    <option value="draft"
                        @selected(($filters['status'] ?? '') === 'draft')>
                        Draft
                    </option>

                    <option value="confirmed"
                        @selected(($filters['status'] ?? '') === 'confirmed')>
                        Confirmed
                    </option>

                    <option value="cancelled"
                        @selected(($filters['status'] ?? '') === 'cancelled')>
                        Cancelled
                    </option>
                </select>

                {{-- Date From --}}
                <div>
                    <input
                        type="date"
                        name="date_from"
                        value="{{ $filters['date_from'] ?? '' }}"
                        aria-label="Deposit date from"
                        title="Date from"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-600 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10"
                    >
                </div>

                {{-- Date To --}}
                <div>
                    <input
                        type="date"
                        name="date_to"
                        value="{{ $filters['date_to'] ?? '' }}"
                        aria-label="Deposit date to"
                        title="Date to"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-600 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10"
                    >
                </div>

                {{-- Filter Actions --}}
                <div class="flex items-center gap-2 sm:col-span-2 xl:col-span-6 xl:justify-end">

                    <button type="submit"
                            class="inline-flex flex-1 sm:flex-none items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                        <i data-lucide="filter" class="h-4 w-4"></i>
                        Apply Filters
                    </button>

                    <a href="{{ route('cash-deposits.index') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-100"
                       title="Reset filters">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                        Reset
                    </a>

                </div>

            </form>
        </div>

        {{-- Deposit Table --}}
        <div class="overflow-x-auto">

            <table class="w-full min-w-[1150px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Deposit Number</th>
                        <th class="px-5 py-4 font-semibold">Deposit Date</th>
                        <th class="px-5 py-4 font-semibold">Destination Account</th>
                        <th class="px-5 py-4 font-semibold">Deposit Source</th>
                        <th class="px-5 py-4 text-right font-semibold">Amount</th>
                        <th class="px-5 py-4 font-semibold">Reference</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        <th class="px-5 py-4 font-semibold">Recorded By</th>
                        <th class="px-5 py-4 text-center font-semibold">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($deposits as $deposit)

                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            {{-- Deposit Number --}}
                            <td class="px-5 py-4">
                                <div>
                                    <p class="font-semibold text-[#1034A6]">
                                        {{ $deposit->deposit_number }}
                                    </p>

                                    @if($deposit->description)
                                        <p class="mt-0.5 max-w-[190px] truncate text-xs text-slate-400">
                                            {{ $deposit->description }}
                                        </p>
                                    @endif
                                </div>
                            </td>

                            {{-- Deposit Date --}}
                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                {{ $deposit->deposit_date->format('d M Y') }}
                            </td>

                            {{-- Destination Account --}}
                            <td class="px-5 py-4">
                                @if($deposit->destinationAccount)
                                    <p class="font-semibold text-slate-700">
                                        {{ $deposit->destinationAccount->name }}
                                    </p>

                                    <p class="mt-0.5 text-xs text-slate-400">
                                        {{ $deposit->destinationAccount->code }}
                                    </p>
                                @else
                                    <span class="text-slate-400">Unavailable</span>
                                @endif
                            </td>

                            {{-- Source --}}
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-700">
                                    {{ $sourceLabels[$deposit->source_type] ?? ucfirst(str_replace('_', ' ', $deposit->source_type)) }}
                                </p>

                                @if($deposit->sourceAccount)
                                    <p class="mt-0.5 text-xs text-slate-400">
                                        {{ $deposit->sourceAccount->name }}
                                    </p>
                                @endif
                            </td>

                            {{-- Amount --}}
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <span class="font-bold text-slate-800">
                                    {{ number_format((float) $deposit->amount, 2) }}
                                </span>
                                <p class="mt-0.5 text-xs text-slate-400">KSh</p>
                            </td>

                            {{-- Reference --}}
                            <td class="px-5 py-4 text-slate-600">
                                {{ $deposit->reference_number ?: '—' }}
                            </td>

                            {{-- Status --}}
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusStyles[$deposit->status] ?? 'bg-slate-100 text-slate-600' }}">

                                    <span class="h-1.5 w-1.5 rounded-full {{ $deposit->status === 'confirmed' ? 'bg-green-500' : ($deposit->status === 'draft' ? 'bg-amber-500' : 'bg-red-500') }}"></span>

                                    {{ ucfirst($deposit->status) }}
                                </span>
                            </td>

                            {{-- Recorded By --}}
                            <td class="px-5 py-4 text-slate-600">
                                {{ $deposit->recordedBy?->name ?? 'System' }}
                            </td>

                            {{-- Actions --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-center gap-2">

                                    @can('cash-deposits.view')
                                        <a href="{{ route('cash-deposits.show', $deposit) }}"
                                           class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition-colors hover:border-[#1034A6] hover:bg-blue-50 hover:text-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20"
                                           title="View deposit">
                                            <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                            View
                                        </a>
                                    @endcan

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="9" class="px-5 py-14 text-center">

                                <div class="flex flex-col items-center">

                                    <div class="mb-3 flex h-14 w-14 items-center justify-center rounded-xl bg-blue-50 text-[#1034A6]">
                                        <i data-lucide="wallet" class="h-7 w-7"></i>
                                    </div>

                                    <p class="font-semibold text-slate-700">
                                        No cash deposits found
                                    </p>

                                    <p class="mt-1 max-w-md text-sm text-slate-400">
                                        @if($hasFilters)
                                            No deposits match your current search or filters. Adjust your filters or clear them to try again.
                                        @else
                                            Your cash deposit register is currently empty. Record your first deposit to start tracking money deposited into your accounts.
                                        @endif
                                    </p>

                                    <div class="mt-4 flex flex-wrap items-center justify-center gap-2">

                                        @if($hasFilters)
                                            <a href="{{ route('cash-deposits.index') }}"
                                               class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                                                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                                                Clear Filters
                                            </a>
                                        @endif

                                        @can('cash-deposits.create')
                                            <a href="{{ route('cash-deposits.create') }}"
                                               class="inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785] hover:text-white">
                                                <i data-lucide="plus" class="h-4 w-4"></i>
                                                Record Deposit
                                            </a>
                                        @endcan

                                    </div>
                                </div>

                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- Pagination --}}
        @if($deposits->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $deposits->withQueryString()->links() }}
            </div>
        @endif

        {{-- Table Footer --}}
        <div class="border-t border-slate-100 px-5 py-3 text-xs text-slate-400">
            Showing {{ $deposits->firstItem() ?? 0 }}–{{ $deposits->lastItem() ?? 0 }}
            of {{ number_format($deposits->total()) }} deposits
        </div>

    </div>

    {{-- Accounting Information --}}
    <div class="flex items-start gap-3 rounded-xl border border-blue-100 bg-blue-50/60 p-4">
        <i data-lucide="info" class="mt-0.5 h-5 w-5 shrink-0 text-[#1034A6]"></i>

        <div>
            <p class="text-sm font-semibold text-slate-800">
                Deposit and Accounting Information
            </p>

            <p class="mt-1 text-xs leading-5 text-slate-600">
                A confirmed deposit with a known source account generates an accounting transfer journal.
                Deposits with an unspecified source can be tracked without automatically generating a journal.
                Transfers between accounts are not treated as new revenue.
            </p>
        </div>
    </div>

</div>
@endsection
