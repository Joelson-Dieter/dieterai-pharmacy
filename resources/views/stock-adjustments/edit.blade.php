@extends('layouts.app')

@section('title', 'Edit Stock Adjustment')

@section('content')

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Edit Stock Adjustment</h1>
            <p class="mt-1 text-sm text-slate-500">
                Update draft adjustment {{ $adjustment->adjustment_number }}.
            </p>
        </div>

        <a href="{{ route('stock-adjustments.show', $adjustment) }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Adjustment
        </a>
    </div>

    {{-- Draft Notice --}}
    <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        <div class="flex items-center gap-2">
            <i data-lucide="alert-circle" class="h-5 w-5"></i>
            <span>
                This adjustment is still a draft. Saving changes will not update inventory.
                Stock changes only after approval.
            </span>
        </div>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <div class="flex items-center gap-2 font-semibold">
                <i data-lucide="alert-circle" class="h-5 w-5"></i>
                Please correct the following errors:
            </div>

            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('stock-adjustments.update', $adjustment) }}"
          id="stockAdjustmentForm">

        @csrf
        @method('PUT')

        {{-- Adjustment Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">
                    Adjustment Information
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Update the reason and details for this inventory adjustment.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2 lg:grid-cols-3">

                {{-- Adjustment Number --}}
                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Adjustment Number
                    </label>

                    <input type="text"
                           value="{{ $adjustment->adjustment_number }}"
                           readonly
                           class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-semibold text-slate-600">
                </div>

                {{-- Adjustment Type --}}
                <div>
                    <label for="adjustment_type" class="mb-2 block text-sm font-medium text-slate-700">
                        Adjustment Type <span class="text-red-500">*</span>
                    </label>

                    <select name="adjustment_type"
                            id="adjustment_type"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">

                        <option value="">Select adjustment type</option>

                        <option value="physical_count" @selected(old('adjustment_type', $adjustment->adjustment_type) === 'physical_count')>
                            Physical Count
                        </option>

                        <option value="damage" @selected(old('adjustment_type', $adjustment->adjustment_type) === 'damage')>
                            Damaged Stock
                        </option>

                        <option value="expiry" @selected(old('adjustment_type', $adjustment->adjustment_type) === 'expiry')>
                            Expired Stock
                        </option>

                        <option value="loss" @selected(old('adjustment_type', $adjustment->adjustment_type) === 'loss')>
                            Stock Loss
                        </option>

                        <option value="theft" @selected(old('adjustment_type', $adjustment->adjustment_type) === 'theft')>
                            Theft
                        </option>

                        <option value="correction" @selected(old('adjustment_type', $adjustment->adjustment_type) === 'correction')>
                            Stock Correction
                        </option>

                        <option value="stock_gain" @selected(old('adjustment_type', $adjustment->adjustment_type) === 'stock_gain')>
                            Stock Gain
                        </option>

                        <option value="other" @selected(old('adjustment_type', $adjustment->adjustment_type) === 'other')>
                            Other
                        </option>

                    </select>

                    @error('adjustment_type')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Reason --}}
                <div>
                    <label for="reason" class="mb-2 block text-sm font-medium text-slate-700">
                        Reason <span class="text-red-500">*</span>
                    </label>

                    <input type="text"
                           name="reason"
                           id="reason"
                           value="{{ old('reason', $adjustment->reason) }}"
                           maxlength="100"
                           required
                           placeholder="Enter adjustment reason"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">

                    @error('reason')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Adjustment Date --}}
                <div>
                    <label for="adjusted_at" class="mb-2 block text-sm font-medium text-slate-700">
                        Adjustment Date <span class="text-red-500">*</span>
                    </label>

                    <input type="datetime-local"
                           name="adjusted_at"
                           id="adjusted_at"
                           value="{{ old('adjusted_at', $adjustment->adjusted_at?->format('Y-m-d\TH:i')) }}"
                           required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">

                    @error('adjusted_at')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Description --}}
                <div class="md:col-span-2 lg:col-span-3">
                    <label for="description" class="mb-2 block text-sm font-medium text-slate-700">
                        Description
                    </label>

                    <textarea name="description"
                              id="description"
                              rows="3"
                              placeholder="Explain why the adjustment is required..."
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('description', $adjustment->description) }}</textarea>

                    @error('description')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        {{-- Adjustment Items --}}
        <div class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="flex flex-col gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">
                        Inventory Adjustment Items
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Update the medicine batches and their physically counted quantities.
                    </p>
                </div>

                <button type="button"
                        id="addItemButton"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Add Batch
                </button>
            </div>

            <div id="adjustmentItems" class="space-y-5 p-5">

                @php
                    $oldItems = old('items');

                    if (!is_array($oldItems)) {
                        $oldItems = $adjustment->items->map(function ($item) {
                            return [
                                'medicine_id' => $item->medicine_id,
                                'inventory_batch_id' => $item->inventory_batch_id,
                                'counted_quantity' => $item->counted_quantity,
                                'reason' => $item->reason,
                                'notes' => $item->notes,
                            ];
                        })->toArray();
                    }

                    if (empty($oldItems)) {
                        $oldItems = [
                            [
                                'medicine_id' => '',
                                'inventory_batch_id' => '',
                                'counted_quantity' => '',
                                'reason' => '',
                                'notes' => '',
                            ]
                        ];
                    }
                @endphp

                @foreach($oldItems as $index => $item)

                    <div class="adjustment-item rounded-xl border border-slate-200 bg-slate-50/50 p-4">

                        <div class="mb-4 flex items-center justify-between">
                            <h3 class="item-heading text-sm font-semibold text-slate-800">
                                Adjustment Item {{ $loop->iteration }}
                            </h3>

                            <button type="button"
                                    class="remove-item inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50">
                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                                Remove
                            </button>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">

                            {{-- Medicine --}}
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Medicine <span class="text-red-500">*</span>
                                </label>

                                <select name="items[{{ $index }}][medicine_id]"
                                        class="medicine-select w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]"
                                        required>

                                    <option value="">Select medicine</option>

                                    @foreach($medicines as $medicine)
                                        <option value="{{ $medicine->id }}"
                                            @selected(($item['medicine_id'] ?? '') == $medicine->id)>
                                            {{ $medicine->name }}
                                            @if($medicine->strength)
                                                - {{ $medicine->strength }}
                                            @endif
                                            ({{ $medicine->code }})
                                        </option>
                                    @endforeach

                                </select>
                            </div>

                            {{-- Inventory Batch --}}
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Inventory Batch <span class="text-red-500">*</span>
                                </label>

                                <select name="items[{{ $index }}][inventory_batch_id]"
                                        class="batch-select w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]"
                                        data-selected="{{ $item['inventory_batch_id'] ?? '' }}"
                                        required>

                                    <option value="">Select batch</option>

                                    @foreach($batches as $batch)
                                        <option value="{{ $batch->id }}"
                                                data-medicine="{{ $batch->medicine_id }}"
                                                data-quantity="{{ $batch->available_quantity }}"
                                                data-expiry="{{ $batch->expiry_date?->format('d M Y') }}"
                                            @selected(($item['inventory_batch_id'] ?? '') == $batch->id)>

                                            {{ $batch->medicine?->name }}
                                            - {{ $batch->batch_number }}
                                            (Available: {{ number_format((float) $batch->available_quantity, 3) }})

                                        </option>
                                    @endforeach

                                </select>
                            </div>

                            {{-- Counted Quantity --}}
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Counted Quantity <span class="text-red-500">*</span>
                                </label>

                                <input type="number"
                                       name="items[{{ $index }}][counted_quantity]"
                                       min="0"
                                       step="0.001"
                                       value="{{ $item['counted_quantity'] ?? '' }}"
                                       required
                                       placeholder="Enter physical quantity"
                                       class="counted-quantity w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                            </div>

                            {{-- Item Reason --}}
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Item Reason
                                </label>

                                <input type="text"
                                       name="items[{{ $index }}][reason]"
                                       value="{{ $item['reason'] ?? '' }}"
                                       maxlength="100"
                                       placeholder="Reason for this batch difference"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                            </div>

                            {{-- Item Notes --}}
                            <div class="md:col-span-2">
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Item Notes
                                </label>

                                <textarea name="items[{{ $index }}][notes]"
                                          rows="2"
                                          placeholder="Optional details about this batch..."
                                          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ $item['notes'] ?? '' }}</textarea>
                            </div>

                        </div>

                        {{-- Batch Information --}}
                        <div class="mt-4 grid grid-cols-1 gap-3 rounded-lg border border-slate-200 bg-white p-3 sm:grid-cols-3">

                            <div>
                                <p class="text-xs text-slate-500">System Quantity</p>
                                <p class="system-quantity mt-1 text-base font-semibold text-slate-800">
                                    Select a batch
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-slate-500">Counted Quantity</p>
                                <p class="counted-summary mt-1 text-base font-semibold text-slate-800">
                                    —
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-slate-500">Difference</p>
                                <p class="difference-summary mt-1 text-base font-semibold text-slate-800">
                                    —
                                </p>
                            </div>

                        </div>

                    </div>

                @endforeach

            </div>

            {{-- Overall Summary --}}
            <div class="border-t border-slate-200 bg-slate-50 p-5">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

                    <div>
                        <p class="text-xs font-medium text-slate-500">Total Batches</p>
                        <p id="totalBatches" class="mt-1 text-xl font-bold text-slate-800">0</p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-slate-500">Stock Increase</p>
                        <p id="totalIncrease" class="mt-1 text-xl font-bold text-green-700">0.000</p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-slate-500">Stock Decrease</p>
                        <p id="totalDecrease" class="mt-1 text-xl font-bold text-red-600">0.000</p>
                    </div>

                </div>

                <p class="mt-4 text-xs text-slate-400">
                    The system quantity is checked against the selected batch.
                    The final stock change is applied only after approval.
                </p>

            </div>

        </div>

        {{-- Form Actions --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">

            <a href="{{ route('stock-adjustments.show', $adjustment) }}"
               class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-6 py-3 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="save" class="h-4 w-4"></i>
                Update Adjustment Draft
            </button>

        </div>

    </form>

</div>

{{-- Medicine Options Template --}}
<template id="medicineOptionsTemplate">
    <option value="">Select medicine</option>

    @foreach($medicines as $medicine)
        <option value="{{ $medicine->id }}">
            {{ $medicine->name }}
            @if($medicine->strength)
                - {{ $medicine->strength }}
            @endif
            ({{ $medicine->code }})
        </option>
    @endforeach
</template>

{{-- Batch Options Template --}}
<template id="batchOptionsTemplate">
    <option value="">Select batch</option>

    @foreach($batches as $batch)
        <option value="{{ $batch->id }}"
                data-medicine="{{ $batch->medicine_id }}"
                data-quantity="{{ $batch->available_quantity }}"
                data-expiry="{{ $batch->expiry_date?->format('d M Y') }}">
            {{ $batch->medicine?->name }}
            - {{ $batch->batch_number }}
            (Available: {{ number_format((float) $batch->available_quantity, 3) }})
        </option>
    @endforeach
</template>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const container = document.getElementById('adjustmentItems');
    const addButton = document.getElementById('addItemButton');
    const medicineTemplate = document.getElementById('medicineOptionsTemplate');
    const batchTemplate = document.getElementById('batchOptionsTemplate');

    let itemIndex = Math.max(
        0,
        ...Array.from(container.querySelectorAll('[name]'))
            .map(input => {
                const match = input.name.match(/^items\[(\d+)\]/);
                return match ? Number(match[1]) + 1 : 0;
            })
    );

    function formatQuantity(value) {
        return Number(value || 0).toFixed(3);
    }

    function updateItemNumbers() {
        const items = container.querySelectorAll('.adjustment-item');

        items.forEach((item, index) => {
            item.querySelector('.item-heading').textContent =
                'Adjustment Item ' + (index + 1);

            const removeButton = item.querySelector('.remove-item');

            if (items.length > 1) {
                removeButton.classList.remove('hidden');
                removeButton.classList.add('inline-flex');
            } else {
                removeButton.classList.add('hidden');
                removeButton.classList.remove('inline-flex');
            }
        });

        document.getElementById('totalBatches').textContent = items.length;
    }

    function updateBatchInformation(item) {

        const batchSelect = item.querySelector('.batch-select');
        const selected = batchSelect.options[batchSelect.selectedIndex];

        const systemDisplay = item.querySelector('.system-quantity');
        const countedDisplay = item.querySelector('.counted-summary');
        const differenceDisplay = item.querySelector('.difference-summary');

        if (!selected || !selected.value) {
            systemDisplay.textContent = 'Select a batch';
            countedDisplay.textContent = '—';
            differenceDisplay.textContent = '—';

            differenceDisplay.className =
                'difference-summary mt-1 text-base font-semibold text-slate-800';

            return null;
        }

        const systemQuantity = Number(selected.dataset.quantity || 0);
        const countedInput = item.querySelector('.counted-quantity');

        const countedQuantity = countedInput.value === ''
            ? null
            : Number(countedInput.value);

        systemDisplay.textContent = formatQuantity(systemQuantity);

        if (countedQuantity === null || !Number.isFinite(countedQuantity)) {

            countedDisplay.textContent = '—';
            differenceDisplay.textContent = '—';

            differenceDisplay.className =
                'difference-summary mt-1 text-base font-semibold text-slate-800';

            return null;
        }

        const difference = countedQuantity - systemQuantity;

        countedDisplay.textContent = formatQuantity(countedQuantity);

        if (difference > 0) {

            differenceDisplay.textContent = '+' + formatQuantity(difference);

            differenceDisplay.className =
                'difference-summary mt-1 text-base font-semibold text-green-700';

        } else if (difference < 0) {

            differenceDisplay.textContent = formatQuantity(difference);

            differenceDisplay.className =
                'difference-summary mt-1 text-base font-semibold text-red-600';

        } else {

            differenceDisplay.textContent = '0.000';

            differenceDisplay.className =
                'difference-summary mt-1 text-base font-semibold text-slate-600';
        }

        return difference;
    }

    function calculateTotals() {

        let increase = 0;
        let decrease = 0;

        container.querySelectorAll('.adjustment-item').forEach(item => {

            const difference = updateBatchInformation(item);

            if (difference === null) {
                return;
            }

            if (difference > 0) {
                increase += difference;
            } else if (difference < 0) {
                decrease += Math.abs(difference);
            }

        });

        document.getElementById('totalIncrease').textContent =
            formatQuantity(increase);

        document.getElementById('totalDecrease').textContent =
            formatQuantity(decrease);
    }

    function filterBatches(item) {

        const medicineSelect = item.querySelector('.medicine-select');
        const batchSelect = item.querySelector('.batch-select');

        const medicineId = medicineSelect.value;
        const previousBatch = batchSelect.value;

        Array.from(batchSelect.options).forEach(option => {

            if (!option.value) {
                option.hidden = false;
                return;
            }

            option.hidden = medicineId !== '' &&
                option.dataset.medicine !== medicineId;

        });

        if (previousBatch) {

            const previousOption = Array.from(batchSelect.options)
                .find(option => option.value === previousBatch);

            if (!previousOption || previousOption.hidden) {
                batchSelect.value = '';
            }
        }

        calculateTotals();
    }

    function addItem() {

        const index = itemIndex++;

        const wrapper = document.createElement('div');

        wrapper.className =
            'adjustment-item rounded-xl border border-slate-200 bg-slate-50/50 p-4';

        wrapper.innerHTML = `
            <div class="mb-4 flex items-center justify-between">
                <h3 class="item-heading text-sm font-semibold text-slate-800">
                    Adjustment Item
                </h3>

                <button type="button"
                        class="remove-item inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50">
                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                    Remove
                </button>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Medicine <span class="text-red-500">*</span>
                    </label>

                    <select name="items[${index}][medicine_id]"
                            class="medicine-select w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]"
                            required>
                        ${medicineTemplate.innerHTML}
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Inventory Batch <span class="text-red-500">*</span>
                    </label>

                    <select name="items[${index}][inventory_batch_id]"
                            class="batch-select w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]"
                            required>
                        ${batchTemplate.innerHTML}
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Counted Quantity <span class="text-red-500">*</span>
                    </label>

                    <input type="number"
                           name="items[${index}][counted_quantity]"
                           min="0"
                           step="0.001"
                           required
                           placeholder="Enter physical quantity"
                           class="counted-quantity w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Item Reason
                    </label>

                    <input type="text"
                           name="items[${index}][reason]"
                           maxlength="100"
                           placeholder="Reason for this batch difference"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div class="md:col-span-2">
                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Item Notes
                    </label>

                    <textarea name="items[${index}][notes]"
                              rows="2"
                              placeholder="Optional details about this batch..."
                              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]"></textarea>
                </div>

            </div>

            <div class="mt-4 grid grid-cols-1 gap-3 rounded-lg border border-slate-200 bg-white p-3 sm:grid-cols-3">

                <div>
                    <p class="text-xs text-slate-500">System Quantity</p>
                    <p class="system-quantity mt-1 text-base font-semibold text-slate-800">
                        Select a batch
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-500">Counted Quantity</p>
                    <p class="counted-summary mt-1 text-base font-semibold text-slate-800">—</p>
                </div>

                <div>
                    <p class="text-xs text-slate-500">Difference</p>
                    <p class="difference-summary mt-1 text-base font-semibold text-slate-800">—</p>
                </div>

            </div>
        `;

        container.appendChild(wrapper);

        updateItemNumbers();
        calculateTotals();

        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    addButton.addEventListener('click', addItem);

    container.addEventListener('change', function (event) {

        const item = event.target.closest('.adjustment-item');

        if (!item) {
            return;
        }

        if (event.target.classList.contains('medicine-select')) {
            filterBatches(item);
        } else if (event.target.classList.contains('batch-select')) {
            calculateTotals();
        }
    });

    container.addEventListener('input', function (event) {

        if (event.target.classList.contains('counted-quantity')) {
            calculateTotals();
        }
    });

    container.addEventListener('click', function (event) {

        const removeButton = event.target.closest('.remove-item');

        if (!removeButton) {
            return;
        }

        if (container.querySelectorAll('.adjustment-item').length > 1) {

            removeButton.closest('.adjustment-item').remove();

            updateItemNumbers();
            calculateTotals();
        }
    });

    // Initialize existing batch selections.
    container.querySelectorAll('.adjustment-item').forEach(item => {

        const medicineSelect = item.querySelector('.medicine-select');
        const batchSelect = item.querySelector('.batch-select');

        const selectedBatch = batchSelect.dataset.selected;

        if (medicineSelect.value) {
            filterBatches(item);
        }

        if (selectedBatch) {
            batchSelect.value = selectedBatch;
        }

        updateBatchInformation(item);
    });

    updateItemNumbers();
    calculateTotals();

});
</script>

@endsection
