@extends('layouts.app')

@section('title', 'Manufacturers')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Manufacturers</h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage pharmaceutical manufacturers and their registered details.
            </p>
        </div>

        @can('manufacturers.create')
            <a href="{{ route('manufacturers.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Add Manufacturer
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
                <p class="text-sm font-medium text-slate-500">Total Manufacturers</p>
                <i data-lucide="factory" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalManufacturers) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">All registered manufacturers</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Active Manufacturers</p>
                <i data-lucide="check-circle" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($activeManufacturers) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Currently active records</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Inactive Manufacturers</p>
                <i data-lucide="archive" class="h-5 w-5 text-[#738BA5]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($inactiveManufacturers) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Inactive or suspended records</p>
        </div>

    </div>

    {{-- Manufacturer Register --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">

                <div>
                    <h2 class="text-base font-semibold text-slate-800">
                        Manufacturer Register
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        A directory of pharmaceutical manufacturers registered in the system.
                    </p>
                </div>

                <form action="{{ route('manufacturers.index') }}" method="GET"
                      class="flex w-full flex-col gap-2 sm:flex-row lg:w-auto">

                    <div class="relative flex-1 lg:w-80">
                        <i data-lucide="search"
                           class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>

                        <input
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Search manufacturers..."
                            class="w-full rounded-lg border border-slate-300 py-2.5 pl-10 pr-3 text-sm text-slate-900 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10"
                        >
                    </div>

                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                        <i data-lucide="search" class="h-4 w-4"></i>
                        Search
                    </button>

                    @if($search)
                        <a href="{{ route('manufacturers.index') }}"
                           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                            <i data-lucide="x" class="h-4 w-4"></i>
                            Clear
                        </a>
                    @endif

                </form>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1000px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Manufacturer</th>
                        <th class="px-5 py-4 font-semibold">Contact Person</th>
                        <th class="px-5 py-4 font-semibold">Contact Details</th>
                        <th class="px-5 py-4 font-semibold">Country</th>
                        <th class="px-5 py-4 font-semibold">Medicines</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        <th class="px-5 py-4 text-right font-semibold">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($manufacturers as $manufacturer)
                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-800">
                                    {{ $manufacturer->name }}
                                </div>
                                <div class="mt-1 text-xs font-medium text-[#1034A6]">
                                    {{ $manufacturer->code }}
                                </div>
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $manufacturer->contact_person ?: '—' }}
                            </td>

                            <td class="px-5 py-4">
                                @if($manufacturer->email)
                                    <div class="text-slate-700">{{ $manufacturer->email }}</div>
                                @endif

                                @if($manufacturer->phone)
                                    <div class="mt-1 text-xs text-slate-500">
                                        {{ $manufacturer->phone }}
                                    </div>
                                @endif

                                @if(!$manufacturer->email && !$manufacturer->phone)
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $manufacturer->country ?: '—' }}
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full bg-[#1034A6]/10 px-3 py-1 text-xs font-semibold text-[#1034A6]">
                                    {{ number_format($manufacturer->medicines_count) }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                @if($manufacturer->is_active)
                                    <span class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">

                                    <a href="{{ route('manufacturers.show', $manufacturer) }}"
                                       class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-[#1034A6] hover:bg-[#1034A6]/5 hover:text-[#1034A6]">
                                        <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                        View
                                    </a>

                                    @can('manufacturers.update')
                                        <a href="{{ route('manufacturers.edit', $manufacturer) }}"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-[#1034A6] hover:bg-[#1034A6]/5 hover:text-[#1034A6]">
                                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                            Edit
                                        </a>

                                        <form action="{{ route('manufacturers.toggle-status', $manufacturer) }}"
                                              method="POST"
                                              onsubmit="return confirm('Are you sure you want to change this manufacturer status?');">
                                            @csrf
                                            @method('PATCH')

                                            <button type="submit"
                                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-amber-300 hover:bg-amber-50 hover:text-amber-700">
                                                <i data-lucide="power" class="h-3.5 w-3.5"></i>
                                                {{ $manufacturer->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    @endcan

                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center">
                                <div class="flex flex-col items-center">
                                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                                        <i data-lucide="factory" class="h-6 w-6 text-slate-400"></i>
                                    </div>

                                    <p class="mt-3 text-sm font-semibold text-slate-700">
                                        No manufacturers found
                                    </p>

                                    <p class="mt-1 text-xs text-slate-500">
                                        @if($search)
                                            Try changing your search criteria.
                                        @else
                                            Registered manufacturers will appear here.
                                        @endif
                                    </p>

                                    @can('manufacturers.create')
                                        @if(!$search)
                                            <a href="{{ route('manufacturers.create') }}"
                                               class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#1034A6] hover:underline">
                                                <i data-lucide="plus" class="h-4 w-4"></i>
                                                Register your first manufacturer
                                            </a>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($manufacturers->hasPages())
            <div class="border-t border-slate-200 p-4">
                {{ $manufacturers->links() }}
            </div>
        @endif

        <div class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">
            Showing {{ $manufacturers->firstItem() ?? 0 }}
            to {{ $manufacturers->lastItem() ?? 0 }}
            of {{ number_format($manufacturers->total()) }} manufacturers
        </div>

    </div>

</div>
@endsection
