@extends('layouts.app')

@section('title', 'Customer Payment Receipt')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Customer Payment Receipt</h1>
            <p class="mt-1 text-sm text-slate-500">
                View the payment receipt and the credit sales settled by this payment.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('customer-account-payments.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back to Payments
            </a>

            <button type="button"
                    onclick="window.print()"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                <i data-lucide="printer" class="h-4 w-4"></i>
                Print Receipt
            </button>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700 print:hidden">
            <div class="flex items-center gap-2">
                <i data-lucide="check-circle" class="h-4 w-4"></i>
                {{ session('success') }}
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700 print:hidden">
            <div class="flex items-center gap-2">
                <i data-lucide="alert-circle" class="h-4 w-4"></i>
                {{ session('error') }}
            </div>
        </div>
    @endif

    @php
        $methodLabels = [
            'cash' => 'Cash',
            'mpesa' => 'M-Pesa',
            'card' => 'Card',
            'bank_transfer' => 'Bank Transfer',
            'other' => 'Other',
        ];

        $statusClasses = [
            'completed' => 'bg-green-100 text-green-800',
            'pending' => 'bg-amber-100 text-amber-800',
            'failed' => 'bg-red-100 text-red-800',
            'cancelled' => 'bg-slate-100 text-slate-700',
        ];

        $statusClass = $statusClasses[$payment->payment_status] ?? 'bg-slate-100 text-slate-700';

        $allocatedTotal = (float) $payment->allocations->sum('amount_allocated');
        $unallocatedTotal = max(0, (float) $payment->amount - $allocatedTotal);
    @endphp

    {{-- Receipt --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm print:rounded-none print:border-0 print:shadow-none">

        {{-- Receipt Header --}}
        <div class="border-b border-slate-200 bg-slate-50 p-6 sm:p-8 print:bg-white">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-6">

                <div>
                    <div class="flex items-center gap-3">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#1034A6] print:border print:border-slate-300 print:bg-white">
                            <i data-lucide="receipt" class="h-6 w-6 text-white print:text-slate-800"></i>
                        </div>

                        <div>
                            <h2 class="text-xl font-bold text-slate-800">
                                Customer Account Payment
                            </h2>
                            <p class="mt-1 text-sm text-slate-500">
                                Payment receipt
                            </p>
                        </div>
                    </div>
                </div>

                <div class="sm:text-right">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                        Receipt Number
                    </p>
                    <p class="mt-1 text-lg font-bold text-[#1034A6]">
                        {{ $payment->payment_number }}
                    </p>

                    <span class="mt-2 inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
                        {{ ucfirst(str_replace('_', ' ', $payment->payment_status)) }}
                    </span>
                </div>

            </div>
        </div>

        {{-- Payment and Customer Details --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 border-b border-slate-200 p-6 sm:p-8">

            <div>
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Received From
                </h3>

                <p class="mt-3 text-base font-bold text-slate-800">
                    {{ $payment->customer?->full_name ?? 'Customer unavailable' }}
                </p>

                <p class="mt-1 text-sm text-slate-500">
                    {{ $payment->customer?->phone ?: 'No phone number' }}
                </p>

                @if($payment->customer?->email)
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $payment->customer->email }}
                    </p>
                @endif

                @if($payment->customer?->address)
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $payment->customer->address }}
                    </p>
                @endif
            </div>

            <div>
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Payment Details
                </h3>

                <dl class="mt-3 space-y-2 text-sm">

                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Payment Date</dt>
                        <dd class="font-medium text-slate-800">
                            {{ $payment->paid_at?->format('d M Y, h:i A') ?? $payment->created_at?->format('d M Y, h:i A') ?? '—' }}
                        </dd>
                    </div>

                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Payment Method</dt>
                        <dd class="font-medium text-slate-800">
                            {{ $methodLabels[$payment->payment_method] ?? ucfirst(str_replace('_', ' ', $payment->payment_method)) }}
                        </dd>
                    </div>

                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Transaction Reference</dt>
                        <dd class="break-all text-right font-medium text-slate-800">
                            {{ $payment->transaction_reference ?: $payment->provider_reference ?: '—' }}
                        </dd>
                    </div>

                    @if($payment->payer_reference)
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Payer Reference</dt>
                            <dd class="break-all text-right font-medium text-slate-800">
                                {{ $payment->payer_reference }}
                            </dd>
                        </div>
                    @endif

                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Received By</dt>
                        <dd class="font-medium text-slate-800">
                            {{ $payment->receiver?->name ?? '—' }}
                        </dd>
                    </div>

                    @if($payment->session)
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">POS Session</dt>
                            <dd class="font-medium text-slate-800">
                                {{ $payment->session->session_number ?? 'Session recorded' }}
                            </dd>
                        </div>
                    @endif

                </dl>
            </div>

        </div>

        {{-- Amount Summary --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 border-b border-slate-200 p-6 sm:p-8">

            <div class="rounded-lg bg-blue-50 p-4">
                <p class="text-xs font-medium text-blue-700">Amount Received</p>
                <p class="mt-2 text-xl font-bold text-blue-900">
                    KSh {{ number_format((float) $payment->amount, 2) }}
                </p>
            </div>

            <div class="rounded-lg bg-green-50 p-4">
                <p class="text-xs font-medium text-green-700">Amount Allocated</p>
                <p class="mt-2 text-xl font-bold text-green-900">
                    KSh {{ number_format($allocatedTotal, 2) }}
                </p>
            </div>

            <div class="rounded-lg bg-slate-50 p-4">
                <p class="text-xs font-medium text-slate-500">Unallocated Amount</p>
                <p class="mt-2 text-xl font-bold text-slate-800">
                    KSh {{ number_format($unallocatedTotal, 2) }}
                </p>
            </div>

        </div>

        {{-- Allocation Breakdown --}}
        <div class="p-6 sm:p-8">

            <div class="mb-5">
                <h3 class="text-base font-semibold text-slate-800">
                    Payment Allocation Details
                </h3>
                <p class="mt-1 text-sm text-slate-500">
                    Credit sales against which this payment was allocated.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[800px] text-left text-sm">

                    <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Sale Number</th>
                            <th class="px-4 py-3 font-semibold">Sale Date</th>
                            <th class="px-4 py-3 text-right font-semibold">Sale Total</th>
                            <th class="px-4 py-3 text-right font-semibold">Payment Allocated</th>
                            <th class="px-4 py-3 text-right font-semibold">Remaining Balance</th>
                            <th class="px-4 py-3 font-semibold">Sale Status</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">

                        @forelse($payment->allocations as $allocation)

                            @php
                                $sale = $allocation->sale;
                            @endphp

                            @if($sale)
                                <tr>
                                    <td class="px-4 py-4">
                                        <a href="{{ route('pos.sales.show', $sale) }}"
                                           class="font-semibold text-[#1034A6] hover:underline print:text-slate-800">
                                            {{ $sale->sale_number }}
                                        </a>
                                    </td>

                                    <td class="px-4 py-4 text-slate-600">
                                        {{ $sale->sold_at?->format('d M Y') ?? $sale->created_at?->format('d M Y') ?? '—' }}
                                    </td>

                                    <td class="px-4 py-4 text-right font-medium text-slate-700">
                                        KSh {{ number_format((float) $sale->total_amount, 2) }}
                                    </td>

                                    <td class="px-4 py-4 text-right font-semibold text-green-700">
                                        KSh {{ number_format((float) $allocation->amount_allocated, 2) }}
                                    </td>

                                    <td class="px-4 py-4 text-right font-semibold {{ (float) $sale->balance_due > 0 ? 'text-red-600' : 'text-green-700' }}">
                                        KSh {{ number_format((float) $sale->balance_due, 2) }}
                                    </td>

                                    <td class="px-4 py-4">
                                        @if((float) $sale->balance_due <= 0)
                                            <span class="inline-flex rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-800">
                                                Completed
                                            </span>
                                        @else
                                            <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">
                                                Credit
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endif

                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center">
                                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                                        <i data-lucide="file-text" class="h-6 w-6 text-slate-400"></i>
                                    </div>

                                    <h3 class="mt-3 text-sm font-semibold text-slate-800">
                                        No Allocations Found
                                    </h3>

                                    <p class="mt-1 text-sm text-slate-500">
                                        No credit sales are linked to this payment.
                                    </p>
                                </td>
                            </tr>
                        @endforelse

                    </tbody>

                    @if($payment->allocations->isNotEmpty())
                        <tfoot class="border-t-2 border-slate-200 bg-slate-50">
                            <tr>
                                <td colspan="3" class="px-4 py-4 text-right font-semibold text-slate-700">
                                    Total Allocated
                                </td>
                                <td class="px-4 py-4 text-right font-bold text-green-700">
                                    KSh {{ number_format($allocatedTotal, 2) }}
                                </td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    @endif

                </table>
            </div>

        </div>

        {{-- Notes --}}
        @if($payment->notes)
            <div class="border-t border-slate-200 px-6 py-5 sm:px-8">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Payment Notes
                </h3>
                <p class="mt-2 whitespace-pre-line text-sm text-slate-700">
                    {{ $payment->notes }}
                </p>
            </div>
        @endif

        {{-- Receipt Footer --}}
        <div class="border-t border-slate-200 bg-slate-50 px-6 py-5 text-center sm:px-8 print:bg-white">
            <p class="text-sm font-semibold text-slate-700">
                Thank you. This receipt confirms the customer account payment recorded above.
            </p>
            <p class="mt-1 text-xs text-slate-400">
                Receipt {{ $payment->payment_number }}
                &middot;
                Generated {{ now()->format('d M Y, h:i A') }}
            </p>
        </div>

    </div>

</div>

<style>
@media print {
    @page {
        size: A4;
        margin: 12mm;
    }

    body {
        background: #fff !important;
    }

    body * {
        visibility: hidden;
    }

    .space-y-6,
    .space-y-6 * {
        visibility: visible;
    }

    .space-y-6 {
        position: absolute;
        inset: 0;
        width: 100%;
    }

    .print\:hidden {
        display: none !important;
    }

    a {
        text-decoration: none !important;
    }
}
</style>
@endsection
