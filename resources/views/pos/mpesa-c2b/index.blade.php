@extends('layouts.app')

@section('title', 'M-Pesa C2B Reconciliation')

@section('content')
<div class="space-y-6">

    {{-- =========================================================
         PAGE HEADER
    ========================================================== --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">M-Pesa Reconciliation</h1>
            <p class="mt-1 text-sm text-slate-500">
                Review direct Paybill and Till payments and allocate received transactions to outstanding POS sales.
            </p>
        </div>

        <a href="{{ route('pos.mpesa-c2b.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            <i data-lucide="refresh-cw" class="h-4 w-4"></i>
            Refresh Transactions
        </a>
    </div>

    {{-- =========================================================
         NOTIFICATIONS
    ========================================================== --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            <div class="flex items-center gap-2">
                <i data-lucide="check-circle" class="h-4 w-4 shrink-0"></i>
                {{ session('success') }}
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <div class="flex items-center gap-2">
                <i data-lucide="alert-circle" class="h-4 w-4 shrink-0"></i>
                {{ session('error') }}
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <div class="flex items-start gap-2">
                <i data-lucide="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0"></i>
                <div>
                    <p class="font-semibold">Unable to process the reconciliation.</p>
                    <ul class="mt-1 list-inside list-disc space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    {{-- =========================================================
         SUMMARY CARDS
    ========================================================== --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Awaiting Reconciliation</p>
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-50">
                    <i data-lucide="clock" class="h-5 w-5 text-amber-600"></i>
                </div>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalReceived) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Received transactions awaiting allocation</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Unallocated Amount</p>
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50">
                    <i data-lucide="wallet" class="h-5 w-5 text-[#1034A6]"></i>
                </div>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                KSh {{ number_format((float) $totalReceivedAmount, 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Value of unreconciled M-Pesa receipts</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Reconciled Transactions</p>
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-50">
                    <i data-lucide="check-check" class="h-5 w-5 text-emerald-600"></i>
                </div>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalReconciled) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Successfully allocated to POS sales</p>
        </div>

    </div>

    {{-- =========================================================
         SEARCH AND FILTERS
    ========================================================== --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">

        <form method="GET"
              action="{{ route('pos.mpesa-c2b.index') }}"
              class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3">

            <div class="xl:col-span-2">
                <label for="search" class="mb-1 block text-sm font-medium text-slate-700">
                    Search Transactions
                </label>
                <div class="relative">
                    <i data-lucide="search"
                       class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="text"
                           name="search"
                           id="search"
                           value="{{ $search }}"
                           placeholder="Receipt number, account reference or phone..."
                           class="w-full rounded-lg border border-slate-300 py-2.5 pl-10 pr-3 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>
            </div>

            <div>
                <label for="channel" class="mb-1 block text-sm font-medium text-slate-700">
                    Payment Channel
                </label>
                <select name="channel"
                        id="channel"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    <option value="">All Channels</option>
                    <option value="paybill" @selected(request('channel') === 'paybill')>Paybill</option>
                    <option value="till" @selected(request('channel') === 'till')>Buy Goods Till</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    Filter
                </button>

                <a href="{{ route('pos.mpesa-c2b.index') }}"
                   class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                    Reset
                </a>
            </div>

        </form>
    </div>

    {{-- =========================================================
         TRANSACTION REGISTER
    ========================================================== --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-200 p-5">
            <div>
                <h2 class="text-base font-semibold text-slate-800">Received M-Pesa Transactions</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Allocate verified direct M-Pesa payments to the correct outstanding POS sale.
                </p>
            </div>

            <span class="inline-flex w-fit items-center rounded-full bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700">
                {{ number_format($transactions->total()) }} Pending Records
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Transaction</th>
                        <th class="px-5 py-3 font-semibold">Channel</th>
                        <th class="px-5 py-3 font-semibold">Customer Details</th>
                        <th class="px-5 py-3 font-semibold">Account Reference</th>
                        <th class="px-5 py-3 text-right font-semibold">Amount</th>
                        <th class="px-5 py-3 font-semibold">Transaction Date</th>
                        <th class="px-5 py-3 font-semibold">Reconciliation</th>
                        <th class="px-5 py-3 font-semibold">Allocate Payment</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($transactions as $transaction)

                        @php
                            $isPaybill = $transaction->channel === 'paybill';
                        @endphp

                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            {{-- Transaction --}}
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">
                                    {{ $transaction->transaction_id }}
                                </p>
                                <p class="mt-1 text-xs text-slate-400">
                                    Record #{{ $transaction->id }}
                                </p>
                            </td>

                            {{-- Channel --}}
                            <td class="px-5 py-4">
                                @if($isPaybill)
                                    <span class="inline-flex rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-700">
                                        Paybill
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-semibold text-indigo-700">
                                        Buy Goods Till
                                    </span>
                                @endif

                                <p class="mt-1 text-xs text-slate-400">
                                    {{ $transaction->business_shortcode ?: 'Shortcode unavailable' }}
                                </p>
                            </td>

                            {{-- Customer --}}
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-700">
                                    {{ $transaction->phone_number ?: 'Phone unavailable' }}
                                </p>
                            </td>

                            {{-- Reference --}}
                            <td class="px-5 py-4">
                                @if($transaction->bill_reference)
                                    <span class="font-medium text-slate-700">
                                        {{ $transaction->bill_reference }}
                                    </span>
                                @else
                                    <span class="text-xs italic text-slate-400">
                                        No reference supplied
                                    </span>
                                @endif
                            </td>

                            {{-- Amount --}}
                            <td class="px-5 py-4 text-right">
                                <span class="whitespace-nowrap font-bold text-slate-800">
                                    KSh {{ number_format((float) $transaction->amount, 2) }}
                                </span>
                            </td>

                            {{-- Date --}}
                            <td class="px-5 py-4 text-slate-600">
                                @if($transaction->transacted_at)
                                    <p class="whitespace-nowrap">
                                        {{ $transaction->transacted_at->format('d M Y') }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ $transaction->transacted_at->format('h:i A') }}
                                    </p>
                                @else
                                    <span class="text-slate-400">Unavailable</span>
                                @endif
                            </td>

                            {{-- Status --}}
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-700">
                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                    Awaiting Allocation
                                </span>
                            </td>

                            {{-- Allocation --}}
                            <td class="px-5 py-4">
                                @if($sales->isNotEmpty())

                                    <form method="POST"
                                          action="{{ route('pos.mpesa-c2b.reconcile', $transaction) }}"
                                          onsubmit="return confirm('Confirm that you have verified this M-Pesa receipt and selected the correct POS sale?');">

                                        @csrf

                                        <div class="flex min-w-[280px] flex-col gap-2">

                                            <select name="sale_id"
                                                    required
                                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">

                                                <option value="">Select outstanding sale</option>

                                                @foreach($sales as $sale)
                                                    <option value="{{ $sale->id }}">
                                                        {{ $sale->sale_number }}
                                                        | KSh {{ number_format((float) $sale->balance_due, 2) }}
                                                    </option>
                                                @endforeach

                                            </select>

                                            <button type="submit"
                                                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-3 py-2 text-xs font-semibold text-white transition hover:bg-[#0b2785]">
                                                <i data-lucide="link" class="h-3.5 w-3.5"></i>
                                                Reconcile Payment
                                            </button>

                                        </div>
                                    </form>

                                @else
                                    <span class="text-xs text-slate-400">
                                        No outstanding sales available.
                                    </span>
                                @endif
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" class="px-5 py-14 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-slate-100">
                                    <i data-lucide="inbox" class="h-7 w-7 text-slate-400"></i>
                                </div>

                                <h3 class="mt-4 font-semibold text-slate-700">
                                    No Pending M-Pesa Transactions
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    @if($search || request('channel'))
                                        No transactions match your current search or filters.
                                    @else
                                        New direct Paybill and Till payments will appear here when received through the C2B callback.
                                    @endif
                                </p>

                                @if($search || request('channel'))
                                    <a href="{{ route('pos.mpesa-c2b.index') }}"
                                       class="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-[#1034A6] hover:underline">
                                        Clear filters
                                        <i data-lucide="arrow-right" class="h-4 w-4"></i>
                                    </a>
                                @endif
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($transactions->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $transactions->withQueryString()->links() }}
            </div>
        @endif

    </div>

    {{-- =========================================================
         RECONCILIATION GUIDANCE
    ========================================================== --}}
    <div class="rounded-xl border border-blue-100 bg-[#E9EEFF] p-5">
        <div class="flex items-start gap-3">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white">
                <i data-lucide="info" class="h-5 w-5 text-[#1034A6]"></i>
            </div>

            <div>
                <h3 class="text-sm font-semibold text-slate-800">
                    Reconciliation Guidelines
                </h3>

                <ul class="mt-2 space-y-1.5 text-sm text-slate-600">
                    <li class="flex items-start gap-2">
                        <i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-[#1034A6]"></i>
                        Verify the M-Pesa receipt number and amount before allocating a payment.
                    </li>
                    <li class="flex items-start gap-2">
                        <i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-[#1034A6]"></i>
                        Use the Paybill account reference to help identify the correct sale.
                    </li>
                    <li class="flex items-start gap-2">
                        <i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-[#1034A6]"></i>
                        Till payments without a sale reference must be manually verified.
                    </li>
                    <li class="flex items-start gap-2">
                        <i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-[#1034A6]"></i>
                        Payments exceeding the outstanding sale balance are rejected for manual review.
                    </li>
                    <li class="flex items-start gap-2">
                        <i data-lucide="shield-check" class="mt-0.5 h-4 w-4 shrink-0 text-[#1034A6]"></i>
                        Reconciled payments update the POS sale balance and accounting records.
                    </li>
                </ul>
            </div>
        </div>
    </div>

</div>
@endsection
