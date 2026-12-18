@extends('layouts.app')

@section('title', 'POS Register Details')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-800">
                    {{ $register->name }}
                </h1>

                @if ($register->is_active)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                        Active
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                        Inactive
                    </span>
                @endif
            </div>

            <p class="mt-1 text-sm text-slate-500">
                POS Register Details and Operating Session History
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('pos.registers.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Registers
            </a>

            @can('pos.registers.update')
                <a href="{{ route('pos.registers.edit', $register) }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                    <i data-lucide="pencil" class="h-4 w-4"></i>
                    Edit Register
                </a>
            @endcan
        </div>
    </div>

    {{-- Flash Messages --}}
    @if (session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4">
            <div class="flex items-start gap-3">
                <i data-lucide="alert-circle" class="mt-0.5 h-5 w-5 text-red-600"></i>
                <div>
                    <h3 class="text-sm font-semibold text-red-800">
                        Please correct the following errors:
                    </h3>
                    <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-700">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    @php
        $currentSession = $register->openSession;
        $isSessionOperator = $currentSession
            && (int) $currentSession->opened_by === (int) auth()->id();
    @endphp

    {{-- Register Summary --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Register Code</p>
                <i data-lucide="barcode" class="h-5 w-5 text-slate-400"></i>
            </div>
            <p class="mt-3 text-xl font-bold text-slate-800">
                {{ $register->code }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Unique terminal identifier</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Sessions</p>
                <i data-lucide="history" class="h-5 w-5 text-slate-400"></i>
            </div>
            <p class="mt-3 text-xl font-bold text-slate-800">
                {{ number_format($register->sessions_count ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Recorded operating sessions</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Session Status</p>
                <i data-lucide="monitor" class="h-5 w-5 text-slate-400"></i>
            </div>

            @if ($currentSession)
                <p class="mt-3 text-xl font-bold text-green-700">Open</p>
                <p class="mt-1 text-xs text-slate-500">Operating session in progress</p>
            @else
                <p class="mt-3 text-xl font-bold text-slate-700">Closed</p>
                <p class="mt-1 text-xs text-slate-500">No active session</p>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Created On</p>
                <i data-lucide="calendar-days" class="h-5 w-5 text-slate-400"></i>
            </div>
            <p class="mt-3 text-xl font-bold text-slate-800">
                {{ $register->created_at?->format('d M Y') ?? '—' }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Register creation date</p>
        </div>

    </div>

    {{-- Current Operating Session --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col gap-3 border-b border-slate-200 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-800">
                    Current Operating Session
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Live session information and cash position for this register.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($currentSession)
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                        Session Open
                    </span>
                @elseif ($register->is_active)
                    @can('pos.sessions.open')
                        <a href="{{ route('pos.registers.sessions.create', $register) }}"
                           class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                            <i data-lucide="play" class="h-4 w-4"></i>
                            Open Operating Session
                        </a>
                    @endcan
                @else
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                        Register Inactive
                    </span>
                @endif
            </div>
        </div>

        @if ($currentSession)
            @php
                $expectedCash = $currentSession->calculateExpectedCash();
            @endphp

            <div class="grid grid-cols-1 gap-6 p-6 sm:grid-cols-2 xl:grid-cols-3">

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">
                        Session Number
                    </p>
                    <p class="mt-2 text-sm font-semibold text-slate-800">
                        {{ $currentSession->session_number }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">
                        Operator
                    </p>
                    <p class="mt-2 text-sm font-semibold text-slate-800">
                        {{ $currentSession->opener?->name ?? 'Unknown' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">
                        Opened At
                    </p>
                    <p class="mt-2 text-sm font-semibold text-slate-800">
                        {{ $currentSession->opened_at?->format('d M Y, h:i A') ?? '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">
                        Opening Float
                    </p>
                    <p class="mt-2 text-sm font-semibold text-slate-800">
                        KSh {{ number_format((float) $currentSession->opening_float, 2) }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">
                        Cash In
                    </p>
                    <p class="mt-2 text-sm font-semibold text-green-700">
                        KSh {{ number_format((float) $currentSession->cash_in_total, 2) }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">
                        Cash Out
                    </p>
                    <p class="mt-2 text-sm font-semibold text-red-700">
                        KSh {{ number_format((float) $currentSession->cash_out_total, 2) }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">
                        Cash Sales
                    </p>
                    <p class="mt-2 text-sm font-semibold text-slate-800">
                        KSh {{ number_format((float) $currentSession->cash_sales_total, 2) }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">
                        Cash Refunds
                    </p>
                    <p class="mt-2 text-sm font-semibold text-red-700">
                        KSh {{ number_format((float) $currentSession->cash_refunds_total, 2) }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">
                        Expected Cash
                    </p>
                    <p class="mt-2 text-lg font-bold text-[#1034A6]">
                        KSh {{ number_format((float) $expectedCash, 2) }}
                    </p>
                </div>

                @if ($currentSession->opening_notes)
                    <div class="sm:col-span-2 xl:col-span-3">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">
                            Opening Notes
                        </p>
                        <p class="mt-2 whitespace-pre-line text-sm text-slate-700">
                            {{ $currentSession->opening_notes }}
                        </p>
                    </div>
                @endif

            </div>

            {{-- Session Actions --}}
            <div class="border-t border-slate-200 bg-slate-50 p-6">

                @if ($isSessionOperator)
                    <h3 class="text-sm font-semibold text-slate-800">
                        Session Operations
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Manage cash movements and close your operating session.
                    </p>

                    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">

                        {{-- Cash In --}}
                        @can('pos.cash-movements.create')
                            <form action="{{ route('pos.sessions.cash-movements.store', $currentSession) }}"
                                  method="POST"
                                  class="rounded-lg border border-slate-200 bg-white p-4">
                                @csrf

                                <input type="hidden" name="movement_type" value="cash_in">

                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-green-50 text-green-700">
                                        <i data-lucide="banknote" class="h-5 w-5"></i>
                                    </span>
                                    <div>
                                        <h4 class="text-sm font-semibold text-slate-800">Record Cash In</h4>
                                        <p class="text-xs text-slate-500">Additional physical cash added</p>
                                    </div>
                                </div>

                                <label for="cash_in_amount" class="mb-1.5 block text-xs font-semibold text-slate-600">
                                    Amount (KSh)
                                </label>
                                <input type="number"
                                       name="amount"
                                       id="cash_in_amount"
                                       min="0.01"
                                       max="999999999999.99"
                                       step="0.01"
                                       required
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-blue-100"
                                       placeholder="Enter amount">

                                <label for="cash_in_reference" class="mb-1.5 mt-3 block text-xs font-semibold text-slate-600">
                                    Reference (Optional)
                                </label>
                                <input type="text"
                                       name="reference"
                                       id="cash_in_reference"
                                       maxlength="100"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-blue-100"
                                       placeholder="Reference number">

                                <label for="cash_in_description" class="mb-1.5 mt-3 block text-xs font-semibold text-slate-600">
                                    Description
                                </label>
                                <input type="text"
                                       name="description"
                                       id="cash_in_description"
                                       maxlength="1000"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-blue-100"
                                       placeholder="Reason for adding cash">

                                <button type="submit"
                                        class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800">
                                    <i data-lucide="plus-circle" class="h-4 w-4"></i>
                                    Record Cash In
                                </button>
                            </form>

                            {{-- Cash Out --}}
                            <form action="{{ route('pos.sessions.cash-movements.store', $currentSession) }}"
                                  method="POST"
                                  class="rounded-lg border border-slate-200 bg-white p-4">
                                @csrf

                                <input type="hidden" name="movement_type" value="cash_out">

                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-red-50 text-red-700">
                                        <i data-lucide="wallet" class="h-5 w-5"></i>
                                    </span>
                                    <div>
                                        <h4 class="text-sm font-semibold text-slate-800">Record Cash Out</h4>
                                        <p class="text-xs text-slate-500">Cash removed from the register</p>
                                    </div>
                                </div>

                                <label for="cash_out_amount" class="mb-1.5 block text-xs font-semibold text-slate-600">
                                    Amount (KSh)
                                </label>
                                <input type="number"
                                       name="amount"
                                       id="cash_out_amount"
                                       min="0.01"
                                       max="999999999999.99"
                                       step="0.01"
                                       required
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-blue-100"
                                       placeholder="Enter amount">

                                <label for="cash_out_reference" class="mb-1.5 mt-3 block text-xs font-semibold text-slate-600">
                                    Reference (Optional)
                                </label>
                                <input type="text"
                                       name="reference"
                                       id="cash_out_reference"
                                       maxlength="100"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-blue-100"
                                       placeholder="Reference number">

                                <label for="cash_out_description" class="mb-1.5 mt-3 block text-xs font-semibold text-slate-600">
                                    Description
                                </label>
                                <input type="text"
                                       name="description"
                                       id="cash_out_description"
                                       maxlength="1000"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-blue-100"
                                       placeholder="Reason for removing cash">

                                <button type="submit"
                                        class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-red-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-800">
                                    <i data-lucide="minus-circle" class="h-4 w-4"></i>
                                    Record Cash Out
                                </button>
                            </form>
                        @endcan

                    </div>

                    @can('pos.sessions.close')
                        <div class="mt-5 flex flex-col gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm font-semibold text-slate-800">
                                    Finish Operating Session
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    Count the physical cash before closing and reconciling.
                                </p>
                            </div>

                            <a href="{{ route('pos.sessions.close.create', $currentSession) }}"
                               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                                <i data-lucide="lock" class="h-4 w-4"></i>
                                Close Operating Session
                            </a>
                        </div>
                    @endcan

                @else
                    <div class="flex items-start gap-3">
                        <i data-lucide="info" class="mt-0.5 h-5 w-5 text-amber-600"></i>
                        <div>
                            <p class="text-sm font-semibold text-slate-800">
                                Session operated by another user
                            </p>
                            <p class="mt-1 text-sm text-slate-500">
                                Only the operator who opened this session can currently manage its cash movements or close it.
                            </p>
                        </div>
                    </div>
                @endif

            </div>

        @else
            <div class="px-6 py-12 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                    <i data-lucide="monitor-off" class="h-6 w-6 text-slate-400"></i>
                </div>
                <h3 class="mt-4 text-sm font-semibold text-slate-800">
                    No active operating session
                </h3>
                <p class="mt-1 text-sm text-slate-500">
                    This register currently has no open session.
                </p>

                @if ($register->is_active)
                    @can('pos.sessions.open')
                        <a href="{{ route('pos.registers.sessions.create', $register) }}"
                           class="mt-5 inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                            <i data-lucide="play" class="h-4 w-4"></i>
                            Open Operating Session
                        </a>
                    @endcan
                @endif
            </div>
        @endif

    </div>

    {{-- Register Information --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 px-6 py-5">
            <h2 class="text-base font-semibold text-slate-800">
                Register Information
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Configuration and audit information.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-2">

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Register Name</p>
                <p class="mt-2 text-sm font-semibold text-slate-800">{{ $register->name }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Location</p>
                <p class="mt-2 text-sm font-semibold text-slate-800">
                    {{ $register->location ?: 'Not specified' }}
                </p>
            </div>

            <div class="md:col-span-2">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Description</p>
                <p class="mt-2 whitespace-pre-line text-sm text-slate-700">
                    {{ $register->description ?: 'No description provided.' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Created By</p>
                <p class="mt-2 text-sm font-semibold text-slate-800">
                    {{ $register->creator?->name ?? 'System' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Last Updated By</p>
                <p class="mt-2 text-sm font-semibold text-slate-800">
                    {{ $register->updater?->name ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Last Updated</p>
                <p class="mt-2 text-sm font-semibold text-slate-800">
                    {{ $register->updated_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>

        </div>
    </div>

    {{-- Operating Session History --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col gap-2 border-b border-slate-200 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-800">
                    Operating Session History
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Previous and current operating sessions recorded against this register.
                </p>
            </div>

            <span class="text-sm font-medium text-slate-500">
                {{ $sessions->total() }} sessions
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1150px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-4 font-semibold">Session</th>
                        <th class="px-6 py-4 font-semibold">Opened By</th>
                        <th class="px-6 py-4 font-semibold">Closed By</th>
                        <th class="px-6 py-4 font-semibold">Opened At</th>
                        <th class="px-6 py-4 font-semibold">Closed At</th>
                        <th class="px-6 py-4 text-right font-semibold">Opening Float</th>
                        <th class="px-6 py-4 text-right font-semibold">Expected Cash</th>
                        <th class="px-6 py-4 text-right font-semibold">Actual Cash</th>
                        <th class="px-6 py-4 text-right font-semibold">Variance</th>
                        <th class="px-6 py-4 font-semibold">Status</th>
                        <th class="px-6 py-4 text-center font-semibold">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse ($sessions as $session)
                        <tr class="transition hover:bg-slate-50">

                            <td class="px-6 py-4">
                                <span class="font-semibold text-slate-800">
                                    {{ $session->session_number }}
                                </span>
                            </td>

                            <td class="px-6 py-4 text-slate-700">
                                {{ $session->opener?->name ?? 'Unknown' }}
                            </td>

                            <td class="px-6 py-4 text-slate-700">
                                {{ $session->closer?->name ?? '—' }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-slate-600">
                                {{ $session->opened_at?->format('d M Y, h:i A') ?? '—' }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-slate-600">
                                {{ $session->closed_at?->format('d M Y, h:i A') ?? '—' }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right text-slate-700">
                                {{ number_format((float) $session->opening_float, 2) }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right font-medium text-slate-800">
                                {{ $session->expected_cash !== null ? number_format((float) $session->expected_cash, 2) : '—' }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right text-slate-700">
                                {{ $session->actual_cash !== null ? number_format((float) $session->actual_cash, 2) : '—' }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                @if ($session->cash_variance !== null)
                                    <span class="font-semibold {{ (float) $session->cash_variance < 0 ? 'text-red-700' : ((float) $session->cash_variance > 0 ? 'text-amber-700' : 'text-green-700') }}">
                                        {{ number_format((float) $session->cash_variance, 2) }}
                                    </span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            <td class="px-6 py-4">
                                @if ($session->status === 'open')
                                    <span class="inline-flex rounded-full bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-700">
                                        Open
                                    </span>
                                @elseif ($session->status === 'closed')
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                        Closed
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">
                                        {{ ucfirst($session->status) }}
                                    </span>
                                @endif
                            </td>

                            <td class="px-6 py-4 text-center">
                                @can('pos.sessions.view')
                                    <a href="{{ route('pos.sessions.show', $session) }}"
                                       class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-[#1034A6] hover:bg-blue-50 hover:text-[#1034A6]">
                                        <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                        View
                                    </a>
                                @endcan
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-6 py-12 text-center">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                                    <i data-lucide="history" class="h-6 w-6 text-slate-400"></i>
                                </div>
                                <h3 class="mt-3 text-sm font-semibold text-slate-800">
                                    No operating sessions recorded
                                </h3>
                                <p class="mt-1 text-sm text-slate-500">
                                    Session records will appear here once you start using this register.
                                </p>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        @if ($sessions->hasPages())
            <div class="border-t border-slate-200 px-6 py-4">
                {{ $sessions->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
