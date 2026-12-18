@extends('layouts.app')

@section('title', 'Edit Supplier Return')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Edit Supplier Return</h1>
            <p class="mt-1 text-sm text-slate-500">
                Update the draft return, its supplier details and inventory batch quantities.
            </p>
            <p class="mt-2 text-sm font-semibold text-[#1034A6]">
                {{ $supplierReturn->return_number }}
            </p>
        </div>

        <a href="{{ route('supplier-returns.show', $supplierReturn) }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Return
        </a>
    </div>

    {{-- Status Notice --}}
    @if($supplierReturn->status !== 'draft')
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
            This return is no longer a draft and cannot be edited.
        </div>
    @endif

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <div class="mb-2 flex items-center gap-2 font-semibold">
                <i data-lucide="alert-circle" class="h-5 w-5"></i>
                Please correct the following errors.
            </div>
            <ul class="list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Inventory Notice --}}
    <div class="flex items-start gap-3 rounded-lg border border-blue-200 bg-blue-50 p-4">
        <i data-lucide="info" class="mt-0.5 h-5 w-5 shrink-0 text-[#1034A6]"></i>
        <div class="text-sm text-blue-900">
            <p class="font-semibold">Inventory processing notice</p>
            <p class="mt-1 text-blue-800">
                Editing this draft does not change inventory. Stock is deducted only after an approved return is processed.
            </p>
        </div>
    </div>

    <form method="POST"
          action="{{ route('supplier-returns.update', $supplierReturn) }}"
          id="supplierReturnForm">

        @csrf
        @method('PUT')

        {{-- Return Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Return Information</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Update the supplier and general return details.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2 xl:grid-cols-3">

                <div>
                    <label for="supplier_id" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Supplier <span class="text-red-500">*</span>
                    </label>
                    <select name="supplier_id" id="supplier_id" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                        <option value="">Select Supplier</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}"
                                @selected((string) old('supplier_id', $supplierReturn->supplier_id) === (string) $supplier->id)>
                                {{ $supplier->name }} ({{ $supplier->code }})
                            </option>
                        @endforeach
                    </select>
                    @error('supplier_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="return_date" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Return Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="return_date" id="return_date"
                           value="{{ old('return_date', $supplierReturn->return_date?->format('Y-m-d')) }}"
                           required
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                    @error('return_date')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="return_reason" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Overall Return Reason <span class="text-red-500">*</span>
                    </label>
                    <select name="return_reason" id="return_reason" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                        <option value="">Select Reason</option>
                        @foreach([
                            'expired' => 'Expired Medicines',
                            'near_expiry' => 'Near Expiry',
                            'damaged' => 'Damaged Goods',
                            'defective' => 'Defective Products',
                            'incorrect_supply' => 'Incorrect Supply',
                            'excess_stock' => 'Excess Stock',
                            'quality_issue' => 'Quality Issue',
                            'packaging_issue' => 'Packaging Issue',
                            'recall' => 'Product Recall',
                            'other' => 'Other',
                        ] as $value => $label)
                            <option value="{{ $value }}"
                                @selected(old('return_reason', $supplierReturn->return_reason) === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @error('return_reason')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="supplier_reference" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Supplier Reference
                    </label>
                    <input type="text" name="supplier_reference" id="supplier_reference"
                           value="{{ old('supplier_reference', $supplierReturn->supplier_reference) }}"
                           maxlength="100"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div>
                    <label for="supplier_authorisation_number" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Supplier Authorisation Number
                    </label>
                    <input type="text" name="supplier_authorisation_number"
                           id="supplier_authorisation_number"
                           value="{{ old('supplier_authorisation_number', $supplierReturn->supplier_authorisation_number) }}"
                           maxlength="100"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div>
                    <label for="delivery_method" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Delivery Method
                    </label>
                    <select name="delivery_method" id="delivery_method"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                        <option value="">Select Delivery Method</option>
                        @foreach([
                            'supplier_collection' => 'Supplier Collection',
                            'pharmacy_delivery' => 'Pharmacy Delivery',
                            'courier' => 'Courier',
                            'other' => 'Other',
                        ] as $value => $label)
                            <option value="{{ $value }}"
                                @selected(old('delivery_method', $supplierReturn->delivery_method) === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="delivery_reference" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Delivery Reference
                    </label>
                    <input type="text" name="delivery_reference" id="delivery_reference"
                           value="{{ old('delivery_reference', $supplierReturn->delivery_reference) }}"
                           maxlength="100"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div>
                    <label for="expected_collection_date" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Expected Collection Date
                    </label>
                    <input type="date" name="expected_collection_date"
                           id="expected_collection_date"
                           value="{{ old('expected_collection_date', $supplierReturn->expected_collection_date?->format('Y-m-d')) }}"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div class="md:col-span-2 xl:col-span-3">
                    <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Return Description
                    </label>
                    <textarea name="description" id="description" rows="3"
                              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">{{ old('description', $supplierReturn->description) }}</textarea>
                </div>

            </div>
        </div>

        {{-- Return Items --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="flex flex-col gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Return Items</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Review and update the inventory batches and quantities being returned.
                    </p>
                </div>

                <button type="button" id="addItemButton"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Add Item
                </button>
            </div>

            <div class="border-b border-slate-200 bg-amber-50 px-5 py-3">
                <p class="flex items-start gap-2 text-xs text-amber-800">
                    <i data-lucide="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0"></i>
                    Return quantities must not exceed the current unreserved available quantity of each batch.
                </p>
            </div>

            <div id="emptyItemsMessage" class="hidden px-5 py-12 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                    <i data-lucide="package-plus" class="h-6 w-6 text-slate-400"></i>
                </div>
                <h3 class="mt-3 text-sm font-semibold text-slate-800">No Return Items Added</h3>
                <p class="mt-1 text-sm text-slate-500">
                    Add at least one inventory batch to this return.
                </p>
            </div>

            <div id="itemsContainer" class="space-y-4 p-5"></div>

            {{-- Totals --}}
            <div class="border-t border-slate-200 bg-slate-50 p-5">
                <div class="ml-auto max-w-sm space-y-3">
                    <div class="flex items-center justify-between text-sm text-slate-600">
                        <span>Total Return Quantity</span>
                        <span id="totalQuantity" class="font-semibold tabular-nums text-slate-800">0.000</span>
                    </div>
                    <div class="flex items-center justify-between border-t border-slate-200 pt-3">
                        <span class="text-sm font-semibold text-slate-700">Estimated Return Value</span>
                        <span id="totalValue" class="text-xl font-bold tabular-nums text-[#1034A6]">KES 0.00</span>
                    </div>
                    <p class="text-xs text-slate-400">
                        Based on the recorded purchase cost of each inventory batch.
                    </p>
                </div>
            </div>
        </div>

        {{-- Notes --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Additional Notes</h2>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">
                <div>
                    <label for="notes" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Return Notes
                    </label>
                    <textarea name="notes" id="notes" rows="3"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">{{ old('notes', $supplierReturn->notes) }}</textarea>
                </div>

                <div>
                    <label for="internal_notes" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Internal Notes
                    </label>
                    <textarea name="internal_notes" id="internal_notes" rows="3"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">{{ old('internal_notes', $supplierReturn->internal_notes) }}</textarea>
                </div>
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
            <a href="{{ route('supplier-returns.show', $supplierReturn) }}"
               class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit" id="saveReturnButton"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="save" class="h-4 w-4"></i>
                Update Return Draft
            </button>
        </div>

    </form>
</div>

@php
    $batchOptions = $batches->map(function ($batch) {
        $available = max(
            0,
            (float) $batch->available_quantity - (float) $batch->reserved_quantity
        );

        return [
            'id' => $batch->id,
            'supplier_id' => $batch->supplier_id,
            'medicine_id' => $batch->medicine_id,
            'medicine_code' => $batch->medicine?->medicine_code,
            'medicine_name' => $batch->medicine?->name,
            'strength' => $batch->medicine?->strength,
            'batch_number' => $batch->batch_number,
            'expiry_date' => $batch->expiry_date?->format('Y-m-d'),
            'expiry_label' => $batch->expiry_date?->format('d M Y'),
            'available_quantity' => $available,
            'unit' => $batch->medicine?->base_unit,
            'unit_cost' => (float) $batch->purchase_price,
        ];
    })->values()->all();

    $existingItems = $supplierReturn->items->map(function ($item) {
        return [
            'medicine_id' => $item->medicine_id,
            'inventory_batch_id' => $item->inventory_batch_id,
            'quantity' => (float) $item->quantity,
            'unit' => $item->unit,
            'return_reason' => $item->return_reason,
            'item_condition' => $item->item_condition,
            'description' => $item->description,
            'notes' => $item->notes,
        ];
    })->values()->all();
@endphp

<script>
document.addEventListener('DOMContentLoaded', function () {
    const batches = @json($batchOptions);
    const existingItems = @json(old('items', $existingItems));

    const supplierSelect = document.getElementById('supplier_id');
    const itemsContainer = document.getElementById('itemsContainer');
    const emptyMessage = document.getElementById('emptyItemsMessage');

    let rowIndex = 0;

    const money = value => new Intl.NumberFormat('en-KE', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(Number(value) || 0);

    const quantity = value => new Intl.NumberFormat('en-KE', {
        minimumFractionDigits: 3,
        maximumFractionDigits: 3
    }).format(Number(value) || 0);

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (character) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[character];
        });
    }

    function availableBatches() {
        if (!supplierSelect.value) {
            return [];
        }

        return batches.filter(batch =>
            String(batch.supplier_id) === String(supplierSelect.value)
        );
    }

    function batchOptionsHtml(selectedId = '') {
        let html = '<option value="">Select Inventory Batch</option>';

        availableBatches().forEach(batch => {
            const selected = String(batch.id) === String(selectedId) ? 'selected' : '';

            html += `
                <option value="${batch.id}" ${selected}>
                    ${escapeHtml(batch.medicine_name)}
                    ${batch.strength ? ' - ' + escapeHtml(batch.strength) : ''}
                    | Batch: ${escapeHtml(batch.batch_number)}
                    | Available: ${quantity(batch.available_quantity)}
                    | Expiry: ${escapeHtml(batch.expiry_label || 'N/A')}
                </option>
            `;
        });

        return html;
    }

    function addItem(item = {}) {
        const index = rowIndex++;
        const wrapper = document.createElement('div');

        wrapper.className = 'rounded-xl border border-slate-200 bg-white p-4';
        wrapper.dataset.index = index;

        wrapper.innerHTML = `
            <div class="mb-4 flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-slate-800">
                        Return Item <span class="item-number">${index + 1}</span>
                    </h3>
                    <p class="mt-1 text-xs text-slate-500">
                        Select the batch and enter the quantity to return.
                    </p>
                </div>

                <button type="button"
                        class="remove-item inline-flex h-9 w-9 items-center justify-center rounded-lg border border-red-200 text-red-600 transition hover:bg-red-50"
                        title="Remove Item">
                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                </button>
            </div>

            <input type="hidden"
                   name="items[${index}][medicine_id]"
                   class="item-medicine-id"
                   value="${escapeHtml(item.medicine_id ?? '')}">

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">

                <div class="lg:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Inventory Batch <span class="text-red-500">*</span>
                    </label>
                    <select name="items[${index}][inventory_batch_id]"
                            class="batch-select w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10"
                            required>
                        ${batchOptionsHtml(item.inventory_batch_id || '')}
                    </select>
                </div>

                <div class="rounded-lg bg-slate-50 p-3 lg:col-span-2">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Selected Batch Details
                    </p>
                    <div class="mt-2 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                        <div>
                            <p class="text-xs text-slate-400">Medicine</p>
                            <p class="medicine-name mt-1 font-medium text-slate-700">Not selected</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-400">Batch Number</p>
                            <p class="batch-number mt-1 font-medium text-slate-700">—</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-400">Expiry Date</p>
                            <p class="expiry-date mt-1 font-medium text-slate-700">—</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-400">Available to Return</p>
                            <p class="available-quantity mt-1 font-semibold text-[#1034A6]">0.000</p>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Return Quantity <span class="text-red-500">*</span>
                    </label>
                    <input type="number"
                           name="items[${index}][quantity]"
                           class="item-quantity w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10"
                           min="0.001" step="0.001"
                           value="${escapeHtml(item.quantity ?? '')}"
                           placeholder="0.000" required>
                    <p class="quantity-error mt-1 hidden text-xs text-red-600"></p>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">Unit</label>
                    <input type="text"
                           name="items[${index}][unit]"
                           class="item-unit w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-slate-700"
                           value="${escapeHtml(item.unit ?? '')}"
                           maxlength="50" readonly>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Item Return Reason <span class="text-red-500">*</span>
                    </label>
                    <select name="items[${index}][return_reason]"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10"
                            required>
                        <option value="">Select Reason</option>
                        ${[
                            ['expired', 'Expired'],
                            ['near_expiry', 'Near Expiry'],
                            ['damaged', 'Damaged'],
                            ['defective', 'Defective'],
                            ['incorrect_supply', 'Incorrect Supply'],
                            ['excess_stock', 'Excess Stock'],
                            ['quality_issue', 'Quality Issue'],
                            ['packaging_issue', 'Packaging Issue'],
                            ['recall', 'Product Recall'],
                            ['other', 'Other']
                        ].map(([value, label]) =>
                            `<option value="${value}" ${item.return_reason === value ? 'selected' : ''}>${label}</option>`
                        ).join('')}
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Item Condition
                    </label>
                    <select name="items[${index}][item_condition]"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                        <option value="">Select Condition</option>
                        ${[
                            ['expired', 'Expired'],
                            ['damaged', 'Damaged'],
                            ['sealed', 'Sealed / Unopened'],
                            ['opened', 'Opened'],
                            ['defective', 'Defective'],
                            ['other', 'Other']
                        ].map(([value, label]) =>
                            `<option value="${value}" ${item.item_condition === value ? 'selected' : ''}>${label}</option>`
                        ).join('')}
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Item Description
                    </label>
                    <input type="text"
                           name="items[${index}][description]"
                           value="${escapeHtml(item.description ?? '')}"
                           maxlength="255"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div class="lg:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Item Notes
                    </label>
                    <textarea name="items[${index}][notes]" rows="2"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">${escapeHtml(item.notes ?? '')}</textarea>
                </div>
            </div>

            <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3">
                <span class="text-sm text-slate-500">Estimated Item Value</span>
                <span class="item-total text-base font-bold tabular-nums text-slate-800">KES 0.00</span>
            </div>
        `;

        itemsContainer.appendChild(wrapper);

        wrapper.querySelector('.remove-item').addEventListener('click', function () {
            wrapper.remove();
            updateTotals();
            updateItemNumbers();
            updateEmptyMessage();
        });

        wrapper.querySelector('.batch-select').addEventListener('change', function () {
            updateBatchDetails(wrapper);
        });

        wrapper.querySelector('.item-quantity').addEventListener('input', function () {
            updateItemTotal(wrapper);
            updateTotals();
            validateQuantity(wrapper);
        });

        updateBatchDetails(wrapper);
        updateEmptyMessage();

        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    function updateBatchDetails(wrapper) {
        const selectedId = wrapper.querySelector('.batch-select').value;
        const batch = batches.find(item => String(item.id) === String(selectedId));

        const medicineId = wrapper.querySelector('.item-medicine-id');
        const name = wrapper.querySelector('.medicine-name');
        const batchNumber = wrapper.querySelector('.batch-number');
        const expiry = wrapper.querySelector('.expiry-date');
        const available = wrapper.querySelector('.available-quantity');
        const unit = wrapper.querySelector('.item-unit');
        const quantityInput = wrapper.querySelector('.item-quantity');

        if (!batch) {
            medicineId.value = '';
            name.textContent = 'Not selected';
            batchNumber.textContent = '—';
            expiry.textContent = '—';
            available.textContent = '0.000';
            unit.value = '';
            quantityInput.removeAttribute('max');
            quantityInput.dataset.unitCost = '0';

            updateItemTotal(wrapper);
            updateTotals();
            return;
        }

        medicineId.value = batch.medicine_id;
        name.textContent = `${batch.medicine_name || ''} ${batch.strength || ''}`.trim();
        batchNumber.textContent = batch.batch_number || '—';
        expiry.textContent = batch.expiry_label || '—';
        available.textContent = quantity(batch.available_quantity);
        unit.value = batch.unit || '';
        quantityInput.max = batch.available_quantity;
        quantityInput.dataset.unitCost = batch.unit_cost;

        updateItemTotal(wrapper);
        updateTotals();
        validateQuantity(wrapper);
    }

    function updateItemTotal(wrapper) {
        const input = wrapper.querySelector('.item-quantity');
        const qty = Number(input.value) || 0;
        const cost = Number(input.dataset.unitCost) || 0;

        wrapper.querySelector('.item-total').textContent = `KES ${money(qty * cost)}`;
    }

    function validateQuantity(wrapper) {
        const input = wrapper.querySelector('.item-quantity');
        const error = wrapper.querySelector('.quantity-error');
        const batchSelect = wrapper.querySelector('.batch-select');
        const batch = batches.find(item => String(item.id) === String(batchSelect.value));
        const qty = Number(input.value);

        error.classList.add('hidden');
        error.textContent = '';
        input.classList.remove('border-red-400');

        if (!input.value || !batch) {
            return false;
        }

        if (qty <= 0) {
            error.textContent = 'Enter a quantity greater than zero.';
        } else if (qty > Number(batch.available_quantity)) {
            error.textContent = `Maximum currently available quantity is ${quantity(batch.available_quantity)}.`;
        } else {
            return true;
        }

        error.classList.remove('hidden');
        input.classList.add('border-red-400');
        return false;
    }

    function updateTotals() {
        let totalQuantity = 0;
        let totalValue = 0;

        itemsContainer.querySelectorAll('[data-index]').forEach(wrapper => {
            const input = wrapper.querySelector('.item-quantity');
            const qty = Number(input.value) || 0;
            const cost = Number(input.dataset.unitCost) || 0;

            totalQuantity += qty;
            totalValue += qty * cost;
        });

        document.getElementById('totalQuantity').textContent = quantity(totalQuantity);
        document.getElementById('totalValue').textContent = `KES ${money(totalValue)}`;
    }

    function updateItemNumbers() {
        itemsContainer.querySelectorAll('[data-index]').forEach((wrapper, index) => {
            wrapper.querySelector('.item-number').textContent = index + 1;
        });
    }

    function updateEmptyMessage() {
        emptyMessage.classList.toggle(
            'hidden',
            itemsContainer.querySelectorAll('[data-index]').length > 0
        );
    }

    supplierSelect.addEventListener('change', function () {
        const confirmed = confirm(
            'Changing the supplier will remove all currently selected return items. Continue?'
        );

        if (!confirmed) {
            return;
        }

        itemsContainer.innerHTML = '';
        rowIndex = 0;
        updateTotals();
        updateEmptyMessage();
    });

    document.getElementById('addItemButton').addEventListener('click', function () {
        if (!supplierSelect.value) {
            alert('Please select a supplier first.');
            supplierSelect.focus();
            return;
        }

        addItem();
    });

    document.getElementById('supplierReturnForm').addEventListener('submit', function (event) {
        const rows = itemsContainer.querySelectorAll('[data-index]');

        if (!supplierSelect.value) {
            event.preventDefault();
            alert('Please select a supplier.');
            supplierSelect.focus();
            return;
        }

        if (rows.length === 0) {
            event.preventDefault();
            alert('Please add at least one return item.');
            return;
        }

        let valid = true;

        rows.forEach(wrapper => {
            if (!wrapper.querySelector('.batch-select').value ||
                !wrapper.querySelector('.item-medicine-id').value ||
                !validateQuantity(wrapper)) {
                valid = false;
            }
        });

        if (!valid) {
            event.preventDefault();
            alert('Please correct the selected batches and quantities before updating.');
        }
    });

    // Restore old submitted values after validation errors,
    // otherwise load the saved draft items.
    if (Array.isArray(existingItems) && existingItems.length > 0) {
        existingItems.forEach(item => addItem(item));
    } else {
        addItem();
    }

    updateTotals();
    updateEmptyMessage();

    if (window.lucide) {
        window.lucide.createIcons();
    }
});
</script>
@endsection
