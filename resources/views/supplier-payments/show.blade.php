@extends('layouts.app')

@section('title', 'Supplier Payment Details')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Supplier Payment Details</h1>
            <p class="mt-1 text-sm text-slate-500">
                Review payment {{ $payment->payment_number }} and its invoice allocations.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('supplier-payments.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back to Payments
            </a>

            @if($payment->status === 'draft' && auth()->user()->can('supplier-payments.update'))
                <a href="{{ route('supplier-payments.edit', $payment) }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                    <i data-lucide="pencil" class="h-4 w-4"></i>
                    Edit Draft
                </a>
            @endif
        </div>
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
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="font-semibold">Please correct the following errors.</p>
            <ul class="mt-2 list-disc space-y-1 pl-6">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Status --}}
    @php
        $statusStyles = [
            'draft' => 'bg-slate-100 text-slate-700',
            'posted' => 'bg-green-100 text-green-700',
            'voided' => 'bg-red-100 text-red-700',
        ];

        $statusLabels = [
            'draft' => 'Draft',
            'posted' => 'Posted',
            'voided' => 'Voided',
        ];

        $statusClass = $statusStyles[$payment->status] ?? 'bg-slate-100 text-slate-700';
        $statusLabel = $statusLabels[$payment->status] ?? ucfirst(str_replace('_', ' ', $payment->status));

        $currency = $payment->currency ?? 'KES';
        $amount = (float) ($payment->amount ?? 0);
        $allocated = (float) ($payment->allocated_amount ?? 0);
        $unallocated = (float) ($payment->unallocated_amount ?? max(0, $amount - $allocated));

        $methodLabels = [
            'cash' => 'Cash',
            'bank_transfer' => 'Bank Transfer',
            'cheque' => 'Cheque',
            'mpesa' => 'M-Pesa',
            'card' => 'Card',
            'other' => 'Other',
        ];
    @endphp

    <div class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm font-medium text-slate-500">Payment Status</p>
            <div class="mt-2 flex items-center gap-3">
                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
                    {{ $statusLabel }}
                </span>

                <span class="text-sm text-slate-500">
                    {{ $payment->payment_number }}
                </span>
            </div>
        </div>

        <div class="text-left sm:text-right">
            <p class="text-sm font-medium text-slate-500">Payment Amount</p>
            <p class="mt-1 text-2xl font-bold text-slate-800">
                {{ $currency }} {{ number_format($amount, 2) }}
            </p>
        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Payment Amount</p>
                <i data-lucide="wallet" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ $currency }} {{ number_format($amount, 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Total recorded payment</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Allocated Amount</p>
                <i data-lucide="file-check" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ $currency }} {{ number_format($allocated, 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Assigned to supplier invoices</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Unallocated Amount</p>
                <i data-lucide="circle-dollar-sign" class="h-5 w-5 text-amber-600"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ $currency }} {{ number_format($unallocated, 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Not assigned to an invoice</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Invoice Allocations</p>
                <i data-lucide="files" class="h-5 w-5 text-slate-500"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ $payment->allocations->count() }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Invoices linked to this payment</p>
        </div>

    </div>

    {{-- Payment and Supplier Information --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Payment Information</h2>
                <p class="mt-1 text-sm text-slate-500">Transaction details and references.</p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2">

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Payment Number</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">{{ $payment->payment_number }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Payment Date</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">
                        {{ $payment->payment_date?->format('d M Y') ?? '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Payment Method</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">
                        {{ $methodLabels[$payment->payment_method] ?? ucfirst(str_replace('_', ' ', $payment->payment_method ?? '—')) }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Currency</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">{{ $currency }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Exchange Rate</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">
                        {{ number_format((float) ($payment->exchange_rate ?? 1), 6) }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Payment Reference</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">
                        {{ $payment->payment_reference ?: '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Bank Name</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">{{ $payment->bank_name ?: '—' }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Bank Account Reference</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">
                        {{ $payment->bank_account_reference ?: '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Cheque Number</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">{{ $payment->cheque_number ?: '—' }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Cheque Date</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">
                        {{ $payment->cheque_date?->format('d M Y') ?? '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">M-Pesa Transaction Code</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">
                        {{ $payment->mpesa_transaction_code ?: '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Card Reference</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">
                        {{ $payment->card_reference ?: '—' }}
                    </p>
                </div>

            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Supplier Information</h2>
                <p class="mt-1 text-sm text-slate-500">Supplier receiving this payment.</p>
            </div>

            <div class="space-y-5 p-5">

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Supplier Name</p>
                    <p class="mt-1 text-lg font-semibold text-slate-800">
                        {{ $payment->supplier?->name ?? 'Supplier unavailable' }}
                    </p>
                    @if($payment->supplier?->code)
                        <p class="mt-1 text-xs text-slate-500">
                            {{ $payment->supplier->code }}
                        </p>
                    @endif
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Contact Person</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">
                            {{ $payment->supplier?->contact_person ?: '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Phone</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">
                            {{ $payment->supplier?->phone ?: '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Email</p>
                        <p class="mt-1 break-all text-sm font-medium text-slate-800">
                            {{ $payment->supplier?->email ?: '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">KRA PIN</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">
                            {{ $payment->supplier?->kra_pin ?: '—' }}
                        </p>
                    </div>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Address</p>
                    <p class="mt-1 text-sm font-medium text-slate-800">
                        {{ collect([
                            $payment->supplier?->physical_address,
                            $payment->supplier?->town,
                            $payment->supplier?->county,
                            $payment->supplier?->country,
                        ])->filter()->implode(', ') ?: '—' }}
                    </p>
                </div>

            </div>
        </div>

    </div>

    {{-- Invoice Allocations --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Invoice Allocations</h2>
            <p class="mt-1 text-sm text-slate-500">
                Supplier invoices settled or partially settled by this payment.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Supplier Invoice</th>
                        <th class="px-5 py-3 font-semibold">Invoice Date</th>
                        <th class="px-5 py-3 text-right font-semibold">Invoice Total</th>
                        <th class="px-5 py-3 text-right font-semibold">Previously Paid</th>
                        <th class="px-5 py-3 text-right font-semibold">Allocated Here</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse($payment->allocations as $allocation)
                        @php
                            $invoice = $allocation->supplierInvoice;
                        @endphp

                        <tr class="transition-colors hover:bg-slate-50">
                            <td class="px-5 py-4">
                                @if($invoice)
                                    <a href="{{ route('supplier-invoices.show', $invoice) }}"
                                       class="font-semibold text-[#1034A6] hover:underline">
                                        {{ $invoice->invoice_number }}
                                    </a>
                                    <p class="mt-1 text-xs text-slate-500">
                                        Supplier Ref: {{ $invoice->supplier_invoice_number }}
                                    </p>
                                @else
                                    <span class="font-medium text-slate-500">Invoice unavailable</span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $invoice?->invoice_date?->format('d M Y') ?? '—' }}
                            </td>

                            <td class="px-5 py-4 text-right font-medium text-slate-700">
                                {{ $invoice?->currency ?? $currency }}
                                {{ number_format((float) ($invoice?->grand_total ?? 0), 2) }}
                            </td>

                            <td class="px-5 py-4 text-right text-slate-600">
                                {{ $invoice?->currency ?? $currency }}
                                {{ number_format((float) ($invoice?->paid_amount ?? 0), 2) }}
                            </td>

                            <td class="px-5 py-4 text-right font-semibold text-slate-800">
                                {{ $currency }}
                                {{ number_format((float) $allocation->allocated_amount, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center">
                                <i data-lucide="file-x" class="mx-auto h-8 w-8 text-slate-300"></i>
                                <p class="mt-2 text-sm font-medium text-slate-600">No invoice allocations</p>
                                <p class="mt-1 text-xs text-slate-400">
                                    This payment has not been allocated to any supplier invoice.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>

                @if($payment->allocations->isNotEmpty())
                    <tfoot class="border-t border-slate-200 bg-slate-50">
                        <tr>
                            <td colspan="4" class="px-5 py-4 text-right text-sm font-semibold text-slate-700">
                                Total Allocated
                            </td>
                            <td class="px-5 py-4 text-right text-sm font-bold text-slate-800">
                                {{ $currency }} {{ number_format($allocated, 2) }}
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    {{-- Payment Summary --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Payment Summary</h2>
        </div>

        <div class="space-y-4 p-5">
            <div class="flex items-center justify-between gap-4 text-sm">
                <span class="text-slate-500">Total Payment Amount</span>
                <span class="font-semibold text-slate-800">
                    {{ $currency }} {{ number_format($amount, 2) }}
                </span>
            </div>

            <div class="flex items-center justify-between gap-4 text-sm">
                <span class="text-slate-500">Total Allocated</span>
                <span class="font-semibold text-slate-800">
                    {{ $currency }} {{ number_format($allocated, 2) }}
                </span>
            </div>

            <div class="flex items-center justify-between gap-4 border-t border-slate-200 pt-4">
                <span class="text-sm font-semibold text-slate-700">Unallocated Balance</span>
                <span class="text-lg font-bold text-slate-800">
                    {{ $currency }} {{ number_format($unallocated, 2) }}
                </span>
            </div>
        </div>
    </div>

    {{-- Notes --}}
    @if($payment->description || $payment->notes || $payment->internal_notes)
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Notes and Description</h2>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">
                @if($payment->description)
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Description</p>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">
                            {{ $payment->description }}
                        </p>
                    </div>
                @endif

                @if($payment->notes)
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Payment Notes</p>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">
                            {{ $payment->notes }}
                        </p>
                    </div>
                @endif

                @if($payment->internal_notes)
                    <div class="md:col-span-2">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Internal Notes</p>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">
                            {{ $payment->internal_notes }}
                        </p>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Workflow History --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Payment History</h2>
            <p class="mt-1 text-sm text-slate-500">Payment creation, posting and voiding information.</p>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 xl:grid-cols-3">

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Created</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $payment->created_at?->format('d M Y, H:i') ?? '—' }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    User ID: {{ $payment->created_by ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Last Updated</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $payment->updated_at?->format('d M Y, H:i') ?? '—' }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    User ID: {{ $payment->updated_by ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Posted At</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $payment->posted_at?->format('d M Y, H:i') ?? 'Not posted' }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    User ID: {{ $payment->posted_by ?? '—' }}
                </p>
            </div>

            @if($payment->status === 'voided')
                <div class="sm:col-span-2 xl:col-span-3">
                    <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                        <p class="text-sm font-semibold text-red-800">Payment Voided</p>
                        <p class="mt-1 text-sm text-red-700">
                            {{ $payment->void_reason ?: 'No void reason recorded.' }}
                        </p>
                        <p class="mt-2 text-xs text-red-600">
                            Voided at: {{ $payment->voided_at?->format('d M Y, H:i') ?? '—' }}
                            · User ID: {{ $payment->voided_by ?? '—' }}
                        </p>
                    </div>
                </div>
            @endif

        </div>
    </div>

    {{-- Payment Actions --}}
    @if($payment->status === 'draft' || $payment->status === 'posted')
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Payment Actions</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Available actions depend on the current payment status and your permissions.
                </p>
            </div>

            <div class="flex flex-col gap-4 p-5">

                @if($payment->status === 'draft' && auth()->user()->can('supplier-payments.post'))
                    <div class="flex flex-col gap-3 rounded-lg border border-green-200 bg-green-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm font-semibold text-green-800">Post this payment</p>
                            <p class="mt-1 text-xs leading-5 text-green-700">
                                Posting applies the invoice allocations and updates the outstanding invoice balances.
                                This action should be performed only after verifying the payment details.
                            </p>
                        </div>

                        <form method="POST"
                              action="{{ route('supplier-payments.post', $payment) }}"
                              onsubmit="return confirm('Are you sure you want to post this supplier payment? This will update the allocated invoice balances.');">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-green-800">
                                <i data-lucide="check-circle" class="h-4 w-4"></i>
                                Post Payment
                            </button>
                        </form>
                    </div>
                @endif

                @if($payment->status === 'posted' && auth()->user()->can('supplier-payments.void'))
                    <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm font-semibold text-red-800">Void this payment</p>
                                <p class="mt-1 text-xs leading-5 text-red-700">
                                    Voiding must reverse the allocations and restore the affected invoice balances.
                                    The payment record should remain available for audit purposes.
                                </p>
                            </div>
                        </div>

                        <form method="POST"
                              action="{{ route('supplier-payments.void', $payment) }}"
                              class="mt-4 space-y-3"
                              onsubmit="return confirm('Are you sure you want to void this posted payment and reverse its invoice allocations?');">
                            @csrf

                            <div>
                                <label for="void_reason" class="mb-1.5 block text-sm font-medium text-red-800">
                                    Reason for Voiding <span class="text-red-600">*</span>
                                </label>
                                <textarea name="void_reason" id="void_reason" rows="3" required
                                          maxlength="1000"
                                          placeholder="Explain why this payment must be voided..."
                                          class="w-full rounded-lg border border-red-200 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-200"></textarea>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit"
                                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-red-700 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-red-800">
                                    <i data-lucide="ban" class="h-4 w-4"></i>
                                    Void Payment
                                </button>
                            </div>
                        </form>
                    </div>
                @endif

                @if($payment->status === 'draft' && !auth()->user()->can('supplier-payments.post'))
                    <p class="text-sm text-slate-500">
                        You do not have permission to post this payment.
                    </p>
                @elseif($payment->status === 'posted' && !auth()->user()->can('supplier-payments.void'))
                    <p class="text-sm text-slate-500">
                        You do not have permission to void this payment.
                    </p>
                @endif

            </div>
        </div>
    @endif

</div>
@endsection
