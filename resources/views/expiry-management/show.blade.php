@extends('layouts.app')

@section('title', 'Expiry Alert Details')

@section('content')
<div class="space-y-6">

    @php
        $batch = $expiryAlert->inventoryBatch;
        $medicine = $batch?->medicine;

        $daysLeft = (int) $expiryAlert->days_until_expiry;

        $statusClasses = match($expiryAlert->status) {
            'open' => 'bg-red-50 text-red-700 ring-red-200',
            'acknowledged' => 'bg-amber-50 text-amber-700 ring-amber-200',
            'resolved' => 'bg-green-50 text-green-700 ring-green-200',
            'dismissed' => 'bg-slate-100 text-slate-600 ring-slate-200',
            default => 'bg-slate-100 text-slate-600 ring-slate-200',
        };

        $batchStatusClasses = match($batch?->status) {
            'active' => 'bg-green-50 text-green-700 ring-green-200',
            'quarantined' => 'bg-amber-50 text-amber-700 ring-amber-200',
            'expired' => 'bg-red-50 text-red-700 ring-red-200',
            default => 'bg-slate-100 text-slate-600 ring-slate-200',
        };
    @endphp

    {{-- Page Header --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('expiry-management.index') }}"
                    class="inline-flex items-center gap-1 text-sm font-medium text-[#1034A6] hover:text-[#0b2785]">
                    <i data-lucide="arrow-left" class="h-4 w-4"></i>
                    Expiry Management
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-sm text-slate-500">Alert Details</span>
            </div>

            <h1 class="mt-3 text-2xl font-bold text-slate-800">
                Expiry Alert Details
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Review the expiry risk, batch information and recorded management actions.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('inventory-batches.show', $batch) }}"
                class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                <i data-lucide="package" class="h-4 w-4"></i>
                View Batch
            </a>

            <a href="{{ route('expiry-management.index') }}"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="list" class="h-4 w-4"></i>
                All Alerts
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

    {{-- Expiry Alert Summary --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Alert Reference</p>
                <i data-lucide="bell" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-xl font-bold text-slate-800">
                EXP-{{ str_pad($expiryAlert->id, 6, '0', STR_PAD_LEFT) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">System-generated alert</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Expiry Date</p>
                <i data-lucide="calendar" class="h-5 w-5 text-[#738BA5]"></i>
            </div>
            <p class="mt-3 text-xl font-bold text-slate-800">
                {{ $expiryAlert->expiry_date?->format('d M Y') ?? '—' }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Manufacturer's batch expiry date</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Expiry Position</p>
                <i data-lucide="clock" class="h-5 w-5 text-orange-600"></i>
            </div>
            <p class="mt-3 text-xl font-bold {{ $daysLeft < 0 ? 'text-red-600' : ($daysLeft <= 30 ? 'text-orange-600' : 'text-slate-800') }}">
                @if($daysLeft < 0)
                    {{ abs($daysLeft) }} Days Overdue
                @elseif($daysLeft === 0)
                    Expires Today
                @else
                    {{ $daysLeft }} Days Left
                @endif
            </p>
            <p class="mt-1 text-xs text-slate-400">Calculated against alert date</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Alert Status</p>
                <i data-lucide="shield-check" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <div class="mt-3">
                <span class="inline-flex items-center rounded-full px-3 py-1.5 text-xs font-semibold ring-1 ring-inset {{ $statusClasses }}">
                    {{ ucfirst(str_replace('_', ' ', $expiryAlert->status)) }}
                </span>
            </div>
            <p class="mt-2 text-xs text-slate-400">Current alert workflow status</p>
        </div>

    </div>

    {{-- Main Information --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        {{-- Medicine and Batch Profile --}}
        <div class="xl:col-span-2 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Medicine & Batch Profile</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Details of the medicine and affected inventory batch.
                </p>
            </div>

            <div class="p-5 space-y-6">

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                        Medicine Information
                    </p>

                    <div class="mt-3 grid grid-cols-1 md:grid-cols-2 gap-5">

                        <div>
                            <p class="text-xs text-slate-500">Medicine Name</p>
                            <p class="mt-1 font-semibold text-slate-800">
                                {{ $medicine?->name ?? 'Medicine unavailable' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Medicine Code</p>
                            <p class="mt-1 font-medium text-slate-700">
                                {{ $medicine?->medicine_code ?? '—' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Generic Name</p>
                            <p class="mt-1 font-medium text-slate-700">
                                {{ $medicine?->generic_name ?? '—' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Strength</p>
                            <p class="mt-1 font-medium text-slate-700">
                                {{ $medicine?->strength ?? '—' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Dosage Form</p>
                            <p class="mt-1 font-medium text-slate-700">
                                {{ $medicine?->dosage_form ?? '—' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Manufacturer</p>
                            <p class="mt-1 font-medium text-slate-700">
                                {{ $medicine?->manufacturer?->name ?? '—' }}
                            </p>
                        </div>

                    </div>
                </div>

                <div class="border-t border-slate-100 pt-5">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                        Batch Information
                    </p>

                    <div class="mt-3 grid grid-cols-1 md:grid-cols-2 gap-5">

                        <div>
                            <p class="text-xs text-slate-500">Internal Batch Code</p>
                            <p class="mt-1 font-semibold text-slate-800">
                                {{ $batch?->batch_code ?? '—' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Manufacturer Batch Number</p>
                            <p class="mt-1 font-medium text-slate-700">
                                {{ $batch?->batch_number ?? '—' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Manufacturing Date</p>
                            <p class="mt-1 font-medium text-slate-700">
                                {{ $batch?->manufacturing_date?->format('d M Y') ?? '—' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Expiry Date</p>
                            <p class="mt-1 font-semibold text-red-600">
                                {{ $batch?->expiry_date?->format('d M Y') ?? '—' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Supplier</p>
                            <p class="mt-1 font-medium text-slate-700">
                                {{ $batch?->supplier?->name ?? 'Not specified' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Batch Status</p>
                            <div class="mt-1">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $batchStatusClasses }}">
                                    {{ ucfirst(str_replace('_', ' ', $batch?->status ?? 'unknown')) }}
                                </span>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </div>

        {{-- Stock Position --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Stock Position</h2>
                <p class="mt-1 text-sm text-slate-500">Current batch quantities and valuation.</p>
            </div>

            <div class="space-y-5 p-5">

                <div>
                    <p class="text-sm text-slate-500">Available Quantity</p>
                    <p class="mt-1 text-2xl font-bold text-slate-800">
                        {{ number_format((float) ($batch?->available_quantity ?? 0), 3) }}
                    </p>
                    <p class="text-xs text-slate-400">
                        {{ $medicine?->base_unit ?? 'Units' }}
                    </p>
                </div>

                <div class="border-t border-slate-100 pt-4">
                    <p class="text-sm text-slate-500">Reserved Quantity</p>
                    <p class="mt-1 text-xl font-bold text-slate-800">
                        {{ number_format((float) ($batch?->reserved_quantity ?? 0), 3) }}
                    </p>
                </div>

                <div class="border-t border-slate-100 pt-4">
                    <p class="text-sm text-slate-500">Received Quantity</p>
                    <p class="mt-1 text-xl font-bold text-slate-800">
                        {{ number_format((float) ($batch?->received_quantity ?? 0), 3) }}
                    </p>
                </div>

                <div class="border-t border-slate-100 pt-4">
                    <p class="text-sm text-slate-500">Purchase Price per Unit</p>
                    <p class="mt-1 text-lg font-semibold text-slate-800">
                        KSh {{ number_format((float) ($batch?->purchase_price ?? 0), 2) }}
                    </p>
                </div>

                <div class="rounded-lg border border-red-100 bg-red-50 p-4">
                    <p class="text-xs font-medium text-red-700">Estimated Available Stock Value</p>
                    <p class="mt-2 text-xl font-bold text-red-700">
                        KSh {{ number_format((float) $expiryAlert->estimated_stock_value, 2) }}
                    </p>
                    <p class="mt-1 text-xs text-red-600">
                        Based on the purchase price recorded in the alert.
                    </p>
                </div>

            </div>
        </div>

    </div>

    {{-- Alert Information --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Alert Information</h2>
            <p class="mt-1 text-sm text-slate-500">
                Alert generation and acknowledgement history.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 p-5">

            <div>
                <p class="text-xs text-slate-500">Alert Type</p>
                <p class="mt-1 font-semibold {{ $expiryAlert->alert_type === 'expired' ? 'text-red-600' : 'text-orange-600' }}">
                    {{ $expiryAlert->alert_type === 'expired' ? 'Expired Batch' : 'Expiring Soon' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-500">Alert Generated</p>
                <p class="mt-1 font-medium text-slate-700">
                    {{ $expiryAlert->alerted_at?->format('d M Y, H:i') ?? $expiryAlert->created_at?->format('d M Y, H:i') ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-500">Last Updated</p>
                <p class="mt-1 font-medium text-slate-700">
                    {{ $expiryAlert->updated_at?->format('d M Y, H:i') ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-500">Acknowledged By</p>
                <p class="mt-1 font-medium text-slate-700">
                    {{ $expiryAlert->acknowledger?->name ?? 'Not acknowledged' }}
                </p>
                @if($expiryAlert->acknowledged_at)
                    <p class="mt-1 text-xs text-slate-400">
                        {{ $expiryAlert->acknowledged_at->format('d M Y, H:i') }}
                    </p>
                @endif
            </div>

            <div>
                <p class="text-xs text-slate-500">Resolved By</p>
                <p class="mt-1 font-medium text-slate-700">
                    {{ $expiryAlert->resolver?->name ?? 'Not resolved' }}
                </p>
                @if($expiryAlert->resolved_at)
                    <p class="mt-1 text-xs text-slate-400">
                        {{ $expiryAlert->resolved_at->format('d M Y, H:i') }}
                    </p>
                @endif
            </div>

            <div>
                <p class="text-xs text-slate-500">Alert Record ID</p>
                <p class="mt-1 font-medium text-slate-700">
                    #{{ $expiryAlert->id }}
                </p>
            </div>

        </div>

        @if($expiryAlert->notes)
            <div class="border-t border-slate-100 p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Alert Notes
                </p>
                <p class="mt-2 whitespace-pre-line text-sm text-slate-700">
                    {{ $expiryAlert->notes }}
                </p>
            </div>
        @endif

    </div>

    {{-- Alert Actions --}}
    @if(in_array($expiryAlert->status, ['open', 'acknowledged'], true))
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Expiry Alert Actions</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Record review and resolution of this expiry alert.
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 p-5">

                @if($expiryAlert->status === 'open')
                    <form method="POST"
                        action="{{ route('expiry-management.acknowledge', $expiryAlert) }}"
                        class="space-y-3">

                        @csrf
                        @method('PATCH')

                        <div>
                            <h3 class="text-sm font-semibold text-slate-800">
                                Acknowledge Alert
                            </h3>
                            <p class="mt-1 text-xs text-slate-500">
                                Confirm that the expiry risk has been reviewed.
                            </p>
                        </div>

                        <div>
                            <label for="acknowledge_notes"
                                class="mb-1.5 block text-xs font-semibold text-slate-600">
                                Review Notes
                            </label>
                            <textarea name="notes" id="acknowledge_notes" rows="3"
                                maxlength="2000"
                                placeholder="Enter your review observations..."
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]"></textarea>
                        </div>

                        <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                            <i data-lucide="check-circle" class="h-4 w-4"></i>
                            Acknowledge Alert
                        </button>

                    </form>
                @endif

                <form method="POST"
                    action="{{ route('expiry-management.resolve', $expiryAlert) }}"
                    class="space-y-3">

                    @csrf
                    @method('PATCH')

                    <div>
                        <h3 class="text-sm font-semibold text-slate-800">
                            Resolve Alert
                        </h3>
                        <p class="mt-1 text-xs text-slate-500">
                            Record the reason this alert is considered resolved.
                        </p>
                    </div>

                    <div>
                        <label for="resolve_notes"
                            class="mb-1.5 block text-xs font-semibold text-slate-600">
                            Resolution Notes
                        </label>
                        <textarea name="notes" id="resolve_notes" rows="3"
                            maxlength="2000"
                            placeholder="Explain how this expiry alert was resolved..."
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]"></textarea>
                    </div>

                    <button type="submit"
                        onclick="return confirm('Are you sure you want to resolve this expiry alert?');"
                        class="inline-flex items-center justify-center gap-2 rounded-lg border border-green-600 bg-white px-5 py-2.5 text-sm font-semibold text-green-700 transition-colors hover:bg-green-50 focus:outline-none focus:ring-2 focus:ring-green-600 focus:ring-offset-2">
                        <i data-lucide="check-check" class="h-4 w-4"></i>
                        Resolve Alert
                    </button>

                </form>

            </div>
        </div>
    @endif

    {{-- Expiry Action History --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Expiry Action History</h2>
            <p class="mt-1 text-sm text-slate-500">
                Quarantine, write-off, return and other recorded batch actions.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Action Date</th>
                        <th class="px-5 py-4 font-semibold">Action Type</th>
                        <th class="px-5 py-4 font-semibold">Reference</th>
                        <th class="px-5 py-4 text-right font-semibold">Quantity</th>
                        <th class="px-5 py-4 text-right font-semibold">Value</th>
                        <th class="px-5 py-4 font-semibold">Performed By</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse($expiryActions as $action)
                        <tr class="transition-colors hover:bg-slate-50">
                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                {{ $action->action_at?->format('d M Y, H:i') ?? '—' }}
                            </td>

                            <td class="px-5 py-4">
                                <span class="font-semibold text-slate-700">
                                    {{ ucfirst(str_replace('_', ' ', $action->action_type)) }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $action->reference_number ?? '—' }}
                            </td>

                            <td class="px-5 py-4 text-right font-medium text-slate-700">
                                {{ number_format((float) $action->quantity, 3) }}
                            </td>

                            <td class="px-5 py-4 text-right font-medium text-slate-700">
                                KSh {{ number_format((float) $action->total_value, 2) }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $action->performer?->name ?? '—' }}
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                    {{ ucfirst($action->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-sm text-slate-500">
                                No expiry management actions have been recorded for this batch.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

    </div>

    {{-- Stock Movement History --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Stock Movement History</h2>
            <p class="mt-1 text-sm text-slate-500">
                Recent stock movements associated with this batch.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Movement Number</th>
                        <th class="px-5 py-4 font-semibold">Movement Date</th>
                        <th class="px-5 py-4 font-semibold">Movement Type</th>
                        <th class="px-5 py-4 text-right font-semibold">Stock In</th>
                        <th class="px-5 py-4 text-right font-semibold">Stock Out</th>
                        <th class="px-5 py-4 text-right font-semibold">Balance</th>
                        <th class="px-5 py-4 font-semibold">Performed By</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse($stockMovements as $movement)
                        <tr class="transition-colors hover:bg-slate-50">

                            <td class="px-5 py-4">
                                <a href="{{ route('stock-movements.show', $movement) }}"
                                    class="font-semibold text-[#1034A6] hover:underline">
                                    {{ $movement->movement_number }}
                                </a>
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                {{ $movement->movement_date?->format('d M Y, H:i') ?? '—' }}
                            </td>

                            <td class="px-5 py-4 text-slate-700">
                                {{ ucfirst(str_replace('_', ' ', $movement->movement_type)) }}
                            </td>

                            <td class="px-5 py-4 text-right font-medium text-green-700">
                                {{ number_format((float) $movement->quantity_in, 3) }}
                            </td>

                            <td class="px-5 py-4 text-right font-medium text-red-600">
                                {{ number_format((float) $movement->quantity_out, 3) }}
                            </td>

                            <td class="px-5 py-4 text-right font-semibold text-slate-800">
                                {{ number_format((float) $movement->quantity_after, 3) }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $movement->performer?->name ?? '—' }}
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

</div>
@endsection
