@extends('layouts.app')

@section('title', 'Operating Sessions')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Operating Sessions</h1>
            <p class="mt-1 text-sm text-slate-500">
                Monitor POS sessions, operating activity and cash reconciliation.
            </p>
        </div>

        <a href="{{ route('pos.registers.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
            <i data-lucide="monitor" class="h-4 w-4"></i>
            View Registers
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

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Sessions</p>
                <i data-lucide="layers" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ number_format($totalSessions) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">All recorded operating sessions</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Open Sessions</p>
                <i data-lucide="activity" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-green-700">
                {{ number_format($openSessions) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Currently operating</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Closed Sessions</p>
                <i data-lucide="check-circle" class="h-5 w-5 text-slate-500"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ number_format($closedSessions) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Completed sessions</p>
        </div>

    </div>

    {{-- Filters --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">

        <form method="GET" action="{{ route('pos.sessions.index') }}"
              class="grid grid-cols-1 gap-4 md:grid-cols-3">

            <div class="md:col-span-2">
                <label for="search" class="mb-2 block text-sm font-semibold text-slate-700">
                    Search Sessions
                </label>

                <div class="relative">
                    <i data-lucide="search"
                       class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>

                    <input
                        type="text"
                        name="search"
                        id="search"
                        value="{{ request('search') }}"
                        placeholder="Search session number, register or operator..."
                        class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-800 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-blue-100"
                    >
                </div>
            </div>

            <div>
                <label for="status" class="mb-2 block text-sm font-semibold text-slate-700">
                    Session Status
                </label>

                <select
                    name="status"
                    id="status"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-blue-100">

                    <option value="">All Sessions</option>
                    <option value="open" @selected(request('status') === 'open')>
                        Open
                    </option>
                    <option value="closed" @selected(request('status') === 'closed')>
                        Closed
                    </option>

                </select>
            </div>

            <div class="flex flex-wrap gap-2 md:col-span-3">
                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    Apply Filters
                </button>

                <a href="{{ route('pos.sessions.index') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    Reset
                </a>
            </div>

        </form>
    </div>

    {{-- Sessions Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col gap-2 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-800">Session Records</h2>
                <p class="mt-1 text-sm text-slate-500">
                    View and monitor recorded POS operating sessions.
                </p>
            </div>

            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                {{ $sessions->total() }} Records
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1050px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Session Number</th>
                        <th class="px-5 py-3 font-semibold">Register</th>
                        <th class="px-5 py-3 font-semibold">Operator</th>
                        <th class="px-5 py-3 font-semibold">Opened At</th>
                        <th class="px-5 py-3 text-right font-semibold">Opening Float</th>
                        <th class="px-5 py-3 text-right font-semibold">Expected Cash</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 text-center font-semibold">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($sessions as $session)
                        <tr class="transition hover:bg-slate-50">

                            <td class="px-5 py-4">
                                <span class="font-semibold text-slate-800">
                                    {{ $session->session_number }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-800">
                                    {{ $session->register?->name ?? 'Unknown Register' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $session->register?->code ?? '—' }}
                                </p>
                            </td>

                            <td class="px-5 py-4 text-slate-700">
                                {{ $session->opener?->name ?? 'Unknown User' }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $session->opened_at?->format('d M Y, h:i A') ?? '—' }}
                            </td>

                            <td class="px-5 py-4 text-right font-medium text-slate-800">
                                KSh {{ number_format((float) $session->opening_float, 2) }}
                            </td>

                            <td class="px-5 py-4 text-right font-semibold text-slate-800">
                                KSh {{ number_format((float) ($session->expected_cash ?? $session->calculateExpectedCash()), 2) }}
                            </td>

                            <td class="px-5 py-4">
                                @if($session->status === 'open')
                                    <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700">
                                        Open
                                    </span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                        Closed
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-center">
                                <a href="{{ route('pos.sessions.show', $session) }}"
                                   class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-[#1034A6] transition hover:border-[#1034A6] hover:bg-blue-50">
                                    <i data-lucide="eye" class="h-4 w-4"></i>
                                    View
                                </a>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-14 text-center">
                                <div class="flex flex-col items-center">
                                    <i data-lucide="layers" class="mb-3 h-9 w-9 text-slate-300"></i>

                                    <p class="text-sm font-semibold text-slate-700">
                                        No operating sessions found
                                    </p>

                                    <p class="mt-1 text-xs text-slate-500">
                                        Open a register session to start recording POS activity.
                                    </p>

                                    <a href="{{ route('pos.registers.index') }}"
                                       class="mt-4 inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                                        <i data-lucide="monitor" class="h-4 w-4"></i>
                                        View Registers
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($sessions->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $sessions->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
