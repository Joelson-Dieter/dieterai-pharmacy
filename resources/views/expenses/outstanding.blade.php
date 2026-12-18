@extends('layouts.app')

@section('title', 'Outstanding Expenses')

@section('content')
@php
    $money = fn ($amount) => 'KSh ' . number_format((float) $amount, 2);
@endphp

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-800">Outstanding Expenses</h1>
            <p class="mt-1 text-sm text-slate-500">
                Monitor unpaid supplier balances, partial payments and overdue expenses.
            </p>
        </div>

        <a href="{{ route('expenses.index') }}"
            class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Expense Register
        </a>
    </div>

    {{-- Compact Financial Summary --}}
    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">

        {{-- Outstanding Balance --}}
        <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-slate-500">Outstanding Balance</p>
                <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-50 text-amber-700">
                    <i data-lucide="wallet" class="h-3.5 w-3.5"></i>
                </div>
            </div>
            <p class="mt-2 text-lg font-bold tracking-tight text-amber-600">
                {{ $money($summary['outstanding'] ?? 0) }}
            </p>
            <p class="mt-1 text-[11px] text-slate-400">Unsettled balances</p>
        </div>

        {{-- Unpaid Expenses --}}
        <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-slate-500">Unpaid Expenses</p>
                <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-red-50 text-red-700">
                    <i data-lucide="file-x" class="h-3.5 w-3.5"></i>
                </div>
            </div>
            <p class="mt-2 text-lg font-bold tracking-tight text-slate-800">
                {{ number_format($summary['unpaid'] ?? 0) }}
            </p>
            <p class="mt-1 text-[11px] text-slate-400">Awaiting first payment</p>
        </div>

        {{-- Partially Paid --}}
        <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-slate-500">Partially Paid</p>
                <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-50 text-[#1034A6]">
                    <i data-lucide="circle-dollar-sign" class="h-3.5 w-3.5"></i>
                </div>
            </div>
            <p class="mt-2 text-lg font-bold tracking-tight text-[#1034A6]">
                {{ number_format($summary['partially_paid'] ?? 0) }}
            </p>
            <p class="mt-1 text-[11px] text-slate-400">Partially settled records</p>
        </div>

        {{-- Overdue Expenses --}}
        <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-slate-500">Overdue Expenses</p>
                <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-red-50 text-red-700">
                    <i data-lucide="calendar-clock" class="h-3.5 w-3.5"></i>
                </div>
            </div>
            <p class="mt-2 text-lg font-bold tracking-tight text-red-600">
                {{ number_format($summary['overdue'] ?? 0) }}
            </p>
            <p class="mt-1 text-[11px] text-slate-400">Past their due date</p>
        </div>

        {{-- Overdue Amount --}}
        <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-slate-500">Overdue Amount</p>
                <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-red-50 text-red-700">
                    <i data-lucide="alert-circle" class="h-3.5 w-3.5"></i>
                </div>
            </div>
            <p class="mt-2 text-lg font-bold tracking-tight text-red-600">
                {{ $money($summary['overdue_amount'] ?? 0) }}
            </p>
            <p class="mt-1 text-[11px] text-slate-400">Balances past due date</p>
        </div>

    </div>

    {{-- Outstanding Expense Records --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-bold text-slate-800">Outstanding Expense Records</h2>
            <p class="mt-1 text-xs text-slate-500">
                Search, filter and monitor unpaid pharmacy expenses and supplier balances.
            </p>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('expenses.outstanding') }}"
            class="border-b border-slate-200 bg-slate-50 p-4">

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">

                <div class="lg:col-span-2">
                    <label for="search" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Search
                    </label>
                    <input type="text"
                        name="search"
                        id="search"
                        value="{{ request('search') }}"
                        placeholder="Expense no., payee, description..."
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label for="category" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Category
                    </label>
                    <select name="category" id="category"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category') == $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="payment_status" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Payment Status
                    </label>
                    <select name="payment_status" id="payment_status"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All statuses</option>
                        <option value="unpaid" @selected(request('payment_status') === 'unpaid')>Unpaid</option>
                        <option value="partially_paid" @selected(request('payment_status') === 'partially_paid')>Partially Paid</option>
                    </select>
                </div>

                <div>
                    <label for="date_from" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Expense Date From
                    </label>
                    <input type="date"
                        name="date_from"
                        id="date_from"
                        value="{{ request('date_from') }}"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label for="date_to" class="mb-1.5 block text-xs font-semibold text-slate-600">
                        Expense Date To
                    </label>
                    <input type="date"
                        name="date_to"
                        id="date_to"
                        value="{{ request('date_to') }}"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

            </div>

            <div class="mt-3 flex flex-wrap items-center justify-between gap-3">

                <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-600">
                    <input type="checkbox"
                        name="overdue"
                        value="1"
                        @checked(request()->boolean('overdue'))
                        class="h-4 w-4 rounded border-slate-300 text-[#1034A6] focus:ring-[#1034A6]">
                    Overdue expenses only
                </label>

                <div class="flex flex-wrap gap-2">
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#0b2785]">
                        <i data-lucide="filter" class="h-3.5 w-3.5"></i>
                        Apply Filters
                    </button>

                    <a href="{{ route('expenses.outstanding') }}"
                        class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-100">
                        <i data-lucide="x" class="h-3.5 w-3.5"></i>
                        Clear Filters
                    </a>
                </div>

            </div>
        </form>

        {{-- Table Header --}}
        <div class="flex flex-col gap-2 border-b border-slate-200 px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-800">Outstanding Expense Register</h3>
                <p class="mt-1 text-xs text-slate-500">
                    {{ number_format($expenses->total()) }} outstanding records
                </p>
            </div>

            <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-[#1034A6]">
                <i data-lucide="file-text" class="h-3.5 w-3.5"></i>
                {{ number_format($expenses->total()) }} Records
            </span>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1150px] text-left text-sm">

                <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Expense</th>
                        <th class="px-5 py-3 font-semibold">Payee / Supplier</th>
                        <th class="px-5 py-3 font-semibold">Due Date</th>
                        <th class="px-5 py-3 text-right font-semibold">Total</th>
                        <th class="px-5 py-3 text-right font-semibold">Cash Paid</th>
                        <th class="px-5 py-3 text-right font-semibold">WHT</th>
                        <th class="px-5 py-3 text-right font-semibold">Balance Due</th>
                        <th class="px-5 py-3 font-semibold">Payment Status</th>
                        <th class="px-5 py-3 text-right font-semibold">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($expenses as $expense)
                        @php
                            $overdue = $expense->due_date
                                && $expense->due_date->lt(today());

                            $withholdingTax = (float) $expense->withholding_tax_paid;

                            $paymentClass = match($expense->payment_status) {
                                'partially_paid' => 'bg-blue-50 text-blue-700',
                                'unpaid' => 'bg-amber-50 text-amber-700',
                                default => 'bg-slate-100 text-slate-600',
                            };
                        @endphp

                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            <td class="px-5 py-3.5">
                                <a href="{{ route('expenses.show', $expense) }}"
                                    class="font-semibold text-[#1034A6] hover:text-[#0b2785]">
                                    {{ $expense->expense_number }}
                                </a>

                                <div class="mt-1 text-xs text-slate-500">
                                    {{ $expense->expense_date?->format('d M Y') ?? '—' }}
                                </div>

                                <div class="mt-1 text-xs text-slate-500">
                                    {{ $expense->category?->name ?? '—' }}
                                </div>
                            </td>

                            <td class="px-5 py-3.5">
                                <div class="font-medium text-slate-800">
                                    {{ $expense->supplier?->name ?? $expense->payee_name ?? '—' }}
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-5 py-3.5">
                                @if($expense->due_date)
                                    <span class="{{ $overdue ? 'font-semibold text-red-600' : 'text-slate-600' }}">
                                        {{ $expense->due_date->format('d M Y') }}
                                    </span>

                                    @if($overdue)
                                        <div class="mt-1 inline-flex items-center gap-1 text-[11px] font-medium text-red-600">
                                            <i data-lucide="alert-circle" class="h-3 w-3"></i>
                                            {{ (int) $expense->due_date->diffInDays(today()) }} days overdue
                                        </div>
                                    @endif
                                @else
                                    <span class="text-xs text-slate-400">Not specified</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold text-slate-800">
                                {{ $money($expense->total_amount) }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-3.5 text-right text-slate-700">
                                {{ $money($expense->amount_paid) }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-3.5 text-right text-slate-700">
                                {{ $money($withholdingTax) }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold text-red-600">
                                {{ $money($expense->balance_due) }}
                            </td>

                            <td class="px-5 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $paymentClass }}">
                                    {{ ucwords(str_replace('_', ' ', $expense->payment_status)) }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                <a href="{{ route('expenses.show', $expense) }}"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-[#1034A6] transition hover:bg-blue-50">
                                    <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                    View
                                </a>
                            </td>

                        </tr>

                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-14 text-center">
                                <i data-lucide="file-check" class="mx-auto h-9 w-9 text-slate-300"></i>

                                <h3 class="mt-3 text-sm font-semibold text-slate-700">
                                    No outstanding expenses found
                                </h3>

                                <p class="mt-1 text-xs text-slate-500">
                                    Posted expenses with unpaid balances will appear here.
                                </p>

                                @if(request()->query())
                                    <a href="{{ route('expenses.outstanding') }}"
                                        class="mt-3 inline-flex items-center gap-2 text-xs font-semibold text-[#1034A6] hover:underline">
                                        <i data-lucide="rotate-ccw" class="h-3.5 w-3.5"></i>
                                        Clear Filters
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($expenses->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">
                {{ $expenses->links() }}
            </div>
        @endif

    </div>
</div>
@endsection
