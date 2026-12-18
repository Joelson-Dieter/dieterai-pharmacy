@extends('layouts.app')

@section('title', 'Medicine Details')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Medicine Details</h1>
            <p class="mt-1 text-sm text-slate-500">
                View complete medicine information and standard pricing.
            </p>
        </div>

        <div class="flex flex-col sm:flex-row gap-3">
            <a href="{{ route('medicines.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back
            </a>

            <a href="{{ route('medicines.edit', $medicine) }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="pencil" class="h-4 w-4"></i>
                Edit Medicine
            </a>
        </div>
    </div>

    {{-- Medicine Overview --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="p-5 sm:p-6">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="text-xl font-bold text-slate-800">
                            {{ $medicine->name }}
                        </h2>

                        @if($medicine->is_active)
                            <span class="inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                Active
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                Inactive
                            </span>
                        @endif
                    </div>

                    <p class="mt-2 text-sm text-slate-500">
                        Medicine Code:
                        <span class="font-semibold text-slate-700">
                            {{ $medicine->medicine_code }}
                        </span>
                    </p>

                    @if($medicine->generic_name)
                        <p class="mt-1 text-sm text-slate-500">
                            Generic Name: {{ $medicine->generic_name }}
                        </p>
                    @endif

                    @if($medicine->brand_name)
                        <p class="mt-1 text-sm text-slate-500">
                            Brand: {{ $medicine->brand_name }}
                        </p>
                    @endif
                </div>

                <div class="flex flex-wrap gap-2">
                    @if($medicine->prescription_required)
                        <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">
                            Prescription Required
                        </span>
                    @endif

                    @if($medicine->is_controlled)
                        <span class="inline-flex items-center rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                            Controlled Medicine
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Standard Pricing --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Purchase Price</p>
                <i data-lucide="shopping-cart" class="h-5 w-5 text-[#738BA5]"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                KSh {{ number_format((float) $medicine->standard_purchase_price, 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Standard purchase price</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Selling Price</p>
                <i data-lucide="wallet" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                KSh {{ number_format((float) $medicine->standard_selling_price, 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Standard selling price</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Minimum Selling Price</p>
                <i data-lucide="shield-check" class="h-5 w-5 text-[#738BA5]"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                @if($medicine->minimum_selling_price !== null)
                    KSh {{ number_format((float) $medicine->minimum_selling_price, 2) }}
                @else
                    Not Set
                @endif
            </p>
            <p class="mt-1 text-xs text-slate-400">Minimum permitted selling price</p>
        </div>

    </div>

    {{-- Medicine Identification --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Medicine Identification</h2>
            <p class="mt-1 text-sm text-slate-500">Basic medicine identification information.</p>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Medicine Name</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">{{ $medicine->name }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Medicine Code</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">{{ $medicine->medicine_code }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Barcode</p>
                <p class="mt-1 text-sm text-slate-700">{{ $medicine->barcode ?: 'Not provided' }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Generic Name</p>
                <p class="mt-1 text-sm text-slate-700">{{ $medicine->generic_name ?: 'Not provided' }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Brand Name</p>
                <p class="mt-1 text-sm text-slate-700">{{ $medicine->brand_name ?: 'Not provided' }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Registration Status</p>
                <p class="mt-1 text-sm text-slate-700">{{ $medicine->is_active ? 'Active' : 'Inactive' }}</p>
            </div>
        </div>
    </div>

    {{-- Classification and Formulation --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Classification & Formulation</h2>
            <p class="mt-1 text-sm text-slate-500">Category, manufacturer and formulation details.</p>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Category</p>
                <p class="mt-1 text-sm text-slate-700">{{ $medicine->category?->name ?? 'Not assigned' }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Manufacturer</p>
                <p class="mt-1 text-sm text-slate-700">{{ $medicine->manufacturer?->name ?? 'Not assigned' }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Dosage Form</p>
                <p class="mt-1 text-sm text-slate-700">{{ $medicine->dosage_form }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Strength</p>
                <p class="mt-1 text-sm text-slate-700">{{ $medicine->strength ?: 'Not specified' }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Active Ingredients</p>
                <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $medicine->active_ingredients ?: 'Not provided' }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Composition</p>
                <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $medicine->composition ?: 'Not provided' }}</p>
            </div>
        </div>
    </div>

    {{-- Packaging and Units --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Packaging & Units</h2>
            <p class="mt-1 text-sm text-slate-500">Dispensing unit and packaging configuration.</p>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Base Dispensing Unit</p>
                <p class="mt-1 text-sm text-slate-700">{{ $medicine->base_unit }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Pack Type</p>
                <p class="mt-1 text-sm text-slate-700">{{ $medicine->pack_type ?: 'Not specified' }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Units Per Pack</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">{{ number_format($medicine->units_per_pack) }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Pack Description</p>
                <p class="mt-1 text-sm text-slate-700">{{ $medicine->pack_description ?: 'Not provided' }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Individual Unit Sale</p>
                <p class="mt-1 text-sm text-slate-700">{{ $medicine->allow_individual_sale ? 'Allowed' : 'Not allowed' }}</p>
            </div>
        </div>
    </div>

    {{-- Clinical and Regulatory Information --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Clinical & Regulatory Information</h2>
            <p class="mt-1 text-sm text-slate-500">Medicine handling, prescription and usage guidance.</p>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2">
            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Prescription Required</p>
                <p class="mt-1 text-sm text-slate-700">{{ $medicine->prescription_required ? 'Yes' : 'No' }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Controlled Medicine</p>
                <p class="mt-1 text-sm text-slate-700">{{ $medicine->is_controlled ? 'Yes' : 'No' }}</p>
            </div>

            <div class="sm:col-span-2">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Storage Instructions</p>
                <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $medicine->storage_instructions ?: 'Not provided' }}</p>
            </div>

            <div class="sm:col-span-2">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Usage Instructions</p>
                <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $medicine->usage_instructions ?: 'Not provided' }}</p>
            </div>

            <div class="sm:col-span-2">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Warnings</p>
                <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $medicine->warnings ?: 'No warnings provided' }}</p>
            </div>

            <div class="sm:col-span-2">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Additional Description</p>
                <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $medicine->description ?: 'No additional description' }}</p>
            </div>
        </div>
    </div>

    {{-- Reordering Settings --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Reordering Settings</h2>
            <p class="mt-1 text-sm text-slate-500">Configured stock monitoring thresholds.</p>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2">
            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Reorder Level</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">{{ number_format($medicine->reorder_level) }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Preferred Reorder Quantity</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">{{ number_format($medicine->preferred_reorder_quantity) }}</p>
            </div>
        </div>
    </div>

    {{-- Record Information --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Record Information</h2>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2">
            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Date Registered</p>
                <p class="mt-1 text-sm text-slate-700">
                    {{ $medicine->created_at?->format('d M Y, h:i A') ?? 'Not available' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Last Updated</p>
                <p class="mt-1 text-sm text-slate-700">
                    {{ $medicine->updated_at?->format('d M Y, h:i A') ?? 'Not available' }}
                </p>
            </div>
        </div>
    </div>

    {{-- Bottom Actions --}}
    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <a href="{{ route('medicines.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-6 py-3 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">
            Back to Register
        </a>

        <a href="{{ route('medicines.edit', $medicine) }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-6 py-3 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
            <i data-lucide="pencil" class="h-4 w-4"></i>
            Edit Medicine
        </a>
    </div>

</div>
@endsection
