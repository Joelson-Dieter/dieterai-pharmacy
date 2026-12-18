@extends('layouts.app')

@section('title', 'Create Supplier Invoice')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2 text-sm text-slate-500">
                <a href="{{ route('supplier-invoices.index') }}" class="hover:text-[#1034A6]">
                    Supplier Invoices
                </a>
                <i data-lucide="chevron-right" class="h-4 w-4"></i>
                <span>Create</span>
            </div>

            <h1 class="mt-2 text-2xl font-bold text-slate-800">Create Supplier Invoice</h1>
            <p class="mt-1 text-sm text-slate-500">
                Record a supplier invoice and its financial details.
            </p>
        </div>

        <a href="{{ route('supplier-invoices.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Invoices
        </a>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <div class="flex items-center gap-2 font-semibold">
                <i data-lucide="alert-triangle" class="h-5 w-5"></i>
                Please correct the following errors.
            </div>
            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('supplier-invoices.store') }}"
          class="space-y-6"
          id="supplierInvoiceForm">
        @csrf

        {{-- Invoice Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-2">
                    <i data-lucide="file-text" class="h-5 w-5 text-[#1034A6]"></i>
                    <h2 class="text-base font-semibold text-slate-800">Invoice Information</h2>
                </div>
                <p class="mt-1 text-sm text-slate-500">
                    Enter the supplier and invoice reference details.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2 xl:grid-cols-3">

                <div class="md:col-span-2 xl:col-span-1">
                    <label for="supplier_id" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Supplier <span class="text-red-500">*</span>
                    </label>
                    <select name="supplier_id" id="supplier_id" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                        <option value="">Select supplier</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}"
                                @selected(old('supplier_id') == $supplier->id)>
                                {{ $supplier->name }} ({{ $supplier->code }})
                            </option>
                        @endforeach
                    </select>
                    @error('supplier_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="supplier_invoice_number" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Supplier Invoice Number <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="supplier_invoice_number" id="supplier_invoice_number"
                           value="{{ old('supplier_invoice_number') }}" required maxlength="100"
                           placeholder="e.g. INV-2026-001"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                    @error('supplier_invoice_number')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="supplier_reference" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Additional Supplier Reference
                    </label>
                    <input type="text" name="supplier_reference" id="supplier_reference"
                           value="{{ old('supplier_reference') }}" maxlength="100"
                           placeholder="Optional reference"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div>
                    <label for="invoice_date" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Invoice Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="invoice_date" id="invoice_date"
                           value="{{ old('invoice_date', now()->toDateString()) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                    @error('invoice_date')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="due_date" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Payment Due Date
                    </label>
                    <input type="date" name="due_date" id="due_date"
                           value="{{ old('due_date') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                    @error('due_date')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="currency" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Invoice Currency <span class="text-red-500">*</span>
                    </label>
                    <select name="currency" id="currency" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                        @foreach(['KES' => 'KES - Kenyan Shilling', 'USD' => 'USD - US Dollar', 'EUR' => 'EUR - Euro', 'GBP' => 'GBP - British Pound', 'UGX' => 'UGX - Uganda Shilling', 'TZS' => 'TZS - Tanzania Shilling'] as $code => $label)
                            <option value="{{ $code }}" @selected(old('currency', 'KES') === $code)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="exchange_rate" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Exchange Rate
                    </label>
                    <input type="number" name="exchange_rate" id="exchange_rate"
                           value="{{ old('exchange_rate', '1.000000') }}"
                           min="0.000001" step="0.000001" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                    <p class="mt-1 text-xs text-slate-400">Use 1 for KES invoices.</p>
                </div>

                <div class="md:col-span-2 xl:col-span-2">
                    <label for="stock_receipt_id" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Goods Received Note (Optional)
                    </label>
                    <select name="stock_receipt_id" id="stock_receipt_id"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                        <option value="">No GRN linked</option>
                        @foreach($stockReceipts as $receipt)
                            <option value="{{ $receipt->id }}"
                                    data-supplier-id="{{ $receipt->supplier_id }}"
                                    @selected(old('stock_receipt_id') == $receipt->id)>
                                {{ $receipt->receipt_number }}
                                — {{ $receipt->supplier?->name ?? 'Unknown supplier' }}
                                — {{ optional($receipt->received_at)->format('d M Y') }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-400">
                        Optional verification reference only. Linking a GRN here does not change inventory.
                    </p>
                    @error('stock_receipt_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        {{-- Invoice Items --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex items-center gap-2">
                        <i data-lucide="list" class="h-5 w-5 text-[#1034A6]"></i>
                        <h2 class="text-base font-semibold text-slate-800">Invoice Items</h2>
                    </div>
                    <p class="mt-1 text-sm text-slate-500">
                        Add medicines, service charges or other supplier expenses.
                    </p>
                </div>

                <button type="button" id="addItemButton"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Add Item
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[1100px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Item Type</th>
                            <th class="px-4 py-3 font-semibold">Item / Medicine</th>
                            <th class="px-4 py-3 font-semibold">Quantity</th>
                            <th class="px-4 py-3 font-semibold">Unit Price</th>
                            <th class="px-4 py-3 font-semibold">Discount %</th>
                            <th class="px-4 py-3 font-semibold">Tax %</th>
                            <th class="px-4 py-3 text-right font-semibold">Line Total</th>
                            <th class="px-4 py-3 text-center font-semibold">Action</th>
                        </tr>
                    </thead>

                    <tbody id="invoiceItemsBody" class="divide-y divide-slate-100">
                        {{-- Dynamic rows --}}
                    </tbody>
                </table>
            </div>

            <div id="emptyItemsMessage" class="px-5 py-10 text-center">
                <i data-lucide="package-open" class="mx-auto h-8 w-8 text-slate-300"></i>
                <p class="mt-3 text-sm font-medium text-slate-600">No invoice items added</p>
                <p class="mt-1 text-xs text-slate-400">Click Add Item to begin entering invoice lines.</p>
            </div>

            <div class="border-t border-slate-200 bg-slate-50 p-5">
                <div class="ml-auto max-w-md space-y-3">
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-500">Subtotal</span>
                        <span id="summarySubtotal" class="font-medium text-slate-700">0.00</span>
                    </div>

                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-500">Item Discounts</span>
                        <span id="summaryDiscount" class="font-medium text-slate-700">0.00</span>
                    </div>

                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-500">Item Tax</span>
                        <span id="summaryTax" class="font-medium text-slate-700">0.00</span>
                    </div>

                    <div class="flex items-center justify-between border-t border-slate-200 pt-3 text-base font-bold">
                        <span class="text-slate-800">Items Total</span>
                        <span id="summaryItemsTotal" class="text-[#1034A6]">0.00</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Additional Charges --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-2">
                    <i data-lucide="calculator" class="h-5 w-5 text-[#1034A6]"></i>
                    <h2 class="text-base font-semibold text-slate-800">Additional Charges & Adjustments</h2>
                </div>
                <p class="mt-1 text-sm text-slate-500">
                    Enter invoice-level shipping costs and other charges.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2 xl:grid-cols-3">

                <div>
                    <label for="shipping_cost" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Shipping Cost
                    </label>
                    <input type="number" name="shipping_cost" id="shipping_cost"
                           value="{{ old('shipping_cost', 0) }}" min="0" step="0.01"
                           class="additional-charge w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div>
                    <label for="other_charges" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Other Charges
                    </label>
                    <input type="number" name="other_charges" id="other_charges"
                           value="{{ old('other_charges', 0) }}" min="0" step="0.01"
                           class="additional-charge w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                </div>

                <div>
                    <label for="invoiceTotal" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Grand Total
                    </label>
                    <div class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-2.5">
                        <p id="invoiceTotal" class="text-lg font-bold text-[#1034A6]">0.00</p>
                    </div>
                </div>

            </div>
        </div>

        {{-- Notes --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-2">
                    <i data-lucide="notebook-pen" class="h-5 w-5 text-[#1034A6]"></i>
                    <h2 class="text-base font-semibold text-slate-800">Notes & Description</h2>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">
                <div>
                    <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Invoice Description
                    </label>
                    <textarea name="description" id="description" rows="3"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10"
                              placeholder="Brief description of this supplier invoice...">{{ old('description') }}</textarea>
                </div>

                <div>
                    <label for="notes" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Internal Notes
                    </label>
                    <textarea name="notes" id="notes" rows="3"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10"
                              placeholder="Internal comments for your pharmacy team...">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Form Actions --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
            <a href="{{ route('supplier-invoices.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-6 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="save" class="h-4 w-4"></i>
                Save Supplier Invoice as Draft
            </button>
        </div>

    </form>
</div>

{{-- Medicine Data --}}
@php
    $medicineOptions = $medicines->map(function ($medicine) {
        return [
            'id' => $medicine->id,
            'code' => $medicine->medicine_code,
            'name' => $medicine->name,
            'strength' => $medicine->strength,
            'unit' => $medicine->base_unit,
            'price' => (float) ($medicine->standard_purchase_price ?? 0),
        ];
    })->values()->all();
@endphp

<script>
document.addEventListener('DOMContentLoaded', function () {
    const medicines = @json($medicineOptions);

    const body = document.getElementById('invoiceItemsBody');
    const addButton = document.getElementById('addItemButton');
    const emptyMessage = document.getElementById('emptyItemsMessage');

    let rowIndex = 0;

    const money = value => Number(value || 0).toLocaleString('en-KE', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[char]);

    function medicineOptions() {
        return medicines.map(medicine => `
            <option value="${medicine.id}"
                data-price="${medicine.price}"
                data-name="${escapeHtml(medicine.name)}"
                data-code="${escapeHtml(medicine.code)}"
                data-strength="${escapeHtml(medicine.strength || '')}"
                data-unit="${escapeHtml(medicine.unit || '')}">
                ${escapeHtml(medicine.code)} — ${escapeHtml(medicine.name)}
                ${medicine.strength ? ' (' + escapeHtml(medicine.strength) + ')' : ''}
            </option>
        `).join('');
    }

    function addRow(old = null) {
        const index = rowIndex++;

        const row = document.createElement('tr');
        row.className = 'invoice-item-row align-top';

        row.innerHTML = `
            <td class="px-4 py-3">
                <select name="items[${index}][item_type]"
                        class="item-type w-32 rounded-lg border border-slate-300 px-2 py-2 text-xs outline-none focus:border-[#1034A6]"
                        required>
                    <option value="medicine">Medicine</option>
                    <option value="charge">Service / Charge</option>
                    <option value="expense">Other Expense</option>
                </select>
            </td>

            <td class="px-4 py-3">
                <div class="medicine-select-wrap">
                    <select name="items[${index}][medicine_id]"
                            class="medicine-select w-64 rounded-lg border border-slate-300 px-2 py-2 text-xs outline-none focus:border-[#1034A6]">
                        <option value="">Select medicine</option>
                        ${medicineOptions()}
                    </select>
                </div>
                <input type="text" name="items[${index}][item_name]"
                       class="item-name mt-1 hidden w-64 rounded-lg border border-slate-300 px-2 py-2 text-xs outline-none focus:border-[#1034A6]"
                       placeholder="Enter item description">
                <input type="text" name="items[${index}][description]"
                       class="mt-1 w-64 rounded-lg border border-slate-300 px-2 py-2 text-xs outline-none focus:border-[#1034A6]"
                       placeholder="Optional description">
                <input type="hidden" name="items[${index}][unit]" class="item-unit">
            </td>

            <td class="px-4 py-3">
                <input type="number" name="items[${index}][quantity]"
                       class="item-quantity w-24 rounded-lg border border-slate-300 px-2 py-2 text-xs outline-none focus:border-[#1034A6]"
                       value="1" min="0.001" step="0.001" required>
            </td>

            <td class="px-4 py-3">
                <input type="number" name="items[${index}][unit_price]"
                       class="item-price w-28 rounded-lg border border-slate-300 px-2 py-2 text-xs outline-none focus:border-[#1034A6]"
                       value="0" min="0" step="0.01" required>
            </td>

            <td class="px-4 py-3">
                <input type="number" name="items[${index}][discount_percentage]"
                       class="item-discount w-20 rounded-lg border border-slate-300 px-2 py-2 text-xs outline-none focus:border-[#1034A6]"
                       value="0" min="0" max="100" step="0.001">
            </td>

            <td class="px-4 py-3">
                <input type="number" name="items[${index}][tax_rate]"
                       class="item-tax w-20 rounded-lg border border-slate-300 px-2 py-2 text-xs outline-none focus:border-[#1034A6]"
                       value="0" min="0" max="100" step="0.001">
            </td>

            <td class="px-4 py-3 text-right">
                <span class="item-total whitespace-nowrap font-semibold text-slate-700">0.00</span>
            </td>

            <td class="px-4 py-3 text-center">
                <button type="button"
                        class="remove-item inline-flex h-8 w-8 items-center justify-center rounded-lg text-red-500 transition hover:bg-red-50 hover:text-red-700"
                        title="Remove item">
                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                </button>
            </td>
        `;

        body.appendChild(row);

        if (old) {
            row.querySelector('.item-type').value = old.item_type || 'medicine';
            row.querySelector('.item-quantity').value = old.quantity ?? 1;
            row.querySelector('.item-price').value = old.unit_price ?? 0;
            row.querySelector('.item-discount').value = old.discount_percentage ?? 0;
            row.querySelector('.item-tax').value = old.tax_rate ?? 0;

            if (old.item_type === 'medicine' && old.medicine_id) {
                row.querySelector('.medicine-select').value = old.medicine_id;
            } else {
                row.querySelector('.item-name').value = old.item_name || '';
            }

            row.querySelector('[name$="[description]"]').value = old.description || '';
        }

        bindRow(row);
        updateRowType(row);
        calculateTotals();

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }

    function updateRowType(row) {
        const type = row.querySelector('.item-type').value;
        const medicineWrap = row.querySelector('.medicine-select-wrap');
        const medicineSelect = row.querySelector('.medicine-select');
        const itemName = row.querySelector('.item-name');

        if (type === 'medicine') {
            medicineWrap.classList.remove('hidden');
            medicineSelect.disabled = false;
            medicineSelect.required = true;

            itemName.classList.add('hidden');
            itemName.disabled = true;
            itemName.required = false;
        } else {
            medicineWrap.classList.add('hidden');
            medicineSelect.disabled = true;
            medicineSelect.required = false;
            medicineSelect.value = '';

            itemName.classList.remove('hidden');
            itemName.disabled = false;
            itemName.required = true;
        }

        updateMedicineDetails(row);
    }

    function updateMedicineDetails(row) {
        const select = row.querySelector('.medicine-select');
        const option = select.options[select.selectedIndex];

        if (!option || !option.value) {
            row.querySelector('.item-unit').value = '';
            return;
        }

        row.querySelector('.item-price').value = option.dataset.price || 0;
        row.querySelector('.item-unit').value = option.dataset.unit || '';

        calculateTotals();
    }

    function calculateRow(row) {
        const quantity = Math.max(0, Number(row.querySelector('.item-quantity').value || 0));
        const price = Math.max(0, Number(row.querySelector('.item-price').value || 0));
        const discountRate = Math.min(100, Math.max(0, Number(row.querySelector('.item-discount').value || 0)));
        const taxRate = Math.min(100, Math.max(0, Number(row.querySelector('.item-tax').value || 0)));

        const subtotal = quantity * price;
        const discount = subtotal * discountRate / 100;
        const taxable = Math.max(0, subtotal - discount);
        const tax = taxable * taxRate / 100;
        const total = taxable + tax;

        row.querySelector('.item-total').textContent = money(total);

        return { subtotal, discount, tax, total };
    }

    function calculateTotals() {
        let subtotal = 0;
        let discount = 0;
        let tax = 0;
        let total = 0;

        body.querySelectorAll('.invoice-item-row').forEach(row => {
            const amounts = calculateRow(row);
            subtotal += amounts.subtotal;
            discount += amounts.discount;
            tax += amounts.tax;
            total += amounts.total;
        });

        const shipping = Math.max(0, Number(document.getElementById('shipping_cost').value || 0));
        const other = Math.max(0, Number(document.getElementById('other_charges').value || 0));

        document.getElementById('summarySubtotal').textContent = money(subtotal);
        document.getElementById('summaryDiscount').textContent = money(discount);
        document.getElementById('summaryTax').textContent = money(tax);
        document.getElementById('summaryItemsTotal').textContent = money(total);
        document.getElementById('invoiceTotal').textContent = money(total + shipping + other);

        emptyMessage.classList.toggle('hidden', body.querySelectorAll('.invoice-item-row').length > 0);
    }

    function bindRow(row) {
        row.querySelector('.item-type').addEventListener('change', () => {
            updateRowType(row);
            calculateTotals();
        });

        row.querySelector('.medicine-select').addEventListener('change', () => {
            updateMedicineDetails(row);
        });

        row.querySelectorAll('.item-quantity, .item-price, .item-discount, .item-tax')
            .forEach(input => input.addEventListener('input', calculateTotals));

        row.querySelector('.remove-item').addEventListener('click', () => {
            row.remove();
            calculateTotals();
        });
    }

    addButton.addEventListener('click', () => addRow());

    document.querySelectorAll('.additional-charge').forEach(input => {
        input.addEventListener('input', calculateTotals);
    });

    // Restore submitted rows after validation errors.
    const oldItems = @json(old('items', []));

    if (Array.isArray(oldItems) && oldItems.length) {
        oldItems.forEach(item => addRow(item));
    } else {
        addRow();
    }

    // Filter GRNs by selected supplier.
    const supplierSelect = document.getElementById('supplier_id');
    const receiptSelect = document.getElementById('stock_receipt_id');

    function filterReceipts() {
        const supplierId = supplierSelect.value;

        Array.from(receiptSelect.options).forEach(option => {
            if (!option.value) return;

            const matches = !supplierId || option.dataset.supplierId === supplierId;
            option.hidden = !matches;

            if (!matches && option.selected) {
                receiptSelect.value = '';
            }
        });
    }

    supplierSelect.addEventListener('change', filterReceipts);
    filterReceipts();

    calculateTotals();

    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
});
</script>
@endsection
