@extends('layouts.app')

@section('title', 'Edit Expense')

@section('content')
@php
    $payeeType = old('payee_type', $expense->payee_type ?? 'other');
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm text-slate-500 mb-2">
                <a href="{{ route('expenses.index') }}" class="hover:text-[#1034A6]">Expense Register</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <a href="{{ route('expenses.show', $expense) }}" class="hover:text-[#1034A6]">
                    {{ $expense->expense_number }}
                </a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Edit</span>
            </div>

            <h1 class="text-2xl font-bold text-slate-800">Edit Expense</h1>
            <p class="mt-1 text-sm text-slate-500">
                Update the details of draft expense {{ $expense->expense_number }}.
            </p>
        </div>

        <a href="{{ route('expenses.show', $expense) }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            Back to Details
        </a>
    </div>

    {{-- Messages --}}
    @if(session('error'))
        <div class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <p class="font-semibold mb-2">Please correct the following:</p>
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($expense->status !== 'draft')
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
            <div class="flex items-start gap-3">
                <i data-lucide="lock" class="w-5 h-5 shrink-0"></i>
                <div>
                    <p class="font-semibold">Editing is unavailable</p>
                    <p class="mt-1">
                        This expense is no longer a draft and cannot be edited.
                    </p>
                </div>
            </div>
        </div>
    @else

    <form method="POST"
          action="{{ route('expenses.update', $expense) }}"
          class="space-y-6">

        @csrf
        @method('PUT')

        {{-- Basic Information --}}
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="font-semibold text-slate-800">Expense Information</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Basic details about this expense
                </p>
            </div>

            <div class="p-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">
                        Expense Number
                    </label>
                    <input type="text"
                           value="{{ $expense->expense_number }}"
                           disabled
                           class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-500">
                    <p class="mt-1 text-xs text-slate-400">
                        System-generated reference
                    </p>
                </div>

                <div>
                    <label for="expense_date" class="block text-sm font-medium text-slate-700 mb-1">
                        Expense Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date"
                           name="expense_date"
                           id="expense_date"
                           required
                           value="{{ old('expense_date', $expense->expense_date?->format('Y-m-d')) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]">
                    @error('expense_date')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="due_date" class="block text-sm font-medium text-slate-700 mb-1">
                        Due Date
                    </label>
                    <input type="date"
                           name="due_date"
                           id="due_date"
                           value="{{ old('due_date', $expense->due_date?->format('Y-m-d')) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]">
                    @error('due_date')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="expense_category_id" class="block text-sm font-medium text-slate-700 mb-1">
                        Expense Category <span class="text-red-500">*</span>
                    </label>
                    <select name="expense_category_id"
                            id="expense_category_id"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]">
                        <option value="">Select category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}"
                                @selected((string) old('expense_category_id', $expense->expense_category_id) === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('expense_category_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-2">
                    <label for="description" class="block text-sm font-medium text-slate-700 mb-1">
                        Description <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           name="description"
                           id="description"
                           required
                           maxlength="255"
                           value="{{ old('description', $expense->description) }}"
                           placeholder="Enter a clear description of the expense"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]">
                    @error('description')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="reference_number" class="block text-sm font-medium text-slate-700 mb-1">
                        Reference Number
                    </label>
                    <input type="text"
                           name="reference_number"
                           id="reference_number"
                           maxlength="100"
                           value="{{ old('reference_number', $expense->reference_number) }}"
                           placeholder="Invoice / receipt number"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]">
                    @error('reference_number')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        {{-- Payee Information --}}
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="font-semibold text-slate-800">Payee Information</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Who is receiving payment for this expense?
                </p>
            </div>

            <div class="p-5 space-y-5">

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-3">
                        Payee Type <span class="text-red-500">*</span>
                    </label>

                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                        @foreach([
                            'supplier' => 'Supplier',
                            'individual' => 'Individual',
                            'employee' => 'Employee',
                            'government' => 'Government',
                            'other' => 'Other',
                        ] as $value => $label)
                            <label class="flex items-center gap-2 rounded-lg border border-slate-200 p-3 cursor-pointer hover:bg-slate-50">
                                <input type="radio"
                                       name="payee_type"
                                       value="{{ $value }}"
                                       @checked($payeeType === $value)
                                       class="text-[#1034A6] focus:ring-[#1034A6]"
                                       onchange="togglePayeeFields()">
                                <span class="text-sm font-medium text-slate-700">
                                    {{ $label }}
                                </span>
                            </label>
                        @endforeach
                    </div>

                    @error('payee_type')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                    <div id="supplierField">
                        <label for="supplier_id" class="block text-sm font-medium text-slate-700 mb-1">
                            Supplier <span class="text-red-500">*</span>
                        </label>
                        <select name="supplier_id"
                                id="supplier_id"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]">
                            <option value="">Select supplier</option>
                            @foreach($suppliers as $supplier)
                                <option value="{{ $supplier->id }}"
                                    @selected((string) old('supplier_id', $expense->supplier_id) === (string) $supplier->id)>
                                    {{ $supplier->name }}{{ $supplier->code ? ' (' . $supplier->code . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('supplier_id')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div id="payeeNameField">
                        <label for="payee_name" class="block text-sm font-medium text-slate-700 mb-1">
                            Payee Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text"
                               name="payee_name"
                               id="payee_name"
                               maxlength="150"
                               value="{{ old('payee_name', $expense->payee_name) }}"
                               placeholder="Enter payee name"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]">
                        @error('payee_name')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                </div>
            </div>
        </div>

        {{-- Amounts and Taxes --}}
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="font-semibold text-slate-800">Amounts and Taxes</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Update the expense amount and applicable tax rates
                </p>
            </div>

            <div class="p-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">

                <div>
                    <label for="currency" class="block text-sm font-medium text-slate-700 mb-1">
                        Currency
                    </label>
                    <select name="currency"
                            id="currency"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]">
                        <option value="KES" @selected(old('currency', $expense->currency) === 'KES')}>
                            KES - Kenya Shilling
                        </option>
                    </select>
                </div>

                <div>
                    <label for="exchange_rate" class="block text-sm font-medium text-slate-700 mb-1">
                        Exchange Rate
                    </label>
                    <input type="number"
                           name="exchange_rate"
                           id="exchange_rate"
                           min="0.000001"
                           step="0.000001"
                           required
                           value="{{ old('exchange_rate', $expense->exchange_rate) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]">
                    @error('exchange_rate')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="subtotal" class="block text-sm font-medium text-slate-700 mb-1">
                        Subtotal <span class="text-red-500">*</span>
                    </label>
                    <input type="number"
                           name="subtotal"
                           id="subtotal"
                           required
                           min="0"
                           step="0.01"
                           value="{{ old('subtotal', $expense->subtotal) }}"
                           class="amount-input w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]">
                    @error('subtotal')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="discount_amount" class="block text-sm font-medium text-slate-700 mb-1">
                        Discount Amount
                    </label>
                    <input type="number"
                           name="discount_amount"
                           id="discount_amount"
                           min="0"
                           step="0.01"
                           value="{{ old('discount_amount', $expense->discount_amount) }}"
                           class="amount-input w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]">
                    @error('discount_amount')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="vat_rate" class="block text-sm font-medium text-slate-700 mb-1">
                        VAT Rate (%)
                    </label>
                    <input type="number"
                           name="vat_rate"
                           id="vat_rate"
                           min="0"
                           max="100"
                           step="0.01"
                           value="{{ old('vat_rate', $expense->vat_rate) }}"
                           class="amount-input w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]">
                    @error('vat_rate')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="withholding_tax_rate" class="block text-sm font-medium text-slate-700 mb-1">
                        Withholding Tax Rate (%)
                    </label>
                    <input type="number"
                           name="withholding_tax_rate"
                           id="withholding_tax_rate"
                           min="0"
                           max="100"
                           step="0.01"
                           value="{{ old('withholding_tax_rate', $expense->withholding_tax_rate) }}"
                           class="amount-input w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]">
                    @error('withholding_tax_rate')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            {{-- Calculation Preview --}}
            <div class="mx-5 mb-5 rounded-xl border border-slate-200 bg-slate-50 p-5">
                <h3 class="text-sm font-semibold text-slate-800 mb-4">
                    Updated Calculation Preview
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">

                    <div class="flex justify-between gap-3">
                        <span class="text-slate-500">Taxable Base</span>
                        <span id="previewBase" class="font-semibold text-slate-800">
                            KSh 0.00
                        </span>
                    </div>

                    <div class="flex justify-between gap-3">
                        <span class="text-slate-500">VAT Amount</span>
                        <span id="previewVat" class="font-semibold text-slate-800">
                            KSh 0.00
                        </span>
                    </div>

                    <div class="flex justify-between gap-3">
                        <span class="text-slate-500">WHT Amount</span>
                        <span id="previewWht" class="font-semibold text-slate-800">
                            KSh 0.00
                        </span>
                    </div>

                    <div class="flex justify-between gap-3">
                        <span class="text-slate-500">Cash Payable After WHT</span>
                        <span id="previewCash" class="font-semibold text-slate-800">
                            KSh 0.00
                        </span>
                    </div>

                </div>

                <div class="border-t border-slate-200 mt-4 pt-4 flex justify-between gap-4">
                    <span class="font-semibold text-slate-800">Total Expense</span>
                    <span id="previewTotal" class="text-xl font-bold text-[#1034A6]">
                        KSh 0.00
                    </span>
                </div>
            </div>
        </div>

        {{-- Additional Notes --}}
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="font-semibold text-slate-800">Additional Notes</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Optional supporting information
                </p>
            </div>

            <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-5">

                <div>
                    <label for="notes" class="block text-sm font-medium text-slate-700 mb-1">
                        Notes
                    </label>
                    <textarea name="notes"
                              id="notes"
                              rows="4"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]"
                              placeholder="Additional notes about this expense...">{{ old('notes', $expense->notes) }}</textarea>
                    @error('notes')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="internal_notes" class="block text-sm font-medium text-slate-700 mb-1">
                        Internal Notes
                    </label>
                    <textarea name="internal_notes"
                              id="internal_notes"
                              rows="4"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]"
                              placeholder="Internal notes (not intended for the payee)...">{{ old('internal_notes', $expense->internal_notes) }}</textarea>
                    @error('internal_notes')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        {{-- Form Actions --}}
        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3">

            <a href="{{ route('expenses.show', $expense) }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-900">
                <i data-lucide="save" class="w-4 h-4"></i>
                Update Expense
            </button>

        </div>

    </form>
    @endif

