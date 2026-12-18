@extends('layouts.app')

@section('title', 'Chart of Accounts')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Chart of Accounts
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage the pharmacy's financial accounts, account classifications and accounting structure.
            </p>
        </div>

        @can('accounting.accounts.create')
            <a href="{{ route('accounting.accounts.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="plus-circle" class="h-4 w-4"></i>
                Add New Account
            </a>
        @endcan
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

    {{-- Statistics --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

        {{-- Total Accounts --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">
                    Total Accounts
                </p>
                <i data-lucide="book-open" class="h-5 w-5 text-[#1034A6]"></i>
            </div>

            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($summary['total']) }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                All registered financial accounts
            </p>
        </div>

        {{-- Active Accounts --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">
                    Active Accounts
                </p>
                <i data-lucide="check-circle" class="h-5 w-5 text-green-600"></i>
            </div>

            <p class="mt-3 text-3xl font-bold text-green-700">
                {{ number_format($summary['active']) }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Accounts available for transactions
            </p>
        </div>

        {{-- Inactive Accounts --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">
                    Inactive Accounts
                </p>
                <i data-lucide="ban" class="h-5 w-5 text-[#738BA5]"></i>
            </div>

            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($summary['inactive']) }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Deactivated financial accounts
            </p>
        </div>

    </div>

    {{-- Account Classification Summary --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-4">
            <h2 class="text-base font-semibold text-slate-800">
                Account Classifications
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Overview of the pharmacy's financial account structure.
            </p>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">

            @php
                $types = [
                    'assets' => ['label' => 'Assets', 'icon' => 'wallet'],
                    'liabilities' => ['label' => 'Liabilities', 'icon' => 'landmark'],
                    'equity' => ['label' => 'Equity', 'icon' => 'chart-no-axes-combined'],
                    'income' => ['label' => 'Income', 'icon' => 'trending-up'],
                    'expenses' => ['label' => 'Expenses', 'icon' => 'receipt'],
                ];
            @endphp

            @foreach($types as $key => $type)
                <div class="rounded-lg border border-slate-100 bg-slate-50 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-medium text-slate-500">
                            {{ $type['label'] }}
                        </p>
                        <i data-lucide="{{ $type['icon'] }}"
                           class="h-4 w-4 text-[#738BA5]"></i>
                    </div>

                    <p class="mt-2 text-2xl font-bold text-slate-800">
                        {{ number_format($summary[$key]) }}
                    </p>

                    <p class="mt-1 text-xs text-slate-400">
                        Registered accounts
                    </p>
                </div>
            @endforeach

        </div>
    </div>

    {{-- Accounts Catalogue --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        {{-- Catalogue Header --}}
        <div class="border-b border-slate-200 p-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">
                        Financial Accounts
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        View and manage the accounts used throughout pharmacy accounting.
                    </p>
                </div>

                <span class="inline-flex w-fit items-center rounded-full bg-blue-50 px-3 py-1.5 text-xs font-semibold text-[#1034A6]">
                    {{ number_format($accounts->total()) }} Records
                </span>
            </div>
        </div>

        {{-- Search and Filters --}}
        <div class="border-b border-slate-200 bg-slate-50/60 p-5">
            <form method="GET"
                  action="{{ route('accounting.accounts.index') }}"
                  class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5">

                {{-- Search --}}
                <div class="relative sm:col-span-2 xl:col-span-2">
                    <i data-lucide="search"
                       class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>

                    <input
                        type="search"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Search account name or code..."
                        aria-label="Search accounts"
                        class="w-full rounded-lg border border-slate-200 bg-white py-2.5 pl-9 pr-3 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10"
                    >
                </div>

                {{-- Account Type --}}
                <select name="type"
                        aria-label="Filter by account type"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-600 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">

                    <option value="">All Account Types</option>
                    <option value="asset" @selected(request('type') === 'asset')>Assets</option>
                    <option value="liability" @selected(request('type') === 'liability')>Liabilities</option>
                    <option value="equity" @selected(request('type') === 'equity')>Equity</option>
                    <option value="income" @selected(request('type') === 'income')>Income</option>
                    <option value="expense" @selected(request('type') === 'expense')>Expenses</option>
                </select>

                {{-- Status --}}
                <select name="status"
                        aria-label="Filter by status"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-600 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10">

                    <option value="">All Statuses</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                </select>

                {{-- Filter Actions --}}
                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                        <i data-lucide="filter" class="h-4 w-4"></i>
                        Filter
                    </button>

                    <a href="{{ route('accounting.accounts.index') }}"
                       class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-100"
                       title="Reset filters">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                </div>

            </form>
        </div>

        {{-- Accounts Table --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1050px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Account Code</th>
                        <th class="px-5 py-4 font-semibold">Account Name</th>
                        <th class="px-5 py-4 font-semibold">Classification</th>
                        <th class="px-5 py-4 font-semibold">Parent Account</th>
                        <th class="px-5 py-4 font-semibold">Normal Balance</th>
                        <th class="px-5 py-4 text-right font-semibold">Transactions</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        <th class="px-5 py-4 text-center font-semibold">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($accounts as $account)

                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            {{-- Account Code --}}
                            <td class="px-5 py-4">
                                <span class="font-semibold text-[#1034A6]">
                                    {{ $account->code }}
                                </span>
                            </td>

                            {{-- Account Name --}}
                            <td class="px-5 py-4">
                                <div>
                                    <p class="font-semibold text-slate-800">
                                        {{ $account->name }}
                                    </p>

                                    @if($account->is_system)
                                        <p class="mt-0.5 text-xs text-[#738BA5]">
                                            <i data-lucide="shield-check" class="inline h-3 w-3"></i>
                                            System Account
                                        </p>
                                    @endif
                                </div>
                            </td>

                            {{-- Classification --}}
                            <td class="px-5 py-4">
                                @php
                                    $typeStyles = [
                                        'asset' => 'bg-blue-50 text-blue-700',
                                        'liability' => 'bg-orange-50 text-orange-700',
                                        'equity' => 'bg-purple-50 text-purple-700',
                                        'income' => 'bg-green-50 text-green-700',
                                        'expense' => 'bg-red-50 text-red-700',
                                    ];
                                @endphp

                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $typeStyles[$account->account_type] ?? 'bg-slate-100 text-slate-600' }}">
                                    {{ ucfirst($account->account_type) }}
                                </span>
                            </td>

                            {{-- Parent Account --}}
                            <td class="px-5 py-4 text-slate-600">
                                {{ $account->parent?->name ?? 'Main Account' }}
                            </td>

                            {{-- Normal Balance --}}
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-md bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                    {{ ucfirst($account->normal_balance) }}
                                </span>
                            </td>

                            {{-- Transactions --}}
                            <td class="px-5 py-4 text-right font-medium text-slate-700">
                                {{ number_format($account->journal_lines_count) }}
                            </td>

                            {{-- Status --}}
                            <td class="px-5 py-4">
                                @if($account->is_active)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-center gap-2">

                                    @can('accounting.accounts.update')
                                        <a href="{{ route('accounting.accounts.edit', $account) }}"
                                           class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-[#1034A6]/30 bg-blue-50 px-3 py-2 text-xs font-semibold !text-[#1034A6] transition-colors duration-200 hover:border-[#1034A6] hover:bg-[#1034A6] hover:!text-white">
                                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                            Edit
                                        </a>

                                        <form method="POST"
                                              action="{{ route('accounting.accounts.toggle-status', $account) }}"
                                              onsubmit="return confirm('Are you sure you want to {{ $account->is_active ? 'deactivate' : 'activate' }} this account?');">
                                            @csrf
                                            @method('PATCH')

                                            <button type="submit"
                                                    class="inline-flex items-center justify-center gap-1.5 rounded-lg border {{ $account->is_active ? 'border-red-200 bg-red-50 text-red-700 hover:border-red-600 hover:bg-red-600 hover:text-white' : 'border-green-200 bg-green-50 text-green-700 hover:border-green-600 hover:bg-green-600 hover:text-white' }} px-3 py-2 text-xs font-semibold transition-colors duration-200">
                                                @if($account->is_active)
                                                    <i data-lucide="ban" class="h-3.5 w-3.5"></i>
                                                    Deactivate
                                                @else
                                                    <i data-lucide="check-circle" class="h-3.5 w-3.5"></i>
                                                    Activate
                                                @endif
                                            </button>
                                        </form>
                                    @endcan

                                    @can('accounting.accounts.delete')
                                        @if(!$account->is_system && $account->journal_lines_count == 0)
                                            <form method="POST"
                                                  action="{{ route('accounting.accounts.destroy', $account) }}"
                                                  onsubmit="return confirm('Permanently delete this unused account?');">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                        class="inline-flex items-center justify-center rounded-lg border border-red-200 bg-white px-2.5 py-2 text-red-600 transition-colors hover:bg-red-50"
                                                        title="Delete account">
                                                    <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @endcan

                                    @if(!auth()->user()->can('accounting.accounts.update') && !auth()->user()->can('accounting.accounts.delete'))
                                        <span class="text-xs text-slate-400">
                                            No actions available
                                        </span>
                                    @endif

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" class="px-5 py-14 text-center">
                                <div class="flex flex-col items-center">

                                    <div class="mb-3 flex h-14 w-14 items-center justify-center rounded-xl bg-blue-50 text-[#1034A6]">
                                        <i data-lucide="book-open" class="h-7 w-7"></i>
                                    </div>

                                    <p class="font-semibold text-slate-700">
                                        No accounts found
                                    </p>

                                    <p class="mt-1 max-w-md text-sm text-slate-400">
                                        @if(request()->filled('search') || request()->filled('type') || request()->filled('status'))
                                            No accounts match your current search or filters. Adjust your filters or clear them to try again.
                                        @else
                                            Your Chart of Accounts is currently empty. Add an account to get started.
                                        @endif
                                    </p>

                                    <div class="mt-4 flex flex-wrap items-center justify-center gap-2">

                                        @if(request()->filled('search') || request()->filled('type') || request()->filled('status'))
                                            <a href="{{ route('accounting.accounts.index') }}"
                                               class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                                                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                                                Clear Filters
                                            </a>
                                        @endif

                                        @can('accounting.accounts.create')
                                            <a href="{{ route('accounting.accounts.create') }}"
                                               class="inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                                                <i data-lucide="plus" class="h-4 w-4"></i>
                                                Add Account
                                            </a>
                                        @endcan

                                    </div>
                                </div>
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($accounts->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $accounts->withQueryString()->links() }}
            </div>
        @endif

        {{-- Table Footer --}}
        <div class="border-t border-slate-100 px-5 py-3 text-xs text-slate-400">
            Showing {{ $accounts->firstItem() ?? 0 }}–{{ $accounts->lastItem() ?? 0 }}
            of {{ number_format($accounts->total()) }} accounts
        </div>

    </div>

</div>
@endsection
