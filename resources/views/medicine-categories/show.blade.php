@extends('layouts.app')

@section('title', 'Medicine Category Details')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">{{ $category->name }}</h1>
            <p class="mt-1 text-sm text-slate-500">
                Category details and medicines registered under this category.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('medicine-categories.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back
            </a>

            @can('medicine-categories.update')
                <a href="{{ route('medicine-categories.edit', $category) }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                    <i data-lucide="pencil" class="h-4 w-4"></i>
                    Edit Category
                </a>
            @endcan
        </div>
    </div>

    {{-- Success Message --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Category Code</p>
                <i data-lucide="hash" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ $category->code }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Unique category reference</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Registered Medicines</p>
                <i data-lucide="pill" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($category->medicines_count) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Medicines assigned to this category</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Category Status</p>
                <i data-lucide="activity" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <div class="mt-3">
                @if($category->is_active)
                    <span class="inline-flex rounded-full bg-green-100 px-3 py-1.5 text-sm font-semibold text-green-700">
                        Active
                    </span>
                @else
                    <span class="inline-flex rounded-full bg-slate-100 px-3 py-1.5 text-sm font-semibold text-slate-600">
                        Inactive
                    </span>
                @endif
            </div>
            <p class="mt-2 text-xs text-slate-400">Current availability</p>
        </div>

    </div>

    {{-- Category Information --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#1034A6]/10">
                    <i data-lucide="folder-open" class="h-5 w-5 text-[#1034A6]"></i>
                </div>

                <div>
                    <h2 class="text-base font-semibold text-slate-800">
                        Category Information
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        General information and record details.
                    </p>
                </div>
            </div>
        </div>

        <div class="p-5">

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

                {{-- Category Name and Code --}}
                <div class="md:col-span-2">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                Category Name
                            </p>

                            <h3 class="mt-2 text-xl font-bold text-slate-800">
                                {{ $category->name }}
                            </h3>

                            <div class="mt-2 flex items-center gap-2 text-sm text-slate-500">
                                <i data-lucide="hash" class="h-4 w-4"></i>
                                <span class="font-medium">{{ $category->code }}</span>
                            </div>
                        </div>

                        <div>
                            @if($category->is_active)
                                <span class="inline-flex items-center gap-2 rounded-full bg-green-50 px-3 py-1.5 text-xs font-semibold text-green-700">
                                    <span class="h-2 w-2 rounded-full bg-green-500"></span>
                                    Active Category
                                </span>
                            @else
                                <span class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">
                                    <span class="h-2 w-2 rounded-full bg-slate-400"></span>
                                    Inactive Category
                                </span>
                            @endif
                        </div>

                    </div>
                </div>

                {{-- Description --}}
                <div class="border-t border-slate-100 pt-5 md:col-span-2">
                    <div class="flex items-center gap-2">
                        <i data-lucide="align-left" class="h-4 w-4 text-[#738BA5]"></i>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Description
                        </p>
                    </div>

                    <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">
                        {{ $category->description ?: 'No description provided for this category.' }}
                    </p>
                </div>

                {{-- Created On --}}
                <div class="border-t border-slate-100 pt-5">
                    <div class="flex items-center gap-2">
                        <i data-lucide="calendar-plus" class="h-4 w-4 text-[#738BA5]"></i>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Created On
                        </p>
                    </div>

                    <p class="mt-3 text-sm font-semibold text-slate-800">
                        {{ $category->created_at?->format('d M Y') ?? '—' }}
                    </p>

                    <p class="mt-1 text-xs text-slate-500">
                        {{ $category->created_at?->format('h:i A') ?? '' }}
                    </p>
                </div>

                {{-- Last Updated --}}
                <div class="border-t border-slate-100 pt-5">
                    <div class="flex items-center gap-2">
                        <i data-lucide="calendar-clock" class="h-4 w-4 text-[#738BA5]"></i>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Last Updated
                        </p>
                    </div>

                    <p class="mt-3 text-sm font-semibold text-slate-800">
                        {{ $category->updated_at?->format('d M Y') ?? '—' }}
                    </p>

                    <p class="mt-1 text-xs text-slate-500">
                        {{ $category->updated_at?->format('h:i A') ?? '' }}
                    </p>
                </div>

            </div>
        </div>
    </div>

    {{-- Medicines Assigned to Category --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">
                        Medicines in this Category
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        The latest medicines assigned to this category.
                    </p>
                </div>

                <span class="inline-flex w-fit items-center rounded-full bg-[#1034A6]/10 px-3 py-1.5 text-xs font-semibold text-[#1034A6]">
                    {{ number_format($category->medicines_count) }} Medicines
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Medicine Code</th>
                        <th class="px-5 py-4 font-semibold">Medicine Name</th>
                        <th class="px-5 py-4 font-semibold">Dosage Form</th>
                        <th class="px-5 py-4 font-semibold">Strength</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        <th class="px-5 py-4 text-right font-semibold">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($category->medicines as $medicine)
                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            <td class="whitespace-nowrap px-5 py-4 font-semibold text-[#1034A6]">
                                {{ $medicine->medicine_code }}
                            </td>

                            <td class="px-5 py-4 font-medium text-slate-800">
                                {{ $medicine->name }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $medicine->dosage_form ?: '—' }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $medicine->strength ?: '—' }}
                            </td>

                            <td class="px-5 py-4">
                                @if($medicine->is_active)
                                    <span class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <a href="{{ route('medicines.show', $medicine) }}"
                                   class="inline-flex items-center gap-1 font-semibold text-[#1034A6] transition hover:text-[#0b2785] hover:underline">
                                    View
                                    <i data-lucide="arrow-up-right" class="h-4 w-4"></i>
                                </a>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center">
                                <div class="flex flex-col items-center">
                                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                                        <i data-lucide="pill" class="h-6 w-6 text-slate-400"></i>
                                    </div>

                                    <p class="mt-3 text-sm font-semibold text-slate-700">
                                        No medicines registered
                                    </p>

                                    <p class="mt-1 text-xs text-slate-500">
                                        Medicines assigned to this category will appear here.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        @if($category->medicines_count > 10)
            <div class="border-t border-slate-200 p-4 text-sm text-slate-500">
                Showing the latest 10 medicines assigned to this category.
            </div>
        @endif

    </div>

</div>
@endsection
