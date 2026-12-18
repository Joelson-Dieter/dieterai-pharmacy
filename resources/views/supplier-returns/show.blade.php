@extends('layouts.app')

@section('title', 'Supplier Return Details')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-800">
                    Supplier Return
                </h1>

                @php
                    $statusColors = [
                        'draft' => 'bg-slate-100 text-slate-700',
                        'pending_approval' => 'bg-amber-100 text-amber-800',
                        'approved' => 'bg-blue-100 text-blue-800',
                        'processed' => 'bg-green-100 text-green-800',
                        'rejected' => 'bg-red-100 text-red-800',
                        'cancelled' => 'bg-slate-200 text-slate-600',
                    ];

                    $status = $supplierReturn->status;
                    $statusClass = $statusColors[$status] ?? 'bg-slate-100 text-slate-700';
                @endphp

                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
                    {{ $supplierReturn->status_label ?? str($status)->replace('_', ' ')->title() }}
                </span>
            </div>

            <p class="mt-1 text-sm text-slate-500">
                Return Number:
                <span class="font-semibold text-slate-700">
                    {{ $supplierReturn->return_number }}
                </span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('supplier-returns.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back
            </a>

            @if($supplierReturn->status === 'draft' && auth()->user()->can('supplier-returns.update'))
                <a href="{{ route('supplier-returns.edit', $supplierReturn) }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                    <i data-lucide="pencil" class="h-4 w-4"></i>
                    Edit Return
                </a>
            @endif
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            <div class="flex items-center gap-2">
                <i data-lucide="check-circle" class="h-5 w-5"></i>
                {{ session('success') }}
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <div class="flex items-center gap-2">
                <i data-lucide="alert-circle" class="h-5 w-5"></i>
                {{ session('error') }}
            </div>
        </div>
    @endif

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="mb-2 font-semibold">Please correct the following errors.</p>
            <ul class="list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Inventory Notice --}}
    @if(in_array($supplierReturn->status, ['draft', 'pending_approval', 'approved']))
        <div class="flex items-start gap-3 rounded-lg border border-blue-200 bg-blue-50 p-4">
            <i data-lucide="info" class="mt-0.5 h-5 w-5 shrink-0 text-[#1034A6]"></i>
            <div class="text-sm text-blue-900">
                <p class="font-semibold">Inventory processing status</p>
                <p class="mt-1 text-blue-800">
                    @if($supplierReturn->status === 'draft')
                        This return is a draft. No inventory quantities have been changed.
                    @elseif($supplierReturn->status === 'pending_approval')
                        This return is awaiting approval. Inventory remains unchanged.
                    @else
                        This return has been approved but not yet processed. Inventory remains unchanged until processing is completed.
                    @endif
                </p>
            </div>
        </div>
    @elseif($supplierReturn->status === 'processed')
        <div class="flex items-start gap-3 rounded-lg border border-green-200 bg-green-50 p-4">
            <i data-lucide="check-circle" class="mt-0.5 h-5 w-5 shrink-0 text-green-600"></i>
            <div class="text-sm text-green-900">
                <p class="font-semibold">Return processed successfully</p>
                <p class="mt-1 text-green-800">
                    Inventory quantities have been reduced and corresponding stock movements recorded.
                </p>
            </div>
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Return Quantity</p>
                <i data-lucide="package" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800 tabular-nums">
                {{ number_format((float) $supplierReturn->total_items, 3) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Combined quantity of returned items</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Estimated Return Value</p>
                <i data-lucide="banknote" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800 tabular-nums">
                KES {{ number_format((float) $supplierReturn->total_value, 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Based on recorded batch purchase costs</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Return Items</p>
                <i data-lucide="clipboard-list" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800 tabular-nums">
                {{ $supplierReturn->items->count() }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Distinct inventory batch entries</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Return Date</p>
                <i data-lucide="calendar-days" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-xl font-bold text-slate-800">
                {{ $supplierReturn->return_date?->format('d M Y') ?? '—' }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Date recorded for this return</p>
        </div>

    </div>

    {{-- Supplier and Return Information --}}
    <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">

        {{-- Supplier Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Supplier Information</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Supplier receiving the returned goods.
                </p>
            </div>

            <div class="space-y-4 p-5">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                        Supplier Name
                    </p>
                    <p class="mt-1 text-base font-semibold text-slate-800">
                        {{ $supplierReturn->supplier?->name ?? 'Supplier unavailable' }}
                    </p>
                    @if($supplierReturn->supplier?->code)
                        <p class="mt-1 text-xs text-slate-500">
                            Code: {{ $supplierReturn->supplier->code }}
                        </p>
                    @endif
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <p class="text-xs font-medium text-slate-400">Contact Person</p>
                        <p class="mt-1 text-sm font-medium text-slate-700">
                            {{ $supplierReturn->supplier?->contact_person ?: '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-slate-400">Phone</p>
                        <p class="mt-1 text-sm font-medium text-slate-700">
                            {{ $supplierReturn->supplier?->phone ?: '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-slate-400">Email</p>
                        <p class="mt-1 break-all text-sm font-medium text-slate-700">
                            {{ $supplierReturn->supplier?->email ?: '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-slate-400">KRA PIN</p>
                        <p class="mt-1 text-sm font-medium text-slate-700">
                            {{ $supplierReturn->supplier?->kra_pin ?: '—' }}
                        </p>
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-4">
                    <p class="text-xs font-medium text-slate-400">Supplier Address</p>
                    <p class="mt-1 text-sm text-slate-700">
                        {{ $supplierReturn->supplier?->physical_address ?: '—' }}
                        @if($supplierReturn->supplier?->town)
                            , {{ $supplierReturn->supplier->town }}
                        @endif
                        @if($supplierReturn->supplier?->county)
                            , {{ $supplierReturn->supplier->county }}
                        @endif
                    </p>
                </div>
            </div>
        </div>

        {{-- Return Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Return Information</h2>
                <p class="mt-1 text-sm text-slate-500">
                    General details and supplier references.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2">

                <div>
                    <p class="text-xs font-medium text-slate-400">Return Number</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">
                        {{ $supplierReturn->return_number }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-400">Return Date</p>
                    <p class="mt-1 text-sm font-medium text-slate-700">
                        {{ $supplierReturn->return_date?->format('d M Y') ?? '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-400">Overall Return Reason</p>
                    <p class="mt-1 text-sm font-medium text-slate-700">
                        {{ str($supplierReturn->return_reason)->replace('_', ' ')->title() }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-400">Supplier Reference</p>
                    <p class="mt-1 text-sm font-medium text-slate-700">
                        {{ $supplierReturn->supplier_reference ?: '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-400">Authorisation Number</p>
                    <p class="mt-1 text-sm font-medium text-slate-700">
                        {{ $supplierReturn->supplier_authorisation_number ?: '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-400">Delivery Method</p>
                    <p class="mt-1 text-sm font-medium text-slate-700">
                        {{ $supplierReturn->delivery_method
                            ? str($supplierReturn->delivery_method)->replace('_', ' ')->title()
                            : '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-400">Delivery Reference</p>
                    <p class="mt-1 text-sm font-medium text-slate-700">
                        {{ $supplierReturn->delivery_reference ?: '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-400">Expected Collection Date</p>
                    <p class="mt-1 text-sm font-medium text-slate-700">
                        {{ $supplierReturn->expected_collection_date?->format('d M Y') ?? '—' }}
                    </p>
                </div>

                @if($supplierReturn->description)
                    <div class="border-t border-slate-100 pt-4 sm:col-span-2">
                        <p class="text-xs font-medium text-slate-400">Description</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-700">
                            {{ $supplierReturn->description }}
                        </p>
                    </div>
                @endif

            </div>
        </div>

    </div>

    {{-- Returned Items --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Returned Inventory Items</h2>
            <p class="mt-1 text-sm text-slate-500">
                Medicines, batch details, quantities and recorded purchase costs.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Medicine</th>
                        <th class="px-5 py-3 font-semibold">Batch Number</th>
                        <th class="px-5 py-3 font-semibold">Expiry Date</th>
                        <th class="px-5 py-3 font-semibold text-right">Quantity</th>
                        <th class="px-5 py-3 font-semibold">Unit</th>
                        <th class="px-5 py-3 font-semibold text-right">Unit Cost</th>
                        <th class="px-5 py-3 font-semibold text-right">Line Total</th>
                        <th class="px-5 py-3 font-semibold">Reason</th>
                        <th class="px-5 py-3 font-semibold">Condition</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse($supplierReturn->items as $item)
                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">
                                    {{ $item->medicine_name }}
                                </p>

                                @if($item->medicine_code)
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $item->medicine_code }}
                                    </p>
                                @endif

                                @if($item->strength)
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ $item->strength }}
                                    </p>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                <span class="font-medium text-slate-700">
                                    {{ $item->batch_number }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $item->expiry_date?->format('d M Y') ?? '—' }}
                            </td>

                            <td class="px-5 py-4 text-right font-semibold tabular-nums text-slate-800">
                                {{ number_format((float) $item->quantity, 3) }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $item->unit ?: '—' }}
                            </td>

                            <td class="px-5 py-4 text-right tabular-nums text-slate-700">
                                KES {{ number_format((float) $item->unit_cost, 2) }}
                            </td>

                            <td class="px-5 py-4 text-right font-semibold tabular-nums text-slate-800">
                                KES {{ number_format((float) $item->line_total, 2) }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ str($item->return_reason)->replace('_', ' ')->title() }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $item->item_condition
                                    ? str($item->item_condition)->replace('_', ' ')->title()
                                    : '—' }}
                            </td>

                        </tr>

                        @if($item->description || $item->notes)
                            <tr class="bg-slate-50/70">
                                <td colspan="9" class="px-5 py-3">
                                    @if($item->description)
                                        <p class="text-xs text-slate-600">
                                            <span class="font-semibold">Description:</span>
                                            {{ $item->description }}
                                        </p>
                                    @endif

                                    @if($item->notes)
                                        <p class="mt-1 text-xs text-slate-500">
                                            <span class="font-semibold">Notes:</span>
                                            {{ $item->notes }}
                                        </p>
                                    @endif
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-12 text-center">
                                <i data-lucide="package-x" class="mx-auto h-8 w-8 text-slate-300"></i>
                                <p class="mt-3 text-sm font-medium text-slate-700">
                                    No return items found
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>

                @if($supplierReturn->items->isNotEmpty())
                    <tfoot class="border-t border-slate-200 bg-slate-50">
                        <tr>
                            <td colspan="3" class="px-5 py-4 text-sm font-semibold text-slate-700">
                                Total
                            </td>

                            <td class="px-5 py-4 text-right text-sm font-bold tabular-nums text-slate-800">
                                {{ number_format((float) $supplierReturn->items->sum('quantity'), 3) }}
                            </td>

                            <td colspan="2"></td>

                            <td class="px-5 py-4 text-right text-sm font-bold tabular-nums text-[#1034A6]">
                                KES {{ number_format((float) $supplierReturn->items->sum('line_total'), 2) }}
                            </td>

                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    {{-- Notes --}}
    @if($supplierReturn->notes || $supplierReturn->internal_notes)
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

            @if($supplierReturn->notes)
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-base font-semibold text-slate-800">Return Notes</h2>
                    <p class="mt-3 whitespace-pre-line text-sm text-slate-600">
                        {{ $supplierReturn->notes }}
                    </p>
                </div>
            @endif

            @if($supplierReturn->internal_notes)
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-base font-semibold text-slate-800">Internal Notes</h2>
                    <p class="mt-3 whitespace-pre-line text-sm text-slate-600">
                        {{ $supplierReturn->internal_notes }}
                    </p>
                </div>
            @endif

        </div>
    @endif

    {{-- Workflow History --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Workflow History</h2>
            <p class="mt-1 text-sm text-slate-500">
                Users and timestamps associated with this supplier return.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 xl:grid-cols-3">

            <div>
                <p class="text-xs font-medium text-slate-400">Created By</p>
                <p class="mt-1 text-sm font-semibold text-slate-700">
                    {{ $supplierReturn->creator?->name ?? '—' }}
                </p>
                <p class="mt-1 text-xs text-slate-400">
                    {{ $supplierReturn->created_at?->format('d M Y, H:i') ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-400">Submitted By</p>
                <p class="mt-1 text-sm font-semibold text-slate-700">
                    {{ $supplierReturn->submitter?->name ?? '—' }}
                </p>
                <p class="mt-1 text-xs text-slate-400">
                    {{ $supplierReturn->submitted_at?->format('d M Y, H:i') ?? 'Not submitted' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-400">Approved By</p>
                <p class="mt-1 text-sm font-semibold text-slate-700">
                    {{ $supplierReturn->approver?->name ?? '—' }}
                </p>
                <p class="mt-1 text-xs text-slate-400">
                    {{ $supplierReturn->approved_at?->format('d M Y, H:i') ?? 'Not approved' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-400">Rejected By</p>
                <p class="mt-1 text-sm font-semibold text-slate-700">
                    {{ $supplierReturn->rejecter?->name ?? '—' }}
                </p>
                <p class="mt-1 text-xs text-slate-400">
                    {{ $supplierReturn->rejected_at?->format('d M Y, H:i') ?? 'Not rejected' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-400">Processed By</p>
                <p class="mt-1 text-sm font-semibold text-slate-700">
                    {{ $supplierReturn->processor?->name ?? '—' }}
                </p>
                <p class="mt-1 text-xs text-slate-400">
                    {{ $supplierReturn->processed_at?->format('d M Y, H:i') ?? 'Not processed' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-400">Cancelled By</p>
                <p class="mt-1 text-sm font-semibold text-slate-700">
                    {{ $supplierReturn->canceller?->name ?? '—' }}
                </p>
                <p class="mt-1 text-xs text-slate-400">
                    {{ $supplierReturn->cancelled_at?->format('d M Y, H:i') ?? 'Not cancelled' }}
                </p>
            </div>

        </div>

        @if($supplierReturn->approval_notes)
            <div class="border-t border-slate-100 px-5 py-4">
                <p class="text-xs font-semibold text-slate-500">Approval Notes</p>
                <p class="mt-1 whitespace-pre-line text-sm text-slate-700">
                    {{ $supplierReturn->approval_notes }}
                </p>
            </div>
        @endif

        @if($supplierReturn->rejection_reason)
            <div class="border-t border-slate-100 px-5 py-4">
                <p class="text-xs font-semibold text-red-600">Rejection Reason</p>
                <p class="mt-1 whitespace-pre-line text-sm text-slate-700">
                    {{ $supplierReturn->rejection_reason }}
                </p>
            </div>
        @endif

        @if($supplierReturn->cancellation_reason)
            <div class="border-t border-slate-100 px-5 py-4">
                <p class="text-xs font-semibold text-slate-500">Cancellation Reason</p>
                <p class="mt-1 whitespace-pre-line text-sm text-slate-700">
                    {{ $supplierReturn->cancellation_reason }}
                </p>
            </div>
        @endif
    </div>

    {{-- Workflow Actions --}}
    @php
        $canSubmit = $supplierReturn->status === 'draft'
            && auth()->user()->can('supplier-returns.submit');

        $canApprove = $supplierReturn->status === 'pending_approval'
            && auth()->user()->can('supplier-returns.approve')
            && (int) $supplierReturn->submitted_by !== (int) auth()->id();

        $canReject = $supplierReturn->status === 'pending_approval'
            && auth()->user()->can('supplier-returns.reject')
            && (int) $supplierReturn->submitted_by !== (int) auth()->id();

        $canProcess = $supplierReturn->status === 'approved'
            && auth()->user()->can('supplier-returns.process');

        $canCancel = in_array($supplierReturn->status, ['draft', 'pending_approval', 'approved'])
            && auth()->user()->can('supplier-returns.cancel');
    @endphp

    @if($canSubmit || $canApprove || $canReject || $canProcess || $canCancel)
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Return Actions</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Available workflow actions for this supplier return.
                </p>
            </div>

            <div class="flex flex-col gap-4 p-5">

                @if($canSubmit)
                    <form method="POST"
                          action="{{ route('supplier-returns.submit', $supplierReturn) }}"
                          onsubmit="return confirm('Submit this supplier return for approval?');">
                        @csrf

                        <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                            <i data-lucide="send" class="h-4 w-4"></i>
                            Submit for Approval
                        </button>
                    </form>
                @endif

                @if($canApprove || $canReject)
                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">

                        @if($canApprove)
                            <form method="POST"
                                  action="{{ route('supplier-returns.approve', $supplierReturn) }}"
                                  class="space-y-3"
                                  onsubmit="return confirm('Approve this supplier return?');">
                                @csrf

                                <label for="approval_notes" class="block text-sm font-medium text-slate-700">
                                    Approval Notes
                                </label>

                                <textarea name="approval_notes"
                                          id="approval_notes"
                                          rows="2"
                                          placeholder="Optional approval notes..."
                                          class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">{{ old('approval_notes') }}</textarea>

                                <button type="submit"
                                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-green-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-green-700">
                                    <i data-lucide="check-circle" class="h-4 w-4"></i>
                                    Approve Return
                                </button>
                            </form>
                        @endif

                        @if($canReject)
                            <form method="POST"
                                  action="{{ route('supplier-returns.reject', $supplierReturn) }}"
                                  class="space-y-3"
                                  onsubmit="return confirm('Reject this supplier return?');">
                                @csrf

                                <label for="rejection_reason" class="block text-sm font-medium text-slate-700">
                                    Rejection Reason <span class="text-red-500">*</span>
                                </label>

                                <textarea name="rejection_reason"
                                          id="rejection_reason"
                                          rows="2"
                                          required
                                          placeholder="Explain why this return is being rejected..."
                                          class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-red-500 focus:ring-2 focus:ring-red-100">{{ old('rejection_reason') }}</textarea>

                                <button type="submit"
                                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-red-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-red-700">
                                    <i data-lucide="x-circle" class="h-4 w-4"></i>
                                    Reject Return
                                </button>
                            </form>
                        @endif

                    </div>
                @endif

                @if($canProcess)
                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                        <p class="text-sm font-semibold text-amber-900">
                            Confirm physical dispatch before processing
                        </p>

                        <p class="mt-1 text-sm text-amber-800">
                            Processing will deduct the approved quantities from their inventory batches and create stock movement records. This action should only be performed once the goods have actually left the pharmacy.
                        </p>

                        <form method="POST"
                              action="{{ route('supplier-returns.process', $supplierReturn) }}"
                              class="mt-4"
                              onsubmit="return confirm('Process this return and deduct the quantities from inventory? This action cannot be reversed through this screen.');">
                            @csrf

                            <button type="submit"
                                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                                <i data-lucide="package-check" class="h-4 w-4"></i>
                                Process Supplier Return
                            </button>
                        </form>
                    </div>
                @endif

                @if($canCancel)
                    <div class="border-t border-slate-100 pt-4">
                        <form method="POST"
                              action="{{ route('supplier-returns.cancel', $supplierReturn) }}"
                              class="space-y-3"
                              onsubmit="return confirm('Cancel this supplier return?');">
                            @csrf

                            <label for="cancellation_reason" class="block text-sm font-medium text-slate-700">
                                Cancellation Reason <span class="text-red-500">*</span>
                            </label>

                            <textarea name="cancellation_reason"
                                      id="cancellation_reason"
                                      rows="2"
                                      required
                                      placeholder="Explain why this return is being cancelled..."
                                      class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">{{ old('cancellation_reason') }}</textarea>

                            <button type="submit"
                                    class="inline-flex items-center justify-center gap-2 rounded-lg border border-red-300 bg-white px-5 py-3 text-sm font-semibold text-red-600 transition hover:bg-red-50">
                                <i data-lucide="ban" class="h-4 w-4"></i>
                                Cancel Supplier Return
                            </button>
                        </form>
                    </div>
                @endif

            </div>
        </div>
    @endif

</div>
@endsection
