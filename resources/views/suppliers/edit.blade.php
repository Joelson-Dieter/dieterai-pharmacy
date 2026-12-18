@extends('layouts.app')

@section('title', 'Edit Supplier')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Edit Supplier</h1>
            <p class="mt-1 text-sm text-slate-500">
                Update supplier information, business details, contacts and payment arrangements.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('suppliers.show', $supplier) }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition-colors duration-200 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2">
                <i data-lucide="eye" class="h-4 w-4"></i>
                View Supplier
            </a>

            <a href="{{ route('suppliers.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition-colors duration-200 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back to Suppliers
            </a>
        </div>
    </div>

    {{-- Supplier Information --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 p-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">
                        Supplier Information
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Editing {{ $supplier->name }} ({{ $supplier->code }})
                    </p>
                </div>

                <span class="inline-flex w-fit items-center rounded-full px-3 py-1 text-xs font-semibold
                    {{ $supplier->is_active
                        ? 'bg-green-100 text-green-700'
                        : 'bg-red-100 text-red-700' }}">
                    {{ $supplier->is_active ? 'Active Supplier' : 'Inactive Supplier' }}
                </span>
            </div>
        </div>

        <div class="p-5">

            @if ($errors->any())
                <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4">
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

            @if (session('success'))
                <div class="mb-6 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700">
                    {{ session('success') }}
                </div>
            @endif

            @include('suppliers._form', [
                'supplier' => $supplier,
                'action' => route('suppliers.update', $supplier),
                'method' => 'PUT',
            ])

        </div>
    </div>

</div>
@endsection
