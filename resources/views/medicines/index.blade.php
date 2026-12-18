@extends('layouts.app')

@section('title', 'Medicine Register')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Medicine Register
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage your medicine catalogue, classifications, formulations and standard pricing.
            </p>
        </div>

        @can('medicines.create')
            <a href="{{ route('medicines.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="plus-circle" class="h-4 w-4"></i>
                Register New Medicine
            </a>
        @endcan
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <p class="mb-1 font-semibold">Please correct the following:</p>
            <ul class="list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Statistics: Three Equal-Width Horizontal Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

        {{-- Total Medicines --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">
                    Total Medicines
                </p>
                <i data-lucide="pill" class="h-5 w-5 text-[#1034A6]"></i>
            </div>

            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalMedicines) }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                All registered medicine records
            </p>
        </div>

        {{-- Active Medicines --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">
                    Active Medicines
                </p>
                <i data-lucide="check-circle" class="h-5 w-5 text-green-600"></i>
            </div>

            <p class="mt-3 text-3xl font-bold text-green-700">
                {{ number_format($activeMedicines) }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Medicines currently active
            </p>
        </div>

        {{-- Inactive Medicines --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">
                    Inactive Medicines
                </p>
                <i data-lucide="ban" class="h-5 w-5 text-[#738BA5]"></i>
            </div>

            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($inactiveMedicines) }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Deactivated medicine records
            </p>
        </div>

    </div>

    {{-- Medicine Catalogue --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        {{-- Catalogue Header --}}
        <div class="border-b border-slate-200 p-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">
                        Medicine Catalogue
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        View and manage registered medicines and their standard information.
                    </p>
                </div>

                <span class="inline-flex w-fit items-center rounded-full bg-blue-50 px-3 py-1.5 text-xs font-semibold text-[#1034A6]">
                    {{ number_format($medicines->total()) }} Records
                </span>
            </div>
        </div>

        {{-- Search and Filters --}}
        <div class="border-b border-slate-200 bg-slate-50/60 p-5">
            <form method="GET"
                  action="{{ route('medicines.index') }}"
                  class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-6">

                {{-- Search --}}
                <div class="relative sm:col-span-2 xl:col-span-2">
                    <i data-lucide="search"
                       class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>

                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search medicine, code, generic name or barcode..."
                        aria-label="Search medicines"
                        class="w-full rounded-lg border border-slate-200 bg-white py-2.5 pl-9 pr-3 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10"
                    >
                </div>

                {{-- Category --}}
                <select name="category"
                        aria-label="Filter by category"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-600 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                    <option value="">All Categories</option>

                    @foreach($categories as $category)
                        <option value="{{ $category->id }}"
                            @selected(request('category') == $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>

                {{-- Manufacturer --}}
                <select name="manufacturer"
                        aria-label="Filter by manufacturer"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-600 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                    <option value="">All Manufacturers</option>

                    @foreach($manufacturers as $manufacturer)
                        <option value="{{ $manufacturer->id }}"
                            @selected(request('manufacturer') == $manufacturer->id)>
                            {{ $manufacturer->name }}
                        </option>
                    @endforeach
                </select>

                {{-- Status --}}
                <select name="status"
                        aria-label="Filter by status"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-600 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                    <option value="">All Statuses</option>
                    <option value="active" @selected(request('status') === 'active')>
                        Active
                    </option>
                    <option value="inactive" @selected(request('status') === 'inactive')>
                        Inactive
                    </option>
                </select>

                {{-- Filter Actions --}}
                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                        <i data-lucide="filter" class="h-4 w-4"></i>
                        Filter
                    </button>

                    <a href="{{ route('medicines.index') }}"
                       class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-100"
                       title="Reset filters">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                </div>

            </form>
        </div>

        {{-- Medicine Table --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1250px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Medicine</th>
                        <th class="px-5 py-4 font-semibold">Medicine Code</th>
                        <th class="px-5 py-4 font-semibold">Category</th>
                        <th class="px-5 py-4 font-semibold">Manufacturer</th>
                        <th class="px-5 py-4 font-semibold">Dosage Form</th>
                        <th class="px-5 py-4 font-semibold">Strength</th>
                        <th class="px-5 py-4 font-semibold">Base Unit</th>
                        <th class="px-5 py-4 text-right font-semibold">Selling Price</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        <th class="px-5 py-4 text-center font-semibold">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($medicines as $medicine)

                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            {{-- Medicine --}}
                            <td class="px-5 py-4">
                                <div>
                                    <p class="font-semibold text-slate-800">
                                        {{ $medicine->name }}
                                    </p>

                                    @if($medicine->generic_name)
                                        <p class="mt-0.5 text-xs text-slate-400">
                                            Generic: {{ $medicine->generic_name }}
                                        </p>
                                    @elseif($medicine->brand_name)
                                        <p class="mt-0.5 text-xs text-slate-400">
                                            Brand: {{ $medicine->brand_name }}
                                        </p>
                                    @endif
                                </div>
                            </td>

                            {{-- Medicine Code --}}
                            <td class="px-5 py-4">
                                <span class="font-semibold text-[#1034A6]">
                                    {{ $medicine->medicine_code }}
                                </span>
                            </td>

                            {{-- Category --}}
                            <td class="px-5 py-4 text-slate-600">
                                {{ $medicine->category?->name ?? 'Unclassified' }}
                            </td>

                            {{-- Manufacturer --}}
                            <td class="px-5 py-4 text-slate-600">
                                {{ $medicine->manufacturer?->name ?? 'Not specified' }}
                            </td>

                            {{-- Dosage Form --}}
                            <td class="px-5 py-4 text-slate-600">
                                {{ $medicine->dosage_form }}
                            </td>

                            {{-- Strength --}}
                            <td class="px-5 py-4 text-slate-600">
                                {{ $medicine->strength ?: '—' }}
                            </td>

                            {{-- Base Unit --}}
                            <td class="px-5 py-4 text-slate-600">
                                {{ $medicine->base_unit }}
                            </td>

                            {{-- Selling Price --}}
                            <td class="px-5 py-4 text-right font-semibold text-slate-800">
                                KSh {{ number_format((float) $medicine->standard_selling_price, 2) }}
                            </td>

                            {{-- Status --}}
                            <td class="px-5 py-4">
                                @if($medicine->is_active)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-center gap-2">

                                    {{-- View --}}
                                    @can('medicines.view')
                                        <a href="{{ route('medicines.show', $medicine) }}"
                                           class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition-colors hover:border-[#1034A6] hover:bg-blue-50 hover:text-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20"
                                           title="View medicine">
                                            <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                            View
                                        </a>
                                    @endcan

                                    {{-- Edit and Toggle Status --}}
                                    @can('medicines.update')
                                        <a href="{{ route('medicines.edit', $medicine) }}"
                                           class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-[#1034A6]/30 bg-blue-50 px-3 py-2 text-xs font-semibold !text-[#1034A6] transition-colors duration-200 hover:border-[#1034A6] hover:bg-[#1034A6] hover:!text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6]/30 focus:ring-offset-1">
                                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                            Edit
                                        </a>

                                        <form method="POST"
                                              action="{{ route('medicines.toggle-status', $medicine) }}"
                                              onsubmit="return confirm('Are you sure you want to {{ $medicine->is_active ? 'deactivate' : 'activate' }} this medicine?');">
                                            @csrf
                                            @method('PATCH')

                                            <button type="submit"
                                                    class="inline-flex items-center justify-center gap-1.5 rounded-lg border {{ $medicine->is_active ? 'border-red-200 bg-red-50 text-red-700 hover:border-red-600 hover:bg-red-600 hover:text-white' : 'border-green-200 bg-green-50 text-green-700 hover:border-green-600 hover:bg-green-600 hover:text-white' }} px-3 py-2 text-xs font-semibold transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-offset-1"
                                                    title="{{ $medicine->is_active ? 'Deactivate medicine' : 'Activate medicine' }}">
                                                @if($medicine->is_active)
                                                    <i data-lucide="ban" class="h-3.5 w-3.5"></i>
                                                    Deactivate
                                                @else
                                                    <i data-lucide="check-circle" class="h-3.5 w-3.5"></i>
                                                    Activate
                                                @endif
                                            </button>
                                        </form>
                                    @endcan

                                    @if(!auth()->user()->can('medicines.view') && !auth()->user()->can('medicines.update'))
                                        <span class="text-xs text-slate-400">
                                            No actions available
                                        </span>
                                    @endif

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="10" class="px-5 py-14 text-center">
                                <div class="flex flex-col items-center">

                                    <div class="mb-3 flex h-14 w-14 items-center justify-center rounded-xl bg-blue-50 text-[#1034A6]">
                                        <i data-lucide="pill" class="h-7 w-7"></i>
                                    </div>

                                    <p class="font-semibold text-slate-700">
                                        No medicines found
                                    </p>

                                    <p class="mt-1 max-w-md text-sm text-slate-400">
                                        @if($search || request()->filled('category') || request()->filled('manufacturer') || request()->filled('status'))
                                            No medicines match your current search or filters. Adjust your filters or clear them to try again.
                                        @else
                                            Your medicine register is currently empty. Register your first medicine to get started.
                                        @endif
                                    </p>

                                    <div class="mt-4 flex flex-wrap items-center justify-center gap-2">

                                        @if($search || request()->filled('category') || request()->filled('manufacturer') || request()->filled('status'))
                                            <a href="{{ route('medicines.index') }}"
                                               class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                                                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                                                Clear Filters
                                            </a>
                                        @endif

                                        @can('medicines.create')
                                            <a href="{{ route('medicines.create') }}"
                                               class="inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785] hover:text-white">
                                                <i data-lucide="plus" class="h-4 w-4"></i>
                                                Register Medicine
                                            </a>
                                        @endcan

                                    </div>
                                </div>
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($medicines->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $medicines->withQueryString()->links() }}
            </div>
        @endif

        {{-- Table Footer --}}
        <div class="border-t border-slate-100 px-5 py-3 text-xs text-slate-400">
            Showing {{ $medicines->firstItem() ?? 0 }}–{{ $medicines->lastItem() ?? 0 }}
            of {{ number_format($medicines->total()) }} medicines
        </div>

    </div>

</div>
@endsection
