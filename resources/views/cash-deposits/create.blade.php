@extends('layouts.app')

@section('title', 'Record Cash Deposit')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Record Cash Deposit</h1>
            <p class="mt-1 text-sm text-slate-500">
                Record money deposited into a bank or other financial account.
            </p>
        </div>

        <a href="{{ route('cash-deposits.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Deposits
        </a>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="font-semibold">Please correct the following errors:</p>
            <ul class="mt-2 list-inside list-disc">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Deposit Form --}}
    <form method="POST"
          action="{{ route('cash-deposits.store') }}"
          enctype="multipart/form-data">

        @csrf

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            {{-- Form Header --}}
            <div class="border-b border-slate-200 px-6 py-4">
                <h2 class="text-base font-semibold text-slate-800">
                    Deposit Information
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Enter the details of the deposit below.
                </p>
            </div>

            <div class="space-y-6 p-6">

                {{-- Basic Information --}}
                <div>
                    <h3 class="mb-4 text-sm font-semibold uppercase tracking-wide text-slate-500">
                        Basic Information
                    </h3>

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                        {{-- Deposit Date --}}
                        <div>
                            <label for="deposit_date"
                                   class="mb-2 block text-sm font-medium text-slate-700">
                                Deposit Date <span class="text-red-500">*</span>
                            </label>

                            <input type="date"
                                   name="deposit_date"
                                   id="deposit_date"
                                   value="{{ old('deposit_date', now()->toDateString()) }}"
                                   required
                                   class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm text-slate-700 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10 @error('deposit_date') border-red-500 @enderror">

                            @error('deposit_date')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Amount --}}
                        <div>
                            <label for="amount"
                                   class="mb-2 block text-sm font-medium text-slate-700">
                                Deposit Amount (KSh) <span class="text-red-500">*</span>
                            </label>

                            <input type="number"
                                   name="amount"
                                   id="amount"
                                   value="{{ old('amount') }}"
                                   min="0.01"
                                   step="0.01"
                                   placeholder="Enter deposit amount"
                                   required
                                   class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm text-slate-700 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10 @error('amount') border-red-500 @enderror">

                            @error('amount')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                    </div>
                </div>

                <div class="border-t border-slate-100"></div>

                {{-- Account Information --}}
                <div>
                    <h3 class="mb-4 text-sm font-semibold uppercase tracking-wide text-slate-500">
                        Account Information
                    </h3>

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                        {{-- Destination Account --}}
                        <div>
                            <label for="destination_account_id"
                                   class="mb-2 block text-sm font-medium text-slate-700">
                                Deposit To <span class="text-red-500">*</span>
                            </label>

                            <select name="destination_account_id"
                                    id="destination_account_id"
                                    required
                                    class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10 @error('destination_account_id') border-red-500 @enderror">

                                <option value="">Select destination account</option>

                                @foreach($accounts as $account)
                                    <option value="{{ $account->id }}"
                                        @selected(old('destination_account_id') == $account->id)>
                                        {{ $account->code }} - {{ $account->name }}
                                    </option>
                                @endforeach
                            </select>

                            <p class="mt-1 text-xs text-slate-500">
                                Select the bank or financial account receiving the money.
                            </p>

                            @error('destination_account_id')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Source Type --}}
                        <div>
                            <label for="source_type"
                                   class="mb-2 block text-sm font-medium text-slate-700">
                                Source of Funds <span class="text-red-500">*</span>
                            </label>

                            <select name="source_type"
                                    id="source_type"
                                    required
                                    class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10 @error('source_type') border-red-500 @enderror">

                                <option value="unspecified"
                                    @selected(old('source_type', 'unspecified') === 'unspecified')>
                                    Not Specified
                                </option>

                                <option value="cash_on_hand"
                                    @selected(old('source_type') === 'cash_on_hand')>
                                    Cash on Hand
                                </option>

                                <option value="other_receipts"
                                    @selected(old('source_type') === 'other_receipts')>
                                    Other Receipts
                                </option>
                            </select>

                            <p class="mt-1 text-xs text-slate-500">
                                Choose the source category where known.
                            </p>

                            @error('source_type')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Source Account --}}
                        <div>
                            <label for="source_account_id"
                                   class="mb-2 block text-sm font-medium text-slate-700">
                                Source Account
                                <span class="text-slate-400">(Optional)</span>
                            </label>

                            <select name="source_account_id"
                                    id="source_account_id"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10 @error('source_account_id') border-red-500 @enderror">

                                <option value="">Not specified</option>

                                @foreach($accounts as $account)
                                    <option value="{{ $account->id }}"
                                        @selected(old('source_account_id') == $account->id)>
                                        {{ $account->code }} - {{ $account->name }}
                                    </option>
                                @endforeach
                            </select>

                            <p class="mt-1 text-xs text-slate-500">
                                Select only when the actual source account is known.
                            </p>

                            @error('source_account_id')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Reference Number --}}
                        <div>
                            <label for="reference_number"
                                   class="mb-2 block text-sm font-medium text-slate-700">
                                Transaction Reference
                                <span class="text-slate-400">(Optional)</span>
                            </label>

                            <input type="text"
                                   name="reference_number"
                                   id="reference_number"
                                   value="{{ old('reference_number') }}"
                                   maxlength="100"
                                   placeholder="Bank slip or transaction reference"
                                   class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm text-slate-700 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10 @error('reference_number') border-red-500 @enderror">

                            @error('reference_number')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                    </div>
                </div>

                <div class="border-t border-slate-100"></div>

                {{-- Additional Information --}}
                <div>
                    <h3 class="mb-4 text-sm font-semibold uppercase tracking-wide text-slate-500">
                        Additional Information
                    </h3>

                    <div class="space-y-5">

                        {{-- Description --}}
                        <div>
                            <label for="description"
                                   class="mb-2 block text-sm font-medium text-slate-700">
                                Description
                                <span class="text-slate-400">(Optional)</span>
                            </label>

                            <textarea name="description"
                                      id="description"
                                      rows="3"
                                      maxlength="2000"
                                      placeholder="Enter additional details about this deposit..."
                                      class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm text-slate-700 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10 @error('description') border-red-500 @enderror">{{ old('description') }}</textarea>

                            @error('description')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Attachment --}}
                        <div>
                            <label for="attachment"
                                   class="mb-2 block text-sm font-medium text-slate-700">
                                Deposit Slip / Supporting Document
                                <span class="text-slate-400">(Optional)</span>
                            </label>

                            <input type="file"
                                   name="attachment"
                                   id="attachment"
                                   accept=".jpg,.jpeg,.png,.pdf"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition file:mr-4 file:rounded-md file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200 focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10 @error('attachment') border-red-500 @enderror">

                            <p class="mt-1 text-xs text-slate-500">
                                Accepted formats: JPG, JPEG, PNG and PDF. Maximum size: 5MB.
                            </p>

                            @error('attachment')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                    </div>
                </div>

                {{-- Accounting Information --}}
                <div class="rounded-lg border border-blue-100 bg-blue-50 p-4">
                    <div class="flex items-start gap-3">
                        <i data-lucide="info"
                           class="mt-0.5 h-5 w-5 shrink-0 text-[#1034A6]"></i>

                        <div>
                            <h3 class="text-sm font-semibold text-slate-800">
                                Accounting Information
                            </h3>

                            <p class="mt-1 text-sm leading-6 text-slate-600">
                                A cash deposit represents movement of funds and is not
                                automatically new income. If the source account is known,
                                the system can record the transfer between accounts.
                                If the source is unknown, the deposit can be recorded
                                for tracking without creating an unsupported journal entry.
                            </p>
                        </div>
                    </div>
                </div>

            </div>

            {{-- Form Actions --}}
            <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4 sm:flex-row sm:justify-end">

                <a href="{{ route('cash-deposits.index') }}"
                   class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                    Cancel
                </a>

                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#0B277E]">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    Record Deposit
                </button>

            </div>
        </div>
    </form>
</div>
@endsection
