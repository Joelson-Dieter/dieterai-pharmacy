@extends('layouts.app')

@section('title', 'Edit Supplier Payment')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Edit Supplier Payment</h1>
            <p class="mt-1 text-sm text-slate-500">
                Update payment {{ $payment->payment_number }} and its invoice allocations.
            </p>
        </div>

        <a href="{{ route('supplier-payments.show', $payment) }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Payment
        </a>
    </div>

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

    @if($payment->status !== 'draft')
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
            This payment is no longer a draft and cannot be edited.
        </div>
    @else

    <form method="POST"
          action="{{ route('supplier-payments.update', $payment) }}"
          id="paymentForm"
          class="space-y-6">

        @csrf
        @method('PUT')

        {{-- Payment Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Payment Information</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Update the supplier and payment transaction details.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2 xl:grid-cols-3">

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Payment Number
                    </label>
                    <input type="text"
                           value="{{ $payment->payment_number }}"
                           readonly
                           class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-semibold text-slate-600">
                </div>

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
                                    @selected(old('supplier_id', $payment->supplier_id) == $supplier->id)>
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
                           value="{{ old('payment_date', $payment->payment_date?->format('Y-m-d')) }}"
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
                        <option value="cash" @selected(old('payment_method', $payment->payment_method) === 'cash')>Cash</option>
                        <option value="bank_transfer" @selected(old('payment_method', $payment->payment_method) === 'bank_transfer')>Bank Transfer</option>
                        <option value="cheque" @selected(old('payment_method', $payment->payment_method) === 'cheque')>Cheque</option>
                        <option value="mpesa" @selected(old('payment_method', $payment->payment_method) === 'mpesa')>M-Pesa</option>
                        <option value="card" @selected(old('payment_method', $payment->payment_method) === 'card')>Card</option>
                        <option value="other" @selected(old('payment_method', $payment->payment_method) === 'other')>Other</option>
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
                           value="{{ old('amount', $payment->amount) }}"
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
                           value="{{ old('currency', $payment->currency ?? 'KES') }}"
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
                           value="{{ old('exchange_rate', $payment->exchange_rate ?? '1.000000') }}"
                           min="0.000001" step="0.000001" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                    @error('exchange_rate')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        {{-- Transaction References --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Transaction Reference</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Update bank, cheque, M-Pesa or other payment references.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2 xl:grid-cols-3">

                <div>
                    <label for="payment_reference" class="mb-1.5 block text-sm font-medium text-slate-700">
                        General Payment Reference
                    </label>
                    <input type="text" name="payment_reference" id="payment_reference"
                           value="{{ old('payment_reference', $payment->payment_reference) }}"
                           maxlength="150"
                           placeholder="Transaction or receipt reference"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                </div>

                <div>
                    <label for="bank_name" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Bank Name
                    </label>
                    <input type="text" name="bank_name" id="bank_name"
                           value="{{ old('bank_name', $payment->bank_name) }}"
                           maxlength="150"
                           placeholder="e.g. KCB Bank"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                </div>

                <div>
                    <label for="bank_account_reference" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Bank Account Reference
                    </label>
                    <input type="text" name="bank_account_reference" id="bank_account_reference"
                           value="{{ old('bank_account_reference', $payment->bank_account_reference) }}"
                           maxlength="150"
                           placeholder="Account or transfer reference"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                </div>

                <div>
                    <label for="cheque_number" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Cheque Number
                    </label>
                    <input type="text" name="cheque_number" id="cheque_number"
                           value="{{ old('cheque_number', $payment->cheque_number) }}"
                           maxlength="100"
                           placeholder="Cheque number"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                </div>

                <div>
                    <label for="cheque_date" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Cheque Date
                    </label>
                    <input type="date" name="cheque_date" id="cheque_date"
                           value="{{ old('cheque_date', $payment->cheque_date?->format('Y-m-d')) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                </div>

                <div>
                    <label for="mpesa_transaction_code" class="mb-1.5 block text-sm font-medium text-slate-700">
                        M-Pesa Transaction Code
                    </label>
                    <input type="text" name="mpesa_transaction_code" id="mpesa_transaction_code"
                           value="{{ old('mpesa_transaction_code', $payment->mpesa_transaction_code) }}"
                           maxlength="100"
                           placeholder="M-Pesa transaction code"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                </div>

                <div>
                    <label for="card_reference" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Card Reference
                    </label>
                    <input type="text" name="card_reference" id="card_reference"
                           value="{{ old('card_reference', $payment->card_reference) }}"
                           maxlength="150"
                           placeholder="Card transaction reference"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20">
                </div>

            </div>
        </div>

        {{-- Invoice Allocations --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="flex flex-col gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Invoice Allocation</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Change how this payment is distributed across approved supplier invoices.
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
                    <p class="mt-2 text-sm font-medium text-slate-700">Select a supplier first</p>
                    <p class="mt-1 text-xs text-slate-500">
                        Approved invoices with outstanding balances will appear here.
                    </p>
                </div>

                <div id="noInvoicesMessage"
                     class="hidden rounded-lg border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center">
                    <i data-lucide="file-check" class="mx-auto h-8 w-8 text-slate-400"></i>
                    <p class="mt-2 text-sm font-medium text-slate-700">No outstanding invoices found</p>
                    <p class="mt-1 text-xs text-slate-500">
                        This supplier has no eligible invoices in the selected currency.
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
                            <tbody id="allocationRows" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Payment Amount</p>
                        <p id="summaryPayment" class="mt-2 text-xl font-bold text-slate-800">KES 0.00</p>
                    </div>

                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Allocated Amount</p>
                        <p id="summaryAllocated" class="mt-2 text-xl font-bold text-slate-800">KES 0.00</p>
                    </div>

                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Unallocated Amount</p>
                        <p id="summaryUnallocated" class="mt-2 text-xl font-bold text-slate-800">KES 0.00</p>
                    </div>
                </div>

                <p id="allocationWarning"
                   class="mt-4 hidden rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800"></p>

                <p class="mt-4 text-xs leading-5 text-slate-500">
                    Editing a draft does not change supplier invoice balances. Allocations are applied only
                    when the payment is posted.
                </p>

            </div>
        </div>

        {{-- Additional Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Additional Information</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Update the description and payment notes.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">
                <div>
                    <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Description
                    </label>
                    <textarea name="description" id="description" rows="3" maxlength="255"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20"
                              placeholder="Brief description of this payment...">{{ old('description', $payment->description) }}</textarea>
                </div>

                <div>
                    <label for="notes" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Payment Notes
                    </label>
                    <textarea name="notes" id="notes" rows="3"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20"
                              placeholder="Additional payment information...">{{ old('notes', $payment->notes) }}</textarea>
                </div>

                <div class="md:col-span-2">
                    <label for="internal_notes" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Internal Notes
                    </label>
                    <textarea name="internal_notes" id="internal_notes" rows="3"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20"
                              placeholder="Internal remarks not intended for the supplier...">{{ old('internal_notes', $payment->internal_notes) }}</textarea>
                </div>
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
            <a href="{{ route('supplier-payments.show', $payment) }}"
               class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-6 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="save" class="h-4 w-4"></i>
                Update Payment Draft
            </button>
        </div>

    </form>
    @endif

</div>

@php
    $invoiceOptions = $invoices->map(function ($invoice) {
        return [
            'id' => (int) $invoice->id,
            'supplier_id' => (int) $invoice->supplier_id,
            'number' => $invoice->invoice_number,
            'currency' => $invoice->currency,
            'total' => (float) $invoice->grand_total,
            'paid' => (float) $invoice->paid_amount,
            'balance' => (float) $invoice->balance_due,
        ];
    })->values()->all();

    $existingAllocations = $payment->allocations->map(function ($allocation) {
        return [
            'supplier_invoice_id' => (int) $allocation->supplier_invoice_id,
            'allocated_amount' => (float) $allocation->allocated_amount,
        ];
    })->values()->all();

    $oldAllocations = old('allocations', $existingAllocations);
@endphp

<script>
document.addEventListener('DOMContentLoaded', function () {
    const invoices = @json($invoiceOptions);
    const oldAllocations = @json($oldAllocations);

    const supplierSelect = document.getElementById('supplier_id');
    const paymentAmount = document.getElementById('amount');
    const currencyInput = document.getElementById('currency');

    const allocationContainer = document.getElementById('allocationContainer');
    const allocationRows = document.getElementById('allocationRows');
    const noSupplierMessage = document.getElementById('noSupplierMessage');
    const noInvoicesMessage = document.getElementById('noInvoicesMessage');
    const addButton = document.getElementById('addAllocation');

    const summaryPayment = document.getElementById('summaryPayment');
    const summaryAllocated = document.getElementById('summaryAllocated');
    const summaryUnallocated = document.getElementById('summaryUnallocated');
    const warning = document.getElementById('allocationWarning');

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
        return String(value ?? '').replace(/[&<>"']/g, character => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[character]);
    }

    function supplierId() {
        return Number(supplierSelect.value || 0);
    }

    function eligibleInvoices() {
        return invoices.filter(invoice =>
            invoice.supplier_id === supplierId() &&
            invoice.currency.toUpperCase() === currency() &&
            invoice.balance > 0
        );
    }

    function allocatedTotal() {
        let total = 0;

        allocationRows.querySelectorAll('.allocation-amount').forEach(input => {
            total += Number(input.value || 0);
        });

        return Math.round(total * 100) / 100;
    }

    function updateSummary() {
        const amount = Number(paymentAmount.value || 0);
        const allocated = allocatedTotal();
        const unallocated = Math.max(0, amount - allocated);

        summaryPayment.textContent = currency() + ' ' + money(amount);
        summaryAllocated.textContent = currency() + ' ' + money(allocated);
        summaryUnallocated.textContent = currency() + ' ' + money(unallocated);

        warning.classList.add('hidden');
        warning.textContent = '';

        if (allocated > amount + 0.001) {
            warning.textContent = 'The invoice allocations exceed the payment amount. Reduce the allocations before saving.';
            warning.classList.remove('hidden');
        } else if (amount > 0 && allocated > 0 && unallocated > 0.001) {
            warning.textContent = 'Some funds will remain unallocated and will not reduce any invoice balance.';
            warning.classList.remove('hidden');
        }
    }

    function refreshVisibility() {
        const hasSupplier = supplierId() > 0;
        const hasInvoices = eligibleInvoices().length > 0;

        noSupplierMessage.classList.toggle('hidden', hasSupplier);
        noInvoicesMessage.classList.toggle('hidden', !hasSupplier || hasInvoices);
        allocationContainer.classList.toggle('hidden', !hasSupplier || !hasInvoices);

        addButton.disabled = !hasSupplier || !hasInvoices;
        addButton.classList.toggle('opacity-50', addButton.disabled);
        addButton.classList.toggle('cursor-not-allowed', addButton.disabled);
    }

    function optionsFor(currentId = 0, currentRow = null) {
        const usedIds = Array.from(
            allocationRows.querySelectorAll('.allocation-row')
        )
        .filter(row => row !== currentRow)
        .map(row => Number(row.querySelector('.invoice-select').value))
        .filter(Boolean);

        return `
            <option value="">Select invoice</option>
            ${eligibleInvoices()
                .filter(invoice => !usedIds.includes(invoice.id) || invoice.id === Number(currentId))
                .map(invoice => `
                    <option value="${invoice.id}" ${invoice.id === Number(currentId) ? 'selected' : ''}>
                        ${escapeHtml(invoice.number)} — Balance: ${escapeHtml(invoice.currency)} ${money(invoice.balance)}
                    </option>
                `).join('')}
        `;
    }

    function updateInvoiceRow(row) {
        const invoiceId = Number(row.querySelector('.invoice-select').value);
        const invoice = invoices.find(item => item.id === invoiceId);

        const totalCell = row.querySelector('.invoice-total');
        const paidCell = row.querySelector('.invoice-paid');
        const balanceCell = row.querySelector('.invoice-balance');
        const amountInput = row.querySelector('.allocation-amount');

        if (!invoice) {
            totalCell.textContent = '—';
            paidCell.textContent = '—';
            balanceCell.textContent = '—';
            amountInput.removeAttribute('max');
            return;
        }

        totalCell.textContent = invoice.currency + ' ' + money(invoice.total);
        paidCell.textContent = invoice.currency + ' ' + money(invoice.paid);
        balanceCell.textContent = invoice.currency + ' ' + money(invoice.balance);
        amountInput.max = invoice.balance;
    }

    function refreshOptions() {
        allocationRows.querySelectorAll('.allocation-row').forEach(row => {
            const select = row.querySelector('.invoice-select');
            const selected = select.value;

            select.innerHTML = optionsFor(selected, row);
            select.value = selected;

            updateInvoiceRow(row);
        });
    }

    function addAllocation(invoiceId = '', amount = '') {
        if (!eligibleInvoices().length) {
            refreshVisibility();
            return;
        }

        const index = rowIndex++;
        const row = document.createElement('tr');
        row.className = 'allocation-row';

        row.innerHTML = `
            <td class="px-3 py-3">
                <select name="allocations[${index}][supplier_invoice_id]"
                        class="invoice-select w-full min-w-[200px] rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20"
                        required>
                    ${optionsFor(invoiceId)}
                </select>
            </td>
            <td class="invoice-total px-3 py-3 text-right whitespace-nowrap text-slate-600">—</td>
            <td class="invoice-paid px-3 py-3 text-right whitespace-nowrap text-slate-600">—</td>
            <td class="invoice-balance px-3 py-3 text-right whitespace-nowrap font-semibold text-slate-800">—</td>
            <td class="px-3 py-3">
                <input type="number"
                       name="allocations[${index}][allocated_amount]"
                       value="${escapeHtml(amount)}"
                       min="0.01" step="0.01"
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

        row.querySelector('.invoice-select').addEventListener('change', function () {
            updateInvoiceRow(row);
            refreshOptions();
            updateSummary();
        });

        row.querySelector('.allocation-amount').addEventListener('input', updateSummary);

        row.querySelector('.remove-allocation').addEventListener('click', function () {
            row.remove();
            refreshOptions();
            refreshVisibility();
            updateSummary();
        });

        updateInvoiceRow(row);
        refreshOptions();
        refreshVisibility();
        updateSummary();

        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    function clearAllocations() {
        allocationRows.innerHTML = '';
        rowIndex = 0;
        refreshVisibility();
        updateSummary();
    }

    supplierSelect.addEventListener('change', function () {
        const selected = supplierSelect.selectedOptions[0];
        currencyInput.value = (selected?.dataset.currency || 'KES').toUpperCase();
        clearAllocations();
    });

    currencyInput.addEventListener('input', function () {
        clearAllocations();
    });

    paymentAmount.addEventListener('input', updateSummary);

    addButton.addEventListener('click', function () {
        addAllocation();
    });

    // Restore existing allocations or submitted values after validation.
    if (Array.isArray(oldAllocations)) {
        oldAllocations.forEach(allocation => {
            addAllocation(
                allocation.supplier_invoice_id || '',
                allocation.allocated_amount || ''
            );
        });
    }

    refreshVisibility();
    updateSummary();

    if (window.lucide) {
        window.lucide.createIcons();
    }
});
</script>
@endsection
