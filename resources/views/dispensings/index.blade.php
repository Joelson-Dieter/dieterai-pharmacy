@extends('layouts.app')

@section('title', 'Dispensing')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Dispensing</h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage prescription and over-the-counter medicine dispensing.
            </p>
        </div>

        @can('dispensings.create')
            <a href="{{ route('dispensings.create') }}"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="plus" class="h-4 w-4"></i>
                New Dispensing
            </a>
        @endcan
    </div>

    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Dispensings</p>
                <i data-lucide="clipboard-list" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">{{ number_format($totalDispensings) }}</p>
            <p class="mt-1 text-xs text-slate-400">All dispensing records</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Completed</p>
                <i data-lucide="check-circle" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">{{ number_format($completedDispensings) }}</p>
            <p class="mt-1 text-xs text-slate-400">Successfully dispensed</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Today's Dispensing</p>
                <i data-lucide="calendar-check" class="h-5 w-5 text-[#738BA5]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">{{ number_format($todayDispensings) }}</p>
            <p class="mt-1 text-xs text-slate-400">Records created today</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Today's Sales</p>
                <i data-lucide="wallet" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                KSh {{ number_format((float) $todaySales, 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Completed dispensing value</p>
        </div>

    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="rounded-xl border border-amber-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Outstanding Customer Balances</p>
            <p class="mt-2 text-2xl font-bold text-amber-600">
                KSh {{ number_format((float) $outstandingBalance, 2) }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Dispensing Workflow</p>
            <p class="mt-2 text-sm text-slate-600">
                Stock is allocated automatically using FEFO, and every batch deduction is recorded in stock movements.
            </p>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Dispensing Records</h2>
            <p class="mt-1 text-sm text-slate-500">Search and review completed dispensing transactions.</p>
        </div>

        <form method="GET" action="{{ route('dispensings.index') }}"
            class="border-b border-slate-200 bg-slate-50 p-5">

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">

                <div class="lg:col-span-2">
                    <label for="search" class="mb-1.5 block text-xs font-semibold text-slate-600">Search</label>
                    <input type="text" name="search" id="search" value="{{ $search }}"
                        placeholder="Dispensing no., receipt, patient or phone"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label for="dispensing_type" class="mb-1.5 block text-xs font-semibold text-slate-600">Type</label>
                    <select name="dispensing_type" id="dispensing_type"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All types</option>
                        <option value="prescription" @selected($type === 'prescription')>Prescription</option>
                        <option value="otc" @selected($type === 'otc')>Over the Counter</option>
                    </select>
                </div>

                <div>
                    <label for="status" class="mb-1.5 block text-xs font-semibold text-slate-600">Status</label>
                    <select name="status" id="status"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All statuses</option>
                        <option value="completed" @selected($status === 'completed')>Completed</option>
                        <option value="cancelled" @selected($status === 'cancelled')>Cancelled</option>
                    </select>
                </div>

                <div>
                    <label for="payment_status" class="mb-1.5 block text-xs font-semibold text-slate-600">Payment</label>
                    <select name="payment_status" id="payment_status"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All payments</option>
                        <option value="paid" @selected($paymentStatus === 'paid')>Paid</option>
                        <option value="partial" @selected($paymentStatus === 'partial')>Partial</option>
                        <option value="unpaid" @selected($paymentStatus === 'unpaid')>Unpaid</option>
                    </select>
                </div>

                <div>
                    <label for="date_from" class="mb-1.5 block text-xs font-semibold text-slate-600">From</label>
                    <input type="date" name="date_from" id="date_from" value="{{ $dateFrom }}"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label for="date_to" class="mb-1.5 block text-xs font-semibold text-slate-600">To</label>
                    <input type="date" name="date_to" id="date_to" value="{{ $dateTo }}"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

            </div>

            <div class="mt-4 flex flex-wrap gap-2">
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#0b2785]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    Apply Filters
                </button>

                <a href="{{ route('dispensings.index') }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100">
                    Clear Filters
                </a>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1050px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Dispensing</th>
                        <th class="px-5 py-4 font-semibold">Patient / Customer</th>
                        <th class="px-5 py-4 font-semibold">Type</th>
                        <th class="px-5 py-4 font-semibold">Date</th>
                        <th class="px-5 py-4 text-right font-semibold">Items</th>
                        <th class="px-5 py-4 text-right font-semibold">Total</th>
                        <th class="px-5 py-4 text-right font-semibold">Balance</th>
                        <th class="px-5 py-4 font-semibold">Payment</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        <th class="px-5 py-4 text-right font-semibold">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse($dispensings as $dispensing)
                        @php
                            $paymentClass = match($dispensing->payment_status) {
                                'paid' => 'bg-green-50 text-green-700',
                                'partial' => 'bg-amber-50 text-amber-700',
                                'unpaid' => 'bg-red-50 text-red-700',
                                default => 'bg-slate-100 text-slate-600',
                            };
                        @endphp

                        <tr class="transition-colors duration-150 hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-800">{{ $dispensing->dispensing_number }}</div>
                                <div class="mt-1 text-xs text-slate-500">{{ $dispensing->receipt_number }}</div>
                            </td>

                            <td class="px-5 py-4">
                                <div class="font-medium text-slate-800">
                                    {{ $dispensing->patientCustomer?->full_name ?? 'Customer unavailable' }}
                                </div>
                                <div class="mt-1 text-xs text-slate-500">
                                    {{ $dispensing->patientCustomer?->phone ?? '—' }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $dispensing->dispensing_type === 'prescription' ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-700' }}">
                                    {{ $dispensing->dispensing_type === 'prescription' ? 'Prescription' : 'OTC' }}
                                </span>
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                {{ $dispensing->dispensed_at?->format('d M Y, H:i') ?? '—' }}
                            </td>

                            <td class="px-5 py-4 text-right text-slate-700">
                                {{ $dispensing->items_count }}
                            </td>

                            <td class="px-5 py-4 text-right font-semibold text-slate-800 whitespace-nowrap">
                                KSh {{ number_format((float) $dispensing->total_amount, 2) }}
                            </td>

                            <td class="px-5 py-4 text-right font-medium text-slate-700 whitespace-nowrap">
                                KSh {{ number_format((float) $dispensing->balance_due, 2) }}
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $paymentClass }}">
                                    {{ ucfirst($dispensing->payment_status) }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $dispensing->status === 'completed' ? 'bg-green-50 text-green-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ ucfirst($dispensing->status) }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('dispensings.show', $dispensing) }}"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-[#1034A6] hover:bg-blue-50">
                                    <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-5 py-16 text-center">
                                <i data-lucide="clipboard-list" class="mx-auto h-10 w-10 text-slate-300"></i>
                                <h3 class="mt-3 text-sm font-semibold text-slate-700">No dispensing records found</h3>
                                <p class="mt-1 text-sm text-slate-500">Start by creating a new dispensing transaction.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($dispensings->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $dispensings->links() }}
            </div>
        @endif

    </div>
</div>
@endsection
