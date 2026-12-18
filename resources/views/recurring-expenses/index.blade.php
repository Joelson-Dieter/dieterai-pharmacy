@extends('layouts.app')

@section('title', 'Recurring Expenses')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Recurring Expenses</h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage regular expenses, generation schedules and automatically prepared expense drafts.
            </p>
        </div>

        @can('recurring-expenses.create')
            <a href="{{ route('recurring-expenses.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Add Recurring Expense
            </a>
        @endcan
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            <div class="flex items-center gap-2">
                <i data-lucide="check-circle" class="h-4 w-4"></i>
                {{ session('success') }}
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <div class="flex items-center gap-2">
                <i data-lucide="alert-circle" class="h-4 w-4"></i>
                {{ session('error') }}
            </div>
        </div>
    @endif

    @if(session('info'))
        <div class="rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-700">
            <div class="flex items-center gap-2">
                <i data-lucide="info" class="h-4 w-4"></i>
                {{ session('info') }}
            </div>
        </div>
    @endif

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4">
            <p class="text-sm font-semibold text-red-800">Please correct the following errors:</p>
            <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-700">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Templates</p>
                <i data-lucide="repeat" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($summary['total'] ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">All recurring expense templates</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Active</p>
                <i data-lucide="play-circle" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($summary['active'] ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Schedules currently running</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Paused</p>
                <i data-lucide="pause-circle" class="h-5 w-5 text-amber-500"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($summary['paused'] ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Temporarily suspended schedules</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Completed</p>
                <i data-lucide="check-circle" class="h-5 w-5 text-slate-500"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($summary['completed'] ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Schedules that have ended</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Due for Generation</p>
                <i data-lucide="calendar-clock" class="h-5 w-5 text-orange-500"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($summary['due'] ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Schedules awaiting draft generation</p>
        </div>

    </div>

    {{-- Search and Filters --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <form method="GET" action="{{ route('recurring-expenses.index') }}">
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">

                <div class="xl:col-span-2">
                    <label for="search" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Search Recurring Expenses
                    </label>
                    <div class="relative">
                        <i data-lucide="search" class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="text"
                               name="search"
                               id="search"
                               value="{{ request('search') }}"
                               placeholder="Number, description, payee or supplier..."
                               class="w-full rounded-lg border border-slate-300 py-2.5 pl-10 pr-3 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    </div>
                </div>

                <div>
                    <label for="category" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Expense Category
                    </label>
                    <select name="category"
                            id="category"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All Categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="frequency" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Frequency
                    </label>
                    <select name="frequency"
                            id="frequency"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All Frequencies</option>
                        @foreach($frequencies as $value => $label)
                            <option value="{{ $value }}" @selected(request('frequency') === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Status
                    </label>
                    <select name="status"
                            id="status"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All Statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="paused" @selected(request('status') === 'paused')>Paused</option>
                        <option value="completed" @selected(request('status') === 'completed')>Completed</option>
                    </select>
                </div>

            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-slate-400">
                    Search by recurring number, description, payee or supplier.
                </p>

                <div class="flex items-center gap-2">
                    <a href="{{ route('recurring-expenses.index') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                        Reset
                    </a>

                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                        <i data-lucide="filter" class="h-4 w-4"></i>
                        Apply Filters
                    </button>
                </div>
            </div>
        </form>
    </div>

    {{-- Recurring Expenses Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-200 p-5">
            <div>
                <h2 class="text-base font-semibold text-slate-800">Recurring Expense Register</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Review schedules and the draft expenses generated from them.
                </p>
            </div>

            <p class="text-sm text-slate-500">
                {{ $recurringExpenses->total() }} records found
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1150px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Recurring Expense</th>
                        <th class="px-5 py-4 font-semibold">Category / Payee</th>
                        <th class="px-5 py-4 font-semibold">Schedule</th>
                        <th class="px-5 py-4 font-semibold">Next Generation</th>
                        <th class="px-5 py-4 font-semibold">Generated</th>
                        <th class="px-5 py-4 font-semibold">Estimated Amount</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        <th class="px-5 py-4 text-right font-semibold">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse($recurringExpenses as $recurring)

                        @php
                            $statusClasses = [
                                'active' => 'bg-green-100 text-green-800',
                                'paused' => 'bg-amber-100 text-amber-800',
                                'completed' => 'bg-slate-100 text-slate-700',
                            ];

                            $statusClass = $statusClasses[$recurring->status] ?? 'bg-slate-100 text-slate-700';

                            $payee = $recurring->supplier?->name
                                ?? $recurring->payee_name
                                ?? 'Not specified';
                        @endphp

                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            <td class="px-5 py-4">
                                <a href="{{ route('recurring-expenses.show', $recurring) }}"
                                   class="font-semibold text-[#1034A6] hover:underline">
                                    {{ $recurring->recurring_number }}
                                </a>
                                <p class="mt-1 max-w-xs truncate text-xs text-slate-500">
                                    {{ $recurring->description }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-800">
                                    {{ $recurring->category?->name ?? 'Category unavailable' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $payee }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-700">
                                    {{ $recurring->frequency_label }}
                                </p>
                                @if(($recurring->interval_count ?? 1) > 1)
                                    <p class="mt-1 text-xs text-slate-400">
                                        Every {{ $recurring->interval_count }} intervals
                                    </p>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-700">
                                    {{ $recurring->next_generation_date?->format('d M Y') ?? '—' }}
                                </p>
                                @if($recurring->status === 'active' && $recurring->isDueForGeneration())
                                    <p class="mt-1 text-xs font-medium text-orange-600">Generation due</p>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">
                                    {{ number_format($recurring->expenses_count ?? 0) }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">
                                    {{ $recurring->currency ?? 'KES' }}
                                    {{ number_format((float) $recurring->total_amount, 2) }}
                                </p>
                                <p class="mt-1 text-xs text-slate-400">Per occurrence</p>
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClass }}">
                                    {{ ucfirst($recurring->status) }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    @can('recurring-expenses.view')
                                        <a href="{{ route('recurring-expenses.show', $recurring) }}"
                                           title="View recurring expense"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition-colors hover:border-[#1034A6] hover:bg-blue-50 hover:text-[#1034A6]">
                                            <i data-lucide="eye" class="h-4 w-4"></i>
                                            View
                                        </a>
                                    @endcan

                                    @if(in_array($recurring->status, ['active', 'paused']))
                                        @can('recurring-expenses.edit')
                                            <a href="{{ route('recurring-expenses.edit', $recurring) }}"
                                               title="Edit recurring expense"
                                               class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white p-2 text-slate-600 transition-colors hover:border-[#1034A6] hover:bg-blue-50 hover:text-[#1034A6]">
                                                <i data-lucide="pencil" class="h-4 w-4"></i>
                                            </a>
                                        @endcan
                                    @endif
                                </div>
                            </td>

                        </tr>

                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-14 text-center">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                                    <i data-lucide="repeat" class="h-6 w-6 text-slate-400"></i>
                                </div>
                                <h3 class="mt-3 text-sm font-semibold text-slate-800">
                                    No recurring expenses found
                                </h3>
                                <p class="mt-1 text-sm text-slate-500">
                                    No recurring expenses match your search or filter criteria.
                                </p>

                                @can('recurring-expenses.create')
                                    <a href="{{ route('recurring-expenses.create') }}"
                                       class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#1034A6] hover:underline">
                                        <i data-lucide="plus" class="h-4 w-4"></i>
                                        Create a recurring expense
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($recurringExpenses->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $recurringExpenses->withQueryString()->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
