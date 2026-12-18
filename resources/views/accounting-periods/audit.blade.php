@extends('layouts.app')

@section('title', 'Financial Period Audit')

@section('content')
@php
    $formatDate = fn ($date) => $date
        ? \Carbon\Carbon::parse($date)->format('d M Y, h:i A')
        : '—';

    $actionLabels = [
        'financial_year_created' => 'Financial Year Created',
        'financial_year_closed' => 'Financial Year Closed',
        'financial_year_reopened' => 'Financial Year Reopened',
        'financial_year_set_current' => 'Current Financial Year Changed',
        'period_closed' => 'Period Closed',
        'period_reopened' => 'Period Reopened',
        'period_locked' => 'Period Locked',
        'period_unlocked' => 'Period Unlocked',
    ];
@endphp

<div class="w-full space-y-6">

    {{-- PAGE HEADER --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Financial Period Audit
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Review all financial year and accounting period status changes.
            </p>
        </div>

        <a href="{{ route('accounting-periods.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                 viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to Financial Periods
        </a>
    </div>

    {{-- FILTERS --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <form method="GET"
              action="{{ route('accounting-periods.audit') }}"
              class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

            <div>
                <label for="financial_year_id"
                       class="mb-1.5 block text-sm font-semibold text-slate-700">
                    Financial Year
                </label>

                <select name="financial_year_id"
                        id="financial_year_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    <option value="">All Financial Years</option>

                    @foreach($financialYears as $year)
                        <option value="{{ $year->id }}"
                            @selected(request('financial_year_id') == $year->id)>
                            {{ $year->name }} ({{ $year->code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="action"
                       class="mb-1.5 block text-sm font-semibold text-slate-700">
                    Action
                </label>

                <select name="action"
                        id="action"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    <option value="">All Actions</option>

                    @foreach($actionLabels as $value => $label)
                        <option value="{{ $value }}"
                            @selected(request('action') === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-2">
                <button type="submit"
                        class="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                    Apply Filters
                </button>

                <a href="{{ route('accounting-periods.audit') }}"
                   class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- AUDIT TABLE --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col gap-2 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-bold text-slate-800">
                    Audit Records
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    A chronological record of accounting period management activities.
                </p>
            </div>

            <span class="text-sm font-medium text-slate-500">
                {{ $audits->total() }} records
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[950px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Date & Time</th>
                        <th class="px-5 py-3 font-semibold">Financial Year</th>
                        <th class="px-5 py-3 font-semibold">Accounting Period</th>
                        <th class="px-5 py-3 font-semibold">Action</th>
                        <th class="px-5 py-3 font-semibold">Status Change</th>
                        <th class="px-5 py-3 font-semibold">Performed By</th>
                        <th class="px-5 py-3 font-semibold">Notes</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse($audits as $audit)
                        <tr class="align-top hover:bg-slate-50">
                            <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                {{ $formatDate($audit->created_at) }}
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-800">
                                    {{ $audit->financialYear?->name ?? '—' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $audit->financialYear?->code ?? '' }}
                                </p>
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $audit->accountingPeriod?->name ?? 'Financial Year' }}
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                                    {{ $actionLabels[$audit->action] ?? ucwords(str_replace('_', ' ', $audit->action)) }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                @if($audit->previous_status || $audit->new_status)
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if($audit->previous_status)
                                            <span class="rounded bg-slate-100 px-2 py-1 text-xs text-slate-700">
                                                {{ ucfirst($audit->previous_status) }}
                                            </span>
                                        @endif

                                        <span class="text-slate-400">→</span>

                                        @if($audit->new_status)
                                            <span class="rounded bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700">
                                                {{ ucfirst($audit->new_status) }}
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $audit->performedBy?->name ?? 'System' }}
                            </td>

                            <td class="max-w-xs whitespace-normal px-5 py-4 text-slate-600">
                                {{ $audit->notes ?: '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7"
                                class="px-5 py-12 text-center text-slate-500">
                                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                                    <svg class="h-6 w-6 text-slate-400"
                                         fill="none" stroke="currentColor"
                                         viewBox="0 0 24 24">
                                        <path stroke-linecap="round"
                                              stroke-linejoin="round"
                                              stroke-width="2"
                                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                    </svg>
                                </div>

                                <p class="font-semibold text-slate-700">
                                    No audit records found
                                </p>
                                <p class="mt-1 text-sm">
                                    Try changing your filters or check again later.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($audits->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $audits->withQueryString()->links() }}
            </div>
        @endif
    </div>

    {{-- INFORMATION --}}
    <div class="rounded-lg border border-blue-100 bg-blue-50 px-4 py-3">
        <p class="text-sm text-blue-800">
            <span class="font-semibold">Audit protection:</span>
            These records provide a history of financial year and accounting period status changes. They should be retained for accounting accountability.
        </p>
    </div>

</div>
@endsection
