@extends('layouts.app')

@section('title', 'Stock Adjustments')

@section('content')

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Stock Adjustments</h1>
            <p class="mt-1 text-sm text-slate-500">
                Record, review and approve inventory quantity adjustments.
            </p>
        </div>

        @can('stock-adjustments.create')
            <a href="{{ route('stock-adjustments.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="plus" class="h-4 w-4"></i>
                New Stock Adjustment
            </a>
        @endcan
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

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Adjustments</p>
                <i data-lucide="clipboard-list" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalAdjustments) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">All adjustment records</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Draft</p>
                <i data-lucide="file-edit" class="h-5 w-5 text-slate-500"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($draftAdjustments) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Awaiting submission</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Pending Approval</p>
                <i data-lucide="clock" class="h-5 w-5 text-amber-500"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($pendingAdjustments) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Awaiting approval decision</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Approved</p>
                <i data-lucide="check-circle" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($approvedAdjustments) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Approved stock changes</p>
        </div>

    </div>

    {{-- Adjustments Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Adjustment Register</h2>
            <p class="mt-1 text-sm text-slate-500">
                Search and review stock adjustment records.
            </p>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('stock-adjustments.index') }}"
              class="border-b border-slate-200 bg-slate-50 p-5">

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5">

                <div class="xl:col-span-2">
                    <label for="search" class="mb-2 block text-sm font-medium text-slate-700">
                        Search
                    </label>

                    <div class="relative">
                        <i data-lucide="search"
                           class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>

                        <input type="text"
                               name="search"
                               id="search"
                               value="{{ request('search') }}"
                               placeholder="Adjustment number, reason or description..."
                               class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    </div>
                </div>

                <div>
                    <label for="status" class="mb-2 block text-sm font-medium text-slate-700">
                        Status
                    </label>

                    <select name="status"
                            id="status"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">

                        <option value="">All Statuses</option>
                        <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                        <option value="pending_approval" @selected(request('status') === 'pending_approval')>Pending Approval</option>
                        <option value="approved" @selected(request('status') === 'approved')>Approved</option>
                        <option value="rejected" @selected(request('status') === 'rejected')>Rejected</option>

                    </select>
                </div>

                <div>
                    <label for="adjustment_type" class="mb-2 block text-sm font-medium text-slate-700">
                        Adjustment Type
                    </label>

                    <select name="adjustment_type"
                            id="adjustment_type"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">

                        <option value="">All Types</option>
                        <option value="physical_count" @selected(request('adjustment_type') === 'physical_count')>Physical Count</option>
                        <option value="damage" @selected(request('adjustment_type') === 'damage')>Damage</option>
                        <option value="expiry" @selected(request('adjustment_type') === 'expiry')>Expiry</option>
                        <option value="loss" @selected(request('adjustment_type') === 'loss')>Loss</option>
                        <option value="theft" @selected(request('adjustment_type') === 'theft')>Theft</option>
                        <option value="correction" @selected(request('adjustment_type') === 'correction')>Correction</option>
                        <option value="stock_gain" @selected(request('adjustment_type') === 'stock_gain')>Stock Gain</option>
                        <option value="other" @selected(request('adjustment_type') === 'other')>Other</option>

                    </select>
                </div>

                <div>
                    <label for="date_from" class="mb-2 block text-sm font-medium text-slate-700">
                        From Date
                    </label>

                    <input type="date"
                           name="date_from"
                           id="date_from"
                           value="{{ request('date_from') }}"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label for="date_to" class="mb-2 block text-sm font-medium text-slate-700">
                        To Date
                    </label>

                    <input type="date"
                           name="date_to"
                           id="date_to"
                           value="{{ request('date_to') }}"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

            </div>

            <div class="mt-4 flex flex-wrap items-center gap-2">

                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    Apply Filters
                </button>

                <a href="{{ route('stock-adjustments.index') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-100">
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    Reset
                </a>

            </div>

        </form>

        {{-- Table --}}
        <div class="overflow-x-auto">

            <table class="w-full min-w-[1100px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Adjustment Number</th>
                        <th class="px-5 py-4 font-semibold">Type</th>
                        <th class="px-5 py-4 font-semibold">Reason</th>
                        <th class="px-5 py-4 font-semibold">Items</th>
                        <th class="px-5 py-4 font-semibold">Adjustment Value</th>
                        <th class="px-5 py-4 font-semibold">Requested By</th>
                        <th class="px-5 py-4 font-semibold">Adjustment Date</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        <th class="px-5 py-4 text-right font-semibold">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($adjustments as $adjustment)

                        @php
                            $statusClasses = match($adjustment->status) {
                                'draft' => 'bg-slate-100 text-slate-700',
                                'pending_approval' => 'bg-amber-100 text-amber-800',
                                'approved' => 'bg-green-100 text-green-700',
                                'rejected' => 'bg-red-100 text-red-700',
                                default => 'bg-slate-100 text-slate-700',
                            };

                            $typeLabels = [
                                'physical_count' => 'Physical Count',
                                'damage' => 'Damage',
                                'expiry' => 'Expiry',
                                'loss' => 'Loss',
                                'theft' => 'Theft',
                                'correction' => 'Correction',
                                'stock_gain' => 'Stock Gain',
                                'other' => 'Other',
                            ];
                        @endphp

                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            <td class="px-5 py-4">
                                <a href="{{ route('stock-adjustments.show', $adjustment) }}"
                                   class="font-semibold text-[#1034A6] hover:underline">
                                    {{ $adjustment->adjustment_number }}
                                </a>

                                @if($adjustment->description)
                                    <p class="mt-1 max-w-xs truncate text-xs text-slate-400">
                                        {{ $adjustment->description }}
                                    </p>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $typeLabels[$adjustment->adjustment_type] ?? ucwords(str_replace('_', ' ', $adjustment->adjustment_type)) }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $adjustment->reason ?: '—' }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ number_format($adjustment->items_count ?? $adjustment->items->count()) }}
                            </td>

                            <td class="px-5 py-4 font-medium text-slate-800">
                                KSh {{ number_format((float) $adjustment->total_adjustment_value, 2) }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $adjustment->requester?->name ?? '—' }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $adjustment->adjusted_at?->format('d M Y') ?? '—' }}
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $statusClasses }}">
                                    {{ ucwords(str_replace('_', ' ', $adjustment->status)) }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">

                                    <a href="{{ route('stock-adjustments.show', $adjustment) }}"
                                       title="View Adjustment"
                                       class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:border-[#1034A6] hover:bg-blue-50 hover:text-[#1034A6]">
                                        <i data-lucide="eye" class="h-4 w-4"></i>
                                    </a>

                                    @if($adjustment->status === 'draft')
                                        @can('stock-adjustments.update')
                                            <a href="{{ route('stock-adjustments.edit', $adjustment) }}"
                                               title="Edit Adjustment"
                                               class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:border-amber-400 hover:bg-amber-50 hover:text-amber-700">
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

                                <div class="flex flex-col items-center justify-center">
                                    <div class="mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-slate-100">
                                        <i data-lucide="clipboard-list" class="h-7 w-7 text-slate-400"></i>
                                    </div>

                                    <h3 class="text-sm font-semibold text-slate-800">
                                        No stock adjustments found
                                    </h3>

                                    <p class="mt-1 max-w-md text-sm text-slate-500">
                                        No adjustment records match your search or filters.
                                        Create a new adjustment to record a stock difference.
                                    </p>

                                    @can('stock-adjustments.create')
                                        <a href="{{ route('stock-adjustments.create') }}"
                                           class="mt-4 inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                                            <i data-lucide="plus" class="h-4 w-4"></i>
                                            Create Adjustment
                                        </a>
                                    @endcan
                                </div>

                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- Pagination --}}
        @if($adjustments->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $adjustments->withQueryString()->links() }}
            </div>
        @endif

    </div>

</div>

@endsection
