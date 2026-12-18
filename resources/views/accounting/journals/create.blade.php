@extends('layouts.app')

@section('title', 'Create Journal Entry')
@section('page-title', 'Create Journal Entry')

@section('content')

@php
    $oldLines = old('lines', [
        ['account_id' => '', 'description' => '', 'debit' => '', 'credit' => ''],
        ['account_id' => '', 'description' => '', 'debit' => '', 'credit' => ''],
    ]);

    if (count($oldLines) < 2) {
        $oldLines = array_pad($oldLines, 2, [
            'account_id' => '',
            'description' => '',
            'debit' => '',
            'credit' => '',
        ]);
    }
@endphp

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Create Journal Entry
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Record a manual double-entry accounting transaction.
            </p>
        </div>

        <a href="{{ route('accounting.journals.index') }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            Back to Journals
        </a>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-800">
            <div class="flex items-center gap-2 font-semibold text-sm mb-2">
                <i data-lucide="alert-circle" class="w-5 h-5"></i>
                Please correct the following errors.
            </div>

            <ul class="list-disc pl-5 text-sm space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('accounting.journals.store') }}"
          id="journalForm">

        @csrf

        {{-- Journal Information --}}
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">

            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="font-bold text-slate-800">
                    Journal Information
                </h2>
                <p class="text-xs text-slate-500 mt-1">
                    Enter the date and purpose of this accounting transaction.
                </p>
            </div>

            <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-5">

                <div>
                    <label for="entry_date"
                           class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Entry Date <span class="text-red-500">*</span>
                    </label>

                    <input type="date"
                           id="entry_date"
                           name="entry_date"
                           value="{{ old('entry_date', now()->format('Y-m-d')) }}"
                           required
                           class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none">
                </div>

                <div class="md:col-span-2">
                    <label for="description"
                           class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Description <span class="text-red-500">*</span>
                    </label>

                    <input type="text"
                           id="description"
                           name="description"
                           value="{{ old('description') }}"
                           maxlength="1000"
                           required
                           placeholder="e.g. Monthly rent adjustment"
                           class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none">
                </div>

            </div>
        </div>

        {{-- Journal Lines --}}
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">

            <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="font-bold text-slate-800">
                        Journal Entry Lines
                    </h2>
                    <p class="text-xs text-slate-500 mt-1">
                        Every transaction must have at least two lines and equal debits and credits.
                    </p>
                </div>

                <button type="button"
                        id="addLine"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-semibold"
                        style="background:#1034A6;">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    Add Line
                </button>
            </div>

            <div class="p-5">

                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr class="border-b border-slate-200">
                                <th class="px-3 py-3 text-left text-xs font-bold text-slate-500 uppercase w-12">
                                    #
                                </th>
                                <th class="px-3 py-3 text-left text-xs font-bold text-slate-500 uppercase min-w-[220px]">
                                    Account
                                </th>
                                <th class="px-3 py-3 text-left text-xs font-bold text-slate-500 uppercase min-w-[180px]">
                                    Description
                                </th>
                                <th class="px-3 py-3 text-right text-xs font-bold text-slate-500 uppercase min-w-[140px]">
                                    Debit (KSh)
                                </th>
                                <th class="px-3 py-3 text-right text-xs font-bold text-slate-500 uppercase min-w-[140px]">
                                    Credit (KSh)
                                </th>
                                <th class="px-3 py-3 text-center text-xs font-bold text-slate-500 uppercase w-16">
                                    Action
                                </th>
                            </tr>
                        </thead>

                        <tbody id="journalLines">

                            @foreach($oldLines as $index => $line)

                                <tr class="journal-line border-b border-slate-100">

                                    <td class="px-3 py-4 text-sm text-slate-500 line-number">
                                        {{ $index + 1 }}
                                    </td>

                                    <td class="px-3 py-3">
                                        <select name="lines[{{ $index }}][account_id]"
                                                required
                                                class="account-select w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-100 outline-none">
                                            <option value="">Select account</option>

                                            @foreach($accounts as $account)
                                                <option value="{{ $account->id }}"
                                                    @selected((string) ($line['account_id'] ?? '') === (string) $account->id)>
                                                    {{ $account->code }} - {{ $account->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>

                                    <td class="px-3 py-3">
                                        <input type="text"
                                               name="lines[{{ $index }}][description]"
                                               value="{{ $line['description'] ?? '' }}"
                                               maxlength="255"
                                               placeholder="Optional description"
                                               class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-100 outline-none">
                                    </td>

                                    <td class="px-3 py-3">
                                        <input type="number"
                                               name="lines[{{ $index }}][debit]"
                                               value="{{ $line['debit'] ?? '' }}"
                                               min="0"
                                               step="0.01"
                                               placeholder="0.00"
                                               class="debit-input w-full text-right rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-100 outline-none">
                                    </td>

                                    <td class="px-3 py-3">
                                        <input type="number"
                                               name="lines[{{ $index }}][credit]"
                                               value="{{ $line['credit'] ?? '' }}"
                                               min="0"
                                               step="0.01"
                                               placeholder="0.00"
                                               class="credit-input w-full text-right rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-100 outline-none">
                                    </td>

                                    <td class="px-3 py-3 text-center">
                                        <button type="button"
                                                class="remove-line inline-flex items-center justify-center w-9 h-9 rounded-lg text-red-600 hover:bg-red-50"
                                                title="Remove line">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </td>

                                </tr>

                            @endforeach

                        </tbody>
                    </table>
                </div>

                {{-- Empty account notice --}}
                @if($accounts->isEmpty())
                    <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                        No active accounts currently allow manual journal entries.
                        Configure eligible accounts in Chart of Accounts before creating a journal.
                    </div>
                @endif

                {{-- Balance Summary --}}
                <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4">

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase text-slate-500">
                            Total Debit
                        </p>
                        <h3 class="text-xl font-bold text-slate-800 mt-2">
                            KSh <span id="totalDebit">0.00</span>
                        </h3>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase text-slate-500">
                            Total Credit
                        </p>
                        <h3 class="text-xl font-bold text-slate-800 mt-2">
                            KSh <span id="totalCredit">0.00</span>
                        </h3>
                    </div>

                    <div id="balanceCard"
                         class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                        <p class="text-xs font-semibold uppercase text-slate-500">
                            Difference
                        </p>
                        <h3 class="text-xl font-bold text-amber-700 mt-2">
                            KSh <span id="difference">0.00</span>
                        </h3>
                        <p id="balanceMessage" class="text-xs text-amber-700 mt-1">
                            Journal is not balanced.
                        </p>
                    </div>

                </div>

                <div class="mt-4 flex items-start gap-2 text-xs text-slate-500">
                    <i data-lucide="info" class="w-4 h-4 shrink-0"></i>
                    <p>
                        A journal can be saved as a draft before posting.
                        Posting is only possible when total debit equals total credit.
                    </p>
                </div>

            </div>
        </div>

        {{-- Form Actions --}}
        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3">

            <a href="{{ route('accounting.journals.index') }}"
               class="inline-flex items-center justify-center px-5 py-2.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                    id="saveJournal"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg text-white text-sm font-semibold shadow-sm"
                    style="background:#1034A6;">
                <i data-lucide="save" class="w-4 h-4"></i>
                Save as Draft
            </button>

        </div>

    </form>
</div>

{{-- Dynamic Journal Line Template --}}
<template id="journalLineTemplate">
    <tr class="journal-line border-b border-slate-100">

        <td class="px-3 py-4 text-sm text-slate-500 line-number"></td>

        <td class="px-3 py-3">
            <select name="lines[__INDEX__][account_id]"
                    required
                    class="account-select w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-100 outline-none">
                <option value="">Select account</option>

                @foreach($accounts as $account)
                    <option value="{{ $account->id }}">
                        {{ $account->code }} - {{ $account->name }}
                    </option>
                @endforeach
            </select>
        </td>

        <td class="px-3 py-3">
            <input type="text"
                   name="lines[__INDEX__][description]"
                   maxlength="255"
                   placeholder="Optional description"
                   class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-100 outline-none">
        </td>

        <td class="px-3 py-3">
            <input type="number"
                   name="lines[__INDEX__][debit]"
                   min="0"
                   step="0.01"
                   placeholder="0.00"
                   class="debit-input w-full text-right rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-100 outline-none">
        </td>

        <td class="px-3 py-3">
            <input type="number"
                   name="lines[__INDEX__][credit]"
                   min="0"
                   step="0.01"
                   placeholder="0.00"
                   class="credit-input w-full text-right rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-100 outline-none">
        </td>

        <td class="px-3 py-3 text-center">
            <button type="button"
                    class="remove-line inline-flex items-center justify-center w-9 h-9 rounded-lg text-red-600 hover:bg-red-50"
                    title="Remove line">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
            </button>
        </td>

    </tr>
</template>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const linesContainer = document.getElementById('journalLines');
    const template = document.getElementById('journalLineTemplate');

    const addButton = document.getElementById('addLine');
    const totalDebitElement = document.getElementById('totalDebit');
    const totalCreditElement = document.getElementById('totalCredit');
    const differenceElement = document.getElementById('difference');

    const balanceCard = document.getElementById('balanceCard');
    const balanceMessage = document.getElementById('balanceMessage');

    let nextIndex = {{ count($oldLines) }};

    function money(value) {
        return Number(value).toLocaleString('en-KE', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function renumberLines() {
        const rows = linesContainer.querySelectorAll('.journal-line');

        rows.forEach((row, index) => {
            row.querySelector('.line-number').textContent = index + 1;
        });
    }

    function calculateTotals() {

        let debit = 0;
        let credit = 0;

        linesContainer.querySelectorAll('.debit-input').forEach(input => {
            debit += Math.round((parseFloat(input.value) || 0) * 100);
        });

        linesContainer.querySelectorAll('.credit-input').forEach(input => {
            credit += Math.round((parseFloat(input.value) || 0) * 100);
        });

        const difference = Math.abs(debit - credit);

        totalDebitElement.textContent = money(debit / 100);
        totalCreditElement.textContent = money(credit / 100);
        differenceElement.textContent = money(difference / 100);

        if (difference === 0 && debit > 0 && linesContainer.querySelectorAll('.journal-line').length >= 2) {

            balanceCard.className = 'rounded-xl border border-green-200 bg-green-50 p-4';

            differenceElement.parentElement.className = 'text-xl font-bold text-green-700 mt-2';

            balanceMessage.textContent = 'Journal is balanced.';
            balanceMessage.className = 'text-xs text-green-700 mt-1';

        } else {

            balanceCard.className = 'rounded-xl border border-amber-200 bg-amber-50 p-4';

            differenceElement.parentElement.className = 'text-xl font-bold text-amber-700 mt-2';

            balanceMessage.textContent = 'Journal is not balanced.';
            balanceMessage.className = 'text-xs text-amber-700 mt-1';
        }
    }

    addButton.addEventListener('click', function () {

        const html = template.innerHTML.replaceAll('__INDEX__', nextIndex);

        linesContainer.insertAdjacentHTML('beforeend', html);

        nextIndex++;

        renumberLines();
        calculateTotals();
    });

    linesContainer.addEventListener('click', function (event) {

        const removeButton = event.target.closest('.remove-line');

        if (!removeButton) {
            return;
        }

        const rows = linesContainer.querySelectorAll('.journal-line');

        if (rows.length <= 2) {
            alert('A journal must contain at least two lines.');
            return;
        }

        removeButton.closest('.journal-line').remove();

        renumberLines();
        calculateTotals();
    });

    linesContainer.addEventListener('input', function (event) {

        const input = event.target;

        if (input.classList.contains('debit-input')) {

            if (parseFloat(input.value) > 0) {
                input.closest('.journal-line').querySelector('.credit-input').value = '';
            }
        }

        if (input.classList.contains('credit-input')) {

            if (parseFloat(input.value) > 0) {
                input.closest('.journal-line').querySelector('.debit-input').value = '';
            }
        }

        calculateTotals();
    });

    renumberLines();
    calculateTotals();
});
</script>

@endsection
