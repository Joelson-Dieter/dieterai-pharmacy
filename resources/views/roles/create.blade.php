@extends('layouts.app')

@section('title', 'Create Role')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Create New Role</h1>
            <p class="mt-1 text-sm text-slate-500">
                Create a pharmacy staff role and configure its system permissions.
            </p>
        </div>

        <a href="{{ route('roles.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Roles
        </a>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <p class="mb-1 font-semibold">Please correct the following errors:</p>
            <ul class="list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('roles.store') }}" id="roleForm">
        @csrf

        {{-- Role Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 px-5 py-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-[#1034A6]">
                        <i data-lucide="shield-plus" class="h-5 w-5"></i>
                    </div>

                    <div>
                        <h2 class="text-base font-semibold text-slate-800">
                            Role Information
                        </h2>
                        <p class="text-sm text-slate-500">
                            Define the name of the new staff role.
                        </p>
                    </div>
                </div>
            </div>

            <div class="p-5">
                <div class="max-w-xl">
                    <label for="name" class="mb-2 block text-sm font-semibold text-slate-700">
                        Role Name <span class="text-red-500">*</span>
                    </label>

                    <input type="text"
                           name="name"
                           id="name"
                           value="{{ old('name') }}"
                           required
                           maxlength="100"
                           placeholder="e.g. Senior Pharmacist"
                           class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm text-slate-800 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10">

                    <p class="mt-2 text-xs text-slate-400">
                        Use a clear role name that describes the staff member's responsibilities.
                    </p>

                    @error('name')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

        </div>

        {{-- Permissions --}}
        <div class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">

                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-[#1034A6]">
                            <i data-lucide="key-round" class="h-5 w-5"></i>
                        </div>

                        <div>
                            <h2 class="text-base font-semibold text-slate-800">
                                Role Permissions
                            </h2>
                            <p class="text-sm text-slate-500">
                                Select the modules and actions this role can access.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                                id="selectAllPermissions"
                                class="rounded-lg bg-[#1034A6] px-3 py-2 text-xs font-semibold text-white transition hover:bg-[#0b2785]">
                            Select All
                        </button>

                        <button type="button"
                                id="clearAllPermissions"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                            Clear All
                        </button>
                    </div>

                </div>

                {{-- Permission Summary --}}
                <div class="mt-5 flex flex-col gap-2 rounded-lg bg-blue-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-2 text-sm font-medium text-[#1034A6]">
                        <i data-lucide="shield-check" class="h-4 w-4"></i>
                        Selected Permissions
                    </div>

                    <div class="text-sm font-bold text-[#1034A6]">
                        <span id="selectedPermissionCount">0</span>
                        selected
                    </div>
                </div>
            </div>

            {{-- Permission Groups --}}
            <div class="space-y-4 p-5">

                @forelse($permissions as $group => $groupPermissions)

                    @php
                        $groupId = 'permission_group_' . $loop->index;
                    @endphp

                    <div class="overflow-hidden rounded-xl border border-slate-200"
                         data-permission-group>

                        {{-- Group Header --}}
                        <div class="flex flex-col gap-3 bg-slate-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">

                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-white text-[#1034A6] shadow-sm">
                                    <i data-lucide="folder" class="h-4 w-4"></i>
                                </div>

                                <div>
                                    <h3 class="text-sm font-bold text-slate-800">
                                        {{ $group }}
                                    </h3>

                                    <p class="text-xs text-slate-400">
                                        {{ $groupPermissions->count() }}
                                        {{ $groupPermissions->count() === 1 ? 'permission' : 'permissions' }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <span class="text-xs font-medium text-slate-500">
                                    <span class="group-selected-count">0</span>
                                    / {{ $groupPermissions->count() }} selected
                                </span>

                                <button type="button"
                                        class="group-toggle rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-[#1034A6] transition hover:border-[#1034A6]"
                                        data-group="{{ $groupId }}">
                                    Select All
                                </button>
                            </div>

                        </div>

                        {{-- Group Permissions --}}
                        <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">

                            @foreach($groupPermissions as $permission)

                                @php
                                    $parts = explode('.', $permission->name);
                                    $action = end($parts);

                                    $labels = [
                                        'view' => 'View',
                                        'create' => 'Create',
                                        'update' => 'Update',
                                        'delete' => 'Delete',
                                        'deactivate' => 'Deactivate',
                                        'reset-password' => 'Reset Password',
                                        'assign-permissions' => 'Assign Permissions',
                                        'receive' => 'Receive',
                                        'adjust' => 'Adjust Stock',
                                        'stock-count' => 'Stock Count',
                                        'cancel' => 'Cancel',
                                        'void' => 'Void',
                                        'apply-discount' => 'Apply Discount',
                                        'process' => 'Process Payments',
                                        'refund' => 'Refund',
                                        'dispense' => 'Dispense',
                                        'export' => 'Export',
                                        'print' => 'Print',
                                    ];

                                    $label = $labels[$action] ?? ucwords(str_replace(['-', '_'], ' ', $action));
                                @endphp

                                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-3 transition hover:border-[#738BA5] hover:bg-blue-50/40">

                                    <input type="checkbox"
                                           name="permissions[]"
                                           value="{{ $permission->id }}"
                                           class="permission-checkbox mt-0.5 h-4 w-4 rounded border-slate-300 text-[#1034A6] focus:ring-[#1034A6]"
                                           data-group="{{ $groupId }}"
                                           @checked(in_array($permission->id, old('permissions', [])))>

                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold text-slate-700">
                                            {{ $label }}
                                        </span>

                                        <span class="mt-0.5 block break-all text-xs text-slate-400">
                                            {{ $permission->name }}
                                        </span>
                                    </span>

                                </label>

                            @endforeach

                        </div>

                    </div>

                @empty

                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-5 text-center">
                        <i data-lucide="alert-circle" class="mx-auto mb-2 h-7 w-7 text-amber-600"></i>

                        <p class="font-semibold text-amber-800">
                            No permissions available
                        </p>

                        <p class="mt-1 text-sm text-amber-700">
                            Run the pharmacy permissions seeder before creating roles.
                        </p>
                    </div>

                @endforelse

            </div>

            {{-- Permission Footer --}}
            <div class="border-t border-slate-200 bg-slate-50 px-5 py-4">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">
                        Only selected permissions will be assigned to this role.
                    </p>

                    <p class="text-xs font-semibold text-[#1034A6]">
                        Review access carefully before saving.
                    </p>
                </div>
            </div>

        </div>

        {{-- Form Actions --}}
        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">

            <a href="{{ route('roles.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#0b2785]">
                <i data-lucide="save" class="h-4 w-4"></i>
                Create Role
            </button>

        </div>

    </form>

</div>

{{-- Permission Selection Logic --}}
<script>
document.addEventListener('DOMContentLoaded', function () {

    const checkboxes = Array.from(
        document.querySelectorAll('.permission-checkbox')
    );

    const selectedCount = document.getElementById('selectedPermissionCount');

    const selectAllButton = document.getElementById('selectAllPermissions');
    const clearAllButton = document.getElementById('clearAllPermissions');

    function updatePermissionSummary() {

        const selected = checkboxes.filter(checkbox => checkbox.checked).length;

        selectedCount.textContent = selected;

        document.querySelectorAll('[data-permission-group]').forEach(group => {

            const groupCheckboxes = Array.from(
                group.querySelectorAll('.permission-checkbox')
            );

            const groupSelected = groupCheckboxes.filter(
                checkbox => checkbox.checked
            ).length;

            const countElement = group.querySelector('.group-selected-count');
            const toggleButton = group.querySelector('.group-toggle');

            countElement.textContent = groupSelected;

            toggleButton.textContent =
                groupSelected === groupCheckboxes.length && groupCheckboxes.length > 0
                    ? 'Deselect All'
                    : 'Select All';

        });

    }

    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updatePermissionSummary);
    });

    document.querySelectorAll('.group-toggle').forEach(button => {

        button.addEventListener('click', function () {

            const groupId = this.dataset.group;

            const groupCheckboxes = checkboxes.filter(
                checkbox => checkbox.dataset.group === groupId
            );

            const shouldSelect = groupCheckboxes.some(
                checkbox => !checkbox.checked
            );

            groupCheckboxes.forEach(checkbox => {
                checkbox.checked = shouldSelect;
            });

            updatePermissionSummary();

        });

    });

    selectAllButton.addEventListener('click', function () {

        checkboxes.forEach(checkbox => {
            checkbox.checked = true;
        });

        updatePermissionSummary();

    });

    clearAllButton.addEventListener('click', function () {

        checkboxes.forEach(checkbox => {
            checkbox.checked = false;
        });

        updatePermissionSummary();

    });

    updatePermissionSummary();

});
</script>
@endsection
