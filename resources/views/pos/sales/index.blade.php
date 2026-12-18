@extends('layouts.app')

@section('title', 'POS Sales')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">POS Sales</h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage pharmacy sales, payments, credit transactions and history.
            </p>
        </div>

        @can('pos.sales.create')
            <a href="{{ route('pos.sales.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                <i data-lucide="plus-circle" class="h-4 w-4"></i>
                New Sale
            </a>
        @endcan
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="flex items-center gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            <i data-lucide="check-circle" class="h-5 w-5 shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="flex items-center gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <i data-lucide="alert-circle" class="h-5 w-5 shrink-0"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">

        {{-- Total Sales --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Sales</p>
                <div class="rounded-lg bg-blue-50 p-2 text-[#1034A6]">
                    <i data-lucide="receipt" class="h-5 w-5"></i>
                </div>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ number_format((float) $totalSales) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Your recorded transactions</p>
        </div>

        {{-- Draft Sales --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Draft Sales</p>
                <div class="rounded-lg bg-amber-50 p-2 text-amber-600">
                    <i data-lucide="file-edit" class="h-5 w-5"></i>
                </div>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ number_format((float) $draftSales) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Awaiting checkout</p>
        </div>

        {{-- Completed Sales --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Completed Sales</p>
                <div class="rounded-lg bg-green-50 p-2 text-green-600">
                    <i data-lucide="check-circle" class="h-5 w-5"></i>
                </div>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ number_format((float) $completedSales) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Fully paid transactions</p>
        </div>

        {{-- Credit Sales --}}
        <div class="rounded-xl border border-red-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Credit Sales</p>
                <div class="rounded-lg bg-red-50 p-2 text-red-600">
                    <i data-lucide="credit-card" class="h-5 w-5"></i>
                </div>
            </div>
            <p class="mt-3 text-2xl font-bold text-red-700">
                {{ number_format((float) $creditSales) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Unpaid and partially paid sales</p>
        </div>

        {{-- Outstanding Credit --}}
        <div class="rounded-xl border border-orange-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Outstanding Credit</p>
                <div class="rounded-lg bg-orange-50 p-2 text-orange-600">
                    <i data-lucide="wallet" class="h-5 w-5"></i>
                </div>
            </div>
            <p class="mt-3 text-2xl font-bold text-orange-700">
                KSh {{ number_format((float) $outstandingCredit, 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Total amount customers still owe</p>
        </div>

        {{-- Today's Sales --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Today's Sales</p>
                <div class="rounded-lg bg-indigo-50 p-2 text-indigo-600">
                    <i data-lucide="banknote" class="h-5 w-5"></i>
                </div>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                KSh {{ number_format((float) $todaySales, 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Fully paid sales today</p>
        </div>

    </div>

    {{-- Sales History --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col gap-3 border-b border-slate-200 p-5 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-800">Sales History</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Review medicines sold, quantities, customers and payments.
                </p>
            </div>

            <form method="GET"
                  action="{{ route('pos.sales.index') }}"
                  class="flex flex-col gap-2 sm:flex-row">

                <div class="relative">
                    <i data-lucide="search"
                       class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Search sale, customer or medicine..."
                           class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-blue-100 sm:w-72">
                </div>

                <select name="status"
                        class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 outline-none focus:border-[#1034A6]">
                    <option value="">All statuses</option>
                    <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                    <option value="completed" @selected(request('status') === 'completed')>Completed</option>
                    <option value="credit" @selected(request('status') === 'credit')>Credit</option>
                    <option value="voided" @selected(request('status') === 'voided')>Voided</option>
                </select>

                <select name="payment_status"
                        class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 outline-none focus:border-[#1034A6]">
                    <option value="">All payments</option>
                    <option value="unpaid" @selected(request('payment_status') === 'unpaid')>Unpaid</option>
                    <option value="paid" @selected(request('payment_status') === 'paid')>Paid</option>
                    <option value="partially_paid" @selected(request('payment_status') === 'partially_paid')>Partially Paid</option>
                </select>

                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    Filter
                </button>

                @if(request()->hasAny(['search', 'status', 'payment_status']))
                    <a href="{{ route('pos.sales.index') }}"
                       class="inline-flex items-center justify-center rounded-lg px-3 py-2 text-sm font-medium text-slate-500 hover:bg-slate-100">
                        Clear
                    </a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1250px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Sale Details</th>
                        <th class="px-5 py-4 font-semibold">Medicines Sold</th>
                        <th class="px-5 py-4 font-semibold">Customer</th>
                        <th class="px-5 py-4 font-semibold">Cashier</th>
                        <th class="px-5 py-4 text-right font-semibold">Total</th>
                        <th class="px-5 py-4 text-right font-semibold">Paid</th>
                        <th class="px-5 py-4 text-center font-semibold">Sale Status</th>
                        <th class="px-5 py-4 text-center font-semibold">Payment</th>
                        <th class="px-5 py-4 text-right font-semibold">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($sales as $sale)

                        @php
                            // Support older records saved as completed with an outstanding balance.
                            $saleStatus = $sale->sale_status;

                            if (
                                $saleStatus === 'completed'
                                && (float) $sale->balance_due > 0
                            ) {
                                $saleStatus = 'credit';
                            }

                            $paymentStatus = $sale->payment_status;

                            $paymentLabel = match ($paymentStatus) {
                                'paid' => 'Paid',
                                'partially_paid' => 'Partially Paid',
                                'unpaid' => 'Unpaid',
                                default => ucfirst(str_replace('_', ' ', $paymentStatus ?? 'Unknown')),
                            };
                        @endphp

                        <tr class="align-top transition hover:bg-slate-50">

                            {{-- Sale Details --}}
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">
                                    {{ $sale->sale_number }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $sale->sold_at?->format('d M Y, h:i A') ?? $sale->created_at?->format('d M Y, h:i A') ?? '—' }}
                                </p>
                            </td>

                            {{-- Medicines Sold --}}
                            <td class="px-5 py-4">
                                @forelse($sale->items as $item)
                                    <div class="{{ !$loop->first ? 'mt-3 border-t border-slate-100 pt-3' : '' }}">
                                        <p class="font-semibold text-slate-800">
                                            {{ $item->medicine_name ?: $item->medicine?->name ?: 'Unknown Medicine' }}
                                        </p>
                                        <div class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs text-slate-500">
                                            <span>Qty: {{ rtrim(rtrim(number_format((float) $item->quantity, 3), '0'), '.') }}</span>
                                            <span>Unit: KSh {{ number_format((float) $item->unit_price, 2) }}</span>
                                            <span class="font-semibold text-slate-700">
                                                Line: KSh {{ number_format((float) $item->line_total, 2) }}
                                            </span>
                                        </div>
                                    </div>
                                @empty
                                    <span class="text-xs italic text-slate-400">
                                        No medicines recorded
                                    </span>
                                @endforelse
                            </td>

                            {{-- Customer --}}
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-700">
                                    {{ $sale->customer?->name ?? 'Walk-in Customer' }}
                                </p>

                                @if($saleStatus === 'credit' && !$sale->customer)
                                    <p class="mt-1 text-xs font-medium text-red-600">
                                        Customer required for credit follow-up
                                    </p>
                                @endif
                            </td>

                            {{-- Cashier --}}
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-700">
                                    {{ $sale->creator?->name ?? '—' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $sale->session?->register?->name ?? '—' }}
                                </p>
                            </td>

                            {{-- Total --}}
                            <td class="px-5 py-4 text-right font-semibold text-slate-800 whitespace-nowrap">
                                KSh {{ number_format((float) $sale->total_amount, 2) }}
                            </td>

                            {{-- Paid and Balance --}}
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <p class="font-medium text-slate-700">
                                    KSh {{ number_format((float) $sale->amount_paid, 2) }}
                                </p>

                                @if((float) $sale->balance_due > 0)
                                    <p class="mt-1 text-xs font-semibold text-red-600">
                                        Due: KSh {{ number_format((float) $sale->balance_due, 2) }}
                                    </p>
                                @endif
                            </td>

                            {{-- Sale Status --}}
                            <td class="px-5 py-4 text-center">
                                @if($saleStatus === 'completed')
                                    <span class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                        Completed
                                    </span>
                                @elseif($saleStatus === 'credit')
                                    <span class="inline-flex rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                        Credit
                                    </span>
                                @elseif($saleStatus === 'draft')
                                    <span class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">
                                        Draft
                                    </span>
                                @elseif($saleStatus === 'voided')
                                    <span class="inline-flex rounded-full bg-slate-200 px-3 py-1 text-xs font-semibold text-slate-700">
                                        Voided
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                        {{ ucfirst(str_replace('_', ' ', $saleStatus ?? 'Unknown')) }}
                                    </span>
                                @endif
                            </td>

                            {{-- Payment Status --}}
                            <td class="px-5 py-4 text-center">
                                @if($paymentStatus === 'paid')
                                    <span class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                        Paid
                                    </span>
                                @elseif($paymentStatus === 'partially_paid')
                                    <span class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">
                                        Partially Paid
                                    </span>
                                @elseif($paymentStatus === 'unpaid')
                                    <span class="inline-flex rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                        Unpaid
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                        {{ $paymentLabel }}
                                    </span>
                                @endif
                            </td>

                            {{-- Action --}}
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('pos.sales.show', $sale) }}"
                                   class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-[#1034A6] transition hover:border-[#1034A6] hover:bg-blue-50">
                                    View
                                    <i data-lucide="arrow-up-right" class="h-3.5 w-3.5"></i>
                                </a>
                            </td>

                        </tr>

                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-16 text-center">
                                <div class="mx-auto flex max-w-sm flex-col items-center">
                                    <div class="rounded-full bg-slate-100 p-4 text-slate-400">
                                        <i data-lucide="receipt-text" class="h-8 w-8"></i>
                                    </div>
                                    <h3 class="mt-4 text-sm font-semibold text-slate-800">
                                        No sales found
                                    </h3>
                                    <p class="mt-1 text-sm text-slate-500">
                                        Your POS transactions will appear here once you start recording sales.
                                    </p>
                                    @can('pos.sales.create')
                                        <a href="{{ route('pos.sales.create') }}"
                                           class="mt-4 inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                                            <i data-lucide="plus" class="h-4 w-4"></i>
                                            Start a Sale
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($sales->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $sales->withQueryString()->links() }}
            </div>
        @endif

    </div>
</div>
@endsection
