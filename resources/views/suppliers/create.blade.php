@extends('layouts.app')

@section('title', 'Register Supplier')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Register Supplier</h1>
            <p class="mt-1 text-sm text-slate-500">
                Add a new supplier to your pharmacy supplier register.
            </p>
        </div>

        <a href="{{ route('suppliers.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition-colors duration-200 hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Suppliers
        </a>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4">
            <div class="flex items-center gap-2 text-sm font-semibold text-red-700">
                <i data-lucide="alert-circle" class="h-5 w-5"></i>
                Please correct the following errors:
            </div>

            <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-600">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Supplier Form --}}
    <form action="{{ route('suppliers.store') }}" method="POST">
        @csrf

        @include('suppliers._form', [
            'supplier' => null,
            'submitLabel' => 'Register Supplier',
        ])
    </form>

</div>
@endsection
