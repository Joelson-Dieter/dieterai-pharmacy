@extends('layouts.app')

@section('title', 'Stock Movement Details')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm text-slate-500">
                <a href="{{ route('stock-movements.index') }}" class="hover:text-[#1034A6]">
                    Stock Movements
                </a>
                <i data-lucide="chevron-right" class="h-4 w-4"></i>
                <span>Movement Details</span>
            </div>

            <h1 class="mt-2 text-2xl font-bold text-slate-800">
                {{ $stockMovement->movement_number }}
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Complete audit information for this inventory transaction.
            </p>
        </div>

        <a href="{{ route('stock-movements.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Movements
        </a>
    </div>

    {{-- Direction and Type --}}
    <div class="flex flex-wrap items-center gap-3">

        @if($stockMovement->is_stock_in)
            <span class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-3 py-1.5 text-xs font-semibold text-green-700">
                <i data-lucide="trending-up" class="h-3.5 w-3.5"></i>
                Stock In
            </span>
        @elseif($stockMovement->is_stock_out)
            <span class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-3 py-1.5 text-xs font-semibold text-red-700">
                <i data-lucide="trending-down" class="h-3.5 w-3.5"></i>
                Stock Out
            </span>
        @else
            <span class="inline-flex rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">
                No Quantity Change
            </span>
        @endif

        <span class="inline-flex rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700">
            {{ ucwords(str_replace('_', ' ', $stockMovement->movement_type)) }}
        </span>

    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Quantity Before</p>
            <p class="mt-3 text-3xl font-bold text-slate-800 tabular-nums">
                {{ number_format((float) $stockMovement->quantity_before, 3) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Previous available balance</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Quantity In</p>
            <p class="mt-3 text-3xl font-bold text-green-700 tabular-nums">
                +{{ number_format((float) $stockMovement->quantity_in, 3) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Stock added</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Quantity Out</p>
            <p class="mt-3 text-3xl font-bold text-red-600 tabular-nums">
                -{{ number_format((float) $stockMovement->quantity_out, 3) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Stock removed</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Quantity After</p>
            <p class="mt-3 text-3xl font-bold text-slate-800 tabular-nums">
                {{ number_format((float) $stockMovement->quantity_after, 3) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">New available balance</p>
        </div>

    </div>

    {{-- Main Movement Information --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Movement Information</h2>
            <p class="mt-1 text-sm text-slate-500">
                Identification and transaction details.
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 p-5">

            <div class="space-y-5">
                <h3 class="flex items-center gap-2 text-sm font-semibold text-slate-800">
                    <i data-lucide="file-text" class="h-4 w-4 text-[#1034A6]"></i>
                    Transaction Details
                </h3>

                <div>
                    <p class="text-xs font-medium text-slate-400">Movement Reference</p>
                    <p class="mt-1 text-sm font-semibold text-[#1034A6]">
                        {{ $stockMovement->movement_number }}
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-xs font-medium text-slate-400">Movement Type</p>
                        <p class="mt-1 text-sm font-medium text-slate-700">
                            {{ ucwords(str_replace('_', ' ', $stockMovement->movement_type)) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-slate-400">Movement Date</p>
                        <p class="mt-1 text-sm text-slate-700">
                            {{ $stockMovement->movement_date?->format('d M Y H:i:s') ?? '—' }}
                        </p>
                    </div>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-400">Description</p>
                    <p class="mt-1 whitespace-pre-line text-sm text-slate-700">
                        {{ $stockMovement->description ?: 'No description provided.' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-400">Reference Type</p>
                    <p class="mt-1 text-sm text-slate-700">
                        {{ $stockMovement->reference_type ?: '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-400">Reference ID</p>
                    <p class="mt-1 text-sm text-slate-700">
                        {{ $stockMovement->reference_id ?? '—' }}
                    </p>
                </div>
            </div>

            <div class="space-y-5">
                <h3 class="flex items-center gap-2 text-sm font-semibold text-slate-800">
                    <i data-lucide="pill" class="h-4 w-4 text-[#1034A6]"></i>
                    Medicine and Batch
                </h3>

                <div>
                    <p class="text-xs font-medium text-slate-400">Medicine Name</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">
                        {{ $stockMovement->medicine?->name ?? 'Medicine unavailable' }}
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-xs font-medium text-slate-400">Medicine Code</p>
                        <p class="mt-1 text-sm text-slate-700">
                            {{ $stockMovement->medicine?->medicine_code ?? '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-slate-400">Generic Name</p>
                        <p class="mt-1 text-sm text-slate-700">
                            {{ $stockMovement->medicine?->generic_name ?? '—' }}
                        </p>
                    </div>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-400">Internal Batch Code</p>
                    <p class="mt-1 text-sm font-semibold text-[#1034A6]">
                        {{ $stockMovement->inventoryBatch?->batch_code ?? '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-400">Manufacturer Batch Number</p>
                    <p class="mt-1 text-sm text-slate-700">
                        {{ $stockMovement->inventoryBatch?->batch_number ?? '—' }}
                    </p>
                </div>

                @if($stockMovement->inventoryBatch)
                    <a href="{{ route('inventory-batches.show', $stockMovement->inventoryBatch) }}"
                       class="inline-flex items-center gap-2 text-sm font-semibold text-[#1034A6] hover:underline">
                        View Batch Profile
                        <i data-lucide="external-link" class="h-4 w-4"></i>
                    </a>
                @endif
            </div>

        </div>
    </div>

    {{-- Cost Information --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Cost Information</h2>
            <p class="mt-1 text-sm text-slate-500">
                Recorded inventory cost associated with this movement.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 p-5">

            <div>
                <p class="text-xs font-medium text-slate-400">Unit Cost</p>
                <p class="mt-2 text-xl font-bold text-slate-800">
                    KSh {{ number_format((float) $stockMovement->unit_cost, 2) }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-400">Total Movement Cost</p>
                <p class="mt-2 text-xl font-bold text-slate-800">
                    KSh {{ number_format((float) $stockMovement->total_cost, 2) }}
                </p>
            </div>

        </div>
    </div>

    {{-- Source Document --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Source Document</h2>
            <p class="mt-1 text-sm text-slate-500">
                Original business transaction associated with this movement.
            </p>
        </div>

        <div class="p-5 space-y-5">

            @if($stockMovement->stockReceipt)
                <div class="rounded-lg border border-slate-200 p-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <p class="text-xs font-medium text-slate-400">Stock Receipt</p>
                            <p class="mt-1 text-sm font-semibold text-[#1034A6]">
                                {{ $stockMovement->stockReceipt->receipt_number }}
                            </p>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $stockMovement->stockReceipt->received_at?->format('d M Y H:i') ?? '—' }}
                            </p>
                        </div>

                        <span class="inline-flex rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700">
                            {{ ucfirst($stockMovement->stockReceipt->status) }}
                        </span>
                    </div>
                </div>
            @endif

            @if($stockMovement->dispensing)
                <div class="rounded-lg border border-slate-200 p-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <p class="text-xs font-medium text-slate-400">Dispensing Transaction</p>
                            <p class="mt-1 text-sm font-semibold text-[#1034A6]">
                                {{ $stockMovement->dispensing->dispensing_number }}
                            </p>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $stockMovement->dispensing->dispensed_at?->format('d M Y H:i') ?? '—' }}
                            </p>
                        </div>

                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                            {{ ucfirst($stockMovement->dispensing->status) }}
                        </span>
                    </div>
                </div>
            @endif

            @if(!$stockMovement->stockReceipt && !$stockMovement->dispensing)
                <div class="rounded-lg bg-slate-50 p-4 text-sm text-slate-500">
                    No linked receipt or dispensing record. This movement may have originated from a stock adjustment or another inventory operation.
                </div>
            @endif

        </div>
    </div>

    {{-- Audit Information --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Audit Information</h2>
            <p class="mt-1 text-sm text-slate-500">
                User information and record timestamps.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 p-5">

            <div>
                <p class="text-xs font-medium text-slate-400">Performed By</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $stockMovement->performer?->name ?? 'System' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-400">Created By</p>
                <p class="mt-1 text-sm text-slate-700">
                    {{ $stockMovement->creator?->name ?? 'System' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-400">Created At</p>
                <p class="mt-1 text-sm text-slate-700">
                    {{ $stockMovement->created_at?->format('d M Y H:i:s') ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-400">Last Updated</p>
                <p class="mt-1 text-sm text-slate-700">
                    {{ $stockMovement->updated_at?->format('d M Y H:i:s') ?? '—' }}
                </p>
            </div>

        </div>
    </div>

    {{-- Audit Notice --}}
    <div class="flex items-start gap-3 rounded-lg border border-blue-200 bg-blue-50 p-4">
        <i data-lucide="shield-check" class="mt-0.5 h-5 w-5 shrink-0 text-[#1034A6]"></i>
        <div>
            <p class="text-sm font-semibold text-slate-800">Inventory Audit Record</p>
            <p class="mt-1 text-sm text-slate-600">
                This movement is a permanent inventory audit record. Stock changes should be
                processed through the appropriate receipt, adjustment or dispensing workflow.
            </p>
        </div>
    </div>

</div>
@endsection
