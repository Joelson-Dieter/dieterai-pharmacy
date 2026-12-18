@extends('layouts.app')

@section('title', 'Record Expense')

@section('content')
@php
    $payeeType = old('payee_type', 'supplier');
@endphp

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Record Expense</h1>
            <p class="mt-1 text-sm text-slate-500">
                Capture a new pharmacy expense for review and posting.
            </p>
        </div>

        <a href="{{ route('expenses.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-100">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Expenses
        </a>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="font-semibold">Please correct the following errors:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('expenses.store') }}" id="expenseForm" class="space-y-6">
        @csrf

        {{-- Expense Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="rounded-lg bg-blue-50 p-2">
                        <i data-lucide="file-text" class="h-5 w-5 text-[#1034A6]"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Expense Information</h2>
                        <p class="mt-1 text-sm text-slate-500">Basic transaction details and classification.</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">

                <div>
                    <label for="expense_date" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Expense Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="expense_date" id="expense_date"
                           value="{{ old('expense_date', now()->format('Y-m-d')) }}" required
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('expense_date') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="due_date" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Payment Due Date
                    </label>
                    <input type="date" name="due_date" id="due_date"
                           value="{{ old('due_date') }}"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('due_date') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="expense_category_id" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Expense Category <span class="text-red-500">*</span>
                    </label>
                    <select name="expense_category_id" id="expense_category_id" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">Select category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}"
                                @selected(old('expense_category_id') == $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('expense_category_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="description" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Expense Description <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="description" id="description"
                           value="{{ old('description') }}"
                           placeholder="e.g. Monthly pharmacy premises rent"
                           maxlength="2000" required
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="reference_number" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Invoice / Receipt Reference
                    </label>
                    <input type="text" name="reference_number" id="reference_number"
                           value="{{ old('reference_number') }}"
                           placeholder="Invoice or receipt number"
                           maxlength="100"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('reference_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="currency" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Currency
                    </label>
                    <select name="currency" id="currency"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="KES" @selected(old('currency', 'KES') === 'KES')>KES - Kenya Shilling</option>
                    </select>
                </div>

                <div>
                    <label for="exchange_rate" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Exchange Rate
                    </label>
                    <input type="number" name="exchange_rate" id="exchange_rate"
                           value="{{ old('exchange_rate', '1.000000') }}"
                           min="0.000001" step="0.000001" required
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    <p class="mt-1 text-xs text-slate-400">KES transactions use 1.000000.</p>
                    @error('exchange_rate') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

            </div>
        </div>

        {{-- Supplier / Payee --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="rounded-lg bg-blue-50 p-2">
                        <i data-lucide="users" class="h-5 w-5 text-[#1034A6]"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Supplier / Payee</h2>
                        <p class="mt-1 text-sm text-slate-500">Identify the person or organisation receiving payment.</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2">

                <div class="sm:col-span-2">
                    <label class="mb-2 block text-xs font-semibold text-slate-600">
                        Payee Type <span class="text-red-500">*</span>
                    </label>

                    <div class="flex flex-wrap gap-x-6 gap-y-3">
                        @foreach([
                            'supplier' => 'Registered Supplier',
                            'individual' => 'Individual',
                            'employee' => 'Employee',
                            'government' => 'Government',
                            'other' => 'Other'
                        ] as $value => $label)
                            <label class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                                <input type="radio" name="payee_type" value="{{ $value }}"
                                       @checked($payeeType === $value)
                                       class="border-slate-300 text-[#1034A6] focus:ring-[#1034A6]">
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    @error('payee_type') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div id="supplierField">
                    <label for="supplier_id" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Registered Supplier <span class="text-red-500">*</span>
                    </label>
                    <select name="supplier_id" id="supplier_id"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">Select supplier</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}"
                                @selected(old('supplier_id') == $supplier->id)>
                                {{ $supplier->name }}{{ $supplier->code ? ' — ' . $supplier->code : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('supplier_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div id="payeeNameField">
                    <label for="payee_name" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Payee Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="payee_name" id="payee_name"
                           value="{{ old('payee_name') }}"
                           placeholder="Enter payee name"
                           maxlength="180"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @error('payee_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

            </div>
        </div>

        {{-- Financial Details --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="rounded-lg bg-blue-50 p-2">
                        <i data-lucide="calculator" class="h-5 w-5 text-[#1034A6]"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Expense Amount and Taxes</h2>
                        <p class="mt-1 text-sm text-slate-500">Enter the amounts from the supporting invoice or document.</p>
                    </div>
                </div>
            </div>

            <div class="space-y-5 p-5">

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">

                    <div>
                        <label for="subtotal" class="mb-1.5 block text-xs font-semibold text-slate-600">
                            Subtotal (KSh) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="subtotal" id="subtotal"
                               value="{{ old('subtotal', '0.00') }}"
                               min="0" step="0.01" required
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        @error('subtotal') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="discount_amount" class="mb-1.5 block text-xs font-semibold text-slate-600">
                            Discount (KSh)
                        </label>
                        <input type="number" name="discount_amount" id="discount_amount"
                               value="{{ old('discount_amount', '0.00') }}"
                               min="0" step="0.01"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        @error('discount_amount') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="vat_rate" class="mb-1.5 block text-xs font-semibold text-slate-600">
                            VAT Rate (%)
                        </label>
                        <input type="number" name="vat_rate" id="vat_rate"
                               value="{{ old('vat_rate', '0') }}"
                               min="0" max="100" step="0.01"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        @error('vat_rate') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="withholding_tax_rate" class="mb-1.5 block text-xs font-semibold text-slate-600">
                            Withholding Tax Rate (%)
                        </label>
                        <input type="number" name="withholding_tax_rate" id="withholding_tax_rate"
                               value="{{ old('withholding_tax_rate', '0') }}"
                               min="0" max="100" step="0.01"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        @error('withholding_tax_rate') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                </div>

                <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                    <div class="flex items-start gap-3">
                        <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0 text-blue-700"></i>
                        <p class="text-xs leading-5 text-blue-800">
                            VAT and withholding tax are entered according to the supporting document
                            and nature of the transaction. No tax rate is automatically assumed.
                            Withholding tax reduces the supplier's cash payment but remains separately recorded.
                        </p>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-5">
                    <h3 class="mb-4 text-sm font-semibold text-slate-800">Expense Calculation</h3>

                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between gap-4">
                            <span class="text-slate-500">Subtotal</span>
                            <span id="displaySubtotal" class="font-medium text-slate-800">KSh 0.00</span>
                        </div>

                        <div class="flex justify-between gap-4">
                            <span class="text-slate-500">Less: Discount</span>
                            <span id="displayDiscount" class="font-medium text-slate-800">KSh 0.00</span>
                        </div>

                        <div class="flex justify-between gap-4">
                            <span class="text-slate-500">Taxable Base</span>
                            <span id="displayBase" class="font-medium text-slate-800">KSh 0.00</span>
                        </div>

                        <div class="flex justify-between gap-4">
                            <span class="text-slate-500">VAT Amount</span>
                            <span id="displayVat" class="font-medium text-slate-800">KSh 0.00</span>
                        </div>

                        <div class="flex justify-between gap-4">
                            <span class="text-slate-500">Withholding Tax</span>
                            <span id="displayWht" class="font-medium text-amber-700">KSh 0.00</span>
                        </div>

                        <div class="border-t border-slate-200 pt-4">
                            <div class="flex justify-between gap-4">
                                <span class="font-bold text-slate-800">Total Expense</span>
                                <span id="displayTotal" class="text-lg font-bold text-[#1034A6]">KSh 0.00</span>
                            </div>
                        </div>

                        <div class="flex justify-between gap-4">
                            <span class="text-slate-500">Indicative Cash Payable After WHT</span>
                            <span id="displayCash" class="font-semibold text-green-700">KSh 0.00</span>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        {{-- Notes --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="rounded-lg bg-blue-50 p-2">
                        <i data-lucide="notebook-pen" class="h-5 w-5 text-[#1034A6]"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Notes and Supporting Information</h2>
                        <p class="mt-1 text-sm text-slate-500">Additional details for this expense record.</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5">

                <div>
                    <label for="notes" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Expense Notes
                    </label>
                    <textarea name="notes" id="notes" rows="3"
                              placeholder="Additional information about this expense..."
                              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('notes') }}</textarea>
                    @error('notes') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="internal_notes" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Internal Notes
                    </label>
                    <textarea name="internal_notes" id="internal_notes" rows="3"
                              placeholder="Internal comments for pharmacy management..."
                              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('internal_notes') }}</textarea>
                    @error('internal_notes') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

            </div>
        </div>

        {{-- Workflow Notice --}}
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
            <div class="flex items-start gap-3">
                <i data-lucide="shield-check" class="mt-0.5 h-5 w-5 shrink-0 text-amber-700"></i>
                <div>
                    <p class="text-sm font-semibold text-amber-800">Draft Expense Workflow</p>
                    <p class="mt-1 text-xs leading-5 text-amber-700">
                        Saving creates a draft expense. It does not post the transaction or record a payment.
                        Review the expense before posting it. Payments will be recorded separately.
                    </p>
                </div>
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('expenses.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-100">
                Cancel
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-6 py-3 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="save" class="h-4 w-4"></i>
                Save Expense as Draft
            </button>
        </div>

    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const subtotalField = document.getElementById('subtotal');
    const discountField = document.getElementById('discount_amount');
    const vatField = document.getElementById('vat_rate');
    const whtField = document.getElementById('withholding_tax_rate');

    const formatMoney = value => 'KSh ' + Number(value || 0).toLocaleString('en-KE', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    function calculateExpense() {
        const subtotal = Math.max(0, Number(subtotalField.value) || 0);
        const discount = Math.max(0, Number(discountField.value) || 0);
        const vatRate = Math.max(0, Number(vatField.value) || 0);
        const whtRate = Math.max(0, Number(whtField.value) || 0);

        const base = Math.max(0, subtotal - discount);
        const vat = base * vatRate / 100;
        const wht = base * whtRate / 100;
        const total = base + vat;
        const cashPayable = Math.max(0, total - wht);

        document.getElementById('displaySubtotal').textContent = formatMoney(subtotal);
        document.getElementById('displayDiscount').textContent = formatMoney(discount);
        document.getElementById('displayBase').textContent = formatMoney(base);
        document.getElementById('displayVat').textContent = formatMoney(vat);
        document.getElementById('displayWht').textContent = formatMoney(wht);
        document.getElementById('displayTotal').textContent = formatMoney(total);
        document.getElementById('displayCash').textContent = formatMoney(cashPayable);
    }

    const supplierField = document.getElementById('supplierField');
    const payeeNameField = document.getElementById('payeeNameField');
    const supplierSelect = document.getElementById('supplier_id');
    const payeeNameInput = document.getElementById('payee_name');

    function updatePayeeFields() {
        const selected = document.querySelector('input[name="payee_type"]:checked')?.value;
        const isSupplier = selected === 'supplier';

        supplierField.classList.toggle('hidden', !isSupplier);
        payeeNameField.classList.toggle('hidden', isSupplier);

        supplierSelect.required = isSupplier;
        payeeNameInput.required = !isSupplier;

        supplierSelect.disabled = !isSupplier;
        payeeNameInput.disabled = isSupplier;
    }

    [subtotalField, discountField, vatField, whtField].forEach(field => {
        field.addEventListener('input', calculateExpense);
    });

    document.querySelectorAll('input[name="payee_type"]').forEach(radio => {
        radio.addEventListener('change', updatePayeeFields);
    });

    document.getElementById('expenseForm').addEventListener('submit', function (event) {
        const subtotal = Number(subtotalField.value) || 0;
        const discount = Number(discountField.value) || 0;

        if (discount > subtotal) {
            event.preventDefault();
            alert('Discount cannot exceed the expense subtotal.');
            discountField.focus();
        }
    });

    updatePayeeFields();
    calculateExpense();
});
</script>
@endsection
