@extends('layouts.app')

@section('title', 'POS Registers')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">POS Registers</h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage pharmacy checkout terminals, register availability and operating sessions.
            </p>
        </div>

        @can('pos.registers.create')
            <a href="{{ route('pos.registers.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Add POS Register
            </a>
        @endcan
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="flex items-start gap-3 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">
            <i data-lucide="check-circle" class="mt-0.5 h-5 w-5 shrink-0"></i>
            <p>{{ session('success') }}</p>
        </div>
    @endif

    @if(session('error'))
        <div class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <i data-lucide="alert-circle" class="mt-0.5 h-5 w-5 shrink-0"></i>
            <p>{{ session('error') }}</p>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <div class="flex items-center gap-2 font-semibold">
                <i data-lucide="alert-circle" class="h-5 w-5"></i>
                Please correct the following errors.
            </div>
            <ul class="mt-2 list-disc space-y-1 pl-7">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Registers</p>
                <div class="rounded-lg bg-blue-50 p-2">
                    <i data-lucide="monitor" class="h-5 w-5 text-[#1034A6]"></i>
                </div>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalRegisters) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">All configured checkout terminals</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Active Registers</p>
                <div class="rounded-lg bg-green-50 p-2">
                    <i data-lucide="check-circle" class="h-5 w-5 text-green-600"></i>
                </div>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($activeRegisters) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Available for POS operations</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Inactive Registers</p>
                <div class="rounded-lg bg-slate-100 p-2">
                    <i data-lucide="monitor-off" class="h-5 w-5 text-slate-500"></i>
                </div>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($inactiveRegisters) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Currently unavailable terminals</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Open Sessions</p>
                <div class="rounded-lg bg-amber-50 p-2">
                    <i data-lucide="activity" class="h-5 w-5 text-amber-600"></i>
                </div>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($openRegisters) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Registers currently in use</p>
        </div>

    </div>

    {{-- Register Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Register Directory</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        View and manage all pharmacy POS terminals.
                    </p>
                </div>

                <form method="GET"
                      action="{{ route('pos.registers.index') }}"
                      class="flex flex-col gap-2 sm:flex-row">

                    <div class="relative">
                        <i data-lucide="search"
                           class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>

                        <input type="text"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="Search registers..."
                               class="w-full rounded-lg border border-slate-300 py-2.5 pl-9 pr-3 text-sm text-slate-700 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10 sm:w-64">
                    </div>

                    <select name="status"
                            class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">
                        <option value="">All statuses</option>
                        <option value="active" @selected(request('status') === 'active')>
                            Active
                        </option>
                        <option value="inactive" @selected(request('status') === 'inactive')>
                            Inactive
                        </option>
                    </select>

                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        <i data-lucide="filter" class="h-4 w-4"></i>
                        Filter
                    </button>

                    @if(request()->filled('search') || request()->filled('status'))
                        <a href="{{ route('pos.registers.index') }}"
                           class="inline-flex items-center justify-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-500 transition hover:bg-slate-100 hover:text-slate-700">
                            Clear
                        </a>
                    @endif
                </form>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Register</th>
                        <th class="px-5 py-4 font-semibold">Location</th>
                        <th class="px-5 py-4 font-semibold">Session Status</th>
                        <th class="px-5 py-4 font-semibold">Sessions</th>
                        <th class="px-5 py-4 font-semibold">Register Status</th>
                        <th class="px-5 py-4 text-center font-semibold">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($registers as $register)
                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            {{-- Register Details --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-50">
                                        <i data-lucide="monitor" class="h-5 w-5 text-[#1034A6]"></i>
                                    </div>

                                    <div>
                                        <a href="{{ route('pos.registers.show', $register) }}"
                                           class="font-semibold text-slate-800 transition hover:text-[#1034A6]">
                                            {{ $register->name }}
                                        </a>

                                        <p class="mt-1 text-xs font-medium text-slate-500">
                                            {{ $register->code }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            {{-- Location --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2 text-slate-600">
                                    <i data-lucide="map-pin" class="h-4 w-4 text-slate-400"></i>
                                    {{ $register->location ?: 'Not specified' }}
                                </div>
                            </td>

                            {{-- Session Status --}}
                            <td class="px-5 py-4">
                                @if($register->openSession)
                                    <div class="space-y-1">
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                            Session Open
                                        </span>

                                        <p class="text-xs text-slate-600">
                                            Operator: {{ $register->openSession->opener?->name ?? 'Unknown' }}
                                        </p>

                                        <p class="text-xs text-slate-400">
                                            {{ $register->openSession->opened_at?->format('d M Y, h:i A') }}
                                        </p>
                                    </div>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                        No Open Session
                                    </span>
                                @endif
                            </td>

                            {{-- Session Count --}}
                            <td class="px-5 py-4">
                                <span class="font-semibold tabular-nums text-slate-700">
                                    {{ number_format($register->sessions_count) }}
                                </span>
                                <p class="mt-1 text-xs text-slate-400">Recorded sessions</p>
                            </td>

                            {{-- Register Status --}}
                            <td class="px-5 py-4">
                                @if($register->is_active)
                                    <span class="inline-flex items-center rounded-full bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-700">
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="px-5 py-4">
                                <div class="flex min-w-max items-center justify-center gap-2">

                                    @can('pos.registers.view')
                                        <a href="{{ route('pos.registers.show', $register) }}"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-[#1034A6] transition hover:border-blue-300 hover:bg-blue-100"
                                           title="View register details">
                                            <i data-lucide="eye" class="h-4 w-4"></i>
                                            View
                                        </a>
                                    @endcan

                                    @can('pos.registers.update')
                                        <a href="{{ route('pos.registers.edit', $register) }}"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-100"
                                           title="Edit register">
                                            <i data-lucide="pencil" class="h-4 w-4"></i>
                                            Edit
                                        </a>

                                        <form method="POST"
                                              action="{{ route('pos.registers.toggle-status', $register) }}"
                                              onsubmit="return confirm('Are you sure you want to {{ $register->is_active ? 'deactivate' : 'activate' }} this POS register?');">
                                            @csrf

                                            <button type="submit"
                                                    @disabled($register->is_active && $register->openSession)
                                                    class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-2 text-xs font-semibold transition
                                                    {{ $register->is_active
                                                        ? 'border-red-200 bg-red-50 text-red-700 hover:border-red-300 hover:bg-red-100'
                                                        : 'border-green-200 bg-green-50 text-green-700 hover:border-green-300 hover:bg-green-100' }}
                                                    disabled:cursor-not-allowed disabled:opacity-40"
                                                    title="{{ $register->is_active ? 'Deactivate register' : 'Activate register' }}">
                                                <i data-lucide="{{ $register->is_active ? 'power' : 'power-off' }}"
                                                   class="h-4 w-4"></i>
                                                {{ $register->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    @endcan

                                    @if(!auth()->user()->can('pos.registers.view') && !auth()->user()->can('pos.registers.update'))
                                        <span class="text-xs text-slate-400">No actions available</span>
                                    @endif

                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-16 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-slate-100">
                                    <i data-lucide="monitor" class="h-7 w-7 text-slate-400"></i>
                                </div>

                                <h3 class="mt-4 text-sm font-semibold text-slate-800">
                                    No POS registers found
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    @if(request()->filled('search') || request()->filled('status'))
                                        Try changing your search or filter criteria.
                                    @else
                                        Create your first POS register to begin setting up the checkout terminal.
                                    @endif
                                </p>

                                @can('pos.registers.create')
                                    @if(!request()->filled('search') && !request()->filled('status'))
                                        <a href="{{ route('pos.registers.create') }}"
                                           class="mt-5 inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                                            <i data-lucide="plus" class="h-4 w-4"></i>
                                            Add POS Register
                                        </a>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($registers->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $registers->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
