@extends('layouts.app')

@section('title', 'Edit Expense Category')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Edit Expense Category</h1>
            <p class="mt-1 text-sm text-slate-500">
                Update the classification, General Ledger account and details of this expense category.
            </p>
        </div>

        <a href="{{ route('expense-categories.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Categories
        </a>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3">
            <div class="flex items-start gap-2">
                <i data-lucide="alert-circle" class="mt-0.5 h-5 w-5 text-red-600"></i>
                <div>
                    <p class="text-sm font-semibold text-red-700">
                        Please correct the following errors:
                    </p>
                    <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-600">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    {{-- Category Form --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 px-6 py-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50">
                    <i data-lucide="layers" class="h-5 w-5 text-[#1034A6]"></i>
                </div>

                <div>
                    <h2 class="text-base font-semibold text-slate-800">
                        Category Information
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Editing {{ $expenseCategory->name }}
                    </p>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('expense-categories.update', $expenseCategory) }}">
            @csrf
            @method('PUT')

            <div class="space-y-6 p-6">

                {{-- Name and Code --}}
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                    <div>
                        <label for="name" class="mb-2 block text-sm font-semibold text-slate-700">
                            Category Name <span class="text-red-500">*</span>
                        </label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name', $expenseCategory->name) }}"
                            maxlength="120"
                            required
                            autofocus
                            class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20 @error('name') border-red-400 @enderror"
                        >

                        @error('name')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="code" class="mb-2 block text-sm font-semibold text-slate-700">
                            Category Code <span class="text-red-500">*</span>
                        </label>

                        <input
                            type="text"
                            id="code"
                            name="code"
                            value="{{ old('code', $expenseCategory->code) }}"
                            maxlength="40"
                            required
                            class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm uppercase text-slate-800 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20 @error('code') border-red-400 @enderror"
                        >

                        <p class="mt-1.5 text-xs text-slate-400">
                            Use a short unique code. Letters, numbers, dashes and underscores are allowed.
                        </p>

                        @error('code')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                </div>

                {{-- Classification --}}
                <div>
                    <label for="classification" class="mb-2 block text-sm font-semibold text-slate-700">
                        Accounting Classification <span class="text-red-500">*</span>
                    </label>

                    <select
                        id="classification"
                        name="classification"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20 @error('classification') border-red-400 @enderror">

                        <option value="">Select classification</option>

                        @foreach($classifications as $value => $label)
                            <option value="{{ $value }}"
                                @selected(old('classification', $expenseCategory->classification) === $value)>
                                {{ $label }}
                            </option>
                        @endforeach

                    </select>

                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">

                        <div class="rounded-lg border border-blue-100 bg-blue-50 p-3">
                            <p class="text-xs font-semibold text-blue-800">
                                Operating Expense
                            </p>
                            <p class="mt-1 text-xs leading-5 text-blue-700">
                                Normal business running costs such as rent, salaries, utilities and transport.
                            </p>
                        </div>

                        <div class="rounded-lg border border-amber-100 bg-amber-50 p-3">
                            <p class="text-xs font-semibold text-amber-800">
                                Finance Cost
                            </p>
                            <p class="mt-1 text-xs leading-5 text-amber-700">
                                Financing-related costs such as bank charges and loan interest.
                            </p>
                        </div>

                        <div class="rounded-lg border border-red-100 bg-red-50 p-3">
                            <p class="text-xs font-semibold text-red-800">
                                Stock Loss
                            </p>
                            <p class="mt-1 text-xs leading-5 text-red-700">
                                Inventory losses such as expired, damaged or stolen medicines.
                            </p>
                        </div>

                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                            <p class="text-xs font-semibold text-slate-800">
                                Other Expense
                            </p>
                            <p class="mt-1 text-xs leading-5 text-slate-600">
                                Other expenses that do not fit the classifications above.
                            </p>
                        </div>

                    </div>

                    @error('classification')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- General Ledger Account --}}
                <div>
                    <label for="account_id" class="mb-2 block text-sm font-semibold text-slate-700">
                        General Ledger Expense Account <span class="text-red-500">*</span>
                    </label>

                    <select
                        id="account_id"
                        name="account_id"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20 @error('account_id') border-red-400 @enderror">

                        <option value="">Select General Ledger account</option>

                        @foreach($accounts as $account)
                            <option
                                value="{{ $account->id }}"
                                @selected(
                                    (string) old('account_id', $expenseCategory->account_id)
                                    === (string) $account->id
                                )>
                                {{ $account->code }} - {{ $account->name }}
                                ({{ ucwords(str_replace('_', ' ', $account->account_type)) }})
                            </option>
                        @endforeach

                    </select>

                    <p class="mt-1.5 text-xs text-slate-500">
                        This account receives the debit when an expense under this category is posted.
                    </p>

                    @error('account_id')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror

                    @if($accounts->isEmpty())
                        <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3">
                            <p class="text-sm font-medium text-amber-800">
                                No active expense accounts available.
                            </p>
                            <p class="mt-1 text-xs text-amber-700">
                                Activate or create an eligible account in your Chart of Accounts before updating this category.
                            </p>
                        </div>
                    @endif
                </div>

                {{-- Description --}}
                <div>
                    <label for="description" class="mb-2 block text-sm font-semibold text-slate-700">
                        Description
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        rows="4"
                        maxlength="2000"
                        placeholder="Describe what expenses should be recorded under this category..."
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20 @error('description') border-red-400 @enderror">{{ old('description', $expenseCategory->description) }}</textarea>

                    @error('description')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Sort Order --}}
                <div class="max-w-xs">
                    <label for="sort_order" class="mb-2 block text-sm font-semibold text-slate-700">
                        Display Order
                    </label>

                    <input
                        type="number"
                        id="sort_order"
                        name="sort_order"
                        value="{{ old('sort_order', $expenseCategory->sort_order) }}"
                        min="0"
                        max="4294967295"
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm text-slate-800 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20 @error('sort_order') border-red-400 @enderror"
                    >

                    <p class="mt-1.5 text-xs text-slate-400">
                        Lower numbers appear first in category lists.
                    </p>

                    @error('sort_order')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Status --}}
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <input type="hidden" name="is_active" value="0">

                    <label for="is_active" class="flex cursor-pointer items-start gap-3">
                        <input
                            type="checkbox"
                            id="is_active"
                            name="is_active"
                            value="1"
                            @checked((string) old('is_active', $expenseCategory->is_active ? '1' : '0') === '1')
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#1034A6] focus:ring-[#1034A6]"
                        >

                        <span>
                            <span class="block text-sm font-semibold text-slate-800">
                                Active Category
                            </span>
                            <span class="mt-1 block text-xs text-slate-500">
                                Allow this category to be selected when recording expenses.
                            </span>
                        </span>
                    </label>
                </div>

                {{-- Audit Information --}}
                <div class="rounded-lg border border-slate-200 bg-white p-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Record Information
                    </h3>

                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <p class="text-xs text-slate-400">Created</p>
                            <p class="mt-1 text-sm font-medium text-slate-700">
                                {{ $expenseCategory->created_at?->format('d M Y, H:i') ?? '—' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-slate-400">Last Updated</p>
                            <p class="mt-1 text-sm font-medium text-slate-700">
                                {{ $expenseCategory->updated_at?->format('d M Y, H:i') ?? '—' }}
                            </p>
                        </div>
                    </div>
                </div>

            </div>

            {{-- Form Actions --}}
            <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-6 py-5 sm:flex-row sm:items-center sm:justify-end">

                <a href="{{ route('expense-categories.index') }}"
                   class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                    Cancel
                </a>

                <button type="submit"
                        @disabled($accounts->isEmpty())
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    Update Expense Category
                </button>

            </div>

        </form>
    </div>

</div>
@endsection
