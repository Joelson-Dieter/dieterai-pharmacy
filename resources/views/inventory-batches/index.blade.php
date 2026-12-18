@extends('layouts.app')

@section('title', 'Medicine Batches')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Medicine Batches</h1>
            <p class="mt-1 text-sm text-slate-500">
                Monitor medicine batches, stock quantities, purchase prices and expiry dates.
            </p>
        </div>

        <a href="{{ route('stock-receipts.create') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
            <i data-lucide="package-plus" class="h-4 w-4"></i>
            Receive Stock
        </a>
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
                <p class="text-sm font-medium text-slate-500">Total Batches</p>
                <i data-lucide="layers" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalBatches) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">All registered batches</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Active Batches</p>
                <i data-lucide="package-check" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($activeBatches) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Usable batches with available stock</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Expiring / Expired</p>
                <i data-lucide="calendar-clock" class="h-5 w-5 text-amber-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($expiringBatches + $expiredBatches) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">
                {{ number_format($expiringBatches) }} expiring soon · {{ number_format($expiredBatches) }} expired
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Depleted Batches</p>
                <i data-lucide="package-x" class="h-5 w-5 text-slate-500"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($depletedBatches) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Batches with no available quantity</p>
        </div>

    </div>

    {{-- Batch Register --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Batch Register</h2>
            <p class="mt-1 text-sm text-slate-500">
                Search and inspect registered medicine batches.
            </p>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('inventory-batches.index') }}"
              class="border-b border-slate-200 bg-slate-50 p-4">

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-3">

                <div class="xl:col-span-2">
                    <label for="search" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Search batches
                    </label>
                    <div class="relative">
                        <i data-lucide="search"
                           class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="text"
                               id="search"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="Batch code, medicine, barcode..."
                               class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-9 pr-3 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                    </div>
                </div>

                <div>
                    <label for="status" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Batch Status
                    </label>
                    <select name="status" id="status"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                        <option value="">All statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="expiring" @selected(request('status') === 'expiring')>Expiring Soon</option>
                        <option value="expired" @selected(request('status') === 'expired')>Expired</option>
                        <option value="depleted" @selected(request('status') === 'depleted')>Depleted</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>

                <div>
                    <label for="expiry_from" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Expiry From
                    </label>
                    <input type="date"
                           id="expiry_from"
                           name="expiry_from"
                           value="{{ request('expiry_from') }}"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div>
                    <label for="expiry_to" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Expiry To
                    </label>
                    <input type="date"
                           id="expiry_to"
                           name="expiry_to"
                           value="{{ request('expiry_to') }}"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

            </div>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    Apply Filters
                </button>

                <a href="{{ route('inventory-batches.index') }}"
                   class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-100">
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    Reset
                </a>

                <span class="ml-auto text-xs text-slate-500">
                    {{ $batches->total() }} batch records found
                </span>
            </div>
        </form>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1250px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Batch Reference</th>
                        <th class="px-5 py-4 font-semibold">Medicine</th>
                        <th class="px-5 py-4 font-semibold">Supplier</th>
                        <th class="px-5 py-4 font-semibold">Batch Number</th>
                        <th class="px-5 py-4 font-semibold">Received Qty</th>
                        <th class="px-5 py-4 font-semibold">Available Qty</th>
                        <th class="px-5 py-4 font-semibold">Purchase Price</th>
                        <th class="px-5 py-4 font-semibold">Selling Price</th>
                        <th class="px-5 py-4 font-semibold">Expiry Date</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        <th class="px-5 py-4 text-right font-semibold">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($batches as $batch)

                        @php
                            $isExpired = $batch->expiry_date->lt(today());
                            $isExpiring = !$isExpired
                                && $batch->expiry_date->lte(today()->addDays(90));
                            $isDepleted = (float) $batch->available_quantity <= 0;
                        @endphp

                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            <td class="px-5 py-4">
                                <a href="{{ route('inventory-batches.show', $batch) }}"
                                   class="font-semibold text-[#1034A6] hover:underline">
                                    {{ $batch->batch_code ?? 'Not assigned' }}
                                </a>
                                <p class="mt-1 text-xs text-slate-400">
                                    ID: {{ $batch->id }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">
                                    {{ $batch->medicine?->name ?? 'Medicine unavailable' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $batch->medicine?->medicine_code ?? '—' }}
                                </p>
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $batch->supplier?->name ?? 'Not specified' }}
                            </td>

                            <td class="px-5 py-4 font-medium text-slate-700">
                                {{ $batch->batch_number }}
                            </td>

                            <td class="px-5 py-4 tabular-nums text-slate-700">
                                {{ number_format((float) $batch->received_quantity, 3) }}
                            </td>

                            <td class="px-5 py-4">
                                <span class="font-semibold tabular-nums {{ $isDepleted ? 'text-red-600' : 'text-slate-800' }}">
                                    {{ number_format((float) $batch->available_quantity, 3) }}
                                </span>
                                <p class="mt-1 text-xs text-slate-400">
                                    Reserved: {{ number_format((float) $batch->reserved_quantity, 3) }}
                                </p>
                            </td>

                            <td class="px-5 py-4 tabular-nums text-slate-700">
                                KSh {{ number_format((float) $batch->purchase_price, 2) }}
                            </td>

                            <td class="px-5 py-4 tabular-nums text-slate-700">
                                KSh {{ number_format((float) $batch->selling_price, 2) }}
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-medium {{ $isExpired ? 'text-red-600' : ($isExpiring ? 'text-amber-600' : 'text-slate-700') }}">
                                    {{ $batch->expiry_date->format('d M Y') }}
                                </p>
                                @if($isExpired)
                                    <p class="mt-1 text-xs text-red-500">Expired</p>
                                @elseif($isExpiring)
                                    <p class="mt-1 text-xs text-amber-600">Expiring soon</p>
                                @else
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ (int) today()->diffInDays($batch->expiry_date, false) }} days remaining
                                    </p>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                @if($isExpired)
                                    <span class="inline-flex rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700">
                                        Expired
                                    </span>
                                @elseif($isDepleted)
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                        Depleted
                                    </span>
                                @elseif($batch->status !== 'active')
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                        {{ ucfirst($batch->status) }}
                                    </span>
                                @elseif($isExpiring)
                                    <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-700">
                                        Expiring Soon
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700">
                                        Active
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('inventory-batches.show', $batch) }}"
                                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition-colors hover:border-[#1034A6] hover:text-[#1034A6]">
                                    <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                    View
                                </a>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="11" class="px-5 py-16 text-center">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                                    <i data-lucide="package-search" class="h-6 w-6 text-slate-400"></i>
                                </div>
                                <h3 class="mt-4 text-sm font-semibold text-slate-800">
                                    No medicine batches found
                                </h3>
                                <p class="mt-1 text-sm text-slate-500">
                                    Batches will appear here after stock receipts are confirmed.
                                </p>
                                <a href="{{ route('stock-receipts.create') }}"
                                   class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#1034A6] hover:underline">
                                    <i data-lucide="plus-circle" class="h-4 w-4"></i>
                                    Create Stock Receipt
                                </a>
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($batches->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $batches->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
