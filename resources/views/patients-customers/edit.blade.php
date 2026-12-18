@extends('layouts.app')

@section('title', 'Edit Patient / Customer')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Edit Patient / Customer</h1>
            <p class="mt-1 text-sm text-slate-500">
                Update personal, medical, contact and customer account information.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('patients-customers.show', $record) }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition-colors duration-200 hover:bg-slate-50">
                <i data-lucide="eye" class="h-4 w-4"></i>
                View Profile
            </a>

            <a href="{{ route('patients-customers.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition-colors duration-200 hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back to Register
            </a>
        </div>
    </div>

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4">
            <div class="flex items-start gap-3">
                <i data-lucide="alert-circle" class="mt-0.5 h-5 w-5 text-red-600"></i>
                <div>
                    <h3 class="text-sm font-semibold text-red-800">Please correct the following errors:</h3>
                    <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-700">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <form action="{{ route('patients-customers.update', $record) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Record Summary --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">Record Number</p>
                    <p class="mt-1 text-lg font-bold text-slate-800">{{ $record->code }}</p>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $record->full_name }}
                    </p>
                </div>

                <span class="inline-flex w-fit items-center rounded-full px-3 py-1 text-xs font-semibold
                    {{ $record->is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                    {{ $record->is_active ? 'Active Record' : 'Inactive Record' }}
                </span>
            </div>
        </div>

        {{-- Classification --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Record Classification</h2>
                <p class="mt-1 text-sm text-slate-500">Choose one or both record types.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-4 hover:border-[#1034A6]">
                    <input type="checkbox" name="is_patient" value="1"
                           @checked(old('is_patient', $record->is_patient))
                           class="mt-1 h-4 w-4 rounded border-slate-300 text-[#1034A6] focus:ring-[#1034A6]">
                    <span>
                        <span class="block text-sm font-semibold text-slate-800">Patient</span>
                        <span class="mt-1 block text-xs text-slate-500">Can be linked to prescriptions and dispensing.</span>
                    </span>
                </label>

                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-4 hover:border-[#1034A6]">
                    <input type="checkbox" name="is_customer" value="1"
                           @checked(old('is_customer', $record->is_customer))
                           class="mt-1 h-4 w-4 rounded border-slate-300 text-[#1034A6] focus:ring-[#1034A6]">
                    <span>
                        <span class="block text-sm font-semibold text-slate-800">Customer</span>
                        <span class="mt-1 block text-xs text-slate-500">Can be linked to sales and customer transactions.</span>
                    </span>
                </label>
            </div>

            @error('is_patient')
                <p class="px-5 pb-4 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Personal Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Personal Information</h2>
                <p class="mt-1 text-sm text-slate-500">Personal identification and demographic details.</p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-3">
                <div>
                    <label for="first_name" class="mb-2 block text-sm font-medium text-slate-700">First Name <span class="text-red-500">*</span></label>
                    <input type="text" id="first_name" name="first_name" required maxlength="100"
                           value="{{ old('first_name', $record->first_name) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('first_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="middle_name" class="mb-2 block text-sm font-medium text-slate-700">Middle Name</label>
                    <input type="text" id="middle_name" name="middle_name" maxlength="100"
                           value="{{ old('middle_name', $record->middle_name) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('middle_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="last_name" class="mb-2 block text-sm font-medium text-slate-700">Last Name <span class="text-red-500">*</span></label>
                    <input type="text" id="last_name" name="last_name" required maxlength="100"
                           value="{{ old('last_name', $record->last_name) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('last_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="date_of_birth" class="mb-2 block text-sm font-medium text-slate-700">Date of Birth</label>
                    <input type="date" id="date_of_birth" name="date_of_birth"
                           max="{{ now()->toDateString() }}"
                           value="{{ old('date_of_birth', $record->date_of_birth?->format('Y-m-d')) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('date_of_birth') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="gender" class="mb-2 block text-sm font-medium text-slate-700">Gender</label>
                    <select id="gender" name="gender"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">Select gender</option>
                        <option value="male" @selected(old('gender', $record->gender) === 'male')>Male</option>
                        <option value="female" @selected(old('gender', $record->gender) === 'female')>Female</option>
                        <option value="other" @selected(old('gender', $record->gender) === 'other')>Other</option>
                        <option value="prefer_not_to_say" @selected(old('gender', $record->gender) === 'prefer_not_to_say')>Prefer not to say</option>
                    </select>
                    @error('gender') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="national_id" class="mb-2 block text-sm font-medium text-slate-700">National ID</label>
                    <input type="text" id="national_id" name="national_id" maxlength="50"
                           value="{{ old('national_id', $record->national_id) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('national_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="passport_number" class="mb-2 block text-sm font-medium text-slate-700">Passport Number</label>
                    <input type="text" id="passport_number" name="passport_number" maxlength="50"
                           value="{{ old('passport_number', $record->passport_number) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('passport_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- Contact Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Contact Information</h2>
                <p class="mt-1 text-sm text-slate-500">Phone and communication details.</p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-3">
                <div>
                    <label for="phone" class="mb-2 block text-sm font-medium text-slate-700">Primary Phone</label>
                    <input type="text" id="phone" name="phone" maxlength="30"
                           value="{{ old('phone', $record->phone) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="alternative_phone" class="mb-2 block text-sm font-medium text-slate-700">Alternative Phone</label>
                    <input type="text" id="alternative_phone" name="alternative_phone" maxlength="30"
                           value="{{ old('alternative_phone', $record->alternative_phone) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('alternative_phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="mb-2 block text-sm font-medium text-slate-700">Email Address</label>
                    <input type="email" id="email" name="email" maxlength="255"
                           value="{{ old('email', $record->email) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- Address Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Address Information</h2>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-3">
                <div>
                    <label for="country" class="mb-2 block text-sm font-medium text-slate-700">Country <span class="text-red-500">*</span></label>
                    <input type="text" id="country" name="country" required maxlength="100"
                           value="{{ old('country', $record->country) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('country') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="county" class="mb-2 block text-sm font-medium text-slate-700">County</label>
                    <input type="text" id="county" name="county" maxlength="100"
                           value="{{ old('county', $record->county) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('county') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="town" class="mb-2 block text-sm font-medium text-slate-700">Town / City</label>
                    <input type="text" id="town" name="town" maxlength="100"
                           value="{{ old('town', $record->town) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('town') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-3">
                    <label for="physical_address" class="mb-2 block text-sm font-medium text-slate-700">Physical Address</label>
                    <textarea id="physical_address" name="physical_address" rows="2"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('physical_address', $record->physical_address) }}</textarea>
                    @error('physical_address') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- Medical Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Patient Medical Information</h2>
                <p class="mt-1 text-sm text-slate-500">Restrict access to authorized pharmacy staff.</p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">
                <div>
                    <label for="allergies" class="mb-2 block text-sm font-medium text-slate-700">Known Allergies</label>
                    <textarea id="allergies" name="allergies" rows="3"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('allergies', $record->allergies) }}</textarea>
                    @error('allergies') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="medical_notes" class="mb-2 block text-sm font-medium text-slate-700">Relevant Medical Notes</label>
                    <textarea id="medical_notes" name="medical_notes" rows="3"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('medical_notes', $record->medical_notes) }}</textarea>
                    @error('medical_notes') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- Emergency Contact --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Emergency Contact</h2>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-3">
                <div>
                    <label for="emergency_contact_name" class="mb-2 block text-sm font-medium text-slate-700">Contact Name</label>
                    <input type="text" id="emergency_contact_name" name="emergency_contact_name" maxlength="150"
                           value="{{ old('emergency_contact_name', $record->emergency_contact_name) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('emergency_contact_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="emergency_contact_relationship" class="mb-2 block text-sm font-medium text-slate-700">Relationship</label>
                    <input type="text" id="emergency_contact_relationship" name="emergency_contact_relationship" maxlength="100"
                           value="{{ old('emergency_contact_relationship', $record->emergency_contact_relationship) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('emergency_contact_relationship') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="emergency_contact_phone" class="mb-2 block text-sm font-medium text-slate-700">Contact Phone</label>
                    <input type="text" id="emergency_contact_phone" name="emergency_contact_phone" maxlength="30"
                           value="{{ old('emergency_contact_phone', $record->emergency_contact_phone) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('emergency_contact_phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- Insurance and SHA --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Insurance & SHA Information</h2>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-3">
                <div>
                    <label for="insurance_provider" class="mb-2 block text-sm font-medium text-slate-700">Insurance Provider</label>
                    <input type="text" id="insurance_provider" name="insurance_provider" maxlength="150"
                           value="{{ old('insurance_provider', $record->insurance_provider) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('insurance_provider') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="insurance_policy_number" class="mb-2 block text-sm font-medium text-slate-700">Policy / Membership Number</label>
                    <input type="text" id="insurance_policy_number" name="insurance_policy_number" maxlength="100"
                           value="{{ old('insurance_policy_number', $record->insurance_policy_number) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('insurance_policy_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="sha_number" class="mb-2 block text-sm font-medium text-slate-700">SHA Number</label>
                    <input type="text" id="sha_number" name="sha_number" maxlength="100"
                           value="{{ old('sha_number', $record->sha_number) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('sha_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- Customer Credit Settings --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Customer Account & Credit Settings</h2>
                <p class="mt-1 text-sm text-slate-500">Configure credit purchasing permissions and terms.</p>
            </div>

            <div class="space-y-5 p-5">
                <label class="flex cursor-pointer items-start gap-3">
                    <input type="checkbox" name="allow_credit" value="1"
                           @checked(old('allow_credit', $record->allow_credit))
                           class="mt-1 h-4 w-4 rounded border-slate-300 text-[#1034A6] focus:ring-[#1034A6]">
                    <span>
                        <span class="block text-sm font-semibold text-slate-800">Allow credit purchases</span>
                        <span class="mt-1 block text-xs text-slate-500">Enable only for approved customers.</span>
                    </span>
                </label>

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div>
                        <label for="credit_limit" class="mb-2 block text-sm font-medium text-slate-700">Credit Limit (KSh)</label>
                        <input type="number" id="credit_limit" name="credit_limit" min="0"
                               max="9999999999999.99" step="0.01" required
                               value="{{ old('credit_limit', $record->credit_limit ?? '0.00') }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        @error('credit_limit') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="payment_terms_days" class="mb-2 block text-sm font-medium text-slate-700">Payment Terms (Days)</label>
                        <input type="number" id="payment_terms_days" name="payment_terms_days"
                               min="0" max="3650" step="1" required
                               value="{{ old('payment_terms_days', $record->payment_terms_days ?? 0) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        @error('payment_terms_days') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Additional Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Additional Information</h2>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">
                <div>
                    <label for="description" class="mb-2 block text-sm font-medium text-slate-700">Description</label>
                    <textarea id="description" name="description" rows="3"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('description', $record->description) }}</textarea>
                    @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="internal_notes" class="mb-2 block text-sm font-medium text-slate-700">Internal Notes</label>
                    <textarea id="internal_notes" name="internal_notes" rows="3"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('internal_notes', $record->internal_notes) }}</textarea>
                    @error('internal_notes') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
            <a href="{{ route('patients-customers.show', $record) }}"
               class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition-colors duration-200 hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="save" class="h-4 w-4"></i>
                Update Patient / Customer
            </button>
        </div>

    </form>
</div>
@endsection
