@extends('layouts.app')

@section('title', 'Register New Medicine')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Register New Medicine
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Add a medicine to your pharmacy catalogue and configure its standard information.
            </p>
        </div>

        <a href="{{ route('medicines.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Medicine Register
        </a>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <p class="mb-1 font-semibold">Please correct the following errors:</p>
            <ul class="list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('medicines.store') }}" class="space-y-6">
        @csrf

        {{-- Identification --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-[#1034A6]">
                        <i data-lucide="clipboard-list" class="h-5 w-5"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Medicine Identification</h2>
                        <p class="mt-1 text-sm text-slate-500">Basic details used to identify and distinguish this medicine.</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">

                <div>
                    <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Medicine Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}"
                           required maxlength="200" placeholder="e.g. Panadol Extra"
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10 @error('name') border-red-400 @enderror">
                    @error('name')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="generic_name" class="mb-1.5 block text-sm font-medium text-slate-700">Generic Name</label>
                    <input type="text" id="generic_name" name="generic_name" value="{{ old('generic_name') }}"
                           maxlength="200" placeholder="e.g. Paracetamol"
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div>
                    <label for="brand_name" class="mb-1.5 block text-sm font-medium text-slate-700">Brand Name</label>
                    <input type="text" id="brand_name" name="brand_name" value="{{ old('brand_name') }}"
                           maxlength="150" placeholder="Enter brand name"
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div>
                    <label for="barcode" class="mb-1.5 block text-sm font-medium text-slate-700">Barcode</label>
                    <input type="text" id="barcode" name="barcode" value="{{ old('barcode') }}"
                           maxlength="100" placeholder="Scan or enter barcode"
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div class="flex items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                    <input type="checkbox" id="is_active" name="is_active" value="1"
                           @checked(old('is_active', '1') == '1')
                           class="h-4 w-4 rounded border-slate-300 text-[#1034A6] focus:ring-[#1034A6]">
                    <label for="is_active" class="cursor-pointer">
                        <span class="block text-sm font-medium text-slate-700">Active Medicine</span>
                        <span class="mt-0.5 block text-xs text-slate-400">Make this medicine available for use.</span>
                    </label>
                </div>

            </div>
        </div>

        {{-- Classification and Formulation --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-[#1034A6]">
                        <i data-lucide="layers" class="h-5 w-5"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Classification & Formulation</h2>
                        <p class="mt-1 text-sm text-slate-500">Define the medicine category, manufacturer and pharmaceutical formulation.</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">

                <div>
                    <label for="medicine_category_id" class="mb-1.5 block text-sm font-medium text-slate-700">Medicine Category</label>
                    <select id="medicine_category_id" name="medicine_category_id"
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                        <option value="">Select category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('medicine_category_id') == $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="manufacturer_id" class="mb-1.5 block text-sm font-medium text-slate-700">Manufacturer</label>
                    <select id="manufacturer_id" name="manufacturer_id"
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                        <option value="">Select manufacturer</option>
                        @foreach($manufacturers as $manufacturer)
                            <option value="{{ $manufacturer->id }}" @selected(old('manufacturer_id') == $manufacturer->id)>
                                {{ $manufacturer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="dosage_form" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Dosage Form <span class="text-red-500">*</span>
                    </label>
                    <select id="dosage_form" name="dosage_form" required
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                        <option value="">Select dosage form</option>
                        @foreach(['Tablet','Capsule','Syrup','Suspension','Injection','Cream','Ointment','Gel','Drops','Eye Drops','Ear Drops','Inhaler','Suppository','Powder','Solution','Lotion','Spray','Other'] as $form)
                            <option value="{{ $form }}" @selected(old('dosage_form') == $form)>{{ $form }}</option>
                        @endforeach
                    </select>
                    @error('dosage_form')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="strength" class="mb-1.5 block text-sm font-medium text-slate-700">Strength</label>
                    <input type="text" id="strength" name="strength" value="{{ old('strength') }}"
                           maxlength="100" placeholder="e.g. 500mg or 250mg/5ml"
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div class="sm:col-span-2 lg:col-span-1">
                    <label for="active_ingredients" class="mb-1.5 block text-sm font-medium text-slate-700">Active Ingredients</label>
                    <textarea id="active_ingredients" name="active_ingredients" rows="2"
                              placeholder="Enter active ingredients"
                              class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">{{ old('active_ingredients') }}</textarea>
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="composition" class="mb-1.5 block text-sm font-medium text-slate-700">Composition</label>
                    <textarea id="composition" name="composition" rows="3"
                              placeholder="Describe the medicine composition, ingredients and concentrations..."
                              class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">{{ old('composition') }}</textarea>
                </div>

            </div>
        </div>

        {{-- Packaging and Units --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-[#1034A6]">
                        <i data-lucide="package" class="h-5 w-5"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Packaging & Units</h2>
                        <p class="mt-1 text-sm text-slate-500">Configure how the medicine is packaged and dispensed.</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">

                <div>
                    <label for="base_unit" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Base Dispensing Unit <span class="text-red-500">*</span>
                    </label>
                    <select id="base_unit" name="base_unit" required
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                        <option value="">Select base unit</option>
                        @foreach(['Tablet','Capsule','ml','Bottle','Vial','Ampoule','Sachet','Tube','Piece','Strip','Pack','Dose','Other'] as $unit)
                            <option value="{{ $unit }}" @selected(old('base_unit') == $unit)>{{ $unit }}</option>
                        @endforeach
                    </select>
                    @error('base_unit')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="pack_type" class="mb-1.5 block text-sm font-medium text-slate-700">Pack Type</label>
                    <select id="pack_type" name="pack_type"
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                        <option value="">Select pack type</option>
                        @foreach(['Blister Pack','Bottle','Box','Tube','Sachet','Vial','Ampoule','Strip','Jar','Other'] as $pack)
                            <option value="{{ $pack }}" @selected(old('pack_type') == $pack)>{{ $pack }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="pack_description" class="mb-1.5 block text-sm font-medium text-slate-700">Pack Description</label>
                    <input type="text" id="pack_description" name="pack_description"
                           value="{{ old('pack_description') }}" maxlength="150"
                           placeholder="e.g. Box of 100 tablets"
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div>
                    <label for="units_per_pack" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Units Per Pack <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="units_per_pack" name="units_per_pack"
                           value="{{ old('units_per_pack', 1) }}" min="1" step="1" required
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div class="flex items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                    <input type="checkbox" id="allow_individual_sale" name="allow_individual_sale" value="1"
                           @checked(old('allow_individual_sale', '1') == '1')
                           class="h-4 w-4 rounded border-slate-300 text-[#1034A6] focus:ring-[#1034A6]">
                    <label for="allow_individual_sale" class="cursor-pointer">
                        <span class="block text-sm font-medium text-slate-700">Allow Individual Sale</span>
                        <span class="mt-0.5 block text-xs text-slate-400">Allow dispensing below the full pack.</span>
                    </label>
                </div>

            </div>
        </div>

        {{-- Clinical and Regulatory --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-[#1034A6]">
                        <i data-lucide="shield-check" class="h-5 w-5"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Clinical & Regulatory Information</h2>
                        <p class="mt-1 text-sm text-slate-500">Configure prescription requirements, medicine handling and safety information.</p>
                    </div>
                </div>
            </div>

            <div class="space-y-5 p-5">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                    <label for="prescription_required" class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-4 transition-colors hover:bg-slate-50">
                        <input type="checkbox" id="prescription_required" name="prescription_required" value="1"
                               @checked(old('prescription_required'))
                               class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#1034A6] focus:ring-[#1034A6]">
                        <span>
                            <span class="block text-sm font-semibold text-slate-700">Prescription Required</span>
                            <span class="mt-1 block text-xs text-slate-400">Requires a valid prescription before dispensing.</span>
                        </span>
                    </label>

                    <label for="is_controlled" class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-4 transition-colors hover:bg-slate-50">
                        <input type="checkbox" id="is_controlled" name="is_controlled" value="1"
                               @checked(old('is_controlled'))
                               class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#1034A6] focus:ring-[#1034A6]">
                        <span>
                            <span class="block text-sm font-semibold text-slate-700">Controlled Medicine</span>
                            <span class="mt-1 block text-xs text-slate-400">Subject to controlled medicine handling requirements.</span>
                        </span>
                    </label>

                </div>

                <div>
                    <label for="storage_instructions" class="mb-1.5 block text-sm font-medium text-slate-700">Storage Instructions</label>
                    <input type="text" id="storage_instructions" name="storage_instructions"
                           value="{{ old('storage_instructions') }}" maxlength="255"
                           placeholder="e.g. Store below 25°C, protect from direct sunlight"
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div>
                    <label for="usage_instructions" class="mb-1.5 block text-sm font-medium text-slate-700">Usage Instructions</label>
                    <textarea id="usage_instructions" name="usage_instructions" rows="3"
                              placeholder="Enter general usage or administration instructions..."
                              class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">{{ old('usage_instructions') }}</textarea>
                </div>

                <div>
                    <label for="warnings" class="mb-1.5 block text-sm font-medium text-slate-700">Warnings & Precautions</label>
                    <textarea id="warnings" name="warnings" rows="3"
                              placeholder="Enter important warnings, precautions or contraindications..."
                              class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">{{ old('warnings') }}</textarea>
                </div>

                <div>
                    <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">Additional Description</label>
                    <textarea id="description" name="description" rows="3"
                              placeholder="Additional information about this medicine..."
                              class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">{{ old('description') }}</textarea>
                </div>

            </div>
        </div>

        {{-- Standard Pricing --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-[#1034A6]">
                        <i data-lucide="banknote" class="h-5 w-5"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Standard Pricing</h2>
                        <p class="mt-1 text-sm text-slate-500">Set the default purchase and selling prices for this medicine.</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">

                {{-- Purchase Price --}}
                <div>
                    <label for="standard_purchase_price" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Standard Purchase Price (KSh) <span class="text-red-500">*</span>
                    </label>

                    <input type="number"
                           id="standard_purchase_price"
                           name="standard_purchase_price"
                           value="{{ old('standard_purchase_price') }}"
                           min="0"
                           step="0.01"
                           required
                           placeholder="0.00"
                           inputmode="decimal"
                           class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-base font-semibold text-slate-900 placeholder:text-slate-400 shadow-sm focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/15 @error('standard_purchase_price') border-red-400 @enderror">

                    @error('standard_purchase_price')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Selling Price --}}
                <div>
                    <label for="standard_selling_price" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Standard Selling Price (KSh) <span class="text-red-500">*</span>
                    </label>

                    <input type="number"
                           id="standard_selling_price"
                           name="standard_selling_price"
                           value="{{ old('standard_selling_price') }}"
                           min="0"
                           step="0.01"
                           required
                           placeholder="0.00"
                           inputmode="decimal"
                           class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-base font-semibold text-slate-900 placeholder:text-slate-400 shadow-sm focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/15 @error('standard_selling_price') border-red-400 @enderror">

                    @error('standard_selling_price')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Minimum Selling Price --}}
                <div>
                    <label for="minimum_selling_price" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Minimum Selling Price (KSh)
                    </label>

                    <input type="number"
                           id="minimum_selling_price"
                           name="minimum_selling_price"
                           value="{{ old('minimum_selling_price') }}"
                           min="0"
                           step="0.01"
                           placeholder="Optional"
                           inputmode="decimal"
                           class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-base font-semibold text-slate-900 placeholder:text-slate-400 shadow-sm focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/15 @error('minimum_selling_price') border-red-400 @enderror">

                    @error('minimum_selling_price')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        {{-- Reordering Settings --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-[#1034A6]">
                        <i data-lucide="clipboard-check" class="h-5 w-5"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Reordering Settings</h2>
                        <p class="mt-1 text-sm text-slate-500">Define the default stock thresholds for future inventory monitoring.</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">

                <div>
                    <label for="reorder_level" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Reorder Level <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="reorder_level" name="reorder_level"
                           value="{{ old('reorder_level', 0) }}" min="0" step="1" required
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                    <p class="mt-1 text-xs text-slate-400">Stock threshold that should trigger a reorder alert.</p>
                </div>

                <div>
                    <label for="preferred_reorder_quantity" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Preferred Reorder Quantity <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="preferred_reorder_quantity" name="preferred_reorder_quantity"
                           value="{{ old('preferred_reorder_quantity', 0) }}" min="0" step="1" required
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">
                    <p class="mt-1 text-xs text-slate-400">Suggested quantity to order when replenishing stock.</p>
                </div>

            </div>
        </div>

        {{-- Form Actions --}}
        <div class="flex flex-col-reverse gap-3 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-slate-400">
                Fields marked with <span class="font-semibold text-red-500">*</span> are required.
            </p>

            <div class="flex flex-col-reverse gap-3 sm:flex-row">
                <a href="{{ route('medicines.index') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300 focus:ring-offset-2">
                    Cancel
                </a>

                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-6 py-2.5 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    Save Medicine
                </button>
            </div>
        </div>

    </form>
</div>
@endsection
