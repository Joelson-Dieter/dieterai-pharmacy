@extends('layouts.app')

@section('title', 'Journal Entries')
@section('page-title', 'Journal Entries')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Journal Entries
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Manage manual accounting journals, review transactions and post balanced entries.
            </p>
        </div>

        @can('accounting.journals.create')
            <a href="{{ route('accounting.journals.create') }}"
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg text-white text-sm font-semibold shadow-sm transition"
               style="background:#1034A6;">
                <i data-lucide="plus" class="w-4 h-4"></i>
                Create Journal Entry
            </a>
        @endcan
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="flex items-center gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-green-800">
            <i data-lucide="check-circle" class="w-5 h-5"></i>
            <span class="text-sm font-medium">{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-800">
            <i data-lucide="alert-circle" class="w-5 h-5"></i>
            <span class="text-sm font-medium">{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-800">
            <div class="font-semibold text-sm mb-2">Please correct the following:</div>
            <ul class="list-disc pl-5 text-sm space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-sm text-slate-500">Total Journals</p>
                    <h3 class="text-2xl font-bold text-slate-800 mt-2">
                        {{ number_format($summary['total']) }}
                    </h3>
                </div>
                <div class="w-11 h-11 rounded-lg flex items-center justify-center bg-blue-50 text-blue-700">
                    <i data-lucide="book-open" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-sm text-slate-500">Draft Journals</p>
                    <h3 class="text-2xl font-bold text-amber-600 mt-2">
                        {{ number_format($summary['draft']) }}
                    </h3>
                </div>
                <div class="w-11 h-11 rounded-lg flex items-center justify-center bg-amber-50 text-amber-700">
                    <i data-lucide="file-edit" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-sm text-slate-500">Posted Journals</p>
                    <h3 class="text-2xl font-bold text-green-600 mt-2">
                        {{ number_format($summary['posted']) }}
                    </h3>
                </div>
                <div class="w-11 h-11 rounded-lg flex items-center justify-center bg-green-50 text-green-700">
                    <i data-lucide="check-circle" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-sm text-slate-500">Reversed Journals</p>
                    <h3 class="text-2xl font-bold text-red-600 mt-2">
                        {{ number_format($summary['reversed']) }}
                    </h3>
                </div>
                <div class="w-11 h-11 rounded-lg flex items-center justify-center bg-red-50 text-red-700">
                    <i data-lucide="undo-2" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

    </div>

    {{-- Filters --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-5">

        <form method="GET"
              action="{{ route('accounting.journals.index') }}"
              class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">

            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">
                    Search
                </label>
                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 absolute left-3 top-3 text-slate-400"></i>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Journal number or description..."
                           class="w-full pl-9 pr-3 py-2.5 text-sm border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">
                    Status
                </label>
                <select name="status"
                        class="w-full px-3 py-2.5 text-sm border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-100 outline-none">
                    <option value="">All Statuses</option>
                    <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                    <option value="posted" @selected(request('status') === 'posted')>Posted</option>
                    <option value="reversed" @selected(request('status') === 'reversed')>Reversed</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">
                    From Date
                </label>
                <input type="date"
                       name="from"
                       value="{{ request('from') }}"
                       class="w-full px-3 py-2.5 text-sm border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-100 outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">
                    To Date
                </label>
                <input type="date"
                       name="to"
                       value="{{ request('to') }}"
                       class="w-full px-3 py-2.5 text-sm border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-100 outline-none">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                        class="flex-1 inline-flex items-center justify-center gap-2 px-3 py-2.5 rounded-lg text-white text-sm font-semibold"
                        style="background:#1034A6;">
                    <i data-lucide="filter" class="w-4 h-4"></i>
                    Filter
                </button>

                <a href="{{ route('accounting.journals.index') }}"
                   class="inline-flex items-center justify-center px-3 py-2.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50"
                   title="Reset filters">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                </a>
            </div>

        </form>
    </div>

    {{-- Journal Entries Table --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 px-5 py-4 border-b border-slate-200">
            <div>
                <h2 class="font-bold text-slate-800">Journal Register</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Showing {{ $journals->firstItem() ?? 0 }}
                    to {{ $journals->lastItem() ?? 0 }}
                    of {{ $journals->total() }} journal entries
                </p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">

                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 uppercase">Journal Number</th>
                        <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 uppercase">Entry Date</th>
                        <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 uppercase">Description</th>
                        <th class="px-5 py-3 text-center text-xs font-bold text-slate-500 uppercase">Lines</th>
                        <th class="px-5 py-3 text-right text-xs font-bold text-slate-500 uppercase">Total Debit</th>
                        <th class="px-5 py-3 text-right text-xs font-bold text-slate-500 uppercase">Total Credit</th>
                        <th class="px-5 py-3 text-center text-xs font-bold text-slate-500 uppercase">Status</th>
                        <th class="px-5 py-3 text-center text-xs font-bold text-slate-500 uppercase min-w-[260px]">Actions</th>
                    </tr>
                </thead>

                <tbody class="bg-white divide-y divide-slate-100">

                    @forelse($journals as $journal)

                        @php
                            $isReversed = !is_null($journal->reversed_at);
                            $isDraft = $journal->status === 'draft';
                            $isPosted = $journal->status === 'posted' && !$isReversed;

                            $debit = $journal->lines->sum('debit');
                            $credit = $journal->lines->sum('credit');
                        @endphp

                        <tr class="hover:bg-slate-50 transition">

                            <td class="px-5 py-4 whitespace-nowrap">
                                <a href="{{ route('accounting.journals.show', $journal) }}"
                                   class="text-sm font-bold text-blue-700 hover:underline">
                                    {{ $journal->entry_number }}
                                </a>

                                @if($journal->reversal_of_id)
                                    <p class="text-xs text-slate-400 mt-1">
                                        Reversal entry
                                    </p>
                                @endif
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap text-sm text-slate-600">
                                {{ $journal->entry_date?->format('d M Y') ?? $journal->entry_date }}
                            </td>

                            <td class="px-5 py-4 min-w-[220px]">
                                <p class="text-sm font-medium text-slate-800">
                                    {{ $journal->description }}
                                </p>
                                <p class="text-xs text-slate-400 mt-1">
                                    By {{ $journal->creator?->name ?? 'System' }}
                                </p>
                            </td>

                            <td class="px-5 py-4 text-center text-sm text-slate-600">
                                {{ $journal->lines_count }}
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-semibold text-slate-800">
                                {{ number_format((float) $debit, 2) }}
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-semibold text-slate-800">
                                {{ number_format((float) $credit, 2) }}
                            </td>

                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                @if($isReversed)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-red-50 text-red-700">
                                        Reversed
                                    </span>
                                @elseif($isPosted)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-green-50 text-green-700">
                                        Posted
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700">
                                        Draft
                                    </span>
                                @endif
                            </td>

                            {{-- ACTIONS --}}
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap items-center justify-center gap-2">

                                    {{-- View --}}
                                    @can('accounting.journals.view')
                                        <a href="{{ route('accounting.journals.show', $journal) }}"
                                           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-semibold whitespace-nowrap">
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                            View
                                        </a>
                                    @endcan

                                    @if($isDraft)

                                        {{-- Edit --}}
                                        @can('accounting.journals.update')
                                            <a href="{{ route('accounting.journals.edit', $journal) }}"
                                               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100 text-xs font-semibold whitespace-nowrap">
                                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                                Edit
                                            </a>
                                        @endcan

                                        {{-- Post --}}
                                        @can('accounting.journals.post')
                                            <form action="{{ route('accounting.journals.post', $journal) }}"
                                                  method="POST"
                                                  onsubmit="return confirm('Post this journal entry? Once posted, it cannot be edited.');">
                                                @csrf

                                                <button type="submit"
                                                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-green-200 bg-green-50 text-green-700 hover:bg-green-100 text-xs font-semibold whitespace-nowrap">
                                                    <i data-lucide="check-check" class="w-3.5 h-3.5"></i>
                                                    Post
                                                </button>
                                            </form>
                                        @endcan

                                        {{-- Delete --}}
                                        @can('accounting.journals.update')
                                            <form action="{{ route('accounting.journals.destroy', $journal) }}"
                                                  method="POST"
                                                  onsubmit="return confirm('Delete this draft journal entry? This action cannot be undone.');">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-red-200 bg-red-50 text-red-700 hover:bg-red-100 text-xs font-semibold whitespace-nowrap">
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                    Delete
                                                </button>
                                            </form>
                                        @endcan

                                    @elseif($isPosted)

                                        {{-- Reverse --}}
                                        @can('accounting.journals.reverse')
                                            <a href="{{ route('accounting.journals.show', $journal) }}"
                                               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-red-200 bg-red-50 text-red-700 hover:bg-red-100 text-xs font-semibold whitespace-nowrap">
                                                <i data-lucide="undo-2" class="w-3.5 h-3.5"></i>
                                                Reverse
                                            </a>
                                        @endcan

                                    @endif

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" class="px-5 py-14 text-center">
                                <div class="flex flex-col items-center">
                                    <div class="w-14 h-14 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mb-3">
                                        <i data-lucide="book-open" class="w-7 h-7"></i>
                                    </div>

                                    <h3 class="text-sm font-semibold text-slate-700">
                                        No journal entries found
                                    </h3>

                                    <p class="text-xs text-slate-500 mt-1">
                                        Create your first journal entry to get started.
                                    </p>

                                    @can('accounting.journals.create')
                                        <a href="{{ route('accounting.journals.create') }}"
                                           class="mt-4 inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-sm font-semibold"
                                           style="background:#1034A6;">
                                            <i data-lucide="plus" class="w-4 h-4"></i>
                                            Create Journal Entry
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($journals->hasPages())
            <div class="px-5 py-4 border-t border-slate-200">
                {{ $journals->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
