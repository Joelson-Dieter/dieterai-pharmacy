@extends('layouts.app')

@section('title', 'Supplier Payments')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Supplier Payments</h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage supplier payments, invoice allocations and payment records.
            </p>
        </div>

        @can('supplier-payments.create')
            <a href="{{ route('supplier-payments.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Record Payment
            </a>
        @endcan
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="flex items-start gap-3 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">
            <i data-lucide="check-circle" class="mt-0.5 h-5 w-5 shrink-0"></i>
            <p>{{ session('success') }}</p>
        </div>
    @endif

    @if(session('error'))
        <div class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <i data-lucide="alert-circle" class="mt-0.5 h-5 w-5 shrink-0"></i>
            <p>{{ session('error') }}</p>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <div class="flex items-center gap-2 font-semibold">
                <i data-lucide="alert-triangle" class="h-4 w-4"></i>
                Please review the following errors.
            </div>
            <ul class="mt-2 list-disc space-y-1 pl-6">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Payments</p>
                <i data-lucide="wallet" class="h-5 w-5 text-slate-400"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalPayments) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">All recorded payment transactions</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Draft Payments</p>
                <i data-lucide="file-edit" class="h-5 w-5 text-slate-400"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($draftPayments) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Payments awaiting posting</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Posted Payments</p>
                <i data-lucide="check-circle" class="h-5 w-5 text-green-500"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($postedPayments) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Confirmed supplier payments</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Voided Payments</p>
                <i data-lucide="ban" class="h-5 w-5 text-red-400"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($voidedPayments) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Reversed payment transactions</p>
        </div>

    </div>

    {{-- Financial Summary --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Posted Payments</p>
                <i data-lucide="banknote" class="h-5 w-5 text-slate-400"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                KSh {{ number_format((float) $totalPostedAmount, 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">
                Includes posted transactions across all payment methods
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Unallocated Posted Funds</p>
                <i data-lucide="circle-dollar-sign" class="h-5 w-5 text-slate-400"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                KSh {{ number_format((float) $totalUnallocated, 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">
                Posted funds not yet applied to supplier invoices
            </p>
        </div>

    </div>

    {{-- Filters --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-4">
            <h2 class="text-base font-semibold text-slate-800">Payment Register</h2>
            <p class="mt-1 text-sm text-slate-500">
                Search and filter supplier payment transactions.
            </p>
        </div>

        <form method="GET" action="{{ route('supplier-payments.index') }}"
              class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">

            <div class="xl:col-span-2">
                <label for="search" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Search
                </label>
                <input type="text"
                       name="search"
                       id="search"
                       value="{{ request('search') }}"
                       placeholder="Payment number, supplier, reference..."
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
            </div>

            <div>
                <label for="supplier_id" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Supplier
                </label>
                <select name="supplier_id"
                        id="supplier_id"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                    <option value="">All suppliers</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}"
                            @selected(request('supplier_id') == $supplier->id)>
                            {{ $supplier->name }} ({{ $supplier->code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Status
                </label>
                <select name="status"
                        id="status"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                    <option value="">All statuses</option>
                    <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                    <option value="posted" @selected(request('status') === 'posted')>Posted</option>
                    <option value="voided" @selected(request('status') === 'voided')>Voided</option>
                </select>
            </div>

            <div>
                <label for="payment_method" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Payment Method
                </label>
                <select name="payment_method"
                        id="payment_method"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                    <option value="">All methods</option>
                    <option value="cash" @selected(request('payment_method') === 'cash')>Cash</option>
                    <option value="bank_transfer" @selected(request('payment_method') === 'bank_transfer')>Bank Transfer</option>
                    <option value="cheque" @selected(request('payment_method') === 'cheque')>Cheque</option>
                    <option value="mpesa" @selected(request('payment_method') === 'mpesa')>M-Pesa</option>
                    <option value="card" @selected(request('payment_method') === 'card')>Card</option>
                    <option value="other" @selected(request('payment_method') === 'other')>Other</option>
                </select>
            </div>

            <div>
                <label for="date_from" class="mb-1.5 block text-sm font-medium text-slate-700">
                    From Date
                </label>
                <input type="date"
                       name="date_from"
                       id="date_from"
                       value="{{ request('date_from') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
            </div>

            <div>
                <label for="date_to" class="mb-1.5 block text-sm font-medium text-slate-700">
                    To Date
                </label>
                <input type="date"
                       name="date_to"
                       id="date_to"
                       value="{{ request('date_to') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
            </div>

            <div class="flex items-end gap-2 xl:col-span-2">
                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                    <i data-lucide="search" class="h-4 w-4"></i>
                    Apply Filters
                </button>

                <a href="{{ route('supplier-payments.index') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    Reset
                </a>
            </div>

        </form>
    </div>

    {{-- Payment Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col gap-2 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-800">Supplier Payment Records</h2>
                <p class="mt-1 text-sm text-slate-500">
                    A record of supplier payments and their invoice allocations.
                </p>
            </div>

            <span class="text-sm text-slate-500">
                {{ $payments->total() }} records found
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Payment Details</th>
                        <th class="px-5 py-4 font-semibold">Supplier</th>
                        <th class="px-5 py-4 font-semibold">Date</th>
                        <th class="px-5 py-4 font-semibold">Method</th>
                        <th class="px-5 py-4 text-right font-semibold">Amount</th>
                        <th class="px-5 py-4 text-right font-semibold">Allocated</th>
                        <th class="px-5 py-4 text-right font-semibold">Unallocated</th>
                        <th class="px-5 py-4 text-center font-semibold">Invoices</th>
                        <th class="px-5 py-4 text-center font-semibold">Status</th>
                        <th class="px-5 py-4 text-right font-semibold">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($payments as $payment)
                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-800">
                                    {{ $payment->payment_number }}
                                </div>
                                <div class="mt-1 text-xs text-slate-500">
                                    {{ $payment->payment_reference ?: 'No payment reference' }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <div class="font-medium text-slate-700">
                                    {{ $payment->supplier?->name ?? 'Supplier unavailable' }}
                                </div>
                                <div class="mt-1 text-xs text-slate-500">
                                    {{ $payment->supplier?->code ?? '—' }}
                                </div>
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                {{ $payment->payment_date?->format('d M Y') ?? '—' }}
                            </td>

                            <td class="px-5 py-4">
                                <span class="text-slate-700">
                                    {{ match($payment->payment_method) {
                                        'bank_transfer' => 'Bank Transfer',
                                        'mpesa' => 'M-Pesa',
                                        'cash' => 'Cash',
                                        'cheque' => 'Cheque',
                                        'card' => 'Card',
                                        default => 'Other',
                                    } }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-right font-semibold tabular-nums text-slate-800 whitespace-nowrap">
                                {{ $payment->currency }}
                                {{ number_format((float) $payment->amount, 2) }}
                            </td>

                            <td class="px-5 py-4 text-right tabular-nums text-slate-600 whitespace-nowrap">
                                {{ $payment->currency }}
                                {{ number_format((float) $payment->allocated_amount, 2) }}
                            </td>

                            <td class="px-5 py-4 text-right tabular-nums text-slate-600 whitespace-nowrap">
                                {{ $payment->currency }}
                                {{ number_format((float) $payment->unallocated_amount, 2) }}
                            </td>

                            <td class="px-5 py-4 text-center">
                                <span class="inline-flex min-w-8 items-center justify-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                    {{ $payment->allocations_count }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-center">
                                @if($payment->status === 'posted')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                        Posted
                                    </span>
                                @elseif($payment->status === 'voided')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                                        Voided
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                        Draft
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('supplier-payments.show', $payment) }}"
                                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 transition-colors hover:border-[#1034A6] hover:bg-blue-50 hover:text-[#1034A6]">
                                    <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                    View
                                </a>

                                @if($payment->isDraft() && auth()->user()->can('supplier-payments.update'))
                                    <a href="{{ route('supplier-payments.edit', $payment) }}"
                                       class="ml-1 inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                        Edit
                                    </a>
                                @endif
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-5 py-16 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-slate-100">
                                    <i data-lucide="wallet" class="h-7 w-7 text-slate-400"></i>
                                </div>

                                <h3 class="mt-4 text-base font-semibold text-slate-800">
                                    No supplier payments found
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    No payment records match your search or filters.
                                </p>

                                @can('supplier-payments.create')
                                    <a href="{{ route('supplier-payments.create') }}"
                                       class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#1034A6] hover:text-[#0b2785]">
                                        <i data-lucide="plus" class="h-4 w-4"></i>
                                        Record your first payment
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        @if($payments->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $payments->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
