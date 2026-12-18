@extends('layouts.app')

@section('title', 'Stock Receipt Details')

@section('content')

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-800">
                    Stock Receipt Details
                </h1>

                @if($stockReceipt->status === 'confirmed')
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-green-600"></span>
                        Confirmed
                    </span>
                @elseif($stockReceipt->status === 'draft')
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        Draft
                    </span>
                @elseif($stockReceipt->status === 'cancelled')
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-red-600"></span>
                        Cancelled
                    </span>
                @else
                    <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                        {{ ucfirst(str_replace('_', ' ', $stockReceipt->status)) }}
                    </span>
                @endif
            </div>

            <p class="mt-1 text-sm text-slate-500">
                Review goods received note {{ $stockReceipt->receipt_number }} and its inventory batch records.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('stock-receipts.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back
            </a>

            @if($stockReceipt->status === 'draft')
                @can('stock-receipts.update')
                    <a href="{{ route('stock-receipts.edit', $stockReceipt) }}"
                       class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                        <i data-lucide="pencil" class="h-4 w-4"></i>
                        Edit Receipt
                    </a>
                @endcan

                @can('stock-receipts.confirm')
                    <form method="POST"
                          action="{{ route('stock-receipts.confirm', $stockReceipt) }}"
                          onsubmit="return confirm('Confirm this stock receipt? This will update inventory quantities and create stock movement records.');">
                        @csrf
                        @method('PATCH')

                        <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                            <i data-lucide="check-circle" class="h-4 w-4"></i>
                            Confirm Receipt
                        </button>
                    </form>
                @endcan
            @endif
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            <div class="flex items-center gap-2">
                <i data-lucide="check-circle" class="h-5 w-5"></i>
                {{ session('success') }}
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <div class="flex items-center gap-2">
                <i data-lucide="alert-circle" class="h-5 w-5"></i>
                {{ session('error') }}
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <p class="font-semibold">Please review the following errors:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Medicine Items</p>
                <i data-lucide="package" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($stockReceipt->items->count()) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Distinct receipt lines</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Accepted Quantity</p>
                <i data-lucide="package-check" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format((float) $stockReceipt->items->sum(fn ($item) => $item->accepted_quantity), 3) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Units eligible for inventory</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Receipt Value</p>
                <i data-lucide="wallet" class="h-5 w-5 text-[#738BA5]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                KSh {{ number_format((float) $stockReceipt->total_amount, 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Total delivery value</p>
        </div>

    </div>

    {{-- Receipt Information --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">
                Receipt Information
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Goods received note and supplier documentation.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-6 p-5 md:grid-cols-2 lg:grid-cols-3">

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                    Receipt Number
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $stockReceipt->receipt_number }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                    Supplier
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $stockReceipt->supplier?->name ?? 'Not specified' }}
                </p>
                @if($stockReceipt->supplier?->code)
                    <p class="mt-1 text-xs text-slate-400">
                        {{ $stockReceipt->supplier->code }}
                    </p>
                @endif
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                    Received Date
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $stockReceipt->received_at?->format('d M Y') ?? '—' }}
                </p>
                <p class="mt-1 text-xs text-slate-400">
                    {{ $stockReceipt->received_at?->format('h:i A') ?? '' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                    Supplier Invoice Number
                </p>
                <p class="mt-1 text-sm font-medium text-slate-700">
                    {{ $stockReceipt->supplier_invoice_number ?: '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                    Purchase Order Number
                </p>
                <p class="mt-1 text-sm font-medium text-slate-700">
                    {{ $stockReceipt->purchase_order_number ?: '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                    Delivery Note Number
                </p>
                <p class="mt-1 text-sm font-medium text-slate-700">
                    {{ $stockReceipt->delivery_note_number ?: '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                    Received By
                </p>
                <p class="mt-1 text-sm font-medium text-slate-700">
                    {{ $stockReceipt->receiver?->name ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                    Created At
                </p>
                <p class="mt-1 text-sm font-medium text-slate-700">
                    {{ $stockReceipt->created_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                    Last Updated
                </p>
                <p class="mt-1 text-sm font-medium text-slate-700">
                    {{ $stockReceipt->updated_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>

            @if($stockReceipt->notes)
                <div class="md:col-span-2 lg:col-span-3">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                        Receipt Notes
                    </p>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">
                        {{ $stockReceipt->notes }}
                    </p>
                </div>
            @endif

        </div>
    </div>

    {{-- Received Medicine Batches --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">
                Received Medicine Batches
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Batch-level quantities, expiry information and pricing.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1200px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Medicine</th>
                        <th class="px-5 py-4 font-semibold">Batch Number</th>
                        <th class="px-5 py-4 font-semibold">Expiry Date</th>
                        <th class="px-5 py-4 text-right font-semibold">Received</th>
                        <th class="px-5 py-4 text-right font-semibold">Free</th>
                        <th class="px-5 py-4 text-right font-semibold">Rejected</th>
                        <th class="px-5 py-4 text-right font-semibold">Accepted</th>
                        <th class="px-5 py-4 text-right font-semibold">Purchase Price</th>
                        <th class="px-5 py-4 text-right font-semibold">Selling Price</th>
                        <th class="px-5 py-4 text-right font-semibold">Line Total</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($stockReceipt->items as $item)

                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">
                                    {{ $item->medicine?->name ?? 'Medicine unavailable' }}
                                </p>
                                @if($item->medicine?->code)
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ $item->medicine->code }}
                                    </p>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-700">
                                    {{ $item->batch_number }}
                                </p>
                                @if($item->inventoryBatch)
                                    <p class="mt-1 text-xs text-green-600">
                                        Batch #{{ $item->inventoryBatch->id }}
                                    </p>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $item->expiry_date?->format('d M Y') ?? '—' }}
                            </td>

                            <td class="px-5 py-4 text-right text-slate-700">
                                {{ number_format((float) $item->quantity_received, 3) }}
                            </td>

                            <td class="px-5 py-4 text-right text-slate-700">
                                {{ number_format((float) $item->quantity_free, 3) }}
                            </td>

                            <td class="px-5 py-4 text-right">
                                <span class="font-medium text-red-600">
                                    {{ number_format((float) $item->quantity_rejected, 3) }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-right">
                                <span class="font-semibold text-green-700">
                                    {{ number_format((float) $item->accepted_quantity, 3) }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-right text-slate-700">
                                KSh {{ number_format((float) $item->unit_purchase_price, 2) }}
                            </td>

                            <td class="px-5 py-4 text-right text-slate-700">
                                KSh {{ number_format((float) $item->unit_selling_price, 2) }}
                            </td>

                            <td class="px-5 py-4 text-right font-semibold text-slate-800">
                                KSh {{ number_format((float) $item->line_total, 2) }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="10" class="px-5 py-10 text-center text-sm text-slate-500">
                                No medicine items were recorded for this receipt.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>
        </div>

    </div>

    {{-- Receipt Financial Summary --}}
    <div class="flex justify-end">
        <div class="w-full max-w-md overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">
                    Financial Summary
                </h2>
            </div>

            <div class="space-y-4 p-5">

                <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-500">Subtotal</span>
                    <span class="font-medium text-slate-800">
                        KSh {{ number_format((float) $stockReceipt->subtotal, 2) }}
                    </span>
                </div>

                <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-500">Discount</span>
                    <span class="font-medium text-slate-800">
                        KSh {{ number_format((float) $stockReceipt->discount_amount, 2) }}
                    </span>
                </div>

                <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-500">Tax</span>
                    <span class="font-medium text-slate-800">
                        KSh {{ number_format((float) $stockReceipt->tax_amount, 2) }}
                    </span>
                </div>

                <div class="flex items-center justify-between border-t border-slate-200 pt-4">
                    <span class="text-base font-semibold text-slate-800">
                        Total Amount
                    </span>
                    <span class="text-xl font-bold text-[#1034A6]">
                        KSh {{ number_format((float) $stockReceipt->total_amount, 2) }}
                    </span>
                </div>

            </div>
        </div>
    </div>

    {{-- Confirmation Information --}}
    @if($stockReceipt->status === 'confirmed')
        <div class="rounded-xl border border-green-200 bg-green-50 p-5">
            <div class="flex items-start gap-3">
                <i data-lucide="check-circle" class="mt-0.5 h-5 w-5 text-green-600"></i>

                <div>
                    <h3 class="text-sm font-semibold text-green-800">
                        Receipt Confirmed
                    </h3>
                    <p class="mt-1 text-sm text-green-700">
                        This receipt has been confirmed. Its accepted quantities have been processed into inventory and stock movement records created.
                    </p>
                </div>
            </div>
        </div>
    @elseif($stockReceipt->status === 'draft')
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-5">
            <div class="flex items-start gap-3">
                <i data-lucide="alert-circle" class="mt-0.5 h-5 w-5 text-amber-600"></i>

                <div>
                    <h3 class="text-sm font-semibold text-amber-800">
                        Receipt Awaiting Confirmation
                    </h3>
                    <p class="mt-1 text-sm text-amber-700">
                        This receipt is still a draft. Inventory quantities will only be updated after an authorised user confirms it.
                    </p>
                </div>
            </div>
        </div>
    @endif

</div>

@endsection
