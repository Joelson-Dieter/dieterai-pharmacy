@extends('layouts.app')

@section('title', 'Stock Adjustment Details')

@section('content')

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-800">
                    Stock Adjustment
                </h1>

                @php
                    $statusStyles = [
                        'draft' => 'bg-slate-100 text-slate-700',
                        'pending_approval' => 'bg-amber-100 text-amber-800',
                        'approved' => 'bg-green-100 text-green-800',
                        'rejected' => 'bg-red-100 text-red-700',
                    ];

                    $statusLabels = [
                        'draft' => 'Draft',
                        'pending_approval' => 'Pending Approval',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                    ];

                    $typeLabels = [
                        'physical_count' => 'Physical Count',
                        'damage' => 'Damaged Stock',
                        'expiry' => 'Expired Stock',
                        'loss' => 'Stock Loss',
                        'theft' => 'Theft',
                        'correction' => 'Stock Correction',
                        'stock_gain' => 'Stock Gain',
                        'other' => 'Other',
                    ];

                    $statusClass = $statusStyles[$adjustment->status] ?? 'bg-slate-100 text-slate-700';
                    $statusLabel = $statusLabels[$adjustment->status] ?? ucfirst(str_replace('_', ' ', $adjustment->status));
                @endphp

                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
                    {{ $statusLabel }}
                </span>
            </div>

            <p class="mt-1 text-sm text-slate-500">
                Adjustment reference:
                <span class="font-semibold text-slate-700">
                    {{ $adjustment->adjustment_number }}
                </span>
            </p>
        </div>

        <div class="flex flex-wrap gap-2">

            <a href="{{ route('stock-adjustments.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back to Register
            </a>

            @if($adjustment->status === 'draft' && auth()->user()->can('stock-adjustments.update'))
                <a href="{{ route('stock-adjustments.edit', $adjustment) }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                    <i data-lucide="pencil" class="h-4 w-4"></i>
                    Edit Adjustment
                </a>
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
    @php
        $increaseQuantity = (float) $adjustment->items
            ->sum(fn ($item) => max(0, (float) $item->adjustment_quantity));

        $decreaseQuantity = (float) $adjustment->items
            ->sum(fn ($item) => max(0, -(float) $item->adjustment_quantity));

        $unchangedItems = $adjustment->items
            ->filter(fn ($item) => abs((float) $item->adjustment_quantity) < 0.0005)
            ->count();

        $adjustmentValue = (float) $adjustment->items
            ->sum(fn ($item) => (float) $item->adjustment_value);
    @endphp

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Batch Items</p>
                <i data-lucide="package" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ $adjustment->items->count() }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Batches included in this adjustment</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Stock Increase</p>
                <i data-lucide="trending-up" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-green-700">
                {{ number_format($increaseQuantity, 3) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Additional units recorded</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Stock Decrease</p>
                <i data-lucide="trending-down" class="h-5 w-5 text-red-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-red-600">
                {{ number_format($decreaseQuantity, 3) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Units removed from available stock</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Adjustment Value</p>
                <i data-lucide="wallet" class="h-5 w-5 text-[#738BA5]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                KSh {{ number_format(abs($adjustmentValue), 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Value of recorded quantity differences</p>
        </div>

    </div>

    {{-- Adjustment Information --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">
                Adjustment Information
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                General information and reason for the stock adjustment.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-6 p-5 md:grid-cols-2 xl:grid-cols-3">

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                    Adjustment Number
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $adjustment->adjustment_number }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                    Adjustment Type
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $typeLabels[$adjustment->adjustment_type] ?? ucfirst(str_replace('_', ' ', $adjustment->adjustment_type)) }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                    Reason
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $adjustment->reason }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                    Adjustment Date
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $adjustment->adjusted_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                    Requested By
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $adjustment->requester?->name ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                    Created On
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $adjustment->created_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>

            <div class="md:col-span-2 xl:col-span-3">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                    Description
                </p>
                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">
                    {{ $adjustment->description ?: 'No additional description provided.' }}
                </p>
            </div>

        </div>
    </div>

    {{-- Batch Adjustment Items --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">
                Batch Adjustment Details
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Review system quantities against the physical counts for each batch.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Medicine</th>
                        <th class="px-5 py-4 font-semibold">Batch Number</th>
                        <th class="px-5 py-4 font-semibold">Expiry Date</th>
                        <th class="px-5 py-4 text-right font-semibold">System Qty</th>
                        <th class="px-5 py-4 text-right font-semibold">Counted Qty</th>
                        <th class="px-5 py-4 text-right font-semibold">Difference</th>
                        <th class="px-5 py-4 text-right font-semibold">Unit Cost</th>
                        <th class="px-5 py-4 text-right font-semibold">Adjustment Value</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($adjustment->items as $item)

                        @php
                            $difference = (float) $item->adjustment_quantity;

                            $differenceClass = $difference > 0
                                ? 'text-green-700'
                                : ($difference < 0 ? 'text-red-600' : 'text-slate-600');
                        @endphp

                        <tr class="transition-colors hover:bg-slate-50">

                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">
                                    {{ $item->medicine?->name ?? 'Medicine unavailable' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ $item->medicine?->code ?? '—' }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <span class="font-medium text-slate-700">
                                    {{ $item->inventoryBatch?->batch_number ?? '—' }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $item->inventoryBatch?->expiry_date?->format('d M Y') ?? '—' }}
                            </td>

                            <td class="px-5 py-4 text-right font-medium tabular-nums text-slate-700">
                                {{ number_format((float) $item->system_quantity, 3) }}
                            </td>

                            <td class="px-5 py-4 text-right font-semibold tabular-nums text-slate-800">
                                {{ number_format((float) $item->counted_quantity, 3) }}
                            </td>

                            <td class="px-5 py-4 text-right font-bold tabular-nums {{ $differenceClass }}">
                                @if($difference > 0)
                                    +{{ number_format($difference, 3) }}
                                @else
                                    {{ number_format($difference, 3) }}
                                @endif
                            </td>

                            <td class="px-5 py-4 text-right tabular-nums text-slate-600">
                                KSh {{ number_format((float) $item->unit_cost, 2) }}
                            </td>

                            <td class="px-5 py-4 text-right font-semibold tabular-nums text-slate-800">
                                KSh {{ number_format((float) $item->adjustment_value, 2) }}
                            </td>

                        </tr>

                        @if($item->reason || $item->notes)
                            <tr class="bg-slate-50/70">
                                <td colspan="8" class="px-5 py-3">
                                    @if($item->reason)
                                        <p class="text-xs text-slate-600">
                                            <span class="font-semibold">Reason:</span>
                                            {{ $item->reason }}
                                        </p>
                                    @endif

                                    @if($item->notes)
                                        <p class="mt-1 whitespace-pre-line text-xs text-slate-500">
                                            <span class="font-semibold">Notes:</span>
                                            {{ $item->notes }}
                                        </p>
                                    @endif
                                </td>
                            </tr>
                        @endif

                    @empty

                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center">
                                <i data-lucide="package-x" class="mx-auto h-10 w-10 text-slate-300"></i>
                                <p class="mt-3 font-medium text-slate-600">
                                    No adjustment items found.
                                </p>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

                @if($adjustment->items->isNotEmpty())
                    <tfoot class="border-t border-slate-200 bg-slate-50">
                        <tr>
                            <td colspan="3" class="px-5 py-4 font-semibold text-slate-700">
                                Totals
                            </td>

                            <td class="px-5 py-4 text-right font-semibold text-slate-700">
                                —
                            </td>

                            <td class="px-5 py-4 text-right font-semibold text-slate-700">
                                —
                            </td>

                            <td class="px-5 py-4 text-right font-bold text-slate-800">
                                {{ number_format($increaseQuantity - $decreaseQuantity, 3) }}
                            </td>

                            <td class="px-5 py-4"></td>

                            <td class="px-5 py-4 text-right font-bold text-slate-800">
                                KSh {{ number_format($adjustmentValue, 2) }}
                            </td>
                        </tr>
                    </tfoot>
                @endif

            </table>
        </div>
    </div>

    {{-- Approval Information --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">
                Approval Information
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Review and authorization history for this adjustment.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-6 p-5 md:grid-cols-2">

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                    Approval Status
                </p>
                <p class="mt-2">
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
                        {{ $statusLabel }}
                    </span>
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                    Approved / Reviewed By
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $adjustment->approver?->name ?? 'Not yet reviewed' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                    Approval Date
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $adjustment->approved_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                    Unchanged Batch Items
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $unchangedItems }}
                </p>
            </div>

            <div class="md:col-span-2">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                    Approval / Rejection Notes
                </p>
                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">
                    {{ $adjustment->approval_notes ?: 'No approval or rejection notes recorded.' }}
                </p>
            </div>

        </div>
    </div>

    {{-- Workflow Actions --}}
    @if($adjustment->status === 'draft' && auth()->user()->can('stock-adjustments.submit'))

        <div class="rounded-xl border border-amber-200 bg-amber-50 p-5">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="font-semibold text-amber-900">
                        Ready for Approval?
                    </h3>
                    <p class="mt-1 text-sm text-amber-800">
                        Submit this draft for review. Once submitted, its details can no longer be edited.
                    </p>
                </div>

                <form method="POST"
                      action="{{ route('stock-adjustments.submit', $adjustment) }}"
                      onsubmit="return confirm('Submit this stock adjustment for approval?');">
                    @csrf
                    @method('PATCH')

                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                        <i data-lucide="send" class="h-4 w-4"></i>
                        Submit for Approval
                    </button>
                </form>
            </div>
        </div>

    @endif

    @if($adjustment->status === 'pending_approval' && auth()->user()->can('stock-adjustments.approve'))

        <div class="rounded-xl border border-amber-200 bg-amber-50 p-5">

            <div class="mb-5">
                <h3 class="font-semibold text-amber-900">
                    Approval Required
                </h3>
                <p class="mt-1 text-sm text-amber-800">
                    Review the physical count and batch differences before authorizing any stock changes.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">

                {{-- Approve --}}
                <form method="POST"
                      action="{{ route('stock-adjustments.approve', $adjustment) }}"
                      onsubmit="return confirm('Approve this adjustment and apply the stock changes?');"
                      class="rounded-lg border border-green-200 bg-white p-4">

                    @csrf
                    @method('PATCH')

                    <h4 class="font-semibold text-green-800">
                        Approve Adjustment
                    </h4>

                    <p class="mt-1 text-xs text-slate-500">
                        Approval will update the selected inventory batches and record stock movements.
                    </p>

                    <label for="approval_notes" class="mb-2 mt-4 block text-sm font-medium text-slate-700">
                        Approval Notes
                    </label>

                    <textarea name="approval_notes"
                              id="approval_notes"
                              rows="3"
                              placeholder="Optional approval comments..."
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600"></textarea>

                    <button type="submit"
                            class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-green-800">
                        <i data-lucide="check-circle" class="h-4 w-4"></i>
                        Approve and Apply Changes
                    </button>

                </form>

                {{-- Reject --}}
                <form method="POST"
                      action="{{ route('stock-adjustments.reject', $adjustment) }}"
                      onsubmit="return confirm('Reject this stock adjustment? No inventory quantities will be changed.');"
                      class="rounded-lg border border-red-200 bg-white p-4">

                    @csrf
                    @method('PATCH')

                    <h4 class="font-semibold text-red-700">
                        Reject Adjustment
                    </h4>

                    <p class="mt-1 text-xs text-slate-500">
                        Provide a reason for rejecting this adjustment.
                    </p>

                    <label for="rejection_notes" class="mb-2 mt-4 block text-sm font-medium text-slate-700">
                        Rejection Reason <span class="text-red-500">*</span>
                    </label>

                    <textarea name="approval_notes"
                              id="rejection_notes"
                              rows="3"
                              required
                              placeholder="Explain why this adjustment is being rejected..."
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-red-500 focus:outline-none focus:ring-1 focus:ring-red-500"></textarea>

                    <button type="submit"
                            class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-red-700">
                        <i data-lucide="x-circle" class="h-4 w-4"></i>
                        Reject Adjustment
                    </button>

                </form>

            </div>
        </div>

    @endif

    {{-- Final Status Information --}}
    @if($adjustment->status === 'approved')

        <div class="rounded-lg border border-green-200 bg-green-50 p-4">
            <div class="flex items-start gap-3">
                <i data-lucide="check-circle" class="mt-0.5 h-5 w-5 text-green-700"></i>
                <div>
                    <p class="font-semibold text-green-800">
                        Adjustment Approved
                    </p>
                    <p class="mt-1 text-sm text-green-700">
                        This adjustment has been approved and the corresponding inventory changes have been applied.
                    </p>
                </div>
            </div>
        </div>

    @elseif($adjustment->status === 'rejected')

        <div class="rounded-lg border border-red-200 bg-red-50 p-4">
            <div class="flex items-start gap-3">
                <i data-lucide="x-circle" class="mt-0.5 h-5 w-5 text-red-700"></i>
                <div>
                    <p class="font-semibold text-red-800">
                        Adjustment Rejected
                    </p>
                    <p class="mt-1 text-sm text-red-700">
                        This adjustment was rejected. No inventory changes were applied.
                    </p>
                </div>
            </div>
        </div>

    @endif

</div>

@endsection
