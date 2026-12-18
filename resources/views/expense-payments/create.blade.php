@extends('layouts.app')

@section('title', 'Record Expense Payment')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-800">Record Payment</h1>
            <p class="mt-1 text-sm text-slate-500">
                Record a payment against expense {{ $expense->expense_number }}.
            </p>
        </div>

        <a href="{{ route('expenses.show', $expense) }}"
            class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Expense
        </a>
    </div>

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            Please correct the highlighted fields and try again.
        </div>
    @endif

    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <p class="text-xs text-slate-500">Expense Number</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">{{ $expense->expense_number }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-500">Expense Total</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $expense->currency }} {{ number_format((float) $expense->total_amount, 2) }}
                </p>
            </div>
            <div>
                <p class="text-xs text-slate-500">Outstanding Balance</p>
                <p class="mt-1 text-sm font-semibold text-amber-700">
                    {{ $expense->currency }} {{ number_format((float) $expense->balance_due, 2) }}
                </p>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('expenses.payments.store', $expense) }}" class="space-y-6">
        @csrf

        @include('expense-payments._form')

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('expenses.show', $expense) }}"
                class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#0b2785]">
                <i data-lucide="save" class="h-4 w-4"></i>
                Save Payment Draft
            </button>
        </div>
    </form>

</div>
@endsection
