@extends('layouts.app')

@section('title', 'Manufacturer Details')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                {{ $manufacturer->name }}
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Manufacturer profile, contact information and associated medicines.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('manufacturers.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back
            </a>

            @can('manufacturers.update')
                <a href="{{ route('manufacturers.edit', $manufacturer) }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                    <i data-lucide="pencil" class="h-4 w-4"></i>
                    Edit Manufacturer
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
                <p class="text-sm font-medium text-slate-500">Manufacturer Code</p>
                <i data-lucide="hash" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ $manufacturer->code }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Unique manufacturer reference</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Registered Medicines</p>
                <i data-lucide="pill" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($manufacturer->medicines_count) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Medicines linked to this manufacturer</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Manufacturer Status</p>
                <i data-lucide="activity" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <div class="mt-3">
                @if($manufacturer->is_active)
                    <span class="inline-flex rounded-full bg-green-100 px-3 py-1.5 text-sm font-semibold text-green-700">
                        Active
                    </span>
                @else
                    <span class="inline-flex rounded-full bg-slate-100 px-3 py-1.5 text-sm font-semibold text-slate-600">
                        Inactive
                    </span>
                @endif
            </div>
            <p class="mt-2 text-xs text-slate-400">Current manufacturer status</p>
        </div>

    </div>

    {{-- Manufacturer Profile --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        {{-- Profile Header --}}
        <div class="border-b border-slate-200 bg-slate-50/70 p-5 sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

                <div class="flex min-w-0 items-center gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-[#1034A6]/10">
                        <i data-lucide="factory" class="h-7 w-7 text-[#1034A6]"></i>
                    </div>

                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Manufacturer Profile
                        </p>
                        <h2 class="mt-1 truncate text-xl font-bold text-slate-800">
                            {{ $manufacturer->name }}
                        </h2>
                        <p class="mt-1 text-sm font-medium text-slate-500">
                            {{ $manufacturer->code }}
                        </p>
                    </div>
                </div>

                <div>
                    @if($manufacturer->is_active)
                        <span class="inline-flex items-center gap-2 rounded-full bg-green-100 px-4 py-2 text-sm font-semibold text-green-700">
                            <span class="h-2 w-2 rounded-full bg-green-500"></span>
                            Active Manufacturer
                        </span>
                    @else
                        <span class="inline-flex items-center gap-2 rounded-full bg-slate-200 px-4 py-2 text-sm font-semibold text-slate-600">
                            <span class="h-2 w-2 rounded-full bg-slate-500"></span>
                            Inactive Manufacturer
                        </span>
                    @endif
                </div>

            </div>
        </div>

        {{-- Main Information: Two Balanced Columns --}}
        <div class="grid grid-cols-1 gap-0 lg:grid-cols-2">

            {{-- Contact Information --}}
            <div class="p-5 sm:p-6 lg:border-r lg:border-slate-200">
                <div class="mb-6 flex items-center gap-3 border-b border-slate-100 pb-4">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#1034A6]/10">
                        <i data-lucide="contact" class="h-5 w-5 text-[#1034A6]"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-slate-800">
                            Contact Information
                        </h3>
                        <p class="mt-0.5 text-xs text-slate-500">
                            How to reach this manufacturer
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-x-8 gap-y-6 sm:grid-cols-2">

                    {{-- Contact Person --}}
                    <div>
                        <div class="flex items-center gap-2">
                            <i data-lucide="user-round" class="h-4 w-4 text-[#738BA5]"></i>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                Contact Person
                            </p>
                        </div>
                        <p class="mt-2 break-words text-sm font-semibold text-slate-800">
                            {{ $manufacturer->contact_person ?: 'Not provided' }}
                        </p>
                    </div>

                    {{-- Phone --}}
                    <div>
                        <div class="flex items-center gap-2">
                            <i data-lucide="phone" class="h-4 w-4 text-[#738BA5]"></i>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                Phone Number
                            </p>
                        </div>

                        @if($manufacturer->phone)
                            <a href="tel:{{ $manufacturer->phone }}"
                               class="mt-2 inline-block break-words text-sm font-semibold text-[#1034A6] hover:underline">
                                {{ $manufacturer->phone }}
                            </a>
                        @else
                            <p class="mt-2 text-sm text-slate-500">Not provided</p>
                        @endif
                    </div>

                    {{-- Email --}}
                    <div class="sm:col-span-2">
                        <div class="flex items-center gap-2">
                            <i data-lucide="mail" class="h-4 w-4 text-[#738BA5]"></i>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                Email Address
                            </p>
                        </div>

                        @if($manufacturer->email)
                            <a href="mailto:{{ $manufacturer->email }}"
                               class="mt-2 inline-block break-all text-sm font-semibold text-[#1034A6] hover:underline">
                                {{ $manufacturer->email }}
                            </a>
                        @else
                            <p class="mt-2 text-sm text-slate-500">Not provided</p>
                        @endif
                    </div>

                    {{-- Website --}}
                    <div class="sm:col-span-2">
                        <div class="flex items-center gap-2">
                            <i data-lucide="globe" class="h-4 w-4 text-[#738BA5]"></i>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                Official Website
                            </p>
                        </div>

                        @if($manufacturer->website)
                            <a href="{{ $manufacturer->website }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="mt-2 inline-flex max-w-full items-center gap-2 break-all text-sm font-semibold text-[#1034A6] hover:underline">
                                {{ $manufacturer->website }}
                                <i data-lucide="external-link" class="h-4 w-4 shrink-0"></i>
                            </a>
                        @else
                            <p class="mt-2 text-sm text-slate-400">
                                Website not provided
                            </p>
                        @endif
                    </div>

                </div>
            </div>

            {{-- Business Information --}}
            <div class="border-t border-slate-200 p-5 sm:p-6 lg:border-t-0">
                <div class="mb-6 flex items-center gap-3 border-b border-slate-100 pb-4">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#738BA5]/10">
                        <i data-lucide="building-2" class="h-5 w-5 text-[#738BA5]"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-slate-800">
                            Business Information
                        </h3>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Location and additional details
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-x-8 gap-y-6 sm:grid-cols-2">

                    {{-- Country --}}
                    <div>
                        <div class="flex items-center gap-2">
                            <i data-lucide="map-pin" class="h-4 w-4 text-[#738BA5]"></i>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                Country
                            </p>
                        </div>
                        <p class="mt-2 text-sm font-semibold text-slate-800">
                            {{ $manufacturer->country ?: 'Not provided' }}
                        </p>
                    </div>

                    {{-- Manufacturer Code --}}
                    <div>
                        <div class="flex items-center gap-2">
                            <i data-lucide="hash" class="h-4 w-4 text-[#738BA5]"></i>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                Manufacturer Code
                            </p>
                        </div>
                        <p class="mt-2 text-sm font-semibold text-slate-800">
                            {{ $manufacturer->code }}
                        </p>
                    </div>

                    {{-- Physical Address --}}
                    <div class="sm:col-span-2">
                        <div class="flex items-center gap-2">
                            <i data-lucide="map" class="h-4 w-4 text-[#738BA5]"></i>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                Physical Address
                            </p>
                        </div>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">
                            {{ $manufacturer->address ?: 'No physical address provided.' }}
                        </p>
                    </div>

                    {{-- Description --}}
                    <div class="sm:col-span-2">
                        <div class="flex items-center gap-2">
                            <i data-lucide="align-left" class="h-4 w-4 text-[#738BA5]"></i>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                Description / Notes
                            </p>
                        </div>

                        <div class="mt-2 rounded-lg border border-slate-100 bg-slate-50 p-3">
                            <p class="whitespace-pre-line text-sm leading-6 text-slate-600">
                                {{ $manufacturer->description ?: 'No additional information provided.' }}
                            </p>
                        </div>
                    </div>

                </div>
            </div>

        </div>

        {{-- Record History --}}
        <div class="border-t border-slate-200 bg-slate-50/60 p-5 sm:px-6">
            <div class="mb-4 flex items-center gap-2">
                <i data-lucide="history" class="h-4 w-4 text-[#738BA5]"></i>
                <h3 class="text-sm font-semibold text-slate-700">
                    Record History
                </h3>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                <div class="flex items-center gap-3 rounded-lg border border-slate-200 bg-white p-4">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#1034A6]/10">
                        <i data-lucide="calendar-plus" class="h-5 w-5 text-[#1034A6]"></i>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-500">Created On</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">
                            {{ $manufacturer->created_at?->format('d M Y') ?? '—' }}
                        </p>
                        <p class="mt-0.5 text-xs text-slate-400">
                            {{ $manufacturer->created_at?->format('h:i A') ?? '' }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-lg border border-slate-200 bg-white p-4">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#738BA5]/10">
                        <i data-lucide="calendar-clock" class="h-5 w-5 text-[#738BA5]"></i>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-500">Last Updated</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">
                            {{ $manufacturer->updated_at?->format('d M Y') ?? '—' }}
                        </p>
                        <p class="mt-0.5 text-xs text-slate-400">
                            {{ $manufacturer->updated_at?->format('h:i A') ?? '' }}
                        </p>
                    </div>
                </div>

            </div>
        </div>

    </div>

    {{-- Medicines Associated with Manufacturer --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">
                        Medicines by this Manufacturer
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        The latest medicines registered under this manufacturer.
                    </p>
                </div>

                <span class="inline-flex w-fit items-center rounded-full bg-[#1034A6]/10 px-3 py-1.5 text-xs font-semibold text-[#1034A6]">
                    {{ number_format($manufacturer->medicines_count) }} Medicines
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

                    @forelse($manufacturer->medicines as $medicine)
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
                                        Medicines linked to this manufacturer will appear here.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        @if($manufacturer->medicines_count > 10)
            <div class="border-t border-slate-200 p-4 text-sm text-slate-500">
                Showing the latest 10 medicines associated with this manufacturer.
            </div>
        @endif

    </div>

</div>
@endsection
