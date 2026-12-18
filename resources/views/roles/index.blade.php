@extends('layouts.app')

@section('title', 'Roles & Permissions')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Roles & Permissions
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage staff roles and control access to pharmacy system features.
            </p>
        </div>

        @can('roles.create')
            <a href="{{ route('roles.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="shield-plus" class="h-4 w-4"></i>
                Create New Role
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

        {{-- Total Roles --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">
                    Total Roles
                </p>
                <i data-lucide="shield-check" class="h-5 w-5 text-[#1034A6]"></i>
            </div>

            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalRoles) }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Configured access roles
            </p>
        </div>

        {{-- Total Permissions --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">
                    Available Permissions
                </p>
                <i data-lucide="key-round" class="h-5 w-5 text-[#738BA5]"></i>
            </div>

            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalPermissions) }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                System access permissions
            </p>
        </div>

        {{-- Assigned Staff --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">
                    Staff With Assigned Roles
                </p>
                <i data-lucide="users" class="h-5 w-5 text-green-600"></i>
            </div>

            <p class="mt-3 text-3xl font-bold text-green-700">
                {{ number_format($assignedUsers) }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Staff accounts with role assignments
            </p>
        </div>

    </div>

    {{-- Roles Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        {{-- Table Header --}}
        <div class="border-b border-slate-200 p-5">
            <div>
                <h2 class="text-base font-semibold text-slate-800">
                    Pharmacy System Roles
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    View roles, review their permissions and manage staff access.
                </p>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Role Name</th>
                        <th class="px-5 py-4 font-semibold">Permissions</th>
                        <th class="px-5 py-4 font-semibold">Assigned Staff</th>
                        <th class="px-5 py-4 font-semibold">Role Type</th>
                        <th class="px-5 py-4 text-center font-semibold">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($roles as $role)

                        @php
                            $roleDescriptions = [
                                'Administrator' => 'Full access to all pharmacy system modules.',
                                'Pharmacist' => 'Manages prescriptions, dispensing and pharmacy operations.',
                                'Pharmacy Technician' => 'Supports medicine handling and inventory operations.',
                                'Cashier' => 'Handles sales, payments and customer transactions.',
                                'Storekeeper' => 'Manages suppliers, purchases and stock operations.',
                                'Accountant' => 'Manages expenses and financial reporting.',
                            ];

                            $description = $roleDescriptions[$role->name]
                                ?? 'Custom pharmacy system access role.';
                        @endphp

                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            {{-- Role Name --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">

                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl
                                        {{ $role->name === 'Administrator'
                                            ? 'bg-blue-100 text-[#1034A6]'
                                            : 'bg-slate-100 text-[#738BA5]' }}">
                                        <i data-lucide="{{ $role->name === 'Administrator' ? 'shield-check' : 'shield' }}"
                                           class="h-5 w-5"></i>
                                    </div>

                                    <div>
                                        <p class="font-semibold text-slate-800">
                                            {{ $role->name }}
                                        </p>

                                        <p class="mt-0.5 max-w-xs text-xs text-slate-400">
                                            {{ $description }}
                                        </p>
                                    </div>

                                </div>
                            </td>

                            {{-- Permission Count --}}
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1.5 text-xs font-semibold text-[#1034A6]">
                                    <i data-lucide="key-round" class="h-3.5 w-3.5"></i>
                                    {{ number_format($role->permissions_count) }}
                                    {{ $role->permissions_count === 1 ? 'Permission' : 'Permissions' }}
                                </span>
                            </td>

                            {{-- Assigned Staff --}}
                            <td class="px-5 py-4">
                                <span class="font-semibold text-slate-700">
                                    {{ number_format($role->users_count) }}
                                </span>

                                <span class="ml-1 text-xs text-slate-400">
                                    {{ $role->users_count === 1 ? 'Staff member' : 'Staff members' }}
                                </span>
                            </td>

                            {{-- Role Type --}}
                            <td class="px-5 py-4">
                                @if($role->name === 'Administrator')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-[#1034A6]">
                                        <i data-lucide="lock" class="h-3 w-3"></i>
                                        Protected Role
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                        Standard Role
                                    </span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-center gap-2">

                                    {{-- Edit Role --}}
                                    @can('roles.update')
                                        <a href="{{ route('roles.edit', $role) }}"
                                           class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-[#1034A6]/30 bg-blue-50 px-3 py-2 text-xs font-semibold !text-[#1034A6] transition-colors duration-200 hover:border-[#1034A6] hover:bg-[#1034A6] hover:!text-white focus:border-[#1034A6] focus:bg-[#1034A6] focus:!text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6]/30 focus:ring-offset-1 active:bg-[#0b2785] active:!text-white">
                                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                            Edit
                                        </a>
                                    @endcan

                                    {{-- Delete Role --}}
                                    @can('roles.delete')
                                        @if($role->name !== 'Administrator')
                                            <form method="POST"
                                                  action="{{ route('roles.destroy', $role) }}"
                                                  onsubmit="return confirm('Are you sure you want to delete the {{ addslashes($role->name) }} role? This action cannot be undone.')">

                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                        class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold !text-red-700 transition-colors duration-200 hover:border-red-600 hover:bg-red-600 hover:!text-white focus:border-red-600 focus:bg-red-600 focus:!text-white focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:ring-offset-1 active:border-red-700 active:bg-red-700 active:!text-white">
                                                    <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                                    Delete
                                                </button>

                                            </form>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-400"
                                                  title="The Administrator role is protected">
                                                <i data-lucide="lock" class="h-3.5 w-3.5"></i>
                                                Protected
                                            </span>
                                        @endif
                                    @endcan

                                    @if(!auth()->user()->can('roles.update') && !auth()->user()->can('roles.delete'))
                                        <span class="text-xs text-slate-400">
                                            No actions available
                                        </span>
                                    @endif

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="5" class="px-5 py-14 text-center">
                                <div class="flex flex-col items-center">
                                    <i data-lucide="shield" class="mb-3 h-10 w-10 text-slate-300"></i>

                                    <p class="font-semibold text-slate-700">
                                        No roles found
                                    </p>

                                    <p class="mt-1 text-sm text-slate-400">
                                        Create a role to begin managing pharmacy staff access.
                                    </p>

                                    @can('roles.create')
                                        <a href="{{ route('roles.create') }}"
                                           class="mt-4 inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785] hover:text-white">
                                            <i data-lucide="plus" class="h-4 w-4"></i>
                                            Create First Role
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
        @if($roles->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $roles->links() }}
            </div>
        @endif

        {{-- Table Footer --}}
        <div class="border-t border-slate-100 px-5 py-3 text-xs text-slate-400">
            Showing {{ $roles->firstItem() ?? 0 }}–{{ $roles->lastItem() ?? 0 }}
            of {{ number_format($roles->total()) }} roles
        </div>

    </div>

</div>
@endsection
