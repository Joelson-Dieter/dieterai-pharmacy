@extends('layouts.app')

@section('title', 'Operating Session Details')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Operating Session Details</h1>
            <p class="mt-1 text-sm text-slate-500">
                Review register activity, cash movements and session reconciliation.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('pos.sessions.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                All Sessions
            </a>

            <a href="{{ route('pos.registers.show', $session->pos_register_id) }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                <i data-lucide="monitor" class="h-4 w-4"></i>
                Register
            </a>

            @if($session->status === 'open' && (int) $session->opened_by === (int) auth()->id())
                @can('pos.sessions.close')
                    <a href="{{ route('pos.sessions.close.create', $session) }}"
                       class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                        <i data-lucide="lock" class="h-4 w-4"></i>
                        Close Session
                    </a>
                @endcan
            @endif
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    {{-- Session Identity --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                    Session Number
                </p>

                <h2 class="mt-1 text-xl font-bold text-slate-800">
                    {{ $session->session_number }}
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    {{ $session->register?->name ?? 'Unknown Register' }}
                    @if($session->register?->code)
                        · {{ $session->register->code }}
                    @endif
                </p>
            </div>

            @if($session->status === 'open')
                <span class="inline-flex w-fit items-center gap-2 rounded-full bg-green-100 px-3 py-1.5 text-xs font-semibold text-green-700">
                    <span class="h-2 w-2 rounded-full bg-green-500"></span>
                    Open Session
                </span>
            @else
                <span class="inline-flex w-fit items-center gap-2 rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700">
                    <span class="h-2 w-2 rounded-full bg-slate-500"></span>
                    Closed Session
                </span>
            @endif
        </div>
    </div>

    {{-- Session Summary --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Opening Cash Float</p>
                <i data-lucide="wallet" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-xl font-bold text-slate-800">
                KSh {{ number_format((float) $session->opening_float, 2) }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Cash Sales</p>
                <i data-lucide="shopping-cart" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-xl font-bold text-slate-800">
                KSh {{ number_format((float) $session->cash_sales_total, 2) }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Cash Received</p>
                <i data-lucide="arrow-down-circle" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-xl font-bold text-slate-800">
                KSh {{ number_format((float) $session->cash_in_total, 2) }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Cash Removed</p>
                <i data-lucide="arrow-up-circle" class="h-5 w-5 text-red-600"></i>
            </div>
            <p class="mt-3 text-xl font-bold text-slate-800">
                KSh {{ number_format((float) $session->cash_out_total, 2) }}
            </p>
        </div>

    </div>

    {{-- Cash Reconciliation --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-bold text-slate-800">Cash Reconciliation</h2>
            <p class="mt-1 text-sm text-slate-500">
                Summary of expected and counted physical cash.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">

            <div class="space-y-4">

                <div class="flex items-center justify-between gap-4">
                    <span class="text-sm text-slate-500">Opening Float</span>
                    <span class="text-sm font-semibold text-slate-800">
                        KSh {{ number_format((float) $session->opening_float, 2) }}
                    </span>
                </div>

                <div class="flex items-center justify-between gap-4">
                    <span class="text-sm text-slate-500">Cash Sales</span>
                    <span class="text-sm font-semibold text-green-700">
                        + KSh {{ number_format((float) $session->cash_sales_total, 2) }}
                    </span>
                </div>

                <div class="flex items-center justify-between gap-4">
                    <span class="text-sm text-slate-500">Cash Refunds</span>
                    <span class="text-sm font-semibold text-red-600">
                        - KSh {{ number_format((float) $session->cash_refunds_total, 2) }}
                    </span>
                </div>

                <div class="flex items-center justify-between gap-4">
                    <span class="text-sm text-slate-500">Additional Cash Received</span>
                    <span class="text-sm font-semibold text-green-700">
                        + KSh {{ number_format((float) $session->cash_in_total, 2) }}
                    </span>
                </div>

                <div class="flex items-center justify-between gap-4">
                    <span class="text-sm text-slate-500">Cash Removed</span>
                    <span class="text-sm font-semibold text-red-600">
                        - KSh {{ number_format((float) $session->cash_out_total, 2) }}
                    </span>
                </div>

                <div class="border-t border-slate-200 pt-4">
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-sm font-bold text-slate-800">Expected Cash</span>
                        <span class="text-lg font-bold text-[#1034A6]">
                            KSh {{ number_format((float) ($session->expected_cash ?? $session->calculateExpectedCash()), 2) }}
                        </span>
                    </div>
                </div>

            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-5">

                <p class="text-sm font-medium text-slate-500">Actual Cash Counted</p>

                <p class="mt-2 text-2xl font-bold text-slate-800">
                    @if($session->actual_cash !== null)
                        KSh {{ number_format((float) $session->actual_cash, 2) }}
                    @else
                        Not yet counted
                    @endif
                </p>

                <div class="my-5 border-t border-slate-200"></div>

                <p class="text-sm font-medium text-slate-500">Cash Variance</p>

                @if($session->cash_variance !== null)
                    @php
                        $variance = (float) $session->cash_variance;
                    @endphp

                    <p class="mt-2 text-2xl font-bold {{ abs($variance) < 0.01 ? 'text-green-700' : 'text-red-600' }}">
                        {{ $variance > 0 ? '+' : '' }}KSh {{ number_format($variance, 2) }}
                    </p>

                    <p class="mt-2 text-xs text-slate-500">
                        @if(abs($variance) < 0.01)
                            Cash balanced successfully.
                        @elseif($variance > 0)
                            Physical cash is greater than expected cash.
                        @else
                            Physical cash is less than expected cash.
                        @endif
                    </p>
                @else
                    <p class="mt-2 text-lg font-semibold text-slate-400">
                        Pending reconciliation
                    </p>
                    <p class="mt-2 text-xs text-slate-500">
                        Actual cash will be recorded when the session is closed.
                    </p>
                @endif

            </div>

        </div>
    </div>

    {{-- Operator and Timing --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-bold text-slate-800">Session Information</h2>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">

            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                    Operating User
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $session->opener?->name ?? 'Unknown User' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                    Opened At
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $session->opened_at?->format('d M Y, h:i A') ?? 'Not recorded' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                    Closed By
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $session->closer?->name ?? 'Not yet closed' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                    Closed At
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-800">
                    {{ $session->closed_at?->format('d M Y, h:i A') ?? 'Session still open' }}
                </p>
            </div>

            @if($session->opening_notes)
                <div class="md:col-span-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Opening Notes
                    </p>
                    <p class="mt-1 whitespace-pre-line text-sm text-slate-700">
                        {{ $session->opening_notes }}
                    </p>
                </div>
            @endif

            @if($session->closing_notes)
                <div class="md:col-span-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Closing Notes
                    </p>
                    <p class="mt-1 whitespace-pre-line text-sm text-slate-700">
                        {{ $session->closing_notes }}
                    </p>
                </div>
            @endif

        </div>
    </div>

    {{-- Cash Movement History --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col gap-2 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-800">Cash Movement History</h2>
                <p class="mt-1 text-sm text-slate-500">
                    All manual cash additions and removals recorded during this session.
                </p>
            </div>

            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                {{ $session->cashMovements->count() }} Records
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Movement No.</th>
                        <th class="px-5 py-3 font-semibold">Date & Time</th>
                        <th class="px-5 py-3 font-semibold">Type</th>
                        <th class="px-5 py-3 font-semibold">Description</th>
                        <th class="px-5 py-3 font-semibold">Reference</th>
                        <th class="px-5 py-3 text-right font-semibold">Amount</th>
                        <th class="px-5 py-3 font-semibold">Operator</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($session->cashMovements as $movement)
                        <tr class="transition hover:bg-slate-50">

                            <td class="px-5 py-4 font-medium text-slate-800">
                                {{ $movement->movement_number }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $movement->movement_date?->format('d M Y, h:i A') ?? '—' }}
                            </td>

                            <td class="px-5 py-4">
                                @if($movement->movement_type === 'cash_in')
                                    <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700">
                                        Cash In
                                    </span>
                                @else
                                    <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700">
                                        Cash Out
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $movement->description ?: '—' }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $movement->reference ?: '—' }}
                            </td>

                            <td class="px-5 py-4 text-right font-semibold {{ $movement->movement_type === 'cash_in' ? 'text-green-700' : 'text-red-600' }}">
                                {{ $movement->movement_type === 'cash_in' ? '+' : '-' }}KSh
                                {{ number_format((float) $movement->amount, 2) }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $movement->performer?->name ?? 'Unknown User' }}
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center">
                                <div class="flex flex-col items-center">
                                    <i data-lucide="wallet" class="mb-3 h-8 w-8 text-slate-300"></i>
                                    <p class="text-sm font-semibold text-slate-700">
                                        No cash movements recorded
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        Cash additions and removals will appear here.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>
    </div>

    {{-- Bottom Navigation --}}
    <div class="flex justify-end">
        <a href="{{ route('pos.registers.show', $session->pos_register_id) }}"
           class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Register
        </a>
    </div>

</div>
@endsection
