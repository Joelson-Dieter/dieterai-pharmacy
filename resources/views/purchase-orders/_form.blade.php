@php
    $formItems = old('items');

    if ($formItems === null) {
        if (isset($purchaseOrder)) {
            $formItems = $purchaseOrder->items->map(function ($item) {
                return [
                    'medicine_id' => $item->medicine_id,
                    'ordered_quantity' => $item->ordered_quantity,
                    'unit' => $item->unit,
                    'unit_price' => $item->unit_price,
                    'discount_percentage' => $item->discount_percentage,
                    'tax_name' => $item->tax_name,
                    'tax_rate' => $item->tax_rate,
                    'expected_delivery_date' => $item->expected_delivery_date?->format('Y-m-d'),
                    'description' => $item->description,
                    'notes' => $item->notes,
                ];
            })->toArray();
        } else {
            $formItems = [[]];
        }
    }

    if (empty($formItems)) {
        $formItems = [[]];
    }

    // Prepare medicine data outside the Blade @json directive.
    $medicineOptions = $medicines->map(function ($medicine) {
        return [
            'id' => $medicine->id,
            'label' => $medicine->medicine_code . ' — ' . $medicine->name
                . ($medicine->strength ? ' (' . $medicine->strength . ')' : ''),
            'unit' => $medicine->base_unit,
            'price' => $medicine->standard_purchase_price,
        ];
    })->values()->toArray();
@endphp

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

