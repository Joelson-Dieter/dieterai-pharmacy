@extends('layouts.app')

@section('title', 'Stock Reconciliation Details')

@section('content')
<div class="space-y-6">

    @php
        $statusStyles = [
            'draft' => 'bg-slate-100 text-slate-700',
            'counting' => 'bg-blue-50 text-blue-700',
            'submitted' => 'bg-indigo-50 text-indigo-700',
            'under_review' => 'bg-amber-50 text-amber-700',
            'adjustment_pending' => 'bg-orange-50 text-orange-700',
            'completed' => 'bg-green-50 text-green-700',
            'rejected' => 'bg-red-50 text-red-700',
            'cancelled' => 'bg-slate-100 text-slate-500',
        ];

        $statusLabels = [
            'draft' => 'Draft',
            'counting' => 'Counting in Progress',
            'submitted' => 'Submitted for Review',
            'under_review' => 'Under Review',
            'adjustment_pending' => 'Adjustment Pending',
            'completed' => 'Completed',
            'rejected' => 'Rejected',
            'cancelled' => 'Cancelled',
        ];

        $typeLabels = [
            'full' => 'Full Stock Count',
            'category' => 'Category Reconciliation',
            'medicine' => 'Selected Medicines',
            'spot' => 'Spot Check',
            'cycle' => 'Cycle Count',
        ];

        $totalItems = $reconciliation->items->count();
        $countedItems = $reconciliation->items->where('count_status', 'counted')->count();
        $pendingItems = $reconciliation->items->where('count_status', 'pending')->count();
        $recountItems = $reconciliation->items->where('count_status', 'recount_required')->count();
        $varianceItems = $reconciliation->items
            ->filter(fn ($item) => $item->hasVariance())
            ->count();

        $progress = $totalItems > 0
            ? min(100, ($countedItems / $totalItems) * 100)
            : 0;

        $isCounting = $reconciliation->status === 'counting';
        $isReviewing = $reconciliation->status === 'under_review';
        $canCount = $isCounting;
        $canReview = $isReviewing;

        // Blind counts conceal system quantities while physical counting is underway.
        $hideSystemQuantities = $reconciliation->blind_count && $isCounting;

        $canSeeVariances = in_array($reconciliation->status, [
            'submitted',
            'under_review',
            'adjustment_pending',
            'completed',
            'rejected',
        ], true);
    @endphp

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-bold text-slate-800">
                    {{ $reconciliation->reconciliation_number }}
                </h1>

                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $statusStyles[$reconciliation->status] ?? 'bg-slate-100 text-slate-600' }}">
                    {{ $statusLabels[$reconciliation->status] ?? ucfirst(str_replace('_', ' ', $reconciliation->status)) }}
                </span>
            </div>

            <p class="mt-1 text-sm text-slate-500">
                {{ $reconciliation->title }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('stock-reconciliations.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back
            </a>

            @if($reconciliation->status === 'draft')
                @can('inventory.update')
                    <form method="POST"
                          action="{{ route('stock-reconciliations.start', $reconciliation) }}"
                          onsubmit="return confirm('Start this reconciliation and capture the current inventory quantities?');">
                        @csrf

                        <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                            <i data-lucide="play" class="h-4 w-4"></i>
                            Start Counting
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
                <i data-lucide="check-circle" class="h-5 w-5 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <div class="flex items-center gap-2">
                <i data-lucide="alert-circle" class="h-5 w-5 shrink-0"></i>
                <span>{{ session('error') }}</span>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <div class="font-semibold">Please correct the following errors:</div>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Batches</p>
                <div class="rounded-lg bg-blue-50 p-2">
                    <i data-lucide="package" class="h-5 w-5 text-[#1034A6]"></i>
                </div>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalItems) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Inventory batches included</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Counted</p>
                <div class="rounded-lg bg-green-50 p-2">
                    <i data-lucide="check-circle" class="h-5 w-5 text-green-600"></i>
                </div>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($countedItems) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">
                {{ number_format($pendingItems) }} pending
                @if($recountItems > 0)
                    · {{ number_format($recountItems) }} recount required
                @endif
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Discrepancies</p>
                <div class="rounded-lg bg-amber-50 p-2">
                    <i data-lucide="alert-triangle" class="h-5 w-5 text-amber-600"></i>
                </div>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($canSeeVariances ? $varianceItems : 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">
                @if($canSeeVariances)
                    Batches with stock differences
                @else
                    Revealed after submission for review
                @endif
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Variance Value</p>
                <div class="rounded-lg bg-indigo-50 p-2">
                    <i data-lucide="wallet" class="h-5 w-5 text-indigo-600"></i>
                </div>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                @if($canSeeVariances)
                    KSh {{ number_format((float) $reconciliation->total_variance_value, 2) }}
                @else
                    —
                @endif
            </p>
            <p class="mt-1 text-xs text-slate-400">Value of stock differences</p>
        </div>

    </div>

    {{-- Reconciliation Information --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Reconciliation Information</h2>
            <p class="mt-1 text-sm text-slate-500">
                Details, assignment and workflow history.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-6 p-5 md:grid-cols-2 xl:grid-cols-3">

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Reconciliation Type</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $typeLabels[$reconciliation->reconciliation_type] ?? ucfirst($reconciliation->reconciliation_type) }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Medicine Category</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $reconciliation->category?->name ?? 'All applicable categories' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Counting Method</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $reconciliation->blind_count ? 'Blind Count' : 'Standard Count' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Created By</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $reconciliation->creator?->name ?? 'System' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Assigned To</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $reconciliation->assignee?->name ?? 'Not assigned' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Created On</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $reconciliation->created_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>

            @if($reconciliation->started_at)
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Started At</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">
                        {{ $reconciliation->started_at->format('d M Y, h:i A') }}
                    </p>
                </div>
            @endif

            @if($reconciliation->submitted_at)
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Submitted At</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">
                        {{ $reconciliation->submitted_at->format('d M Y, h:i A') }}
                    </p>
                </div>
            @endif

            @if($reconciliation->reviewed_at)
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Reviewed At</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">
                        {{ $reconciliation->reviewed_at->format('d M Y, h:i A') }}
                    </p>
                </div>
            @endif

            @if($reconciliation->completed_at)
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Completed At</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">
                        {{ $reconciliation->completed_at->format('d M Y, h:i A') }}
                    </p>
                </div>
            @endif

        </div>

        @if($reconciliation->description || $reconciliation->counting_instructions)
            <div class="grid grid-cols-1 gap-5 border-t border-slate-100 p-5 md:grid-cols-2">

                @if($reconciliation->description)
                    <div>
                        <h3 class="text-sm font-semibold text-slate-700">Description</h3>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">
                            {{ $reconciliation->description }}
                        </p>
                    </div>
                @endif

                @if($reconciliation->counting_instructions)
                    <div>
                        <h3 class="text-sm font-semibold text-slate-700">Counting Instructions</h3>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">
                            {{ $reconciliation->counting_instructions }}
                        </p>
                    </div>
                @endif

            </div>
        @endif
    </div>

    {{-- Counting Progress --}}
    @if($totalItems > 0)
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Counting Progress</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ number_format($countedItems) }} of {{ number_format($totalItems) }} batches counted
                    </p>
                </div>

                <span class="text-lg font-bold text-[#1034A6]">
                    {{ number_format($progress, 0) }}%
                </span>
            </div>

            <div class="mt-4 h-3 overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-[#1034A6] transition-all duration-300"
                     style="width: {{ $progress }}%">
                </div>
            </div>

            <div class="mt-3 flex flex-wrap gap-4 text-xs text-slate-500">
                <span>{{ number_format($countedItems) }} counted</span>
                <span>{{ number_format($pendingItems) }} pending</span>
                <span>{{ number_format($recountItems) }} recount required</span>
            </div>
        </div>
    @endif

    {{-- Inventory Count Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Inventory Batch Count</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Record physical quantities separately for every inventory batch.
                    </p>
                </div>

                @if($hideSystemQuantities)
                    <span class="inline-flex items-center gap-2 rounded-lg bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700">
                        <i data-lucide="eye-off" class="h-4 w-4"></i>
                        Blind counting enabled
                    </span>
                @endif
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Medicine</th>
                        <th class="px-5 py-4 font-semibold">Batch Number</th>
                        <th class="px-5 py-4 font-semibold">Expiry Date</th>

                        @unless($hideSystemQuantities)
                            <th class="px-5 py-4 text-right font-semibold">System Available</th>
                            <th class="px-5 py-4 text-right font-semibold">Reserved</th>
                            <th class="px-5 py-4 text-right font-semibold">System Physical</th>
                        @endunless

                        <th class="px-5 py-4 text-right font-semibold">Physical Count</th>

                        @if($canSeeVariances)
                            <th class="px-5 py-4 text-right font-semibold">Variance</th>
                            <th class="px-5 py-4 text-right font-semibold">Variance Value</th>
                        @endif

                        <th class="px-5 py-4 font-semibold">Count Status</th>
                        <th class="px-5 py-4 text-right font-semibold">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($reconciliation->items as $item)

                        @php
                            $itemStatusStyles = [
                                'pending' => 'bg-slate-100 text-slate-600',
                                'counted' => 'bg-green-50 text-green-700',
                                'recount_required' => 'bg-amber-50 text-amber-700',
                            ];

                            $itemStatusLabels = [
                                'pending' => 'Pending Count',
                                'counted' => 'Counted',
                                'recount_required' => 'Recount Required',
                            ];

                            $itemCanCount = $canCount && $item->count_status === 'pending';
                            $itemNeedsRecount = $canCount && $item->count_status === 'recount_required';
                            $itemCanRequestRecount = $canReview && $item->count_status === 'counted';
                        @endphp

                        <tr class="align-top transition-colors duration-150 hover:bg-slate-50">

                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-800">
                                    {{ $item->medicine?->name ?? 'Medicine unavailable' }}
                                </div>
                                <div class="mt-1 text-xs text-slate-500">
                                    {{ $item->medicine?->medicine_code ?? '—' }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <span class="font-medium text-slate-700">
                                    {{ $item->batch_number }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $item->expiry_date?->format('d M Y') ?? '—' }}
                            </td>

                            @unless($hideSystemQuantities)
                                <td class="px-5 py-4 text-right tabular-nums text-slate-700">
                                    {{ number_format((float) $item->system_available_quantity, 3) }}
                                </td>

                                <td class="px-5 py-4 text-right tabular-nums text-slate-700">
                                    {{ number_format((float) $item->reserved_quantity, 3) }}
                                </td>

                                <td class="px-5 py-4 text-right font-semibold tabular-nums text-slate-800">
                                    {{ number_format((float) $item->system_physical_quantity, 3) }}
                                </td>
                            @endunless

                            <td class="px-5 py-4 text-right">
                                @if($item->final_count_quantity !== null)
                                    <span class="font-semibold tabular-nums text-slate-800">
                                        {{ number_format((float) $item->final_count_quantity, 3) }}
                                    </span>

                                    @if($item->recount_quantity !== null)
                                        <div class="mt-1 text-xs text-indigo-600">
                                            Recount: {{ number_format((float) $item->recount_quantity, 3) }}
                                        </div>
                                    @endif
                                @else
                                    <span class="text-slate-400">Not counted</span>
                                @endif
                            </td>

                            @if($canSeeVariances)
                                <td class="px-5 py-4 text-right">
                                    @if($item->variance_quantity !== null)
                                        @php
                                            $variance = (float) $item->variance_quantity;
                                        @endphp

                                        <span class="font-semibold tabular-nums {{ $variance < 0 ? 'text-red-600' : ($variance > 0 ? 'text-green-600' : 'text-slate-600') }}">
                                            {{ $variance > 0 ? '+' : '' }}{{ number_format($variance, 3) }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-right font-medium tabular-nums text-slate-700">
                                    @if($item->variance_value !== null)
                                        KSh {{ number_format((float) $item->variance_value, 2) }}
                                    @else
                                        —
                                    @endif
                                </td>
                            @endif

                            <td class="px-5 py-4">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $itemStatusStyles[$item->count_status] ?? 'bg-slate-100 text-slate-600' }}">
                                    {{ $itemStatusLabels[$item->count_status] ?? ucfirst(str_replace('_', ' ', $item->count_status)) }}
                                </span>

                                @if($item->counted_by)
                                    <div class="mt-1 text-xs text-slate-400">
                                        By {{ $item->counter?->name ?? 'User' }}
                                    </div>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-right">

                                @if($itemCanCount || $itemNeedsRecount)
                                    <button type="button"
                                            onclick="openCountModal('count-modal-{{ $item->id }}')"
                                            class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#1034A6] px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-[#0b2785]">
                                        <i data-lucide="edit-3" class="h-3.5 w-3.5"></i>
                                        {{ $itemNeedsRecount ? 'Record Recount' : 'Record Count' }}
                                    </button>
                                @elseif($itemCanRequestRecount)
                                    <button type="button"
                                            onclick="openCountModal('recount-request-{{ $item->id }}')"
                                            class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-amber-300 px-3 py-2 text-xs font-semibold text-amber-700 transition-colors hover:bg-amber-50">
                                        <i data-lucide="refresh-cw" class="h-3.5 w-3.5"></i>
                                        Request Recount
                                    </button>
                                @else
                                    <span class="text-xs text-slate-400">No action</span>
                                @endif

                            </td>
                        </tr>

                        {{-- Count / Recount Dialog --}}
                        @if($itemCanCount || $itemNeedsRecount)
                            <tr id="count-modal-{{ $item->id }}" class="hidden bg-blue-50/50">
                                <td colspan="{{ $canSeeVariances ? 10 : ($hideSystemQuantities ? 6 : 8) }}"
                                    class="px-5 py-5">

                                    <form method="POST"
                                          action="{{ $itemNeedsRecount
                                              ? route('stock-reconciliations.items.recount', [$reconciliation, $item])
                                              : route('stock-reconciliations.items.count', [$reconciliation, $item]) }}"
                                          class="mx-auto max-w-2xl space-y-4">

                                        @csrf

                                        <div>
                                            <h3 class="text-sm font-semibold text-slate-800">
                                                {{ $itemNeedsRecount ? 'Record Physical Recount' : 'Record Physical Stock Count' }}
                                            </h3>

                                            <p class="mt-1 text-xs text-slate-500">
                                                {{ $item->medicine?->name }} · Batch {{ $item->batch_number }}
                                            </p>
                                        </div>

                                        <div>
                                            <label for="quantity-{{ $item->id }}"
                                                   class="mb-2 block text-sm font-medium text-slate-700">
                                                Physical Quantity <span class="text-red-500">*</span>
                                            </label>

                                            <input type="number"
                                                   name="quantity"
                                                   id="quantity-{{ $item->id }}"
                                                   required
                                                   min="{{ number_format((float) $item->reserved_quantity, 3, '.', '') }}"
                                                   step="0.001"
                                                   inputmode="decimal"
                                                   placeholder="Enter actual physical quantity"
                                                   class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">

                                            <p class="mt-1 text-xs text-slate-500">
                                                The physical quantity must include stock already reserved.
                                            </p>
                                        </div>

                                        <div>
                                            <label for="notes-{{ $item->id }}"
                                                   class="mb-2 block text-sm font-medium text-slate-700">
                                                Counting Notes
                                            </label>

                                            <textarea name="notes"
                                                      id="notes-{{ $item->id }}"
                                                      rows="2"
                                                      maxlength="2000"
                                                      placeholder="Optional notes about this count..."
                                                      class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]"></textarea>
                                        </div>

                                        <div class="flex flex-wrap justify-end gap-2">
                                            <button type="button"
                                                    onclick="closeCountModal('count-modal-{{ $item->id }}')"
                                                    class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                                                Close
                                            </button>

                                            <button type="submit"
                                                    class="inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#0b2785]">
                                                <i data-lucide="save" class="h-4 w-4"></i>
                                                {{ $itemNeedsRecount ? 'Save Recount' : 'Save Count' }}
                                            </button>
                                        </div>

                                    </form>
                                </td>
                            </tr>
                        @endif

                        {{-- Recount Request Dialog --}}
                        @if($itemCanRequestRecount)
                            <tr id="recount-request-{{ $item->id }}" class="hidden bg-amber-50/50">
                                <td colspan="{{ $canSeeVariances ? 10 : 8 }}"
                                    class="px-5 py-5">

                                    <form method="POST"
                                          action="{{ route('stock-reconciliations.items.request-recount', [$reconciliation, $item]) }}"
                                          class="mx-auto max-w-2xl space-y-4">

                                        @csrf

                                        <div>
                                            <h3 class="text-sm font-semibold text-slate-800">
                                                Request Batch Recount
                                            </h3>
                                            <p class="mt-1 text-xs text-slate-500">
                                                The reconciliation will return to counting so the selected batch can be recounted.
                                            </p>
                                        </div>

                                        <div>
                                            <label for="recount-reason-{{ $item->id }}"
                                                   class="mb-2 block text-sm font-medium text-slate-700">
                                                Reason for Recount
                                            </label>

                                            <textarea name="reason"
                                                      id="recount-reason-{{ $item->id }}"
                                                      rows="3"
                                                      maxlength="2000"
                                                      placeholder="Explain why another count is required..."
                                                      class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]"></textarea>
                                        </div>

                                        <div class="flex flex-wrap justify-end gap-2">
                                            <button type="button"
                                                    onclick="closeCountModal('recount-request-{{ $item->id }}')"
                                                    class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                                                Close
                                            </button>

                                            <button type="submit"
                                                    class="inline-flex items-center gap-2 rounded-lg bg-amber-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-amber-700">
                                                <i data-lucide="refresh-cw" class="h-4 w-4"></i>
                                                Request Recount
                                            </button>
                                        </div>

                                    </form>
                                </td>
                            </tr>
                        @endif

                    @empty
                        <tr>
                            <td colspan="10" class="px-5 py-16 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-slate-100">
                                    <i data-lucide="package-search" class="h-7 w-7 text-slate-400"></i>
                                </div>

                                <h3 class="mt-4 text-sm font-semibold text-slate-800">
                                    No inventory batches available
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    Start the reconciliation to generate its inventory batch count list.
                                </p>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-100 px-5 py-3">
            <p class="text-xs text-slate-400">
                {{ number_format($totalItems) }} inventory batch records
            </p>
        </div>
    </div>

    {{-- Review and Submission Actions --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">

        {{-- Counting Workflow --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Counting Workflow</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Submit completed physical counts for independent review.
                </p>
            </div>

            <div class="space-y-4 p-5">

                @if($isCounting)
                    <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                        <div class="flex items-start gap-3">
                            <i data-lucide="clipboard-check" class="mt-0.5 h-5 w-5 text-[#1034A6]"></i>
                            <div>
                                <p class="text-sm font-semibold text-slate-800">Counting in progress</p>
                                <p class="mt-1 text-sm text-slate-600">
                                    Record every batch quantity and complete any outstanding recounts before submitting.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-500">Outstanding counts</span>
                        <span class="font-semibold text-slate-800">
                            {{ number_format($pendingItems + $recountItems) }}
                        </span>
                    </div>

                    @can('inventory.update')
                        <form method="POST"
                              action="{{ route('stock-reconciliations.submit', $reconciliation) }}"
                              onsubmit="return confirm('Submit this reconciliation for review? You will no longer be able to record ordinary counts.');">
                            @csrf

                            <button type="submit"
                                    @disabled($totalItems === 0 || $pendingItems > 0 || $recountItems > 0)
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785] disabled:cursor-not-allowed disabled:opacity-50">
                                <i data-lucide="send" class="h-4 w-4"></i>
                                Submit for Review
                            </button>
                        </form>
                    @endcan

                @elseif($reconciliation->status === 'submitted')
                    <div class="rounded-lg border border-indigo-200 bg-indigo-50 p-4">
                        <div class="flex items-start gap-3">
                            <i data-lucide="file-check" class="mt-0.5 h-5 w-5 text-indigo-600"></i>
                            <div>
                                <p class="text-sm font-semibold text-slate-800">Awaiting review</p>
                                <p class="mt-1 text-sm text-slate-600">
                                    All physical counts have been submitted. An authorized reviewer can begin the review.
                                </p>
                            </div>
                        </div>
                    </div>

                    @can('inventory.update')
                        <form method="POST"
                              action="{{ route('stock-reconciliations.begin-review', $reconciliation) }}">
                            @csrf

                            <button type="submit"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white hover:bg-[#0b2785]">
                                <i data-lucide="search-check" class="h-4 w-4"></i>
                                Begin Review
                            </button>
                        </form>
                    @endcan

                @elseif($isReviewing)
                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                        <div class="flex items-start gap-3">
                            <i data-lucide="clipboard-check" class="mt-0.5 h-5 w-5 text-amber-600"></i>
                            <div>
                                <p class="text-sm font-semibold text-slate-800">Review in progress</p>
                                <p class="mt-1 text-sm text-slate-600">
                                    Examine discrepancies and request recounts where necessary before approving the reconciliation.
                                </p>
                            </div>
                        </div>
                    </div>

                @elseif($reconciliation->status === 'adjustment_pending')
                    <div class="rounded-lg border border-orange-200 bg-orange-50 p-4">
                        <div class="flex items-start gap-3">
                            <i data-lucide="clock" class="mt-0.5 h-5 w-5 text-orange-600"></i>
                            <div>
                                <p class="text-sm font-semibold text-slate-800">Awaiting stock adjustment approval</p>
                                <p class="mt-1 text-sm text-slate-600">
                                    The reconciliation has been reviewed. Inventory will be finalized after the linked stock adjustment is approved.
                                </p>
                            </div>
                        </div>
                    </div>

                @elseif($reconciliation->status === 'completed')
                    <div class="rounded-lg border border-green-200 bg-green-50 p-4">
                        <div class="flex items-start gap-3">
                            <i data-lucide="check-circle" class="mt-0.5 h-5 w-5 text-green-600"></i>
                            <div>
                                <p class="text-sm font-semibold text-slate-800">Reconciliation completed</p>
                                <p class="mt-1 text-sm text-slate-600">
                                    This reconciliation has been successfully completed.
                                </p>
                            </div>
                        </div>
                    </div>

                @elseif($reconciliation->status === 'rejected')
                    <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                        <p class="text-sm font-semibold text-red-800">Reconciliation rejected</p>
                        <p class="mt-1 text-sm text-red-700">
                            {{ $reconciliation->review_notes ?: 'No rejection notes provided.' }}
                        </p>
                    </div>

                @elseif($reconciliation->status === 'cancelled')
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <p class="text-sm font-semibold text-slate-700">Reconciliation cancelled</p>
                    </div>

                @else
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <p class="text-sm text-slate-600">
                            Start this reconciliation to generate its batch counting list.
                        </p>
                    </div>
                @endif

            </div>
        </div>

        {{-- Approval Panel --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Review and Approval</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Review discrepancies and authorize the stock adjustment process.
                </p>
            </div>

            <div class="space-y-4 p-5">

                @if($isReviewing)
                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                        <p class="text-sm font-semibold text-slate-800">Review summary</p>

                        <div class="mt-3 grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-xs text-slate-500">Batches with variance</p>
                                <p class="mt-1 text-xl font-bold text-slate-800">
                                    {{ number_format($varianceItems) }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-slate-500">Variance value</p>
                                <p class="mt-1 text-lg font-bold text-slate-800">
                                    KSh {{ number_format((float) $reconciliation->total_variance_value, 2) }}
                                </p>
                            </div>
                        </div>
                    </div>

                    @can('inventory.update')
                        <form method="POST"
                              action="{{ route('stock-reconciliations.approve', $reconciliation) }}"
                              class="space-y-3"
                              onsubmit="return confirm('Approve this reconciliation and prepare the stock adjustment if discrepancies exist?');">
                            @csrf

                            <div>
                                <label for="approval_notes"
                                       class="mb-2 block text-sm font-medium text-slate-700">
                                    Approval Notes
                                </label>

                                <textarea name="approval_notes"
                                          id="approval_notes"
                                          rows="3"
                                          maxlength="2000"
                                          placeholder="Enter review findings or approval notes..."
                                          class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('approval_notes') }}</textarea>
                            </div>

                            <button type="submit"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-green-600 px-5 py-3 text-sm font-semibold text-white transition-colors hover:bg-green-700">
                                <i data-lucide="check-circle" class="h-4 w-4"></i>
                                Approve Reconciliation
                            </button>
                        </form>

                        <form method="POST"
                              action="{{ route('stock-reconciliations.reject', $reconciliation) }}"
                              class="space-y-3"
                              onsubmit="return confirm('Reject this reconciliation? Inventory will not be changed.');">
                            @csrf

                            <div>
                                <label for="rejection_reason"
                                       class="mb-2 block text-sm font-medium text-slate-700">
                                    Rejection Reason <span class="text-red-500">*</span>
                                </label>

                                <textarea name="reason"
                                          id="rejection_reason"
                                          rows="2"
                                          required
                                          minlength="3"
                                          maxlength="2000"
                                          placeholder="Explain why this reconciliation is being rejected..."
                                          class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm text-slate-700 focus:border-red-500 focus:outline-none focus:ring-1 focus:ring-red-500">{{ old('reason') }}</textarea>
                            </div>

                            <button type="submit"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-red-200 bg-white px-5 py-3 text-sm font-semibold text-red-600 transition-colors hover:bg-red-50">
                                <i data-lucide="x-circle" class="h-4 w-4"></i>
                                Reject Reconciliation
                            </button>
                        </form>
                    @endcan

                @elseif($reconciliation->status === 'adjustment_pending')
                    <p class="text-sm leading-6 text-slate-600">
                        The stock adjustment must be approved separately by an authorized user. Once approved, this reconciliation will automatically be completed.
                    </p>

                @elseif($reconciliation->status === 'completed')
                    <p class="text-sm leading-6 text-slate-600">
                        The review and stock adjustment workflow has been completed.
                    </p>

                @else
                    <p class="text-sm leading-6 text-slate-500">
                        The approval controls will become available after the reconciliation has been submitted and moved into review.
                    </p>
                @endif

            </div>
        </div>
    </div>

    {{-- Linked Stock Adjustment --}}
    @if($reconciliation->stockAdjustment)
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Linked Stock Adjustment</h2>
                <p class="mt-1 text-sm text-slate-500">
                    The inventory correction generated from this reconciliation.
                </p>
            </div>

            <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="font-semibold text-slate-800">
                        {{ $reconciliation->stockAdjustment->adjustment_number }}
                    </p>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $reconciliation->stockAdjustment->reason }}
                    </p>
                    <p class="mt-1 text-xs text-slate-400">
                        Status:
                        {{ ucfirst(str_replace('_', ' ', $reconciliation->stockAdjustment->status)) }}
                    </p>
                </div>

                <a href="{{ route('stock-adjustments.show', $reconciliation->stockAdjustment) }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-[#1034A6] transition-colors hover:border-[#1034A6] hover:bg-blue-50">
                    View Stock Adjustment
                    <i data-lucide="external-link" class="h-4 w-4"></i>
                </a>
            </div>
        </div>
    @endif

    {{-- Review Notes --}}
    @if($reconciliation->review_notes)
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center gap-2">
                <i data-lucide="message-square-text" class="h-5 w-5 text-[#1034A6]"></i>
                <h2 class="text-base font-semibold text-slate-800">Review Notes</h2>
            </div>

            <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-600">
                {{ $reconciliation->review_notes }}
            </p>
        </div>
    @endif

    {{-- Cancellation --}}
    @if(in_array($reconciliation->status, ['draft', 'counting'], true))
        @can('inventory.update')
            <div class="flex justify-end">
                <form method="POST"
                      action="{{ route('stock-reconciliations.cancel', $reconciliation) }}"
                      class="w-full max-w-lg space-y-3 rounded-xl border border-red-200 bg-white p-5 shadow-sm"
                      onsubmit="return confirm('Cancel this reconciliation? This cannot be undone.');">
                    @csrf

                    <h2 class="text-sm font-semibold text-slate-800">Cancel Reconciliation</h2>

                    <label for="cancel_reason" class="block text-sm font-medium text-slate-700">
                        Cancellation Reason <span class="text-red-500">*</span>
                    </label>

                    <textarea name="reason"
                              id="cancel_reason"
                              rows="2"
                              required
                              minlength="3"
                              maxlength="2000"
                              placeholder="Explain why this reconciliation is being cancelled..."
                              class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm text-slate-700 focus:border-red-500 focus:outline-none focus:ring-1 focus:ring-red-500"></textarea>

                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-red-200 bg-white px-4 py-2.5 text-sm font-semibold text-red-600 transition-colors hover:bg-red-50">
                        <i data-lucide="x-circle" class="h-4 w-4"></i>
                        Cancel Reconciliation
                    </button>
                </form>
            </div>
        @endcan
    @endif

</div>

<script>
    function openCountModal(id) {
        const element = document.getElementById(id);

        if (element) {
            element.classList.remove('hidden');

            const input = element.querySelector('input[type="number"]');

            if (input) {
                input.focus();
            }
        }
    }

    function closeCountModal(id) {
        const element = document.getElementById(id);

        if (element) {
            element.classList.add('hidden');
        }
    }
</script>
@endsection
