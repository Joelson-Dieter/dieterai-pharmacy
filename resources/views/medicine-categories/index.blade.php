@extends('layouts.app')

@section('title', 'Medicine Categories')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Medicine Categories</h1>
            <p class="mt-1 text-sm text-slate-500">
                Organise medicines into categories for easier management.
            </p>
        </div>

        @can('medicine-categories.create')
            <a href="{{ route('medicine-categories.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Add Category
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
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Categories</p>
                <i data-lucide="layers" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalCategories) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">All registered categories</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Active Categories</p>
                <i data-lucide="check-circle" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($activeCategories) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Available for medicine registration</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Inactive Categories</p>
                <i data-lucide="ban" class="h-5 w-5 text-slate-400"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($inactiveCategories) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Currently unavailable</p>
        </div>

    </div>

    {{-- Category Register --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col gap-4 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-800">Category Register</h2>
                <p class="mt-1 text-sm text-slate-500">
                    View and manage your medicine categories.
                </p>
            </div>

            <form method="GET"
                  action="{{ route('medicine-categories.index') }}"
                  class="flex w-full gap-2 sm:w-auto">

                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search categories..."
                    class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20 sm:w-64"
                >

                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#0b2785]">
                    <i data-lucide="search" class="h-4 w-4"></i>
                    Search
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1000px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Category Code</th>
                        <th class="px-5 py-4 font-semibold">Category Name</th>
                        <th class="px-5 py-4 font-semibold">Description</th>
                        <th class="px-5 py-4 text-center font-semibold">Medicines</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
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

                            <td class="max-w-xs px-5 py-4 text-slate-500">
                                {{ $category->description ?: '—' }}
                            </td>

                            <td class="px-5 py-4 text-center font-semibold text-slate-700">
                                {{ number_format($category->medicines_count) }}
                            </td>

                            <td class="px-5 py-4">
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

                                    {{-- View --}}
                                    @can('medicine-categories.view')
                                        <a href="{{ route('medicine-categories.show', $category) }}"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-[#1034A6] hover:bg-blue-50 hover:text-[#1034A6]"
                                           title="View category">

                                            <i data-lucide="eye" class="h-4 w-4"></i>
                                            View
                                        </a>
                                    @endcan

                                    {{-- Edit --}}
                                    @can('medicine-categories.update')
                                        <a href="{{ route('medicine-categories.edit', $category) }}"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-[#1034A6] transition hover:bg-blue-100"
                                           title="Edit category">

                                            <i data-lucide="pencil" class="h-4 w-4"></i>
                                            Edit
                                        </a>

                                        {{-- Activate / Deactivate --}}
                                        <form method="POST"
                                              action="{{ route('medicine-categories.toggle-status', $category) }}"
                                              onsubmit="return confirm('Are you sure you want to {{ $category->is_active ? 'deactivate' : 'activate' }} this category?')">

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
                                    No categories found
                                </p>

                                <p class="mt-1 text-sm text-slate-500">
                                    @if($search)
                                        Try a different search term.
                                    @else
                                        Start by adding your first medicine category.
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
