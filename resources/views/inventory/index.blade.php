@extends('layouts.app')

@section('title', 'Stock Inventory Dashboard')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Stock Inventory</h1>
            <p class="mt-1 text-sm text-slate-500">
                Monitor stock levels, inventory value, expiry dates and stock movements.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @can('stock-receipts.create')
                <a href="{{ route('stock-receipts.create') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                    <i data-lucide="package-plus" class="h-4 w-4"></i>
                    Receive Stock
                </a>
            @endcan

            @can('stock-adjustments.create')
                <a href="{{ route('stock-adjustments.create') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition-colors duration-200 hover:bg-slate-50">
                    <i data-lucide="clipboard-list" class="h-4 w-4"></i>
                    Stock Adjustment
                </a>
            @endcan
        </div>
    </div>

    {{-- Flash Messages --}}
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

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Active Medicines</p>
                <i data-lucide="pill" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalMedicines) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Medicines in the register</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Active Batches</p>
                <i data-lucide="boxes" class="h-5 w-5 text-blue-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalBatches) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Registered inventory batches</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Available Stock Units</p>
                <i data-lucide="package-check" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format((float) $totalStockUnits, 3) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Unexpired active stock</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Inventory Value</p>
                <i data-lucide="wallet" class="h-5 w-5 text-[#738BA5]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                KSh {{ number_format((float) $totalStockValue, 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Based on batch purchase prices</p>
        </div>

    </div>

    {{-- Stock Alerts --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

        <div class="rounded-xl border border-red-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Expired Batches</p>
                <i data-lucide="alert-octagon" class="h-5 w-5 text-red-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-red-600">
                {{ number_format($expiredBatches) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Batches with remaining stock</p>
        </div>

        <div class="rounded-xl border border-amber-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Expiring Within 90 Days</p>
                <i data-lucide="calendar-clock" class="h-5 w-5 text-amber-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-amber-600">
                {{ number_format($expiringSoonBatches) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Active batches approaching expiry</p>
        </div>

        <div class="rounded-xl border border-orange-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Low Stock Medicines</p>
                <i data-lucide="trending-down" class="h-5 w-5 text-orange-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-orange-600">
                {{ number_format($lowStockCount) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">At or below reorder level</p>
        </div>

    </div>

    {{-- Today's Stock Activity --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-4">
            <h2 class="text-base font-semibold text-slate-800">Today's Stock Activity</h2>
            <p class="mt-1 text-sm text-slate-500">
                Stock movements recorded on {{ $today->format('d M Y') }}.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="rounded-lg border border-green-100 bg-green-50 p-4">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-green-700">Stock Received</span>
                    <i data-lucide="arrow-down-to-line" class="h-5 w-5 text-green-600"></i>
                </div>
                <p class="mt-2 text-2xl font-bold text-green-700">
                    {{ number_format((float) $todayStockIn, 3) }}
                </p>
                <p class="mt-1 text-xs text-green-600">Units added today</p>
            </div>

            <div class="rounded-lg border border-red-100 bg-red-50 p-4">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-red-700">Stock Issued</span>
                    <i data-lucide="arrow-up-from-line" class="h-5 w-5 text-red-600"></i>
                </div>
                <p class="mt-2 text-2xl font-bold text-red-700">
                    {{ number_format((float) $todayStockOut, 3) }}
                </p>
                <p class="mt-1 text-xs text-red-600">Units removed today</p>
            </div>
        </div>
    </div>

    {{-- Low Stock Medicines --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-200 p-5">
            <div>
                <h2 class="text-base font-semibold text-slate-800">Low Stock Medicines</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Medicines that have reached or fallen below their reorder level.
                </p>
            </div>
            <span class="inline-flex w-fit items-center rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700">
                {{ number_format($lowStockCount) }} requiring attention
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[750px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Medicine</th>
                        <th class="px-5 py-3 font-semibold">Medicine Code</th>
                        <th class="px-5 py-3 text-right font-semibold">Available Stock</th>
                        <th class="px-5 py-3 text-right font-semibold">Reorder Level</th>
                        <th class="px-5 py-3 text-right font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($lowStockMedicines as $medicine)
                        <tr class="transition-colors duration-150 hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">{{ $medicine->name }}</p>
                                @if($medicine->generic_name)
                                    <p class="mt-1 text-xs text-slate-400">{{ $medicine->generic_name }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-600">
                                {{ $medicine->code }}
                            </td>
                            <td class="px-5 py-4 text-right font-semibold text-slate-800">
                                {{ number_format((float) $medicine->available_stock, 3) }}
                            </td>
                            <td class="px-5 py-4 text-right text-slate-600">
                                {{ number_format((float) $medicine->reorder_level, 3) }}
                            </td>
                            <td class="px-5 py-4 text-right">
                                @if((float) $medicine->available_stock <= 0)
                                    <span class="inline-flex rounded-full bg-red-50 px-3 py-1 text-xs font-semibold text-red-700">
                                        Out of Stock
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700">
                                        Low Stock
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center">
                                <i data-lucide="check-circle" class="mx-auto h-8 w-8 text-green-500"></i>
                                <p class="mt-2 text-sm font-semibold text-slate-700">No low stock medicines</p>
                                <p class="mt-1 text-xs text-slate-400">All medicines are currently above their reorder levels.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Expiry Monitoring --}}
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">

        {{-- Expired Batches --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Expired Stock</h2>
                        <p class="mt-1 text-sm text-slate-500">Expired batches with remaining quantities.</p>
                    </div>
                    <span class="rounded-full bg-red-50 px-3 py-1 text-xs font-semibold text-red-700">
                        {{ $expiredBatchList->count() }} shown
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[550px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Medicine / Batch</th>
                            <th class="px-5 py-3 font-semibold">Expiry Date</th>
                            <th class="px-5 py-3 text-right font-semibold">Quantity</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($expiredBatchList as $batch)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-800">{{ $batch->medicine?->name ?? 'Medicine unavailable' }}</p>
                                    <p class="mt-1 text-xs text-slate-400">Batch: {{ $batch->batch_number }}</p>
                                </td>
                                <td class="px-5 py-4 text-red-600">
                                    {{ $batch->expiry_date?->format('d M Y') }}
                                </td>
                                <td class="px-5 py-4 text-right font-semibold text-slate-800">
                                    {{ number_format((float) $batch->available_quantity, 3) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-8 text-center text-sm text-slate-400">
                                    No expired stock with remaining quantities.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Expiring Soon --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Expiring Within 90 Days</h2>
                        <p class="mt-1 text-sm text-slate-500">Active batches approaching their expiry date.</p>
                    </div>
                    <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">
                        {{ $expiringBatchList->count() }} shown
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[550px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Medicine / Batch</th>
                            <th class="px-5 py-3 font-semibold">Expiry Date</th>
                            <th class="px-5 py-3 text-right font-semibold">Quantity</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($expiringBatchList as $batch)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-800">{{ $batch->medicine?->name ?? 'Medicine unavailable' }}</p>
                                    <p class="mt-1 text-xs text-slate-400">Batch: {{ $batch->batch_number }}</p>
                                </td>
                                <td class="px-5 py-4 text-amber-700">
                                    {{ $batch->expiry_date?->format('d M Y') }}
                                </td>
                                <td class="px-5 py-4 text-right font-semibold text-slate-800">
                                    {{ number_format((float) $batch->available_quantity, 3) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-8 text-center text-sm text-slate-400">
                                    No batches expiring within the next 90 days.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    {{-- Recent Stock Movements --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Recent Stock Movements</h2>
            <p class="mt-1 text-sm text-slate-500">Latest inventory transactions and quantity changes.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Movement No.</th>
                        <th class="px-5 py-3 font-semibold">Medicine / Batch</th>
                        <th class="px-5 py-3 font-semibold">Movement Type</th>
                        <th class="px-5 py-3 text-right font-semibold">Stock In</th>
                        <th class="px-5 py-3 text-right font-semibold">Stock Out</th>
                        <th class="px-5 py-3 font-semibold">Date</th>
                        <th class="px-5 py-3 font-semibold">Performed By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentMovements as $movement)
                        <tr class="transition-colors duration-150 hover:bg-slate-50">
                            <td class="px-5 py-4 font-semibold text-[#1034A6]">
                                {{ $movement->movement_number }}
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">{{ $movement->medicine?->name ?? 'Medicine unavailable' }}</p>
                                <p class="mt-1 text-xs text-slate-400">
                                    Batch: {{ $movement->inventoryBatch?->batch_number ?? '—' }}
                                </p>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">
                                    {{ str($movement->movement_type)->replace('_', ' ')->title() }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right font-medium text-green-700">
                                {{ (float) $movement->quantity_in > 0 ? number_format((float) $movement->quantity_in, 3) : '—' }}
                            </td>
                            <td class="px-5 py-4 text-right font-medium text-red-600">
                                {{ (float) $movement->quantity_out > 0 ? number_format((float) $movement->quantity_out, 3) : '—' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                {{ $movement->movement_date?->format('d M Y, h:i A') }}
                            </td>
                            <td class="px-5 py-4 text-slate-600">
                                {{ $movement->performer?->name ?? 'System' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-sm text-slate-400">
                                No stock movements have been recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Recent Confirmed Receipts --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-200 p-5">
            <div>
                <h2 class="text-base font-semibold text-slate-800">Recent Stock Receipts</h2>
                <p class="mt-1 text-sm text-slate-500">Latest confirmed deliveries received from suppliers.</p>
            </div>
            <a href="{{ route('stock-receipts.index') }}"
               class="inline-flex items-center gap-2 text-sm font-semibold text-[#1034A6] hover:text-[#0b2785]">
                View All Receipts
                <i data-lucide="arrow-right" class="h-4 w-4"></i>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Receipt No.</th>
                        <th class="px-5 py-3 font-semibold">Supplier</th>
                        <th class="px-5 py-3 font-semibold">Received Date</th>
                        <th class="px-5 py-3 text-right font-semibold">Total Amount</th>
                        <th class="px-5 py-3 font-semibold">Received By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentReceipts as $receipt)
                        <tr class="transition-colors duration-150 hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <a href="{{ route('stock-receipts.show', $receipt) }}"
                                   class="font-semibold text-[#1034A6] hover:text-[#0b2785]">
                                    {{ $receipt->receipt_number }}
                                </a>
                            </td>
                            <td class="px-5 py-4 text-slate-700">
                                {{ $receipt->supplier?->name ?? 'Walk-in Supplier' }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                {{ $receipt->received_at?->format('d M Y, h:i A') }}
                            </td>
                            <td class="px-5 py-4 text-right font-semibold text-slate-800">
                                KSh {{ number_format((float) $receipt->total_amount, 2) }}
                            </td>
                            <td class="px-5 py-4 text-slate-600">
                                {{ $receipt->receiver?->name ?? '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-400">
                                No confirmed stock receipts recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
