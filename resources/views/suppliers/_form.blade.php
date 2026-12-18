@php
    $isEditing = isset($supplier) && $supplier;

    $supplierTypes = [
        'distributor' => 'Distributor',
        'manufacturer' => 'Manufacturer',
        'wholesaler' => 'Wholesaler',
        'retailer' => 'Retailer',
        'importer' => 'Importer',
        'other' => 'Other',
    ];

    $paymentMethods = [
        'cash' => 'Cash',
        'bank_transfer' => 'Bank Transfer',
        'mpesa' => 'M-Pesa',
        'cheque' => 'Cheque',
        'credit' => 'Credit',
        'other' => 'Other',
    ];

    $inputClass = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10';

    $labelClass = 'mb-1.5 block text-sm font-medium text-slate-700';

    $sectionClass = 'overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm';
@endphp

<div class="space-y-6">

    {{-- Supplier Identification --}}
    <div class="{{ $sectionClass }}">
        <div class="border-b border-slate-200 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#1034A6]/10">
                    <i data-lucide="building-2" class="h-5 w-5 text-[#1034A6]"></i>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Supplier Identification</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Basic supplier identity and classification.
                    </p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">

            <div>
                <label class="{{ $labelClass }}">Supplier Name <span class="text-red-500">*</span></label>
                <input
                    type="text"
                    name="name"
                    value="{{ old('name', $supplier->name ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="Enter registered supplier name"
                    maxlength="255"
                    required
                >
                @error('name')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">Trading Name</label>
                <input
                    type="text"
                    name="trading_name"
                    value="{{ old('trading_name', $supplier->trading_name ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="Trading or business name"
                    maxlength="255"
                >
                @error('trading_name')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">Supplier Type <span class="text-red-500">*</span></label>
                <select name="supplier_type" class="{{ $inputClass }}" required>
                    @foreach($supplierTypes as $value => $label)
                        <option value="{{ $value }}"
                            @selected(old('supplier_type', $supplier->supplier_type ?? 'distributor') === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                @error('supplier_type')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">Supplier Code</label>
                <input
                    type="text"
                    value="{{ $supplier->code ?? 'Automatically generated on registration' }}"
                    class="{{ $inputClass }} bg-slate-50 text-slate-500"
                    readonly
                >
                <p class="mt-1 text-xs text-slate-400">
                    The system automatically assigns the supplier code.
                </p>
            </div>

        </div>
    </div>

    {{-- Business Registration and Tax --}}
    <div class="{{ $sectionClass }}">
        <div class="border-b border-slate-200 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#1034A6]/10">
                    <i data-lucide="file-check" class="h-5 w-5 text-[#1034A6]"></i>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Business Registration & Tax</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Business registration and Kenya Revenue Authority information.
                    </p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">

            <div>
                <label class="{{ $labelClass }}">Business Registration Number</label>
                <input
                    type="text"
                    name="registration_number"
                    value="{{ old('registration_number', $supplier->registration_number ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="Business registration number"
                    maxlength="100"
                >
                @error('registration_number')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">KRA PIN</label>
                <input
                    type="text"
                    name="kra_pin"
                    value="{{ old('kra_pin', $supplier->kra_pin ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="e.g. A001234567B"
                    maxlength="30"
                >
                @error('kra_pin')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">VAT Registration</label>
                <select name="is_vat_registered" class="{{ $inputClass }}">
                    <option value="0" @selected(!old('is_vat_registered', $supplier->is_vat_registered ?? false))>
                        Not VAT Registered
                    </option>
                    <option value="1" @selected((bool) old('is_vat_registered', $supplier->is_vat_registered ?? false))>
                        VAT Registered
                    </option>
                </select>
                @error('is_vat_registered')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">VAT Registration Number</label>
                <input
                    type="text"
                    name="vat_number"
                    value="{{ old('vat_number', $supplier->vat_number ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="VAT registration number"
                    maxlength="50"
                >
                @error('vat_number')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </div>

    {{-- Primary Contact Information --}}
    <div class="{{ $sectionClass }}">
        <div class="border-b border-slate-200 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#1034A6]/10">
                    <i data-lucide="contact" class="h-5 w-5 text-[#1034A6]"></i>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Primary Contact Information</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Main person responsible for supplier communication.
                    </p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">

            <div>
                <label class="{{ $labelClass }}">Contact Person</label>
                <input
                    type="text"
                    name="contact_person"
                    value="{{ old('contact_person', $supplier->contact_person ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="Full name"
                    maxlength="255"
                >
                @error('contact_person')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">Designation</label>
                <input
                    type="text"
                    name="contact_designation"
                    value="{{ old('contact_designation', $supplier->contact_designation ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="e.g. Sales Manager"
                    maxlength="150"
                >
                @error('contact_designation')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">Email Address</label>
                <input
                    type="email"
                    name="email"
                    value="{{ old('email', $supplier->email ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="supplier@example.com"
                    maxlength="255"
                >
                @error('email')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">Primary Phone</label>
                <input
                    type="text"
                    name="phone"
                    value="{{ old('phone', $supplier->phone ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="e.g. 0712 345 678"
                    maxlength="30"
                >
                @error('phone')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">Alternative Phone</label>
                <input
                    type="text"
                    name="alternative_phone"
                    value="{{ old('alternative_phone', $supplier->alternative_phone ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="Alternative telephone number"
                    maxlength="30"
                >
                @error('alternative_phone')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">Website</label>
                <input
                    type="url"
                    name="website"
                    value="{{ old('website', $supplier->website ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="https://www.example.com"
                    maxlength="255"
                >
                @error('website')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </div>

    {{-- Supplier Location --}}
    <div class="{{ $sectionClass }}">
        <div class="border-b border-slate-200 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#1034A6]/10">
                    <i data-lucide="map-pin" class="h-5 w-5 text-[#1034A6]"></i>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Supplier Location</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Physical and postal address information.
                    </p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">

            <div>
                <label class="{{ $labelClass }}">Country <span class="text-red-500">*</span></label>
                <input
                    type="text"
                    name="country"
                    value="{{ old('country', $supplier->country ?? 'Kenya') }}"
                    class="{{ $inputClass }}"
                    maxlength="100"
                    required
                >
                @error('country')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">County</label>
                <input
                    type="text"
                    name="county"
                    value="{{ old('county', $supplier->county ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="e.g. Nairobi"
                    maxlength="100"
                >
                @error('county')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">Town / City</label>
                <input
                    type="text"
                    name="town"
                    value="{{ old('town', $supplier->town ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="Town or city"
                    maxlength="100"
                >
                @error('town')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">Postal Code</label>
                <input
                    type="text"
                    name="postal_code"
                    value="{{ old('postal_code', $supplier->postal_code ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="Postal code"
                    maxlength="20"
                >
                @error('postal_code')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="md:col-span-2">
                <label class="{{ $labelClass }}">Physical Address</label>
                <textarea
                    name="physical_address"
                    rows="3"
                    class="{{ $inputClass }}"
                    placeholder="Building, street, road and other physical address details"
                >{{ old('physical_address', $supplier->physical_address ?? '') }}</textarea>
                @error('physical_address')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="md:col-span-2">
                <label class="{{ $labelClass }}">Postal Address</label>
                <input
                    type="text"
                    name="postal_address"
                    value="{{ old('postal_address', $supplier->postal_address ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="P.O. Box address"
                    maxlength="255"
                >
                @error('postal_address')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </div>

    {{-- Payment and Credit Arrangements --}}
    <div class="{{ $sectionClass }}">
        <div class="border-b border-slate-200 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#1034A6]/10">
                    <i data-lucide="wallet" class="h-5 w-5 text-[#1034A6]"></i>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Payment & Credit Arrangements</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Configure supplier payment terms and credit limits.
                    </p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">

            <div>
                <label class="{{ $labelClass }}">Payment Terms (Days) <span class="text-red-500">*</span></label>
                <input
                    type="number"
                    name="payment_terms_days"
                    value="{{ old('payment_terms_days', $supplier->payment_terms_days ?? 0) }}"
                    class="{{ $inputClass }}"
                    min="0"
                    max="3650"
                    required
                >
                <p class="mt-1 text-xs text-slate-400">
                    Number of days allowed before payment is due. Use 0 for immediate payment.
                </p>
                @error('payment_terms_days')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">Credit Limit <span class="text-red-500">*</span></label>
                <input
                    type="number"
                    name="credit_limit"
                    value="{{ old('credit_limit', $supplier->credit_limit ?? '0.00') }}"
                    class="{{ $inputClass }}"
                    min="0"
                    step="0.01"
                    required
                >
                @error('credit_limit')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">Currency <span class="text-red-500">*</span></label>
                <select name="currency" class="{{ $inputClass }}" required>
                    <option value="KES" @selected(old('currency', $supplier->currency ?? 'KES') === 'KES')>
                        KES - Kenyan Shilling
                    </option>
                    <option value="USD" @selected(old('currency', $supplier->currency ?? 'KES') === 'USD')>
                        USD - US Dollar
                    </option>
                    <option value="EUR" @selected(old('currency', $supplier->currency ?? 'KES') === 'EUR')>
                        EUR - Euro
                    </option>
                    <option value="GBP" @selected(old('currency', $supplier->currency ?? 'KES') === 'GBP')>
                        GBP - British Pound
                    </option>
                </select>
                @error('currency')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">Preferred Payment Method</label>
                <select name="preferred_payment_method" class="{{ $inputClass }}">
                    <option value="">Select payment method</option>
                    @foreach($paymentMethods as $value => $label)
                        <option value="{{ $value }}"
                            @selected(old('preferred_payment_method', $supplier->preferred_payment_method ?? '') === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                @error('preferred_payment_method')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </div>

    {{-- Banking Information --}}
    <div class="{{ $sectionClass }}">
        <div class="border-b border-slate-200 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#1034A6]/10">
                    <i data-lucide="landmark" class="h-5 w-5 text-[#1034A6]"></i>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Banking Information</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Supplier bank account details for payments.
                    </p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">

            <div>
                <label class="{{ $labelClass }}">Bank Name</label>
                <input
                    type="text"
                    name="bank_name"
                    value="{{ old('bank_name', $supplier->bank_name ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="Bank name"
                    maxlength="150"
                >
                @error('bank_name')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">Bank Branch</label>
                <input
                    type="text"
                    name="bank_branch"
                    value="{{ old('bank_branch', $supplier->bank_branch ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="Branch name"
                    maxlength="150"
                >
                @error('bank_branch')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">Account Name</label>
                <input
                    type="text"
                    name="bank_account_name"
                    value="{{ old('bank_account_name', $supplier->bank_account_name ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="Account holder name"
                    maxlength="255"
                >
                @error('bank_account_name')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">Account Number</label>
                <input
                    type="text"
                    name="bank_account_number"
                    value="{{ old('bank_account_number', $supplier->bank_account_number ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="Bank account number"
                    maxlength="100"
                >
                @error('bank_account_number')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </div>

    {{-- M-Pesa Information --}}
    <div class="{{ $sectionClass }}">
        <div class="border-b border-slate-200 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#1034A6]/10">
                    <i data-lucide="smartphone" class="h-5 w-5 text-[#1034A6]"></i>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-slate-800">M-Pesa Payment Information</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Supplier Paybill, Till and payment reference details.
                    </p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">

            <div>
                <label class="{{ $labelClass }}">M-Pesa Paybill Number</label>
                <input
                    type="text"
                    name="mpesa_paybill"
                    value="{{ old('mpesa_paybill', $supplier->mpesa_paybill ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="Paybill number"
                    maxlength="50"
                >
                @error('mpesa_paybill')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">Account Reference</label>
                <input
                    type="text"
                    name="mpesa_account_reference"
                    value="{{ old('mpesa_account_reference', $supplier->mpesa_account_reference ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="Account or payment reference"
                    maxlength="100"
                >
                @error('mpesa_account_reference')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">M-Pesa Till Number</label>
                <input
                    type="text"
                    name="mpesa_till_number"
                    value="{{ old('mpesa_till_number', $supplier->mpesa_till_number ?? '') }}"
                    class="{{ $inputClass }}"
                    placeholder="Buy Goods Till number"
                    maxlength="50"
                >
                @error('mpesa_till_number')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </div>

    {{-- Additional Information --}}
    <div class="{{ $sectionClass }}">
        <div class="border-b border-slate-200 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#1034A6]/10">
                    <i data-lucide="clipboard-list" class="h-5 w-5 text-[#1034A6]"></i>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Additional Information</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Supplier description and internal pharmacy notes.
                    </p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5">

            <div>
                <label class="{{ $labelClass }}">Supplier Description</label>
                <textarea
                    name="description"
                    rows="3"
                    class="{{ $inputClass }}"
                    placeholder="General description of the supplier and products supplied"
                >{{ old('description', $supplier->description ?? '') }}</textarea>
                @error('description')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">Internal Notes</label>
                <textarea
                    name="internal_notes"
                    rows="3"
                    class="{{ $inputClass }}"
                    placeholder="Private notes for pharmacy administration"
                >{{ old('internal_notes', $supplier->internal_notes ?? '') }}</textarea>
                @error('internal_notes')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">Supplier Status</label>
                <label class="flex items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        class="h-4 w-4 rounded border-slate-300 text-[#1034A6] focus:ring-[#1034A6]"
                        @checked(old('is_active', $supplier->is_active ?? true))
                    >
                    <span>
                        <span class="block text-sm font-medium text-slate-700">
                            Active Supplier
                        </span>
                        <span class="mt-1 block text-xs text-slate-500">
                            Active suppliers can be selected for future purchasing transactions.
                        </span>
                    </span>
                </label>
                @error('is_active')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </div>

    {{-- Form Actions --}}
    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">

        <a href="{{ route('suppliers.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">
            <i data-lucide="x" class="h-4 w-4"></i>
            Cancel
        </a>

        <button type="submit"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-6 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
            <i data-lucide="{{ $isEditing ? 'save' : 'plus' }}" class="h-4 w-4"></i>
            {{ $submitLabel ?? ($isEditing ? 'Update Supplier' : 'Register Supplier') }}
        </button>

    </div>

</div>