</div>

<script>
    function togglePayeeFields() {
        const selected = document.querySelector('input[name="payee_type"]:checked')?.value || 'other';

        const supplierField = document.getElementById('supplierField');
        const payeeNameField = document.getElementById('payeeNameField');

        const supplierInput = document.getElementById('supplier_id');
        const payeeNameInput = document.getElementById('payee_name');

        if (!supplierField || !payeeNameField || !supplierInput || !payeeNameInput) {
            return;
        }

        const isSupplier = selected === 'supplier';

        supplierField.classList.toggle('hidden', !isSupplier);
        payeeNameField.classList.toggle('hidden', isSupplier);

        supplierInput.disabled = !isSupplier;
        supplierInput.required = isSupplier;

        payeeNameInput.disabled = isSupplier;
        payeeNameInput.required = !isSupplier;
    }

    function calculateExpense() {
        const subtotalInput = document.getElementById('subtotal');

        if (!subtotalInput) {
            return;
        }

        const subtotal = Math.max(0, parseFloat(subtotalInput.value) || 0);
        const discount = Math.max(0, parseFloat(document.getElementById('discount_amount').value) || 0);
        const vatRate = Math.max(0, parseFloat(document.getElementById('vat_rate').value) || 0);
        const whtRate = Math.max(0, parseFloat(document.getElementById('withholding_tax_rate').value) || 0);

        const base = Math.max(0, subtotal - discount);
        const vat = base * vatRate / 100;
        const wht = base * whtRate / 100;
        const total = base + vat;
        const cash = Math.max(0, total - wht);

        const money = amount => 'KSh ' + amount.toLocaleString('en-KE', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        document.getElementById('previewBase').textContent = money(base);
        document.getElementById('previewVat').textContent = money(vat);
        document.getElementById('previewWht').textContent = money(wht);
        document.getElementById('previewCash').textContent = money(cash);
        document.getElementById('previewTotal').textContent = money(total);
    }

    document.addEventListener('DOMContentLoaded', function () {
        togglePayeeFields();
        calculateExpense();

        document.querySelectorAll('.amount-input').forEach(input => {
            input.addEventListener('input', calculateExpense);
        });
    });
</script>
@endsection
