@extends('layouts.app')

@section('title', 'Prescriptions')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Prescriptions</h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage patient prescriptions, review medicine instructions and track approval status.
            </p>
        </div>

        @can('prescriptions.create')
            <a href="{{ route('prescriptions.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Add Prescription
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
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Prescriptions</p>
                <i data-lucide="clipboard-list" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalPrescriptions ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">All registered prescriptions</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Pending Review</p>
                <i data-lucide="clock" class="h-5 w-5 text-amber-500"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($pendingPrescriptions ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Awaiting pharmacist review</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Approved Prescriptions</p>
                <i data-lucide="shield-check" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($approvedPrescriptions ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Prescriptions approved for dispensing review</p>
        </div>

    </div>

    {{-- Search and Filters --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <form method="GET" action="{{ route('prescriptions.index') }}">
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">

                <div class="xl:col-span-2">
                    <label for="search" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Search Prescriptions
                    </label>
                    <div class="relative">
                        <i data-lucide="search" class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="text"
                               name="search"
                               id="search"
                               value="{{ request('search') }}"
                               placeholder="Prescription no., patient, prescriber or phone..."
                               class="w-full rounded-lg border border-slate-300 py-2.5 pl-10 pr-3 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    </div>
                </div>

                <div>
                    <label for="status" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Status
                    </label>
                    <select name="status"
                            id="status"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All Statuses</option>
                        <option value="pending_review" @selected(request('status') === 'pending_review')>Pending Review</option>
                        <option value="approved" @selected(request('status') === 'approved')>Approved</option>
                        <option value="rejected" @selected(request('status') === 'rejected')>Rejected</option>
                        <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                    </select>
                </div>

                <div>
                    <label for="date_from" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Date From
                    </label>
                    <input type="date"
                           name="date_from"
                           id="date_from"
                           value="{{ request('date_from') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label for="date_to" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Date To
                    </label>
                    <input type="date"
                           name="date_to"
                           id="date_to"
                           value="{{ request('date_to') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-slate-400">
                    Search by prescription number, patient name, prescriber or patient contact.
                </p>

                <div class="flex items-center gap-2">
                    <a href="{{ route('prescriptions.index') }}"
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

    {{-- Prescriptions Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-200 p-5">
            <div>
                <h2 class="text-base font-semibold text-slate-800">Prescription Register</h2>
                <p class="mt-1 text-sm text-slate-500">
                    View and manage registered patient prescriptions.
                </p>
            </div>

            <p class="text-sm text-slate-500">
                {{ $prescriptions->total() }} records found
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1150px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Prescription</th>
                        <th class="px-5 py-4 font-semibold">Patient</th>
                        <th class="px-5 py-4 font-semibold">Prescriber</th>
                        <th class="px-5 py-4 font-semibold">Date</th>
                        <th class="px-5 py-4 font-semibold">Medicines</th>
                        <th class="px-5 py-4 font-semibold">Priority</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        <th class="px-5 py-4 text-right font-semibold">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($prescriptions as $prescription)

                        @php
                            $statusClasses = [
                                'pending_review' => 'bg-amber-100 text-amber-800',
                                'approved' => 'bg-green-100 text-green-800',
                                'rejected' => 'bg-red-100 text-red-800',
                                'cancelled' => 'bg-slate-100 text-slate-700',
                            ];

                            $priorityClasses = [
                                'low' => 'bg-slate-100 text-slate-700',
                                'normal' => 'bg-blue-100 text-blue-800',
                                'high' => 'bg-orange-100 text-orange-800',
                                'urgent' => 'bg-red-100 text-red-800',
                            ];

                            $statusClass = $statusClasses[$prescription->status] ?? 'bg-slate-100 text-slate-700';
                            $priorityClass = $priorityClasses[$prescription->priority] ?? 'bg-slate-100 text-slate-700';
                        @endphp

                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            <td class="px-5 py-4">
                                <a href="{{ route('prescriptions.show', $prescription) }}"
                                   class="font-semibold text-[#1034A6] hover:underline">
                                    {{ $prescription->prescription_number }}
                                </a>

                                <p class="mt-1 text-xs text-slate-400">
                                    {{ ucfirst($prescription->prescription_type) }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">
                                    {{ $prescription->patientCustomer?->full_name ?? 'Patient unavailable' }}
                                </p>

                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $prescription->patientCustomer?->code ?? '—' }}
                                </p>

                                <p class="mt-1 text-xs text-slate-400">
                                    {{ $prescription->patientCustomer?->phone ?? '' }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-700">
                                    {{ $prescription->prescriber_name }}
                                </p>

                                <p class="mt-1 text-xs text-slate-400">
                                    {{ $prescription->prescriber_facility ?: 'Facility not specified' }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-700">
                                    {{ $prescription->prescription_date?->format('d M Y') ?? '—' }}
                                </p>

                                @if($prescription->valid_until)
                                    <p class="mt-1 text-xs text-slate-400">
                                        Valid until {{ $prescription->valid_until->format('d M Y') }}
                                    </p>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">
                                    {{ $prescription->items_count ?? $prescription->items->count() }} items
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $priorityClass }}">
                                    {{ ucfirst($prescription->priority) }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClass }}">
                                    {{ str_replace('_', ' ', ucfirst($prescription->status)) }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">

                                    @can('prescriptions.view')
                                        <a href="{{ route('prescriptions.show', $prescription) }}"
                                           title="View prescription"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition-colors hover:border-[#1034A6] hover:bg-blue-50 hover:text-[#1034A6]">
                                            <i data-lucide="eye" class="h-4 w-4"></i>
                                            View
                                        </a>
                                    @endcan

                                    @can('prescriptions.update')
                                        @if($prescription->status === 'pending_review')
                                            <a href="{{ route('prescriptions.edit', $prescription) }}"
                                               title="Edit prescription"
                                               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition-colors hover:border-[#1034A6] hover:bg-blue-50 hover:text-[#1034A6]">
                                                <i data-lucide="pencil" class="h-4 w-4"></i>
                                                Edit
                                            </a>
                                        @endif
                                    @endcan

                                    @if($prescription->status === 'pending_review')
                                        @can('prescriptions.review')
                                            <a href="{{ route('prescriptions.show', $prescription) }}"
                                               title="Review prescription"
                                               class="inline-flex items-center gap-1.5 rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-xs font-semibold text-green-700 transition-colors hover:bg-green-100">
                                                <i data-lucide="shield-check" class="h-4 w-4"></i>
                                                Review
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
                                    <i data-lucide="clipboard-list" class="h-6 w-6 text-slate-400"></i>
                                </div>

                                <h3 class="mt-3 text-sm font-semibold text-slate-800">
                                    No prescriptions found
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    No prescriptions match your search or filter criteria.
                                </p>

                                @can('prescriptions.create')
                                    <a href="{{ route('prescriptions.create') }}"
                                       class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#1034A6] hover:underline">
                                        <i data-lucide="plus" class="h-4 w-4"></i>
                                        Register a prescription
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @endforelse

                </tbody>

            </table>
        </div>

        {{-- Pagination --}}
        @if($prescriptions->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $prescriptions->withQueryString()->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
