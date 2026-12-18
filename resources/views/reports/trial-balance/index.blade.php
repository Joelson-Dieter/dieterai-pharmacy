@extends('layouts.app')

@section('title', 'Trial Balance')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Trial Balance
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Summary of debit and credit balances across posting accounts.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.trial-balance.print', request()->query()) }}"
               target="_blank"
               class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Print
            </a>

            <a href="{{ route('reports.trial-balance.csv', request()->query()) }}"
               class="rounded-lg bg-[#1034A6] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0B277E]">
                Export CSV
            </a>
        </div>
    </div>

    {{-- Filters --}}
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <form method="GET"
              action="{{ route('reports.trial-balance.index') }}"
              class="grid grid-cols-1 gap-4 md:grid-cols-3">

            <div>
                <label class="mb-1 block text-sm font-semibold text-slate-700">
                    As at date
                </label>

                <input type="date"
                       name="as_at"
                       value="{{ $asAt }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]">
            </div>

            <div>
                <label class="mb-1 block text-sm font-semibold text-slate-700">
                    Search account
                </label>

                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Account code or name"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                        class="rounded-lg bg-[#1034A6] px-5 py-2 text-sm font-semibold text-white hover:bg-[#0B277E]">
                    Generate Report
                </button>

                <a href="{{ route('reports.trial-balance.index') }}"
                   class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">
                Total Debit Balances
            </p>

            <p class="mt-2 text-2xl font-bold text-slate-800">
                KSh {{ number_format($totalDebits, 2) }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">
                Total Credit Balances
            </p>

            <p class="mt-2 text-2xl font-bold text-slate-800">
                KSh {{ number_format($totalCredits, 2) }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">
                Difference
            </p>

            <p class="mt-2 text-2xl font-bold {{ $isBalanced ? 'text-green-700' : 'text-red-700' }}">
                KSh {{ number_format(abs($difference), 2) }}
            </p>

            <p class="mt-1 text-xs font-semibold {{ $isBalanced ? 'text-green-600' : 'text-red-600' }}">
                {{ $isBalanced ? 'Balanced' : 'Unbalanced' }}
            </p>
        </div>

    </div>

    {{-- Trial Balance Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col gap-2 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-bold text-slate-800">
                    Trial Balance Report
                </h2>

                <p class="text-sm text-slate-500">
                    As at {{ \Illuminate\Support\Carbon::parse($asAt)->format('d M Y') }}
                </p>
            </div>

            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $isBalanced ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                {{ $isBalanced ? 'BALANCED' : 'OUT OF BALANCE' }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">

                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wide text-slate-500">
                            Account Code
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wide text-slate-500">
                            Account Name
                        </th>

                        <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-wide text-slate-500">
                            Debit (KSh)
                        </th>

                        <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-wide text-slate-500">
                            Credit (KSh)
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100 bg-white">

                    @forelse($rows as $row)
                        <tr class="hover:bg-slate-50">

                            <td class="whitespace-nowrap px-5 py-3 text-sm font-semibold text-slate-700">
                                {{ $row->account->code }}
                            </td>

                            <td class="px-5 py-3 text-sm text-slate-700">
                                {{ $row->account->name }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-3 text-right text-sm tabular-nums text-slate-700">
                                {{ $row->debit_balance > 0 ? number_format($row->debit_balance, 2) : '—' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-3 text-right text-sm tabular-nums text-slate-700">
                                {{ $row->credit_balance > 0 ? number_format($row->credit_balance, 2) : '—' }}
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="4"
                                class="px-5 py-10 text-center text-sm text-slate-500">
                                No posting accounts found for this report.
                            </td>
                        </tr>
                    @endforelse

                </tbody>

                <tfoot class="border-t-2 border-slate-300 bg-slate-50">
                    <tr>
                        <th colspan="2"
                            class="px-5 py-4 text-left text-sm font-bold text-slate-800">
                            TOTAL
                        </th>

                        <th class="px-5 py-4 text-right text-sm font-bold text-slate-900 tabular-nums">
                            {{ number_format($totalDebits, 2) }}
                        </th>

                        <th class="px-5 py-4 text-right text-sm font-bold text-slate-900 tabular-nums">
                            {{ number_format($totalCredits, 2) }}
                        </th>
                    </tr>
                </tfoot>

            </table>
        </div>

        <div class="border-t border-slate-200 px-5 py-3 text-xs text-slate-500">
            This report includes posted accounting journals dated on or before the selected date.
            Draft journals are excluded.
        </div>

    </div>

</div>
@endsection
