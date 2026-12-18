@extends('layouts.app')

@section('title', 'Edit Account')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Edit Account
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Update the details and configuration of this financial account.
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

    {{-- Account Summary --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-blue-50 text-[#1034A6]">
                    <i data-lucide="book-open" class="h-5 w-5"></i>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-400">
                        Account Reference
                    </p>
                    <h2 class="mt-1 text-lg font-bold text-slate-800">
                        {{ $account->code }} — {{ $account->name }}
                    </h2>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if($account->is_system)
                    <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-3 py-1.5 text-xs font-semibold text-[#1034A6]">
                        <i data-lucide="shield-check" class="h-3.5 w-3.5"></i>
                        System Account
                    </span>
                @else
                    <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">
                        Custom Account
                    </span>
                @endif

                @if($account->is_active)
                    <span class="inline-flex items-center gap-1 rounded-full bg-green-50 px-3 py-1.5 text-xs font-semibold text-green-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                        Active
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">
                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                        Inactive
                    </span>
                @endif
            </div>

        </div>
    </div>

    {{-- Edit Form --}}
    <form method="POST"
          action="{{ route('accounting.accounts.update', $account) }}"
          class="space-y-6">

        @csrf
        @method('PUT')

        {{-- Account Details --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-[#1034A6]">
                        <i data-lucide="file-pen-line" class="h-5 w-5"></i>
                    </div>

                    <div>
                        <h2 class="text-base font-semibold text-slate-800">
                            Account Information
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Update the account's identification and classification details.
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">

                {{-- Account Code --}}
                <div>
                    <label for="code" class="mb-2 block text-sm font-semibold text-slate-700">
                        Account Code
                    </label>

                    <input
                        type="text"
                        name="code"
                        id="code"
                        value="{{ old('code', $account->code) }}"
                        maxlength="30"
                        @if($account->is_system) readonly @endif
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10 @if($account->is_system) cursor-not-allowed bg-slate-50 text-slate-500 @endif @error('code') border-red-400 @enderror"
                    >

                    @error('code')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @else
                        <p class="mt-1 text-xs text-slate-400">
                            @if($account->is_system)
                                System account codes are protected.
                            @else
                                Account codes must be unique.
                            @endif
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
                        value="{{ old('name', $account->name) }}"
                        required
                        maxlength="255"
                        placeholder="Enter account name"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10 @error('name') border-red-400 @enderror"
                    >

                    @error('name')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Account Classification --}}
                <div>
                    <label for="account_type" class="mb-2 block text-sm font-semibold text-slate-700">
                        Account Classification
                    </label>

                    <input
                        type="text"
                        value="{{ ucfirst($account->account_type) }}"
                        readonly
                        class="w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-medium text-slate-600"
                    >

                    <p class="mt-1 text-xs text-slate-400">
                        Account classification cannot be changed after creation.
                    </p>
                </div>

                {{-- Normal Balance --}}
                <div>
                    <label for="normal_balance" class="mb-2 block text-sm font-semibold text-slate-700">
                        Normal Balance
                    </label>

                    <input
                        type="text"
                        value="{{ ucfirst($account->normal_balance) }}"
                        readonly
                        class="w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-medium text-slate-600"
                    >

                    <p class="mt-1 text-xs text-slate-400">
                        Normal balance is protected to maintain accounting consistency.
                    </p>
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
                                @selected((string) old('parent_id', $account->parent_id) === (string) $parent->id)
                            >
                                {{ $parent->code }} — {{ $parent->name }}
                            </option>
                        @endforeach
                    </select>

                    @error('parent_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @else
                        <p class="mt-1 text-xs text-slate-400">
                            Select the parent account under which this account should appear.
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
                        placeholder="Optional account description..."
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10 @error('description') border-red-400 @enderror"
                    >{{ old('description', $account->description) }}</textarea>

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
                            Configure the account's journal entry permissions.
                        </p>
                    </div>
                </div>
            </div>

            <div class="space-y-5 p-5">

                {{-- Manual Entries --}}
                <label class="flex cursor-pointer items-start gap-3">
                    <input
                        type="checkbox"
                        name="allow_manual_entries"
                        value="1"
                        @checked(old('allow_manual_entries', $account->allow_manual_entries))
                        class="mt-1 h-4 w-4 rounded border-slate-300 text-[#1034A6] focus:ring-[#1034A6]"
                    >

                    <span>
                        <span class="block text-sm font-semibold text-slate-700">
                            Allow Manual Journal Entries
                        </span>

                        <span class="mt-1 block text-xs leading-5 text-slate-500">
                            When enabled, authorised users can select this account in manual journal entries.
                            Automatic system postings should remain available independently of this setting.
                        </span>
                    </span>
                </label>

                {{-- Account Protection --}}
                @if($account->is_system)
                    <div class="rounded-lg border border-blue-100 bg-blue-50/60 p-4">
                        <div class="flex items-start gap-3">
                            <i data-lucide="shield-check" class="mt-0.5 h-5 w-5 shrink-0 text-[#1034A6]"></i>

                            <div>
                                <p class="text-sm font-semibold text-[#1034A6]">
                                    Protected System Account
                                </p>

                                <p class="mt-1 text-xs leading-5 text-slate-600">
                                    This account is part of the pharmacy's accounting structure.
                                    Its account code is protected, and it cannot be permanently deleted
                                    through normal account management.
                                </p>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Existing Transactions --}}
                @if($account->journalLines()->exists())
                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                        <div class="flex items-start gap-3">
                            <i data-lucide="alert-triangle" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600"></i>

                            <div>
                                <p class="text-sm font-semibold text-amber-800">
                                    Account Has Accounting History
                                </p>

                                <p class="mt-1 text-xs leading-5 text-amber-700">
                                    This account already has journal transactions. Avoid changing its
                                    accounting structure in a way that could affect historical reports.
                                </p>
                            </div>
                        </div>
                    </div>
                @endif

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
                Update Account
            </button>

        </div>

    </form>

</div>
@endsection
