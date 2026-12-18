@extends('layouts.app')

@section('title', 'Edit Recurring Expense')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Edit Recurring Expense</h1>
            <p class="mt-1 text-sm text-slate-500">
                Update the recurring expense details and generation schedule.
            </p>
        </div>

        <a href="{{ route('recurring-expenses.show', $recurringExpense) }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Details
        </a>
    </div>

    {{-- Flash Messages --}}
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

    {{-- Current Template Information --}}
    <div class="rounded-xl border border-blue-100 bg-blue-50 p-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                    Recurring Expense Number
                </p>
                <p class="mt-1 text-lg font-bold text-slate-800">
                    {{ $recurringExpense->recurring_number }}
                </p>
                <p class="mt-1 text-sm text-slate-600">
                    {{ number_format($recurringExpense->generation_count ?? 0) }} expense(s) generated from this template.
                </p>
            </div>

            <span class="inline-flex w-fit rounded-full px-3 py-1.5 text-xs font-semibold
                {{ $recurringExpense->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">
                {{ ucfirst($recurringExpense->status) }}
            </span>
        </div>
    </div>

    <form method="POST"
          action="{{ route('recurring-expenses.update', $recurringExpense) }}"
          class="space-y-6">
        @csrf
        @method('PUT')

        @include('recurring-expenses._form')

        {{-- Form Actions --}}
        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3">
            <a href="{{ route('recurring-expenses.show', $recurringExpense) }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-6 py-3 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="save" class="h-4 w-4"></i>
                Save Changes
            </button>
        </div>
    </form>

</div>
@endsection
