@extends('layouts.app')

@section('title', 'Supplier Invoice Details')

@section('content')
@php
    $statusStyles = [
        'draft' => 'bg-slate-100 text-slate-700',
        'submitted' => 'bg-amber-100 text-amber-800',
        'approved' => 'bg-green-100 text-green-800',
        'rejected' => 'bg-red-100 text-red-800',
        'cancelled' => 'bg-red-100 text-red-800',
    ];

    $paymentStyles = [
        'unpaid' => 'bg-slate-100 text-slate-700',
        'partially_paid' => 'bg-amber-100 text-amber-800',
        'paid' => 'bg-green-100 text-green-800',
    ];

    $statusClass = $statusStyles[$invoice->status] ?? 'bg-slate-100 text-slate-700';
    $paymentClass = $paymentStyles[$invoice->payment_status] ?? 'bg-slate-100 text-slate-700';

    $currency = $invoice->currency ?? 'KES';

    $money = function ($amount) use ($currency) {
        return $currency . ' ' . number_format((float) $amount, 2);
    };
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-800">Supplier Invoice</h1>

                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
                    {{ ucfirst(str_replace('_', ' ', $invoice->status)) }}
                </span>

                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $paymentClass }}">
                    {{ ucfirst(str_replace('_', ' ', $invoice->payment_status)) }}
                </span>
            </div>

            <p class="mt-1 text-sm text-slate-500">
                Invoice {{ $invoice->invoice_number }} · Supplier document
                {{ $invoice->supplier_invoice_number }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('supplier-invoices.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back
            </a>

            @if($invoice->status === 'draft' && auth()->user()->can('supplier-invoices.update'))
                <a href="{{ route('supplier-invoices.edit', $invoice) }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                    <i data-lucide="pencil" class="h-4 w-4"></i>
                    Edit Invoice
                </a>
            @endif
        </div>
    </div>

    {{-- Flash messages --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4">
            <div class="font-semibold text-red-800">Please correct the following errors.</div>
            <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-700">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Financial summary --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Invoice Total</p>
                <i data-lucide="receipt" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ $money($invoice->grand_total) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Total invoice value</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Amount Paid</p>
                <i data-lucide="wallet" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ $money($invoice->paid_amount) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Payments recorded</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Balance Due</p>
                <i data-lucide="credit-card" class="h-5 w-5 text-amber-600"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ $money($invoice->balance_due) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Outstanding supplier liability</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Invoice Items</p>
                <i data-lucide="package" class="h-5 w-5 text-slate-500"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ $invoice->items->count() }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Recorded invoice lines</p>
        </div>
    </div>

    {{-- Invoice and supplier details --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Invoice Information</h2>
                <p class="mt-1 text-sm text-slate-500">Supplier invoice references and dates.</p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Internal Invoice Number</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">{{ $invoice->invoice_number }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Supplier Invoice Number</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">{{ $invoice->supplier_invoice_number }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Supplier Reference</p>
                    <p class="mt-1 text-sm text-slate-700">{{ $invoice->supplier_reference ?: '—' }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Currency</p>
                    <p class="mt-1 text-sm text-slate-700">
                        {{ $invoice->currency }}
                        <span class="text-slate-400">· Rate {{ number_format((float) $invoice->exchange_rate, 6) }}</span>
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Invoice Date</p>
                    <p class="mt-1 text-sm text-slate-700">{{ $invoice->invoice_date?->format('d M Y') ?? '—' }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Due Date</p>
                    <p class="mt-1 text-sm text-slate-700">
                        {{ $invoice->due_date?->format('d M Y') ?? 'Not specified' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Created On</p>
                    <p class="mt-1 text-sm text-slate-700">{{ $invoice->created_at?->format('d M Y, H:i') ?? '—' }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Created By</p>
                    <p class="mt-1 text-sm text-slate-700">{{ $invoice->creator?->name ?? '—' }}</p>
                </div>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Supplier Information</h2>
                <p class="mt-1 text-sm text-slate-500">Supplier associated with this invoice.</p>
            </div>

            <div class="space-y-5 p-5">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Supplier Name</p>
                    <p class="mt-1 text-lg font-semibold text-slate-800">
                        {{ $invoice->supplier?->name ?? 'Supplier unavailable' }}
                    </p>
                    @if($invoice->supplier?->code)
                        <p class="mt-1 text-xs text-slate-500">{{ $invoice->supplier->code }}</p>
                    @endif
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Contact Person</p>
                        <p class="mt-1 text-sm text-slate-700">{{ $invoice->supplier?->contact_person ?: '—' }}</p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Phone</p>
                        <p class="mt-1 text-sm text-slate-700">{{ $invoice->supplier?->phone ?: '—' }}</p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Email</p>
                        <p class="mt-1 break-all text-sm text-slate-700">{{ $invoice->supplier?->email ?: '—' }}</p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">KRA PIN</p>
                        <p class="mt-1 text-sm text-slate-700">{{ $invoice->supplier?->kra_pin ?: '—' }}</p>
                    </div>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Supplier Address</p>
                    <p class="mt-1 text-sm text-slate-700">
                        {{ $invoice->supplier?->physical_address ?: '—' }}
                    </p>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ collect([
                            $invoice->supplier?->town,
                            $invoice->supplier?->county,
                            $invoice->supplier?->country,
                        ])->filter()->implode(', ') }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Goods Received Note --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <div class="flex items-center gap-2">
                <i data-lucide="package-check" class="h-5 w-5 text-[#1034A6]"></i>
                <h2 class="text-base font-semibold text-slate-800">Goods Received Note Verification</h2>
            </div>
            <p class="mt-1 text-sm text-slate-500">
                Optional reference linking this financial invoice to a physical stock receipt.
            </p>
        </div>

        <div class="p-5">
            @if($invoice->stockReceipt)
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">GRN Number</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">
                            {{ $invoice->stockReceipt->receipt_number }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">GRN Date</p>
                        <p class="mt-1 text-sm text-slate-700">
                            {{ $invoice->stockReceipt->received_at?->format('d M Y') ?? '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">GRN Status</p>
                        <p class="mt-1 text-sm font-semibold text-green-700">
                            {{ ucfirst($invoice->stockReceipt->status) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">GRN Total</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">
                            {{ $money($invoice->stockReceipt->total_amount) }}
                        </p>
                    </div>
                </div>
            @else
                <div class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-5 text-center">
                    <i data-lucide="file-question" class="mx-auto h-8 w-8 text-slate-400"></i>
                    <p class="mt-2 text-sm font-medium text-slate-700">No Goods Received Note linked</p>
                    <p class="mt-1 text-xs text-slate-500">
                        This invoice has no GRN verification reference.
                    </p>
                </div>
            @endif

            <p class="mt-4 text-xs text-slate-500">
                Important: This is a verification reference only. Supplier invoices do not create batches,
                increase stock or modify Goods Received Note quantities.
            </p>
        </div>
    </div>

    {{-- Invoice items --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Invoice Item Breakdown</h2>
            <p class="mt-1 text-sm text-slate-500">
                Medicines, charges and expenses recorded on the supplier's invoice.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">#</th>
                        <th class="px-5 py-3">Item</th>
                        <th class="px-5 py-3">Type</th>
                        <th class="px-5 py-3">Quantity</th>
                        <th class="px-5 py-3">Unit Price</th>
                        <th class="px-5 py-3">Subtotal</th>
                        <th class="px-5 py-3">Discount</th>
                        <th class="px-5 py-3">Tax</th>
                        <th class="px-5 py-3 text-right">Line Total</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse($invoice->items as $item)
                        <tr class="transition-colors duration-150 hover:bg-slate-50">
                            <td class="px-5 py-4 text-slate-500">{{ $loop->iteration }}</td>

                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">{{ $item->item_name }}</p>

                                @if($item->medicine_code)
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $item->medicine_code }}
                                    </p>
                                @endif

                                @if($item->strength)
                                    <p class="mt-1 text-xs text-slate-500">{{ $item->strength }}</p>
                                @endif

                                @if($item->description)
                                    <p class="mt-1 text-xs text-slate-400">{{ $item->description }}</p>
                                @endif

                                @if($item->supplier_item_reference)
                                    <p class="mt-1 text-xs text-slate-400">
                                        Supplier Ref: {{ $item->supplier_item_reference }}
                                    </p>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium capitalize text-slate-700">
                                    {{ $item->item_type }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-slate-700">
                                {{ number_format((float) $item->quantity, 3) }}
                                {{ $item->unit }}
                            </td>

                            <td class="px-5 py-4 text-slate-700">
                                {{ $money($item->unit_price) }}
                            </td>

                            <td class="px-5 py-4 text-slate-700">
                                {{ $money($item->line_subtotal) }}
                            </td>

                            <td class="px-5 py-4 text-slate-700">
                                {{ $money($item->discount_amount) }}
                                @if((float) $item->discount_percentage > 0)
                                    <span class="block text-xs text-slate-400">
                                        {{ number_format((float) $item->discount_percentage, 2) }}%
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-slate-700">
                                {{ $money($item->tax_amount) }}
                                @if((float) $item->tax_rate > 0)
                                    <span class="block text-xs text-slate-400">
                                        {{ $item->tax_name ?: 'Tax' }}
                                        {{ number_format((float) $item->tax_rate, 2) }}%
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-right font-semibold text-slate-800">
                                {{ $money($item->line_total) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-12 text-center text-sm text-slate-500">
                                No invoice items have been recorded.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Financial breakdown --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Notes and Description</h2>
            </div>

            <div class="space-y-5 p-5">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Description</p>
                    <p class="mt-2 whitespace-pre-line text-sm text-slate-700">
                        {{ $invoice->description ?: 'No description provided.' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Notes</p>
                    <p class="mt-2 whitespace-pre-line text-sm text-slate-700">
                        {{ $invoice->notes ?: 'No notes provided.' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Internal Notes</p>
                    <p class="mt-2 whitespace-pre-line text-sm text-slate-700">
                        {{ $invoice->internal_notes ?: 'No internal notes.' }}
                    </p>
                </div>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Financial Summary</h2>
            </div>

            <div class="space-y-4 p-5">
                <div class="flex items-center justify-between gap-4 text-sm">
                    <span class="text-slate-500">Subtotal</span>
                    <span class="font-medium text-slate-800">{{ $money($invoice->subtotal) }}</span>
                </div>

                <div class="flex items-center justify-between gap-4 text-sm">
                    <span class="text-slate-500">Discount</span>
                    <span class="font-medium text-slate-800">− {{ $money($invoice->discount_amount) }}</span>
                </div>

                <div class="flex items-center justify-between gap-4 text-sm">
                    <span class="text-slate-500">Tax</span>
                    <span class="font-medium text-slate-800">{{ $money($invoice->tax_amount) }}</span>
                </div>

                <div class="flex items-center justify-between gap-4 text-sm">
                    <span class="text-slate-500">Shipping Cost</span>
                    <span class="font-medium text-slate-800">{{ $money($invoice->shipping_cost) }}</span>
                </div>

                <div class="flex items-center justify-between gap-4 text-sm">
                    <span class="text-slate-500">Other Charges</span>
                    <span class="font-medium text-slate-800">{{ $money($invoice->other_charges) }}</span>
                </div>

                <div class="border-t border-slate-200 pt-4">
                    <div class="flex items-center justify-between gap-4">
                        <span class="font-semibold text-slate-800">Grand Total</span>
                        <span class="text-xl font-bold text-[#1034A6]">
                            {{ $money($invoice->grand_total) }}
                        </span>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-4 text-sm">
                    <span class="text-slate-500">Amount Paid</span>
                    <span class="font-semibold text-green-700">{{ $money($invoice->paid_amount) }}</span>
                </div>

                <div class="flex items-center justify-between gap-4 rounded-lg bg-amber-50 px-4 py-3">
                    <span class="font-semibold text-amber-800">Balance Due</span>
                    <span class="text-lg font-bold text-amber-800">
                        {{ $money($invoice->balance_due) }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- Approval and workflow history --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Approval and Workflow History</h2>
            <p class="mt-1 text-sm text-slate-500">
                Review the actions recorded against this supplier invoice.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Submitted By</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $invoice->submitter?->name ?? '—' }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $invoice->submitted_at?->format('d M Y, H:i') ?? 'Not submitted' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Approved By</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $invoice->approver?->name ?? '—' }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $invoice->approved_at?->format('d M Y, H:i') ?? 'Not approved' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Rejected By</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $invoice->rejecter?->name ?? '—' }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $invoice->rejected_at?->format('d M Y, H:i') ?? 'Not rejected' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Cancelled By</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $invoice->canceller?->name ?? '—' }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $invoice->cancelled_at?->format('d M Y, H:i') ?? 'Not cancelled' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Last Updated By</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $invoice->updater?->name ?? '—' }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $invoice->updated_at?->format('d M Y, H:i') ?? '—' }}
                </p>
            </div>
        </div>

        @if($invoice->approval_notes)
            <div class="border-t border-slate-200 p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Approval Notes</p>
                <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $invoice->approval_notes }}</p>
            </div>
        @endif

        @if($invoice->rejection_reason)
            <div class="border-t border-slate-200 p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-red-500">Rejection Reason</p>
                <p class="mt-2 whitespace-pre-line text-sm text-red-700">{{ $invoice->rejection_reason }}</p>
            </div>
        @endif

        @if($invoice->cancellation_reason)
            <div class="border-t border-slate-200 p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-red-500">Cancellation Reason</p>
                <p class="mt-2 whitespace-pre-line text-sm text-red-700">{{ $invoice->cancellation_reason }}</p>
            </div>
        @endif
    </div>

    {{-- Workflow actions --}}
    @if(
        ($invoice->status === 'draft' && (
            auth()->user()->can('supplier-invoices.submit') ||
            auth()->user()->can('supplier-invoices.cancel')
        )) ||
        ($invoice->status === 'submitted' && (
            auth()->user()->can('supplier-invoices.approve') ||
            auth()->user()->can('supplier-invoices.reject') ||
            auth()->user()->can('supplier-invoices.cancel')
        ))
    )
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Invoice Actions</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Available actions depend on your permissions and the invoice status.
                </p>
            </div>

            <div class="flex flex-wrap gap-3 p-5">

                @if($invoice->status === 'draft' && auth()->user()->can('supplier-invoices.submit'))
                    <form method="POST"
                          action="{{ route('supplier-invoices.submit', $invoice) }}"
                          onsubmit="return confirm('Submit this supplier invoice for approval?');">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                            <i data-lucide="send" class="h-4 w-4"></i>
                            Submit for Approval
                        </button>
                    </form>
                @endif

                @if($invoice->status === 'submitted' && auth()->user()->can('supplier-invoices.approve'))
                    <form method="POST"
                          action="{{ route('supplier-invoices.approve', $invoice) }}"
                          onsubmit="return confirm('Approve this supplier invoice?');">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-green-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-green-700">
                            <i data-lucide="check-circle" class="h-4 w-4"></i>
                            Approve Invoice
                        </button>
                    </form>
                @endif

                @if($invoice->status === 'submitted' && auth()->user()->can('supplier-invoices.reject'))
                    <button type="button" id="showRejectForm"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-red-300 bg-white px-5 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-50">
                        <i data-lucide="x-circle" class="h-4 w-4"></i>
                        Reject Invoice
                    </button>
                @endif

                @if(in_array($invoice->status, ['draft', 'submitted'], true) && auth()->user()->can('supplier-invoices.cancel'))
                    <button type="button" id="showCancelForm"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        <i data-lucide="ban" class="h-4 w-4"></i>
                        Cancel Invoice
                    </button>
                @endif
            </div>

            {{-- Reject form --}}
            @if($invoice->status === 'submitted' && auth()->user()->can('supplier-invoices.reject'))
                <div id="rejectForm" class="hidden border-t border-slate-200 bg-slate-50 p-5">
                    <form method="POST" action="{{ route('supplier-invoices.reject', $invoice) }}"
                          class="max-w-xl space-y-3">
                        @csrf

                        <label class="block text-sm font-semibold text-slate-700">
                            Reason for Rejection <span class="text-red-500">*</span>
                        </label>

                        <textarea name="rejection_reason" rows="3" required
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20"
                                  placeholder="Explain why this invoice is being rejected..."></textarea>

                        <div class="flex gap-2">
                            <button type="submit"
                                    class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-red-700">
                                Confirm Rejection
                            </button>

                            <button type="button" data-close-form="rejectForm"
                                    class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-100">
                                Close
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- Cancel form --}}
            @if(in_array($invoice->status, ['draft', 'submitted'], true) && auth()->user()->can('supplier-invoices.cancel'))
                <div id="cancelForm" class="hidden border-t border-slate-200 bg-slate-50 p-5">
                    <form method="POST" action="{{ route('supplier-invoices.cancel', $invoice) }}"
                          class="max-w-xl space-y-3">
                        @csrf

                        <label class="block text-sm font-semibold text-slate-700">
                            Cancellation Reason <span class="text-red-500">*</span>
                        </label>

                        <textarea name="cancellation_reason" rows="3" required
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20"
                                  placeholder="Explain why this invoice is being cancelled..."></textarea>

                        <div class="flex gap-2">
                            <button type="submit"
                                    class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-red-700">
                                Confirm Cancellation
                            </button>

                            <button type="button" data-close-form="cancelForm"
                                    class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-100">
                                Close
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    @endif

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const rejectButton = document.getElementById('showRejectForm');
    const cancelButton = document.getElementById('showCancelForm');

    if (rejectButton) {
        rejectButton.addEventListener('click', function () {
            document.getElementById('rejectForm')?.classList.toggle('hidden');
        });
    }

    if (cancelButton) {
        cancelButton.addEventListener('click', function () {
            document.getElementById('cancelForm')?.classList.toggle('hidden');
        });
    }

    document.querySelectorAll('[data-close-form]').forEach(function (button) {
        button.addEventListener('click', function () {
            document.getElementById(this.dataset.closeForm)?.classList.add('hidden');
        });
    });

    if (window.lucide) {
        window.lucide.createIcons();
    }
});
</script>
@endsection
