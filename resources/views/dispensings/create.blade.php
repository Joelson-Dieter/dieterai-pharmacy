@extends('layouts.app')

@section('title', 'New Dispensing')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">New Dispensing</h1>
            <p class="mt-1 text-sm text-slate-500">
                Dispense medicines against an approved prescription or as an OTC sale.
            </p>
        </div>

        <a href="{{ route('dispensings.index') }}"
            class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Dispensing
        </a>
    </div>

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="mb-2 font-semibold">Dispensing could not be completed:</p>
            <ul class="list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Prescription selector --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Dispensing Type</h2>
            <p class="mt-1 text-sm text-slate-500">
                Load an approved prescription or continue with an over-the-counter sale.
            </p>
        </div>

        <form method="GET" action="{{ route('dispensings.create') }}" class="p-5">
            <div class="flex flex-col md:flex-row md:items-end gap-3">
                <div class="flex-1">
                    <label for="prescription_id" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Approved Prescription
                    </label>

                    <select name="prescription_id" id="prescription_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">

                        <option value="">No prescription — OTC dispensing</option>

                        @foreach($prescriptions as $prescription)
                            <option value="{{ $prescription->id }}"
                                @selected((string) request('prescription_id') === (string) $prescription->id)>
                                {{ $prescription->prescription_number }}
                                — {{ $prescription->patientCustomer?->full_name ?? 'Unknown patient' }}
                                — {{ $prescription->prescription_date?->format('d M Y') }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#0b2785]">
                    <i data-lucide="file-search" class="h-4 w-4"></i>
                    Load Prescription
                </button>

                @if($selectedPrescription)
                    <a href="{{ route('dispensings.create') }}"
                        class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                        Clear
                    </a>
                @endif
            </div>
        </form>
    </div>

    @if($selectedPrescription)
        <div class="rounded-xl border border-blue-200 bg-blue-50 p-5">
            <div class="flex items-start gap-3">
                <i data-lucide="file-check" class="mt-0.5 h-5 w-5 shrink-0 text-[#1034A6]"></i>

                <div>
                    <h3 class="font-semibold text-slate-800">Approved Prescription Loaded</h3>

                    <p class="mt-1 text-sm text-slate-600">
                        {{ $selectedPrescription->prescription_number }}
                        · {{ $selectedPrescription->patientCustomer?->full_name }}
                    </p>

                    <p class="mt-1 text-xs text-slate-500">
                        The medicines below are from this prescription. Confirm the remaining quantities before dispensing.
                    </p>
                </div>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('dispensings.store') }}" id="dispensingForm" class="space-y-6">
        @csrf

        @if($selectedPrescription)
            <input type="hidden" name="prescription_id" value="{{ $selectedPrescription->id }}">
        @endif

        {{-- Patient and transaction information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Customer Information</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Identify the patient or customer receiving the medicines.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5 p-5">

                <div>
                    <label for="patient_customer_id" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Patient / Customer <span class="text-red-500">*</span>
                    </label>

                    <select name="patient_customer_id" id="patient_customer_id" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">

                        <option value="">Select patient or customer</option>

                        @foreach($patients as $patient)
                            <option value="{{ $patient->id }}"
                                @selected((string) old('patient_customer_id', $selectedPrescription?->patient_customer_id) === (string) $patient->id)>
                                {{ $patient->full_name }} — {{ $patient->phone }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="dispensed_at" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Dispensing Date & Time <span class="text-red-500">*</span>
                    </label>

                    <input type="datetime-local" name="dispensed_at" id="dispensed_at"
                        value="{{ old('dispensed_at', now()->format('Y-m-d\TH:i')) }}" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">Dispensing Type</label>

                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-semibold text-slate-700">
                        {{ $selectedPrescription ? 'Prescription Dispensing' : 'Over-the-Counter (OTC)' }}
                    </div>
                </div>

            </div>
        </div>

        {{-- Medicine items --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-200 p-5">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Medicines to Dispense</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Stock will be allocated from the earliest-expiring eligible batches.
                    </p>
                </div>

                @unless($selectedPrescription)
                    <button type="button" id="addMedicine"
                        @disabled($medicines->isEmpty())
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#0b2785] disabled:cursor-not-allowed disabled:opacity-50">
                        <i data-lucide="plus" class="h-4 w-4"></i>
                        Add Medicine
                    </button>
                @endunless
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">

                    <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-4 font-semibold">Medicine</th>
                            <th class="px-5 py-4 font-semibold">Quantity</th>
                            <th class="px-5 py-4 font-semibold">Discount (KSh)</th>
                            <th class="px-5 py-4 font-semibold">Tax (KSh)</th>
                            <th class="px-5 py-4 font-semibold">Instructions</th>

                            @unless($selectedPrescription)
                                <th class="px-5 py-4 text-right font-semibold">Action</th>
                            @endunless
                        </tr>
                    </thead>

                    <tbody id="medicineRows" class="divide-y divide-slate-100">

                        @if($selectedPrescription)

                            @forelse($selectedPrescription->items as $index => $prescriptionItem)
                                <tr class="medicine-row">

                                    <td class="px-5 py-4">
                                        <input type="hidden" name="items[{{ $index }}][medicine_id]"
                                            value="{{ $prescriptionItem->medicine_id }}">

                                        <input type="hidden" name="items[{{ $index }}][prescription_item_id]"
                                            value="{{ $prescriptionItem->id }}">

                                        <p class="font-semibold text-slate-800">
                                            {{ $prescriptionItem->medicine?->name ?? 'Medicine unavailable' }}
                                        </p>

                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ $prescriptionItem->medicine?->medicine_code }}
                                            · {{ $prescriptionItem->medicine?->strength }}
                                        </p>

                                        <p class="mt-1 text-xs text-slate-500">
                                            Prescribed:
                                            {{ number_format((float) $prescriptionItem->quantity, 3) }}
                                            {{ $prescriptionItem->quantity_unit }}
                                        </p>

                                        <p class="mt-1 text-xs font-semibold text-emerald-700">
                                            Remaining:
                                            {{ number_format((float) $prescriptionItem->remaining_quantity, 3) }}
                                            {{ $prescriptionItem->quantity_unit }}
                                        </p>
                                    </td>

                                    <td class="px-5 py-4">
                                        <input type="number"
                                            name="items[{{ $index }}][quantity]"
                                            value="{{ old("items.$index.quantity", $prescriptionItem->remaining_quantity) }}"
                                            min="0.001"
                                            max="{{ $prescriptionItem->remaining_quantity }}"
                                            step="0.001"
                                            required
                                            class="w-32 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                                    </td>

                                    <td class="px-5 py-4">
                                        <input type="number"
                                            name="items[{{ $index }}][discount_amount]"
                                            value="{{ old("items.$index.discount_amount", 0) }}"
                                            min="0"
                                            step="0.01"
                                            class="w-28 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                                    </td>

                                    <td class="px-5 py-4">
                                        <input type="number"
                                            name="items[{{ $index }}][tax_amount]"
                                            value="{{ old("items.$index.tax_amount", 0) }}"
                                            min="0"
                                            step="0.01"
                                            class="w-28 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                                    </td>

                                    <td class="px-5 py-4">
                                        <input type="text"
                                            name="items[{{ $index }}][dosage_instructions]"
                                            value="{{ old("items.$index.dosage_instructions", $prescriptionItem->instructions) }}"
                                            class="w-52 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                                    </td>

                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-10 text-center">
                                        <div class="mx-auto max-w-md">
                                            <div class="mb-3 flex justify-center">
                                                <i data-lucide="check-circle-2" class="h-9 w-9 text-emerald-500"></i>
                                            </div>

                                            <p class="font-semibold text-slate-700">
                                                All prescription items have been dispensed
                                            </p>

                                            <p class="mt-1 text-sm text-slate-500">
                                                There are no remaining quantities available for this prescription.
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse

                        @else

                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500" id="emptyMedicineMessage">
                                    @if($medicines->isEmpty())
                                        No eligible OTC medicines currently have available, unexpired stock.
                                    @else
                                        Add at least one medicine to this dispensing transaction.
                                    @endif
                                </td>
                            </tr>

                        @endif

                    </tbody>
                </table>
            </div>

            @if($selectedPrescription)
                <div class="border-t border-slate-200 bg-slate-50 p-4 text-xs text-slate-500">
                    The system checks previously dispensed quantities and rejects quantities exceeding the remaining prescription.
                </div>
            @else
                <div class="border-t border-slate-200 bg-slate-50 p-4 text-xs text-slate-500">
                    Only active OTC medicines with available, unexpired stock are listed. Prices are taken from the selected inventory batches and stock is allocated using FEFO.
                </div>
            @endif
        </div>

        {{-- Payment information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Payment Information</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Record the payment received for this transaction.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5 p-5">

                <div>
                    <label for="amount_paid" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Amount Paid (KSh) <span class="text-red-500">*</span>
                    </label>

                    <input type="number" name="amount_paid" id="amount_paid"
                        value="{{ old('amount_paid', 0) }}"
                        min="0"
                        step="0.01"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label for="payment_method" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Payment Method
                    </label>

                    <select name="payment_method" id="payment_method"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">

                        <option value="">Select payment method</option>
                        <option value="cash" @selected(old('payment_method') === 'cash')>Cash</option>
                        <option value="mpesa" @selected(old('payment_method') === 'mpesa')>M-Pesa</option>
                        <option value="card" @selected(old('payment_method') === 'card')>Card</option>
                        <option value="bank_transfer" @selected(old('payment_method') === 'bank_transfer')>Bank Transfer</option>
                        <option value="insurance" @selected(old('payment_method') === 'insurance')>Insurance</option>
                        <option value="credit" @selected(old('payment_method') === 'credit')>Credit</option>
                    </select>
                </div>

                <div class="md:col-span-2 xl:col-span-1">
                    <label for="notes" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Dispensing Notes
                    </label>

                    <textarea name="notes" id="notes" rows="2"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">{{ old('notes') }}</textarea>
                </div>

            </div>
        </div>

        {{-- Form actions --}}
        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">

            <a href="{{ route('dispensings.index') }}"
                class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                Cancel
            </a>

            @php
                $hasDispensableItems = $selectedPrescription
                    ? $selectedPrescription->items->isNotEmpty()
                    : $medicines->isNotEmpty();
            @endphp

            <button type="submit"
                @disabled(!$hasDispensableItems)
                onclick="return confirm('Complete this dispensing transaction and deduct the allocated inventory stock?');"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-6 py-3 text-sm font-semibold text-white hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">

                <i data-lucide="check-circle" class="h-4 w-4"></i>
                Complete Dispensing
            </button>

        </div>

    </form>

</div>

@unless($selectedPrescription)
    <template id="medicineRowTemplate">
        <tr class="medicine-row">

            <td class="px-5 py-4">
                <select data-field="medicine_id" required
                    class="w-64 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">

                    <option value="">Select medicine</option>

                    @foreach($medicines as $medicine)
                        <option value="{{ $medicine->id }}">
                            {{ $medicine->name }} ({{ $medicine->medicine_code }})
                        </option>
                    @endforeach

                </select>
            </td>

            <td class="px-5 py-4">
                <input data-field="quantity" type="number" min="0.001" step="0.001" required
                    class="w-28 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
            </td>

            <td class="px-5 py-4">
                <input data-field="discount_amount" type="number" min="0" step="0.01" value="0"
                    class="w-28 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
            </td>

            <td class="px-5 py-4">
                <input data-field="tax_amount" type="number" min="0" step="0.01" value="0"
                    class="w-28 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
            </td>

            <td class="px-5 py-4">
                <input data-field="dosage_instructions" type="text"
                    class="w-52 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
            </td>

            <td class="px-5 py-4 text-right">
                <button type="button" data-remove
                    class="inline-flex items-center gap-1 rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50">
                    <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                    Remove
                </button>
            </td>

        </tr>
    </template>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const rows = document.getElementById('medicineRows');
            const template = document.getElementById('medicineRowTemplate');
            const addButton = document.getElementById('addMedicine');
            const emptyMessage = document.getElementById('emptyMedicineMessage');

            if (!rows || !template || !addButton || addButton.disabled) {
                return;
            }

            let rowIndex = 0;

            function updateEmptyMessage() {
                if (emptyMessage) {
                    emptyMessage.style.display =
                        rows.querySelectorAll('.medicine-row').length === 0 ? '' : 'none';
                }
            }

            function addMedicineRow() {
                const fragment = template.content.cloneNode(true);
                const row = fragment.querySelector('tr');

                row.querySelectorAll('[data-field]').forEach(function (field) {
                    field.name = `items[${rowIndex}][${field.dataset.field}]`;
                });

                row.querySelector('[data-remove]').addEventListener('click', function () {
                    row.remove();
                    updateEmptyMessage();
                });

                rows.appendChild(fragment);

                rowIndex++;

                updateEmptyMessage();
            }

            addButton.addEventListener('click', addMedicineRow);

            addMedicineRow();
        });
    </script>
@endunless

@endsection
