@extends('layouts.app')

@section('title', 'Cash Deposit Details')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Cash Deposit Details</h1>
            <p class="mt-1 text-sm text-slate-500">
                View deposit information, destination account and accounting status.
            </p>
        </div>

        <a href="{{ route('cash-deposits.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Deposits
        </a>
    </div>

    {{-- Flash Messages --}}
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

    {{-- Deposit Summary --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Deposit Number</p>
            <p class="mt-2 text-lg font-bold text-slate-800">
                {{ $deposit->deposit_number }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Deposit Amount</p>
            <p class="mt-2 text-xl font-bold text-[#1034A6]">
                KSh {{ number_format((float) $deposit->amount, 2) }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Deposit Date</p>
            <p class="mt-2 text-lg font-bold text-slate-800">
                {{ $deposit->deposit_date?->format('d M Y') ?? '—' }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Status</p>

            @if($deposit->status === 'confirmed')
                <span class="mt-2 inline-flex rounded-full bg-green-100 px-3 py-1 text-sm font-semibold text-green-700">
                    Confirmed
                </span>
            @elseif($deposit->status === 'cancelled')
                <span class="mt-2 inline-flex rounded-full bg-red-100 px-3 py-1 text-sm font-semibold text-red-700">
                    Cancelled
                </span>
            @else
                <span class="mt-2 inline-flex rounded-full bg-amber-100 px-3 py-1 text-sm font-semibold text-amber-700">
                    Draft
                </span>
            @endif
        </div>

    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

        {{-- Deposit Information --}}
        <div class="space-y-6 lg:col-span-2">

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 class="font-semibold text-slate-800">
                        Deposit Information
                    </h2>
                </div>

                <div class="grid grid-cols-1 gap-6 p-6 sm:grid-cols-2">

                    <div>
                        <p class="text-sm text-slate-500">Deposit Number</p>
                        <p class="mt-1 font-semibold text-slate-800">
                            {{ $deposit->deposit_number }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-slate-500">Deposit Date</p>
                        <p class="mt-1 font-semibold text-slate-800">
                            {{ $deposit->deposit_date?->format('d M Y') ?? '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-slate-500">Amount</p>
                        <p class="mt-1 font-semibold text-slate-800">
                            KSh {{ number_format((float) $deposit->amount, 2) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-slate-500">Transaction Reference</p>
                        <p class="mt-1 font-semibold text-slate-800">
                            {{ $deposit->reference_number ?: '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-slate-500">Source of Funds</p>
                        <p class="mt-1 font-semibold text-slate-800">
                            @switch($deposit->source_type)
                                @case('cash_on_hand')
                                    Cash on Hand
                                    @break
                                @case('other_receipts')
                                    Other Receipts
                                    @break
                                @default
                                    Not Specified
                            @endswitch
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-slate-500">Recorded By</p>
                        <p class="mt-1 font-semibold text-slate-800">
                            {{ $deposit->recordedBy?->name ?? '—' }}
                        </p>
                    </div>

                    <div class="sm:col-span-2">
                        <p class="text-sm text-slate-500">Description</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-700">
                            {{ $deposit->description ?: 'No description provided.' }}
                        </p>
                    </div>

                </div>
            </div>

            {{-- Account Information --}}
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 class="font-semibold text-slate-800">
                        Account Information
                    </h2>
                </div>

                <div class="grid grid-cols-1 gap-6 p-6 sm:grid-cols-2">

                    <div>
                        <p class="text-sm text-slate-500">Destination Account</p>
                        <p class="mt-1 font-semibold text-slate-800">
                            {{ $deposit->destinationAccount?->code }}
                            - {{ $deposit->destinationAccount?->name ?? 'Unavailable' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-slate-500">Source Account</p>
                        <p class="mt-1 font-semibold text-slate-800">
                            @if($deposit->sourceAccount)
                                {{ $deposit->sourceAccount->code }}
                                - {{ $deposit->sourceAccount->name }}
                            @else
                                Not Specified
                            @endif
                        </p>
                    </div>

                </div>
            </div>

            {{-- Attachment --}}
            @if($deposit->attachment_path)
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-6 py-4">
                        <h2 class="font-semibold text-slate-800">
                            Supporting Document
                        </h2>
                    </div>

                    <div class="p-6">
                        <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($deposit->attachment_path) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-2 text-sm font-semibold text-[#1034A6] hover:underline">
                            <i data-lucide="file-text" class="h-4 w-4"></i>
                            View Deposit Attachment
                        </a>
                    </div>
                </div>
            @endif

            {{-- Accounting Journal --}}
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 class="font-semibold text-slate-800">
                        Accounting Information
                    </h2>
                </div>

                <div class="p-6">

                    @if($deposit->journalEntry)

                        <div class="mb-5 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm text-slate-500">Journal Entry Number</p>
                                <p class="mt-1 font-semibold text-slate-800">
                                    {{ $deposit->journalEntry->entry_number }}
                                </p>
                            </div>

                            <span class="inline-flex w-fit rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                Journal Posted
                            </span>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3">Account</th>
                                        <th class="px-4 py-3">Description</th>
                                        <th class="px-4 py-3 text-right">Debit</th>
                                        <th class="px-4 py-3 text-right">Credit</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-slate-100">
                                    @foreach($deposit->journalEntry->lines as $line)
                                        <tr>
                                            <td class="px-4 py-3 font-medium text-slate-800">
                                                {{ $line->account?->code }}
                                                - {{ $line->account?->name }}
                                            </td>

                                            <td class="px-4 py-3 text-slate-600">
                                                {{ $line->description ?: '—' }}
                                            </td>

                                            <td class="px-4 py-3 text-right text-slate-700">
                                                {{ number_format((float) $line->debit, 2) }}
                                            </td>

                                            <td class="px-4 py-3 text-right text-slate-700">
                                                {{ number_format((float) $line->credit, 2) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                    @else

                        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                            <div class="flex items-start gap-3">
                                <i data-lucide="info"
                                   class="mt-0.5 h-5 w-5 shrink-0 text-amber-600"></i>

                                <div>
                                    <p class="text-sm font-semibold text-amber-800">
                                        No Accounting Journal Linked
                                    </p>

                                    <p class="mt-1 text-sm text-amber-700">
                                        @if($deposit->status === 'cancelled')
                                            This deposit was cancelled and has no linked journal entry.
                                        @elseif($deposit->status === 'draft')
                                            This deposit is still a draft and has not yet been confirmed.
                                        @else
                                            This deposit was recorded without an accounting journal.
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>

                    @endif

                </div>
            </div>

            {{-- Cancellation Details --}}
            @if($deposit->status === 'cancelled')
                <div class="rounded-xl border border-red-200 bg-red-50 p-5">
                    <h3 class="font-semibold text-red-800">
                        Cancellation Information
                    </h3>

                    <p class="mt-3 text-sm text-red-700">
                        <strong>Cancelled By:</strong>
                        {{ $deposit->cancelledBy?->name ?? '—' }}
                    </p>

                    <p class="mt-2 text-sm text-red-700">
                        <strong>Cancelled At:</strong>
                        {{ $deposit->cancelled_at?->format('d M Y H:i') ?? '—' }}
                    </p>

                    <p class="mt-2 whitespace-pre-line text-sm text-red-700">
                        <strong>Reason:</strong>
                        {{ $deposit->cancellation_reason ?: 'No reason provided.' }}
                    </p>
                </div>
            @endif

        </div>

        {{-- Actions and Activity --}}
        <div class="space-y-6">

            {{-- Deposit Actions --}}
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="font-semibold text-slate-800">
                        Deposit Actions
                    </h2>
                </div>

                <div class="space-y-3 p-5">

                    @if($deposit->status === 'draft')

                        @can('cash-deposits.confirm')
                            <form method="POST"
                                  action="{{ route('cash-deposits.confirm', $deposit) }}"
                                  onsubmit="return confirm('Are you sure you want to confirm this deposit?');">
                                @csrf

                                <button type="submit"
                                        class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#0B277E]">
                                    <i data-lucide="check-circle" class="h-4 w-4"></i>
                                    Confirm Deposit
                                </button>
                            </form>
                        @endcan

                        @can('cash-deposits.cancel')
                            <button type="button"
                                    onclick="document.getElementById('cancelDepositModal').classList.toggle('hidden')"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-red-200 px-4 py-3 text-sm font-semibold text-red-700 transition hover:bg-red-50">
                                <i data-lucide="x-circle" class="h-4 w-4"></i>
                                Cancel Deposit
                            </button>
                        @endcan

                    @elseif($deposit->status === 'confirmed')

                        <div class="rounded-lg bg-green-50 p-4 text-sm text-green-700">
                            <div class="flex items-center gap-2 font-semibold">
                                <i data-lucide="check-circle" class="h-4 w-4"></i>
                                Deposit Confirmed
                            </div>
                            <p class="mt-2">
                                This deposit has already been confirmed.
                            </p>
                        </div>

                    @else

                        <div class="rounded-lg bg-red-50 p-4 text-sm text-red-700">
                            <div class="flex items-center gap-2 font-semibold">
                                <i data-lucide="x-circle" class="h-4 w-4"></i>
                                Deposit Cancelled
                            </div>
                            <p class="mt-2">
                                This deposit is no longer available for confirmation.
                            </p>
                        </div>

                    @endif

                </div>
            </div>

            {{-- Confirmation Details --}}
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="font-semibold text-slate-800">
                        Activity Information
                    </h2>
                </div>

                <div class="space-y-4 p-5">

                    <div>
                        <p class="text-xs font-medium uppercase text-slate-500">
                            Recorded By
                        </p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">
                            {{ $deposit->recordedBy?->name ?? '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase text-slate-500">
                            Created At
                        </p>
                        <p class="mt-1 text-sm text-slate-700">
                            {{ $deposit->created_at?->format('d M Y H:i') ?? '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase text-slate-500">
                            Confirmed By
                        </p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">
                            {{ $deposit->confirmedBy?->name ?? '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase text-slate-500">
                            Confirmed At
                        </p>
                        <p class="mt-1 text-sm text-slate-700">
                            {{ $deposit->confirmed_at?->format('d M Y H:i') ?? '—' }}
                        </p>
                    </div>

                </div>
            </div>

        </div>
    </div>

    {{-- Cancellation Modal --}}
    @can('cash-deposits.cancel')
        @if($deposit->status === 'draft')
            <div id="cancelDepositModal"
                 class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/50 p-4">

                <div class="mx-auto mt-20 max-w-lg rounded-xl bg-white shadow-xl">

                    <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                        <h2 class="font-semibold text-slate-800">
                            Cancel Cash Deposit
                        </h2>

                        <button type="button"
                                onclick="document.getElementById('cancelDepositModal').classList.add('hidden')"
                                class="text-slate-400 hover:text-slate-700">
                            <i data-lucide="x" class="h-5 w-5"></i>
                        </button>
                    </div>

                    <form method="POST"
                          action="{{ route('cash-deposits.cancel', $deposit) }}">

                        @csrf

                        <div class="space-y-4 p-6">

                            <p class="text-sm text-slate-600">
                                Please provide a reason for cancelling this deposit.
                            </p>

                            <div>
                                <label for="cancellation_reason"
                                       class="mb-2 block text-sm font-medium text-slate-700">
                                    Cancellation Reason <span class="text-red-500">*</span>
                                </label>

                                <textarea name="cancellation_reason"
                                          id="cancellation_reason"
                                          rows="4"
                                          required
                                          maxlength="2000"
                                          class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10"
                                          placeholder="Explain why this deposit is being cancelled..."></textarea>
                            </div>

                        </div>

                        <div class="flex justify-end gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4">

                            <button type="button"
                                    onclick="document.getElementById('cancelDepositModal').classList.add('hidden')"
                                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">
                                Go Back
                            </button>

                            <button type="submit"
                                    class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">
                                Confirm Cancellation
                            </button>

                        </div>

                    </form>
                </div>
            </div>
        @endif
    @endcan

</div>
@endsection
