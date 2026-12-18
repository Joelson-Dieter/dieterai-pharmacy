@extends('layouts.app')

@section('title', 'New Stock Reconciliation')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">New Stock Reconciliation</h1>
            <p class="mt-1 text-sm text-slate-500">
                Set up a physical stock count and define which inventory should be included.
            </p>
        </div>

        <a href="{{ route('stock-reconciliations.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Reconciliations
        </a>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3">
            <div class="flex items-start gap-2 text-sm font-semibold text-red-700">
                <i data-lucide="alert-circle" class="mt-0.5 h-5 w-5 shrink-0"></i>
                <span>Please correct the following errors:</span>
            </div>

            <ul class="mt-2 list-disc space-y-1 pl-7 text-sm text-red-600">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('stock-reconciliations.store') }}" class="space-y-6">
        @csrf

        {{-- General Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="rounded-lg bg-blue-50 p-2">
                        <i data-lucide="clipboard-list" class="h-5 w-5 text-[#1034A6]"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Reconciliation Details</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Enter the basic information for this stock count session.
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">

                <div class="md:col-span-2">
                    <label for="title" class="mb-2 block text-sm font-medium text-slate-700">
                        Reconciliation Title <span class="text-red-500">*</span>
                    </label>

                    <input type="text"
                           name="title"
                           id="title"
                           value="{{ old('title') }}"
                           required
                           maxlength="150"
                           placeholder="e.g. December 2026 Full Stock Count"
                           class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">

                    @error('title')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="reconciliation_type" class="mb-2 block text-sm font-medium text-slate-700">
                        Reconciliation Type <span class="text-red-500">*</span>
                    </label>

                    <select name="reconciliation_type"
                            id="reconciliation_type"
                            required
                            class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">Select reconciliation type</option>
                        <option value="full" @selected(old('reconciliation_type') === 'full')>Full Stock Count</option>
                        <option value="category" @selected(old('reconciliation_type') === 'category')>Category Reconciliation</option>
                        <option value="medicine" @selected(old('reconciliation_type') === 'medicine')>Selected Medicines</option>
                        <option value="spot" @selected(old('reconciliation_type') === 'spot')>Spot Check</option>
                        <option value="cycle" @selected(old('reconciliation_type') === 'cycle')>Cycle Count</option>
                    </select>

                    @error('reconciliation_type')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div id="category-field" class="hidden">
                    <label for="medicine_category_id" class="mb-2 block text-sm font-medium text-slate-700">
                        Medicine Category <span class="text-red-500">*</span>
                    </label>

                    <select name="medicine_category_id"
                            id="medicine_category_id"
                            class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">Select category</option>

                        @foreach($categories as $category)
                            <option value="{{ $category->id }}"
                                @selected((string) old('medicine_category_id') === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>

                    @error('medicine_category_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-2">
                    <label for="description" class="mb-2 block text-sm font-medium text-slate-700">
                        Description
                    </label>

                    <textarea name="description"
                              id="description"
                              rows="3"
                              placeholder="Describe the purpose and scope of this reconciliation..."
                              class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('description') }}</textarea>

                    @error('description')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        {{-- Counting Configuration --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="rounded-lg bg-indigo-50 p-2">
                        <i data-lucide="settings-2" class="h-5 w-5 text-indigo-600"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Counting Configuration</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Configure how the physical stock count should be conducted.
                        </p>
                    </div>
                </div>
            </div>

            <div class="space-y-5 p-5">

                <label for="blind_count"
                       class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-4 transition-colors hover:bg-slate-50">

                    <input type="checkbox"
                           name="blind_count"
                           id="blind_count"
                           value="1"
                           @checked(old('blind_count'))
                           class="mt-1 h-4 w-4 rounded border-slate-300 text-[#1034A6] focus:ring-[#1034A6]">

                    <span class="flex-1">
                        <span class="flex items-center gap-2 text-sm font-semibold text-slate-800">
                            <i data-lucide="eye-off" class="h-4 w-4 text-indigo-600"></i>
                            Enable Blind Stock Counting
                        </span>

                        <span class="mt-1 block text-sm text-slate-500">
                            Counting staff should enter physical quantities without seeing the recorded system quantities.
                            This helps reduce counting bias.
                        </span>
                    </span>
                </label>

                <div>
                    <label for="counting_instructions" class="mb-2 block text-sm font-medium text-slate-700">
                        Counting Instructions
                    </label>

                    <textarea name="counting_instructions"
                              id="counting_instructions"
                              rows="4"
                              placeholder="e.g. Count each batch separately. Check the batch number and expiry date before recording quantities."
                              class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('counting_instructions') }}</textarea>

                    @error('counting_instructions')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        {{-- Scope Information --}}
        <div class="rounded-xl border border-blue-200 bg-blue-50 p-5">
            <div class="flex items-start gap-3">
                <i data-lucide="info" class="mt-0.5 h-5 w-5 shrink-0 text-[#1034A6]"></i>

                <div>
                    <h3 class="text-sm font-semibold text-slate-800">How the stock count will work</h3>

                    <p class="mt-1 text-sm leading-6 text-slate-600">
                        This form creates a draft only. Inventory batches will be selected and their
                        system quantities captured when you start the reconciliation. No inventory
                        quantities will change during the counting or review stages.
                    </p>

                    <p class="mt-2 text-sm leading-6 text-slate-600">
                        Physical counts include reserved quantities. Any approved discrepancies will
                        be processed through the stock adjustment approval workflow.
                    </p>
                </div>
            </div>
        </div>

        {{-- Form Actions --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
            <a href="{{ route('stock-reconciliations.index') }}"
               class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-6 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="save" class="h-4 w-4"></i>
                Save Draft
            </button>
        </div>

    </form>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const typeSelect = document.getElementById('reconciliation_type');
        const categoryField = document.getElementById('category-field');
        const categorySelect = document.getElementById('medicine_category_id');

        function updateCategoryField() {
            const isCategory = typeSelect.value === 'category';

            categoryField.classList.toggle('hidden', !isCategory);
            categorySelect.required = isCategory;

            if (!isCategory) {
                categorySelect.value = '';
            }
        }

        typeSelect.addEventListener('change', updateCategoryField);
        updateCategoryField();
    });
</script>
@endsection
