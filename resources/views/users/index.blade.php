@extends('layouts.app')

@section('title', 'User Management')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">User Management</h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage pharmacy staff accounts, roles and access status.
            </p>
        </div>

        {{-- Add Staff Member --}}
        <a href="{{ route('users.create') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-[#1034A6] bg-[#1034A6] px-5 py-3 text-sm font-bold !text-white shadow-sm transition-all duration-200 hover:border-[#0b2785] hover:bg-[#0b2785] hover:!text-white focus:border-[#0b2785] focus:bg-[#0b2785] focus:!text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6]/40 focus:ring-offset-2 active:bg-[#091f70] active:!text-white">
            <i data-lucide="user-plus" class="h-4 w-4 !text-white"></i>
            <span class="!text-white">Add Staff Member</span>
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

    {{-- Statistics --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

        {{-- Total Staff --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Staff</p>
                <i data-lucide="users" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalUsers) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Registered accounts</p>
        </div>

        {{-- Active Accounts --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Active Accounts</p>
                <i data-lucide="user-check" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-green-700">
                {{ number_format($activeUsers) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Currently active</p>
        </div>

        {{-- Inactive Accounts --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Inactive Accounts</p>
                <i data-lucide="user-x" class="h-5 w-5 text-red-500"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-red-600">
                {{ number_format($inactiveUsers) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Deactivated accounts</p>
        </div>

    </div>

    {{-- Staff Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        {{-- Table Header and Filters --}}
        <div class="border-b border-slate-200 p-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">

                <div>
                    <h2 class="text-base font-semibold text-slate-800">Pharmacy Staff</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        View and manage registered staff accounts.
                    </p>
                </div>

                {{-- Search and Filters --}}
                <form method="GET"
                      action="{{ route('users.index') }}"
                      class="flex flex-col gap-2 sm:flex-row">

                    <div class="relative">
                        <i data-lucide="search"
                           class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>

                        <input type="text"
                               name="search"
                               value="{{ $search }}"
                               placeholder="Search name or email..."
                               class="w-full rounded-lg border border-slate-300 py-2.5 pl-9 pr-3 text-sm focus:border-[#1034A6] focus:ring-[#1034A6] sm:w-64">
                    </div>

                    <select name="status"
                            class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:ring-[#1034A6]">
                        <option value="">All Statuses</option>
                        <option value="active" @selected(request('status') === 'active')>
                            Active
                        </option>
                        <option value="inactive" @selected(request('status') === 'inactive')>
                            Inactive
                        </option>
                    </select>

                    {{-- Filter Button --}}
                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-[#1034A6] bg-[#1034A6] px-4 py-2.5 text-sm font-semibold !text-white transition-colors duration-200 hover:border-[#0b2785] hover:bg-[#0b2785] hover:!text-white focus:bg-[#0b2785] focus:!text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6]/30 focus:ring-offset-1 active:bg-[#091f70] active:!text-white">
                        <i data-lucide="filter" class="h-4 w-4 !text-white"></i>
                        <span class="!text-white">Filter</span>
                    </button>

                    {{-- Clear Filters --}}
                    @if(request()->hasAny(['search', 'status']))
                        <a href="{{ route('users.index') }}"
                           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold !text-slate-700 transition-colors duration-200 hover:border-slate-400 hover:bg-slate-100 hover:!text-slate-900 focus:bg-slate-100 focus:!text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-300 focus:ring-offset-1">
                            <i data-lucide="x-circle" class="h-4 w-4 !text-slate-600"></i>
                            <span class="!text-slate-700">Clear</span>
                        </a>
                    @endif

                </form>
            </div>
        </div>

        {{-- Staff Table --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1000px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Staff Member</th>
                        <th class="px-5 py-4 font-semibold">Email Address</th>
                        <th class="px-5 py-4 font-semibold">Role</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        <th class="px-5 py-4 font-semibold">Date Registered</th>
                        <th class="px-5 py-4 text-center font-semibold">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($users as $user)

                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            {{-- Staff Member --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-50 text-sm font-bold text-[#1034A6]">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </div>

                                    <div>
                                        <p class="font-semibold text-slate-800">
                                            {{ $user->name }}
                                        </p>

                                        @if($user->id === auth()->id())
                                            <span class="text-xs font-medium text-[#1034A6]">
                                                Currently signed in
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            {{-- Email --}}
                            <td class="px-5 py-4 text-slate-600">
                                {{ $user->email }}
                            </td>

                            {{-- Role --}}
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-1">
                                    @forelse($user->getRoleNames() as $role)
                                        <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-[#1034A6]">
                                            {{ $role }}
                                        </span>
                                    @empty
                                        <span class="text-xs text-slate-400">
                                            No role assigned
                                        </span>
                                    @endforelse
                                </div>
                            </td>

                            {{-- Status --}}
                            <td class="px-5 py-4">
                                @if($user->is_active)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            {{-- Registration Date --}}
                            <td class="px-5 py-4 text-slate-500">
                                {{ $user->created_at?->format('d M Y') ?? '—' }}
                            </td>

                            {{-- Actions --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-center gap-2">

                                    {{-- Edit Action --}}
                                    <a href="{{ route('users.edit', $user) }}"
                                       class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-[#1034A6]/30 bg-blue-50 px-3 py-2 text-xs font-semibold !text-[#1034A6] transition-all duration-200 hover:border-[#1034A6] hover:bg-[#1034A6] hover:!text-white focus:border-[#1034A6] focus:bg-[#1034A6] focus:!text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6]/30 focus:ring-offset-1 active:bg-[#0b2785] active:!text-white">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5 !text-current"></i>
                                        <span class="!text-current">Edit</span>
                                    </a>

                                    {{-- Activate / Deactivate --}}
                                    <form method="POST"
                                          action="{{ route('users.toggle-status', $user) }}"
                                          onsubmit="return confirm('Are you sure you want to {{ $user->is_active ? 'deactivate' : 'activate' }} {{ addslashes($user->name) }}?')">

                                        @csrf
                                        @method('PATCH')

                                        <button type="submit"
                                                @disabled($user->id === auth()->id())
                                                class="inline-flex items-center justify-center gap-1.5 rounded-lg border px-3 py-2 text-xs font-semibold transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-1
                                                {{ $user->is_active
                                                    ? 'border-red-200 bg-red-50 !text-red-700 hover:border-red-600 hover:bg-red-600 hover:!text-white focus:border-red-600 focus:bg-red-600 focus:!text-white focus:ring-red-500/30 active:bg-red-700 active:!text-white'
                                                    : 'border-green-200 bg-green-50 !text-green-700 hover:border-green-600 hover:bg-green-600 hover:!text-white focus:border-green-600 focus:bg-green-600 focus:!text-white focus:ring-green-500/30 active:bg-green-700 active:!text-white'
                                                }}
                                                disabled:cursor-not-allowed disabled:opacity-40">

                                            @if($user->is_active)
                                                <i data-lucide="user-x" class="h-3.5 w-3.5 !text-current"></i>
                                                <span class="!text-current">Deactivate</span>
                                            @else
                                                <i data-lucide="user-check" class="h-3.5 w-3.5 !text-current"></i>
                                                <span class="!text-current">Activate</span>
                                            @endif

                                        </button>
                                    </form>

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="px-5 py-14 text-center">
                                <div class="flex flex-col items-center">
                                    <i data-lucide="users" class="mb-3 h-10 w-10 text-slate-300"></i>

                                    <p class="font-semibold text-slate-700">
                                        No staff members found
                                    </p>

                                    <p class="mt-1 text-sm text-slate-400">
                                        Try adjusting your search or filters.
                                    </p>
                                </div>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>
        </div>

        {{-- Pagination --}}
        @if($users->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $users->links() }}
            </div>
        @endif

        {{-- Table Footer --}}
        <div class="border-t border-slate-100 px-5 py-3 text-xs text-slate-400">
            Showing {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }}
            of {{ number_format($users->total()) }} staff accounts
        </div>

    </div>

</div>
@endsection
