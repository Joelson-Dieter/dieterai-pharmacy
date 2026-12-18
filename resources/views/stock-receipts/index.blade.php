@extends('layouts.app')

@section('title', 'Stock Receipts')

@section('content')

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Stock Receipts</h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage supplier deliveries, goods received notes and inventory batch registration.
            </p>
        </div>

        @can('stock-receipts.create')
            <a href="{{ route('stock-receipts.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="plus" class="h-4 w-4"></i>
                New Stock Receipt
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

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <div class="font-semibold">Please review the following errors:</div>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

        {{-- Total Receipts --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Receipts</p>
                <i data-lucide="clipboard-list" class="h-5 w-5 text-[#1034A6]"></i>
            </div>

            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalReceipts ?? 0) }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                All recorded stock receipts
            </p>
        </div>

        {{-- Draft Receipts --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Draft Receipts</p>
                <i data-lucide="file-edit" class="h-5 w-5 text-amber-500"></i>
            </div>

            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($draftReceipts ?? 0) }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Awaiting confirmation
            </p>
        </div>

        {{-- Confirmed Receipts --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Confirmed Receipts</p>
                <i data-lucide="check-circle" class="h-5 w-5 text-green-600"></i>
            </div>

            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($confirmedReceipts ?? 0) }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Successfully added to inventory
            </p>
        </div>

    </div>

    {{-- Stock Receipts Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        {{-- Table Header --}}
        <div class="border-b border-slate-200 p-5">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">
                        Goods Received Notes
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Review supplier deliveries and receipt confirmation records.
                    </p>
                </div>

                <form method="GET"
                      action="{{ route('stock-receipts.index') }}"
                      class="flex flex-col sm:flex-row gap-2">

                    <div class="relative">
                        <i data-lucide="search"
                           class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400"></i>

                        <input type="text"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="Search receipts..."
                               class="w-full sm:w-64 rounded-lg border border-slate-300 py-2.5 pl-9 pr-3 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    </div>

                    <select name="status"
                            class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All Statuses</option>
                        <option value="draft" @selected(request('status') === 'draft')>
                            Draft
                        </option>
                        <option value="confirmed" @selected(request('status') === 'confirmed')>
                            Confirmed
                        </option>
                        <option value="cancelled" @selected(request('status') === 'cancelled')>
                            Cancelled
                        </option>
                    </select>

                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785]">
                        <i data-lucide="filter" class="h-4 w-4"></i>
                        Filter
                    </button>

                    @if(request()->hasAny(['search', 'status']))
                        <a href="{{ route('stock-receipts.index') }}"
                           class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50">
                            Clear
                        </a>
                    @endif

                </form>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Receipt Number</th>
                        <th class="px-5 py-4 font-semibold">Supplier</th>
                        <th class="px-5 py-4 font-semibold">Supplier Invoice</th>
                        <th class="px-5 py-4 font-semibold text-center">Items</th>
                        <th class="px-5 py-4 font-semibold">Received Date</th>
                        <th class="px-5 py-4 font-semibold text-right">Total Amount</th>
                        <th class="px-5 py-4 font-semibold text-center">Status</th>
                        <th class="px-5 py-4 font-semibold text-center">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($receipts as $receipt)

                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            {{-- Receipt Number --}}
                            <td class="px-5 py-4">
                                <a href="{{ route('stock-receipts.show', $receipt) }}"
                                   class="font-semibold text-[#1034A6] hover:text-[#0b2785]">
                                    {{ $receipt->receipt_number }}
                                </a>

                                @if($receipt->purchase_order_number)
                                    <p class="mt-1 text-xs text-slate-400">
                                        PO: {{ $receipt->purchase_order_number }}
                                    </p>
                                @endif
                            </td>

                            {{-- Supplier --}}
                            <td class="px-5 py-4">
                                <div class="font-medium text-slate-700">
                                    {{ $receipt->supplier?->name ?? 'Walk-in / Unspecified' }}
                                </div>

                                @if($receipt->supplier?->code)
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ $receipt->supplier->code }}
                                    </p>
                                @endif
                            </td>

                            {{-- Supplier Invoice --}}
                            <td class="px-5 py-4 text-slate-600">
                                {{ $receipt->supplier_invoice_number ?: '—' }}
                            </td>

                            {{-- Items --}}
                            <td class="px-5 py-4 text-center">
                                <span class="font-medium text-slate-700">
                                    {{ number_format($receipt->items_count ?? $receipt->items->count()) }}
                                </span>
                            </td>

                            {{-- Received Date --}}
                            <td class="px-5 py-4 text-slate-600">
                                {{ $receipt->received_at?->format('d M Y') ?? '—' }}
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ $receipt->received_at?->format('h:i A') ?? '' }}
                                </p>
                            </td>

                            {{-- Total Amount --}}
                            <td class="px-5 py-4 text-right">
                                <span class="font-semibold text-slate-800">
                                    KSh {{ number_format((float) $receipt->total_amount, 2) }}
                                </span>
                            </td>

                            {{-- Status --}}
                            <td class="px-5 py-4 text-center">
                                @if($receipt->status === 'confirmed')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-green-600"></span>
                                        Confirmed
                                    </span>
                                @elseif($receipt->status === 'draft')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                        Draft
                                    </span>
                                @elseif($receipt->status === 'cancelled')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-red-600"></span>
                                        Cancelled
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                        {{ ucfirst(str_replace('_', ' ', $receipt->status)) }}
                                    </span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-center gap-2">

                                    @can('stock-receipts.view')
                                        <a href="{{ route('stock-receipts.show', $receipt) }}"
                                           title="View receipt"
                                           class="inline-flex items-center justify-center rounded-lg border border-slate-200 p-2 text-slate-600 transition-colors hover:border-[#1034A6] hover:bg-blue-50 hover:text-[#1034A6]">
                                            <i data-lucide="eye" class="h-4 w-4"></i>
                                        </a>
                                    @endcan

                                    @if($receipt->status === 'draft')

                                        @can('stock-receipts.update')
                                            <a href="{{ route('stock-receipts.edit', $receipt) }}"
                                               title="Edit receipt"
                                               class="inline-flex items-center justify-center rounded-lg border border-slate-200 p-2 text-slate-600 transition-colors hover:border-amber-400 hover:bg-amber-50 hover:text-amber-700">
                                                <i data-lucide="pencil" class="h-4 w-4"></i>
                                            </a>
                                        @endcan

                                    @endif

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center">
                                <div class="flex flex-col items-center">
                                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                                        <i data-lucide="package-open" class="h-6 w-6 text-slate-400"></i>
                                    </div>

                                    <h3 class="mt-3 text-sm font-semibold text-slate-700">
                                        No stock receipts found
                                    </h3>

                                    <p class="mt-1 text-sm text-slate-500">
                                        No receipts match your search or filter criteria.
                                    </p>

                                    @can('stock-receipts.create')
                                        <a href="{{ route('stock-receipts.create') }}"
                                           class="mt-4 inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                                            <i data-lucide="plus" class="h-4 w-4"></i>
                                            Create Stock Receipt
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
        @if($receipts->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <p class="text-sm text-slate-500">
                        Showing
                        <span class="font-semibold text-slate-700">{{ $receipts->firstItem() }}</span>
                        to
                        <span class="font-semibold text-slate-700">{{ $receipts->lastItem() }}</span>
                        of
                        <span class="font-semibold text-slate-700">{{ $receipts->total() }}</span>
                        receipts
                    </p>

                    {{ $receipts->withQueryString()->links() }}
                </div>
            </div>
        @endif

    </div>

</div>

@endsection
