@extends('layouts.app')

@section('title', 'Expense Categories')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Expense Categories</h1>
            <p class="mt-1 text-sm text-slate-500">
                Organise and classify pharmacy expenses for accurate financial reporting.
            </p>
        </div>

        @can('expense-categories.create')
            <a href="{{ route('expense-categories.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Add Expense Category
            </a>
        @endcan
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Categories</p>
                <i data-lucide="layers" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($summary['total']) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">All registered categories</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Active Categories</p>
                <i data-lucide="check-circle" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($summary['active']) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Available for expense recording</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Operating Expenses</p>
                <i data-lucide="building-2" class="h-5 w-5 text-amber-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($summary['operating']) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Day-to-day business costs</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Stock Loss Categories</p>
                <i data-lucide="package-x" class="h-5 w-5 text-red-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($summary['stock_losses']) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Expired, damaged and stolen stock</p>
        </div>

    </div>

    {{-- Category Register --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <div class="mb-4">
                <h2 class="text-base font-semibold text-slate-800">Expense Category Register</h2>
                <p class="mt-1 text-sm text-slate-500">
                    View, classify and manage your expense categories.
                </p>
            </div>

            <form method="GET"
                  action="{{ route('expense-categories.index') }}"
                  class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">

                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Search name, code or description..."
                    class="min-w-0 rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20"
                >

                <select
                    name="classification"
                    class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">

                    <option value="">All Classifications</option>

                    @foreach($classifications as $value => $label)
                        <option value="{{ $value }}"
                            @selected(request('classification') === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>

                <select
                    name="status"
                    class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">

                    <option value="">All Statuses</option>
                    <option value="active" @selected(request('status') === 'active')>
                        Active
                    </option>
                    <option value="inactive" @selected(request('status') === 'inactive')>
                        Inactive
                    </option>
                </select>

                <div class="flex gap-2">
                    <button type="submit"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                        <i data-lucide="search" class="h-4 w-4"></i>
                        Filter
                    </button>

                    <a href="{{ route('expense-categories.index') }}"
                       class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                        Reset
                    </a>
                </div>

            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1050px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Category Code</th>
                        <th class="px-5 py-4 font-semibold">Category Name</th>
                        <th class="px-5 py-4 font-semibold">Classification</th>
                        <th class="px-5 py-4 font-semibold">Description</th>
                        <th class="px-5 py-4 text-center font-semibold">Status</th>
                        <th class="px-5 py-4 text-center font-semibold">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($categories as $category)

                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            <td class="whitespace-nowrap px-5 py-4 font-semibold text-[#1034A6]">
                                {{ $category->code }}
                            </td>

                            <td class="px-5 py-4 font-medium text-slate-800">
                                {{ $category->name }}
                            </td>

                            <td class="px-5 py-4">
                                @php
                                    $classificationStyles = [
                                        'operating_expense' => 'bg-blue-50 text-blue-700',
                                        'finance_cost' => 'bg-amber-50 text-amber-700',
                                        'stock_loss' => 'bg-red-50 text-red-700',
                                        'other_expense' => 'bg-slate-100 text-slate-700',
                                    ];
                                @endphp

                                <span class="inline-flex whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold {{ $classificationStyles[$category->classification] ?? 'bg-slate-100 text-slate-600' }}">
                                    {{ $category->classification_label }}
                                </span>
                            </td>

                            <td class="max-w-xs px-5 py-4 text-slate-500">
                                {{ $category->description ?: '—' }}
                            </td>

                            <td class="px-5 py-4 text-center">
                                @if($category->is_active)
                                    <span class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-center gap-2 whitespace-nowrap">

                                    @can('expense-categories.edit')
                                        <a href="{{ route('expense-categories.edit', $category) }}"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-[#1034A6] transition hover:bg-blue-100"
                                           title="Edit category">

                                            <i data-lucide="pencil" class="h-4 w-4"></i>
                                            Edit
                                        </a>

                                        <form method="POST"
                                              action="{{ route('expense-categories.toggle-status', $category) }}"
                                              onsubmit="return confirm('Are you sure you want to {{ $category->is_active ? 'deactivate' : 'activate' }} this expense category?')">

                                            @csrf
                                            @method('PATCH')

                                            <button type="submit"
                                                    class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-2 text-xs font-semibold transition
                                                    {{ $category->is_active
                                                        ? 'border-red-200 bg-red-50 text-red-700 hover:bg-red-100'
                                                        : 'border-green-200 bg-green-50 text-green-700 hover:bg-green-100' }}">

                                                <i data-lucide="power" class="h-4 w-4"></i>

                                                {{ $category->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    @endcan

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <i data-lucide="layers" class="mx-auto h-10 w-10 text-slate-300"></i>

                                <p class="mt-3 font-medium text-slate-700">
                                    No expense categories found
                                </p>

                                <p class="mt-1 text-sm text-slate-500">
                                    @if(request()->hasAny(['search', 'classification', 'status']))
                                        Try changing or clearing your filters.
                                    @else
                                        Start by adding your first expense category.
                                    @endif
                                </p>
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($categories->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $categories->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
