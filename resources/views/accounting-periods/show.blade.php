@extends('layouts.app')

@section('title', 'Financial Year Details')

@section('content')
@php
    $statusStyles = [
        'open' => 'bg-emerald-100 text-emerald-700',
        'closed' => 'bg-amber-100 text-amber-700',
        'locked' => 'bg-red-100 text-red-700',
    ];

    $statusLabels = [
        'open' => 'Open',
        'closed' => 'Closed',
        'locked' => 'Locked',
    ];

    $formatDate = fn ($date) => $date
        ? \Carbon\Carbon::parse($date)->format('d M Y')
        : '—';

    $periods = $financialYear->periods ?? collect();
    $audits = $financialYear->audits ?? collect();

    $openPeriods = $periods->where('status', 'open')->count();
    $closedPeriods = $periods->where('status', 'closed')->count();
    $lockedPeriods = $periods->where('status', 'locked')->count();

    $allPeriodsClosed = $periods->count() === 12 && $openPeriods === 0;
@endphp

<div class="w-full space-y-6">

    {{-- PAGE HEADER --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="mb-1 flex items-center gap-2 text-sm text-slate-500">
                <a href="{{ route('accounting-periods.index') }}"
                   class="hover:text-blue-700">
                    Financial Periods
                </a>
                <span>/</span>
                <span class="text-slate-700">Financial Year Details</span>
            </div>

            <h1 class="text-2xl font-bold text-slate-800">
                {{ $financialYear->name }}
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Financial year code: {{ $financialYear->code }}
            </p>
        </div>

        <a href="{{ route('accounting-periods.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                 viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to Financial Years
        </a>
    </div>

    {{-- FLASH MESSAGES --}}
    @if(session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <p class="mb-1 font-semibold">Please correct the following:</p>
            <ul class="list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- FINANCIAL YEAR OVERVIEW --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <div class="mb-2 flex flex-wrap items-center gap-2">
                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusStyles[$financialYear->status] ?? 'bg-slate-100 text-slate-700' }}">
                        {{ $statusLabels[$financialYear->status] ?? ucfirst($financialYear->status) }}
                    </span>

                    @if($financialYear->is_current)
                        <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">
                            Current Financial Year
                        </span>
                    @endif
                </div>

                <h2 class="text-lg font-bold text-slate-800">
                    Financial Year Information
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    {{ $formatDate($financialYear->start_date) }}
                    to
                    {{ $formatDate($financialYear->end_date) }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                @if($financialYear->status === 'open')
                    @if(!$financialYear->is_current)
                        <form method="POST"
                              action="{{ route('accounting-periods.set-current', $financialYear) }}">
                            @csrf
                            <button type="submit"
                                    class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                                Set as Current
                            </button>
                        </form>
                    @endif

                    <form method="POST"
                          action="{{ route('accounting-periods.financial-year.close', $financialYear) }}"
                          onsubmit="return confirm('Close this financial year? Ensure all accounting periods have been closed or locked.')">
                        @csrf
                        <button type="submit"
                                class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">
                            Close Financial Year
                        </button>
                    </form>
                @else
                    <form method="POST"
                          action="{{ route('accounting-periods.financial-year.reopen', $financialYear) }}"
                          onsubmit="return confirm('Reopen this financial year?')">
                        @csrf
                        <button type="submit"
                                class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                            Reopen Financial Year
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="mt-5 grid grid-cols-1 gap-3 border-t border-slate-100 pt-5 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Start Date</p>
                <p class="mt-1 font-semibold text-slate-800">
                    {{ $formatDate($financialYear->start_date) }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">End Date</p>
                <p class="mt-1 font-semibold text-slate-800">
                    {{ $formatDate($financialYear->end_date) }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Created</p>
                <p class="mt-1 font-semibold text-slate-800">
                    {{ $formatDate($financialYear->created_at) }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Closed At</p>
                <p class="mt-1 font-semibold text-slate-800">
                    {{ $formatDate($financialYear->closed_at) }}
                </p>
            </div>
        </div>
    </div>

    {{-- PERIOD SUMMARY --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-sm text-slate-500">Total Periods</p>
            <p class="mt-2 text-2xl font-bold text-slate-800">
                {{ $periods->count() }}
            </p>
        </div>

        <div class="rounded-xl border border-emerald-200 bg-white p-4 shadow-sm">
            <p class="text-sm text-slate-500">Open Periods</p>
            <p class="mt-2 text-2xl font-bold text-emerald-700">
                {{ $openPeriods }}
            </p>
        </div>

        <div class="rounded-xl border border-amber-200 bg-white p-4 shadow-sm">
            <p class="text-sm text-slate-500">Closed Periods</p>
            <p class="mt-2 text-2xl font-bold text-amber-700">
                {{ $closedPeriods }}
            </p>
        </div>

        <div class="rounded-xl border border-red-200 bg-white p-4 shadow-sm">
            <p class="text-sm text-slate-500">Locked Periods</p>
            <p class="mt-2 text-2xl font-bold text-red-700">
                {{ $lockedPeriods }}
            </p>
        </div>
    </div>

    {{-- ACCOUNTING PERIODS --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-2 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-bold text-slate-800">Monthly Accounting Periods</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Manage the opening, closing and locking of each accounting period.
                </p>
            </div>

            <span class="text-sm font-medium text-slate-500">
                {{ $periods->count() }} of 12 periods
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Period</th>
                        <th class="px-5 py-3 font-semibold">Start Date</th>
                        <th class="px-5 py-3 font-semibold">End Date</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 text-right font-semibold">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse($periods as $period)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">
                                    {{ $period->name }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    Period {{ $period->period_number }}
                                </p>
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $formatDate($period->start_date) }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $formatDate($period->end_date) }}
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusStyles[$period->status] ?? 'bg-slate-100 text-slate-700' }}">
                                    {{ $statusLabels[$period->status] ?? ucfirst($period->status) }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex flex-wrap justify-end gap-2">
                                    @if($financialYear->status === 'open')
                                        @if($period->status === 'open')
                                            <form method="POST"
                                                  action="{{ route('accounting-periods.period.close', $period) }}"
                                                  onsubmit="return confirm('Close this accounting period?')">
                                                @csrf
                                                <button type="submit"
                                                        class="rounded-md bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700 hover:bg-amber-100">
                                                    Close
                                                </button>
                                            </form>
                                        @elseif($period->status === 'closed')
                                            <form method="POST"
                                                  action="{{ route('accounting-periods.period.reopen', $period) }}"
                                                  onsubmit="return confirm('Reopen this accounting period?')">
                                                @csrf
                                                <button type="submit"
                                                        class="rounded-md bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">
                                                    Reopen
                                                </button>
                                            </form>

                                            <form method="POST"
                                                  action="{{ route('accounting-periods.period.lock', $period) }}"
                                                  onsubmit="return confirm('Lock this accounting period?')">
                                                @csrf
                                                <button type="submit"
                                                        class="rounded-md bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">
                                                    Lock
                                                </button>
                                            </form>
                                        @elseif($period->status === 'locked')
                                            <form method="POST"
                                                  action="{{ route('accounting-periods.period.unlock', $period) }}"
                                                  onsubmit="return confirm('Unlock this accounting period? It will return to closed status.')">
                                                @csrf
                                                <button type="submit"
                                                        class="rounded-md bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200">
                                                    Unlock
                                                </button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="text-xs text-slate-400">
                                            Financial year closed
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-500">
                                No accounting periods have been generated for this financial year.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($periods->count() !== 12)
            <div class="border-t border-amber-200 bg-amber-50 px-5 py-3 text-sm text-amber-800">
                This financial year currently has {{ $periods->count() }} periods. A complete financial year should have 12 monthly periods.
            </div>
        @endif
    </div>

    {{-- AUDIT HISTORY --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="font-bold text-slate-800">Financial Period Audit History</h2>
            <p class="mt-1 text-sm text-slate-500">
                Recorded changes to this financial year and its accounting periods.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Date</th>
                        <th class="px-5 py-3 font-semibold">Action</th>
                        <th class="px-5 py-3 font-semibold">Period</th>
                        <th class="px-5 py-3 font-semibold">Status Change</th>
                        <th class="px-5 py-3 font-semibold">Performed By</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse($audits as $audit)
                        <tr>
                            <td class="px-5 py-3 text-slate-600">
                                {{ $audit->created_at?->format('d M Y, h:i A') ?? '—' }}
                            </td>

                            <td class="px-5 py-3 font-medium text-slate-800">
                                {{ ucwords(str_replace('_', ' ', $audit->action)) }}
                            </td>

                            <td class="px-5 py-3 text-slate-600">
                                {{ $audit->accountingPeriod?->name ?? 'Financial Year' }}
                            </td>

                            <td class="px-5 py-3 text-slate-600">
                                @if($audit->previous_status || $audit->new_status)
                                    {{ $audit->previous_status ? ucfirst($audit->previous_status) : '—' }}
                                    <span class="mx-1 text-slate-400">→</span>
                                    {{ $audit->new_status ? ucfirst($audit->new_status) : '—' }}
                                @else
                                    —
                                @endif
                            </td>

                            <td class="px-5 py-3 text-slate-600">
                                {{ $audit->performedBy?->name ?? 'System' }}
                            </td>
                        </tr>

                        @if($audit->notes)
                            <tr class="bg-slate-50">
                                <td colspan="5" class="px-5 py-2 text-xs text-slate-500">
                                    **Notes:** {{ $audit->notes }}
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">
                                No audit records are available for this financial year.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
