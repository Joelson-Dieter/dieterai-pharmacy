@extends('layouts.app')

@section('title', 'Expiry Management')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Expiry Management</h1>
            <p class="mt-1 text-sm text-slate-500">
                Monitor medicine batches approaching expiry, expired stock and expiry alerts.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('expiry-management.refresh') }}">
                @csrf
                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg border border-[#1034A6] bg-white px-4 py-3 text-sm font-semibold text-[#1034A6] transition-colors duration-200 hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                    <i data-lucide="refresh-cw" class="h-4 w-4"></i>
                    Refresh Alerts
                </button>
            </form>

            <a href="{{ route('inventory.index') }}"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="boxes" class="h-4 w-4"></i>
                Inventory
            </a>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="flex items-start gap-3 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            <i data-lucide="check-circle" class="mt-0.5 h-5 w-5 shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <i data-lucide="alert-circle" class="mt-0.5 h-5 w-5 shrink-0"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <div class="mb-2 font-semibold">Please correct the following:</div>
            <ul class="list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Expiry Overview --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Expired Batches</p>
                <i data-lucide="alert-octagon" class="h-5 w-5 text-red-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($expiredBatches) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Batches past their expiry date</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Expiring in 30 Days</p>
                <i data-lucide="calendar-clock" class="h-5 w-5 text-orange-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($expiringWithin30Days) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Immediate attention required</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Expiring in 60 Days</p>
                <i data-lucide="calendar-days" class="h-5 w-5 text-amber-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($expiringWithin60Days) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Expiring within 31–60 days</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Expiring in 90 Days</p>
                <i data-lucide="calendar-check" class="h-5 w-5 text-[#738BA5]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($expiringWithin90Days) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Expiring within 61–90 days</p>
        </div>

    </div>

    {{-- Alert Status Summary --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Total Alerts</p>
            <p class="mt-2 text-2xl font-bold text-slate-800">
                {{ number_format($totalAlerts) }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Open Alerts</p>
            <p class="mt-2 text-2xl font-bold text-red-600">
                {{ number_format($openAlerts) }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Acknowledged</p>
            <p class="mt-2 text-2xl font-bold text-amber-600">
                {{ number_format($acknowledgedAlerts) }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Resolved Alerts</p>
            <p class="mt-2 text-2xl font-bold text-green-600">
                {{ number_format($resolvedAlerts) }}
            </p>
        </div>

    </div>

    {{-- Stock Exposure --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

        <div class="rounded-xl border border-red-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">Expired Stock Value</p>
                    <p class="mt-2 text-2xl font-bold text-red-600">
                        KSh {{ number_format((float) $expiredStockValue, 2) }}
                    </p>
                </div>
                <div class="rounded-lg bg-red-50 p-3">
                    <i data-lucide="package-x" class="h-6 w-6 text-red-600"></i>
                </div>
            </div>
            <p class="mt-2 text-xs text-slate-400">
                Estimated purchase value of available expired stock.
            </p>
        </div>

        <div class="rounded-xl border border-amber-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">Expiring Stock Value</p>
                    <p class="mt-2 text-2xl font-bold text-amber-600">
                        KSh {{ number_format((float) $expiringStockValue, 2) }}
                    </p>
                </div>
                <div class="rounded-lg bg-amber-50 p-3">
                    <i data-lucide="package-alert" class="h-6 w-6 text-amber-600"></i>
                </div>
            </div>
            <p class="mt-2 text-xs text-slate-400">
                Estimated purchase value of stock expiring within 90 days.
            </p>
        </div>

    </div>

    {{-- Expiry Alerts Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Expiry Alerts</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Review medicine batches requiring expiry monitoring and action.
                    </p>
                </div>

                <span class="text-sm text-slate-500">
                    {{ $alerts->total() }} records found
                </span>
            </div>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('expiry-management.index') }}"
            class="border-b border-slate-200 bg-slate-50 p-5">

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">

                <div class="lg:col-span-2">
                    <label for="search" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Search
                    </label>
                    <div class="relative">
                        <i data-lucide="search"
                            class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" name="search" id="search"
                            value="{{ $search }}"
                            placeholder="Medicine, batch code or batch number"
                            class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-9 pr-3 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    </div>
                </div>

                <div>
                    <label for="status" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Alert Status
                    </label>
                    <select name="status" id="status"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All statuses</option>
                        <option value="open" @selected($status === 'open')>Open</option>
                        <option value="acknowledged" @selected($status === 'acknowledged')>Acknowledged</option>
                        <option value="resolved" @selected($status === 'resolved')>Resolved</option>
                        <option value="dismissed" @selected($status === 'dismissed')>Dismissed</option>
                    </select>
                </div>

                <div>
                    <label for="alert_type" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Alert Type
                    </label>
                    <select name="alert_type" id="alert_type"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All types</option>
                        <option value="expired" @selected($alertType === 'expired')>Expired</option>
                        <option value="expiring_soon" @selected($alertType === 'expiring_soon')>Expiring Soon</option>
                    </select>
                </div>

                <div>
                    <label for="date_from" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Expiry From
                    </label>
                    <input type="date" name="date_from" id="date_from"
                        value="{{ $dateFrom }}"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label for="date_to" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Expiry To
                    </label>
                    <input type="date" name="date_to" id="date_to"
                        value="{{ $dateTo }}"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

            </div>

            <div class="mt-4 flex flex-wrap items-center gap-2">
                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    Apply Filters
                </button>

                <a href="{{ route('expiry-management.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-100">
                    <i data-lucide="x-circle" class="h-4 w-4"></i>
                    Clear Filters
                </a>
            </div>
        </form>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Medicine</th>
                        <th class="px-5 py-4 font-semibold">Batch Details</th>
                        <th class="px-5 py-4 font-semibold">Expiry Date</th>
                        <th class="px-5 py-4 font-semibold">Days Left</th>
                        <th class="px-5 py-4 font-semibold text-right">Available Qty</th>
                        <th class="px-5 py-4 font-semibold text-right">Stock Value</th>
                        <th class="px-5 py-4 font-semibold">Alert Type</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        <th class="px-5 py-4 text-right font-semibold">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($alerts as $alert)
                        @php
                            $batch = $alert->inventoryBatch;
                            $medicine = $batch?->medicine;
                            $daysLeft = $alert->days_until_expiry;

                            $statusClasses = match($alert->status) {
                                'open' => 'bg-red-50 text-red-700 ring-red-200',
                                'acknowledged' => 'bg-amber-50 text-amber-700 ring-amber-200',
                                'resolved' => 'bg-green-50 text-green-700 ring-green-200',
                                'dismissed' => 'bg-slate-100 text-slate-600 ring-slate-200',
                                default => 'bg-slate-100 text-slate-600 ring-slate-200',
                            };

                            $typeClasses = $alert->alert_type === 'expired'
                                ? 'bg-red-50 text-red-700'
                                : 'bg-orange-50 text-orange-700';
                        @endphp

                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            <td class="px-5 py-4">
                                @if($medicine)
                                    <div class="font-semibold text-slate-800">
                                        {{ $medicine->name }}
                                    </div>
                                    <div class="mt-1 text-xs text-slate-500">
                                        {{ $medicine->medicine_code }}
                                    </div>
                                    @if($medicine->generic_name)
                                        <div class="mt-1 text-xs text-slate-400">
                                            {{ $medicine->generic_name }}
                                        </div>
                                    @endif
                                @else
                                    <span class="text-sm text-slate-400">Medicine unavailable</span>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-700">
                                    {{ $batch?->batch_code ?? '—' }}
                                </div>
                                <div class="mt-1 text-xs text-slate-500">
                                    Manufacturer: {{ $batch?->batch_number ?? '—' }}
                                </div>
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="font-medium text-slate-700">
                                    {{ $alert->expiry_date?->format('d M Y') ?? '—' }}
                                </span>
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap">
                                @if($daysLeft < 0)
                                    <span class="font-semibold text-red-600">
                                        {{ abs($daysLeft) }} days overdue
                                    </span>
                                @elseif($daysLeft === 0)
                                    <span class="font-semibold text-red-600">Expires today</span>
                                @else
                                    <span class="font-semibold {{ $daysLeft <= 30 ? 'text-orange-600' : 'text-slate-700' }}">
                                        {{ $daysLeft }} days
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <span class="font-semibold text-slate-700">
                                    {{ number_format((float) $alert->available_quantity, 3) }}
                                </span>
                                <span class="text-xs text-slate-400">
                                    {{ $batch?->medicine?->base_unit ?? '' }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-right whitespace-nowrap font-medium text-slate-700">
                                KSh {{ number_format((float) $alert->estimated_stock_value, 2) }}
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $typeClasses }}">
                                    {{ $alert->alert_type === 'expired' ? 'Expired' : 'Expiring Soon' }}
                                </span>
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClasses }}">
                                    {{ ucfirst(str_replace('_', ' ', $alert->status)) }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <a href="{{ route('expiry-management.show', $alert) }}"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-[#1034A6] transition-colors hover:bg-blue-50">
                                    <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                    View
                                </a>
                            </td>

                        </tr>

                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-16 text-center">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                                    <i data-lucide="calendar-check" class="h-6 w-6 text-slate-400"></i>
                                </div>
                                <h3 class="mt-4 text-sm font-semibold text-slate-700">
                                    No expiry alerts found
                                </h3>
                                <p class="mt-1 text-sm text-slate-500">
                                    Refresh alerts to scan inventory batches for expiry risks.
                                </p>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($alerts->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $alerts->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
