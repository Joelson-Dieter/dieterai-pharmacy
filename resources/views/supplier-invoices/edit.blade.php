@extends('layouts.app')

@section('title', 'Edit Supplier Invoice')

@section('content')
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

    $existingItems = old('items');

    if (!is_array($existingItems)) {
        $existingItems = $invoice->items->map(function ($item) {
            return [
                'item_type' => $item->item_type,
                'medicine_id' => $item->medicine_id,
                'item_name' => $item->item_name,
                'description' => $item->description,
                'strength' => $item->strength,
                'unit' => $item->unit,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'discount_percentage' => $item->discount_percentage,
                'tax_name' => $item->tax_name,
                'tax_rate' => $item->tax_rate,
                'supplier_item_reference' => $item->supplier_item_reference,
                'notes' => $item->notes,
            ];
        })->values()->all();
    }
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Edit Supplier Invoice</h1>
            <p class="mt-1 text-sm text-slate-500">
                Update draft invoice {{ $invoice->invoice_number }} and its item details.
            </p>
        </div>

        <a href="{{ route('supplier-invoices.show', $invoice) }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Invoice
        </a>
    </div>

    {{-- Flash messages --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    {{-- Validation errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4">
            <div class="flex items-center gap-2 font-semibold text-red-800">
                <i data-lucide="alert-circle" class="h-5 w-5"></i>
                Please correct the following errors.
            </div>
            <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-700">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($invoice->status !== 'draft')
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
            This invoice is no longer a draft and cannot be edited.
        </div>
    @else

    <form method="POST"
          action="{{ route('supplier-invoices.update', $invoice) }}"
          id="supplierInvoiceForm"
          class="space-y-6">

        @csrf
        @method('PUT')

        {{-- Invoice details --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Invoice Information</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Supplier details and supplier invoice references.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2 lg:grid-cols-3">

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Supplier <span class="text-red-500">*</span>
                    </label>
                    <select name="supplier_id" id="supplier_id" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                        <option value="">Select supplier</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}"
                                @selected((string) old('supplier_id', $invoice->supplier_id) === (string) $supplier->id)>
                                {{ $supplier->name }} ({{ $supplier->code }})
                            </option>
                        @endforeach
                    </select>
                    @error('supplier_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Supplier Invoice Number <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="supplier_invoice_number" required
                           value="{{ old('supplier_invoice_number', $invoice->supplier_invoice_number) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                    @error('supplier_invoice_number')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Supplier Reference
                    </label>
                    <input type="text" name="supplier_reference"
                           value="{{ old('supplier_reference', $invoice->supplier_reference) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Invoice Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="invoice_date" required
                           value="{{ old('invoice_date', $invoice->invoice_date?->format('Y-m-d')) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                    @error('invoice_date')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Due Date
                    </label>
                    <input type="date" name="due_date"
                           value="{{ old('due_date', $invoice->due_date?->format('Y-m-d')) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Currency <span class="text-red-500">*</span>
                    </label>
                    <select name="currency" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                        <option value="KES" @selected(old('currency', $invoice->currency) === 'KES')>KES - Kenya Shilling</option>
                        <option value="USD" @selected(old('currency', $invoice->currency) === 'USD')>USD - US Dollar</option>
                        <option value="EUR" @selected(old('currency', $invoice->currency) === 'EUR')>EUR - Euro</option>
                        <option value="GBP" @selected(old('currency', $invoice->currency) === 'GBP')>GBP - British Pound</option>
                        <option value="TZS" @selected(old('currency', $invoice->currency) === 'TZS')>TZS - Tanzanian Shilling</option>
                        <option value="UGX" @selected(old('currency', $invoice->currency) === 'UGX')>UGX - Ugandan Shilling</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Exchange Rate
                    </label>
                    <input type="number" name="exchange_rate" min="0.000001" step="0.000001"
                           value="{{ old('exchange_rate', $invoice->exchange_rate ?? 1) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                </div>

                <div class="md:col-span-2 lg:col-span-3">
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Goods Received Note (Optional)
                    </label>
                    <select name="stock_receipt_id" id="stock_receipt_id"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                        <option value="">No GRN reference</option>
                        @foreach($stockReceipts as $receipt)
                            <option value="{{ $receipt->id }}"
                                    data-supplier="{{ $receipt->supplier_id }}"
                                @selected((string) old('stock_receipt_id', $invoice->stock_receipt_id) === (string) $receipt->id)>
                                {{ $receipt->receipt_number }}
                                — {{ $receipt->supplier?->name ?? 'No supplier' }}
                                — {{ $receipt->received_at?->format('d M Y') }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1.5 text-xs text-slate-500">
                        This reference is for invoice verification only. Editing or approving this invoice does not change inventory or stock receipt quantities.
                    </p>
                    @error('stock_receipt_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        {{-- Invoice items --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Invoice Items</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Update medicines, charges and other supplier invoice lines.
                    </p>
                </div>

                <button type="button" id="addItemButton"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Add Item
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[1250px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Type / Item</th>
                            <th class="px-4 py-3">Description</th>
                            <th class="px-4 py-3">Quantity</th>
                            <th class="px-4 py-3">Unit Price</th>
                            <th class="px-4 py-3">Discount %</th>
                            <th class="px-4 py-3">Tax Name</th>
                            <th class="px-4 py-3">Tax %</th>
                            <th class="px-4 py-3 text-right">Line Total</th>
                            <th class="px-4 py-3 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody id="invoiceItemsBody" class="divide-y divide-slate-100">
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 bg-slate-50 p-5">
                <div class="ml-auto grid max-w-xl grid-cols-2 gap-x-6 gap-y-3 text-sm">
                    <span class="text-slate-500">Subtotal</span>
                    <strong id="subtotalDisplay" class="text-right text-slate-800">0.00</strong>

                    <span class="text-slate-500">Discount</span>
                    <strong id="discountDisplay" class="text-right text-slate-800">0.00</strong>

                    <span class="text-slate-500">Tax</span>
                    <strong id="taxDisplay" class="text-right text-slate-800">0.00</strong>

                    <div class="col-span-2 my-1 border-t border-slate-200"></div>

                    <label for="shipping_cost" class="self-center text-slate-600">Shipping Cost</label>
                    <input type="number" id="shipping_cost" name="shipping_cost" min="0" step="0.01"
                           value="{{ old('shipping_cost', $invoice->shipping_cost ?? 0) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-right text-sm focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">

                    <label for="other_charges" class="self-center text-slate-600">Other Charges</label>
                    <input type="number" id="other_charges" name="other_charges" min="0" step="0.01"
                           value="{{ old('other_charges', $invoice->other_charges ?? 0) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-right text-sm focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">

                    <div class="col-span-2 my-1 border-t border-slate-200"></div>

                    <span class="text-base font-bold text-slate-800">Grand Total</span>
                    <strong id="grandTotalDisplay" class="text-right text-xl font-bold text-[#1034A6]">0.00</strong>
                </div>
            </div>
        </div>

        {{-- Notes --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Additional Information</h2>
                <p class="mt-1 text-sm text-slate-500">Add descriptions and internal notes.</p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Description
                    </label>
                    <textarea name="description" rows="3"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">{{ old('description', $invoice->description) }}</textarea>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Notes
                    </label>
                    <textarea name="notes" rows="3"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">{{ old('notes', $invoice->notes) }}</textarea>
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Internal Notes
                    </label>
                    <textarea name="internal_notes" rows="3"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">{{ old('internal_notes', $invoice->internal_notes) }}</textarea>
                    <p class="mt-1 text-xs text-slate-400">
                        Internal notes are for authorised staff and are not part of the supplier's invoice.
                    </p>
                </div>
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
            <a href="{{ route('supplier-invoices.show', $invoice) }}"
               class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-6 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="save" class="h-4 w-4"></i>
                Update Supplier Invoice
            </button>
        </div>

    </form>
    @endif
</div>

@if($invoice->status === 'draft')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const medicines = @json($medicineOptions);
    const initialItems = @json($existingItems);

    const itemsBody = document.getElementById('invoiceItemsBody');
    const addButton = document.getElementById('addItemButton');
    const supplierSelect = document.getElementById('supplier_id');
    const receiptSelect = document.getElementById('stock_receipt_id');

    let itemIndex = 0;

    function money(value) {
        return Number(value || 0).toLocaleString('en-KE', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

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

    function medicineOptions(selectedId) {
        let html = '<option value="">Select medicine</option>';

        medicines.forEach(function (medicine) {
            const selected = String(selectedId || '') === String(medicine.id)
                ? 'selected'
                : '';

            html += `<option value="${medicine.id}" ${selected}>
                ${escapeHtml(medicine.code)} - ${escapeHtml(medicine.name)}
                ${medicine.strength ? ' (' + escapeHtml(medicine.strength) + ')' : ''}
            </option>`;
        });

        return html;
    }

    function addRow(item = {}) {
        const index = itemIndex++;
        const type = item.item_type || 'medicine';

        const row = document.createElement('tr');
        row.className = 'invoice-item-row align-top';

        row.innerHTML = `
            <td class="px-4 py-3">
                <select name="items[${index}][item_type]"
                        class="item-type w-32 rounded-lg border border-slate-300 px-2 py-2 text-sm">
                    <option value="medicine" ${type === 'medicine' ? 'selected' : ''}>Medicine</option>
                    <option value="charge" ${type === 'charge' ? 'selected' : ''}>Charge</option>
                    <option value="expense" ${type === 'expense' ? 'selected' : ''}>Expense</option>
                </select>

                <div class="medicine-field mt-2 ${type === 'medicine' ? '' : 'hidden'}">
                    <select name="items[${index}][medicine_id]"
                            class="medicine-select w-56 rounded-lg border border-slate-300 px-2 py-2 text-sm">
                        ${medicineOptions(item.medicine_id)}
                    </select>
                </div>

                <div class="other-item-field mt-2 ${type !== 'medicine' ? '' : 'hidden'}">
                    <input type="text" name="items[${index}][item_name]"
                           value="${escapeHtml(item.item_name || '')}"
                           placeholder="Item or charge name"
                           class="w-56 rounded-lg border border-slate-300 px-2 py-2 text-sm">
                </div>

                <input type="hidden" name="items[${index}][sort_order]" value="${index}">
            </td>

            <td class="px-4 py-3">
                <input type="text" name="items[${index}][description]"
                       value="${escapeHtml(item.description || '')}"
                       placeholder="Description"
                       class="w-44 rounded-lg border border-slate-300 px-2 py-2 text-sm">

                <input type="text" name="items[${index}][supplier_item_reference]"
                       value="${escapeHtml(item.supplier_item_reference || '')}"
                       placeholder="Supplier item reference"
                       class="mt-2 w-44 rounded-lg border border-slate-300 px-2 py-2 text-sm">
            </td>

            <td class="px-4 py-3">
                <input type="number" name="items[${index}][quantity]"
                       min="0.001" step="0.001"
                       value="${escapeHtml(item.quantity ?? 1)}"
                       class="item-quantity w-24 rounded-lg border border-slate-300 px-2 py-2 text-sm">
                <input type="text" name="items[${index}][unit]"
                       value="${escapeHtml(item.unit || '')}"
                       placeholder="Unit"
                       class="mt-2 w-24 rounded-lg border border-slate-300 px-2 py-2 text-sm">
            </td>

            <td class="px-4 py-3">
                <input type="number" name="items[${index}][unit_price]"
                       min="0" step="0.01"
                       value="${escapeHtml(item.unit_price ?? 0)}"
                       class="item-price w-28 rounded-lg border border-slate-300 px-2 py-2 text-sm">
            </td>

            <td class="px-4 py-3">
                <input type="number" name="items[${index}][discount_percentage]"
                       min="0" max="100" step="0.001"
                       value="${escapeHtml(item.discount_percentage ?? 0)}"
                       class="item-discount w-20 rounded-lg border border-slate-300 px-2 py-2 text-sm">
            </td>

            <td class="px-4 py-3">
                <input type="text" name="items[${index}][tax_name]"
                       value="${escapeHtml(item.tax_name || '')}"
                       placeholder="VAT"
                       class="w-24 rounded-lg border border-slate-300 px-2 py-2 text-sm">
            </td>

            <td class="px-4 py-3">
                <input type="number" name="items[${index}][tax_rate]"
                       min="0" max="100" step="0.001"
                       value="${escapeHtml(item.tax_rate ?? 0)}"
                       class="item-tax w-20 rounded-lg border border-slate-300 px-2 py-2 text-sm">
            </td>

            <td class="item-line-total px-4 py-3 text-right font-semibold text-slate-800">
                0.00
            </td>

            <td class="px-4 py-3 text-center">
                <button type="button"
                        class="remove-item inline-flex items-center justify-center rounded-lg p-2 text-red-600 transition hover:bg-red-50"
                        title="Remove item">
                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                </button>
            </td>

            <td class="hidden">
                <input type="hidden" name="items[${index}][strength]"
                       value="${escapeHtml(item.strength || '')}">
                <input type="hidden" name="items[${index}][notes]"
                       value="${escapeHtml(item.notes || '')}">
            </td>
        `;

        itemsBody.appendChild(row);

        const typeSelect = row.querySelector('.item-type');
        const medicineSelect = row.querySelector('.medicine-select');

        typeSelect.addEventListener('change', function () {
            const isMedicine = this.value === 'medicine';

            row.querySelector('.medicine-field').classList.toggle('hidden', !isMedicine);
            row.querySelector('.other-item-field').classList.toggle('hidden', isMedicine);

            if (!isMedicine) {
                medicineSelect.value = '';
            }

            calculateTotals();
        });

        medicineSelect.addEventListener('change', function () {
            const selected = medicines.find(function (medicine) {
                return String(medicine.id) === String(medicineSelect.value);
            });

            if (selected) {
                row.querySelector('[name$="[unit]"]').value = selected.unit || '';
                row.querySelector('[name$="[strength]"]').value = selected.strength || '';

                const priceInput = row.querySelector('.item-price');

                if (!priceInput.value || Number(priceInput.value) === 0) {
                    priceInput.value = selected.price;
                }
            }

            calculateTotals();
        });

        row.querySelector('.remove-item').addEventListener('click', function () {
            row.remove();
            calculateTotals();
        });

        row.querySelectorAll('.item-quantity, .item-price, .item-discount, .item-tax')
            .forEach(function (input) {
                input.addEventListener('input', calculateTotals);
            });

        calculateTotals();

        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    function calculateTotals() {
        let subtotal = 0;
        let discountTotal = 0;
        let taxTotal = 0;

        document.querySelectorAll('.invoice-item-row').forEach(function (row) {
            const quantity = Math.max(0, Number(row.querySelector('.item-quantity').value || 0));
            const price = Math.max(0, Number(row.querySelector('.item-price').value || 0));
            const discountRate = Math.min(100, Math.max(0, Number(row.querySelector('.item-discount').value || 0)));
            const taxRate = Math.min(100, Math.max(0, Number(row.querySelector('.item-tax').value || 0)));

            const lineSubtotal = quantity * price;
            const discount = lineSubtotal * discountRate / 100;
            const taxableAmount = lineSubtotal - discount;
            const tax = taxableAmount * taxRate / 100;
            const lineTotal = taxableAmount + tax;

            subtotal += lineSubtotal;
            discountTotal += discount;
            taxTotal += tax;

            row.querySelector('.item-line-total').textContent = money(lineTotal);
        });

        const shipping = Math.max(0, Number(document.getElementById('shipping_cost').value || 0));
        const otherCharges = Math.max(0, Number(document.getElementById('other_charges').value || 0));

        document.getElementById('subtotalDisplay').textContent = money(subtotal);
        document.getElementById('discountDisplay').textContent = money(discountTotal);
        document.getElementById('taxDisplay').textContent = money(taxTotal);
        document.getElementById('grandTotalDisplay').textContent =
            money(subtotal - discountTotal + taxTotal + shipping + otherCharges);
    }

    function filterReceipts() {
        const supplierId = supplierSelect.value;
        const selectedReceipt = receiptSelect.value;

        Array.from(receiptSelect.options).forEach(function (option) {
            if (!option.value) {
                option.hidden = false;
                return;
            }

            const matchesSupplier = !supplierId || option.dataset.supplier === supplierId;
            option.hidden = !matchesSupplier;

            if (!matchesSupplier && option.value === selectedReceipt) {
                receiptSelect.value = '';
            }
        });
    }

    addButton.addEventListener('click', function () {
        addRow();
    });

    supplierSelect.addEventListener('change', filterReceipts);

    document.getElementById('shipping_cost').addEventListener('input', calculateTotals);
    document.getElementById('other_charges').addEventListener('input', calculateTotals);

    initialItems.forEach(function (item) {
        addRow(item);
    });

    if (initialItems.length === 0) {
        addRow();
    }

    filterReceipts();
    calculateTotals();

    if (window.lucide) {
        window.lucide.createIcons();
    }
});
</script>
@endif
@endsection
