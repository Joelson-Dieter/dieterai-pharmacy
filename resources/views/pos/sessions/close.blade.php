@extends('layouts.app')

@section('title', 'Close Operating Session')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Close Operating Session</h1>
            <p class="mt-1 text-sm text-slate-500">
                Count the physical cash and reconcile the operating session before closing.
            </p>
        </div>

        <a href="{{ route('pos.sessions.show', $session) }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Session
        </a>
    </div>

    {{-- Messages --}}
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

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <p class="font-semibold">Please correct the following:</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Session Information --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                    Session Number
                </p>

                <h2 class="mt-1 text-lg font-bold text-slate-800">
                    {{ $session->session_number }}
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Register:
                    <span class="font-medium text-slate-700">
                        {{ $session->register?->name ?? 'Unknown Register' }}
                    </span>
                </p>
            </div>

            <span class="inline-flex w-fit items-center gap-2 rounded-full bg-green-100 px-3 py-1.5 text-xs font-semibold text-green-700">
                <span class="h-2 w-2 rounded-full bg-green-500"></span>
                Currently Open
            </span>

        </div>
    </div>

    {{-- Reconciliation Summary --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Opening Float</p>
            <p class="mt-3 text-xl font-bold text-slate-800">
                KSh {{ number_format((float) $session->opening_float, 2) }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Cash Sales</p>
            <p class="mt-3 text-xl font-bold text-green-700">
                KSh {{ number_format((float) $session->cash_sales_total, 2) }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Cash Received</p>
            <p class="mt-3 text-xl font-bold text-green-700">
                KSh {{ number_format((float) $session->cash_in_total, 2) }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Cash Removed</p>
            <p class="mt-3 text-xl font-bold text-red-600">
                KSh {{ number_format((float) $session->cash_out_total, 2) }}
            </p>
        </div>

    </div>

    {{-- Cash Reconciliation Form --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-bold text-slate-800">
                Cash Reconciliation
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Verify the expected cash against the actual physical cash in the register.
            </p>
        </div>

        <form action="{{ route('pos.sessions.close', $session) }}"
              method="POST"
              id="closeSessionForm"
              class="space-y-6 p-5">

            @csrf

            {{-- Expected Cash Calculation --}}
            <div class="rounded-xl border border-blue-200 bg-blue-50 p-5">

                <h3 class="text-sm font-bold text-slate-800">
                    Expected Cash Calculation
                </h3>

                <div class="mt-4 space-y-3">

                    <div class="flex justify-between gap-4 text-sm">
                        <span class="text-slate-600">Opening Float</span>
                        <span class="font-semibold text-slate-800">
                            KSh {{ number_format((float) $session->opening_float, 2) }}
                        </span>
                    </div>

                    <div class="flex justify-between gap-4 text-sm">
                        <span class="text-slate-600">Cash Sales</span>
                        <span class="font-semibold text-green-700">
                            + KSh {{ number_format((float) $session->cash_sales_total, 2) }}
                        </span>
                    </div>

                    <div class="flex justify-between gap-4 text-sm">
                        <span class="text-slate-600">Cash Refunds</span>
                        <span class="font-semibold text-red-600">
                            - KSh {{ number_format((float) $session->cash_refunds_total, 2) }}
                        </span>
                    </div>

                    <div class="flex justify-between gap-4 text-sm">
                        <span class="text-slate-600">Additional Cash Received</span>
                        <span class="font-semibold text-green-700">
                            + KSh {{ number_format((float) $session->cash_in_total, 2) }}
                        </span>
                    </div>

                    <div class="flex justify-between gap-4 text-sm">
                        <span class="text-slate-600">Cash Removed</span>
                        <span class="font-semibold text-red-600">
                            - KSh {{ number_format((float) $session->cash_out_total, 2) }}
                        </span>
                    </div>

                    <div class="border-t border-blue-200 pt-4">
                        <div class="flex items-center justify-between gap-4">
                            <span class="text-sm font-bold text-slate-800">
                                Expected Cash
                            </span>

                            <span id="expectedCashDisplay"
                                  class="text-xl font-bold text-[#1034A6]">
                                KSh {{ number_format((float) $expectedCash, 2) }}
                            </span>
                        </div>
                    </div>

                </div>
            </div>

            {{-- Actual Cash --}}
            <div>
                <label for="actual_cash" class="mb-2 block text-sm font-semibold text-slate-700">
                    Actual Physical Cash Counted
                    <span class="text-red-600">*</span>
                </label>

                <p class="mb-2 text-xs font-medium text-slate-500">
                    Currency: Kenyan Shilling (KSh)
                </p>

                <input
                    type="number"
                    name="actual_cash"
                    id="actual_cash"
                    min="0"
                    max="999999999999.99"
                    step="0.01"
                    value="{{ old('actual_cash') }}"
                    required
                    autocomplete="off"
                    class="block w-full max-w-xl rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-blue-100 @error('actual_cash') border-red-500 @enderror"
                    placeholder="Enter actual cash counted"
                >

                @error('actual_cash')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @else
                    <p class="mt-2 text-xs text-slate-500">
                        Count all physical cash available in the register and enter the exact amount.
                    </p>
                @enderror
            </div>

            {{-- Variance Preview --}}
            <div id="variancePanel"
                 class="rounded-xl border border-slate-200 bg-slate-50 p-5">

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

                    <div>
                        <p class="text-sm font-semibold text-slate-700">
                            Cash Variance
                        </p>
                        <p id="varianceDescription" class="mt-1 text-xs text-slate-500">
                            Enter the actual cash counted to calculate the variance.
                        </p>
                    </div>

                    <p id="varianceDisplay"
                       class="text-2xl font-bold text-slate-400">
                        KSh 0.00
                    </p>

                </div>

            </div>

            {{-- Closing Notes --}}
            <div>
                <label for="closing_notes" class="mb-2 block text-sm font-semibold text-slate-700">
                    Closing Notes
                    <span class="font-normal text-slate-400">(Optional)</span>
                </label>

                <textarea
                    name="closing_notes"
                    id="closing_notes"
                    rows="3"
                    maxlength="1000"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-blue-100"
                    placeholder="Explain any cash variance or enter relevant closing remarks..."
                >{{ old('closing_notes') }}</textarea>
            </div>

            {{-- Important Information --}}
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                <div class="flex gap-3">
                    <i data-lucide="alert-triangle" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600"></i>

                    <div>
                        <p class="text-sm font-semibold text-slate-800">
                            Important Before Closing
                        </p>

                        <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-slate-600">
                            <li>Physically count all cash in the register.</li>
                            <li>Confirm all cash additions and removals are recorded.</li>
                            <li>Investigate and explain any cash variance.</li>
                            <li>Closing this session prevents further transactions under it.</li>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">

                <a href="{{ route('pos.sessions.show', $session) }}"
                   class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    Cancel
                </a>

                <button type="submit"
                        id="closeSessionButton"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-blue-300 focus:ring-offset-2">
                    <i data-lucide="lock" class="h-4 w-4"></i>
                    Close Operating Session
                </button>

            </div>

        </form>
    </div>

</div>

{{-- Live Cash Variance Calculation --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const actualCashInput = document.getElementById('actual_cash');
    const varianceDisplay = document.getElementById('varianceDisplay');
    const varianceDescription = document.getElementById('varianceDescription');
    const variancePanel = document.getElementById('variancePanel');
    const closeForm = document.getElementById('closeSessionForm');
    const closeButton = document.getElementById('closeSessionButton');

    const expectedCash = Number(@json((float) $expectedCash));

    function formatMoney(amount) {
        return new Intl.NumberFormat('en-KE', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(Math.abs(amount));
    }

    function updateVariance() {
        const rawValue = actualCashInput.value.trim();

        if (rawValue === '') {
            varianceDisplay.textContent = 'KSh 0.00';
            varianceDisplay.className = 'text-2xl font-bold text-slate-400';
            varianceDescription.textContent = 'Enter the actual cash counted to calculate the variance.';
            variancePanel.className = 'rounded-xl border border-slate-200 bg-slate-50 p-5';
            return;
        }

        const actualCash = Number(rawValue);

        if (!Number.isFinite(actualCash) || actualCash < 0) {
            varianceDisplay.textContent = 'Invalid amount';
            varianceDescription.textContent = 'Enter a valid cash amount.';
            return;
        }

        const variance = Math.round((actualCash - expectedCash) * 100) / 100;

        varianceDisplay.textContent =
            (variance > 0 ? '+' : variance < 0 ? '-' : '') +
            'KSh ' + formatMoney(variance);

        if (Math.abs(variance) < 0.01) {
            varianceDisplay.className = 'text-2xl font-bold text-green-700';
            varianceDescription.textContent = 'Cash balanced successfully. Actual cash matches expected cash.';
            variancePanel.className = 'rounded-xl border border-green-200 bg-green-50 p-5';
        } else if (variance > 0) {
            varianceDisplay.className = 'text-2xl font-bold text-blue-700';
            varianceDescription.textContent = 'Cash surplus: physical cash is greater than expected cash.';
            variancePanel.className = 'rounded-xl border border-blue-200 bg-blue-50 p-5';
        } else {
            varianceDisplay.className = 'text-2xl font-bold text-red-600';
            varianceDescription.textContent = 'Cash shortage: physical cash is less than expected cash.';
            variancePanel.className = 'rounded-xl border border-red-200 bg-red-50 p-5';
        }
    }

    actualCashInput.addEventListener('input', updateVariance);

    closeForm.addEventListener('submit', function (event) {
        const rawValue = actualCashInput.value.trim();

        if (rawValue === '' || !Number.isFinite(Number(rawValue)) || Number(rawValue) < 0) {
            event.preventDefault();
            actualCashInput.focus();
            actualCashInput.reportValidity();
            return;
        }

        const actualCash = Number(rawValue);
        const variance = Math.round((actualCash - expectedCash) * 100) / 100;

        let message = 'Are you sure you want to close this operating session?';

        if (Math.abs(variance) >= 0.01) {
            message += '\n\nCash variance: ' +
                (variance > 0 ? '+' : '-') +
                'KSh ' + formatMoney(variance) +
                '\n\nPlease ensure the variance is understood and documented.';
        } else {
            message += '\n\nThe cash reconciliation is balanced.';
        }

        message += '\n\nThis action will close the session. Continue?';

        if (!window.confirm(message)) {
            event.preventDefault();
            return;
        }

        closeButton.disabled = true;
        closeButton.classList.add('opacity-60', 'cursor-not-allowed');
        closeButton.innerHTML = 'Closing Session...';
    });

    updateVariance();
});
</script>
@endsection
