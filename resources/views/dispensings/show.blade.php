@extends('layouts.app')

@section('title', 'Dispensing Details')

@section('content')
<div class="space-y-6">

    @php
        $patient = $dispensing->patientCustomer;

        $paymentClass = match($dispensing->payment_status) {
            'paid' => 'bg-green-50 text-green-700 ring-green-200',
            'partial' => 'bg-amber-50 text-amber-700 ring-amber-200',
            'unpaid' => 'bg-red-50 text-red-700 ring-red-200',
            default => 'bg-slate-100 text-slate-600 ring-slate-200',
        };
    @endphp

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm">
                <a href="{{ route('dispensings.index') }}" class="font-medium text-[#1034A6] hover:text-[#0b2785]">
                    Dispensing
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-500">Transaction Details</span>
            </div>

            <h1 class="mt-3 text-2xl font-bold text-slate-800">Dispensing Details</h1>
            <p class="mt-1 text-sm text-slate-500">
                Review the transaction, dispensed batches, payments and stock movements.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('dispensings.index') }}"
                class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back to List
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Transaction summary --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Dispensing Number</p>
            <p class="mt-3 text-xl font-bold text-slate-800">{{ $dispensing->dispensing_number }}</p>
            <p class="mt-1 text-xs text-slate-400">Receipt: {{ $dispensing->receipt_number }}</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Total Amount</p>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                KSh {{ number_format((float) $dispensing->total_amount, 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Total dispensing value</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Amount Paid</p>
            <p class="mt-3 text-2xl font-bold text-green-700">
                KSh {{ number_format((float) $dispensing->amount_paid, 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Payments received</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Outstanding Balance</p>
            <p class="mt-3 text-2xl font-bold {{ (float) $dispensing->balance_due > 0 ? 'text-red-600' : 'text-green-700' }}">
                KSh {{ number_format((float) $dispensing->balance_due, 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Amount remaining</p>
        </div>

    </div>

    {{-- Patient and transaction profile --}}
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Patient / Customer</h2>
                <p class="mt-1 text-sm text-slate-500">Customer receiving the medicines.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 p-5">

                <div>
                    <p class="text-xs text-slate-500">Full Name</p>
                    <p class="mt-1 font-semibold text-slate-800">
                        {{ $patient?->full_name ?? 'Customer unavailable' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-500">Customer Code</p>
                    <p class="mt-1 font-medium text-slate-700">{{ $patient?->code ?? '—' }}</p>
                </div>

                <div>
                    <p class="text-xs text-slate-500">Phone Number</p>
                    <p class="mt-1 font-medium text-slate-700">{{ $patient?->phone ?? '—' }}</p>
                </div>

                <div>
                    <p class="text-xs text-slate-500">Email</p>
                    <p class="mt-1 font-medium text-slate-700">{{ $patient?->email ?? '—' }}</p>
                </div>

            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Transaction Information</h2>
                <p class="mt-1 text-sm text-slate-500">Dispensing and payment details.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 p-5">

                <div>
                    <p class="text-xs text-slate-500">Dispensing Date</p>
                    <p class="mt-1 font-medium text-slate-700">
                        {{ $dispensing->dispensed_at?->format('d M Y, H:i') ?? '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-500">Dispensing Type</p>
                    <p class="mt-1 font-medium text-slate-700">
                        {{ $dispensing->dispensing_type === 'prescription' ? 'Prescription' : 'Over the Counter' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-500">Prescription Number</p>
                    <p class="mt-1 font-medium text-slate-700">
                        {{ $dispensing->prescription?->prescription_number ?? 'Not applicable' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-500">Dispensed By</p>
                    <p class="mt-1 font-medium text-slate-700">
                        {{ $dispensing->pharmacist?->name ?? '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-500">Payment Method</p>
                    <p class="mt-1 font-medium text-slate-700">
                        {{ $dispensing->payment_method ? ucfirst(str_replace('_', ' ', $dispensing->payment_method)) : '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-500">Payment Status</p>
                    <div class="mt-1">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $paymentClass }}">
                            {{ ucfirst($dispensing->payment_status) }}
                        </span>
                    </div>
                </div>

            </div>
        </div>

    </div>

    {{-- Dispensed medicines --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Dispensed Medicines & Batch Allocation</h2>
            <p class="mt-1 text-sm text-slate-500">
                Each row represents stock deducted from a specific inventory batch.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1150px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Medicine</th>
                        <th class="px-5 py-4 font-semibold">Batch Code</th>
                        <th class="px-5 py-4 font-semibold">Manufacturer Batch</th>
                        <th class="px-5 py-4 font-semibold">Expiry Date</th>
                        <th class="px-5 py-4 text-right font-semibold">Quantity</th>
                        <th class="px-5 py-4 text-right font-semibold">Unit Price</th>
                        <th class="px-5 py-4 text-right font-semibold">Discount</th>
                        <th class="px-5 py-4 text-right font-semibold">Tax</th>
                        <th class="px-5 py-4 text-right font-semibold">Line Total</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse($dispensing->items as $item)
                        <tr class="transition-colors hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">{{ $item->medicine?->name ?? 'Medicine unavailable' }}</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $item->medicine?->medicine_code ?? '—' }}
                                    · {{ $item->medicine?->strength ?? '' }}
                                </p>
                                @if($item->dosage_instructions)
                                    <p class="mt-1 text-xs text-slate-400">{{ $item->dosage_instructions }}</p>
                                @endif
                            </td>

                            <td class="px-5 py-4 font-semibold text-slate-700">
                                {{ $item->inventoryBatch?->batch_code ?? '—' }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $item->batch_number ?? '—' }}
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="font-medium {{ $item->expiry_date && $item->expiry_date->isPast() ? 'text-red-600' : 'text-slate-700' }}">
                                    {{ $item->expiry_date?->format('d M Y') ?? '—' }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-right font-semibold text-slate-700">
                                {{ number_format((float) $item->quantity_dispensed, 3) }}
                                {{ $item->quantity_unit }}
                            </td>

                            <td class="px-5 py-4 text-right text-slate-700 whitespace-nowrap">
                                KSh {{ number_format((float) $item->unit_price, 2) }}
                            </td>

                            <td class="px-5 py-4 text-right text-slate-700 whitespace-nowrap">
                                KSh {{ number_format((float) $item->discount_amount, 2) }}
                            </td>

                            <td class="px-5 py-4 text-right text-slate-700 whitespace-nowrap">
                                KSh {{ number_format((float) $item->tax_amount, 2) }}
                            </td>

                            <td class="px-5 py-4 text-right font-semibold text-slate-800 whitespace-nowrap">
                                KSh {{ number_format((float) $item->line_total, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-12 text-center text-sm text-slate-500">
                                No dispensing items found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Financial summary --}}
        <div class="flex justify-end border-t border-slate-200 bg-slate-50 p-5">
            <div class="w-full max-w-sm space-y-3 text-sm">

                <div class="flex justify-between gap-4">
                    <span class="text-slate-500">Subtotal</span>
                    <span class="font-medium text-slate-800">
                        KSh {{ number_format((float) $dispensing->subtotal, 2) }}
                    </span>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-slate-500">Discount</span>
                    <span class="font-medium text-slate-800">
                        KSh {{ number_format((float) $dispensing->discount_amount, 2) }}
                    </span>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-slate-500">Tax</span>
                    <span class="font-medium text-slate-800">
                        KSh {{ number_format((float) $dispensing->tax_amount, 2) }}
                    </span>
                </div>

                <div class="flex justify-between gap-4 border-t border-slate-200 pt-3">
                    <span class="font-semibold text-slate-800">Total Amount</span>
                    <span class="text-lg font-bold text-slate-800">
                        KSh {{ number_format((float) $dispensing->total_amount, 2) }}
                    </span>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-slate-500">Amount Paid</span>
                    <span class="font-semibold text-green-700">
                        KSh {{ number_format((float) $dispensing->amount_paid, 2) }}
                    </span>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="font-semibold text-slate-800">Balance Due</span>
                    <span class="font-bold {{ (float) $dispensing->balance_due > 0 ? 'text-red-600' : 'text-green-700' }}">
                        KSh {{ number_format((float) $dispensing->balance_due, 2) }}
                    </span>
                </div>

            </div>
        </div>
    </div>

    {{-- Stock movement audit --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Inventory Movement Audit</h2>
            <p class="mt-1 text-sm text-slate-500">
                Stock deductions generated by this dispensing transaction.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Movement Number</th>
                        <th class="px-5 py-4 font-semibold">Medicine</th>
                        <th class="px-5 py-4 font-semibold">Batch</th>
                        <th class="px-5 py-4 font-semibold">Date</th>
                        <th class="px-5 py-4 text-right font-semibold">Before</th>
                        <th class="px-5 py-4 text-right font-semibold">Stock Out</th>
                        <th class="px-5 py-4 text-right font-semibold">After</th>
                        <th class="px-5 py-4 font-semibold">Performed By</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse($stockMovements as $movement)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <a href="{{ route('stock-movements.show', $movement) }}"
                                    class="font-semibold text-[#1034A6] hover:underline">
                                    {{ $movement->movement_number }}
                                </a>
                            </td>

                            <td class="px-5 py-4 text-slate-700">
                                {{ $movement->medicine?->name ?? '—' }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $movement->inventoryBatch?->batch_code ?? '—' }}
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                {{ $movement->movement_date?->format('d M Y, H:i') ?? '—' }}
                            </td>

                            <td class="px-5 py-4 text-right text-slate-700">
                                {{ number_format((float) $movement->quantity_before, 3) }}
                            </td>

                            <td class="px-5 py-4 text-right font-semibold text-red-600">
                                {{ number_format((float) $movement->quantity_out, 3) }}
                            </td>

                            <td class="px-5 py-4 text-right font-semibold text-slate-800">
                                {{ number_format((float) $movement->quantity_after, 3) }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $movement->performer?->name ?? '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-sm text-slate-500">
                                No stock movements are linked to this dispensing record.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Notes and audit information --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Notes & Record History</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 p-5">
            <div>
                <p class="text-xs text-slate-500">Dispensing Notes</p>
                <p class="mt-1 whitespace-pre-line text-sm text-slate-700">
                    {{ $dispensing->notes ?: 'No notes recorded.' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-500">Created By</p>
                <p class="mt-1 text-sm font-medium text-slate-700">
                    {{ $dispensing->creator?->name ?? '—' }}
                </p>
                <p class="mt-1 text-xs text-slate-400">
                    {{ $dispensing->created_at?->format('d M Y, H:i') ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-500">Last Updated By</p>
                <p class="mt-1 text-sm font-medium text-slate-700">
                    {{ $dispensing->updater?->name ?? '—' }}
                </p>
                <p class="mt-1 text-xs text-slate-400">
                    {{ $dispensing->updated_at?->format('d M Y, H:i') ?? '—' }}
                </p>
            </div>
        </div>
    </div>

</div>
@endsection
