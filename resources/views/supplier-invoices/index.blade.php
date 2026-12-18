@extends('layouts.app')

@section('title', 'Supplier Invoices')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Supplier Invoices</h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage supplier invoices, approval workflows and outstanding liabilities.
            </p>
        </div>

        @can('supplier-invoices.create')
            <a href="{{ route('supplier-invoices.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Create Supplier Invoice
            </a>
        @endcan
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="flex items-start gap-3 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            <i data-lucide="check-circle" class="mt-0.5 h-5 w-5 shrink-0"></i>
            <p>{{ session('success') }}</p>
        </div>
    @endif

    @if(session('error'))
        <div class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <i data-lucide="alert-circle" class="mt-0.5 h-5 w-5 shrink-0"></i>
            <p>{{ session('error') }}</p>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <div class="flex items-center gap-2 font-semibold">
                <i data-lucide="alert-triangle" class="h-5 w-5"></i>
                Please correct the following errors.
            </div>
            <ul class="mt-2 list-inside list-disc space-y-1">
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
                <p class="text-sm font-medium text-slate-500">Total Invoices</p>
                <i data-lucide="file-text" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalInvoices ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">All recorded supplier invoices</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Draft Invoices</p>
                <i data-lucide="file-edit" class="h-5 w-5 text-slate-500"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($draftInvoices ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Invoices awaiting submission</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Pending Approval</p>
                <i data-lucide="clock-3" class="h-5 w-5 text-amber-500"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($pendingApprovalInvoices ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Submitted invoices awaiting review</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Overdue Invoices</p>
                <i data-lucide="alert-circle" class="h-5 w-5 text-red-500"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($overdueInvoices ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Approved invoices past their due date</p>
        </div>

    </div>

    {{-- Outstanding Balance --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">Total Outstanding Supplier Balance</p>
                <p class="mt-2 text-2xl font-bold text-slate-800">
                    KSh {{ number_format((float) ($outstandingBalance ?? 0), 2) }}
                </p>
                <p class="mt-1 text-xs text-slate-400">
                    Outstanding balances on approved supplier invoices
                </p>
            </div>
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50">
                <i data-lucide="wallet" class="h-6 w-6 text-[#1034A6]"></i>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <div class="flex items-center gap-2">
                <i data-lucide="filter" class="h-5 w-5 text-slate-500"></i>
                <h2 class="text-base font-semibold text-slate-800">Search & Filters</h2>
            </div>
            <p class="mt-1 text-sm text-slate-500">
                Find supplier invoices using invoice details, supplier or payment status.
            </p>
        </div>

        <form method="GET" action="{{ route('supplier-invoices.index') }}" class="p-5">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">

                <div class="xl:col-span-2">
                    <label for="search" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Search
                    </label>
                    <div class="relative">
                        <i data-lucide="search" class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input
                            type="text"
                            name="search"
                            id="search"
                            value="{{ request('search') }}"
                            placeholder="Invoice number, supplier invoice or supplier..."
                            class="w-full rounded-lg border border-slate-300 py-2.5 pl-10 pr-3 text-sm text-slate-700 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10"
                        >
                    </div>
                </div>

                <div>
                    <label for="supplier_id" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Supplier
                    </label>
                    <select
                        name="supplier_id"
                        id="supplier_id"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10"
                    >
                        <option value="">All Suppliers</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}"
                                @selected((string) request('supplier_id') === (string) $supplier->id)>
                                {{ $supplier->name }} ({{ $supplier->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Invoice Status
                    </label>
                    <select
                        name="status"
                        id="status"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10"
                    >
                        <option value="">All Statuses</option>
                        @foreach([
                            'draft' => 'Draft',
                            'submitted' => 'Pending Approval',
                            'approved' => 'Approved',
                            'rejected' => 'Rejected',
                            'cancelled' => 'Cancelled',
                        ] as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="payment_status" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Payment Status
                    </label>
                    <select
                        name="payment_status"
                        id="payment_status"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10"
                    >
                        <option value="">All Payment Statuses</option>
                        @foreach([
                            'unpaid' => 'Unpaid',
                            'partially_paid' => 'Partially Paid',
                            'paid' => 'Paid',
                        ] as $value => $label)
                            <option value="{{ $value }}" @selected(request('payment_status') === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="date_from" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Invoice Date From
                    </label>
                    <input
                        type="date"
                        name="date_from"
                        id="date_from"
                        value="{{ request('date_from') }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10"
                    >
                </div>

                <div>
                    <label for="date_to" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Invoice Date To
                    </label>
                    <input
                        type="date"
                        name="date_to"
                        id="date_to"
                        value="{{ request('date_to') }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10"
                    >
                </div>

            </div>

            <div class="mt-5 flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-slate-400">
                    Use the filters to narrow down your supplier invoice records.
                </p>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('supplier-invoices.index') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                        Reset
                    </a>

                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                        <i data-lucide="search" class="h-4 w-4"></i>
                        Apply Filters
                    </button>
                </div>
            </div>
        </form>
    </div>

    {{-- Invoice Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col gap-2 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-800">Supplier Invoice Register</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Review supplier invoices, approval status and outstanding balances.
                </p>
            </div>

            <span class="text-sm font-medium text-slate-500">
                {{ $invoices->total() }} records found
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1200px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Invoice Details</th>
                        <th class="px-5 py-4 font-semibold">Supplier</th>
                        <th class="px-5 py-4 font-semibold">Invoice Date</th>
                        <th class="px-5 py-4 font-semibold">Due Date</th>
                        <th class="px-5 py-4 text-right font-semibold">Invoice Total</th>
                        <th class="px-5 py-4 text-right font-semibold">Paid</th>
                        <th class="px-5 py-4 text-right font-semibold">Balance Due</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        <th class="px-5 py-4 text-right font-semibold">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($invoices as $invoice)

                        @php
                            $statusStyles = [
                                'draft' => 'bg-slate-100 text-slate-700',
                                'submitted' => 'bg-amber-100 text-amber-700',
                                'approved' => 'bg-green-100 text-green-700',
                                'rejected' => 'bg-red-100 text-red-700',
                                'cancelled' => 'bg-slate-200 text-slate-600',
                            ];

                            $paymentStyles = [
                                'unpaid' => 'bg-red-50 text-red-700',
                                'partially_paid' => 'bg-amber-50 text-amber-700',
                                'paid' => 'bg-green-50 text-green-700',
                            ];

                            $status = $invoice->status ?? 'draft';
                            $paymentStatus = $invoice->payment_status ?? 'unpaid';
                        @endphp

                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-800">
                                    {{ $invoice->invoice_number }}
                                </div>
                                <div class="mt-1 text-xs text-slate-500">
                                    Supplier Ref: {{ $invoice->supplier_invoice_number }}
                                </div>
                                <div class="mt-1 text-xs text-slate-400">
                                    {{ $invoice->items_count ?? $invoice->items->count() }} line item(s)
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <div class="font-medium text-slate-700">
                                    {{ $invoice->supplier?->name ?? 'Supplier unavailable' }}
                                </div>
                                <div class="mt-1 text-xs text-slate-400">
                                    {{ $invoice->supplier?->code ?? '—' }}
                                </div>
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                {{ $invoice->invoice_date?->format('d M Y') ?? '—' }}
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap">
                                @if($invoice->due_date)
                                    <span class="{{ $invoice->isOverdue() ? 'font-semibold text-red-600' : 'text-slate-600' }}">
                                        {{ $invoice->due_date->format('d M Y') }}
                                    </span>
                                    @if($invoice->isOverdue())
                                        <div class="mt-1 text-xs font-medium text-red-500">Overdue</div>
                                    @endif
                                @else
                                    <span class="text-slate-400">Not specified</span>
                                @endif
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap text-right font-medium text-slate-700">
                                {{ $invoice->currency ?? 'KES' }}
                                {{ number_format((float) $invoice->grand_total, 2) }}
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap text-right text-slate-600">
                                {{ $invoice->currency ?? 'KES' }}
                                {{ number_format((float) $invoice->paid_amount, 2) }}
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap text-right font-semibold {{ (float) $invoice->balance_due > 0 ? 'text-red-600' : 'text-green-600' }}">
                                {{ $invoice->currency ?? 'KES' }}
                                {{ number_format((float) $invoice->balance_due, 2) }}
                            </td>

                            <td class="px-5 py-4">
                                <div>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusStyles[$status] ?? 'bg-slate-100 text-slate-600' }}">
                                        {{ $invoice->status_label ?? str($status)->replace('_', ' ')->title() }}
                                    </span>
                                </div>

                                <div class="mt-2">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium {{ $paymentStyles[$paymentStatus] ?? 'bg-slate-100 text-slate-600' }}">
                                        {{ $invoice->payment_status_label ?? str($paymentStatus)->replace('_', ' ')->title() }}
                                    </span>
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">

                                    @can('supplier-invoices.view')
                                        <a href="{{ route('supplier-invoices.show', $invoice) }}"
                                           title="View invoice"
                                           class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-[#1034A6] hover:bg-blue-50 hover:text-[#1034A6]">
                                            <i data-lucide="eye" class="h-4 w-4"></i>
                                        </a>
                                    @endcan

                                    @if($invoice->status === 'draft')
                                        @can('supplier-invoices.update')
                                            <a href="{{ route('supplier-invoices.edit', $invoice) }}"
                                               title="Edit invoice"
                                               class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-amber-400 hover:bg-amber-50 hover:text-amber-700">
                                                <i data-lucide="pencil" class="h-4 w-4"></i>
                                            </a>
                                        @endcan
                                    @endif

                                </div>
                            </td>

                        </tr>

                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-14 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-slate-100">
                                    <i data-lucide="file-search" class="h-7 w-7 text-slate-400"></i>
                                </div>

                                <h3 class="mt-4 text-sm font-semibold text-slate-800">
                                    No supplier invoices found
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    No invoices match your current search or filters.
                                </p>

                                @can('supplier-invoices.create')
                                    <a href="{{ route('supplier-invoices.create') }}"
                                       class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#1034A6] hover:text-[#0b2785]">
                                        <i data-lucide="plus" class="h-4 w-4"></i>
                                        Create your first supplier invoice
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($invoices->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $invoices->withQueryString()->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
