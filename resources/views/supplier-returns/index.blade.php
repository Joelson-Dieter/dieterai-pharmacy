@extends('layouts.app')

@section('title', 'Supplier Returns')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Supplier Returns</h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage medicines and goods returned to suppliers, including approvals and stock processing.
            </p>
        </div>

        @can('supplier-returns.create')
            <a href="{{ route('supplier-returns.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="plus" class="h-4 w-4"></i>
                New Supplier Return
            </a>
        @endcan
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
            <div class="mb-2 flex items-center gap-2 font-semibold">
                <i data-lucide="alert-circle" class="h-5 w-5"></i>
                Please correct the following errors.
            </div>
            <ul class="list-inside list-disc space-y-1">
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
                <p class="text-sm font-medium text-slate-500">Total Returns</p>
                <i data-lucide="package-minus" class="h-5 w-5 text-slate-400"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalReturns) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">All recorded supplier returns</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Draft Returns</p>
                <i data-lucide="file-edit" class="h-5 w-5 text-slate-400"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($draftReturns) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Returns being prepared</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Pending Approval</p>
                <i data-lucide="clock" class="h-5 w-5 text-amber-500"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($pendingApprovalReturns) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Awaiting management review</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Processed Returns</p>
                <i data-lucide="check-circle" class="h-5 w-5 text-green-500"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($processedReturns) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Successfully processed returns</p>
        </div>

    </div>

    {{-- Return Value Summary --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">
                    Approved and Processed Return Value
                </p>
                <p class="mt-2 text-2xl font-bold text-slate-800">
                    KES {{ number_format($totalReturnValue, 2) }}
                </p>
                <p class="mt-1 text-xs text-slate-400">
                    Recorded valuation of approved and processed supplier returns.
                </p>
            </div>
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50">
                <i data-lucide="receipt" class="h-6 w-6 text-[#1034A6]"></i>
            </div>
        </div>
    </div>

    {{-- Supplier Returns Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">
                        Supplier Return Register
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Search, filter and review supplier return transactions.
                    </p>
                </div>

                <span class="text-sm text-slate-500">
                    {{ $returns->total() }} records found
                </span>
            </div>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('supplier-returns.index') }}"
              class="grid grid-cols-1 gap-3 border-b border-slate-200 bg-slate-50 p-5 sm:grid-cols-2 xl:grid-cols-6">

            <div class="xl:col-span-2">
                <label for="search" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    Search
                </label>
                <div class="relative">
                    <i data-lucide="search"
                       class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="text"
                           name="search"
                           id="search"
                           value="{{ request('search') }}"
                           placeholder="Return number or supplier..."
                           class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-9 pr-3 text-sm text-slate-700 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                </div>
            </div>

            <div>
                <label for="supplier_id" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    Supplier
                </label>
                <select name="supplier_id"
                        id="supplier_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                    <option value="">All Suppliers</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}"
                            @selected((string) request('supplier_id') === (string) $supplier->id)>
                            {{ $supplier->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    Status
                </label>
                <select name="status"
                        id="status"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                    <option value="">All Statuses</option>
                    @foreach([
                        'draft' => 'Draft',
                        'pending_approval' => 'Pending Approval',
                        'approved' => 'Approved',
                        'processed' => 'Processed',
                        'rejected' => 'Rejected',
                        'cancelled' => 'Cancelled',
                    ] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="date_from" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    From Date
                </label>
                <input type="date"
                       name="date_from"
                       id="date_from"
                       value="{{ request('date_from') }}"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
            </div>

            <div>
                <label for="date_to" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    To Date
                </label>
                <input type="date"
                       name="date_to"
                       id="date_to"
                       value="{{ request('date_to') }}"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
            </div>

            <div class="flex flex-wrap items-end gap-2 sm:col-span-2 xl:col-span-6">
                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    Apply Filters
                </button>

                <a href="{{ route('supplier-returns.index') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">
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
                        <th class="px-5 py-4 font-semibold">Return Details</th>
                        <th class="px-5 py-4 font-semibold">Supplier</th>
                        <th class="px-5 py-4 font-semibold">Return Date</th>
                        <th class="px-5 py-4 text-right font-semibold">Items</th>
                        <th class="px-5 py-4 text-right font-semibold">Return Value</th>
                        <th class="px-5 py-4 text-center font-semibold">Status</th>
                        <th class="px-5 py-4 text-right font-semibold">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($returns as $return)
                        @php
                            $statusClasses = match($return->status) {
                                'draft' => 'bg-slate-100 text-slate-700',
                                'pending_approval' => 'bg-amber-100 text-amber-700',
                                'approved' => 'bg-blue-100 text-blue-700',
                                'processed' => 'bg-green-100 text-green-700',
                                'rejected' => 'bg-red-100 text-red-700',
                                'cancelled' => 'bg-slate-200 text-slate-600',
                                default => 'bg-slate-100 text-slate-600',
                            };
                        @endphp

                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-800">
                                    {{ $return->return_number }}
                                </div>
                                <div class="mt-1 text-xs text-slate-500">
                                    {{ $return->return_reason }}
                                </div>
                                @if($return->supplier_reference)
                                    <div class="mt-1 text-xs text-slate-400">
                                        Ref: {{ $return->supplier_reference }}
                                    </div>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                <div class="font-medium text-slate-700">
                                    {{ $return->supplier?->name ?? 'Unknown Supplier' }}
                                </div>
                                <div class="mt-1 text-xs text-slate-400">
                                    {{ $return->supplier?->code ?? '—' }}
                                </div>
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $return->return_date?->format('d M Y') ?? '—' }}
                            </td>

                            <td class="px-5 py-4 text-right tabular-nums text-slate-700">
                                {{ number_format((int) $return->items_count) }}
                                <div class="mt-1 text-xs text-slate-400">
                                    {{ number_format((float) $return->total_items, 3) }} units
                                </div>
                            </td>

                            <td class="px-5 py-4 text-right font-semibold tabular-nums text-slate-800">
                                KES {{ number_format((float) $return->total_value, 2) }}
                            </td>

                            <td class="px-5 py-4 text-center">
                                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $statusClasses }}">
                                    {{ $return->status_label }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">

                                    @can('supplier-returns.view')
                                        <a href="{{ route('supplier-returns.show', $return) }}"
                                           title="View Return"
                                           class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-[#1034A6] hover:bg-blue-50 hover:text-[#1034A6]">
                                            <i data-lucide="eye" class="h-4 w-4"></i>
                                        </a>
                                    @endcan

                                    @if($return->isDraft() && auth()->user()->can('supplier-returns.update'))
                                        <a href="{{ route('supplier-returns.edit', $return) }}"
                                           title="Edit Draft"
                                           class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-amber-400 hover:bg-amber-50 hover:text-amber-700">
                                            <i data-lucide="pencil" class="h-4 w-4"></i>
                                        </a>
                                    @endif

                                </div>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-16 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-slate-100">
                                    <i data-lucide="package-minus" class="h-7 w-7 text-slate-400"></i>
                                </div>

                                <h3 class="mt-4 text-base font-semibold text-slate-800">
                                    No Supplier Returns Found
                                </h3>

                                <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">
                                    No supplier returns match your search criteria. Create a return when goods need to be sent back to a supplier.
                                </p>

                                @can('supplier-returns.create')
                                    <a href="{{ route('supplier-returns.create') }}"
                                       class="mt-5 inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                                        <i data-lucide="plus" class="h-4 w-4"></i>
                                        Create Supplier Return
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($returns->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $returns->links() }}
            </div>
        @endif

    </div>
</div>
@endsection
