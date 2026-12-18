@extends('layouts.app')

@section('title', 'Open Operating Session')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Open Operating Session</h1>
            <p class="mt-1 text-sm text-slate-500">
                Start a new POS session and record the opening cash float.
            </p>
        </div>

        <a href="{{ route('pos.registers.show', $register) }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Register
        </a>
    </div>

    {{-- Messages --}}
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

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <p class="font-semibold">Please correct the following:</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Register Summary --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex items-start gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-[#1034A6]">
                <i data-lucide="monitor" class="h-6 w-6"></i>
            </div>

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-lg font-bold text-slate-800">
                        {{ $register->name }}
                    </h2>

                    <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700">
                        Active Register
                    </span>
                </div>

                <p class="mt-1 text-sm text-slate-500">
                    Register Code:
                    <span class="font-semibold text-slate-700">{{ $register->code }}</span>
                </p>

                @if($register->location)
                    <p class="mt-1 text-sm text-slate-500">
                        Location: {{ $register->location }}
                    </p>
                @endif

                @if($register->description)
                    <p class="mt-2 text-sm text-slate-500">{{ $register->description }}</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Opening Form --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-bold text-slate-800">
                Session Opening Details
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Enter the physical cash available before trading begins.
            </p>
        </div>

        <form action="{{ route('pos.registers.sessions.store', $register) }}"
              method="POST"
              class="space-y-6 p-5">

            @csrf

            {{-- Operator --}}
            <div>
                <label class="mb-2 block text-sm font-semibold text-slate-700">
                    Operating User
                </label>

                <div class="flex items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-blue-100 text-[#1034A6]">
                        <i data-lucide="user" class="h-4 w-4"></i>
                    </div>

                    <div>
                        <p class="text-sm font-semibold text-slate-800">
                            {{ auth()->user()->name }}
                        </p>
                        <p class="text-xs text-slate-500">Logged-in operator</p>
                    </div>
                </div>
            </div>

            {{-- Opening Float --}}
            <div class="max-w-xl">
                <label for="opening_float" class="mb-2 block text-sm font-semibold text-slate-700">
                    Opening Cash Float
                    <span class="text-red-600">*</span>
                </label>

                <p class="mb-2 text-xs font-medium text-slate-500">
                    Currency: Kenyan Shilling (KSh)
                </p>

                <input
                    type="number"
                    name="opening_float"
                    id="opening_float"
                    min="0"
                    max="999999999999.99"
                    step="0.01"
                    value="{{ old('opening_float', '0.00') }}"
                    required
                    autocomplete="off"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-blue-100 @error('opening_float') border-red-500 @enderror"
                >

                @error('opening_float')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @else
                    <p class="mt-2 text-xs text-slate-500">
                        Enter the actual physical cash counted before opening the register.
                    </p>
                @enderror
            </div>

            {{-- Opening Notes --}}
            <div>
                <label for="opening_notes" class="mb-2 block text-sm font-semibold text-slate-700">
                    Opening Notes
                    <span class="font-normal text-slate-400">(Optional)</span>
                </label>

                <textarea
                    name="opening_notes"
                    id="opening_notes"
                    rows="3"
                    maxlength="1000"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-blue-100"
                    placeholder="Enter any relevant opening remarks..."
                >{{ old('opening_notes') }}</textarea>
            </div>

            {{-- Information --}}
            <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                <div class="flex gap-3">
                    <i data-lucide="info" class="mt-0.5 h-5 w-5 shrink-0 text-[#1034A6]"></i>

                    <div>
                        <p class="text-sm font-semibold text-slate-800">
                            Before opening the session
                        </p>

                        <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-slate-600">
                            <li>Count the physical cash in the register.</li>
                            <li>Enter the verified amount as the opening float.</li>
                            <li>Only one operating session can remain open on this register.</li>
                            <li>M-Pesa, card and bank payments are tracked separately from cash.</li>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">

                <a href="{{ route('pos.registers.show', $register) }}"
                   class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    Cancel
                </a>

                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-blue-300 focus:ring-offset-2">
                    <i data-lucide="play" class="h-4 w-4"></i>
                    Open Operating Session
                </button>

            </div>
        </form>
    </div>

</div>
@endsection
