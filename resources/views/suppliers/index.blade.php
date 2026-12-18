@extends('layouts.app')

@section('title', 'Suppliers')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Suppliers</h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage supplier information, business contacts and payment arrangements.
            </p>
        </div>

        @can('suppliers.create')
            <a href="{{ route('suppliers.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Register Supplier
            </a>
        @endcan
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="flex items-start gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            <i data-lucide="check-circle" class="mt-0.5 h-5 w-5 shrink-0"></i>
            <p>{{ session('success') }}</p>
        </div>
    @endif

    @if(session('error'))
        <div class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <i data-lucide="alert-circle" class="mt-0.5 h-5 w-5 shrink-0"></i>
            <p>{{ session('error') }}</p>
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Suppliers</p>
                <i data-lucide="building-2" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($statistics['total']) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Registered supplier records</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Active Suppliers</p>
                <i data-lucide="check-circle" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($statistics['active']) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Currently available suppliers</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Inactive Suppliers</p>
                <i data-lucide="ban" class="h-5 w-5 text-slate-500"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($statistics['inactive']) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Deactivated supplier records</p>
        </div>

    </div>

    {{-- Supplier Register --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Supplier Register</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Search and manage registered suppliers.
                    </p>
                </div>

                <span class="text-sm text-slate-500">
                    {{ $suppliers->total() }} {{ Str::plural('supplier', $suppliers->total()) }}
                </span>
            </div>

            {{-- Search and Filters --}}
            <form method="GET" action="{{ route('suppliers.index') }}"
                  class="mt-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3">

                <div class="relative xl:col-span-2">
                    <i data-lucide="search"
                       class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>

                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search code, name, KRA PIN, email, phone..."
                        class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3 text-sm text-slate-700 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10"
                    >
                </div>

                <div>
                    <select
                        name="type"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10"
                    >
                        <option value="">All Supplier Types</option>
                        @foreach($supplierTypes as $value => $label)
                            <option value="{{ $value }}" @selected($type === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <select
                        name="status"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10"
                    >
                        <option value="">All Statuses</option>
                        <option value="active" @selected($status === 'active')>Active</option>
                        <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                    </select>
                </div>

                <div class="flex flex-wrap gap-2 md:col-span-2 xl:col-span-4">
                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785]">
                        <i data-lucide="search" class="h-4 w-4"></i>
                        Apply Filters
                    </button>

                    <a href="{{ route('suppliers.index') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors duration-200 hover:bg-slate-50">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                        Reset
                    </a>
                </div>

            </form>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Supplier</th>
                        <th class="px-5 py-4 font-semibold">Supplier Type</th>
                        <th class="px-5 py-4 font-semibold">Contact Details</th>
                        <th class="px-5 py-4 font-semibold">Location</th>
                        <th class="px-5 py-4 font-semibold">Payment Terms</th>
                        <th class="px-5 py-4 font-semibold">Contacts</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        <th class="px-5 py-4 text-right font-semibold">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($suppliers as $supplier)
                        <tr class="transition-colors duration-150 hover:bg-slate-50">

                            {{-- Supplier --}}
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-800">
                                    {{ $supplier->name }}
                                </div>

                                @if($supplier->trading_name)
                                    <div class="mt-1 text-xs text-slate-500">
                                        Trading as {{ $supplier->trading_name }}
                                    </div>
                                @endif

                                <div class="mt-1 text-xs font-medium text-[#1034A6]">
                                    {{ $supplier->code }}
                                </div>
                            </td>

                            {{-- Supplier Type --}}
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium capitalize text-slate-600">
                                    {{ $supplierTypes[$supplier->supplier_type] ?? ucfirst($supplier->supplier_type) }}
                                </span>
                            </td>

                            {{-- Contact Details --}}
                            <td class="px-5 py-4">
                                @if($supplier->contact_person)
                                    <div class="font-medium text-slate-700">
                                        {{ $supplier->contact_person }}
                                    </div>
                                @endif

                                @if($supplier->phone)
                                    <div class="mt-1 flex items-center gap-1.5 text-xs text-slate-500">
                                        <i data-lucide="phone" class="h-3.5 w-3.5"></i>
                                        {{ $supplier->phone }}
                                    </div>
                                @endif

                                @if($supplier->email)
                                    <div class="mt-1 flex items-center gap-1.5 text-xs text-slate-500">
                                        <i data-lucide="mail" class="h-3.5 w-3.5"></i>
                                        {{ $supplier->email }}
                                    </div>
                                @endif

                                @if(!$supplier->contact_person && !$supplier->phone && !$supplier->email)
                                    <span class="text-xs text-slate-400">No contact details</span>
                                @endif
                            </td>

                            {{-- Location --}}
                            <td class="px-5 py-4">
                                <div class="font-medium text-slate-700">
                                    {{ $supplier->town ?: '—' }}
                                </div>

                                <div class="mt-1 text-xs text-slate-500">
                                    {{ $supplier->county ?: $supplier->country }}
                                </div>
                            </td>

                            {{-- Payment Terms --}}
                            <td class="px-5 py-4">
                                <div class="font-medium text-slate-700">
                                    {{ $supplier->payment_terms_days }} days
                                </div>

                                <div class="mt-1 text-xs text-slate-500">
                                    Credit limit:
                                    {{ $supplier->currency }}
                                    {{ number_format((float) $supplier->credit_limit, 2) }}
                                </div>
                            </td>

                            {{-- Contacts --}}
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1.5 text-slate-600">
                                    <i data-lucide="users" class="h-4 w-4 text-slate-400"></i>
                                    {{ $supplier->contacts_count }}
                                </span>
                            </td>

                            {{-- Status --}}
                            <td class="px-5 py-4">
                                @if($supplier->is_active)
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
                                <div class="flex items-center justify-end gap-2">

                                    @can('suppliers.view')
                                        <a href="{{ route('suppliers.show', $supplier) }}"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-50"
                                           title="View supplier">
                                            <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                            View
                                        </a>
                                    @endcan

                                    @can('suppliers.update')
                                        <a href="{{ route('suppliers.edit', $supplier) }}"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-[#1034A6]/20 bg-[#1034A6]/5 px-3 py-2 text-xs font-semibold text-[#1034A6] transition-colors hover:bg-[#1034A6]/10"
                                           title="Edit supplier">
                                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                            Edit
                                        </a>

                                        <form action="{{ route('suppliers.toggle-status', $supplier) }}"
                                              method="POST"
                                              onsubmit="return confirm('Are you sure you want to {{ $supplier->is_active ? 'deactivate' : 'activate' }} this supplier?');">
                                            @csrf
                                            @method('PATCH')

                                            <button type="submit"
                                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                                                <i data-lucide="{{ $supplier->is_active ? 'ban' : 'check-circle' }}"
                                                   class="h-3.5 w-3.5"></i>
                                                {{ $supplier->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    @endcan

                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-14 text-center">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                                    <i data-lucide="building-2" class="h-6 w-6 text-slate-400"></i>
                                </div>

                                <h3 class="mt-4 text-sm font-semibold text-slate-800">
                                    No suppliers found
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    @if($search || $status || $type)
                                        Try adjusting your search or filters.
                                    @else
                                        Register your first supplier to get started.
                                    @endif
                                </p>

                                @can('suppliers.create')
                                    @if(!$search && !$status && !$type)
                                        <a href="{{ route('suppliers.create') }}"
                                           class="mt-4 inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                                            <i data-lucide="plus" class="h-4 w-4"></i>
                                            Register Supplier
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
        @if($suppliers->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $suppliers->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
