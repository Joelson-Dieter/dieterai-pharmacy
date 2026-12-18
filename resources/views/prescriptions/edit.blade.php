@extends('layouts.app')

@section('title', 'Edit Prescription')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Edit Prescription</h1>
            <p class="mt-1 text-sm text-slate-500">
                Update prescription {{ $prescription->prescription_number }} and its prescribed medicines.
            </p>
        </div>

        <a href="{{ route('prescriptions.show', $prescription) }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Prescription
        </a>
    </div>

    {{-- Status Information --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-lg border border-amber-200 bg-amber-50 p-4">
        <div class="flex items-center gap-3">
            <i data-lucide="clock" class="h-5 w-5 text-amber-600"></i>
            <div>
                <p class="text-sm font-semibold text-amber-800">Pending Review</p>
                <p class="mt-1 text-xs text-amber-700">
                    Changes can be made before this prescription is reviewed.
                </p>
            </div>
        </div>

        <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-amber-800">
            {{ str_replace('_', ' ', $prescription->status) }}
        </span>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <div class="flex items-center gap-2 font-semibold">
                <i data-lucide="alert-circle" class="h-4 w-4"></i>
                Please correct the following errors:
            </div>

            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('prescriptions.update', $prescription) }}"
          method="POST"
          enctype="multipart/form-data"
          class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Patient Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50">
                        <i data-lucide="user-round" class="h-5 w-5 text-[#1034A6]"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Patient Information</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Review or update the patient associated with this prescription.
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 p-5">

                <div class="md:col-span-2">
                    <label for="patient_customer_id" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Patient <span class="text-red-500">*</span>
                    </label>

                    <select name="patient_customer_id"
                            id="patient_customer_id"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">Select a patient</option>

                        @foreach($patients as $patient)
                            <option value="{{ $patient->id }}"
                                data-phone="{{ $patient->phone }}"
                                data-email="{{ $patient->email }}"
                                data-code="{{ $patient->code }}"
                                data-allergies="{{ $patient->allergies }}"
                                @selected(old('patient_customer_id', $prescription->patient_customer_id) == $patient->id)>
                                {{ $patient->full_name }} — {{ $patient->code }}
                            </option>
                        @endforeach
                    </select>

                    @error('patient_customer_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">Patient Phone</label>
                    <input type="text"
                           id="patient_phone"
                           readonly
                           placeholder="Automatically displayed"
                           class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-3 text-sm text-slate-600">
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">Patient Email</label>
                    <input type="text"
                           id="patient_email"
                           readonly
                           placeholder="Automatically displayed"
                           class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-3 text-sm text-slate-600">
                </div>

                <div class="md:col-span-2">
                    <div id="patient_allergy_notice"
                         class="hidden rounded-lg border border-amber-200 bg-amber-50 p-4">
                        <div class="flex items-start gap-2">
                            <i data-lucide="alert-triangle" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600"></i>
                            <div>
                                <p class="text-sm font-semibold text-amber-800">Patient allergy information</p>
                                <p id="patient_allergies" class="mt-1 whitespace-pre-line text-sm text-amber-700"></p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        {{-- Prescription Details --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50">
                        <i data-lucide="clipboard-list" class="h-5 w-5 text-[#1034A6]"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Prescription Details</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Update the prescription date, validity and classification.
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 p-5">

                <div>
                    <label for="prescription_date" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Prescription Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date"
                           name="prescription_date"
                           id="prescription_date"
                           value="{{ old('prescription_date', optional($prescription->prescription_date)->format('Y-m-d')) }}"
                           required
                           class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('prescription_date')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="valid_until" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Valid Until
                    </label>
                    <input type="date"
                           name="valid_until"
                           id="valid_until"
                           value="{{ old('valid_until', optional($prescription->valid_until)->format('Y-m-d')) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('valid_until')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="prescription_type" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Prescription Type <span class="text-red-500">*</span>
                    </label>
                    <select name="prescription_type"
                            id="prescription_type"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="standard" @selected(old('prescription_type', $prescription->prescription_type) === 'standard')>Standard</option>
                        <option value="repeat" @selected(old('prescription_type', $prescription->prescription_type) === 'repeat')>Repeat</option>
                        <option value="emergency" @selected(old('prescription_type', $prescription->prescription_type) === 'emergency')>Emergency</option>
                        <option value="controlled" @selected(old('prescription_type', $prescription->prescription_type) === 'controlled')>Controlled</option>
                    </select>
                </div>

                <div>
                    <label for="priority" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Priority <span class="text-red-500">*</span>
                    </label>
                    <select name="priority"
                            id="priority"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="low" @selected(old('priority', $prescription->priority) === 'low')>Low</option>
                        <option value="normal" @selected(old('priority', $prescription->priority) === 'normal')>Normal</option>
                        <option value="high" @selected(old('priority', $prescription->priority) === 'high')>High</option>
                        <option value="urgent" @selected(old('priority', $prescription->priority) === 'urgent')>Urgent</option>
                    </select>
                </div>

            </div>
        </div>

        {{-- Prescriber Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50">
                        <i data-lucide="stethoscope" class="h-5 w-5 text-[#1034A6]"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Prescriber Information</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Healthcare professional who issued the prescription.
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 p-5">

                <div>
                    <label for="prescriber_name" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Prescriber Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           name="prescriber_name"
                           id="prescriber_name"
                           value="{{ old('prescriber_name', $prescription->prescriber_name) }}"
                           required
                           maxlength="150"
                           placeholder="Full name"
                           class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('prescriber_name')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="prescriber_registration_number" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Registration Number
                    </label>
                    <input type="text"
                           name="prescriber_registration_number"
                           id="prescriber_registration_number"
                           value="{{ old('prescriber_registration_number', $prescription->prescriber_registration_number) }}"
                           maxlength="100"
                           placeholder="Professional registration"
                           class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label for="prescriber_phone" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Prescriber Phone
                    </label>
                    <input type="text"
                           name="prescriber_phone"
                           id="prescriber_phone"
                           value="{{ old('prescriber_phone', $prescription->prescriber_phone) }}"
                           maxlength="30"
                           placeholder="Phone number"
                           class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label for="prescriber_facility" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Hospital / Facility
                    </label>
                    <input type="text"
                           name="prescriber_facility"
                           id="prescriber_facility"
                           value="{{ old('prescriber_facility', $prescription->prescriber_facility) }}"
                           maxlength="150"
                           placeholder="Facility name"
                           class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

            </div>
        </div>

        {{-- Prescribed Medicines --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50">
                        <i data-lucide="pill" class="h-5 w-5 text-[#1034A6]"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Prescribed Medicines</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Modify existing medicines or add new ones.
                        </p>
                    </div>
                </div>

                <button type="button"
                        id="add-medicine"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Add Medicine
                </button>
            </div>

            <div class="space-y-5 p-5" id="medicine-items">

                @php
                    $existingItems = $prescription->items->map(function ($prescriptionItem) {
                        return [
                            'medicine_id' => $prescriptionItem->medicine_id,
                            'dosage' => $prescriptionItem->dosage,
                            'frequency' => $prescriptionItem->frequency,
                            'route' => $prescriptionItem->route,
                            'duration_days' => $prescriptionItem->duration_days,
                            'quantity' => $prescriptionItem->quantity,
                            'quantity_unit' => $prescriptionItem->quantity_unit,
                            'instructions' => $prescriptionItem->instructions,
                            'refills_allowed' => $prescriptionItem->refills_allowed,
                        ];
                    })->toArray();

                    $formItems = old('items', $existingItems);
                @endphp

                @foreach($formItems as $index => $item)
                    <div class="medicine-row rounded-xl border border-slate-200 bg-slate-50 p-4">

                        <div class="mb-4 flex items-center justify-between gap-3">
                            <h3 class="text-sm font-semibold text-slate-800">
                                Medicine <span class="medicine-number">{{ $loop->iteration }}</span>
                            </h3>

                            <button type="button"
                                    class="remove-medicine inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50"
                                    @disabled($loop->first)>
                                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                Remove
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

                            <div class="lg:col-span-2">
                                <label class="mb-1.5 block text-xs font-medium text-slate-600">
                                    Medicine <span class="text-red-500">*</span>
                                </label>
                                <select name="items[{{ $index }}][medicine_id]"
                                        required
                                        class="medicine-select w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                                    <option value="">Select medicine</option>
                                    @foreach($medicines as $medicine)
                                        <option value="{{ $medicine->id }}"
                                            @selected(($item['medicine_id'] ?? '') == $medicine->id)>
                                            {{ $medicine->name }}
                                            @if($medicine->strength)
                                                — {{ $medicine->strength }}
                                            @endif
                                            @if($medicine->brand_name)
                                                ({{ $medicine->brand_name }})
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-medium text-slate-600">
                                    Dosage <span class="text-red-500">*</span>
                                </label>
                                <input type="text"
                                       name="items[{{ $index }}][dosage]"
                                       value="{{ $item['dosage'] ?? '' }}"
                                       required
                                       maxlength="100"
                                       placeholder="e.g. 1 tablet"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-medium text-slate-600">
                                    Frequency <span class="text-red-500">*</span>
                                </label>
                                <input type="text"
                                       name="items[{{ $index }}][frequency]"
                                       value="{{ $item['frequency'] ?? '' }}"
                                       required
                                       maxlength="100"
                                       placeholder="e.g. Twice daily"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-medium text-slate-600">Route</label>
                                <select name="items[{{ $index }}][route]"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                                    <option value="">Select route</option>
                                    @foreach(['Oral', 'Topical', 'Intravenous', 'Intramuscular', 'Subcutaneous', 'Inhalation', 'Ophthalmic', 'Otic', 'Rectal', 'Sublingual', 'Other'] as $route)
                                        <option value="{{ $route }}" @selected(($item['route'] ?? '') === $route)>
                                            {{ $route }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-medium text-slate-600">Duration (Days)</label>
                                <input type="number"
                                       name="items[{{ $index }}][duration_days]"
                                       value="{{ $item['duration_days'] ?? '' }}"
                                       min="1"
                                       max="3650"
                                       placeholder="e.g. 5"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-medium text-slate-600">
                                    Quantity <span class="text-red-500">*</span>
                                </label>
                                <input type="number"
                                       name="items[{{ $index }}][quantity]"
                                       value="{{ $item['quantity'] ?? '' }}"
                                       required
                                       min="0.001"
                                       step="0.001"
                                       placeholder="e.g. 20"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-medium text-slate-600">Quantity Unit</label>
                                <input type="text"
                                       name="items[{{ $index }}][quantity_unit]"
                                       value="{{ $item['quantity_unit'] ?? '' }}"
                                       maxlength="50"
                                       placeholder="e.g. Tablets"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-medium text-slate-600">Refills Allowed</label>
                                <input type="number"
                                       name="items[{{ $index }}][refills_allowed]"
                                       value="{{ $item['refills_allowed'] ?? 0 }}"
                                       min="0"
                                       max="20"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                            </div>

                            <div class="sm:col-span-2 lg:col-span-4">
                                <label class="mb-1.5 block text-xs font-medium text-slate-600">Additional Instructions</label>
                                <textarea name="items[{{ $index }}][instructions]"
                                          rows="2"
                                          maxlength="2000"
                                          placeholder="e.g. Take after meals. Complete the prescribed course."
                                          class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ $item['instructions'] ?? '' }}</textarea>
                            </div>

                        </div>
                    </div>
                @endforeach

            </div>

            @if($medicines->isEmpty())
                <div class="border-t border-amber-200 bg-amber-50 px-5 py-3 text-sm text-amber-800">
                    No active medicines are available. Add medicines to the Medicine Register before updating this prescription.
                </div>
            @endif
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
                        <p class="mt-1 text-sm text-slate-500">
                            Update the diagnosis and clinical notes.
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 p-5">

                <div>
                    <label for="diagnosis" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Diagnosis / Medical Condition
                    </label>
                    <textarea name="diagnosis"
                              id="diagnosis"
                              rows="4"
                              maxlength="5000"
                              placeholder="Enter diagnosis or medical condition..."
                              class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('diagnosis', $prescription->diagnosis) }}</textarea>
                </div>

                <div>
                    <label for="clinical_notes" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Clinical Notes
                    </label>
                    <textarea name="clinical_notes"
                              id="clinical_notes"
                              rows="4"
                              maxlength="5000"
                              placeholder="Additional clinical information..."
                              class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('clinical_notes', $prescription->clinical_notes) }}</textarea>
                </div>

            </div>
        </div>

        {{-- Attachment --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50">
                        <i data-lucide="paperclip" class="h-5 w-5 text-[#1034A6]"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Prescription Attachment</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Upload a replacement scanned prescription or supporting document.
                        </p>
                    </div>
                </div>
            </div>

            <div class="space-y-4 p-5">

                @if($prescription->attachment_original_name)
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-100">
                                <i data-lucide="file-text" class="h-5 w-5 text-[#1034A6]"></i>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-slate-800">Current Attachment</p>
                                <p class="mt-1 break-all text-xs text-slate-500">
                                    {{ $prescription->attachment_original_name }}
                                </p>
                            </div>
                        </div>

                        <span class="text-xs font-medium text-green-700">Stored</span>
                    </div>
                @else
                    <p class="text-sm text-slate-500">No attachment has been uploaded for this prescription.</p>
                @endif

                <div>
                    <label for="attachment" class="mb-1.5 block text-sm font-medium text-slate-700">
                        {{ $prescription->attachment_path ? 'Replace Attachment' : 'Upload Document' }}
                    </label>

                    <input type="file"
                           name="attachment"
                           id="attachment"
                           accept=".pdf,.jpg,.jpeg,.png"
                           class="block w-full rounded-lg border border-slate-300 bg-white text-sm text-slate-600 file:mr-4 file:border-0 file:bg-blue-50 file:px-4 file:py-3 file:text-sm file:font-semibold file:text-[#1034A6] hover:file:bg-blue-100">

                    <p class="mt-2 text-xs text-slate-400">
                        Accepted formats: PDF, JPG and PNG. Maximum file size: 5 MB. Leave blank to keep the current attachment.
                    </p>

                    @error('attachment')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        {{-- Form Actions --}}
        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3">
            <a href="{{ route('prescriptions.show', $prescription) }}"
               class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                    @disabled($patients->isEmpty() || $medicines->isEmpty())
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-6 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
                <i data-lucide="save" class="h-4 w-4"></i>
                Update Prescription
            </button>
        </div>

    </form>
</div>

{{-- Dynamic Medicine Row Template --}}
<template id="medicine-template">
    <div class="medicine-row rounded-xl border border-slate-200 bg-slate-50 p-4">

        <div class="mb-4 flex items-center justify-between gap-3">
            <h3 class="text-sm font-semibold text-slate-800">
                Medicine <span class="medicine-number"></span>
            </h3>

            <button type="button"
                    class="remove-medicine inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50">
                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                Remove
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

            <div class="lg:col-span-2">
                <label class="mb-1.5 block text-xs font-medium text-slate-600">
                    Medicine <span class="text-red-500">*</span>
                </label>
                <select data-field="medicine_id" required
                        class="medicine-select w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    <option value="">Select medicine</option>
                    @foreach($medicines as $medicine)
                        <option value="{{ $medicine->id }}">
                            {{ $medicine->name }}
                            @if($medicine->strength)
                                — {{ $medicine->strength }}
                            @endif
                            @if($medicine->brand_name)
                                ({{ $medicine->brand_name }})
                            @endif
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-slate-600">
                    Dosage <span class="text-red-500">*</span>
                </label>
                <input type="text" data-field="dosage" required maxlength="100"
                       placeholder="e.g. 1 tablet"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-slate-600">
                    Frequency <span class="text-red-500">*</span>
                </label>
                <input type="text" data-field="frequency" required maxlength="100"
                       placeholder="e.g. Twice daily"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-slate-600">Route</label>
                <select data-field="route"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    <option value="">Select route</option>
                    @foreach(['Oral', 'Topical', 'Intravenous', 'Intramuscular', 'Subcutaneous', 'Inhalation', 'Ophthalmic', 'Otic', 'Rectal', 'Sublingual', 'Other'] as $route)
                        <option value="{{ $route }}">{{ $route }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-slate-600">Duration (Days)</label>
                <input type="number" data-field="duration_days" min="1" max="3650"
                       placeholder="e.g. 5"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-slate-600">
                    Quantity <span class="text-red-500">*</span>
                </label>
                <input type="number" data-field="quantity" required min="0.001" step="0.001"
                       placeholder="e.g. 20"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-slate-600">Quantity Unit</label>
                <input type="text" data-field="quantity_unit" maxlength="50"
                       placeholder="e.g. Tablets"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-slate-600">Refills Allowed</label>
                <input type="number" data-field="refills_allowed" value="0" min="0" max="20"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
            </div>

            <div class="sm:col-span-2 lg:col-span-4">
                <label class="mb-1.5 block text-xs font-medium text-slate-600">Additional Instructions</label>
                <textarea data-field="instructions" rows="2" maxlength="2000"
                          placeholder="Additional directions for the patient..."
                          class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]"></textarea>
            </div>

        </div>
    </div>
</template>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('medicine-items');
    const template = document.getElementById('medicine-template');
    const addButton = document.getElementById('add-medicine');

    const patientSelect = document.getElementById('patient_customer_id');
    const patientPhone = document.getElementById('patient_phone');
    const patientEmail = document.getElementById('patient_email');
    const allergyNotice = document.getElementById('patient_allergy_notice');
    const allergyText = document.getElementById('patient_allergies');

    let nextIndex = Math.max(
        0,
        ...Array.from(container.querySelectorAll('[name^="items["]'))
            .map(input => {
                const match = input.name.match(/^items\[(\d+)\]/);
                return match ? Number(match[1]) + 1 : 0;
            })
    );

    function updateMedicineNumbers() {
        const rows = container.querySelectorAll('.medicine-row');

        rows.forEach((row, index) => {
            const number = row.querySelector('.medicine-number');
            const removeButton = row.querySelector('.remove-medicine');

            if (number) {
                number.textContent = index + 1;
            }

            if (removeButton) {
                removeButton.disabled = rows.length === 1;
                removeButton.classList.toggle('opacity-40', rows.length === 1);
                removeButton.classList.toggle('cursor-not-allowed', rows.length === 1);
            }
        });
    }

    function addMedicineRow() {
        const fragment = template.content.cloneNode(true);
        const row = fragment.querySelector('.medicine-row');

        row.querySelectorAll('[data-field]').forEach(input => {
            input.name = `items[${nextIndex}][${input.dataset.field}]`;
        });

        nextIndex++;

        container.appendChild(fragment);

        updateMedicineNumbers();

        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    addButton.addEventListener('click', addMedicineRow);

    container.addEventListener('click', function (event) {
        const removeButton = event.target.closest('.remove-medicine');

        if (!removeButton || removeButton.disabled) {
            return;
        }

        const rows = container.querySelectorAll('.medicine-row');

        if (rows.length <= 1) {
            return;
        }

        removeButton.closest('.medicine-row').remove();

        updateMedicineNumbers();
    });

    patientSelect.addEventListener('change', function () {
        const option = this.options[this.selectedIndex];

        patientPhone.value = option.dataset.phone || '';
        patientEmail.value = option.dataset.email || '';

        const allergies = (option.dataset.allergies || '').trim();

        if (allergies) {
            allergyText.textContent = allergies;
            allergyNotice.classList.remove('hidden');
        } else {
            allergyText.textContent = '';
            allergyNotice.classList.add('hidden');
        }
    });

    patientSelect.dispatchEvent(new Event('change'));

    updateMedicineNumbers();
});
</script>
@endsection
