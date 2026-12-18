@extends('layouts.app')

@section('title', 'Edit Stock Receipt')

@section('content')

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Edit Stock Receipt</h1>
            <p class="mt-1 text-sm text-slate-500">
                Update draft receipt {{ $stockReceipt->receipt_number }} before confirming inventory.
            </p>
        </div>

        <a href="{{ route('stock-receipts.show', $stockReceipt) }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Receipt
        </a>
    </div>

    {{-- Status Notice --}}
    <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        <div class="flex items-center gap-2">
            <i data-lucide="alert-circle" class="h-5 w-5"></i>
            <span>
                Draft receipt. Changes made here will not update inventory until the receipt is confirmed.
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
          action="{{ route('stock-receipts.update', $stockReceipt) }}"
          id="stockReceiptForm">

        @csrf
        @method('PUT')

        {{-- Supplier and Delivery Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">
                    Supplier & Delivery Information
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Update the supplier and delivery documentation.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2 lg:grid-cols-3">

                {{-- Receipt Number --}}
                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Receipt Number
                    </label>

                    <input type="text"
                           value="{{ $stockReceipt->receipt_number }}"
                           readonly
                           class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-semibold text-slate-600">
                </div>

                {{-- Supplier --}}
                <div>
                    <label for="supplier_id" class="mb-2 block text-sm font-medium text-slate-700">
                        Supplier
                    </label>

                    <select name="supplier_id"
                            id="supplier_id"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">

                        <option value="">Select supplier (optional)</option>

                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}"
                                @selected(old('supplier_id', $stockReceipt->supplier_id) == $supplier->id)>
                                {{ $supplier->name }} ({{ $supplier->code }})
                            </option>
                        @endforeach

                    </select>

                    @error('supplier_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Supplier Invoice --}}
                <div>
                    <label for="supplier_invoice_number" class="mb-2 block text-sm font-medium text-slate-700">
                        Supplier Invoice Number
                    </label>

                    <input type="text"
                           name="supplier_invoice_number"
                           id="supplier_invoice_number"
                           value="{{ old('supplier_invoice_number', $stockReceipt->supplier_invoice_number) }}"
                           placeholder="e.g. INV-2026-001"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">

                    @error('supplier_invoice_number')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Purchase Order --}}
                <div>
                    <label for="purchase_order_number" class="mb-2 block text-sm font-medium text-slate-700">
                        Purchase Order Number
                    </label>

                    <input type="text"
                           name="purchase_order_number"
                           id="purchase_order_number"
                           value="{{ old('purchase_order_number', $stockReceipt->purchase_order_number) }}"
                           placeholder="e.g. PO-2026-001"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">

                    @error('purchase_order_number')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Delivery Note --}}
                <div>
                    <label for="delivery_note_number" class="mb-2 block text-sm font-medium text-slate-700">
                        Delivery Note Number
                    </label>

                    <input type="text"
                           name="delivery_note_number"
                           id="delivery_note_number"
                           value="{{ old('delivery_note_number', $stockReceipt->delivery_note_number) }}"
                           placeholder="e.g. DN-2026-001"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">

                    @error('delivery_note_number')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Received Date --}}
                <div>
                    <label for="received_at" class="mb-2 block text-sm font-medium text-slate-700">
                        Date & Time Received <span class="text-red-500">*</span>
                    </label>

                    <input type="datetime-local"
                           name="received_at"
                           id="received_at"
                           value="{{ old('received_at', $stockReceipt->received_at?->format('Y-m-d\TH:i')) }}"
                           required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">

                    @error('received_at')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Notes --}}
                <div class="md:col-span-2 lg:col-span-3">
                    <label for="notes" class="mb-2 block text-sm font-medium text-slate-700">
                        Receipt Notes
                    </label>

                    <textarea name="notes"
                              id="notes"
                              rows="3"
                              placeholder="Additional delivery information..."
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('notes', $stockReceipt->notes) }}</textarea>

                    @error('notes')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        {{-- Medicine Batch Items --}}
        <div class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="flex flex-col gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">
                        Medicine Batch Details
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Update existing batch lines or add more medicines to this receipt.
                    </p>
                </div>

                <button type="button"
                        id="addItemButton"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Add Medicine
                </button>
            </div>

            <div id="receiptItems" class="space-y-5 p-5">

                @php
                    $oldItems = old('items');

                    if (!is_array($oldItems)) {
                        $oldItems = $stockReceipt->items->map(function ($item) {
                            return [
                                'medicine_id' => $item->medicine_id,
                                'batch_number' => $item->batch_number,
                                'manufacturing_date' => $item->manufacturing_date?->format('Y-m-d'),
                                'expiry_date' => $item->expiry_date?->format('Y-m-d'),
                                'quantity_received' => $item->quantity_received,
                                'quantity_free' => $item->quantity_free,
                                'quantity_rejected' => $item->quantity_rejected,
                                'unit_purchase_price' => $item->unit_purchase_price,
                                'unit_selling_price' => $item->unit_selling_price,
                                'discount_amount' => $item->discount_amount,
                                'tax_amount' => $item->tax_amount,
                                'quantity_unit' => $item->quantity_unit,
                                'notes' => $item->notes,
                            ];
                        })->toArray();
                    }
                @endphp

                @foreach($oldItems as $index => $item)

                    <div class="receipt-item rounded-xl border border-slate-200 bg-slate-50/50 p-4">

                        <div class="mb-4 flex items-center justify-between">
                            <h3 class="item-heading text-sm font-semibold text-slate-800">
                                Medicine Item {{ $loop->iteration }}
                            </h3>

                            <button type="button"
                                    class="remove-item inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50">
                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                                Remove
                            </button>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">

                            {{-- Medicine --}}
                            <div class="md:col-span-2 lg:col-span-1">
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Medicine <span class="text-red-500">*</span>
                                </label>

                                <select name="items[{{ $index }}][medicine_id]"
                                        required
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">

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

                            {{-- Batch Number --}}
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Batch Number <span class="text-red-500">*</span>
                                </label>

                                <input type="text"
                                       name="items[{{ $index }}][batch_number]"
                                       value="{{ $item['batch_number'] ?? '' }}"
                                       required
                                       placeholder="Enter batch number"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                            </div>

                            {{-- Quantity Unit --}}
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Quantity Unit
                                </label>

                                <input type="text"
                                       name="items[{{ $index }}][quantity_unit]"
                                       value="{{ $item['quantity_unit'] ?? '' }}"
                                       placeholder="e.g. tablets, bottles, packs"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                            </div>

                            {{-- Manufacturing Date --}}
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Manufacturing Date
                                </label>

                                <input type="date"
                                       name="items[{{ $index }}][manufacturing_date]"
                                       value="{{ $item['manufacturing_date'] ?? '' }}"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                            </div>

                            {{-- Expiry Date --}}
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Expiry Date <span class="text-red-500">*</span>
                                </label>

                                <input type="date"
                                       name="items[{{ $index }}][expiry_date]"
                                       min="{{ now()->toDateString() }}"
                                       value="{{ $item['expiry_date'] ?? '' }}"
                                       required
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                            </div>

                            {{-- Quantity Received --}}
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Quantity Received <span class="text-red-500">*</span>
                                </label>

                                <input type="number"
                                       name="items[{{ $index }}][quantity_received]"
                                       min="0.001"
                                       step="0.001"
                                       value="{{ $item['quantity_received'] ?? 1 }}"
                                       required
                                       class="quantity-received w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                                <p class="mt-1 text-xs text-slate-400">
                                    Quantity billed by supplier.
                                </p>
                            </div>

                            {{-- Free Quantity --}}
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Free Quantity
                                </label>

                                <input type="number"
                                       name="items[{{ $index }}][quantity_free]"
                                       min="0"
                                       step="0.001"
                                       value="{{ $item['quantity_free'] ?? 0 }}"
                                       class="quantity-free w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                                <p class="mt-1 text-xs text-slate-400">
                                    Additional units supplied free.
                                </p>
                            </div>

                            {{-- Rejected Quantity --}}
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Rejected Quantity
                                </label>

                                <input type="number"
                                       name="items[{{ $index }}][quantity_rejected]"
                                       min="0"
                                       step="0.001"
                                       value="{{ $item['quantity_rejected'] ?? 0 }}"
                                       class="quantity-rejected w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                                <p class="mt-1 text-xs text-slate-400">
                                    Units rejected and excluded from stock.
                                </p>
                            </div>

                            {{-- Purchase Price --}}
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Unit Purchase Price (KSh) <span class="text-red-500">*</span>
                                </label>

                                <input type="number"
                                       name="items[{{ $index }}][unit_purchase_price]"
                                       min="0"
                                       step="0.01"
                                       value="{{ $item['unit_purchase_price'] ?? 0 }}"
                                       required
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                            </div>

                            {{-- Selling Price --}}
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Unit Selling Price (KSh) <span class="text-red-500">*</span>
                                </label>

                                <input type="number"
                                       name="items[{{ $index }}][unit_selling_price]"
                                       min="0"
                                       step="0.01"
                                       value="{{ $item['unit_selling_price'] ?? 0 }}"
                                       required
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                            </div>

                            {{-- Discount --}}
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Line Discount (KSh)
                                </label>

                                <input type="number"
                                       name="items[{{ $index }}][discount_amount]"
                                       min="0"
                                       step="0.01"
                                       value="{{ $item['discount_amount'] ?? 0 }}"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                            </div>

                            {{-- Tax --}}
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Line Tax (KSh)
                                </label>

                                <input type="number"
                                       name="items[{{ $index }}][tax_amount]"
                                       min="0"
                                       step="0.01"
                                       value="{{ $item['tax_amount'] ?? 0 }}"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                            </div>

                            {{-- Notes --}}
                            <div class="md:col-span-2 lg:col-span-3">
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Item Notes
                                </label>

                                <textarea name="items[{{ $index }}][notes]"
                                          rows="2"
                                          placeholder="Optional notes about this batch..."
                                          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ $item['notes'] ?? '' }}</textarea>
                            </div>

                        </div>

                        {{-- Quantity Summary --}}
                        <div class="mt-4 grid grid-cols-1 gap-3 rounded-lg border border-slate-200 bg-white p-3 sm:grid-cols-3">

                            <div>
                                <p class="text-xs text-slate-500">Accepted Quantity</p>
                                <p class="accepted-quantity mt-1 text-base font-semibold text-green-700">0.000</p>
                            </div>

                            <div>
                                <p class="text-xs text-slate-500">Rejected Quantity</p>
                                <p class="rejected-summary mt-1 text-base font-semibold text-red-600">0.000</p>
                            </div>

                            <div>
                                <p class="text-xs text-slate-500">Billed Subtotal</p>
                                <p class="line-subtotal mt-1 text-base font-semibold text-slate-800">KSh 0.00</p>
                            </div>

                        </div>

                    </div>

                @endforeach

            </div>

            {{-- Receipt Totals --}}
            <div class="border-t border-slate-200 bg-slate-50 p-5">
                <div class="ml-auto max-w-sm space-y-3">

                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-500">Subtotal</span>
                        <span id="receiptSubtotal" class="font-medium text-slate-800">
                            KSh 0.00
                        </span>
                    </div>

                    <div class="flex items-center justify-between border-t border-slate-200 pt-3">
                        <span class="text-base font-semibold text-slate-800">
                            Total Receipt Amount
                        </span>
                        <span id="receiptTotal" class="text-xl font-bold text-[#1034A6]">
                            KSh 0.00
                        </span>
                    </div>

                    <p class="text-xs text-slate-400">
                        Totals are calculated from billed quantities, discounts and line taxes.
                        Free quantities increase stock without increasing the billed subtotal.
                    </p>

                </div>
            </div>

        </div>

        {{-- Form Actions --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">

            <a href="{{ route('stock-receipts.show', $stockReceipt) }}"
               class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-6 py-3 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="save" class="h-4 w-4"></i>
                Update Stock Receipt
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

<script>
document.addEventListener('DOMContentLoaded', function () {

    const itemsContainer = document.getElementById('receiptItems');
    const addItemButton = document.getElementById('addItemButton');
    const medicineOptionsTemplate = document.getElementById('medicineOptionsTemplate');

    let itemIndex = Math.max(
        0,
        ...Array.from(itemsContainer.querySelectorAll('[name]'))
            .map(input => {
                const match = input.name.match(/^items\[(\d+)\]/);
                return match ? Number(match[1]) + 1 : 0;
            })
    );

    function formatMoney(amount) {
        return 'KSh ' + Number(amount || 0).toLocaleString('en-KE', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function formatQuantity(amount) {
        return Number(amount || 0).toFixed(3);
    }

    function updateItemNumbers() {
        const items = itemsContainer.querySelectorAll('.receipt-item');

        items.forEach((item, index) => {
            item.querySelector('.item-heading').textContent = 'Medicine Item ' + (index + 1);

            const removeButton = item.querySelector('.remove-item');

            if (items.length > 1) {
                removeButton.classList.remove('hidden');
                removeButton.classList.add('inline-flex');
            } else {
                removeButton.classList.add('hidden');
                removeButton.classList.remove('inline-flex');
            }
        });
    }

    function calculateTotals() {
        let subtotal = 0;
        let total = 0;

        itemsContainer.querySelectorAll('.receipt-item').forEach(item => {

            const received = Number(item.querySelector('.quantity-received').value) || 0;
            const free = Number(item.querySelector('.quantity-free').value) || 0;
            const rejected = Number(item.querySelector('.quantity-rejected').value) || 0;

            const price = Number(item.querySelector('[name$="[unit_purchase_price]"]').value) || 0;
            const discount = Number(item.querySelector('[name$="[discount_amount]"]').value) || 0;
            const tax = Number(item.querySelector('[name$="[tax_amount]"]').value) || 0;

            const accepted = Math.max(0, received + free - rejected);
            const lineSubtotal = received * price;
            const lineTotal = Math.max(0, lineSubtotal - discount + tax);

            item.querySelector('.accepted-quantity').textContent = formatQuantity(accepted);
            item.querySelector('.rejected-summary').textContent = formatQuantity(rejected);
            item.querySelector('.line-subtotal').textContent = formatMoney(lineTotal);

            subtotal += lineSubtotal;
            total += lineTotal;
        });

        document.getElementById('receiptSubtotal').textContent = formatMoney(subtotal);
        document.getElementById('receiptTotal').textContent = formatMoney(total);
    }

    function addItem() {

        const index = itemIndex++;

        const wrapper = document.createElement('div');
        wrapper.className = 'receipt-item rounded-xl border border-slate-200 bg-slate-50/50 p-4';

        wrapper.innerHTML = `
            <div class="mb-4 flex items-center justify-between">
                <h3 class="item-heading text-sm font-semibold text-slate-800">Medicine Item</h3>

                <button type="button"
                        class="remove-item inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50">
                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                    Remove
                </button>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">

                <div class="md:col-span-2 lg:col-span-1">
                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Medicine <span class="text-red-500">*</span>
                    </label>
                    <select name="items[${index}][medicine_id]"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        ${medicineOptionsTemplate.innerHTML}
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Batch Number <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           name="items[${index}][batch_number]"
                           required
                           placeholder="Enter batch number"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Quantity Unit</label>
                    <input type="text"
                           name="items[${index}][quantity_unit]"
                           placeholder="e.g. tablets, bottles, packs"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Manufacturing Date</label>
                    <input type="date"
                           name="items[${index}][manufacturing_date]"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Expiry Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date"
                           name="items[${index}][expiry_date]"
                           min="{{ now()->toDateString() }}"
                           required
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Quantity Received <span class="text-red-500">*</span>
                    </label>
                    <input type="number"
                           name="items[${index}][quantity_received]"
                           min="0.001"
                           step="0.001"
                           value="1"
                           required
                           class="quantity-received w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    <p class="mt-1 text-xs text-slate-400">Quantity billed by supplier.</p>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Free Quantity</label>
                    <input type="number"
                           name="items[${index}][quantity_free]"
                           min="0"
                           step="0.001"
                           value="0"
                           class="quantity-free w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Rejected Quantity</label>
                    <input type="number"
                           name="items[${index}][quantity_rejected]"
                           min="0"
                           step="0.001"
                           value="0"
                           class="quantity-rejected w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Unit Purchase Price (KSh) <span class="text-red-500">*</span>
                    </label>
                    <input type="number"
                           name="items[${index}][unit_purchase_price]"
                           min="0"
                           step="0.01"
                           value="0"
                           required
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Unit Selling Price (KSh) <span class="text-red-500">*</span>
                    </label>
                    <input type="number"
                           name="items[${index}][unit_selling_price]"
                           min="0"
                           step="0.01"
                           value="0"
                           required
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Line Discount (KSh)</label>
                    <input type="number"
                           name="items[${index}][discount_amount]"
                           min="0"
                           step="0.01"
                           value="0"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Line Tax (KSh)</label>
                    <input type="number"
                           name="items[${index}][tax_amount]"
                           min="0"
                           step="0.01"
                           value="0"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div class="md:col-span-2 lg:col-span-3">
                    <label class="mb-2 block text-sm font-medium text-slate-700">Item Notes</label>
                    <textarea name="items[${index}][notes]"
                              rows="2"
                              placeholder="Optional notes about this batch..."
                              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]"></textarea>
                </div>

            </div>

            <div class="mt-4 grid grid-cols-1 gap-3 rounded-lg border border-slate-200 bg-white p-3 sm:grid-cols-3">
                <div>
                    <p class="text-xs text-slate-500">Accepted Quantity</p>
                    <p class="accepted-quantity mt-1 text-base font-semibold text-green-700">1.000</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Rejected Quantity</p>
                    <p class="rejected-summary mt-1 text-base font-semibold text-red-600">0.000</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Billed Subtotal</p>
                    <p class="line-subtotal mt-1 text-base font-semibold text-slate-800">KSh 0.00</p>
                </div>
            </div>
        `;

        itemsContainer.appendChild(wrapper);

        updateItemNumbers();
        calculateTotals();

        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    addItemButton.addEventListener('click', addItem);

    itemsContainer.addEventListener('click', function (event) {

        const removeButton = event.target.closest('.remove-item');

        if (!removeButton) {
            return;
        }

        const item = removeButton.closest('.receipt-item');

        if (itemsContainer.querySelectorAll('.receipt-item').length > 1) {
            item.remove();
            updateItemNumbers();
            calculateTotals();
        }

    });

    itemsContainer.addEventListener('input', function (event) {
        if (event.target.matches('input')) {
            calculateTotals();
        }
    });

    updateItemNumbers();
    calculateTotals();

});
</script>

@endsection
