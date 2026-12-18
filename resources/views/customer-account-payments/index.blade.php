@extends('layouts.app')

@section('title', 'Customer Account Payments')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Customer Account Payments</h1>
            <p class="mt-1 text-sm text-slate-500">
                Record and track payments received against outstanding customer credit sales.
            </p>
        </div>

        @can('pos.sales.create')
            <a href="{{ route('customer-account-payments.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Receive Customer Payment
            </a>
        @endcan
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            <div class="flex items-center gap-2">
                <i data-lucide="check-circle" class="h-4 w-4"></i>
                {{ session('success') }}
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <div class="flex items-center gap-2">
                <i data-lucide="alert-circle" class="h-4 w-4"></i>
                {{ session('error') }}
            </div>
        </div>
    @endif

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4">
            <p class="text-sm font-semibold text-red-800">Please correct the following errors:</p>
            <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-700">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        {{-- Total Payments --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Payments</p>
                <i data-lucide="receipt" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($statistics['total_payments'] ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Completed account payments</p>
        </div>

        {{-- Total Received --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Received</p>
                <i data-lucide="wallet" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                KSh {{ number_format((float) ($statistics['total_received'] ?? 0), 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Completed customer account repayments</p>
        </div>

        {{-- Cash Received --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Cash Received</p>
                <i data-lucide="banknote" class="h-5 w-5 text-emerald-600"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                KSh {{ number_format((float) ($statistics['cash_received'] ?? 0), 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Completed cash repayments</p>
        </div>

        {{-- M-Pesa Received --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">M-Pesa Received</p>
                <i data-lucide="smartphone" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                KSh {{ number_format((float) ($statistics['mpesa_received'] ?? 0), 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Completed M-Pesa repayments</p>
        </div>

    </div>

    {{-- Search and Filters --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <form method="GET" action="{{ route('customer-account-payments.index') }}">
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

                <div class="xl:col-span-2">
                    <label for="search" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Search Payments
                    </label>
                    <div class="relative">
                        <i data-lucide="search" class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="text"
                               name="search"
                               id="search"
                               value="{{ request('search') }}"
                               placeholder="Receipt no., customer, phone or reference..."
                               class="w-full rounded-lg border border-slate-300 py-2.5 pl-10 pr-3 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    </div>
                </div>

                <div>
                    <label for="method" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Payment Method
                    </label>
                    <select name="method"
                            id="method"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All Methods</option>
                        <option value="cash" @selected(request('method') === 'cash')>Cash</option>
                        <option value="mpesa" @selected(request('method') === 'mpesa')>M-Pesa</option>
                        <option value="card" @selected(request('method') === 'card')>Card</option>
                        <option value="bank_transfer" @selected(request('method') === 'bank_transfer')>Bank Transfer</option>
                        <option value="other" @selected(request('method') === 'other')>Other</option>
                    </select>
                </div>

                <div>
                    <label for="status" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Payment Status
                    </label>
                    <select name="status"
                            id="status"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All Statuses</option>
                        <option value="completed" @selected(request('status') === 'completed')>Completed</option>
                        <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                        <option value="failed" @selected(request('status') === 'failed')>Failed</option>
                        <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                    </select>
                </div>

            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-slate-400">
                    Search by payment receipt, customer name, contact or transaction reference.
                </p>

                <div class="flex items-center gap-2">
                    <a href="{{ route('customer-account-payments.index') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                        Reset
                    </a>

                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                        <i data-lucide="filter" class="h-4 w-4"></i>
                        Apply Filters
                    </button>
                </div>
            </div>
        </form>
    </div>

    {{-- Payments Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-200 p-5">
            <div>
                <h2 class="text-base font-semibold text-slate-800">Customer Payment Register</h2>
                <p class="mt-1 text-sm text-slate-500">
                    View repayments and the customer credit balances they settle.
                </p>
            </div>

            <p class="text-sm text-slate-500">
                {{ $payments->total() }} records found
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Payment Receipt</th>
                        <th class="px-5 py-4 font-semibold">Customer</th>
                        <th class="px-5 py-4 font-semibold">Payment Date</th>
                        <th class="px-5 py-4 font-semibold">Method</th>
                        <th class="px-5 py-4 font-semibold">Reference</th>
                        <th class="px-5 py-4 text-right font-semibold">Amount</th>
                        <th class="px-5 py-4 font-semibold">Received By</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        <th class="px-5 py-4 text-right font-semibold">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($payments as $payment)

                        @php
                            $statusClasses = [
                                'completed' => 'bg-green-100 text-green-800',
                                'pending' => 'bg-amber-100 text-amber-800',
                                'failed' => 'bg-red-100 text-red-800',
                                'cancelled' => 'bg-slate-100 text-slate-700',
                            ];

                            $methodLabels = [
                                'cash' => 'Cash',
                                'mpesa' => 'M-Pesa',
                                'card' => 'Card',
                                'bank_transfer' => 'Bank Transfer',
                                'other' => 'Other',
                            ];

                            $statusClass = $statusClasses[$payment->payment_status] ?? 'bg-slate-100 text-slate-700';
                            $allocationCount = $payment->allocations_count ?? $payment->allocations->count();
                        @endphp

                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            <td class="px-5 py-4">
                                <a href="{{ route('customer-account-payments.show', $payment) }}"
                                   class="font-semibold text-[#1034A6] hover:underline">
                                    {{ $payment->payment_number }}
                                </a>

                                <p class="mt-1 text-xs text-slate-400">
                                    {{ $allocationCount }}
                                    {{ $allocationCount === 1 ? 'sale settled' : 'sales settled' }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">
                                    {{ $payment->customer?->full_name ?? 'Customer unavailable' }}
                                </p>

                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $payment->customer?->phone ?: 'No phone number' }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-700">
                                    {{ $payment->paid_at?->format('d M Y') ?? $payment->created_at?->format('d M Y') ?? '—' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ $payment->paid_at?->format('h:i A') ?? '' }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">
                                    {{ $methodLabels[$payment->payment_method] ?? ucfirst(str_replace('_', ' ', $payment->payment_method)) }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <span class="font-medium text-slate-700">
                                    {{ $payment->transaction_reference ?: $payment->provider_reference ?: $payment->payer_reference ?: '—' }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-right">
                                <span class="font-bold tabular-nums text-slate-800">
                                    KSh {{ number_format((float) $payment->amount, 2) }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-700">
                                    {{ $payment->receiver?->name ?? '—' }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClass }}">
                                    {{ ucfirst(str_replace('_', ' ', $payment->payment_status)) }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    @can('pos.sales.view')
                                        <a href="{{ route('customer-account-payments.show', $payment) }}"
                                           title="View payment receipt"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition-colors hover:border-[#1034A6] hover:bg-blue-50 hover:text-[#1034A6]">
                                            <i data-lucide="eye" class="h-4 w-4"></i>
                                            View
                                        </a>
                                    @endcan
                                </div>
                            </td>

                        </tr>

                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-14 text-center">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                                    <i data-lucide="wallet" class="h-6 w-6 text-slate-400"></i>
                                </div>

                                <h3 class="mt-3 text-sm font-semibold text-slate-800">
                                    No customer payments found
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    No account payments match your search or filter criteria.
                                </p>

                                @can('pos.sales.create')
                                    <a href="{{ route('customer-account-payments.create') }}"
                                       class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#1034A6] hover:underline">
                                        <i data-lucide="plus" class="h-4 w-4"></i>
                                        Receive a customer payment
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @endforelse

                </tbody>

            </table>
        </div>

        {{-- Pagination --}}
        @if($payments->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $payments->withQueryString()->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
