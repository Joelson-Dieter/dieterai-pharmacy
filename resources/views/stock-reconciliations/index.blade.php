@extends('layouts.app')

@section('title', 'Stock Reconciliation')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Stock Reconciliation</h1>
            <p class="mt-1 text-sm text-slate-500">
                Compare recorded inventory quantities with physical stock counts and resolve discrepancies.
            </p>
        </div>

        <a href="{{ route('stock-reconciliations.create') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
            <i data-lucide="plus" class="h-4 w-4"></i>
            Create Reconciliation
        </a>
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

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <div class="flex items-start gap-2">
                <i data-lucide="alert-circle" class="mt-0.5 h-5 w-5 shrink-0"></i>
                <div>
                    <p class="font-semibold">Please check the following:</p>
                    <ul class="mt-1 list-inside list-disc">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Reconciliations</p>
                <div class="rounded-lg bg-blue-50 p-2">
                    <i data-lucide="clipboard-list" class="h-5 w-5 text-[#1034A6]"></i>
                </div>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalReconciliations) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">All recorded reconciliation sessions</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Drafts</p>
                <div class="rounded-lg bg-amber-50 p-2">
                    <i data-lucide="file-edit" class="h-5 w-5 text-amber-600"></i>
                </div>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($draftReconciliations) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Created but not yet started</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Active Workflows</p>
                <div class="rounded-lg bg-indigo-50 p-2">
                    <i data-lucide="refresh-cw" class="h-5 w-5 text-indigo-600"></i>
                </div>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($activeReconciliations) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Counting, review and adjustment pending</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Completed</p>
                <div class="rounded-lg bg-green-50 p-2">
                    <i data-lucide="check-circle" class="h-5 w-5 text-green-600"></i>
                </div>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($completedReconciliations) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Successfully completed sessions</p>
        </div>

    </div>

    {{-- Reconciliation Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Reconciliation Records</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Review stock counts, progress, discrepancies and approval status.
                    </p>
                </div>

                <form method="GET"
                      action="{{ route('stock-reconciliations.index') }}"
                      class="flex flex-col sm:flex-row gap-2">

                    <div class="relative">
                        <i data-lucide="search"
                           class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>

                        <input type="text"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="Search reconciliation..."
                               class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6] sm:w-56">
                    </div>

                    <select name="status"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All Statuses</option>
                        @foreach([
                            'draft' => 'Draft',
                            'counting' => 'Counting',
                            'submitted' => 'Submitted',
                            'under_review' => 'Under Review',
                            'adjustment_pending' => 'Adjustment Pending',
                            'completed' => 'Completed',
                            'rejected' => 'Rejected',
                            'cancelled' => 'Cancelled',
                        ] as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>

                    <select name="type"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All Types</option>
                        @foreach([
                            'full' => 'Full Stock',
                            'category' => 'Category',
                            'medicine' => 'Medicine',
                            'spot' => 'Spot Check',
                            'cycle' => 'Cycle Count',
                        ] as $value => $label)
                            <option value="{{ $value }}" @selected(request('type') === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>

                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785]">
                        <i data-lucide="filter" class="h-4 w-4"></i>
                        Filter
                    </button>

                    @if(request()->hasAny(['search', 'status', 'type']))
                        <a href="{{ route('stock-reconciliations.index') }}"
                           class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50">
                            Reset
                        </a>
                    @endif

                </form>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Reconciliation</th>
                        <th class="px-5 py-4 font-semibold">Type</th>
                        <th class="px-5 py-4 font-semibold">Category</th>
                        <th class="px-5 py-4 font-semibold">Progress</th>
                        <th class="px-5 py-4 font-semibold">Variances</th>
                        <th class="px-5 py-4 font-semibold">Created By</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        <th class="px-5 py-4 text-right font-semibold">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($reconciliations as $reconciliation)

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

                            $typeLabels = [
                                'full' => 'Full Stock',
                                'category' => 'Category',
                                'medicine' => 'Medicine',
                                'spot' => 'Spot Check',
                                'cycle' => 'Cycle Count',
                            ];

                            $statusLabels = [
                                'draft' => 'Draft',
                                'counting' => 'Counting',
                                'submitted' => 'Submitted',
                                'under_review' => 'Under Review',
                                'adjustment_pending' => 'Adjustment Pending',
                                'completed' => 'Completed',
                                'rejected' => 'Rejected',
                                'cancelled' => 'Cancelled',
                            ];

                            $itemCount = (int) $reconciliation->items_count;
                            $countedCount = (int) $reconciliation->counted_items;

                            $progress = $itemCount > 0
                                ? min(100, ($countedCount / $itemCount) * 100)
                                : 0;
                        @endphp

                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-800">
                                    {{ $reconciliation->reconciliation_number }}
                                </div>
                                <div class="mt-1 max-w-xs truncate text-xs text-slate-500">
                                    {{ $reconciliation->title }}
                                </div>
                                <div class="mt-1 text-xs text-slate-400">
                                    {{ $reconciliation->created_at?->format('d M Y') ?? '—' }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <span class="font-medium text-slate-700">
                                    {{ $typeLabels[$reconciliation->reconciliation_type] ?? ucfirst($reconciliation->reconciliation_type) }}
                                </span>

                                @if($reconciliation->blind_count)
                                    <div class="mt-1 inline-flex items-center gap-1 text-xs text-indigo-600">
                                        <i data-lucide="eye-off" class="h-3 w-3"></i>
                                        Blind count
                                    </div>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $reconciliation->category?->name ?? '—' }}
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex items-center justify-between gap-3 text-xs">
                                    <span class="font-medium text-slate-700">
                                        {{ number_format($countedCount) }}/{{ number_format($itemCount) }}
                                    </span>
                                    <span class="text-slate-400">
                                        {{ number_format($progress, 0) }}%
                                    </span>
                                </div>

                                <div class="mt-2 h-1.5 w-32 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-[#1034A6]"
                                         style="width: {{ $progress }}%">
                                    </div>
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-800">
                                    {{ number_format($reconciliation->variance_items) }}
                                </div>
                                <div class="mt-1 text-xs text-slate-500">
                                    KSh {{ number_format((float) $reconciliation->total_variance_value, 2) }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <div class="font-medium text-slate-700">
                                    {{ $reconciliation->creator?->name ?? 'System' }}
                                </div>
                                @if($reconciliation->assignee)
                                    <div class="mt-1 text-xs text-slate-400">
                                        Assigned: {{ $reconciliation->assignee->name }}
                                    </div>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusStyles[$reconciliation->status] ?? 'bg-slate-100 text-slate-600' }}">
                                    {{ $statusLabels[$reconciliation->status] ?? ucfirst(str_replace('_', ' ', $reconciliation->status)) }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('stock-reconciliations.show', $reconciliation) }}"
                                   class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-[#1034A6] transition-colors hover:border-[#1034A6] hover:bg-blue-50">
                                    View
                                    <i data-lucide="arrow-up-right" class="h-3.5 w-3.5"></i>
                                </a>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" class="px-5 py-16 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-slate-100">
                                    <i data-lucide="clipboard-list" class="h-7 w-7 text-slate-400"></i>
                                </div>

                                <h3 class="mt-4 text-sm font-semibold text-slate-800">
                                    No reconciliation records found
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    Create a stock reconciliation to begin checking your inventory.
                                </p>

                                <a href="{{ route('stock-reconciliations.create') }}"
                                   class="mt-4 inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                                    <i data-lucide="plus" class="h-4 w-4"></i>
                                    Create Reconciliation
                                </a>
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($reconciliations->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $reconciliations->links() }}
            </div>
        @endif

        <div class="border-t border-slate-100 px-5 py-3">
            <p class="text-xs text-slate-400">
                Showing {{ $reconciliations->firstItem() ?? 0 }}
                to {{ $reconciliations->lastItem() ?? 0 }}
                of {{ number_format($reconciliations->total()) }} reconciliation records
            </p>
        </div>

    </div>

</div>
@endsection
