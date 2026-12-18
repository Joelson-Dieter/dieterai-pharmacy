@extends('layouts.app')

@section('title', 'Financial Periods')

@section('content')
@php
    $statistics = $statistics ?? [];

    $currentFinancialYear = $currentFinancialYear ?? null;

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
@endphp

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-800">
                Financial Periods
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage financial years, monthly accounting periods and period closing.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('accounting-periods.audit') }}"
               class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>
                </svg>
                Audit Trail
            </a>

            <a href="{{ route('accounting-periods.create') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#0B277E]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 5v14m7-7H5"/>
                </svg>
                New Financial Year
            </a>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <p class="font-semibold">Please correct the following:</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Financial Years</p>
                <span class="rounded-lg bg-blue-50 p-2 text-blue-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 0 1 1 1v14H4V6a1 1 0 0 1 1-1z"/>
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tabular-nums text-slate-800">
                {{ number_format($statistics['total_years'] ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Total configured financial years</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Open Financial Years</p>
                <span class="rounded-lg bg-emerald-50 p-2 text-emerald-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 12l2 2 4-4m5 2a8 8 0 1 1-16 0 8 8 0 0 1 16 0z"/>
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tabular-nums text-emerald-700">
                {{ number_format($statistics['open_years'] ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Years available for accounting</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Closed Financial Years</p>
                <span class="rounded-lg bg-amber-50 p-2 text-amber-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 9v3m0 4h.01M5 19h14a2 2 0 0 0 1.7-3L13.7 4a2 2 0 0 0-3.4 0l-7 12a2 2 0 0 0 1.7 3z"/>
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tabular-nums text-amber-700">
                {{ number_format($statistics['closed_years'] ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Financial years already closed</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Open Periods</p>
                <span class="rounded-lg bg-emerald-50 p-2 text-emerald-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tabular-nums text-emerald-700">
                {{ number_format($statistics['open_periods'] ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Periods accepting accounting entries</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Closed Periods</p>
                <span class="rounded-lg bg-amber-50 p-2 text-amber-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 11V7a4 4 0 0 1 8 0v4m-8 0h8m-8 0H4v10h16V11"/>
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tabular-nums text-amber-700">
                {{ number_format($statistics['closed_periods'] ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Periods closed to normal posting</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Locked Periods</p>
                <span class="rounded-lg bg-red-50 p-2 text-red-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M7 11V7a5 5 0 0 1 10 0v4m-12 0h14v10H5V11z"/>
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tabular-nums text-red-700">
                {{ number_format($statistics['locked_periods'] ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Periods protected from reopening without unlocking</p>
        </div>

    </div>

    {{-- Current Financial Year --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 bg-slate-50 px-5 py-4">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-bold text-slate-800">Current Financial Year</h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Financial year currently selected for accounting operations.
                    </p>
                </div>

                @if($currentFinancialYear)
                    <span class="rounded-full bg-emerald-100 px-3 py-1.5 text-xs font-bold text-emerald-700">
                        Current Year
                    </span>
                @endif
            </div>
        </div>

        @if($currentFinancialYear)
            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 xl:grid-cols-4">

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Financial Year
                    </p>
                    <p class="mt-1 font-bold text-slate-800">
                        {{ $currentFinancialYear->name }}
                    </p>
                    <p class="text-xs text-slate-500">
                        {{ $currentFinancialYear->code }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Start Date
                    </p>
                    <p class="mt-1 font-semibold text-slate-800">
                        {{ $formatDate($currentFinancialYear->start_date) }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        End Date
                    </p>
                    <p class="mt-1 font-semibold text-slate-800">
                        {{ $formatDate($currentFinancialYear->end_date) }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        Accounting Periods
                    </p>
                    <p class="mt-1 font-bold text-slate-800">
                        {{ $currentFinancialYear->periods->count() }} / 12
                    </p>
                </div>

                <div class="sm:col-span-2 xl:col-span-4">
                    <a href="{{ route('accounting-periods.show', $currentFinancialYear) }}"
                       class="inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0B277E]">
                        Manage Current Financial Year
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M5 12h14m-7-7 7 7-7 7"/>
                        </svg>
                    </a>
                </div>
            </div>
        @else
            <div class="p-6">
                <div class="flex items-start gap-3 rounded-lg border border-amber-200 bg-amber-50 p-4">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 9v4m0 4h.01M5 19h14a2 2 0 0 0 1.7-3L13.7 4a2 2 0 0 0-3.4 0l-7 12a2 2 0 0 0 1.7 3z"/>
                    </svg>
                    <div>
                        <p class="font-semibold text-amber-800">No current financial year selected.</p>
                        <p class="mt-1 text-sm text-amber-700">
                            Create a financial year and mark it as current to manage accounting periods.
                        </p>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Financial Years --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-bold text-slate-800">Financial Years</h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    View and manage configured financial years and their monthly periods.
                </p>
            </div>

            <span class="text-sm text-slate-500">
                {{ $financialYears->total() }} financial year(s)
            </span>
        </div>

        @if($financialYears->count())
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 text-left font-semibold">Financial Year</th>
                            <th class="px-5 py-3 text-left font-semibold">Code</th>
                            <th class="px-5 py-3 text-left font-semibold">Date Range</th>
                            <th class="px-5 py-3 text-left font-semibold">Periods</th>
                            <th class="px-5 py-3 text-left font-semibold">Status</th>
                            <th class="px-5 py-3 text-left font-semibold">Current</th>
                            <th class="px-5 py-3 text-right font-semibold">Action</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @foreach($financialYears as $year)
                            @php
                                $periods = $year->periods ?? collect();

                                $openPeriods = $periods->where('status', 'open')->count();
                                $closedPeriods = $periods->where('status', 'closed')->count();
                                $lockedPeriods = $periods->where('status', 'locked')->count();
                            @endphp

                            <tr class="transition hover:bg-slate-50">

                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-800">
                                        {{ $year->name }}
                                    </p>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        Created {{ $formatDate($year->created_at) }}
                                    </p>
                                </td>

                                <td class="px-5 py-4 font-medium text-slate-600">
                                    {{ $year->code }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4">
                                    <p class="font-medium text-slate-700">
                                        {{ $formatDate($year->start_date) }}
                                    </p>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        to {{ $formatDate($year->end_date) }}
                                    </p>
                                </td>

                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-800">
                                        {{ $year->periods_count ?? $periods->count() }} / 12
                                    </p>

                                    <div class="mt-1.5 flex flex-wrap gap-1">
                                        @if($openPeriods > 0)
                                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700">
                                                {{ $openPeriods }} Open
                                            </span>
                                        @endif

                                        @if($closedPeriods > 0)
                                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700">
                                                {{ $closedPeriods }} Closed
                                            </span>
                                        @endif

                                        @if($lockedPeriods > 0)
                                            <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">
                                                {{ $lockedPeriods }} Locked
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold
                                        {{ $statusStyles[$year->status] ?? 'bg-slate-100 text-slate-600' }}">
                                        {{ $statusLabels[$year->status] ?? ucfirst($year->status) }}
                                    </span>
                                </td>

                                <td class="px-5 py-4">
                                    @if($year->is_current)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-blue-600"></span>
                                            Current
                                        </span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('accounting-periods.show', $year) }}"
                                       class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-[#1034A6] hover:text-[#1034A6]">
                                        Manage
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M5 12h14m-7-7 7 7-7 7"/>
                                        </svg>
                                    </a>
                                </td>

                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 px-5 py-4">
                {{ $financialYears->links() }}
            </div>

        @else
            <div class="px-5 py-12 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                              d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 0 1 1 1v14H4V6a1 1 0 0 1 1-1z"/>
                    </svg>
                </div>

                <h3 class="mt-4 font-bold text-slate-800">
                    No Financial Years Found
                </h3>

                <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">
                    You have not configured any financial years yet. Create your first financial year to automatically generate its monthly accounting periods.
                </p>

                <a href="{{ route('accounting-periods.create') }}"
                   class="mt-5 inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0B277E]">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 5v14m7-7H5"/>
                    </svg>
                    Create Financial Year
                </a>
            </div>
        @endif
    </div>

    {{-- Information --}}
    <div class="rounded-xl border border-blue-200 bg-blue-50/60 p-4">
        <div class="flex items-start gap-3">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-blue-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>
            </svg>

            <div>
                <h3 class="text-sm font-bold text-blue-900">About Financial Periods</h3>
                <p class="mt-1 text-sm leading-relaxed text-blue-800">
                    Each financial year contains 12 monthly accounting periods. Open periods allow accounting entries, closed periods prevent normal posting, and locked periods provide an additional level of protection. Period status changes are recorded in the audit trail.
                </p>
            </div>
        </div>
    </div>

    {{-- Footer --}}
    <div class="flex flex-col gap-1 border-t border-slate-200 pt-4 text-xs text-slate-400 sm:flex-row sm:items-center sm:justify-between">
        <span>Financial Period Management</span>
        <span>Generated {{ now()->format('d M Y, h:i A') }}</span>
    </div>

</div>
@endsection
