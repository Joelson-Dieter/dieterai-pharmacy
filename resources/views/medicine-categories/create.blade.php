@extends('layouts.app')

@section('title', 'Add Medicine Category')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Add Medicine Category</h1>
            <p class="mt-1 text-sm text-slate-500">Create a new category for organising medicines.</p>
        </div>

        <a href="{{ route('medicine-categories.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Categories
        </a>
    </div>

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="font-semibold">Please correct the following errors:</p>
            <ul class="mt-2 list-inside list-disc">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('medicine-categories.store') }}">
        @include('medicine-categories._form', [
            'category' => null,
            'submitLabel' => 'Create Category',
        ])
    </form>
</div>
@endsection
