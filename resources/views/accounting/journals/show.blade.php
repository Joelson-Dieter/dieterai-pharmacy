@extends('layouts.app')

@section('title', 'Journal Entry Details')
@section('page-title', 'Journal Entry Details')

@section('content')
<div class="space-y-6">

    @php
        $isReversed = !is_null($journal->reversed_at);
        $isDraft = $journal->status === 'draft';
        $isPosted = $journal->status === 'posted' && !$isReversed;

        $totalDebit = $journal->lines->sum('debit');
        $totalCredit = $journal->lines->sum('credit');
        $difference = abs($totalDebit - $totalCredit);
    @endphp

    {{-- Page Header --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-800">
                    Journal Entry
                </h1>

                @if($isReversed)
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                        Reversed
                    </span>
                @elseif($isDraft)
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">
                        Draft
                    </span>
                @else
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                        Posted
                    </span>
                @endif
            </div>

            <p class="text-sm text-slate-500 mt-1">
                View accounting details and transactions for
                <span class="font-semibold text-slate-700">
                    {{ $journal->entry_number }}
                </span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">

            <a href="{{ route('accounting.journals.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-sm font-semibold">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Back
            </a>

            @if($isDraft)
                @can('accounting.journals.update')
                    <a href="{{ route('accounting.journals.edit', $journal) }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-sm font-semibold">
                        <i data-lucide="pencil" class="w-4 h-4"></i>
                        Edit Draft
                    </a>
                @endcan
            @endif

        </div>
    </div>

    {{-- Alerts --}}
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

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4">
            <p class="font-semibold text-red-700 mb-2">
                Please correct the following errors:
            </p>

            <ul class="list-disc pl-5 text-sm text-red-600 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Reversal Information --}}
    @if($isReversed)
        <div class="rounded-xl border border-red-200 bg-red-50 p-4">
            <div class="flex items-start gap-3">
                <i data-lucide="alert-circle" class="w-5 h-5 text-red-600 mt-0.5"></i>

                <div>
                    <h3 class="font-semibold text-red-800">
                        This journal has been reversed
                    </h3>

                    <p class="text-sm text-red-700 mt-1">
                        Reversal date:
                        {{ $journal->reversed_at?->format('d M Y, h:i A') ?? 'Not available' }}
                    </p>

                    @if($journal->reversals->isNotEmpty())
                        <p class="text-sm text-red-700 mt-1">
                            Reversal entry:
                            @foreach($journal->reversals as $reversal)
                                <a href="{{ route('accounting.journals.show', $reversal) }}"
                                   class="font-semibold underline">
                                    {{ $reversal->entry_number }}
                                </a>
                            @endforeach
                        </p>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Journal Summary --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
            <p class="text-sm text-slate-500">Journal Number</p>
            <p class="text-lg font-bold text-slate-800 mt-2">
                {{ $journal->entry_number }}
            </p>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
            <p class="text-sm text-slate-500">Entry Date</p>
            <p class="text-lg font-bold text-slate-800 mt-2">
                {{ $journal->entry_date?->format('d M Y') ?? $journal->entry_date }}
            </p>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
            <p class="text-sm text-slate-500">Total Debit</p>
            <p class="text-lg font-bold text-slate-800 mt-2">
                KES {{ number_format($totalDebit, 2) }}
            </p>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
            <p class="text-sm text-slate-500">Total Credit</p>
            <p class="text-lg font-bold text-slate-800 mt-2">
                KES {{ number_format($totalCredit, 2) }}
            </p>
        </div>

    </div>

    {{-- Journal Information --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm">

        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="font-semibold text-slate-800">
                Journal Information
            </h2>
        </div>

        <div class="p-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                    Description
                </p>
                <p class="text-sm font-medium text-slate-800 mt-1">
                    {{ $journal->description ?: 'No description provided' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                    Source
                </p>
                <p class="text-sm font-medium text-slate-800 mt-1">
                    {{ $journal->source_type ? class_basename($journal->source_type) : 'Manual Journal' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                    Created By
                </p>
                <p class="text-sm font-medium text-slate-800 mt-1">
                    {{ $journal->creator?->name ?? 'System' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                    Created At
                </p>
                <p class="text-sm font-medium text-slate-800 mt-1">
                    {{ $journal->created_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                    Posted By
                </p>
                <p class="text-sm font-medium text-slate-800 mt-1">
                    {{ $journal->poster?->name ?? 'Not posted' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                    Posted At
                </p>
                <p class="text-sm font-medium text-slate-800 mt-1">
                    {{ $journal->posted_at?->format('d M Y, h:i A') ?? 'Not posted' }}
                </p>
            </div>

        </div>
    </div>

    {{-- Journal Lines --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm">

        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="font-semibold text-slate-800">
                Journal Entry Lines
            </h2>

            <p class="text-sm text-slate-500 mt-1">
                Double-entry accounting breakdown.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">

                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-5 py-3 font-semibold">#</th>
                        <th class="px-5 py-3 font-semibold">Account</th>
                        <th class="px-5 py-3 font-semibold">Description</th>
                        <th class="px-5 py-3 font-semibold text-right">Debit (KES)</th>
                        <th class="px-5 py-3 font-semibold text-right">Credit (KES)</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($journal->lines as $index => $line)
                        <tr class="hover:bg-slate-50">

                            <td class="px-5 py-4 text-slate-500">
                                {{ $index + 1 }}
                            </td>

                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-800">
                                    {{ $line->account?->name ?? 'Unknown Account' }}
                                </div>

                                <div class="text-xs text-slate-500 mt-1">
                                    {{ $line->account?->code ?? '—' }}
                                </div>
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $line->description ?: '—' }}
                            </td>

                            <td class="px-5 py-4 text-right font-medium text-slate-800">
                                {{ number_format($line->debit, 2) }}
                            </td>

                            <td class="px-5 py-4 text-right font-medium text-slate-800">
                                {{ number_format($line->credit, 2) }}
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="5"
                                class="px-5 py-10 text-center text-slate-500">
                                No journal lines found.
                            </td>
                        </tr>
                    @endforelse

                </tbody>

                <tfoot class="bg-slate-50 border-t border-slate-200">
                    <tr>
                        <td colspan="3"
                            class="px-5 py-4 text-right font-bold text-slate-800">
                            TOTAL
                        </td>

                        <td class="px-5 py-4 text-right font-bold text-slate-800">
                            {{ number_format($totalDebit, 2) }}
                        </td>

                        <td class="px-5 py-4 text-right font-bold text-slate-800">
                            {{ number_format($totalCredit, 2) }}
                        </td>
                    </tr>
                </tfoot>

            </table>
        </div>

        {{-- Balance Indicator --}}
        <div class="p-5 border-t border-slate-200">

            @if($difference < 0.005 && $totalDebit > 0)
                <div class="flex items-center gap-2 text-green-700">
                    <i data-lucide="check-circle" class="w-5 h-5"></i>
                    <span class="text-sm font-semibold">
                        Journal is balanced.
                    </span>
                </div>
            @else
                <div class="flex items-center gap-2 text-red-700">
                    <i data-lucide="alert-circle" class="w-5 h-5"></i>
                    <span class="text-sm font-semibold">
                        Journal is not balanced.
                        Difference: KES {{ number_format($difference, 2) }}
                    </span>
                </div>
            @endif

        </div>

    </div>

    {{-- Posting Actions --}}
    @if($isDraft)
        <div class="bg-white border border-amber-200 rounded-xl shadow-sm p-5">

            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-lg bg-amber-100 flex items-center justify-center shrink-0">
                    <i data-lucide="file-check" class="w-5 h-5 text-amber-700"></i>
                </div>

                <div class="flex-1">
                    <h2 class="font-semibold text-slate-800">
                        Draft Journal Entry
                    </h2>

                    <p class="text-sm text-slate-500 mt-1">
                        Posting this journal will include it in the General Ledger,
                        Trial Balance, Profit and Loss, Balance Sheet and other
                        accounting reports.
                    </p>

                    @can('accounting.journals.post')
                        <form method="POST"
                              action="{{ route('accounting.journals.post', $journal) }}"
                              class="mt-4"
                              onsubmit="return confirm('Are you sure you want to post this journal entry? Posted entries affect accounting reports.');">

                            @csrf

                            <button type="submit"
                                    @disabled($difference >= 0.005 || $totalDebit <= 0 || $journal->lines->count() < 2)
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-white text-sm font-semibold disabled:opacity-50 disabled:cursor-not-allowed"
                                    style="background:#1034A6;">
                                <i data-lucide="check-circle" class="w-4 h-4"></i>
                                Post Journal Entry
                            </button>
                        </form>
                    @endcan

                    @if($difference >= 0.005 || $totalDebit <= 0 || $journal->lines->count() < 2)
                        <p class="text-xs text-red-600 mt-3">
                            This journal must have at least two lines and equal debit and credit totals before posting.
                        </p>
                    @endif

                </div>
            </div>
        </div>
    @endif

    {{-- Reverse Posted Journal --}}
    @if($isPosted)
        @can('accounting.journals.reverse')
            <div class="bg-white border border-red-200 rounded-xl shadow-sm p-5">

                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-lg bg-red-100 flex items-center justify-center shrink-0">
                        <i data-lucide="undo-2" class="w-5 h-5 text-red-700"></i>
                    </div>

                    <div class="flex-1">
                        <h2 class="font-semibold text-slate-800">
                            Reverse Journal Entry
                        </h2>

                        <p class="text-sm text-slate-500 mt-1">
                            Reversal creates a separate journal entry with debit
                            and credit amounts swapped. The original journal remains
                            available for audit purposes.
                        </p>

                        <form method="POST"
                              action="{{ route('accounting.journals.reverse', $journal) }}"
                              class="mt-4 space-y-3"
                              onsubmit="return confirm('Are you sure you want to reverse this posted journal? This action cannot be undone.');">

                            @csrf

                            <div>
                                <label for="reason"
                                       class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Reason for Reversal
                                    <span class="text-red-500">*</span>
                                </label>

                                <textarea name="reason"
                                          id="reason"
                                          rows="3"
                                          required
                                          minlength="3"
                                          maxlength="1000"
                                          placeholder="Explain why this journal is being reversed..."
                                          class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:ring-2 focus:ring-red-100">{{ old('reason') }}</textarea>
                            </div>

                            <button type="submit"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-semibold">
                                <i data-lucide="undo-2" class="w-4 h-4"></i>
                                Reverse Journal Entry
                            </button>

                        </form>
                    </div>
                </div>
            </div>
        @endcan
    @endif

    {{-- Reversal Entries --}}
    @if($journal->reversals->isNotEmpty())
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm">

            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="font-semibold text-slate-800">
                    Reversal Entries
                </h2>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach($journal->reversals as $reversal)
                    <a href="{{ route('accounting.journals.show', $reversal) }}"
                       class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 px-5 py-4 hover:bg-slate-50">

                        <div>
                            <p class="font-semibold text-slate-800">
                                {{ $reversal->entry_number }}
                            </p>

                            <p class="text-xs text-slate-500 mt-1">
                                {{ $reversal->description }}
                            </p>
                        </div>

                        <div class="text-sm text-slate-500">
                            {{ $reversal->entry_date?->format('d M Y') ?? $reversal->entry_date }}
                            <span class="ml-2 text-red-600 font-semibold">
                                Reversal
                            </span>
                        </div>

                    </a>
                @endforeach
            </div>

        </div>
    @endif

</div>
@endsection
