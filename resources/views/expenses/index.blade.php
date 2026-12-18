@extends('layouts.app')

@section('title', 'Expense Register')

@section('content')
@php
    $money = fn ($amount) => 'KSh ' . number_format((float) $amount, 2);
@endphp

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-800">Expense Register</h1>
            <p class="mt-1 text-sm text-slate-500">
                Record, monitor and manage pharmacy operating expenses and payments.
            </p>
        </div>

        @can('expenses.create')
            <a href="{{ route('expenses.create') }}"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Record Expense
            </a>
        @endcan
    </div>

    {{-- Notifications --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    {{-- Compact Financial Summary --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">

        {{-- Total Expenses --}}
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-slate-500">Total Expenses</p>
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-[#1034A6]">
                    <i data-lucide="receipt" class="h-4 w-4"></i>
                </div>
            </div>
            <p class="mt-3 text-xl font-bold tracking-tight text-slate-800">
                {{ $money($summary['total'] ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Total posted expenses</p>
        </div>

        {{-- Cash Paid --}}
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-slate-500">Cash Paid</p>
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-green-50 text-green-700">
                    <i data-lucide="wallet" class="h-4 w-4"></i>
                </div>
            </div>
            <p class="mt-3 text-xl font-bold tracking-tight text-slate-800">
                {{ $money($summary['paid'] ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Cash payments recorded</p>
        </div>

        {{-- Outstanding --}}
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-slate-500">Outstanding</p>
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-700">
                    <i data-lucide="clock" class="h-4 w-4"></i>
                </div>
            </div>
            <p class="mt-3 text-xl font-bold tracking-tight text-amber-600">
                {{ $money($summary['outstanding'] ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Unsettled expense balances</p>
        </div>

        {{-- Posted Expenses --}}
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-slate-500">Posted Expenses</p>
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                    <i data-lucide="check-circle" class="h-4 w-4"></i>
                </div>
            </div>
            <p class="mt-3 text-xl font-bold tracking-tight text-slate-800">
                {{ number_format($summary['posted'] ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Finalised records</p>
        </div>

        {{-- Draft Expenses --}}
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-slate-500">Draft Expenses</p>
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                    <i data-lucide="file-edit" class="h-4 w-4"></i>
                </div>
            </div>
            <p class="mt-3 text-xl font-bold tracking-tight text-slate-800">
                {{ number_format($summary['drafts'] ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Awaiting review and posting</p>
        </div>

    </div>

    {{-- Expense Records --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-bold text-slate-800">Expense Records</h2>
            <p class="mt-1 text-xs text-slate-500">
                Search, filter and review pharmacy expense transactions.
            </p>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('expenses.index') }}"
            class="border-b border-slate-200 bg-slate-50 p-4">

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">

                <div class="lg:col-span-2">
                    <label for="search" class="mb-1.5 block text-xs font-semibold text-slate-600">Search</label>
                    <input type="text" name="search" id="search"
                        value="{{ request('search') }}"
                        placeholder="Expense no., payee, description..."
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label for="category_id" class="mb-1.5 block text-xs font-semibold text-slate-600">Category</label>
                    <select name="category_id" id="category_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="mb-1.5 block text-xs font-semibold text-slate-600">Record Status</label>
                    <select name="status" id="status"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All statuses</option>
                        <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                        <option value="posted" @selected(request('status') === 'posted')>Posted</option>
                        <option value="voided" @selected(request('status') === 'voided')>Voided</option>
                    </select>
                </div>

                <div>
                    <label for="payment_status" class="mb-1.5 block text-xs font-semibold text-slate-600">Payment</label>
                    <select name="payment_status" id="payment_status"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All payments</option>
                        <option value="unpaid" @selected(request('payment_status') === 'unpaid')>Unpaid</option>
                        <option value="partially_paid" @selected(request('payment_status') === 'partially_paid')>Partially Paid</option>
                        <option value="paid" @selected(request('payment_status') === 'paid')>Paid</option>
                    </select>
                </div>

                <div>
                    <label for="date_from" class="mb-1.5 block text-xs font-semibold text-slate-600">From</label>
                    <input type="date" name="date_from" id="date_from"
                        value="{{ request('date_from') }}"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label for="date_to" class="mb-1.5 block text-xs font-semibold text-slate-600">To</label>
                    <input type="date" name="date_to" id="date_to"
                        value="{{ request('date_to') }}"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

            </div>

            <div class="mt-3 flex flex-wrap gap-2">
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2 text-xs font-semibold text-white hover:bg-[#0b2785]">
                    <i data-lucide="filter" class="h-3.5 w-3.5"></i>
                    Apply Filters
                </button>

                <a href="{{ route('expenses.index') }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100">
                    <i data-lucide="x" class="h-3.5 w-3.5"></i>
                    Clear Filters
                </a>
            </div>
        </form>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1150px] text-left text-sm">
                <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Expense</th>
                        <th class="px-5 py-3 font-semibold">Date</th>
                        <th class="px-5 py-3 font-semibold">Category</th>
                        <th class="px-5 py-3 font-semibold">Payee / Supplier</th>
                        <th class="px-5 py-3 text-right font-semibold">Total</th>
                        <th class="px-5 py-3 text-right font-semibold">Paid</th>
                        <th class="px-5 py-3 text-right font-semibold">Balance</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold">Payment</th>
                        <th class="px-5 py-3 text-right font-semibold">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse($expenses as $expense)
                        @php
                            $statusClass = match($expense->status) {
                                'posted' => 'bg-green-50 text-green-700',
                                'voided' => 'bg-red-50 text-red-700',
                                default => 'bg-slate-100 text-slate-600',
                            };

                            $paymentClass = match($expense->payment_status) {
                                'paid' => 'bg-green-50 text-green-700',
                                'partially_paid' => 'bg-amber-50 text-amber-700',
                                'unpaid' => 'bg-red-50 text-red-700',
                                default => 'bg-slate-100 text-slate-600',
                            };
                        @endphp

                        <tr class="transition-colors duration-150 hover:bg-slate-50">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-800">
                                    {{ $expense->expense_number }}
                                </div>
                                <div class="mt-1 max-w-xs truncate text-xs text-slate-500">
                                    {{ $expense->description }}
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-5 py-3.5 text-slate-600">
                                {{ $expense->expense_date?->format('d M Y') ?? '—' }}
                            </td>

                            <td class="px-5 py-3.5 text-slate-600">
                                {{ $expense->category?->name ?? '—' }}
                            </td>

                            <td class="px-5 py-3.5">
                                <div class="font-medium text-slate-800">
                                    {{ $expense->supplier?->name ?? $expense->payee_name ?? '—' }}
                                </div>
                                @if($expense->supplier?->code)
                                    <div class="mt-1 text-xs text-slate-500">{{ $expense->supplier->code }}</div>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold text-slate-800">
                                {{ $money($expense->total_amount) }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-3.5 text-right text-slate-700">
                                {{ $money($expense->amount_paid) }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-medium {{ (float) $expense->balance_due > 0 ? 'text-amber-600' : 'text-green-700' }}">
                                {{ $money($expense->balance_due) }}
                            </td>

                            <td class="px-5 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $statusClass }}">
                                    {{ ucfirst($expense->status) }}
                                </span>
                            </td>

                            <td class="px-5 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $paymentClass }}">
                                    {{ ucwords(str_replace('_', ' ', $expense->payment_status)) }}
                                </span>
                            </td>

                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('expenses.show', $expense) }}"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-[#1034A6] hover:bg-blue-50">
                                    <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-5 py-14 text-center">
                                <i data-lucide="receipt" class="mx-auto h-9 w-9 text-slate-300"></i>
                                <h3 class="mt-3 text-sm font-semibold text-slate-700">
                                    No expense records found
                                </h3>
                                <p class="mt-1 text-xs text-slate-500">
                                    Adjust your filters or record your first expense.
                                </p>

                                @can('expenses.create')
                                    <a href="{{ route('expenses.create') }}"
                                        class="mt-4 inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2 text-xs font-semibold text-white hover:bg-[#0b2785]">
                                        <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                                        Record Expense
                                    </a>
                                @endcan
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
