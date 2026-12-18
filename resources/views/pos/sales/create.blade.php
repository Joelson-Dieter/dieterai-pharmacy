@extends('layouts.app')

@section('title', 'New POS Sale')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Start New Sale</h1>
            <p class="mt-1 text-sm text-slate-500">
                Select your operating session and customer to begin a pharmacy transaction.
            </p>
        </div>

        <a href="{{ route('pos.sales.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Sales
        </a>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <div class="flex items-center gap-2 font-semibold">
                <i data-lucide="alert-circle" class="h-5 w-5"></i>
                Please correct the following:
            </div>

            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Active Session Notice --}}
    @if($sessions->isNotEmpty())
        <div class="flex items-start gap-3 rounded-lg border border-green-200 bg-green-50 p-4">
            <div class="rounded-lg bg-green-100 p-2 text-green-700">
                <i data-lucide="check-circle" class="h-5 w-5"></i>
            </div>
            <div>
                <p class="text-sm font-semibold text-green-800">
                    Operating session available
                </p>
                <p class="mt-1 text-sm text-green-700">
                    You can start a sale using your active register session.
                </p>
            </div>
        </div>
    @else
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-5">
            <div class="flex items-start gap-3">
                <div class="rounded-lg bg-amber-100 p-2 text-amber-700">
                    <i data-lucide="alert-triangle" class="h-5 w-5"></i>
                </div>

                <div>
                    <h3 class="text-sm font-semibold text-amber-800">
                        No active operating session
                    </h3>
                    <p class="mt-1 text-sm text-amber-700">
                        You must open a POS register session before starting a sale.
                    </p>

                    <a href="{{ route('pos.registers.index') }}"
                       class="mt-3 inline-flex items-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#0b2785]">
                        <i data-lucide="monitor" class="h-4 w-4"></i>
                        View POS Registers
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- Sale Form --}}
    <form method="POST" action="{{ route('pos.sales.store') }}">
        @csrf

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">

            {{-- Main Form --}}
            <div class="space-y-6 xl:col-span-2">

                {{-- Operating Session --}}
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-base font-semibold text-slate-800">
                            Operating Session
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Choose the register session responsible for this transaction.
                        </p>
                    </div>

                    <div class="space-y-4 p-5">

                        <div>
                            <label for="pos_session_id"
                                   class="mb-2 block text-sm font-semibold text-slate-700">
                                Active Register Session
                                <span class="text-red-500">*</span>
                            </label>

                            <select name="pos_session_id"
                                    id="pos_session_id"
                                    required
                                    @disabled($sessions->isEmpty())
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-blue-100 disabled:cursor-not-allowed disabled:bg-slate-100">
                                <option value="">Select an operating session</option>

                                @foreach($sessions as $session)
                                    <option value="{{ $session->id }}"
                                        @selected((string) old('pos_session_id') === (string) $session->id)>
                                        {{ $session->register?->name ?? 'POS Register' }}
                                        — {{ $session->session_number }}
                                        — Opened {{ $session->opened_at?->format('d M Y, h:i A') }}
                                    </option>
                                @endforeach
                            </select>

                            @error('pos_session_id')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror

                            <p class="mt-2 text-xs text-slate-500">
                                Only your currently open operating sessions are displayed.
                            </p>
                        </div>

                        @if($sessions->isNotEmpty())
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                @foreach($sessions as $session)
                                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="text-sm font-semibold text-slate-800">
                                                {{ $session->register?->name ?? 'POS Register' }}
                                            </p>
                                            <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700">
                                                Open
                                            </span>
                                        </div>

                                        <p class="mt-2 text-xs text-slate-500">
                                            {{ $session->session_number }}
                                        </p>

                                        <div class="mt-3 flex items-center justify-between text-sm">
                                            <span class="text-slate-500">Opening float</span>
                                            <span class="font-semibold text-slate-800">
                                                KSh {{ number_format((float) $session->opening_float, 2) }}
                                            </span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                    </div>
                </div>

                {{-- Customer Details --}}
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-base font-semibold text-slate-800">
                            Customer Details
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Customer information is optional for walk-in purchases.
                        </p>
                    </div>

                    <div class="p-5">
                        <label for="customer_id"
                               class="mb-2 block text-sm font-semibold text-slate-700">
                            Select Customer
                        </label>

                        <select name="customer_id"
                                id="customer_id"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-blue-100">
                            <option value="">Walk-in Customer</option>

                            {{-- Customer search can be connected here after
                                 confirming the customer model and fields. --}}
                        </select>

                        @error('customer_id')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror

                        <p class="mt-2 text-xs text-slate-500">
                            You can proceed without selecting a registered customer.
                        </p>
                    </div>
                </div>

                {{-- Notes --}}
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-base font-semibold text-slate-800">
                            Transaction Notes
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Add any relevant information for this sale.
                        </p>
                    </div>

                    <div class="p-5">
                        <label for="notes"
                               class="mb-2 block text-sm font-semibold text-slate-700">
                            Notes
                        </label>

                        <textarea name="notes"
                                  id="notes"
                                  rows="4"
                                  maxlength="2000"
                                  placeholder="Enter optional transaction notes..."
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#1034A6] focus:ring-2 focus:ring-blue-100">{{ old('notes') }}</textarea>

                        @error('notes')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

            </div>

            {{-- Right Sidebar --}}
            <div class="space-y-6">

                {{-- Sale Overview --}}
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-base font-semibold text-slate-800">
                            Sale Overview
                        </h2>
                    </div>

                    <div class="space-y-4 p-5">

                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-500">Transaction type</span>
                            <span class="font-medium text-slate-800">POS Sale</span>
                        </div>

                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-500">Currency</span>
                            <span class="font-medium text-slate-800">KES (KSh)</span>
                        </div>

                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-500">Operator</span>
                            <span class="font-medium text-slate-800">
                                {{ auth()->user()->name }}
                            </span>
                        </div>

                        <div class="border-t border-slate-100 pt-4">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-semibold text-slate-700">
                                    Sale Status
                                </span>
                                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">
                                    Draft
                                </span>
                            </div>
                        </div>

                        <div class="rounded-lg bg-blue-50 p-4">
                            <div class="flex items-start gap-2">
                                <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0 text-[#1034A6]"></i>
                                <p class="text-xs leading-5 text-blue-800">
                                    Starting this transaction creates a draft sale. Stock will not be deducted until checkout is completed successfully.
                                </p>
                            </div>
                        </div>

                    </div>
                </div>

                {{-- Actions --}}
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-base font-semibold text-slate-800">
                        Actions
                    </h2>

                    <button type="submit"
                            @disabled($sessions->isEmpty())
                            class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#0b2785] disabled:cursor-not-allowed disabled:opacity-50">
                        <i data-lucide="shopping-cart" class="h-4 w-4"></i>
                        Start Sale
                    </button>

                    <a href="{{ route('pos.sales.index') }}"
                       class="mt-3 inline-flex w-full items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Cancel
                    </a>
                </div>

            </div>
        </div>
    </form>

</div>
@endsection
