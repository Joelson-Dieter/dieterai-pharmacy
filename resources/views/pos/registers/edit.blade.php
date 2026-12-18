@extends('layouts.app')

@section('title', 'Edit POS Register')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Edit POS Register</h1>
            <p class="mt-1 text-sm text-slate-500">
                Update the configuration and operational status of this POS terminal.
            </p>
        </div>

        <a href="{{ route('pos.registers.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Registers
        </a>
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

    {{-- Register Summary --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">
                Register Code
            </p>
            <p class="mt-2 text-lg font-bold text-slate-800">
                {{ $register->code }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">
                Operating Status
            </p>
            <div class="mt-2">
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
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">
                Created On
            </p>
            <p class="mt-2 text-lg font-bold text-slate-800">
                {{ $register->created_at?->format('d M Y') ?? '—' }}
            </p>
        </div>

    </div>

    {{-- Edit Form --}}
    <form action="{{ route('pos.registers.update', $register) }}"
          method="POST"
          class="space-y-6">

        @csrf
        @method('PUT')

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 px-6 py-5">
                <h2 class="text-base font-semibold text-slate-800">
                    Register Information
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Modify the identifying information for this POS terminal.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-2">

                {{-- Register Code --}}
                <div>
                    <label for="code" class="mb-2 block text-sm font-medium text-slate-700">
                        Register Code <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="text"
                        name="code"
                        id="code"
                        value="{{ old('code', $register->code) }}"
                        required
                        maxlength="30"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-800 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10"
                    >

                    <p class="mt-1.5 text-xs text-slate-500">
                        Each POS register must have a unique code.
                    </p>
                </div>

                {{-- Register Name --}}
                <div>
                    <label for="name" class="mb-2 block text-sm font-medium text-slate-700">
                        Register Name <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="text"
                        name="name"
                        id="name"
                        value="{{ old('name', $register->name) }}"
                        required
                        maxlength="100"
                        placeholder="e.g. Main Counter"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-800 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10"
                    >
                </div>

                {{-- Location --}}
                <div class="md:col-span-2">
                    <label for="location" class="mb-2 block text-sm font-medium text-slate-700">
                        Register Location
                        <span class="ml-1 text-xs font-normal text-slate-400">(Optional)</span>
                    </label>

                    <input
                        type="text"
                        name="location"
                        id="location"
                        value="{{ old('location', $register->location) }}"
                        maxlength="150"
                        placeholder="e.g. Main Pharmacy Counter"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-800 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10"
                    >
                </div>

                {{-- Description --}}
                <div class="md:col-span-2">
                    <label for="description" class="mb-2 block text-sm font-medium text-slate-700">
                        Description
                        <span class="ml-1 text-xs font-normal text-slate-400">(Optional)</span>
                    </label>

                    <textarea
                        name="description"
                        id="description"
                        rows="4"
                        placeholder="Enter any additional information about this register..."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-800 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10"
                    >{{ old('description', $register->description) }}</textarea>
                </div>

            </div>
        </div>

        {{-- Register Status --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 px-6 py-5">
                <h2 class="text-base font-semibold text-slate-800">
                    Register Status
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Control whether this register can be used for POS operations.
                </p>
            </div>

            <div class="p-6">
                <label for="is_active" class="flex cursor-pointer items-start gap-3">

                    <input type="hidden" name="is_active" value="0">

                    <input
                        type="checkbox"
                        name="is_active"
                        id="is_active"
                        value="1"
                        @checked((string) old('is_active', $register->is_active ? '1' : '0') === '1')
                        class="mt-1 h-4 w-4 rounded border-slate-300 text-[#1034A6] focus:ring-[#1034A6]"
                    >

                    <span>
                        <span class="block text-sm font-semibold text-slate-800">
                            Active Register
                        </span>
                        <span class="mt-1 block text-sm text-slate-500">
                            Active registers are available for cashier sessions and sales operations.
                        </span>
                    </span>

                </label>

                @if ($register->openSession)
                    <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-3">
                        <div class="flex items-start gap-2">
                            <i data-lucide="alert-triangle" class="mt-0.5 h-4 w-4 text-amber-600"></i>
                            <p class="text-sm text-amber-800">
                                This register currently has an open cashier session.
                                Close the session before deactivating the register.
                            </p>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Form Actions --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">

            <a href="{{ route('pos.registers.show', $register) }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                <i data-lucide="eye" class="h-4 w-4"></i>
                View Register
            </a>

            <div class="flex flex-col-reverse gap-3 sm:flex-row">
                <a href="{{ route('pos.registers.index') }}"
                   class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    Cancel
                </a>

                <button
                    type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2"
                >
                    <i data-lucide="save" class="h-4 w-4"></i>
                    Save Changes
                </button>
            </div>

        </div>

    </form>
</div>
@endsection
