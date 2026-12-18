@extends('layouts.app')

@section('title', 'Patient / Customer Profile')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Patient / Customer Profile</h1>
            <p class="mt-1 text-sm text-slate-500">
                Complete personal, medical and customer account information.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('patients-customers.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition-colors duration-200 hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back to Register
            </a>

            @can('patients-customers.update')
                <a href="{{ route('patients-customers.edit', $record) }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                    <i data-lucide="pencil" class="h-4 w-4"></i>
                    Edit Record
                </a>
            @endcan
        </div>
    </div>

    {{-- Flash Messages --}}
    @if (session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Record Number</p>
                <i data-lucide="id-card" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">{{ $record->code }}</p>
            <p class="mt-1 text-xs text-slate-400">Unique patient/customer code</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Record Type</p>
                <i data-lucide="users" class="h-5 w-5 text-[#738BA5]"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                @if ($record->is_patient && $record->is_customer)
                    Both
                @elseif ($record->is_patient)
                    Patient
                @elseif ($record->is_customer)
                    Customer
                @else
                    Unclassified
                @endif
            </p>
            <p class="mt-1 text-xs text-slate-400">Registered classification</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Record Status</p>
                <i data-lucide="shield-check" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-2xl font-bold {{ $record->is_active ? 'text-green-700' : 'text-red-700' }}">
                {{ $record->is_active ? 'Active' : 'Inactive' }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Current registration status</p>
        </div>

    </div>

    {{-- Profile Header --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-[#1034A6]/10">
                        <i data-lucide="user-round" class="h-7 w-7 text-[#1034A6]"></i>
                    </div>

                    <div>
                        <h2 class="text-xl font-bold text-slate-800">{{ $record->full_name }}</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ $record->code }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    @if ($record->is_patient)
                        <span class="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">
                            Patient
                        </span>
                    @endif

                    @if ($record->is_customer)
                        <span class="inline-flex items-center rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">
                            Customer
                        </span>
                    @endif

                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold
                        {{ $record->is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                        {{ $record->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Personal Information --}}
        <div class="p-5">
            <h3 class="mb-5 text-base font-semibold text-slate-800">
                <i data-lucide="user" class="mr-2 inline h-4 w-4 text-[#1034A6]"></i>
                Personal Information
            </h3>

            <div class="grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">First Name</p>
                    <p class="mt-1 text-sm font-medium text-slate-800">{{ $record->first_name }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Middle Name</p>
                    <p class="mt-1 text-sm font-medium text-slate-800">{{ $record->middle_name ?: '—' }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Last Name</p>
                    <p class="mt-1 text-sm font-medium text-slate-800">{{ $record->last_name }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Date of Birth</p>
                    <p class="mt-1 text-sm font-medium text-slate-800">
                        {{ $record->date_of_birth?->format('d M Y') ?? '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Gender</p>
                    <p class="mt-1 text-sm font-medium text-slate-800">
                        {{ $record->gender ? ucwords(str_replace('_', ' ', $record->gender)) : '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">National ID</p>
                    <p class="mt-1 text-sm font-medium text-slate-800">{{ $record->national_id ?: '—' }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Passport Number</p>
                    <p class="mt-1 text-sm font-medium text-slate-800">{{ $record->passport_number ?: '—' }}</p>
                </div>
            </div>
        </div>

        <div class="border-t border-slate-100"></div>

        {{-- Contact Information --}}
        <div class="p-5">
            <h3 class="mb-5 text-base font-semibold text-slate-800">
                <i data-lucide="contact" class="mr-2 inline h-4 w-4 text-[#1034A6]"></i>
                Contact Information
            </h3>

            <div class="grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Primary Phone</p>
                    <p class="mt-1 text-sm font-medium text-slate-800">{{ $record->phone ?: '—' }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Alternative Phone</p>
                    <p class="mt-1 text-sm font-medium text-slate-800">{{ $record->alternative_phone ?: '—' }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Email Address</p>
                    <p class="mt-1 break-all text-sm font-medium text-slate-800">{{ $record->email ?: '—' }}</p>
                </div>
            </div>
        </div>

        <div class="border-t border-slate-100"></div>

        {{-- Address --}}
        <div class="p-5">
            <h3 class="mb-5 text-base font-semibold text-slate-800">
                <i data-lucide="map-pin" class="mr-2 inline h-4 w-4 text-[#1034A6]"></i>
                Address Information
            </h3>

            <div class="grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Country</p>
                    <p class="mt-1 text-sm font-medium text-slate-800">{{ $record->country ?: '—' }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">County</p>
                    <p class="mt-1 text-sm font-medium text-slate-800">{{ $record->county ?: '—' }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Town / City</p>
                    <p class="mt-1 text-sm font-medium text-slate-800">{{ $record->town ?: '—' }}</p>
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Physical Address</p>
                    <p class="mt-1 whitespace-pre-line text-sm font-medium text-slate-800">{{ $record->physical_address ?: '—' }}</p>
                </div>
            </div>
        </div>

        {{-- Patient Medical Information --}}
        @if ($record->is_patient)
            <div class="border-t border-slate-100"></div>

            <div class="p-5">
                <h3 class="mb-5 text-base font-semibold text-slate-800">
                    <i data-lucide="heart-pulse" class="mr-2 inline h-4 w-4 text-[#1034A6]"></i>
                    Patient Medical Information
                </h3>

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-amber-700">Known Allergies</p>
                        <p class="mt-2 whitespace-pre-line text-sm text-amber-900">
                            {{ $record->allergies ?: 'No allergy information recorded.' }}
                        </p>
                    </div>

                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Medical Notes</p>
                        <p class="mt-2 whitespace-pre-line text-sm text-slate-700">
                            {{ $record->medical_notes ?: 'No medical notes recorded.' }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Emergency Contact --}}
            <div class="border-t border-slate-100"></div>

            <div class="p-5">
                <h3 class="mb-5 text-base font-semibold text-slate-800">
                    <i data-lucide="phone-call" class="mr-2 inline h-4 w-4 text-[#1034A6]"></i>
                    Emergency Contact
                </h3>

                <div class="grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Contact Name</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">{{ $record->emergency_contact_name ?: '—' }}</p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Relationship</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">{{ $record->emergency_contact_relationship ?: '—' }}</p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Contact Phone</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">{{ $record->emergency_contact_phone ?: '—' }}</p>
                    </div>
                </div>
            </div>

            {{-- Insurance and SHA --}}
            <div class="border-t border-slate-100"></div>

            <div class="p-5">
                <h3 class="mb-5 text-base font-semibold text-slate-800">
                    <i data-lucide="shield-plus" class="mr-2 inline h-4 w-4 text-[#1034A6]"></i>
                    Insurance & SHA Information
                </h3>

                <div class="grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Insurance Provider</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">{{ $record->insurance_provider ?: '—' }}</p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Policy / Membership Number</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">{{ $record->insurance_policy_number ?: '—' }}</p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">SHA Number</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">{{ $record->sha_number ?: '—' }}</p>
                    </div>
                </div>
            </div>
        @endif

        {{-- Customer Account --}}
        @if ($record->is_customer)
            <div class="border-t border-slate-100"></div>

            <div class="p-5">
                <h3 class="mb-5 text-base font-semibold text-slate-800">
                    <i data-lucide="wallet" class="mr-2 inline h-4 w-4 text-[#1034A6]"></i>
                    Customer Account & Credit Settings
                </h3>

                <div class="grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Credit Purchases</p>
                        <p class="mt-1">
                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold
                                {{ $record->allow_credit ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ $record->allow_credit ? 'Allowed' : 'Not Allowed' }}
                            </span>
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Credit Limit</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">
                            KSh {{ number_format((float) $record->credit_limit, 2) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Payment Terms</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">
                            {{ $record->payment_terms_days }} days
                        </p>
                    </div>
                </div>
            </div>
        @endif

        {{-- Additional Information --}}
        @if ($record->description || $record->internal_notes)
            <div class="border-t border-slate-100"></div>

            <div class="p-5">
                <h3 class="mb-5 text-base font-semibold text-slate-800">
                    <i data-lucide="file-text" class="mr-2 inline h-4 w-4 text-[#1034A6]"></i>
                    Additional Information
                </h3>

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    @if ($record->description)
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Description</p>
                            <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $record->description }}</p>
                        </div>
                    @endif

                    @if ($record->internal_notes)
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Internal Notes</p>
                            <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $record->internal_notes }}</p>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- Record History --}}
        <div class="border-t border-slate-100"></div>

        <div class="bg-slate-50 p-5">
            <h3 class="mb-4 text-sm font-semibold text-slate-800">Record History</h3>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Date Registered</p>
                    <p class="mt-1 text-sm font-medium text-slate-700">
                        {{ $record->created_at?->format('d M Y, h:i A') ?? '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Last Updated</p>
                    <p class="mt-1 text-sm font-medium text-slate-700">
                        {{ $record->updated_at?->format('d M Y, h:i A') ?? '—' }}
                    </p>
                </div>
            </div>
        </div>

    </div>

    {{-- Bottom Actions --}}
    <div class="flex flex-wrap justify-end gap-2">
        <a href="{{ route('patients-customers.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition-colors duration-200 hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Register
        </a>

        @can('patients-customers.update')
            <a href="{{ route('patients-customers.edit', $record) }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white">
                <i data-lucide="pencil" class="h-4 w-4"></i>
                Edit Record
            </a>
        @endcan
    </div>

</div>
@endsection
