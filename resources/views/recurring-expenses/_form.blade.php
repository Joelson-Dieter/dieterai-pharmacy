@php
    $isEdit = isset($recurringExpense);

    $selectedCategory = old(
        'expense_category_id',
        $recurringExpense->expense_category_id ?? ''
    );

    $selectedSupplier = old(
        'supplier_id',
        $recurringExpense->supplier_id ?? ''
    );

    $selectedFrequency = old(
        'frequency',
        $recurringExpense->frequency ?? 'monthly'
    );

    $selectedPayeeType = old(
        'payee_type',
        $recurringExpense->payee_type ?? 'other'
    );
@endphp

<div class="space-y-6">

    {{-- General Information --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-5 border-b border-slate-100 pb-4">
            <h2 class="text-base font-semibold text-slate-800">Expense Information</h2>
            <p class="mt-1 text-sm text-slate-500">
                Enter the expense category, payee and description.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">

            <div>
                <label for="expense_category_id" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Expense Category <span class="text-red-500">*</span>
                </label>
                <select name="expense_category_id"
                        id="expense_category_id"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    <option value="">Select Category</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $selectedCategory === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
                @error('expense_category_id')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="supplier_id" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Supplier (Optional)
                </label>
                <select name="supplier_id"
                        id="supplier_id"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    <option value="">No linked supplier</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected((string) $selectedSupplier === (string) $supplier->id)>
                            {{ $supplier->name }}
                        </option>
                    @endforeach
                </select>
                @error('supplier_id')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="payee_type" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Payee Type <span class="text-red-500">*</span>
                </label>
                <select name="payee_type"
                        id="payee_type"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    <option value="supplier" @selected($selectedPayeeType === 'supplier')>Supplier</option>
                    <option value="landlord" @selected($selectedPayeeType === 'landlord')>Landlord</option>
                    <option value="employee" @selected($selectedPayeeType === 'employee')>Employee</option>
                    <option value="government" @selected($selectedPayeeType === 'government')>Government</option>
                    <option value="other" @selected($selectedPayeeType === 'other')>Other</option>
                </select>
                @error('payee_type')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="payee_name" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Payee Name
                </label>
                <input type="text"
                       name="payee_name"
                       id="payee_name"
                       value="{{ old('payee_name', $recurringExpense->payee_name ?? '') }}"
                       maxlength="180"
                       placeholder="Enter landlord, employee or other payee name"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                @error('payee_name')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2 xl:col-span-1">
                <label for="reference_number" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Reference Number
                </label>
                <input type="text"
                       name="reference_number"
                       id="reference_number"
                       value="{{ old('reference_number', $recurringExpense->reference_number ?? '') }}"
                       maxlength="100"
                       placeholder="Contract or agreement reference"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                @error('reference_number')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2 xl:col-span-3">
                <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Expense Description <span class="text-red-500">*</span>
                </label>
                <input type="text"
                       name="description"
                       id="description"
                       value="{{ old('description', $recurringExpense->description ?? '') }}"
                       maxlength="255"
                       required
                       placeholder="e.g. Monthly pharmacy premises rent"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                @error('description')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </div>

    {{-- Financial Details --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-5 border-b border-slate-100 pb-4">
            <h2 class="text-base font-semibold text-slate-800">Financial Details</h2>
            <p class="mt-1 text-sm text-slate-500">
                Set the recurring amount and any applicable transaction tax rates.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">

            <div>
                <label for="currency" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Currency <span class="text-red-500">*</span>
                </label>
                <select name="currency"
                        id="currency"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    <option value="KES" @selected(old('currency', $recurringExpense->currency ?? 'KES') === 'KES')>KES - Kenyan Shilling</option>
                    <option value="USD" @selected(old('currency', $recurringExpense->currency ?? 'KES') === 'USD')>USD - US Dollar</option>
                    <option value="EUR" @selected(old('currency', $recurringExpense->currency ?? 'KES') === 'EUR')>EUR - Euro</option>
                    <option value="GBP" @selected(old('currency', $recurringExpense->currency ?? 'KES') === 'GBP')>GBP - Pound Sterling</option>
                </select>
                @error('currency')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="exchange_rate" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Exchange Rate <span class="text-red-500">*</span>
                </label>
                <input type="number"
                       name="exchange_rate"
                       id="exchange_rate"
                       value="{{ old('exchange_rate', $recurringExpense->exchange_rate ?? '1.000000') }}"
                       min="0.000001"
                       step="0.000001"
                       required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                <p class="mt-1 text-xs text-slate-400">Use 1.000000 for KES.</p>
                @error('exchange_rate')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="subtotal" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Amount Before Tax <span class="text-red-500">*</span>
                </label>
                <input type="number"
                       name="subtotal"
                       id="subtotal"
                       value="{{ old('subtotal', $recurringExpense->subtotal ?? '') }}"
                       min="0"
                       step="0.01"
                       required
                       placeholder="0.00"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                @error('subtotal')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="discount_amount" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Discount Amount
                </label>
                <input type="number"
                       name="discount_amount"
                       id="discount_amount"
                       value="{{ old('discount_amount', $recurringExpense->discount_amount ?? '0.00') }}"
                       min="0"
                       step="0.01"
                       placeholder="0.00"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                @error('discount_amount')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="vat_rate" class="mb-1.5 block text-sm font-medium text-slate-700">
                    VAT Rate (%)
                </label>
                <input type="number"
                       name="vat_rate"
                       id="vat_rate"
                       value="{{ old('vat_rate', $recurringExpense->vat_rate ?? '0') }}"
                       min="0"
                       max="100"
                       step="0.01"
                       placeholder="0"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                <p class="mt-1 text-xs text-slate-400">Enter the applicable rate for this expense.</p>
                @error('vat_rate')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="withholding_tax_rate" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Withholding Tax Rate (%)
                </label>
                <input type="number"
                       name="withholding_tax_rate"
                       id="withholding_tax_rate"
                       value="{{ old('withholding_tax_rate', $recurringExpense->withholding_tax_rate ?? '0') }}"
                       min="0"
                       max="100"
                       step="0.01"
                       placeholder="0"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                <p class="mt-1 text-xs text-slate-400">Enter only where applicable.</p>
                @error('withholding_tax_rate')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>

        <div class="mt-5 rounded-lg border border-blue-100 bg-blue-50 p-4">
            <div class="flex items-start gap-3">
                <i data-lucide="info" class="mt-0.5 h-5 w-5 text-[#1034A6]"></i>
                <div>
                    <p class="text-sm font-semibold text-blue-900">How recurring amounts work</p>
                    <p class="mt-1 text-sm text-blue-800">
                        Each generated expense is created as a draft using these financial details.
                        Review the draft before posting it or recording a payment. Tax rates are not automatically assumed.
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Schedule Details --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-5 border-b border-slate-100 pb-4">
            <h2 class="text-base font-semibold text-slate-800">Generation Schedule</h2>
            <p class="mt-1 text-sm text-slate-500">
                Define how often the expense should be generated.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">

            <div>
                <label for="frequency" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Frequency <span class="text-red-500">*</span>
                </label>
                <select name="frequency"
                        id="frequency"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @foreach($frequencies as $value => $label)
                        <option value="{{ $value }}" @selected($selectedFrequency === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                @error('frequency')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="interval_count" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Repeat Every <span class="text-red-500">*</span>
                </label>
                <input type="number"
                       name="interval_count"
                       id="interval_count"
                       value="{{ old('interval_count', $recurringExpense->interval_count ?? 1) }}"
                       min="1"
                       max="120"
                       step="1"
                       required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                <p class="mt-1 text-xs text-slate-400">For example, 1 = every month; 3 = every 3 months.</p>
                @error('interval_count')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="payment_due_days" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Payment Due After (Days) <span class="text-red-500">*</span>
                </label>
                <input type="number"
                       name="payment_due_days"
                       id="payment_due_days"
                       value="{{ old('payment_due_days', $recurringExpense->payment_due_days ?? 0) }}"
                       min="0"
                       max="365"
                       step="1"
                       required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                <p class="mt-1 text-xs text-slate-400">Number of days after generation date.</p>
                @error('payment_due_days')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="start_date" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Start Date <span class="text-red-500">*</span>
                </label>
                <input type="date"
                       name="start_date"
                       id="start_date"
                       value="{{ old('start_date', isset($recurringExpense) ? $recurringExpense->start_date?->format('Y-m-d') : now()->format('Y-m-d')) }}"
                       required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                @error('start_date')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="end_date" class="mb-1.5 block text-sm font-medium text-slate-700">
                    End Date
                </label>
                <input type="date"
                       name="end_date"
                       id="end_date"
                       value="{{ old('end_date', isset($recurringExpense) ? $recurringExpense->end_date?->format('Y-m-d') : '') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                <p class="mt-1 text-xs text-slate-400">Leave blank for an ongoing schedule.</p>
                @error('end_date')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </div>

    {{-- Notes --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-5 border-b border-slate-100 pb-4">
            <h2 class="text-base font-semibold text-slate-800">Additional Information</h2>
            <p class="mt-1 text-sm text-slate-500">
                Add notes to help with future review and processing.
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div>
                <label for="notes" class="mb-1.5 block text-sm font-medium text-slate-700">
                    General Notes
                </label>
                <textarea name="notes"
                          id="notes"
                          rows="4"
                          maxlength="5000"
                          placeholder="Additional information about this recurring expense..."
                          class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('notes', $recurringExpense->notes ?? '') }}</textarea>
                @error('notes')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="internal_notes" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Internal Notes
                </label>
                <textarea name="internal_notes"
                          id="internal_notes"
                          rows="4"
                          maxlength="5000"
                          placeholder="Internal comments for authorised staff..."
                          class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('internal_notes', $recurringExpense->internal_notes ?? '') }}</textarea>
                @error('internal_notes')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

</div>
