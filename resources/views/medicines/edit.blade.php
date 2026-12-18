@extends('layouts.app')

@section('title', 'Edit Medicine')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Edit Medicine</h1>
            <p class="mt-1 text-sm text-slate-500">
                Update medicine information, classification, pricing and reorder settings.
            </p>
        </div>

        <a href="{{ route('medicines.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Medicine Register
        </a>
    </div>

    {{-- Flash Message --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4">
            <p class="text-sm font-semibold text-red-700">Please correct the following errors:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-red-600">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Medicine Information --}}
    <form action="{{ route('medicines.update', $medicine) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Medicine Identification --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Medicine Identification</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Basic details used to identify this medicine.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Medicine Code</label>
                    <input type="text"
                           value="{{ $medicine->medicine_code }}"
                           readonly
                           class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-medium text-slate-500">
                    <p class="mt-1 text-xs text-slate-400">System-generated medicine code.</p>
                </div>

                <div>
                    <label for="name" class="mb-2 block text-sm font-medium text-slate-700">
                        Medicine Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="name" name="name"
                           value="{{ old('name', $medicine->name) }}"
                           maxlength="200" required
                           placeholder="e.g. Panadol Extra"
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                    @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="generic_name" class="mb-2 block text-sm font-medium text-slate-700">Generic Name</label>
                    <input type="text" id="generic_name" name="generic_name"
                           value="{{ old('generic_name', $medicine->generic_name) }}"
                           maxlength="200" placeholder="e.g. Paracetamol"
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div>
                    <label for="brand_name" class="mb-2 block text-sm font-medium text-slate-700">Brand Name</label>
                    <input type="text" id="brand_name" name="brand_name"
                           value="{{ old('brand_name', $medicine->brand_name) }}"
                           maxlength="150" placeholder="e.g. Panadol"
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div>
                    <label for="barcode" class="mb-2 block text-sm font-medium text-slate-700">Barcode</label>
                    <input type="text" id="barcode" name="barcode"
                           value="{{ old('barcode', $medicine->barcode) }}"
                           maxlength="100" placeholder="Scan or enter barcode"
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div class="flex items-center pt-7">
                    <label class="inline-flex items-center gap-3 text-sm font-medium text-slate-700">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1"
                               {{ old('is_active', $medicine->is_active) ? 'checked' : '' }}
                               class="h-4 w-4 rounded border-slate-300 text-[#1034A6] focus:ring-[#1034A6]">
                        Active Medicine
                    </label>
                </div>
            </div>
        </div>

        {{-- Classification and Formulation --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Classification & Formulation</h2>
                <p class="mt-1 text-sm text-slate-500">Categorisation and medicine composition details.</p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">

                <div>
                    <label for="medicine_category_id" class="mb-2 block text-sm font-medium text-slate-700">Medicine Category</label>
                    <select id="medicine_category_id" name="medicine_category_id"
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                        <option value="">Select category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}"
                                {{ (string) old('medicine_category_id', $medicine->medicine_category_id) === (string) $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="manufacturer_id" class="mb-2 block text-sm font-medium text-slate-700">Manufacturer</label>
                    <select id="manufacturer_id" name="manufacturer_id"
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                        <option value="">Select manufacturer</option>
                        @foreach($manufacturers as $manufacturer)
                            <option value="{{ $manufacturer->id }}"
                                {{ (string) old('manufacturer_id', $medicine->manufacturer_id) === (string) $manufacturer->id ? 'selected' : '' }}>
                                {{ $manufacturer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="dosage_form" class="mb-2 block text-sm font-medium text-slate-700">
                        Dosage Form <span class="text-red-500">*</span>
                    </label>
                    @php
                        $dosageForms = [
                            'Tablet', 'Capsule', 'Syrup', 'Suspension', 'Injection',
                            'Cream', 'Ointment', 'Gel', 'Drops', 'Eye Drops',
                            'Ear Drops', 'Inhaler', 'Suppository', 'Powder',
                            'Solution', 'Lotion', 'Spray', 'Other'
                        ];
                    @endphp
                    <select id="dosage_form" name="dosage_form" required
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                        <option value="">Select dosage form</option>
                        @foreach($dosageForms as $form)
                            <option value="{{ $form }}"
                                {{ old('dosage_form', $medicine->dosage_form) === $form ? 'selected' : '' }}>
                                {{ $form }}
                            </option>
                        @endforeach
                    </select>
                    @error('dosage_form')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="strength" class="mb-2 block text-sm font-medium text-slate-700">Strength</label>
                    <input type="text" id="strength" name="strength"
                           value="{{ old('strength', $medicine->strength) }}"
                           maxlength="100" placeholder="e.g. 500mg, 250mg/5ml"
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div>
                    <label for="active_ingredients" class="mb-2 block text-sm font-medium text-slate-700">Active Ingredients</label>
                    <textarea id="active_ingredients" name="active_ingredients" rows="3"
                              class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">{{ old('active_ingredients', $medicine->active_ingredients) }}</textarea>
                </div>

                <div>
                    <label for="composition" class="mb-2 block text-sm font-medium text-slate-700">Composition</label>
                    <textarea id="composition" name="composition" rows="3"
                              class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">{{ old('composition', $medicine->composition) }}</textarea>
                </div>
            </div>
        </div>

        {{-- Packaging and Units --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Packaging & Units</h2>
                <p class="mt-1 text-sm text-slate-500">Define how this medicine is packaged and dispensed.</p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">

                <div>
                    <label for="base_unit" class="mb-2 block text-sm font-medium text-slate-700">
                        Base Dispensing Unit <span class="text-red-500">*</span>
                    </label>
                    @php
                        $baseUnits = [
                            'Tablet', 'Capsule', 'ml', 'Bottle', 'Vial',
                            'Ampoule', 'Sachet', 'Tube', 'Piece', 'Strip',
                            'Pack', 'Dose', 'Other'
                        ];
                    @endphp
                    <select id="base_unit" name="base_unit" required
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                        <option value="">Select base unit</option>
                        @foreach($baseUnits as $unit)
                            <option value="{{ $unit }}"
                                {{ old('base_unit', $medicine->base_unit) === $unit ? 'selected' : '' }}>
                                {{ $unit }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="pack_type" class="mb-2 block text-sm font-medium text-slate-700">Pack Type</label>
                    @php
                        $packTypes = [
                            'Blister Pack', 'Bottle', 'Box', 'Tube', 'Sachet',
                            'Vial', 'Ampoule', 'Strip', 'Jar', 'Other'
                        ];
                    @endphp
                    <select id="pack_type" name="pack_type"
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                        <option value="">Select pack type</option>
                        @foreach($packTypes as $type)
                            <option value="{{ $type }}"
                                {{ old('pack_type', $medicine->pack_type) === $type ? 'selected' : '' }}>
                                {{ $type }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="pack_description" class="mb-2 block text-sm font-medium text-slate-700">Pack Description</label>
                    <input type="text" id="pack_description" name="pack_description"
                           value="{{ old('pack_description', $medicine->pack_description) }}"
                           placeholder="e.g. Box of 10 strips, 10 tablets per strip"
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div>
                    <label for="units_per_pack" class="mb-2 block text-sm font-medium text-slate-700">
                        Units Per Pack <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="units_per_pack" name="units_per_pack"
                           value="{{ old('units_per_pack', $medicine->units_per_pack ?? 1) }}"
                           min="1" required
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div class="flex items-center pt-2">
                    <label class="inline-flex items-center gap-3 text-sm font-medium text-slate-700">
                        <input type="hidden" name="allow_individual_sale" value="0">
                        <input type="checkbox" name="allow_individual_sale" value="1"
                               {{ old('allow_individual_sale', $medicine->allow_individual_sale) ? 'checked' : '' }}
                               class="h-4 w-4 rounded border-slate-300 text-[#1034A6] focus:ring-[#1034A6]">
                        Allow Individual Unit Sale
                    </label>
                </div>
            </div>
        </div>

        {{-- Clinical and Regulatory Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Clinical & Regulatory Information</h2>
                <p class="mt-1 text-sm text-slate-500">Prescription, controlled medicine and usage information.</p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">

                <div class="flex items-center">
                    <label class="inline-flex items-center gap-3 text-sm font-medium text-slate-700">
                        <input type="hidden" name="prescription_required" value="0">
                        <input type="checkbox" name="prescription_required" value="1"
                               {{ old('prescription_required', $medicine->prescription_required) ? 'checked' : '' }}
                               class="h-4 w-4 rounded border-slate-300 text-[#1034A6] focus:ring-[#1034A6]">
                        Prescription Required
                    </label>
                </div>

                <div class="flex items-center">
                    <label class="inline-flex items-center gap-3 text-sm font-medium text-slate-700">
                        <input type="hidden" name="is_controlled" value="0">
                        <input type="checkbox" name="is_controlled" value="1"
                               {{ old('is_controlled', $medicine->is_controlled) ? 'checked' : '' }}
                               class="h-4 w-4 rounded border-slate-300 text-[#1034A6] focus:ring-[#1034A6]">
                        Controlled Medicine
                    </label>
                </div>

                <div>
                    <label for="storage_instructions" class="mb-2 block text-sm font-medium text-slate-700">Storage Instructions</label>
                    <input type="text" id="storage_instructions" name="storage_instructions"
                           value="{{ old('storage_instructions', $medicine->storage_instructions) }}"
                           maxlength="255" placeholder="e.g. Store below 25°C"
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div>
                    <label for="usage_instructions" class="mb-2 block text-sm font-medium text-slate-700">Usage Instructions</label>
                    <textarea id="usage_instructions" name="usage_instructions" rows="3"
                              placeholder="Enter usage instructions"
                              class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">{{ old('usage_instructions', $medicine->usage_instructions) }}</textarea>
                </div>

                <div>
                    <label for="warnings" class="mb-2 block text-sm font-medium text-slate-700">Warnings</label>
                    <textarea id="warnings" name="warnings" rows="3"
                              placeholder="Enter medicine warnings"
                              class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">{{ old('warnings', $medicine->warnings) }}</textarea>
                </div>

                <div>
                    <label for="description" class="mb-2 block text-sm font-medium text-slate-700">Additional Description</label>
                    <textarea id="description" name="description" rows="3"
                              placeholder="Additional medicine information"
                              class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">{{ old('description', $medicine->description) }}</textarea>
                </div>
            </div>
        </div>

        {{-- Standard Pricing --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Standard Pricing</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Set the default purchase and selling prices. Actual inventory batches may have different prices.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-3">

                <div>
                    <label for="standard_purchase_price" class="mb-2 block text-sm font-medium text-slate-700">
                        Standard Purchase Price (KSh) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="standard_purchase_price" name="standard_purchase_price"
                           value="{{ old('standard_purchase_price', $medicine->standard_purchase_price ?? '0.00') }}"
                           min="0" step="0.01" required inputmode="decimal"
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium text-slate-900 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                    @error('standard_purchase_price')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="standard_selling_price" class="mb-2 block text-sm font-medium text-slate-700">
                        Standard Selling Price (KSh) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="standard_selling_price" name="standard_selling_price"
                           value="{{ old('standard_selling_price', $medicine->standard_selling_price ?? '0.00') }}"
                           min="0" step="0.01" required inputmode="decimal"
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium text-slate-900 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                    @error('standard_selling_price')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="minimum_selling_price" class="mb-2 block text-sm font-medium text-slate-700">
                        Minimum Selling Price (KSh)
                    </label>
                    <input type="number" id="minimum_selling_price" name="minimum_selling_price"
                           value="{{ old('minimum_selling_price', $medicine->minimum_selling_price) }}"
                           min="0" step="0.01" inputmode="decimal" placeholder="Optional"
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                    @error('minimum_selling_price')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        {{-- Reordering Settings --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Reordering Settings</h2>
                <p class="mt-1 text-sm text-slate-500">Define stock monitoring thresholds for future inventory operations.</p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">

                <div>
                    <label for="reorder_level" class="mb-2 block text-sm font-medium text-slate-700">
                        Reorder Level <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="reorder_level" name="reorder_level"
                           value="{{ old('reorder_level', $medicine->reorder_level ?? 0) }}"
                           min="0" required
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div>
                    <label for="preferred_reorder_quantity" class="mb-2 block text-sm font-medium text-slate-700">
                        Preferred Reorder Quantity <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="preferred_reorder_quantity" name="preferred_reorder_quantity"
                           value="{{ old('preferred_reorder_quantity', $medicine->preferred_reorder_quantity ?? 0) }}"
                           min="0" required
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                </div>
            </div>
        </div>

        {{-- Form Actions --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('medicines.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-6 py-3 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                Cancel
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-6 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] focus:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="save" class="h-4 w-4"></i>
                Update Medicine
            </button>
        </div>

    </form>
</div>
@endsection