<div class="space-y-6">

    {{-- ORDER INFORMATION --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Order Information</h2>
            <p class="mt-1 text-sm text-slate-500">
                Select the supplier and provide the purchase order details.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2 xl:grid-cols-3">

            <div>
                <label for="supplier_id" class="mb-1 block text-sm font-medium text-slate-700">
                    Supplier <span class="text-red-500">*</span>
                </label>

                <select name="supplier_id" id="supplier_id" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    <option value="">Select supplier</option>

                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}"
                            @selected((string) old('supplier_id', $purchaseOrder->supplier_id ?? '') === (string) $supplier->id)>
                            {{ $supplier->name }}{{ $supplier->code ? ' — ' . $supplier->code : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="order_date" class="mb-1 block text-sm font-medium text-slate-700">
                    Order Date <span class="text-red-500">*</span>
                </label>

                <input type="date" name="order_date" id="order_date" required
                       value="{{ old('order_date', isset($purchaseOrder) ? $purchaseOrder->order_date?->format('Y-m-d') : now()->format('Y-m-d')) }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
            </div>

            <div>
                <label for="expected_delivery_date" class="mb-1 block text-sm font-medium text-slate-700">
                    Expected Delivery Date
                </label>

                <input type="date" name="expected_delivery_date" id="expected_delivery_date"
                       value="{{ old('expected_delivery_date', isset($purchaseOrder) ? $purchaseOrder->expected_delivery_date?->format('Y-m-d') : '') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
            </div>

            <div>
                <label for="currency" class="mb-1 block text-sm font-medium text-slate-700">
                    Currency
                </label>

                <select name="currency" id="currency"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    @foreach([
                        'KES' => 'Kenyan Shilling (KES)',
                        'USD' => 'US Dollar (USD)',
                        'EUR' => 'Euro (EUR)',
                        'GBP' => 'British Pound (GBP)',
                    ] as $code => $label)
                        <option value="{{ $code }}"
                            @selected(old('currency', $purchaseOrder->currency ?? 'KES') === $code)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="exchange_rate" class="mb-1 block text-sm font-medium text-slate-700">
                    Exchange Rate
                </label>

                <input type="number" name="exchange_rate" id="exchange_rate"
                       min="0.000001" step="0.000001" required
                       value="{{ old('exchange_rate', $purchaseOrder->exchange_rate ?? '1.000000') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">

                <p class="mt-1 text-xs text-slate-400">Use 1 for KES orders.</p>
            </div>

            <div>
                <label for="supplier_reference" class="mb-1 block text-sm font-medium text-slate-700">
                    Supplier Reference
                </label>

                <input type="text" name="supplier_reference" id="supplier_reference"
                       maxlength="100"
                       value="{{ old('supplier_reference', $purchaseOrder->supplier_reference ?? '') }}"
                       placeholder="Supplier quotation/reference"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
            </div>

        </div>
    </div>

    {{-- MEDICINE ITEMS --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-800">Medicine Items</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Add the medicines and quantities you intend to order.
                </p>
            </div>

            <button type="button" id="add-order-item"
                    class="inline-flex items-center justify-center gap-2 rounded-lg border border-[#1034A6] px-4 py-2.5 text-sm font-semibold text-[#1034A6] hover:bg-blue-50">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Add Medicine
            </button>
        </div>

        <div class="space-y-4 p-5" id="order-items">

            @foreach($formItems as $index => $item)

                <div class="order-item rounded-lg border border-slate-200 p-4">

                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-slate-700">
                            Medicine Item <span class="item-number">{{ $index + 1 }}</span>
                        </h3>

                        <button type="button"
                                class="remove-order-item text-sm font-medium text-red-600 hover:text-red-700">
                            Remove
                        </button>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">

                        <div class="md:col-span-2">
                            <label class="mb-1 block text-sm font-medium text-slate-700">
                                Medicine <span class="text-red-500">*</span>
                            </label>

                            <select name="items[{{ $index }}][medicine_id]" required
                                    class="medicine-select w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                                <option value="">Select medicine</option>

                                @foreach($medicines as $medicine)
                                    <option value="{{ $medicine->id }}"
                                            data-unit="{{ $medicine->base_unit }}"
                                            data-price="{{ $medicine->standard_purchase_price }}"
                                        @selected((string) ($item['medicine_id'] ?? '') === (string) $medicine->id)>
                                        {{ $medicine->medicine_code }} — {{ $medicine->name }}
                                        @if($medicine->strength)
                                            ({{ $medicine->strength }})
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">
                                Quantity <span class="text-red-500">*</span>
                            </label>

                            <input type="number"
                                   name="items[{{ $index }}][ordered_quantity]"
                                   min="0.001" step="0.001" required
                                   value="{{ $item['ordered_quantity'] ?? '' }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Unit</label>

                            <input type="text"
                                   name="items[{{ $index }}][unit]"
                                   maxlength="50"
                                   value="{{ $item['unit'] ?? '' }}"
                                   placeholder="e.g. tablet, pack"
                                   class="item-unit w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">
                                Unit Price <span class="text-red-500">*</span>
                            </label>

                            <input type="number"
                                   name="items[{{ $index }}][unit_price]"
                                   min="0" step="0.01" required
                                   value="{{ $item['unit_price'] ?? '' }}"
                                   class="item-price w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Discount (%)</label>

                            <input type="number"
                                   name="items[{{ $index }}][discount_percentage]"
                                   min="0" max="100" step="0.001"
                                   value="{{ $item['discount_percentage'] ?? '0' }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Tax Name</label>

                            <input type="text"
                                   name="items[{{ $index }}][tax_name]"
                                   maxlength="50"
                                   value="{{ $item['tax_name'] ?? '' }}"
                                   placeholder="e.g. VAT"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Tax Rate (%)</label>

                            <input type="number"
                                   name="items[{{ $index }}][tax_rate]"
                                   min="0" max="100" step="0.001"
                                   value="{{ $item['tax_rate'] ?? '0' }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">
                                Expected Item Delivery
                            </label>

                            <input type="date"
                                   name="items[{{ $index }}][expected_delivery_date]"
                                   value="{{ $item['expected_delivery_date'] ?? '' }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        </div>

                        <div class="md:col-span-2 xl:col-span-4">
                            <label class="mb-1 block text-sm font-medium text-slate-700">Description</label>

                            <input type="text"
                                   name="items[{{ $index }}][description]"
                                   maxlength="2000"
                                   value="{{ $item['description'] ?? '' }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        </div>

                        <div class="md:col-span-2 xl:col-span-4">
                            <label class="mb-1 block text-sm font-medium text-slate-700">Item Notes</label>

                            <input type="text"
                                   name="items[{{ $index }}][notes]"
                                   maxlength="2000"
                                   value="{{ $item['notes'] ?? '' }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        </div>

                    </div>
                </div>

            @endforeach

        </div>
    </div>

    {{-- DELIVERY AND ADDITIONAL CHARGES --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">
                Delivery & Additional Charges
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Specify delivery arrangements and any additional order costs.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2 xl:grid-cols-3">

            <div>
                <label for="shipping_cost" class="mb-1 block text-sm font-medium text-slate-700">
                    Shipping Cost
                </label>

                <input type="number" name="shipping_cost" id="shipping_cost"
                       min="0" step="0.01"
                       value="{{ old('shipping_cost', $purchaseOrder->shipping_cost ?? '0') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
            </div>

            <div>
                <label for="other_charges" class="mb-1 block text-sm font-medium text-slate-700">
                    Other Charges
                </label>

                <input type="number" name="other_charges" id="other_charges"
                       min="0" step="0.01"
                       value="{{ old('other_charges', $purchaseOrder->other_charges ?? '0') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
            </div>

            <div>
                <label for="delivery_contact_person" class="mb-1 block text-sm font-medium text-slate-700">
                    Delivery Contact Person
                </label>

                <input type="text" name="delivery_contact_person" id="delivery_contact_person"
                       maxlength="150"
                       value="{{ old('delivery_contact_person', $purchaseOrder->delivery_contact_person ?? '') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
            </div>

            <div>
                <label for="delivery_contact_phone" class="mb-1 block text-sm font-medium text-slate-700">
                    Delivery Contact Phone
                </label>

                <input type="text" name="delivery_contact_phone" id="delivery_contact_phone"
                       maxlength="30"
                       value="{{ old('delivery_contact_phone', $purchaseOrder->delivery_contact_phone ?? '') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
            </div>

            <div class="md:col-span-2">
                <label for="delivery_address" class="mb-1 block text-sm font-medium text-slate-700">
                    Delivery Address
                </label>

                <input type="text" name="delivery_address" id="delivery_address"
                       maxlength="255"
                       value="{{ old('delivery_address', $purchaseOrder->delivery_address ?? '') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
            </div>

            <div class="md:col-span-2 xl:col-span-3">
                <label for="payment_terms" class="mb-1 block text-sm font-medium text-slate-700">
                    Payment Terms
                </label>

                <textarea name="payment_terms" id="payment_terms" rows="2"
                          class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('payment_terms', $purchaseOrder->payment_terms ?? '') }}</textarea>
            </div>

            <div class="md:col-span-2 xl:col-span-3">
                <label for="delivery_terms" class="mb-1 block text-sm font-medium text-slate-700">
                    Delivery Terms
                </label>

                <textarea name="delivery_terms" id="delivery_terms" rows="2"
                          class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('delivery_terms', $purchaseOrder->delivery_terms ?? '') }}</textarea>
            </div>

            <div class="md:col-span-2 xl:col-span-3">
                <label for="notes" class="mb-1 block text-sm font-medium text-slate-700">
                    Supplier Notes
                </label>

                <textarea name="notes" id="notes" rows="2"
                          class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('notes', $purchaseOrder->notes ?? '') }}</textarea>
            </div>

            <div class="md:col-span-2 xl:col-span-3">
                <label for="internal_notes" class="mb-1 block text-sm font-medium text-slate-700">
                    Internal Notes
                </label>

                <textarea name="internal_notes" id="internal_notes" rows="2"
                          class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('internal_notes', $purchaseOrder->internal_notes ?? '') }}</textarea>
            </div>

        </div>
    </div>

    {{-- FORM ACTIONS --}}
    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">

        <a href="{{ isset($purchaseOrder) ? route('purchase-orders.show', $purchaseOrder) : route('purchase-orders.index') }}"
           class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-50">
            Cancel
        </a>

        <button type="submit"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
            <i data-lucide="save" class="h-4 w-4"></i>
            {{ isset($purchaseOrder) ? 'Update Purchase Order' : 'Save Purchase Order' }}
        </button>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('order-items');
    const addButton = document.getElementById('add-order-item');

    if (!container || !addButton) {
        return;
    }

    // This is now a simple Blade JSON expression.
    const medicineOptions = @json($medicineOptions);

    function renumberItems() {
        container.querySelectorAll('.order-item').forEach(function (row, index) {
            const number = row.querySelector('.item-number');

            if (number) {
                number.textContent = index + 1;
            }

            row.querySelectorAll('[name]').forEach(function (input) {
                input.name = input.name.replace(
                    /items\[\d+\]/,
                    'items[' + index + ']'
                );
            });
        });
    }

    function createInput(name, type, attributes, className) {
        const input = document.createElement('input');

        input.type = type;
        input.name = name;
        input.className = className;

        Object.entries(attributes || {}).forEach(function ([key, value]) {
            if (value !== null && value !== undefined) {
                input.setAttribute(key, value);
            }
        });

        return input;
    }

    function createField(labelText, input, wrapperClass) {
        const wrapper = document.createElement('div');

        if (wrapperClass) {
            wrapper.className = wrapperClass;
        }

        const label = document.createElement('label');
        label.className = 'mb-1 block text-sm font-medium text-slate-700';
        label.textContent = labelText;

        wrapper.appendChild(label);
        wrapper.appendChild(input);

        return wrapper;
    }

    function createMedicineSelect(index) {
        const select = document.createElement('select');

        select.name = 'items[' + index + '][medicine_id]';
        select.required = true;
        select.className = 'medicine-select w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]';

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Select medicine';
        select.appendChild(placeholder);

        medicineOptions.forEach(function (medicine) {
            const option = document.createElement('option');

            option.value = medicine.id;
            option.textContent = medicine.label;
            option.dataset.unit = medicine.unit || '';
            option.dataset.price = medicine.price ?? '0';

            select.appendChild(option);
        });

        return select;
    }

    function addItem() {
        const index = container.querySelectorAll('.order-item').length;

        const row = document.createElement('div');
        row.className = 'order-item rounded-lg border border-slate-200 p-4';

        const heading = document.createElement('div');
        heading.className = 'mb-4 flex items-center justify-between';

        const title = document.createElement('h3');
        title.className = 'text-sm font-semibold text-slate-700';
        title.textContent = 'Medicine Item ';

        const number = document.createElement('span');
        number.className = 'item-number';
        number.textContent = index + 1;

        title.appendChild(number);

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'remove-order-item text-sm font-medium text-red-600 hover:text-red-700';
        removeButton.textContent = 'Remove';

        heading.appendChild(title);
        heading.appendChild(removeButton);

        const grid = document.createElement('div');
        grid.className = 'grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4';

        const medicineSelect = createMedicineSelect(index);
        grid.appendChild(
            createField('Medicine *', medicineSelect, 'md:col-span-2')
        );

        const quantity = createInput(
            'items[' + index + '][ordered_quantity]',
            'number',
            {
                min: '0.001',
                step: '0.001',
                required: 'required'
            },
            'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]'
        );

        grid.appendChild(createField('Quantity *', quantity));

        const unit = createInput(
            'items[' + index + '][unit]',
            'text',
            {
                maxlength: '50',
                placeholder: 'e.g. tablet, pack'
            },
            'item-unit w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]'
        );

        grid.appendChild(createField('Unit', unit));

        const price = createInput(
            'items[' + index + '][unit_price]',
            'number',
            {
                min: '0',
                step: '0.01',
                required: 'required'
            },
            'item-price w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]'
        );

        grid.appendChild(createField('Unit Price *', price));

        const discount = createInput(
            'items[' + index + '][discount_percentage]',
            'number',
            {
                min: '0',
                max: '100',
                step: '0.001',
                value: '0'
            },
            'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]'
        );

        grid.appendChild(createField('Discount (%)', discount));

        const taxName = createInput(
            'items[' + index + '][tax_name]',
            'text',
            {
                maxlength: '50',
                placeholder: 'e.g. VAT'
            },
            'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]'
        );

        grid.appendChild(createField('Tax Name', taxName));

        const taxRate = createInput(
            'items[' + index + '][tax_rate]',
            'number',
            {
                min: '0',
                max: '100',
                step: '0.001',
                value: '0'
            },
            'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]'
        );

        grid.appendChild(createField('Tax Rate (%)', taxRate));

        const deliveryDate = createInput(
            'items[' + index + '][expected_delivery_date]',
            'date',
            {},
            'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]'
        );

        grid.appendChild(createField('Expected Item Delivery', deliveryDate));

        const description = createInput(
            'items[' + index + '][description]',
            'text',
            { maxlength: '2000' },
            'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]'
        );

        grid.appendChild(
            createField('Description', description, 'md:col-span-2 xl:col-span-4')
        );

        const notes = createInput(
            'items[' + index + '][notes]',
            'text',
            { maxlength: '2000' },
            'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]'
        );

        grid.appendChild(
            createField('Item Notes', notes, 'md:col-span-2 xl:col-span-4')
        );

        row.appendChild(heading);
        row.appendChild(grid);

        container.appendChild(row);
    }

    addButton.addEventListener('click', addItem);

    container.addEventListener('click', function (event) {
        const removeButton = event.target.closest('.remove-order-item');

        if (!removeButton) {
            return;
        }

        const rows = container.querySelectorAll('.order-item');

        if (rows.length <= 1) {
            alert('A purchase order must contain at least one medicine item.');
            return;
        }

        removeButton.closest('.order-item').remove();
        renumberItems();
    });

    container.addEventListener('change', function (event) {
        if (!event.target.matches('.medicine-select')) {
            return;
        }

        const option = event.target.selectedOptions[0];
        const row = event.target.closest('.order-item');

        if (!option || !option.value || !row) {
            return;
        }

        const unitInput = row.querySelector('.item-unit');
        const priceInput = row.querySelector('.item-price');

        if (unitInput && !unitInput.value) {
            unitInput.value = option.dataset.unit || '';
        }

        if (priceInput && !priceInput.value) {
            priceInput.value = option.dataset.price || '0';
        }
    });

    renumberItems();
});
</script>
