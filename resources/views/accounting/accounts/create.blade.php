@extends('layouts.app')

@section('title', 'Create Account')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Create Account
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Add a new financial account to the pharmacy's Chart of Accounts.
            </p>
        </div>

        <a href="{{ route('accounting.accounts.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Accounts
        </a>
    </div>

    {{-- Flash Messages --}}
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

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <p class="mb-1 font-semibold">Please correct the following:</p>
            <ul class="list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Account Form --}}
    <form method="POST"
          action="{{ route('accounting.accounts.store') }}"
          class="space-y-6">

        @csrf

        {{-- Main Account Details --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-[#1034A6]">
                        <i data-lucide="book-open" class="h-5 w-5"></i>
                    </div>

                    <div>
                        <h2 class="text-base font-semibold text-slate-800">
                            Account Information
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Enter the basic details of the financial account.
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">

                {{-- Account Code --}}
                <div>
                    <label for="code" class="mb-2 block text-sm font-semibold text-slate-700">
                        Account Code <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="text"
                        name="code"
                        id="code"
                        value="{{ old('code') }}"
                        required
                        maxlength="30"
                        placeholder="e.g. 1170"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10 @error('code') border-red-400 @enderror"
                    >

                    @error('code')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @else
                        <p class="mt-1 text-xs text-slate-400">
                            Use a unique numerical or alphanumeric account code.
                        </p>
                    @enderror
                </div>

                {{-- Account Name --}}
                <div>
                    <label for="name" class="mb-2 block text-sm font-semibold text-slate-700">
                        Account Name <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="text"
                        name="name"
                        id="name"
                        value="{{ old('name') }}"
                        required
                        maxlength="255"
                        placeholder="e.g. Cash at Bank"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10 @error('name') border-red-400 @enderror"
                    >

                    @error('name')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @else
                        <p class="mt-1 text-xs text-slate-400">
                            Enter a clear name that identifies this account.
                        </p>
                    @enderror
                </div>

                {{-- Account Type --}}
                <div>
                    <label for="account_type" class="mb-2 block text-sm font-semibold text-slate-700">
                        Account Classification <span class="text-red-500">*</span>
                    </label>

                    <select
                        name="account_type"
                        id="account_type"
                        required
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10 @error('account_type') border-red-400 @enderror"
                    >
                        <option value="">Select Classification</option>
                        <option value="asset" @selected(old('account_type') === 'asset')>Assets</option>
                        <option value="liability" @selected(old('account_type') === 'liability')>Liabilities</option>
                        <option value="equity" @selected(old('account_type') === 'equity')>Equity</option>
                        <option value="income" @selected(old('account_type') === 'income')>Income</option>
                        <option value="expense" @selected(old('account_type') === 'expense')>Expenses</option>
                    </select>

                    @error('account_type')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @else
                        <p class="mt-1 text-xs text-slate-400">
                            Determines where the account appears in financial reports.
                        </p>
                    @enderror
                </div>

                {{-- Normal Balance --}}
                <div>
                    <label for="normal_balance" class="mb-2 block text-sm font-semibold text-slate-700">
                        Normal Balance <span class="text-red-500">*</span>
                    </label>

                    <select
                        name="normal_balance"
                        id="normal_balance"
                        required
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10 @error('normal_balance') border-red-400 @enderror"
                    >
                        <option value="">Select Normal Balance</option>
                        <option value="debit" @selected(old('normal_balance') === 'debit')>Debit</option>
                        <option value="credit" @selected(old('normal_balance') === 'credit')>Credit</option>
                    </select>

                    @error('normal_balance')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @else
                        <p class="mt-1 text-xs text-slate-400">
                            Select the side on which this account normally increases.
                        </p>
                    @enderror
                </div>

                {{-- Parent Account --}}
                <div class="md:col-span-2">
                    <label for="parent_id" class="mb-2 block text-sm font-semibold text-slate-700">
                        Parent Account
                    </label>

                    <select
                        name="parent_id"
                        id="parent_id"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10 @error('parent_id') border-red-400 @enderror"
                    >
                        <option value="">None — Main Account</option>

                        @foreach($parents as $parent)
                            <option
                                value="{{ $parent->id }}"
                                @selected((string) old('parent_id') === (string) $parent->id)
                            >
                                {{ $parent->code }} — {{ $parent->name }}
                            </option>
                        @endforeach
                    </select>

                    @error('parent_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @else
                        <p class="mt-1 text-xs text-slate-400">
                            Select a parent account to organise this account under an existing account.
                            Leave blank if this is a main account.
                        </p>
                    @enderror
                </div>

                {{-- Description --}}
                <div class="md:col-span-2">
                    <label for="description" class="mb-2 block text-sm font-semibold text-slate-700">
                        Description
                    </label>

                    <textarea
                        name="description"
                        id="description"
                        rows="3"
                        placeholder="Optional explanation of the purpose of this account..."
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10 @error('description') border-red-400 @enderror"
                    >{{ old('description') }}</textarea>

                    @error('description')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        {{-- Account Settings --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-[#738BA5]">
                        <i data-lucide="settings-2" class="h-5 w-5"></i>
                    </div>

                    <div>
                        <h2 class="text-base font-semibold text-slate-800">
                            Account Settings
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Configure how this account can be used.
                        </p>
                    </div>
                </div>
            </div>

            <div class="space-y-5 p-5">

                {{-- Manual Journal Entries --}}
                <label class="flex cursor-pointer items-start gap-3">
                    <input
                        type="checkbox"
                        name="allow_manual_entries"
                        value="1"
                        @checked(old('allow_manual_entries', true))
                        class="mt-1 h-4 w-4 rounded border-slate-300 text-[#1034A6] focus:ring-[#1034A6]"
                    >

                    <span>
                        <span class="block text-sm font-semibold text-slate-700">
                            Allow Manual Journal Entries
                        </span>

                        <span class="mt-1 block text-xs leading-5 text-slate-500">
                            Allow authorised users to select this account when creating manual journal entries.
                            Disable this for accounts that should only receive automatically generated accounting transactions.
                        </span>
                    </span>
                </label>

                <div class="rounded-lg border border-blue-100 bg-blue-50/60 p-4">
                    <div class="flex items-start gap-3">
                        <i data-lucide="info" class="mt-0.5 h-5 w-5 shrink-0 text-[#1034A6]"></i>

                        <div>
                            <p class="text-sm font-semibold text-[#1034A6]">
                                Important Accounting Note
                            </p>
                            <p class="mt-1 text-xs leading-5 text-slate-600">
                                Account classification and normal balance affect financial reporting.
                                Choose them carefully. Accounts with existing journal transactions should
                                not be deleted or reclassified casually.
                            </p>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        {{-- Form Actions --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">

            <a href="{{ route('accounting.accounts.index') }}"
               class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-6 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="save" class="h-4 w-4"></i>
                Save Account
            </button>

        </div>

    </form>

</div>
@endsection
