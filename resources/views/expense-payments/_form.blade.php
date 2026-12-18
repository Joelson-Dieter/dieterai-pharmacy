@php
    $isEdit = isset($payment);

    $selectedMethod = old(
        'payment_method',
        $payment->payment_method ?? 'cash'
    );

    $cashAmount = old('amount', $payment->amount ?? '');
    $whtAmount = old('withholding_tax_amount', $payment->withholding_tax_amount ?? '0.00');
@endphp

<div class="space-y-6">

    {{-- Payment Information --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-800">Payment Information</h2>
        <p class="mt-1 text-xs text-slate-500">
            Enter the date, method and amount of this payment.
        </p>

        <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2">

            <div>
                <label for="payment_date" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    Payment Date <span class="text-red-500">*</span>
                </label>
                <input type="date" name="payment_date" id="payment_date"
                    value="{{ old('payment_date', isset($payment) ? $payment->payment_date?->format('Y-m-d') : now()->format('Y-m-d')) }}"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                @error('payment_date')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="payment_method" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    Payment Method <span class="text-red-500">*</span>
                </label>
                <select name="payment_method" id="payment_method" required
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    <option value="cash" @selected($selectedMethod === 'cash')>Cash</option>
                    <option value="bank_transfer" @selected($selectedMethod === 'bank_transfer')>Bank Transfer</option>
                    <option value="mpesa" @selected($selectedMethod === 'mpesa')>M-Pesa</option>
                    <option value="cheque" @selected($selectedMethod === 'cheque')>Cheque</option>
                    <option value="card" @selected($selectedMethod === 'card')>Card</option>
                </select>
                @error('payment_method')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="amount" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    Cash Amount ({{ $expense->currency }})
                </label>
                <input type="number" name="amount" id="amount" min="0" step="0.01"
                    value="{{ $cashAmount }}" placeholder="0.00"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                @error('amount')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="withholding_tax_amount" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    WHT Withheld ({{ $expense->currency }})
                </label>
                <input type="number" name="withholding_tax_amount" id="withholding_tax_amount"
                    min="0" step="0.01" value="{{ $whtAmount }}"
                    placeholder="0.00"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                @error('withholding_tax_amount')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-xs text-slate-400">
                    Enter the WHT amount withheld from the supplier payment, if applicable.
                </p>
            </div>

            <div class="md:col-span-2">
                <label for="description" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    Payment Description
                </label>
                <input type="text" name="description" id="description"
                    value="{{ old('description', $payment->description ?? '') }}"
                    placeholder="e.g. December rent payment"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                @error('description')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    {{-- Payment References --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-800">Payment References</h2>
        <p class="mt-1 text-xs text-slate-500">
            Capture the transaction details for reconciliation and audit purposes.
        </p>

        <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2">

            <div>
                <label for="payment_reference" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    General Reference
                </label>
                <input type="text" name="payment_reference" id="payment_reference"
                    value="{{ old('payment_reference', $payment->payment_reference ?? '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                @error('payment_reference')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="mpesa_transaction_code" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    M-Pesa Transaction Code
                </label>
                <input type="text" name="mpesa_transaction_code" id="mpesa_transaction_code"
                    value="{{ old('mpesa_transaction_code', $payment->mpesa_transaction_code ?? '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                @error('mpesa_transaction_code')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="bank_name" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    Bank Name
                </label>
                <input type="text" name="bank_name" id="bank_name"
                    value="{{ old('bank_name', $payment->bank_name ?? '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                @error('bank_name')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="bank_account_reference" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    Bank Account / Transaction Reference
                </label>
                <input type="text" name="bank_account_reference" id="bank_account_reference"
                    value="{{ old('bank_account_reference', $payment->bank_account_reference ?? '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                @error('bank_account_reference')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="cheque_number" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    Cheque Number
                </label>
                <input type="text" name="cheque_number" id="cheque_number"
                    value="{{ old('cheque_number', $payment->cheque_number ?? '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                @error('cheque_number')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="cheque_date" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    Cheque Date
                </label>
                <input type="date" name="cheque_date" id="cheque_date"
                    value="{{ old('cheque_date', isset($payment) ? $payment->cheque_date?->format('Y-m-d') : '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                @error('cheque_date')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="card_reference" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    Card Reference
                </label>
                <input type="text" name="card_reference" id="card_reference"
                    value="{{ old('card_reference', $payment->card_reference ?? '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                @error('card_reference')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    {{-- Notes --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-800">Additional Notes</h2>

        <div class="mt-4 space-y-4">
            <div>
                <label for="notes" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    Notes
                </label>
                <textarea name="notes" id="notes" rows="3"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('notes', $payment->notes ?? '') }}</textarea>
                @error('notes')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="internal_notes" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    Internal Notes
                </label>
                <textarea name="internal_notes" id="internal_notes" rows="2"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('internal_notes', $payment->internal_notes ?? '') }}</textarea>
                @error('internal_notes')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    {{-- Settlement Preview --}}
    <div class="rounded-xl border border-blue-100 bg-blue-50 p-4">
        <div class="flex items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold text-blue-800">Total Settlement</p>
                <p class="mt-1 text-xs text-blue-700">
                    Cash amount plus WHT withheld.
                </p>
            </div>
            <p id="settlement-preview" class="text-lg font-bold text-blue-900">
                {{ $expense->currency }} {{ number_format((float) $cashAmount + (float) $whtAmount, 2) }}
            </p>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const amount = document.getElementById('amount');
            const wht = document.getElementById('withholding_tax_amount');
            const preview = document.getElementById('settlement-preview');
            const currency = @json($expense->currency);

            function updateSettlement() {
                const cashAmount = parseFloat(amount.value) || 0;
                const whtAmount = parseFloat(wht.value) || 0;
                const total = cashAmount + whtAmount;

                preview.textContent = currency + ' ' + total.toLocaleString('en-KE', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            amount.addEventListener('input', updateSettlement);
            wht.addEventListener('input', updateSettlement);
            updateSettlement();
        });
    </script>

</div>
