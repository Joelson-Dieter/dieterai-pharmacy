@extends('layouts.app')

@section('title', 'Receive Customer Payment')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Receive Customer Payment</h1>
            <p class="mt-1 text-sm text-slate-500">
                Record customer repayments and reduce outstanding credit balances.
            </p>
        </div>

        <a href="{{ route('customer-account-payments.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Payments
        </a>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            <div class="flex items-center gap-2">
                <i data-lucide="check-circle" class="h-4 w-4"></i>
                {{ session('success') }}
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <div class="flex items-center gap-2">
                <i data-lucide="alert-circle" class="h-4 w-4"></i>
                {{ session('error') }}
            </div>
        </div>
    @endif

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4">
            <p class="text-sm font-semibold text-red-800">Please correct the following errors:</p>
            <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-700">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Customer Selection --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-5">
            <h2 class="text-base font-semibold text-slate-800">Select Customer</h2>
            <p class="mt-1 text-sm text-slate-500">
                Select a customer to retrieve their outstanding credit sales.
            </p>
        </div>

        <form method="GET" action="{{ route('customer-account-payments.create') }}">
            <div class="flex flex-col sm:flex-row sm:items-end gap-4">
                <div class="flex-1">
                    <label for="customer_id" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Customer <span class="text-red-500">*</span>
                    </label>

                    <select name="customer_id"
                            id="customer_id"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">Select customer</option>

                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}"
                                @selected((string) request('customer_id', $selectedCustomer?->id) === (string) $customer->id)>
                                {{ $customer->full_name }}
                                @if($customer->phone)
                                    — {{ $customer->phone }}
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                    <i data-lucide="search" class="h-4 w-4"></i>
                    Load Outstanding Sales
                </button>
            </div>
        </form>
    </div>

    @if($selectedCustomer)

        {{-- Customer Account Summary --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2">
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-50">
                            <i data-lucide="user-round" class="h-5 w-5 text-[#1034A6]"></i>
                        </div>

                        <div>
                            <h2 class="text-base font-semibold text-slate-800">
                                {{ $selectedCustomer->full_name }}
                            </h2>
                            <p class="text-sm text-slate-500">
                                {{ $selectedCustomer->phone ?: 'No phone number' }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="text-left sm:text-right">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                        Customer Credit Limit
                    </p>
                    <p class="mt-1 text-lg font-bold text-slate-800">
                        KSh {{ number_format((float) $selectedCustomer->credit_limit, 2) }}
                    </p>
                </div>
            </div>

            @php
                $customerOutstanding = (float) $outstandingSales->sum('balance_due');
            @endphp

            <div class="mt-5 grid grid-cols-1 sm:grid-cols-3 gap-4">

                <div class="rounded-lg bg-slate-50 p-4">
                    <p class="text-xs font-medium text-slate-500">Outstanding Balance</p>
                    <p class="mt-2 text-xl font-bold text-red-600">
                        KSh {{ number_format($customerOutstanding, 2) }}
                    </p>
                </div>

                <div class="rounded-lg bg-slate-50 p-4">
                    <p class="text-xs font-medium text-slate-500">Outstanding Sales</p>
                    <p class="mt-2 text-xl font-bold text-slate-800">
                        {{ number_format($outstandingSales->count()) }}
                    </p>
                </div>

                <div class="rounded-lg bg-slate-50 p-4">
                    <p class="text-xs font-medium text-slate-500">Account Status</p>
                    <p class="mt-2 text-xl font-bold {{ $selectedCustomer->allow_credit ? 'text-green-600' : 'text-slate-600' }}">
                        {{ $selectedCustomer->allow_credit ? 'Credit Enabled' : 'Credit Disabled' }}
                    </p>
                </div>

            </div>
        </div>

        {{-- Outstanding Sales --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Outstanding Credit Sales</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Review the customer's unpaid sales before recording a repayment.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[750px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Sale Number</th>
                            <th class="px-5 py-3 font-semibold">Sale Date</th>
                            <th class="px-5 py-3 text-right font-semibold">Sale Total</th>
                            <th class="px-5 py-3 text-right font-semibold">Amount Paid</th>
                            <th class="px-5 py-3 text-right font-semibold">Balance Due</th>
                            <th class="px-5 py-3 font-semibold">Status</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse($outstandingSales as $sale)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-4 font-semibold text-[#1034A6]">
                                    {{ $sale->sale_number }}
                                </td>

                                <td class="px-5 py-4 text-slate-600">
                                    {{ $sale->sold_at?->format('d M Y') ?? $sale->created_at?->format('d M Y') ?? '—' }}
                                </td>

                                <td class="px-5 py-4 text-right text-slate-700">
                                    KSh {{ number_format((float) $sale->total_amount, 2) }}
                                </td>

                                <td class="px-5 py-4 text-right text-slate-700">
                                    KSh {{ number_format((float) $sale->amount_paid, 2) }}
                                </td>

                                <td class="px-5 py-4 text-right font-bold text-red-600">
                                    KSh {{ number_format((float) $sale->balance_due, 2) }}
                                </td>

                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold bg-amber-100 text-amber-800">
                                        {{ ucfirst(str_replace('_', ' ', $sale->payment_status)) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center">
                                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-green-50">
                                        <i data-lucide="check-circle" class="h-6 w-6 text-green-600"></i>
                                    </div>
                                    <h3 class="mt-3 text-sm font-semibold text-slate-800">
                                        No Outstanding Credit
                                    </h3>
                                    <p class="mt-1 text-sm text-slate-500">
                                        This customer has no unpaid credit sales to settle.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Record Payment --}}
        @if($outstandingSales->isNotEmpty())

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="mb-5">
                    <h2 class="text-base font-semibold text-slate-800">Record Customer Repayment</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Enter the actual amount received. The payment will be allocated to outstanding credit sales.
                    </p>
                </div>

                <form method="POST" action="{{ route('customer-account-payments.store') }}" class="space-y-5">
                    @csrf

                    <input type="hidden" name="customer_id" value="{{ $selectedCustomer->id }}">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                        {{-- Sale Allocation --}}
                        <div class="md:col-span-2">
                            <label for="pos_sale_id" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Allocate Payment To
                            </label>

                            <select name="pos_sale_id"
                                    id="pos_sale_id"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                                <option value="">All outstanding sales (oldest first)</option>

                                @foreach($outstandingSales as $sale)
                                    <option value="{{ $sale->id }}"
                                        @selected((string) old('pos_sale_id') === (string) $sale->id)>
                                        {{ $sale->sale_number }}
                                        — Balance: KSh {{ number_format((float) $sale->balance_due, 2) }}
                                    </option>
                                @endforeach
                            </select>

                            <p class="mt-1.5 text-xs text-slate-400">
                                Leave this blank to automatically settle the oldest outstanding sales first.
                            </p>
                        </div>

                        {{-- Payment Method --}}
                        <div>
                            <label for="payment_method" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Payment Method <span class="text-red-500">*</span>
                            </label>

                            <select name="payment_method"
                                    id="payment_method"
                                    required
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                                <option value="">Select payment method</option>
                                <option value="cash" @selected(old('payment_method') === 'cash')>Cash</option>
                                <option value="mpesa" @selected(old('payment_method') === 'mpesa')>M-Pesa</option>
                                <option value="card" @selected(old('payment_method') === 'card')>Card</option>
                                <option value="bank_transfer" @selected(old('payment_method') === 'bank_transfer')>Bank Transfer</option>
                                <option value="other" @selected(old('payment_method') === 'other')>Other</option>
                            </select>
                        </div>

                        {{-- Amount --}}
                        <div>
                            <label for="amount" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Amount Received (KSh) <span class="text-red-500">*</span>
                            </label>

                            <input type="number"
                                   name="amount"
                                   id="amount"
                                   value="{{ old('amount') }}"
                                   min="0.01"
                                   max="{{ number_format($customerOutstanding, 2, '.', '') }}"
                                   step="0.01"
                                   required
                                   placeholder="Enter amount received"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">

                            <p class="mt-1.5 text-xs text-slate-400">
                                Maximum outstanding balance: KSh {{ number_format($customerOutstanding, 2) }}
                            </p>
                        </div>

                        {{-- Transaction Reference --}}
                        <div>
                            <label for="transaction_reference" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Transaction Reference
                            </label>

                            <input type="text"
                                   name="transaction_reference"
                                   id="transaction_reference"
                                   value="{{ old('transaction_reference') }}"
                                   maxlength="150"
                                   placeholder="e.g. M-Pesa transaction code"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        </div>

                        {{-- Provider Reference --}}
                        <div>
                            <label for="provider_reference" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Provider Reference
                            </label>

                            <input type="text"
                                   name="provider_reference"
                                   id="provider_reference"
                                   value="{{ old('provider_reference') }}"
                                   maxlength="150"
                                   placeholder="Optional provider reference"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        </div>

                        {{-- Payer Reference --}}
                        <div>
                            <label for="payer_reference" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Payer Reference
                            </label>

                            <input type="text"
                                   name="payer_reference"
                                   id="payer_reference"
                                   value="{{ old('payer_reference') }}"
                                   maxlength="100"
                                   placeholder="Optional payer or account reference"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        </div>

                        {{-- Notes --}}
                        <div class="md:col-span-2">
                            <label for="notes" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Notes
                            </label>

                            <textarea name="notes"
                                      id="notes"
                                      rows="3"
                                      placeholder="Optional payment notes..."
                                      class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('notes') }}</textarea>
                        </div>

                    </div>

                    {{-- Payment Information --}}
                    <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                        <div class="flex items-start gap-3">
                            <i data-lucide="info" class="mt-0.5 h-5 w-5 shrink-0 text-[#1034A6]"></i>
                            <div>
                                <p class="text-sm font-semibold text-blue-900">Payment Allocation</p>
                                <p class="mt-1 text-sm text-blue-800">
                                    The amount received will be allocated against the selected sale or, if no sale is selected,
                                    against the customer's oldest outstanding sales first.
                                    Fully settled sales will move from Credit to Completed.
                                    Partially settled sales will remain under Credit with an updated balance.
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 border-t border-slate-100 pt-5">

                        <a href="{{ route('customer-account-payments.index') }}"
                           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                            Cancel
                        </a>

                        <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-6 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2"
                                onclick="return confirm('Confirm that you have received this customer payment?')">
                            <i data-lucide="check-circle" class="h-4 w-4"></i>
                            Record Payment
                        </button>

                    </div>

                </form>
            </div>

        @endif

    @else

        {{-- No Customer Selected --}}
        <div class="rounded-xl border border-dashed border-slate-300 bg-white px-5 py-14 text-center shadow-sm">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-blue-50">
                <i data-lucide="users" class="h-7 w-7 text-[#1034A6]"></i>
            </div>

            <h3 class="mt-4 text-base font-semibold text-slate-800">
                Select a Customer to Continue
            </h3>

            <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">
                Choose a customer above to view their outstanding credit sales and record a repayment.
            </p>
        </div>

    @endif

</div>

{{-- Payment Method Reference Guidance --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const method = document.getElementById('payment_method');
    const transactionReference = document.getElementById('transaction_reference');

    if (!method || !transactionReference) {
        return;
    }

    function updateReferenceHint() {
        const selectedMethod = method.value;

        if (selectedMethod === 'mpesa') {
            transactionReference.placeholder = 'Enter M-Pesa transaction code';
        } else if (selectedMethod === 'bank_transfer') {
            transactionReference.placeholder = 'Enter bank transaction reference';
        } else if (selectedMethod === 'card') {
            transactionReference.placeholder = 'Enter card transaction reference if available';
        } else {
            transactionReference.placeholder = 'Optional transaction reference';
        }
    }

    method.addEventListener('change', updateReferenceHint);
    updateReferenceHint();
});
</script>
@endsection
