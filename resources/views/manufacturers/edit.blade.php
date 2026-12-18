@extends('layouts.app')

@section('title', 'Edit Manufacturer')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Edit Manufacturer</h1>
            <p class="mt-1 text-sm text-slate-500">
                Update manufacturer details and contact information.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('manufacturers.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back
            </a>

            <a href="{{ route('manufacturers.show', $manufacturer) }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                <i data-lucide="eye" class="h-4 w-4"></i>
                View Details
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3">
            <p class="text-sm font-semibold text-red-700">
                Please correct the following errors:
            </p>
            <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-600">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('manufacturers.update', $manufacturer) }}" method="POST">
        @csrf
        @method('PUT')

        @include('manufacturers._form')
    </form>

</div>
@endsection
