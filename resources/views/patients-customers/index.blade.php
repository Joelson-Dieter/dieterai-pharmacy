@extends('layouts.app')

@section('title', 'Patients & Customers')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Patients & Customers</h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage patient profiles, customer records and account information.
            </p>
        </div>

        @can('patients-customers.create')
            <a href="{{ route('patients-customers.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="user-plus" class="h-4 w-4"></i>
                Register Patient / Customer
            </a>
        @endcan
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="font-semibold">Please correct the following errors:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Records</p>
                <i data-lucide="users" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalRecords ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Registered patients and customers</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Patients</p>
                <i data-lucide="heart-pulse" class="h-5 w-5 text-blue-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalPatients ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Records registered as patients</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Customers</p>
                <i data-lucide="shopping-bag" class="h-5 w-5 text-emerald-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($totalCustomers ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Records registered as customers</p>
        </div>

    </div>

    {{-- Register Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Patient & Customer Register</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Search and manage registered profiles.
                    </p>
                </div>
            </div>

            {{-- Search and Filters --}}
            <form method="GET"
                  action="{{ route('patients-customers.index') }}"
                  class="mt-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">

                <div class="lg:col-span-2">
                    <label for="search" class="mb-1 block text-xs font-medium text-slate-600">
                        Search records
                    </label>
                    <div class="relative">
                        <i data-lucide="search"
                           class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="text"
                               id="search"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="Name, code, phone or email..."
                               class="w-full rounded-lg border border-slate-300 py-2.5 pl-9 pr-3 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    </div>
                </div>

                <div>
                    <label for="type" class="mb-1 block text-xs font-medium text-slate-600">
                        Record Type
                    </label>
                    <select id="type"
                            name="type"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All Types</option>
                        <option value="patient" @selected(request('type') === 'patient')>Patients</option>
                        <option value="customer" @selected(request('type') === 'customer')>Customers</option>
                        <option value="both" @selected(request('type') === 'both')>Patients & Customers</option>
                    </select>
                </div>

                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-600">
                        Status
                    </label>
                    <select id="status"
                            name="status"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All Statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                        <i data-lucide="filter" class="h-4 w-4"></i>
                        Filter
                    </button>

                    <a href="{{ route('patients-customers.index') }}"
                       class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50"
                       title="Clear filters">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                </div>

            </form>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1050px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Code</th>
                        <th class="px-5 py-4 font-semibold">Name</th>
                        <th class="px-5 py-4 font-semibold">Contact</th>
                        <th class="px-5 py-4 font-semibold">Record Type</th>
                        <th class="px-5 py-4 font-semibold">Location</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        <th class="px-5 py-4 text-right font-semibold">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($records as $record)
                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            <td class="whitespace-nowrap px-5 py-4">
                                <span class="font-semibold text-[#1034A6]">
                                    {{ $record->code }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-800">
                                    {{ $record->full_name }}
                                </div>
                                @if($record->email)
                                    <div class="mt-1 text-xs text-slate-400">
                                        {{ $record->email }}
                                    </div>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                <div class="text-slate-700">
                                    {{ $record->phone ?: '—' }}
                                </div>
                                @if($record->alternative_phone)
                                    <div class="mt-1 text-xs text-slate-400">
                                        Alt: {{ $record->alternative_phone }}
                                    </div>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @if($record->is_patient)
                                        <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700">
                                            Patient
                                        </span>
                                    @endif

                                    @if($record->is_customer)
                                        <span class="inline-flex rounded-full bg-violet-50 px-2.5 py-1 text-xs font-medium text-violet-700">
                                            Customer
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ collect([$record->town, $record->county])->filter()->implode(', ') ?: '—' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                @if($record->is_active)
                                    <span class="inline-flex rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                <div class="flex items-center justify-end gap-2">

                                    <a href="{{ route('patients-customers.show', $record) }}"
                                       class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-100">
                                        <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                        View
                                    </a>

                                    @can('patients-customers.update')
                                        <a href="{{ route('patients-customers.edit', $record) }}"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-[#1034A6]/20 px-3 py-2 text-xs font-semibold text-[#1034A6] transition-colors hover:bg-blue-50">
                                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                            Edit
                                        </a>

                                        <form method="POST"
                                              action="{{ route('patients-customers.toggle-status', $record) }}"
                                              onsubmit="return confirm('Are you sure you want to change this record status?');">
                                            @csrf
                                            @method('PATCH')

                                            @if($record->is_active)
                                                <button type="submit"
                                                        class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50">
                                                    <i data-lucide="ban" class="h-3.5 w-3.5"></i>
                                                    Deactivate
                                                </button>
                                            @else
                                                <button type="submit"
                                                        class="inline-flex items-center gap-1.5 rounded-lg border border-green-200 px-3 py-2 text-xs font-semibold text-green-700 transition-colors hover:bg-green-50">
                                                    <i data-lucide="check-circle" class="h-3.5 w-3.5"></i>
                                                    Activate
                                                </button>
                                            @endif
                                        </form>
                                    @endcan

                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center">
                                <div class="flex flex-col items-center">
                                    <i data-lucide="users" class="h-10 w-10 text-slate-300"></i>
                                    <p class="mt-3 text-sm font-semibold text-slate-700">
                                        No patient or customer records found
                                    </p>
                                    <p class="mt-1 text-xs text-slate-400">
                                        Try changing your search filters or register a new record.
                                    </p>
                                    @can('patients-customers.create')
                                        <a href="{{ route('patients-customers.create') }}"
                                           class="mt-4 inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#0b2785]">
                                            <i data-lucide="user-plus" class="h-4 w-4"></i>
                                            Register Patient / Customer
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
        @if(method_exists($records, 'links'))
            <div class="border-t border-slate-200 px-5 py-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">
                        Showing
                        <span class="font-semibold text-slate-700">{{ $records->firstItem() ?? 0 }}</span>
                        to
                        <span class="font-semibold text-slate-700">{{ $records->lastItem() ?? 0 }}</span>
                        of
                        <span class="font-semibold text-slate-700">{{ $records->total() }}</span>
                        records
                    </p>

                    {{ $records->withQueryString()->links() }}
                </div>
            </div>
        @endif

    </div>

</div>
@endsection
