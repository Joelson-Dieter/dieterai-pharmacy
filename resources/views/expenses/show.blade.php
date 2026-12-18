@extends('layouts.app')

@section('title', 'Expense Details')

@section('content')
@php
    $money = fn ($amount) => 'KSh ' . number_format((float) $amount, 2);

    $statusStyles = [
        'draft' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'posted' => 'bg-green-50 text-green-700 ring-green-200',
        'voided' => 'bg-red-50 text-red-700 ring-red-200',
    ];

    $paymentStyles = [
        'unpaid' => 'bg-red-50 text-red-700 ring-red-200',
        'partially_paid' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'paid' => 'bg-green-50 text-green-700 ring-green-200',
    ];

    $cashPaid = (float) ($expense->cash_paid ?? $expense->amount_paid);
    $whtPaid = (float) ($expense->withholding_tax_paid ?? 0);
    $settled = $cashPaid + $whtPaid;
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm text-slate-500 mb-2">
                <a href="{{ route('expenses.index') }}" class="hover:text-[#1034A6]">Expense Register</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Expense Details</span>
            </div>

            <h1 class="text-2xl font-bold text-slate-800">Expense Details</h1>
            <p class="mt-1 text-sm text-slate-500">
                Review expense information, settlement and transaction history.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('expenses.index') }}"
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Back
            </a>

            @if($expense->status === 'draft')
                @can('expenses.edit')
                    <a href="{{ route('expenses.edit', $expense) }}"
                       class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-[#1034A6] text-white text-sm font-semibold hover:bg-blue-900">
                        <i data-lucide="pencil" class="w-4 h-4"></i>
                        Edit Expense
                    </a>
                @endcan
            @endif
        </div>
    </div>

    {{-- Messages --}}
    @if(session('success'))
        <div class="flex items-start gap-3 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">
            <i data-lucide="check-circle" class="w-5 h-5 shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <p class="font-semibold mb-2">Please correct the following:</p>
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Expense Summary --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-sm text-slate-500">Expense Total</p>
            <p class="mt-2 text-xl font-bold text-slate-800 tabular-nums">
                {{ $money($expense->total_amount) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Including applicable VAT</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-sm text-slate-500">Cash Paid</p>
            <p class="mt-2 text-xl font-bold text-green-700 tabular-nums">
                {{ $money($cashPaid) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Posted cash payments</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-sm text-slate-500">WHT Withheld</p>
            <p class="mt-2 text-xl font-bold text-slate-800 tabular-nums">
                {{ $money($whtPaid) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Posted withholding tax</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-sm text-slate-500">Outstanding Balance</p>
            <p class="mt-2 text-xl font-bold {{ (float) $expense->balance_due > 0 ? 'text-red-600' : 'text-green-700' }} tabular-nums">
                {{ $money($expense->balance_due) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Remaining supplier payable</p>
        </div>

    </div>

    {{-- Main Details --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        <div class="xl:col-span-2 space-y-6">

            {{-- General Information --}}
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="font-semibold text-slate-800">Expense Information</h2>
                        <p class="text-xs text-slate-500 mt-1">General transaction details</p>
                    </div>

                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusStyles[$expense->status] ?? 'bg-slate-100 text-slate-700 ring-slate-200' }}">
                        {{ ucfirst($expense->status) }}
                    </span>
                </div>

                <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-5">

                    <div>
                        <p class="text-xs text-slate-500">Expense Number</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">{{ $expense->expense_number }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-slate-500">Expense Date</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">
                            {{ $expense->expense_date?->format('d M Y') ?? '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-slate-500">Due Date</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">
                            {{ $expense->due_date?->format('d M Y') ?? '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-slate-500">Expense Category</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">
                            {{ $expense->category?->name ?? '—' }}
                        </p>
                        <p class="text-xs text-slate-400">
                            {{ $expense->category?->classification_label ?? '' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-slate-500">Payee Type</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">
                            {{ ucfirst(str_replace('_', ' ', $expense->payee_type ?? 'other')) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-slate-500">Payee / Supplier</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">
                            {{ $expense->supplier?->name ?? $expense->payee_name ?? '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-slate-500">Reference Number</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">
                            {{ $expense->reference_number ?: '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-slate-500">Currency</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">
                            {{ $expense->currency }}
                            @if((float) $expense->exchange_rate !== 1.0)
                                <span class="text-xs text-slate-500">
                                    (Rate: {{ number_format((float) $expense->exchange_rate, 4) }})
                                </span>
                            @endif
                        </p>
                    </div>

                    <div class="sm:col-span-2">
                        <p class="text-xs text-slate-500">Description</p>
                        <p class="mt-1 text-sm text-slate-800 whitespace-pre-line">
                            {{ $expense->description }}
                        </p>
                    </div>

                    @if($expense->notes)
                        <div class="sm:col-span-2">
                            <p class="text-xs text-slate-500">Notes</p>
                            <p class="mt-1 text-sm text-slate-700 whitespace-pre-line">{{ $expense->notes }}</p>
                        </div>
                    @endif

                    @if($expense->internal_notes)
                        <div class="sm:col-span-2">
                            <p class="text-xs text-slate-500">Internal Notes</p>
                            <p class="mt-1 text-sm text-slate-700 whitespace-pre-line">{{ $expense->internal_notes }}</p>
                        </div>
                    @endif

                </div>
            </div>

            {{-- Financial Breakdown --}}
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200">
                    <h2 class="font-semibold text-slate-800">Financial Breakdown</h2>
                    <p class="text-xs text-slate-500 mt-1">Expense calculation and tax details</p>
                </div>

                <div class="p-5 space-y-4">

                    <div class="flex justify-between gap-4 text-sm">
                        <span class="text-slate-600">Subtotal</span>
                        <span class="font-medium text-slate-800 tabular-nums">{{ $money($expense->subtotal) }}</span>
                    </div>

                    <div class="flex justify-between gap-4 text-sm">
                        <span class="text-slate-600">Discount</span>
                        <span class="font-medium text-slate-800 tabular-nums">{{ $money($expense->discount_amount) }}</span>
                    </div>

                    <div class="flex justify-between gap-4 text-sm">
                        <span class="text-slate-600">Taxable Base</span>
                        <span class="font-medium text-slate-800 tabular-nums">
                            {{ $money((float) $expense->subtotal - (float) $expense->discount_amount) }}
                        </span>
                    </div>

                    <div class="flex justify-between gap-4 text-sm">
                        <span class="text-slate-600">
                            VAT ({{ number_format((float) $expense->vat_rate, 2) }}%)
                        </span>
                        <span class="font-medium text-slate-800 tabular-nums">{{ $money($expense->vat_amount) }}</span>
                    </div>

                    <div class="flex justify-between gap-4 text-sm">
                        <span class="text-slate-600">
                            Withholding Tax ({{ number_format((float) $expense->withholding_tax_rate, 2) }}%)
                        </span>
                        <span class="font-medium text-slate-800 tabular-nums">{{ $money($expense->withholding_tax_amount) }}</span>
                    </div>

                    <div class="border-t border-slate-200 pt-4 flex justify-between gap-4">
                        <span class="font-semibold text-slate-800">Total Expense</span>
                        <span class="text-lg font-bold text-slate-900 tabular-nums">{{ $money($expense->total_amount) }}</span>
                    </div>

                    <div class="rounded-lg bg-slate-50 border border-slate-200 p-4 space-y-3">
                        <div class="flex justify-between gap-4 text-sm">
                            <span class="text-slate-600">Total Settled (Cash + WHT)</span>
                            <span class="font-semibold text-slate-800 tabular-nums">{{ $money($settled) }}</span>
                        </div>

                        <div class="flex justify-between gap-4 text-sm">
                            <span class="text-slate-600">Cash Payable After WHT</span>
                            <span class="font-semibold text-slate-800 tabular-nums">
                                {{ $money(max(0, (float) $expense->total_amount - (float) $expense->withholding_tax_amount)) }}
                            </span>
                        </div>
                    </div>

                </div>
            </div>

            {{-- Payment History --}}
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="font-semibold text-slate-800">Payment History</h2>
                        <p class="text-xs text-slate-500 mt-1">
                            Recorded cash payments and withholding tax settlements
                        </p>
                    </div>

                    <span class="text-xs font-medium text-slate-500">
                        {{ $expense->payments->count() }} record(s)
                    </span>
                </div>

                @if($expense->payments->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Payment</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Date</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase">Method</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold text-slate-500 uppercase">Cash</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold text-slate-500 uppercase">WHT</th>
                                    <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase">Status</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold text-slate-500 uppercase">Actions</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                @foreach($expense->payments as $payment)
                                    <tr class="hover:bg-slate-50 align-top">
                                        <td class="px-4 py-3">
                                            <p class="text-sm font-semibold text-slate-800">
                                                {{ $payment->payment_number }}
                                            </p>

                                            @if($payment->payment_reference)
                                                <p class="text-xs text-slate-400 mt-1">
                                                    Ref: {{ $payment->payment_reference }}
                                                </p>
                                            @endif

                                            @if($payment->mpesa_transaction_code)
                                                <p class="text-xs text-slate-400">
                                                    M-Pesa: {{ $payment->mpesa_transaction_code }}
                                                </p>
                                            @endif
                                        </td>

                                        <td class="px-4 py-3 text-sm text-slate-600 whitespace-nowrap">
                                            {{ $payment->payment_date?->format('d M Y') ?? '—' }}
                                        </td>

                                        <td class="px-4 py-3 text-sm text-slate-600">
                                            {{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}
                                        </td>

                                        <td class="px-4 py-3 text-right text-sm font-medium text-slate-800 tabular-nums whitespace-nowrap">
                                            {{ $money($payment->amount) }}
                                        </td>

                                        <td class="px-4 py-3 text-right text-sm font-medium text-slate-800 tabular-nums whitespace-nowrap">
                                            {{ $money($payment->withholding_tax_amount) }}
                                        </td>

                                        <td class="px-4 py-3 text-center">
                                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset
                                                {{ $statusStyles[$payment->status] ?? 'bg-slate-100 text-slate-700 ring-slate-200' }}">
                                                {{ ucfirst($payment->status) }}
                                            </span>
                                        </td>

                                        <td class="px-4 py-3">
                                            <div class="flex flex-col items-end gap-2 min-w-[110px]">

                                                {{-- Edit Draft Payment --}}
                                                @if($payment->isDraft())
                                                    @can('expenses.payments.edit')
                                                        <a href="{{ route('expenses.payments.edit', [$expense, $payment]) }}"
                                                           class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#1034A6] hover:text-blue-900">
                                                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                                            Edit
                                                        </a>
                                                    @endcan

                                                    {{-- Post Draft Payment --}}
                                                    @can('expenses.payments.post')
                                                        <form method="POST"
                                                              action="{{ route('expenses.payments.post', [$expense, $payment]) }}"
                                                              onsubmit="return confirm('Post this payment? The expense balance will be updated.');">
                                                            @csrf
                                                            <button type="submit"
                                                                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-green-700 hover:text-green-900">
                                                                <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                                                                Post
                                                            </button>
                                                        </form>
                                                    @endcan
                                                @endif

                                                {{-- Void Posted Payment --}}
                                                @if($payment->isPosted())
                                                    @can('expenses.payments.void')
                                                        <button type="button"
                                                                onclick="document.getElementById('void-payment-{{ $payment->id }}').classList.toggle('hidden')"
                                                                class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-700 hover:text-red-900">
                                                            <i data-lucide="ban" class="w-3.5 h-3.5"></i>
                                                            Void
                                                        </button>
                                                    @endcan
                                                @endif

                                                @if($payment->isVoided())
                                                    <span class="text-xs text-slate-400">No actions</span>
                                                @endif

                                                @if($payment->isDraft() &&
                                                    !auth()->user()->can('expenses.payments.edit') &&
                                                    !auth()->user()->can('expenses.payments.post'))
                                                    <span class="text-xs text-slate-400">No actions</span>
                                                @endif
                                            </div>

                                            {{-- Void Payment Form --}}
                                            @if($payment->isPosted())
                                                @can('expenses.payments.void')
                                                    <div id="void-payment-{{ $payment->id }}"
                                                         class="hidden mt-3 min-w-[190px]">
                                                        <form method="POST"
                                                              action="{{ route('expenses.payments.void', [$expense, $payment]) }}"
                                                              onsubmit="return confirm('Are you sure you want to void this payment? The expense balance will be recalculated.');"
                                                              class="space-y-2">
                                                            @csrf

                                                            <label for="void_reason_{{ $payment->id }}"
                                                                   class="block text-xs font-medium text-slate-600">
                                                                Reason for voiding
                                                            </label>

                                                            <textarea name="void_reason"
                                                                      id="void_reason_{{ $payment->id }}"
                                                                      rows="3"
                                                                      required
                                                                      minlength="5"
                                                                      maxlength="1000"
                                                                      class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs focus:border-[#1034A6] focus:ring-[#1034A6]"
                                                                      placeholder="Enter reason..."></textarea>

                                                            <button type="submit"
                                                                    class="w-full rounded-lg bg-red-600 px-3 py-2 text-xs font-semibold text-white hover:bg-red-700">
                                                                Confirm Void
                                                            </button>
                                                        </form>
                                                    </div>
                                                @endcan
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-5 py-10 text-center">
                        <i data-lucide="wallet" class="w-8 h-8 mx-auto text-slate-300"></i>
                        <p class="mt-3 text-sm font-medium text-slate-600">No payments recorded</p>
                        <p class="mt-1 text-xs text-slate-400">
                            Payment records will appear here once created.
                        </p>
                    </div>
                @endif
            </div>

        </div>

        {{-- Sidebar --}}
        <div class="space-y-6">

            {{-- Payment Status --}}
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <h2 class="font-semibold text-slate-800">Payment Status</h2>

                <div class="mt-4">
                    <span class="inline-flex rounded-full px-3 py-1.5 text-xs font-semibold ring-1 ring-inset {{ $paymentStyles[$expense->payment_status] ?? 'bg-slate-100 text-slate-700 ring-slate-200' }}">
                        {{ ucfirst(str_replace('_', ' ', $expense->payment_status)) }}
                    </span>
                </div>

                <div class="mt-5 space-y-3">
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-500">Expense Total</span>
                        <span class="font-medium text-slate-800">{{ $money($expense->total_amount) }}</span>
                    </div>

                    <div class="flex justify-between text-sm">
                        <span class="text-slate-500">Cash Paid</span>
                        <span class="font-medium text-green-700">{{ $money($cashPaid) }}</span>
                    </div>

                    <div class="flex justify-between text-sm">
                        <span class="text-slate-500">WHT Withheld</span>
                        <span class="font-medium text-slate-800">{{ $money($whtPaid) }}</span>
                    </div>

                    <div class="flex justify-between text-sm border-t border-slate-100 pt-3">
                        <span class="font-semibold text-slate-700">Balance Due</span>
                        <span class="font-bold text-slate-900">{{ $money($expense->balance_due) }}</span>
                    </div>
                </div>
            </div>

            {{-- Record Information --}}
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <h2 class="font-semibold text-slate-800">Record Information</h2>

                <div class="mt-4 space-y-4">
                    <div>
                        <p class="text-xs text-slate-500">Created By</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">
                            {{ $expense->creator?->name ?? '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-slate-500">Created At</p>
                        <p class="mt-1 text-sm text-slate-700">
                            {{ $expense->created_at?->format('d M Y, h:i A') ?? '—' }}
                        </p>
                    </div>

                    @if($expense->poster)
                        <div>
                            <p class="text-xs text-slate-500">Posted By</p>
                            <p class="mt-1 text-sm font-medium text-slate-800">
                                {{ $expense->poster->name }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500">Posted At</p>
                            <p class="mt-1 text-sm text-slate-700">
                                {{ $expense->posted_at?->format('d M Y, h:i A') ?? '—' }}
                            </p>
                        </div>
                    @endif

                    @if($expense->status === 'voided')
                        <div class="border-t border-slate-100 pt-4">
                            <p class="text-xs text-slate-500">Voided By</p>
                            <p class="mt-1 text-sm font-medium text-slate-800">
                                {{ $expense->voider?->name ?? '—' }}
                            </p>

                            <p class="text-xs text-slate-500 mt-3">Void Reason</p>
                            <p class="mt-1 text-sm text-red-700 whitespace-pre-line">
                                {{ $expense->void_reason ?: '—' }}
                            </p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Actions --}}
            <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
                <div>
                    <h2 class="font-semibold text-slate-800">Actions</h2>
                    <p class="text-xs text-slate-500 mt-1">Available actions for this expense</p>
                </div>

                {{-- Record Payment --}}
                @if($expense->status === 'posted' && (float) $expense->balance_due > 0)
                    @can('expenses.payments.create')
                        <a href="{{ route('expenses.payments.create', $expense) }}"
                           class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-900">
                            <i data-lucide="wallet" class="w-4 h-4"></i>
                            Record Payment
                        </a>
                    @endcan
                @endif

                {{-- Edit Draft --}}
                @if($expense->status === 'draft')
                    @can('expenses.edit')
                        <a href="{{ route('expenses.edit', $expense) }}"
                           class="w-full inline-flex justify-center items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            <i data-lucide="pencil" class="w-4 h-4"></i>
                            Edit Expense
                        </a>
                    @endcan
                @endif

                {{-- Post Draft --}}
                @if($expense->status === 'draft')
                    @can('expenses.post')
                        <form method="POST"
                              action="{{ route('expenses.post', $expense) }}"
                              onsubmit="return confirm('Post this expense? Once posted, it will become part of the expense records.');">
                            @csrf
                            <button type="submit"
                                    class="w-full inline-flex justify-center items-center gap-2 rounded-lg bg-green-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-700">
                                <i data-lucide="check-circle" class="w-4 h-4"></i>
                                Post Expense
                            </button>
                        </form>
                    @endcan
                @endif

                {{-- Void Posted Expense --}}
                @if($expense->status === 'posted')
                    @can('expenses.void')
                        <form method="POST"
                              action="{{ route('expenses.void', $expense) }}"
                              onsubmit="return confirm('Void this expense? This action requires a reason and cannot be undone.');"
                              class="space-y-3">
                            @csrf

                            <label for="void_reason" class="block text-xs font-medium text-slate-600">
                                Reason for voiding
                            </label>

                            <textarea name="void_reason"
                                      id="void_reason"
                                      rows="3"
                                      required
                                      minlength="5"
                                      maxlength="1000"
                                      class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]"
                                      placeholder="Enter a clear reason for voiding this expense..."></textarea>

                            <button type="submit"
                                    class="w-full inline-flex justify-center items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-semibold text-red-700 hover:bg-red-100">
                                <i data-lucide="ban" class="w-4 h-4"></i>
                                Void Expense
                            </button>
                        </form>
                    @endcan
                @endif

                @if($expense->status === 'draft')
                    <p class="text-xs text-slate-400 leading-relaxed">
                        Review and edit the draft before posting it. Posted expenses become controlled financial records.
                    </p>
                @elseif($expense->status === 'posted')
                    <p class="text-xs text-slate-400 leading-relaxed">
                        Void posted payments first before voiding an expense that has payment records.
                    </p>
                @else
                    <p class="text-xs text-slate-400 leading-relaxed">
                        This expense has been voided. No further actions are available.
                    </p>
                @endif
            </div>

        </div>
    </div>

</div>
@endsection