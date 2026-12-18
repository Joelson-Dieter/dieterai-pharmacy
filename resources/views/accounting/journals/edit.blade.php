@extends('layouts.app')

@section('title', 'Edit Journal Entry')
@section('page-title', 'Edit Journal Entry')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Edit Journal Entry
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Update draft journal entry
                <span class="font-semibold text-slate-700">
                    {{ $journal->entry_number }}
                </span>
            </p>
        </div>

        <a href="{{ route('accounting.journals.show', $journal) }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-sm font-semibold">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            Back to Journal
        </a>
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

    @if($journal->status !== 'draft')
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Only draft journal entries can be edited.
        </div>
    @endif

    {{-- Edit Form --}}
    <form method="POST"
          action="{{ route('accounting.journals.update', $journal) }}"
          id="journalForm"
          class="space-y-6">

        @csrf
        @method('PUT')

        {{-- Journal Information --}}
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="font-semibold text-slate-800">
                    Journal Information
                </h2>
                <p class="text-sm text-slate-500 mt-1">
                    Basic details of this journal entry.
                </p>
            </div>

            <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-5">

                <div>
                    <label for="entry_date"
                           class="block text-sm font-medium text-slate-700 mb-1.5">
                        Entry Date <span class="text-red-500">*</span>
                    </label>

                    <input type="date"
                           name="entry_date"
                           id="entry_date"
                           value="{{ old('entry_date', $journal->entry_date?->format('Y-m-d')) }}"
                           required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                </div>

                <div>
                    <label for="description"
                           class="block text-sm font-medium text-slate-700 mb-1.5">
                        Description <span class="text-red-500">*</span>
                    </label>

                    <input type="text"
                           name="description"
                           id="description"
                           value="{{ old('description', $journal->description) }}"
                           required
                           maxlength="255"
                           placeholder="Enter journal description"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                </div>

            </div>
        </div>

        {{-- Journal Lines --}}
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm">

            <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-slate-800">
                        Journal Lines
                    </h2>
                    <p class="text-sm text-slate-500 mt-1">
                        Update debit and credit entries. Every line must have either a debit or credit amount.
                    </p>
                </div>

                <button type="button"
                        id="addLine"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg text-white text-sm font-semibold"
                        style="background:#1034A6;">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    Add Line
                </button>
            </div>

            <div class="p-5 space-y-4">

                <div id="journalLines" class="space-y-4">

                    @php
                        $oldLines = old('lines');

                        if ($oldLines === null) {
                            $oldLines = $journal->lines->map(function ($line) {
                                return [
                                    'account_id' => $line->account_id,
                                    'description' => $line->description,
                                    'debit' => $line->debit,
                                    'credit' => $line->credit,
                                ];
                            })->toArray();
                        }

                        if (count($oldLines) < 2) {
                            $oldLines = array_pad($oldLines, 2, [
                                'account_id' => '',
                                'description' => '',
                                'debit' => '',
                                'credit' => '',
                            ]);
                        }
                    @endphp

                    @foreach($oldLines as $index => $line)
                        <div class="journal-line rounded-xl border border-slate-200 p-4"
                             data-index="{{ $index }}">

                            <div class="flex items-center justify-between mb-4">
                                <h3 class="font-semibold text-sm text-slate-700">
                                    Journal Line {{ $index + 1 }}
                                </h3>

                                <button type="button"
                                        class="remove-line text-red-600 hover:text-red-800 text-sm font-semibold">
                                    <i data-lucide="trash-2" class="w-4 h-4 inline"></i>
                                    Remove
                                </button>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-slate-700 mb-1.5">
                                        Account <span class="text-red-500">*</span>
                                    </label>

                                    <select name="lines[{{ $index }}][account_id]"
                                            required
                                            class="account-select w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-100">

                                        <option value="">Select Account</option>

                                        @foreach($accounts as $account)
                                            <option value="{{ $account->id }}"
                                                @selected((string) ($line['account_id'] ?? '') === (string) $account->id)>
                                                {{ $account->code }} - {{ $account->name }}
                                            </option>
                                        @endforeach

                                    </select>
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-slate-700 mb-1.5">
                                        Line Description
                                    </label>

                                    <input type="text"
                                           name="lines[{{ $index }}][description]"
                                           value="{{ $line['description'] ?? '' }}"
                                           maxlength="255"
                                           placeholder="Optional line description"
                                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1.5">
                                        Debit (KES)
                                    </label>

                                    <input type="number"
                                           name="lines[{{ $index }}][debit]"
                                           value="{{ $line['debit'] ?? '' }}"
                                           min="0"
                                           step="0.01"
                                           placeholder="0.00"
                                           class="debit-input w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1.5">
                                        Credit (KES)
                                    </label>

                                    <input type="number"
                                           name="lines[{{ $index }}][credit]"
                                           value="{{ $line['credit'] ?? '' }}"
                                           min="0"
                                           step="0.01"
                                           placeholder="0.00"
                                           class="credit-input w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                                </div>

                            </div>
                        </div>
                    @endforeach

                </div>

                <template id="lineTemplate">
                    <div class="journal-line rounded-xl border border-slate-200 p-4"
                         data-index="__INDEX__">

                        <div class="flex items-center justify-between mb-4">
                            <h3 class="font-semibold text-sm text-slate-700">
                                Journal Line
                            </h3>

                            <button type="button"
                                    class="remove-line text-red-600 hover:text-red-800 text-sm font-semibold">
                                <i data-lucide="trash-2" class="w-4 h-4 inline"></i>
                                Remove
                            </button>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Account <span class="text-red-500">*</span>
                                </label>

                                <select name="lines[__INDEX__][account_id]"
                                        required
                                        class="account-select w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-100">

                                    <option value="">Select Account</option>

                                    @foreach($accounts as $account)
                                        <option value="{{ $account->id }}">
                                            {{ $account->code }} - {{ $account->name }}
                                        </option>
                                    @endforeach

                                </select>
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Line Description
                                </label>

                                <input type="text"
                                       name="lines[__INDEX__][description]"
                                       maxlength="255"
                                       placeholder="Optional line description"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Debit (KES)
                                </label>

                                <input type="number"
                                       name="lines[__INDEX__][debit]"
                                       min="0"
                                       step="0.01"
                                       placeholder="0.00"
                                       class="debit-input w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Credit (KES)
                                </label>

                                <input type="number"
                                       name="lines[__INDEX__][credit]"
                                       min="0"
                                       step="0.01"
                                       placeholder="0.00"
                                       class="credit-input w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                            </div>

                        </div>
                    </div>
                </template>

            </div>
        </div>

        {{-- Totals --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
                <p class="text-sm text-slate-500">Total Debit</p>
                <p class="text-xl font-bold text-slate-800 mt-2">
                    KES <span id="totalDebit">0.00</span>
                </p>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
                <p class="text-sm text-slate-500">Total Credit</p>
                <p class="text-xl font-bold text-slate-800 mt-2">
                    KES <span id="totalCredit">0.00</span>
                </p>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
                <p class="text-sm text-slate-500">Difference</p>
                <p class="text-xl font-bold mt-2" id="differenceContainer">
                    KES <span id="difference">0.00</span>
                </p>
                <p class="text-xs mt-1" id="balanceStatus">
                    Checking balance...
                </p>
            </div>

        </div>

        {{-- Form Actions --}}
        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3">

            <a href="{{ route('accounting.journals.show', $journal) }}"
               class="inline-flex items-center justify-center px-5 py-2.5 rounded-lg border border-slate-300 text-slate-700 bg-white hover:bg-slate-50 text-sm font-semibold">
                Cancel
            </a>

            <button type="submit"
                    id="saveButton"
                    class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-lg text-white text-sm font-semibold"
                    style="background:#1034A6;">
                <i data-lucide="save" class="w-4 h-4"></i>
                Update Journal Draft
            </button>

        </div>

    </form>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const linesContainer = document.getElementById('journalLines');
    const template = document.getElementById('lineTemplate');
    const addButton = document.getElementById('addLine');

    const totalDebitElement = document.getElementById('totalDebit');
    const totalCreditElement = document.getElementById('totalCredit');
    const differenceElement = document.getElementById('difference');
    const differenceContainer = document.getElementById('differenceContainer');
    const balanceStatus = document.getElementById('balanceStatus');

    let nextIndex = Math.max(
        ...Array.from(linesContainer.querySelectorAll('.journal-line'))
            .map(line => Number(line.dataset.index) + 1),
        0
    );

    function money(value) {
        return Number(value || 0).toLocaleString('en-KE', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function calculateTotals() {
        let debit = 0;
        let credit = 0;

        linesContainer.querySelectorAll('.journal-line').forEach(line => {
            debit += Number(line.querySelector('.debit-input').value || 0);
            credit += Number(line.querySelector('.credit-input').value || 0);
        });

        const difference = Math.abs(debit - credit);

        totalDebitElement.textContent = money(debit);
        totalCreditElement.textContent = money(credit);
        differenceElement.textContent = money(difference);

        if (difference < 0.005 && debit > 0) {
            differenceContainer.classList.remove('text-red-600');
            differenceContainer.classList.add('text-green-600');
            balanceStatus.textContent = 'Journal is balanced';
            balanceStatus.className = 'text-xs mt-1 text-green-600';
        } else {
            differenceContainer.classList.remove('text-green-600');
            differenceContainer.classList.add('text-red-600');

            balanceStatus.textContent = debit === 0 && credit === 0
                ? 'Enter journal amounts'
                : 'Journal is not balanced';

            balanceStatus.className = 'text-xs mt-1 text-red-600';
        }
    }

    function addLine() {
        const html = template.innerHTML.replaceAll('__INDEX__', nextIndex);
        linesContainer.insertAdjacentHTML('beforeend', html);
        nextIndex++;
        updateLineNumbers();
        calculateTotals();
    }

    function updateLineNumbers() {
        linesContainer.querySelectorAll('.journal-line').forEach((line, index) => {
            const heading = line.querySelector('h3');
            heading.textContent = 'Journal Line ' + (index + 1);
        });
    }

    addButton.addEventListener('click', addLine);

    linesContainer.addEventListener('click', function (event) {
        const button = event.target.closest('.remove-line');

        if (!button) return;

        const rows = linesContainer.querySelectorAll('.journal-line');

        if (rows.length <= 2) {
            alert('A journal entry must have at least two lines.');
            return;
        }

        button.closest('.journal-line').remove();
        updateLineNumbers();
        calculateTotals();
    });

    linesContainer.addEventListener('input', function (event) {
        const line = event.target.closest('.journal-line');

        if (!line) return;

        if (event.target.classList.contains('debit-input')) {
            if (Number(event.target.value) > 0) {
                line.querySelector('.credit-input').value = '';
            }
        }

        if (event.target.classList.contains('credit-input')) {
            if (Number(event.target.value) > 0) {
                line.querySelector('.debit-input').value = '';
            }
        }

        calculateTotals();
    });

    linesContainer.addEventListener('change', function () {
        calculateTotals();
    });

    calculateTotals();

    const journalForm = document.getElementById('journalForm');

    journalForm.addEventListener('submit', function (event) {
        const rows = linesContainer.querySelectorAll('.journal-line');

        if (rows.length < 2) {
            event.preventDefault();
            alert('A journal entry must contain at least two lines.');
            return;
        }

        for (const line of rows) {
            const account = line.querySelector('.account-select').value;
            const debit = Number(line.querySelector('.debit-input').value || 0);
            const credit = Number(line.querySelector('.credit-input').value || 0);

            if (!account) {
                event.preventDefault();
                alert('Please select an account for every journal line.');
                return;
            }

            if ((debit > 0 && credit > 0) || (debit <= 0 && credit <= 0)) {
                event.preventDefault();
                alert('Each journal line must have either a debit or credit amount, not both.');
                return;
            }
        }

        calculateTotals();

        const debit = Array.from(linesContainer.querySelectorAll('.debit-input'))
            .reduce((sum, input) => sum + Number(input.value || 0), 0);

        const credit = Array.from(linesContainer.querySelectorAll('.credit-input'))
            .reduce((sum, input) => sum + Number(input.value || 0), 0);

        if (debit <= 0 || Math.abs(debit - credit) >= 0.005) {
            event.preventDefault();
            alert('The journal must have equal debit and credit totals before updating.');
            return;
        }
    });

    if (window.lucide) {
        window.lucide.createIcons();
    }
});
</script>
@endsection
