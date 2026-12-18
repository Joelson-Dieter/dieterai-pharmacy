@extends('layouts.app')

@section('title', 'Create Financial Year')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-800">
                Create Financial Year
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Configure a financial year and automatically generate its 12 monthly accounting periods.
            </p>
        </div>

        <a href="{{ route('accounting-periods.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M15 19l-7-7 7-7"/>
            </svg>
            Back to Financial Periods
        </a>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4">
            <div class="flex items-start gap-3">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 9v4m0 4h.01M5 19h14a2 2 0 0 0 1.7-3L13.7 4a2 2 0 0 0-3.4 0l-7 12a2 2 0 0 0 1.7 3z"/>
                </svg>
                <div>
                    <p class="font-semibold text-red-800">Please correct the following errors:</p>
                    <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-700">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('accounting-periods.store') }}" class="space-y-6">
        @csrf

        {{-- Financial Year Details --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 bg-slate-50 px-5 py-4">
                <h2 class="font-bold text-slate-800">Financial Year Details</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Enter the identification and reporting dates for this financial year.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">

                {{-- Financial Year Name --}}
                <div>
                    <label for="name" class="mb-1.5 block text-sm font-semibold text-slate-700">
                        Financial Year Name <span class="text-red-500">*</span>
                    </label>

                    <input type="text"
                           id="name"
                           name="name"
                           value="{{ old('name') }}"
                           required
                           maxlength="255"
                           placeholder="e.g. Financial Year 2027"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">

                    <p class="mt-1 text-xs text-slate-500">
                        A descriptive name for the financial year.
                    </p>

                    @error('name')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Financial Year Code --}}
                <div>
                    <label for="code" class="mb-1.5 block text-sm font-semibold text-slate-700">
                        Financial Year Code <span class="text-red-500">*</span>
                    </label>

                    <input type="text"
                           id="code"
                           name="code"
                           value="{{ old('code') }}"
                           required
                           maxlength="255"
                           placeholder="e.g. FY2027"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">

                    <p class="mt-1 text-xs text-slate-500">
                        A unique reference code for this financial year.
                    </p>

                    @error('code')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Start Date --}}
                <div>
                    <label for="start_date" class="mb-1.5 block text-sm font-semibold text-slate-700">
                        Financial Year Start Date <span class="text-red-500">*</span>
                    </label>

                    <input type="date"
                           id="start_date"
                           name="start_date"
                           value="{{ old('start_date') }}"
                           required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">

                    @error('start_date')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- End Date --}}
                <div>
                    <label for="end_date" class="mb-1.5 block text-sm font-semibold text-slate-700">
                        Financial Year End Date <span class="text-red-500">*</span>
                    </label>

                    <input type="date"
                           id="end_date"
                           name="end_date"
                           value="{{ old('end_date') }}"
                           required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">

                    @error('end_date')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Notes --}}
                <div class="md:col-span-2">
                    <label for="notes" class="mb-1.5 block text-sm font-semibold text-slate-700">
                        Notes
                    </label>

                    <textarea id="notes"
                              name="notes"
                              rows="3"
                              placeholder="Optional notes about this financial year..."
                              class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">{{ old('notes') }}</textarea>

                    @error('notes')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        {{-- Financial Year Settings --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 bg-slate-50 px-5 py-4">
                <h2 class="font-bold text-slate-800">Financial Year Settings</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Choose whether this financial year should become the current accounting year.
                </p>
            </div>

            <div class="p-5">
                <label class="flex cursor-pointer items-start gap-3">
                    <input type="checkbox"
                           name="is_current"
                           value="1"
                           @checked(old('is_current'))
                           class="mt-1 h-4 w-4 rounded border-slate-300 text-[#1034A6] focus:ring-[#1034A6]">

                    <span>
                        <span class="block text-sm font-semibold text-slate-800">
                            Set as Current Financial Year
                        </span>
                        <span class="mt-1 block text-sm leading-relaxed text-slate-500">
                            This financial year will become the current year used for accounting operations. Any previously selected current financial year will no longer be marked as current.
                        </span>
                    </span>
                </label>
            </div>
        </div>

        {{-- Period Generation Information --}}
        <div class="rounded-xl border border-blue-200 bg-blue-50/60 p-5">
            <div class="flex items-start gap-3">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-blue-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>
                </svg>

                <div>
                    <h3 class="text-sm font-bold text-blue-900">
                        Automatic Monthly Period Generation
                    </h3>

                    <p class="mt-1 text-sm leading-relaxed text-blue-800">
                        Saving this financial year will automatically create 12 monthly accounting periods covering the selected financial year.
                    </p>

                    <ul class="mt-3 list-inside list-disc space-y-1 text-sm text-blue-800">
                        <li>Each month will have its own start and end dates.</li>
                        <li>All newly generated periods will initially be open.</li>
                        <li>Periods can subsequently be closed, reopened or locked.</li>
                        <li>Overlapping financial years are not permitted.</li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- Form Actions --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
            <a href="{{ route('accounting-periods.index') }}"
               class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#0B277E]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 5v14m7-7H5"/>
                </svg>
                Create Financial Year
            </button>
        </div>

    </form>

</div>
@endsection
