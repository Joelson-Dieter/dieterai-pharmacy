@extends('layouts.app')

@section('title', 'Medicine Batch Details')

@section('content')
<div class="space-y-6">

    @php
        $today = today();
        $isExpired = $inventoryBatch->expiry_date->lt($today);
        $isExpiring = !$isExpired && $inventoryBatch->expiry_date->lte($today->copy()->addDays(90));
        $isDepleted = (float) $inventoryBatch->available_quantity <= 0;

        $stockValue = (float) $inventoryBatch->available_quantity
            * (float) $inventoryBatch->purchase_price;

        $physicalQuantity = (float) $inventoryBatch->available_quantity
            + (float) $inventoryBatch->reserved_quantity;
    @endphp

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm text-slate-500">
                <a href="{{ route('inventory-batches.index') }}" class="hover:text-[#1034A6]">
                    Medicine Batches
                </a>
                <i data-lucide="chevron-right" class="h-4 w-4"></i>
                <span>Batch Details</span>
            </div>

            <h1 class="mt-2 text-2xl font-bold text-slate-800">
                {{ $inventoryBatch->batch_code ?? 'Batch #' . $inventoryBatch->id }}
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Detailed batch information, stock position and transaction history.
            </p>
        </div>

        <a href="{{ route('inventory-batches.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Batches
        </a>
    </div>

    {{-- Batch Status --}}
    <div class="flex flex-wrap items-center gap-3">
        @if($isExpired)
            <span class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-3 py-1.5 text-xs font-semibold text-red-700">
                <i data-lucide="alert-circle" class="h-3.5 w-3.5"></i>
                Expired
            </span>
        @elseif($isDepleted)
            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">
                <i data-lucide="package-x" class="h-3.5 w-3.5"></i>
                Depleted
            </span>
        @elseif($inventoryBatch->status !== 'active')
            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">
                {{ ucfirst($inventoryBatch->status) }}
            </span>
        @elseif($isExpiring)
            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1.5 text-xs font-semibold text-amber-700">
                <i data-lucide="calendar-clock" class="h-3.5 w-3.5"></i>
                Expiring Soon
            </span>
        @else
            <span class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-3 py-1.5 text-xs font-semibold text-green-700">
                <i data-lucide="check-circle" class="h-3.5 w-3.5"></i>
                Active
            </span>
        @endif

        <span class="text-xs text-slate-400">
            Manufacturer Batch: {{ $inventoryBatch->batch_number }}
        </span>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Received Quantity</p>
                <i data-lucide="package-check" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800 tabular-nums">
                {{ number_format((float) $inventoryBatch->received_quantity, 3) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Total accepted stock received</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Available Quantity</p>
                <i data-lucide="boxes" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800 tabular-nums">
                {{ number_format((float) $inventoryBatch->available_quantity, 3) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Currently available stock</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Reserved Quantity</p>
                <i data-lucide="lock" class="h-5 w-5 text-amber-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800 tabular-nums">
                {{ number_format((float) $inventoryBatch->reserved_quantity, 3) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Stock reserved for allocation</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Available Stock Value</p>
                <i data-lucide="wallet" class="h-5 w-5 text-[#738BA5]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800 tabular-nums">
                KSh {{ number_format($stockValue, 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Available quantity × purchase price</p>
        </div>

    </div>

    {{-- Main Batch Profile --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Batch Profile</h2>
            <p class="mt-1 text-sm text-slate-500">
                Internal batch identification and medicine information.
            </p>
        </div>

        <div class="p-5">

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

                {{-- Medicine Information --}}
                <div>
                    <h3 class="mb-4 flex items-center gap-2 text-sm font-semibold text-slate-800">
                        <i data-lucide="pill" class="h-4 w-4 text-[#1034A6]"></i>
                        Medicine Information
                    </h3>

                    <div class="space-y-4">

                        <div>
                            <p class="text-xs font-medium text-slate-400">Medicine Name</p>
                            <p class="mt-1 text-sm font-semibold text-slate-800">
                                {{ $inventoryBatch->medicine?->name ?? 'Medicine unavailable' }}
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-xs font-medium text-slate-400">Medicine Code</p>
                                <p class="mt-1 text-sm font-medium text-slate-700">
                                    {{ $inventoryBatch->medicine?->medicine_code ?? '—' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-medium text-slate-400">Generic Name</p>
                                <p class="mt-1 text-sm font-medium text-slate-700">
                                    {{ $inventoryBatch->medicine?->generic_name ?? '—' }}
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-xs font-medium text-slate-400">Strength</p>
                                <p class="mt-1 text-sm text-slate-700">
                                    {{ $inventoryBatch->medicine?->strength ?? '—' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-medium text-slate-400">Dosage Form</p>
                                <p class="mt-1 text-sm text-slate-700">
                                    {{ $inventoryBatch->medicine?->dosage_form ?? '—' }}
                                </p>
                            </div>
                        </div>

                        <div>
                            <p class="text-xs font-medium text-slate-400">Medicine Barcode</p>
                            <p class="mt-1 text-sm text-slate-700">
                                {{ $inventoryBatch->medicine?->barcode ?? '—' }}
                            </p>
                        </div>

                    </div>
                </div>

                {{-- Batch Identification --}}
                <div>
                    <h3 class="mb-4 flex items-center gap-2 text-sm font-semibold text-slate-800">
                        <i data-lucide="layers" class="h-4 w-4 text-[#1034A6]"></i>
                        Batch Identification
                    </h3>

                    <div class="space-y-4">

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-xs font-medium text-slate-400">Internal Batch Code</p>
                                <p class="mt-1 text-sm font-semibold text-[#1034A6]">
                                    {{ $inventoryBatch->batch_code ?? 'Not assigned' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-medium text-slate-400">Manufacturer Batch Number</p>
                                <p class="mt-1 text-sm font-medium text-slate-700">
                                    {{ $inventoryBatch->batch_number }}
                                </p>
                            </div>
                        </div>

                        <div>
                            <p class="text-xs font-medium text-slate-400">Batch Barcode</p>
                            <p class="mt-1 text-sm text-slate-700">
                                {{ $inventoryBatch->barcode ?? '—' }}
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-xs font-medium text-slate-400">Manufacturing Date</p>
                                <p class="mt-1 text-sm text-slate-700">
                                    {{ $inventoryBatch->manufacturing_date?->format('d M Y') ?? '—' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-medium text-slate-400">Expiry Date</p>
                                <p class="mt-1 text-sm font-semibold {{ $isExpired ? 'text-red-600' : ($isExpiring ? 'text-amber-600' : 'text-slate-700') }}">
                                    {{ $inventoryBatch->expiry_date->format('d M Y') }}
                                </p>
                            </div>
                        </div>

                        <div>
                            <p class="text-xs font-medium text-slate-400">Storage Location</p>
                            <p class="mt-1 text-sm text-slate-700">
                                {{ $inventoryBatch->storage_location ?? 'Not specified' }}
                            </p>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- Supplier and Receipt Information --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="flex items-center gap-2 text-base font-semibold text-slate-800">
                <i data-lucide="truck" class="h-5 w-5 text-[#1034A6]"></i>
                Supplier Information
            </h2>

            <div class="mt-5 space-y-4">
                <div>
                    <p class="text-xs font-medium text-slate-400">Supplier Name</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">
                        {{ $inventoryBatch->supplier?->name ?? 'Not specified' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-400">Supplier Code</p>
                    <p class="mt-1 text-sm text-slate-700">
                        {{ $inventoryBatch->supplier?->code ?? '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-400">Contact Person</p>
                    <p class="mt-1 text-sm text-slate-700">
                        {{ $inventoryBatch->supplier?->contact_person ?? '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-400">Supplier Phone</p>
                    <p class="mt-1 text-sm text-slate-700">
                        {{ $inventoryBatch->supplier?->phone ?? '—' }}
                    </p>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="flex items-center gap-2 text-base font-semibold text-slate-800">
                <i data-lucide="receipt" class="h-5 w-5 text-[#1034A6]"></i>
                Purchase Information
            </h2>

            <div class="mt-5 space-y-4">

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-xs font-medium text-slate-400">Received Date</p>
                        <p class="mt-1 text-sm text-slate-700">
                            {{ $inventoryBatch->received_date?->format('d M Y') ?? '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-slate-400">Supplier Invoice</p>
                        <p class="mt-1 text-sm text-slate-700">
                            {{ $inventoryBatch->supplier_invoice_number ?? '—' }}
                        </p>
                    </div>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-400">Purchase Order Number</p>
                    <p class="mt-1 text-sm text-slate-700">
                        {{ $inventoryBatch->purchase_order_number ?? '—' }}
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-xs font-medium text-slate-400">Unit Purchase Price</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">
                            KSh {{ number_format((float) $inventoryBatch->purchase_price, 2) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-slate-400">Unit Selling Price</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">
                            KSh {{ number_format((float) $inventoryBatch->selling_price, 2) }}
                        </p>
                    </div>
                </div>

            </div>
        </div>

    </div>

    {{-- Stock Position --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Stock Position</h2>
            <p class="mt-1 text-sm text-slate-500">
                Current physical and available quantity breakdown.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 p-5">

            <div>
                <p class="text-xs font-medium text-slate-400">Received Quantity</p>
                <p class="mt-2 text-xl font-bold text-slate-800 tabular-nums">
                    {{ number_format((float) $inventoryBatch->received_quantity, 3) }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-400">Available Quantity</p>
                <p class="mt-2 text-xl font-bold text-green-700 tabular-nums">
                    {{ number_format((float) $inventoryBatch->available_quantity, 3) }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-400">Reserved Quantity</p>
                <p class="mt-2 text-xl font-bold text-amber-600 tabular-nums">
                    {{ number_format((float) $inventoryBatch->reserved_quantity, 3) }}
                </p>
            </div>

        </div>

        <div class="border-t border-slate-200 bg-slate-50 px-5 py-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <span class="text-sm font-medium text-slate-600">Physical Quantity</span>
                <span class="text-lg font-bold text-slate-800 tabular-nums">
                    {{ number_format($physicalQuantity, 3) }}
                </span>
            </div>
        </div>

    </div>

    {{-- Stock Movements --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Stock Movement History</h2>
            <p class="mt-1 text-sm text-slate-500">
                All recorded stock movements associated with this batch.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Movement Reference</th>
                        <th class="px-5 py-4 font-semibold">Movement Type</th>
                        <th class="px-5 py-4 font-semibold">Quantity In</th>
                        <th class="px-5 py-4 font-semibold">Quantity Out</th>
                        <th class="px-5 py-4 font-semibold">Balance After</th>
                        <th class="px-5 py-4 font-semibold">Performed By</th>
                        <th class="px-5 py-4 font-semibold">Date</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($inventoryBatch->movements as $movement)

                        <tr class="transition-colors duration-150 hover:bg-slate-50">
                            <td class="px-5 py-4 font-semibold text-[#1034A6]">
                                {{ $movement->movement_number }}
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                    {{ ucwords(str_replace('_', ' ', $movement->movement_type)) }}
                                </span>
                            </td>

                            <td class="px-5 py-4 font-medium text-green-700 tabular-nums">
                                {{ number_format((float) $movement->quantity_in, 3) }}
                            </td>

                            <td class="px-5 py-4 font-medium text-red-600 tabular-nums">
                                {{ number_format((float) $movement->quantity_out, 3) }}
                            </td>

                            <td class="px-5 py-4 font-semibold text-slate-800 tabular-nums">
                                {{ number_format((float) $movement->quantity_after, 3) }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $movement->performer?->name ?? 'System' }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $movement->movement_date?->format('d M Y H:i') ?? '—' }}
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-sm text-slate-500">
                                No stock movements have been recorded for this batch.
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>
    </div>

    {{-- Stock Receipt History --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Stock Receipt History</h2>
            <p class="mt-1 text-sm text-slate-500">
                Goods received notes associated with this batch.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Receipt Number</th>
                        <th class="px-5 py-4 font-semibold">Quantity Received</th>
                        <th class="px-5 py-4 font-semibold">Purchase Price</th>
                        <th class="px-5 py-4 font-semibold">Receipt Date</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($inventoryBatch->receiptItems as $receiptItem)

                        <tr class="transition-colors duration-150 hover:bg-slate-50">
                            <td class="px-5 py-4 font-semibold text-[#1034A6]">
                                {{ $receiptItem->stockReceipt?->receipt_number ?? '—' }}
                            </td>

                            <td class="px-5 py-4 tabular-nums text-slate-700">
                                {{ number_format((float) $receiptItem->accepted_quantity, 3) }}
                            </td>

                            <td class="px-5 py-4 tabular-nums text-slate-700">
                                KSh {{ number_format((float) $receiptItem->unit_purchase_price, 2) }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $receiptItem->stockReceipt?->received_at?->format('d M Y') ?? '—' }}
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700">
                                    {{ ucfirst($receiptItem->stockReceipt?->status ?? 'Unknown') }}
                                </span>
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">
                                No receipt history available for this batch.
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>
    </div>

    {{-- Dispensing History --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Dispensing History</h2>
            <p class="mt-1 text-sm text-slate-500">
                Dispensing transactions that have used this batch.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Dispensing Number</th>
                        <th class="px-5 py-4 font-semibold">Quantity Dispensed</th>
                        <th class="px-5 py-4 font-semibold">Unit Price</th>
                        <th class="px-5 py-4 font-semibold">Line Total</th>
                        <th class="px-5 py-4 font-semibold">Date</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($inventoryBatch->dispensingItems as $dispensingItem)

                        <tr class="transition-colors duration-150 hover:bg-slate-50">
                            <td class="px-5 py-4 font-semibold text-[#1034A6]">
                                {{ $dispensingItem->dispensing?->dispensing_number ?? '—' }}
                            </td>

                            <td class="px-5 py-4 tabular-nums text-slate-700">
                                {{ number_format((float) $dispensingItem->quantity_dispensed, 3) }}
                            </td>

                            <td class="px-5 py-4 tabular-nums text-slate-700">
                                KSh {{ number_format((float) $dispensingItem->unit_price, 2) }}
                            </td>

                            <td class="px-5 py-4 font-semibold tabular-nums text-slate-800">
                                KSh {{ number_format((float) $dispensingItem->line_total, 2) }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $dispensingItem->dispensing?->dispensed_at?->format('d M Y H:i') ?? '—' }}
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">
                                No dispensing history available for this batch.
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>
    </div>

    {{-- Notes and Record History --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="flex items-center gap-2 text-base font-semibold text-slate-800">
                <i data-lucide="file-text" class="h-5 w-5 text-[#1034A6]"></i>
                Batch Notes
            </h2>

            <p class="mt-4 whitespace-pre-line text-sm leading-6 text-slate-600">
                {{ $inventoryBatch->notes ?: 'No additional notes recorded for this batch.' }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="flex items-center gap-2 text-base font-semibold text-slate-800">
                <i data-lucide="history" class="h-5 w-5 text-[#1034A6]"></i>
                Record History
            </h2>

            <div class="mt-4 space-y-4">

                <div>
                    <p class="text-xs font-medium text-slate-400">Created By</p>
                    <p class="mt-1 text-sm text-slate-700">
                        {{ $inventoryBatch->creator?->name ?? 'System' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-400">Created At</p>
                    <p class="mt-1 text-sm text-slate-700">
                        {{ $inventoryBatch->created_at?->format('d M Y H:i') ?? '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-400">Last Updated By</p>
                    <p class="mt-1 text-sm text-slate-700">
                        {{ $inventoryBatch->updater?->name ?? '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-400">Last Updated At</p>
                    <p class="mt-1 text-sm text-slate-700">
                        {{ $inventoryBatch->updated_at?->format('d M Y H:i') ?? '—' }}
                    </p>
                </div>

            </div>
        </div>

    </div>

</div>
@endsection
