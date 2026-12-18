@extends('layouts.app')

@section('title', 'Prescription Details')

@section('content')
<div class="space-y-6">

    @php
        $statusStyles = [
            'pending_review' => 'bg-amber-100 text-amber-800',
            'approved' => 'bg-green-100 text-green-800',
            'rejected' => 'bg-red-100 text-red-800',
            'cancelled' => 'bg-slate-100 text-slate-700',
        ];

        $priorityStyles = [
            'low' => 'bg-slate-100 text-slate-700',
            'normal' => 'bg-blue-100 text-blue-800',
            'high' => 'bg-orange-100 text-orange-800',
            'urgent' => 'bg-red-100 text-red-800',
        ];

        $statusClass = $statusStyles[$prescription->status] ?? 'bg-slate-100 text-slate-700';
        $priorityClass = $priorityStyles[$prescription->priority] ?? 'bg-slate-100 text-slate-700';
    @endphp

    {{-- Page Header --}}
    <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-800">Prescription Details</h1>

                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold uppercase tracking-wide {{ $statusClass }}">
                    {{ str_replace('_', ' ', $prescription->status) }}
                </span>
            </div>

            <p class="mt-1 text-sm text-slate-500">
                Prescription {{ $prescription->prescription_number }}
                <span class="mx-1">•</span>
                Registered {{ $prescription->created_at?->format('d M Y, h:i A') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">

            @can('prescriptions.update')
                @if($prescription->status === 'pending_review')
                    <a href="{{ route('prescriptions.edit', $prescription) }}"
                       class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                        <i data-lucide="pencil" class="h-4 w-4"></i>
                        Edit Prescription
                    </a>
                @endif
            @endcan

            @can('prescriptions.review')
                @if($prescription->status === 'pending_review')
                    <button type="button"
                            onclick="document.getElementById('approve-modal').classList.remove('hidden')"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-green-200 bg-green-50 px-4 py-2.5 text-sm font-semibold text-green-700 transition-colors hover:bg-green-100">
                        <i data-lucide="check-circle" class="h-4 w-4"></i>
                        Approve
                    </button>

                    <button type="button"
                            onclick="document.getElementById('reject-modal').classList.remove('hidden')"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-semibold text-red-700 transition-colors hover:bg-red-100">
                        <i data-lucide="x-circle" class="h-4 w-4"></i>
                        Reject
                    </button>
                @endif
            @endcan

            @can('prescriptions.cancel')
                @if(!in_array($prescription->status, ['cancelled', 'rejected']))
                    <form action="{{ route('prescriptions.cancel', $prescription) }}"
                          method="POST"
                          onsubmit="return confirm('Are you sure you want to cancel this prescription?')">
                        @csrf
                        @method('PATCH')

                        <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                            <i data-lucide="ban" class="h-4 w-4"></i>
                            Cancel
                        </button>
                    </form>
                @endif
            @endcan

            <a href="{{ route('prescriptions.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back
            </a>

        </div>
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

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Prescribed Medicines</p>
                <i data-lucide="pill" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ $prescription->items->count() }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Medicine items in this prescription</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Prescription Priority</p>
                <i data-lucide="flag" class="h-5 w-5 text-orange-500"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ ucfirst($prescription->priority) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Assigned urgency level</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Prescription Type</p>
                <i data-lucide="clipboard-list" class="h-5 w-5 text-[#738BA5]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ ucfirst($prescription->prescription_type) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Prescription classification</p>
        </div>

    </div>

    {{-- Prescription Overview --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Prescription Overview</h2>
            <p class="mt-1 text-sm text-slate-500">
                Main prescription identification and validity information.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 p-5">

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Prescription Number</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $prescription->prescription_number }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Prescription Date</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $prescription->prescription_date?->format('d M Y') ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Valid Until</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $prescription->valid_until?->format('d M Y') ?? 'Not specified' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Created By</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $prescription->creator?->name ?? 'System' }}
                </p>
            </div>

        </div>
    </div>

    {{-- Patient and Prescriber --}}
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">

        {{-- Patient Details --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50">
                        <i data-lucide="user-round" class="h-5 w-5 text-[#1034A6]"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Patient Information</h2>
                        <p class="mt-1 text-sm text-slate-500">Registered patient details</p>
                    </div>
                </div>
            </div>

            <div class="space-y-4 p-5">

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Patient Name</p>
                    <p class="mt-1 text-base font-semibold text-slate-800">
                        {{ $prescription->patientCustomer?->full_name ?? 'Patient record unavailable' }}
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Patient Code</p>
                        <p class="mt-1 text-sm font-medium text-slate-700">
                            {{ $prescription->patientCustomer?->code ?? '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Phone Number</p>
                        <p class="mt-1 text-sm font-medium text-slate-700">
                            {{ $prescription->patientCustomer?->phone ?? '—' }}
                        </p>
                    </div>

                    <div class="sm:col-span-2">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Email Address</p>
                        <p class="mt-1 break-all text-sm font-medium text-slate-700">
                            {{ $prescription->patientCustomer?->email ?? '—' }}
                        </p>
                    </div>

                </div>

                @if($prescription->patientCustomer?->allergies)
                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                        <div class="flex items-start gap-2">
                            <i data-lucide="alert-triangle" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600"></i>
                            <div>
                                <p class="text-sm font-semibold text-amber-800">Recorded Allergies</p>
                                <p class="mt-1 whitespace-pre-line text-sm text-amber-700">
                                    {{ $prescription->patientCustomer->allergies }}
                                </p>
                            </div>
                        </div>
                    </div>
                @endif

            </div>
        </div>

        {{-- Prescriber Details --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50">
                        <i data-lucide="stethoscope" class="h-5 w-5 text-[#1034A6]"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Prescriber Information</h2>
                        <p class="mt-1 text-sm text-slate-500">Healthcare professional details</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 p-5">

                <div class="sm:col-span-2">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Prescriber Name</p>
                    <p class="mt-1 text-base font-semibold text-slate-800">
                        {{ $prescription->prescriber_name }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Registration Number</p>
                    <p class="mt-1 text-sm font-medium text-slate-700">
                        {{ $prescription->prescriber_registration_number ?: '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Phone Number</p>
                    <p class="mt-1 text-sm font-medium text-slate-700">
                        {{ $prescription->prescriber_phone ?: '—' }}
                    </p>
                </div>

                <div class="sm:col-span-2">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Hospital / Medical Facility</p>
                    <p class="mt-1 text-sm font-medium text-slate-700">
                        {{ $prescription->prescriber_facility ?: '—' }}
                    </p>
                </div>

            </div>
        </div>

    </div>

    {{-- Prescribed Medicines --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50">
                    <i data-lucide="pill" class="h-5 w-5 text-[#1034A6]"></i>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Prescribed Medicines</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Medicine instructions and dispensing quantities.
                    </p>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">#</th>
                        <th class="px-5 py-4 font-semibold">Medicine</th>
                        <th class="px-5 py-4 font-semibold">Dosage</th>
                        <th class="px-5 py-4 font-semibold">Frequency</th>
                        <th class="px-5 py-4 font-semibold">Route</th>
                        <th class="px-5 py-4 font-semibold">Duration</th>
                        <th class="px-5 py-4 font-semibold">Quantity</th>
                        <th class="px-5 py-4 font-semibold">Refills</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($prescription->items as $item)
                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            <td class="px-5 py-4 text-slate-500">
                                {{ $loop->iteration }}
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">
                                    {{ $item->medicine?->name ?? 'Medicine unavailable' }}
                                </p>

                                @if($item->medicine?->strength)
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $item->medicine->strength }}
                                    </p>
                                @endif
                            </td>

                            <td class="px-5 py-4 font-medium text-slate-700">
                                {{ $item->dosage }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $item->frequency }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $item->route ?: '—' }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $item->duration_days ? $item->duration_days . ' days' : '—' }}
                            </td>

                            <td class="px-5 py-4">
                                <span class="font-semibold text-slate-800">
                                    {{ rtrim(rtrim(number_format((float) $item->quantity, 3), '0'), '.') }}
                                </span>
                                <span class="text-xs text-slate-500">
                                    {{ $item->quantity_unit }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $item->refills_allowed }}
                            </td>

                        </tr>

                        @if($item->instructions)
                            <tr class="bg-slate-50">
                                <td colspan="8" class="px-5 py-3">
                                    <p class="text-xs font-semibold text-slate-500">Instructions</p>
                                    <p class="mt-1 whitespace-pre-line text-sm text-slate-700">
                                        {{ $item->instructions }}
                                    </p>
                                </td>
                            </tr>
                        @endif

                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-sm text-slate-500">
                                No medicines have been recorded for this prescription.
                            </td>
                        </tr>
                    @endforelse

                </tbody>

            </table>
        </div>
    </div>

    {{-- Clinical Information --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50">
                    <i data-lucide="notebook-pen" class="h-5 w-5 text-[#1034A6]"></i>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Clinical Information</h2>
                    <p class="mt-1 text-sm text-slate-500">Diagnosis and clinical notes</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 p-5">

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Diagnosis / Medical Condition</p>
                <div class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">
                    {{ $prescription->diagnosis ?: 'No diagnosis recorded.' }}
                </div>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Clinical Notes</p>
                <div class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">
                    {{ $prescription->clinical_notes ?: 'No clinical notes recorded.' }}
                </div>
            </div>

        </div>
    </div>

    {{-- Attachment --}}
    @if($prescription->attachment_original_name)
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50">
                        <i data-lucide="paperclip" class="h-5 w-5 text-[#1034A6]"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Prescription Attachment</h2>
                        <p class="mt-1 text-sm text-slate-500">Uploaded supporting document</p>
                    </div>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 p-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-blue-50">
                        <i data-lucide="file-text" class="h-5 w-5 text-[#1034A6]"></i>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-slate-800">
                            {{ $prescription->attachment_original_name }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">Prescription supporting document</p>
                    </div>
                </div>

                <span class="text-xs font-medium text-slate-500">
                    Stored privately
                </span>
            </div>
        </div>
    @endif

    {{-- Review Information --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50">
                    <i data-lucide="shield-check" class="h-5 w-5 text-[#1034A6]"></i>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Prescription Review</h2>
                    <p class="mt-1 text-sm text-slate-500">Review and audit information</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 p-5">

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Reviewed By</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $prescription->reviewer?->name ?? 'Not yet reviewed' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Review Date</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $prescription->reviewed_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Last Updated</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $prescription->updated_at?->format('d M Y, h:i A') }}
                </p>
            </div>

            <div class="sm:col-span-2 lg:col-span-3">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Review Notes</p>
                <div class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">
                    {{ $prescription->review_notes ?: 'No review notes recorded.' }}
                </div>
            </div>

            @if($prescription->pharmacist_notes)
                <div class="sm:col-span-2 lg:col-span-3">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Pharmacist Notes</p>
                    <div class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">
                        {{ $prescription->pharmacist_notes }}
                    </div>
                </div>
            @endif

        </div>
    </div>

    {{-- Approval Modal --}}
    @can('prescriptions.review')
        @if($prescription->status === 'pending_review')
            <div id="approve-modal"
                 class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/50 px-4 py-8">
                <div class="mx-auto max-w-lg rounded-xl bg-white shadow-xl">

                    <div class="flex items-center justify-between border-b border-slate-200 p-5">
                        <h2 class="text-lg font-semibold text-slate-800">Approve Prescription</h2>
                        <button type="button"
                                onclick="document.getElementById('approve-modal').classList.add('hidden')"
                                class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                            <i data-lucide="x" class="h-5 w-5"></i>
                        </button>
                    </div>

                    <form action="{{ route('prescriptions.approve', $prescription) }}" method="POST">
                        @csrf
                        @method('PATCH')

                        <div class="space-y-4 p-5">
                            <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">
                                Confirm that you have reviewed this prescription before approving it.
                            </div>

                            <div>
                                <label for="approve_review_notes" class="mb-1.5 block text-sm font-medium text-slate-700">
                                    Review Notes
                                </label>
                                <textarea name="review_notes"
                                          id="approve_review_notes"
                                          rows="4"
                                          maxlength="5000"
                                          placeholder="Enter review observations (optional)..."
                                          class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]"></textarea>
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 border-t border-slate-200 p-5">
                            <button type="button"
                                    onclick="document.getElementById('approve-modal').classList.add('hidden')"
                                    class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                Cancel
                            </button>

                            <button type="submit"
                                    class="inline-flex items-center gap-2 rounded-lg bg-green-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-700">
                                <i data-lucide="check" class="h-4 w-4"></i>
                                Confirm Approval
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Rejection Modal --}}
            <div id="reject-modal"
                 class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/50 px-4 py-8">
                <div class="mx-auto max-w-lg rounded-xl bg-white shadow-xl">

                    <div class="flex items-center justify-between border-b border-slate-200 p-5">
                        <h2 class="text-lg font-semibold text-slate-800">Reject Prescription</h2>
                        <button type="button"
                                onclick="document.getElementById('reject-modal').classList.add('hidden')"
                                class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                            <i data-lucide="x" class="h-5 w-5"></i>
                        </button>
                    </div>

                    <form action="{{ route('prescriptions.reject', $prescription) }}" method="POST">
                        @csrf
                        @method('PATCH')

                        <div class="space-y-4 p-5">
                            <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                                Explain why this prescription is being rejected. The reason should be recorded for audit purposes.
                            </div>

                            <div>
                                <label for="reject_review_notes" class="mb-1.5 block text-sm font-medium text-slate-700">
                                    Rejection Reason <span class="text-red-500">*</span>
                                </label>
                                <textarea name="review_notes"
                                          id="reject_review_notes"
                                          rows="4"
                                          maxlength="5000"
                                          required
                                          placeholder="Enter the reason for rejecting this prescription..."
                                          class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm focus:border-red-400 focus:outline-none focus:ring-1 focus:ring-red-400"></textarea>
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 border-t border-slate-200 p-5">
                            <button type="button"
                                    onclick="document.getElementById('reject-modal').classList.add('hidden')"
                                    class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                Cancel
                            </button>

                            <button type="submit"
                                    class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-red-700">
                                <i data-lucide="x-circle" class="h-4 w-4"></i>
                                Confirm Rejection
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endcan

</div>
@endsection
