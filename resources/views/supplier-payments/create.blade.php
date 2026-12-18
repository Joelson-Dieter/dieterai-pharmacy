@extends('layouts.app')

@section('title', 'Record Supplier Payment')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Record Supplier Payment</h1>
            <p class="mt-1 text-sm text-slate-500">
                Record a supplier payment and allocate it against outstanding invoices.
            </p>
        </div>

        <a href="{{ route('supplier-payments.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Payments
        </a>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <div class="flex items-center gap-2 font-semibold">
                <i data-lucide="alert-triangle" class="h-4 w-4"></i>
                Please correct the following errors.
            </div>
            <ul class="mt-2 list-disc space-y-1 pl-6">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('supplier-payments.store') }}"
          id="paymentForm"
          class="space-y-6">

        @csrf

        {{-- Payment Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Payment Information</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Enter the supplier and payment transaction details.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2 xl:grid-cols-3">

                <div>
                    <label for="supplier_id" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Supplier <span class="text-red-500">*</span>
                    </label>
                    <select name="supplier_id" id="supplier_id" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                        <option value="">Select supplier</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}"
                                    data-currency="{{ $supplier->currency ?: 'KES' }}"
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
                    <label for="payment_date" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Payment Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="payment_date" id="payment_date"
                           value="{{ old('payment_date', now()->format('Y-m-d')) }}"
                           required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                    @error('payment_date')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="payment_method" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Payment Method <span class="text-red-500">*</span>
                    </label>
                    <select name="payment_method" id="payment_method" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                        <option value="">Select payment method</option>
                        <option value="cash" @selected(old('payment_method') === 'cash')>Cash</option>
                        <option value="bank_transfer" @selected(old('payment_method') === 'bank_transfer')>Bank Transfer</option>
                        <option value="cheque" @selected(old('payment_method') === 'cheque')>Cheque</option>
                        <option value="mpesa" @selected(old('payment_method') === 'mpesa')>M-Pesa</option>
                        <option value="card" @selected(old('payment_method') === 'card')>Card</option>
                        <option value="other" @selected(old('payment_method') === 'other')>Other</option>
                    </select>
                    @error('payment_method')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="amount" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Payment Amount <span class="text-red-500">*</span>
                    </label>
                    <input type="number" name="amount" id="amount"
                           value="{{ old('amount') }}"
                           min="0.01" step="0.01" required
                           placeholder="0.00"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                    @error('amount')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="currency" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Currency <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="currency" id="currency"
                           value="{{ old('currency', 'KES') }}"
                           maxlength="3" pattern="[A-Za-z]{3}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm uppercase text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                    @error('currency')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="exchange_rate" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Exchange Rate <span class="text-red-500">*</span>
                    </label>
                    <input type="number" name="exchange_rate" id="exchange_rate"
                           value="{{ old('exchange_rate', '1.000000') }}"
                           min="0.000001" step="0.000001" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                    @error('exchange_rate')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        {{-- Method-specific Details --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Transaction Reference</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Capture the relevant bank, cheque or M-Pesa reference where applicable.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2 xl:grid-cols-3">

                <div>
                    <label for="payment_reference" class="mb-1.5 block text-sm font-medium text-slate-700">
                        General Payment Reference
                    </label>
                    <input type="text" name="payment_reference" id="payment_reference"
                           value="{{ old('payment_reference') }}"
                           maxlength="150"
                           placeholder="Transaction or receipt reference"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                </div>

                <div>
                    <label for="bank_name" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Bank Name
                    </label>
                    <input type="text" name="bank_name" id="bank_name"
                           value="{{ old('bank_name') }}"
                           maxlength="150"
                           placeholder="e.g. KCB Bank"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                </div>

                <div>
                    <label for="bank_account_reference" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Bank Account Reference
                    </label>
                    <input type="text" name="bank_account_reference" id="bank_account_reference"
                           value="{{ old('bank_account_reference') }}"
                           maxlength="150"
                           placeholder="Account or transfer reference"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                </div>

                <div>
                    <label for="cheque_number" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Cheque Number
                    </label>
                    <input type="text" name="cheque_number" id="cheque_number"
                           value="{{ old('cheque_number') }}"
                           maxlength="100"
                           placeholder="Cheque number"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                </div>

                <div>
                    <label for="cheque_date" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Cheque Date
                    </label>
                    <input type="date" name="cheque_date" id="cheque_date"
                           value="{{ old('cheque_date') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                </div>

                <div>
                    <label for="mpesa_transaction_code" class="mb-1.5 block text-sm font-medium text-slate-700">
                        M-Pesa Transaction Code
                    </label>
                    <input type="text" name="mpesa_transaction_code" id="mpesa_transaction_code"
                           value="{{ old('mpesa_transaction_code') }}"
                           maxlength="100"
                           placeholder="e.g. QWE1234567"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                </div>

                <div>
                    <label for="card_reference" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Card Reference
                    </label>
                    <input type="text" name="card_reference" id="card_reference"
                           value="{{ old('card_reference') }}"
                           maxlength="150"
                           placeholder="Card transaction reference"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                </div>

            </div>
        </div>

        {{-- Invoice Allocation --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="flex flex-col gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Invoice Allocation</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Apply this payment to one or more approved supplier invoices.
                    </p>
                </div>

                <button type="button" id="addAllocation"
                        class="inline-flex items-center justify-center gap-2 rounded-lg border border-[#1034A6] px-4 py-2.5 text-sm font-semibold text-[#1034A6] transition-colors hover:bg-blue-50">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Add Invoice
                </button>
            </div>

            <div class="p-5">

                <div id="noSupplierMessage"
                     class="rounded-lg border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center">
                    <i data-lucide="building-2" class="mx-auto h-8 w-8 text-slate-400"></i>
                    <p class="mt-2 text-sm font-medium text-slate-700">
                        Select a supplier first
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Outstanding approved invoices will appear here.
                    </p>
                </div>

                <div id="noInvoicesMessage"
                     class="hidden rounded-lg border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center">
                    <i data-lucide="file-check" class="mx-auto h-8 w-8 text-slate-400"></i>
                    <p class="mt-2 text-sm font-medium text-slate-700">
                        No outstanding invoices found
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        This supplier has no approved invoices with outstanding balances.
                    </p>
                </div>

                <div id="allocationContainer" class="hidden space-y-4">

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[850px] text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-3 py-3 font-semibold">Supplier Invoice</th>
                                    <th class="px-3 py-3 text-right font-semibold">Invoice Total</th>
                                    <th class="px-3 py-3 text-right font-semibold">Paid</th>
                                    <th class="px-3 py-3 text-right font-semibold">Balance</th>
                                    <th class="px-3 py-3 font-semibold">Allocation Amount</th>
                                    <th class="px-3 py-3 text-right font-semibold">Action</th>
                                </tr>
                            </thead>
                            <tbody id="allocationRows" class="divide-y divide-slate-100">
                            </tbody>
                        </table>
                    </div>

                </div>

                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3">

                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Payment Amount
                        </p>
                        <p id="summaryPayment" class="mt-2 text-xl font-bold text-slate-800">
                            KES 0.00
                        </p>
                    </div>

                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Allocated Amount
                        </p>
                        <p id="summaryAllocated" class="mt-2 text-xl font-bold text-slate-800">
                            KES 0.00
                        </p>
                    </div>

                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Unallocated Amount
                        </p>
                        <p id="summaryUnallocated" class="mt-2 text-xl font-bold text-slate-800">
                            KES 0.00
                        </p>
                    </div>

                </div>

                <p id="allocationWarning"
                   class="mt-4 hidden rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                </p>

                <p class="mt-4 text-xs leading-5 text-slate-500">
                    Only approved invoices with outstanding balances are available.
                    Allocations are applied to invoice balances when the payment is posted,
                    not when this draft is created.
                </p>

            </div>
        </div>

        {{-- Notes --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Additional Information</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Add supporting descriptions and internal remarks.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">

                <div>
                    <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Description
                    </label>
                    <textarea name="description" id="description" rows="3"
                              maxlength="255"
                              placeholder="Brief description of this payment..."
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">{{ old('description') }}</textarea>
                </div>

                <div>
                    <label for="notes" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Payment Notes
                    </label>
                    <textarea name="notes" id="notes" rows="3"
                              placeholder="Additional payment information..."
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">{{ old('notes') }}</textarea>
                </div>

                <div class="md:col-span-2">
                    <label for="internal_notes" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Internal Notes
                    </label>
                    <textarea name="internal_notes" id="internal_notes" rows="3"
                              placeholder="Internal remarks not intended for the supplier..."
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">{{ old('internal_notes') }}</textarea>
                </div>

            </div>
        </div>

        {{-- Form Actions --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">

            <a href="{{ route('supplier-payments.index') }}"
               class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-6 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="save" class="h-4 w-4"></i>
                Save Payment Draft
            </button>

        </div>

    </form>
</div>

@php
    $invoiceOptions = $invoices->map(function ($invoice) {
        return [
            'id' => $invoice->id,
            'supplier_id' => $invoice->supplier_id,
            'number' => $invoice->invoice_number,
            'supplier_number' => $invoice->supplier_invoice_number,
            'date' => $invoice->invoice_date?->format('d M Y'),
            'due_date' => $invoice->due_date?->format('d M Y'),
            'currency' => $invoice->currency,
            'total' => (float) $invoice->grand_total,
            'paid' => (float) $invoice->paid_amount,
            'balance' => (float) $invoice->balance_due,
        ];
    })->values()->all();

    $oldAllocations = old('allocations', []);
@endphp

<script>
document.addEventListener('DOMContentLoaded', function () {
    const invoices = @json($invoiceOptions);
    const oldAllocations = @json($oldAllocations);

    const supplierSelect = document.getElementById('supplier_id');
    const paymentMethod = document.getElementById('payment_method');
    const paymentAmount = document.getElementById('amount');
    const currencyInput = document.getElementById('currency');

    const allocationContainer = document.getElementById('allocationContainer');
    const allocationRows = document.getElementById('allocationRows');
    const noSupplierMessage = document.getElementById('noSupplierMessage');
    const noInvoicesMessage = document.getElementById('noInvoicesMessage');
    const addAllocationButton = document.getElementById('addAllocation');

    const summaryPayment = document.getElementById('summaryPayment');
    const summaryAllocated = document.getElementById('summaryAllocated');
    const summaryUnallocated = document.getElementById('summaryUnallocated');
    const allocationWarning = document.getElementById('allocationWarning');

    let rowIndex = 0;

    function money(value) {
        return Number(value || 0).toLocaleString('en-KE', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function currency() {
        return (currencyInput.value || 'KES').toUpperCase();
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

    function selectedSupplierId() {
        return Number(supplierSelect.value || 0);
    }

    function availableInvoices() {
        return invoices.filter(invoice => {
            return invoice.supplier_id === selectedSupplierId()
                && invoice.currency.toUpperCase() === currency()
                && invoice.balance > 0;
        });
    }

    function currentAllocated(exceptRow = null) {
        let total = 0;

        allocationRows.querySelectorAll('.allocation-amount').forEach(input => {
            if (input.closest('tr') !== exceptRow) {
                total += Number(input.value || 0);
            }
        });

        return Math.round(total * 100) / 100;
    }

    function updateSummary() {
        const amount = Number(paymentAmount.value || 0);
        const allocated = currentAllocated();
        const unallocated = Math.max(0, amount - allocated);

        summaryPayment.textContent = currency() + ' ' + money(amount);
        summaryAllocated.textContent = currency() + ' ' + money(allocated);
        summaryUnallocated.textContent = currency() + ' ' + money(unallocated);

        allocationWarning.classList.add('hidden');
        allocationWarning.textContent = '';

        if (allocated > amount + 0.001) {
            allocationWarning.textContent =
                'The total allocations exceed the payment amount. Reduce the allocation amounts before saving.';
            allocationWarning.classList.remove('hidden');
        } else if (amount > 0 && allocated > 0 && unallocated > 0.001) {
            allocationWarning.textContent =
                'Some funds will remain unallocated. They will not reduce any invoice balance until allocated through another payment.';
            allocationWarning.classList.remove('hidden');
        }
    }

    function refreshAllocationVisibility() {
        const supplierId = selectedSupplierId();

        noSupplierMessage.classList.toggle('hidden', supplierId > 0);

        const hasInvoices = availableInvoices().length > 0;

        noInvoicesMessage.classList.toggle(
            'hidden',
            supplierId === 0 || hasInvoices
        );

        allocationContainer.classList.toggle(
            'hidden',
            supplierId === 0 || !hasInvoices
        );

        addAllocationButton.disabled = supplierId === 0 || !hasInvoices;
        addAllocationButton.classList.toggle('opacity-50', addAllocationButton.disabled);
        addAllocationButton.classList.toggle('cursor-not-allowed', addAllocationButton.disabled);
    }

    function createInvoiceOptions(selectedId = '') {
        const usedIds = Array.from(
            allocationRows.querySelectorAll('.invoice-select')
        )
        .map(select => Number(select.value))
        .filter(id => id > 0 && id !== Number(selectedId));

        const options = availableInvoices()
            .filter(invoice => !usedIds.includes(invoice.id));

        return `
            <option value="">Select invoice</option>
            ${options.map(invoice => `
                <option value="${invoice.id}"
                    ${Number(selectedId) === invoice.id ? 'selected' : ''}>
                    ${escapeHtml(invoice.number)}
                    — Balance: ${escapeHtml(invoice.currency)} ${money(invoice.balance)}
                </option>
            `).join('')}
        `;
    }

    function addAllocation(invoiceId = '', amount = '') {
        const available = availableInvoices();

        if (!available.length) {
            refreshAllocationVisibility();
            return;
        }

        const row = document.createElement('tr');
        row.className = 'allocation-row';

        const index = rowIndex++;

        row.innerHTML = `
            <td class="px-3 py-3">
                <select name="allocations[${index}][supplier_invoice_id]"
                        class="invoice-select w-full min-w-[200px] rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20"
                        required>
                    ${createInvoiceOptions(invoiceId)}
                </select>
            </td>

            <td class="invoice-total px-3 py-3 text-right whitespace-nowrap text-slate-600">
                —
            </td>

            <td class="invoice-paid px-3 py-3 text-right whitespace-nowrap text-slate-600">
                —
            </td>

            <td class="invoice-balance px-3 py-3 text-right whitespace-nowrap font-semibold text-slate-800">
                —
            </td>

            <td class="px-3 py-3">
                <input type="number"
                       name="allocations[${index}][allocated_amount]"
                       value="${escapeHtml(amount)}"
                       min="0.01"
                       step="0.01"
                       placeholder="0.00"
                       class="allocation-amount w-full min-w-[130px] rounded-lg border border-slate-300 px-3 py-2 text-right text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20"
                       required>
            </td>

            <td class="px-3 py-3 text-right">
                <button type="button"
                        class="remove-allocation inline-flex items-center justify-center rounded-lg p-2 text-red-600 transition-colors hover:bg-red-50"
                        title="Remove allocation">
                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                </button>
            </td>
        `;

        allocationRows.appendChild(row);

        const invoiceSelect = row.querySelector('.invoice-select');
        const amountInput = row.querySelector('.allocation-amount');

        invoiceSelect.addEventListener('change', function () {
            updateInvoiceRow(row);
            refreshAllInvoiceOptions();
            updateSummary();
        });

        amountInput.addEventListener('input', updateSummary);

        row.querySelector('.remove-allocation').addEventListener('click', function () {
            row.remove();
            refreshAllInvoiceOptions();
            refreshAllocationVisibility();
            updateSummary();
        });

        updateInvoiceRow(row);
        refreshAllInvoiceOptions();
        refreshAllocationVisibility();
        updateSummary();

        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    function updateInvoiceRow(row) {
        const invoiceId = Number(row.querySelector('.invoice-select').value);
        const invoice = invoices.find(item => item.id === invoiceId);

        if (!invoice) {
            row.querySelector('.invoice-total').textContent = '—';
            row.querySelector('.invoice-paid').textContent = '—';
            row.querySelector('.invoice-balance').textContent = '—';
            return;
        }

        row.querySelector('.invoice-total').textContent =
            invoice.currency + ' ' + money(invoice.total);

        row.querySelector('.invoice-paid').textContent =
            invoice.currency + ' ' + money(invoice.paid);

        row.querySelector('.invoice-balance').textContent =
            invoice.currency + ' ' + money(invoice.balance);

        const amountInput = row.querySelector('.allocation-amount');
        amountInput.max = invoice.balance;
    }

    function refreshAllInvoiceOptions() {
        const rows = Array.from(allocationRows.querySelectorAll('.allocation-row'));

        rows.forEach(row => {
            const select = row.querySelector('.invoice-select');
            const currentValue = select.value;

            select.innerHTML = createInvoiceOptions(currentValue);

            if (currentValue) {
                select.value = currentValue;
            }

            updateInvoiceRow(row);
        });
    }

    function rebuildAllocations() {
        allocationRows.innerHTML = '';
        rowIndex = 0;

        refreshAllocationVisibility();
        updateSummary();
    }

    supplierSelect.addEventListener('change', function () {
        const option = supplierSelect.selectedOptions[0];
        const supplierCurrency = option?.dataset.currency || 'KES';

        currencyInput.value = supplierCurrency.toUpperCase();

        rebuildAllocations();
    });

    currencyInput.addEventListener('input', function () {
        rebuildAllocations();
    });

    paymentAmount.addEventListener('input', updateSummary);

    addAllocationButton.addEventListener('click', function () {
        addAllocation();
    });

    paymentMethod.addEventListener('change', function () {
        const method = paymentMethod.value;

        const bankFields = [
            document.getElementById('bank_name'),
            document.getElementById('bank_account_reference')
        ];

        const chequeFields = [
            document.getElementById('cheque_number'),
            document.getElementById('cheque_date')
        ];

        const mpesaField = document.getElementById('mpesa_transaction_code');
        const cardField = document.getElementById('card_reference');

        bankFields.forEach(field => {
            field.closest('div').classList.toggle(
                'opacity-50',
                method !== 'bank_transfer'
            );
        });

        chequeFields.forEach(field => {
            field.closest('div').classList.toggle(
                'opacity-50',
                method !== 'cheque'
            );
        });

        mpesaField.closest('div').classList.toggle(
            'opacity-50',
            method !== 'mpesa'
        );

        cardField.closest('div').classList.toggle(
            'opacity-50',
            method !== 'card'
        );
    });

    // Restore allocations after validation errors.
    if (Array.isArray(oldAllocations) && oldAllocations.length > 0) {
        oldAllocations.forEach(allocation => {
            addAllocation(
                allocation.supplier_invoice_id || '',
                allocation.allocated_amount || ''
            );
        });
    } else {
        refreshAllocationVisibility();
    }

    paymentMethod.dispatchEvent(new Event('change'));
    updateSummary();

    if (window.lucide) {
        window.lucide.createIcons();
    }
});
</script>
@endsection
