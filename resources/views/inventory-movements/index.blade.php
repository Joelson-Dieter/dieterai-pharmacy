@extends('layouts.app')

@section('title', 'Stock Movements')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Stock Movements</h1>
            <p class="mt-1 text-sm text-slate-500">
                Track every stock receipt, adjustment and dispensing transaction.
            </p>
        </div>

        <a href="{{ route('inventory.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Inventory Overview
        </a>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Movements</p>
                <i data-lucide="activity" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalMovements) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">All recorded stock transactions</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Stock In</p>
                <i data-lucide="trending-up" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-green-700 tabular-nums">
                {{ number_format((float) $totalStockIn, 3) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Units received or added</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Stock Out</p>
                <i data-lucide="trending-down" class="h-5 w-5 text-red-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-red-600 tabular-nums">
                {{ number_format((float) $totalStockOut, 3) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Units removed or dispensed</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Today's Movements</p>
                <i data-lucide="calendar-days" class="h-5 w-5 text-[#738BA5]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($todayMovements) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Transactions recorded today</p>
        </div>

    </div>

    {{-- Movement Register --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Movement Register</h2>
            <p class="mt-1 text-sm text-slate-500">
                Search and inspect the complete inventory movement history.
            </p>
        </div>

        {{-- Filters --}}
        <form method="GET"
              action="{{ route('stock-movements.index') }}"
              class="border-b border-slate-200 bg-slate-50 p-4">

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-3">

                <div class="xl:col-span-2">
                    <label for="search" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Search movements
                    </label>

                    <div class="relative">
                        <i data-lucide="search"
                           class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>

                        <input type="text"
                               name="search"
                               id="search"
                               value="{{ request('search') }}"
                               placeholder="Reference, medicine, batch, user..."
                               class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-9 pr-3 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                    </div>
                </div>

                <div>
                    <label for="movement_type" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Movement Type
                    </label>

                    <select name="movement_type"
                            id="movement_type"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">

                        <option value="">All types</option>

                        @foreach($movementTypes as $type)
                            <option value="{{ $type }}"
                                @selected(request('movement_type') === $type)>
                                {{ ucwords(str_replace('_', ' ', $type)) }}
                            </option>
                        @endforeach

                    </select>
                </div>

                <div>
                    <label for="direction" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Stock Direction
                    </label>

                    <select name="direction"
                            id="direction"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">

                        <option value="">All directions</option>
                        <option value="in" @selected(request('direction') === 'in')>
                            Stock In
                        </option>
                        <option value="out" @selected(request('direction') === 'out')>
                            Stock Out
                        </option>

                    </select>
                </div>

                <div>
                    <label for="date_from" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Date From
                    </label>

                    <input type="date"
                           name="date_from"
                           id="date_from"
                           value="{{ request('date_from') }}"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div>
                    <label for="date_to" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Date To
                    </label>

                    <input type="date"
                           name="date_to"
                           id="date_to"
                           value="{{ request('date_to') }}"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

            </div>

            <div class="mt-3 flex flex-wrap items-center gap-2">

                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    Apply Filters
                </button>

                <a href="{{ route('stock-movements.index') }}"
                   class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-100">
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    Reset
                </a>

                <span class="ml-auto text-xs text-slate-500">
                    {{ $movements->total() }} records found
                </span>

            </div>
        </form>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1200px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Movement Reference</th>
                        <th class="px-5 py-4 font-semibold">Medicine</th>
                        <th class="px-5 py-4 font-semibold">Batch</th>
                        <th class="px-5 py-4 font-semibold">Movement Type</th>
                        <th class="px-5 py-4 font-semibold">Stock In</th>
                        <th class="px-5 py-4 font-semibold">Stock Out</th>
                        <th class="px-5 py-4 font-semibold">Balance After</th>
                        <th class="px-5 py-4 font-semibold">Performed By</th>
                        <th class="px-5 py-4 font-semibold">Movement Date</th>
                        <th class="px-5 py-4 text-right font-semibold">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($movements as $movement)

                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            <td class="px-5 py-4">
                                <a href="{{ route('stock-movements.show', $movement) }}"
                                   class="font-semibold text-[#1034A6] hover:underline">
                                    {{ $movement->movement_number }}
                                </a>
                                <p class="mt-1 text-xs text-slate-400">
                                    ID: {{ $movement->id }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">
                                    {{ $movement->medicine?->name ?? 'Medicine unavailable' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $movement->medicine?->medicine_code ?? '—' }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-700">
                                    {{ $movement->inventoryBatch?->batch_code ?? '—' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ $movement->inventoryBatch?->batch_number ?? '—' }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                    {{ ucwords(str_replace('_', ' ', $movement->movement_type)) }}
                                </span>
                            </td>

                            <td class="px-5 py-4 font-semibold tabular-nums text-green-700">
                                @if((float) $movement->quantity_in > 0)
                                    +{{ number_format((float) $movement->quantity_in, 3) }}
                                @else
                                    —
                                @endif
                            </td>

                            <td class="px-5 py-4 font-semibold tabular-nums text-red-600">
                                @if((float) $movement->quantity_out > 0)
                                    -{{ number_format((float) $movement->quantity_out, 3) }}
                                @else
                                    —
                                @endif
                            </td>

                            <td class="px-5 py-4 font-semibold tabular-nums text-slate-800">
                                {{ number_format((float) $movement->quantity_after, 3) }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $movement->performer?->name ?? 'System' }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $movement->movement_date?->format('d M Y H:i') ?? '—' }}
                            </td>

                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('stock-movements.show', $movement) }}"
                                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition-colors hover:border-[#1034A6] hover:text-[#1034A6]">
                                    <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                    View
                                </a>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="10" class="px-5 py-16 text-center">

                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                                    <i data-lucide="activity" class="h-6 w-6 text-slate-400"></i>
                                </div>

                                <h3 class="mt-4 text-sm font-semibold text-slate-800">
                                    No stock movements found
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    Stock movements will appear here when receipts are confirmed,
                                    adjustments approved or medicines dispensed.
                                </p>

                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($movements->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $movements->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
