@extends('layouts.app')

@section('title', 'Create POS Register')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Create POS Register</h1>
            <p class="mt-1 text-sm text-slate-500">
                Add a new point-of-sale terminal for cashier operations.
            </p>
        </div>

        <a href="{{ route('pos.registers.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Registers
        </a>
    </div>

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

    {{-- Register Form --}}
    <form action="{{ route('pos.registers.store') }}" method="POST" class="space-y-6">
        @csrf

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 px-6 py-5">
                <h2 class="text-base font-semibold text-slate-800">
                    Register Information
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Enter the identifying details for this POS terminal.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-2">

                {{-- Register Code --}}
                <div>
                    <label for="code" class="mb-2 block text-sm font-medium text-slate-700">
                        Register Code
                        <span class="ml-1 text-xs font-normal text-slate-400">(Optional)</span>
                    </label>

                    <input
                        type="text"
                        name="code"
                        id="code"
                        value="{{ old('code') }}"
                        maxlength="30"
                        placeholder="e.g. POS-001"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10"
                    >

                    <p class="mt-1.5 text-xs text-slate-500">
                        Leave blank to generate a register code automatically.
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
                        value="{{ old('name') }}"
                        required
                        maxlength="100"
                        placeholder="e.g. Main Counter"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10"
                    >

                    <p class="mt-1.5 text-xs text-slate-500">
                        Give this terminal a clear name that cashiers can recognize.
                    </p>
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
                        value="{{ old('location') }}"
                        maxlength="150"
                        placeholder="e.g. Main Pharmacy Counter"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10"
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
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/10"
                    >{{ old('description') }}</textarea>
                </div>

            </div>
        </div>

        {{-- Register Status --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-5">
                <h2 class="text-base font-semibold text-slate-800">Register Status</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Choose whether this register should be available for cashier operations.
                </p>
            </div>

            <div class="p-6">
                <label for="is_active"
                       class="flex cursor-pointer items-start gap-3">
                    <input
                        type="hidden"
                        name="is_active"
                        value="0"
                    >

                    <input
                        type="checkbox"
                        name="is_active"
                        id="is_active"
                        value="1"
                        @checked(old('is_active', '1') == '1')
                        class="mt-1 h-4 w-4 rounded border-slate-300 text-[#1034A6] focus:ring-[#1034A6]"
                    >

                    <span>
                        <span class="block text-sm font-semibold text-slate-800">
                            Activate this register
                        </span>
                        <span class="mt-1 block text-sm text-slate-500">
                            Active registers can be assigned to cashiers and used to open POS sessions.
                        </span>
                    </span>
                </label>
            </div>
        </div>

        {{-- Form Actions --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('pos.registers.index') }}"
               class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Cancel
            </a>

            <button
                type="submit"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2"
            >
                <i data-lucide="save" class="h-4 w-4"></i>
                Create Register
            </button>
        </div>

    </form>
</div>
@endsection
