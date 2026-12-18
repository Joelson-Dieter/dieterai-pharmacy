@extends('layouts.app')

@section('title', 'Edit Medicine Category')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Edit Medicine Category</h1>
            <p class="mt-1 text-sm text-slate-500">
                Update the details for {{ $category->name }}.
            </p>
        </div>

        <a href="{{ route('medicine-categories.show', $category) }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Category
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

    <form method="POST" action="{{ route('medicine-categories.update', $category) }}">
        @csrf
        @method('PUT')

        @include('medicine-categories._form', [
            'category' => $category,
            'submitLabel' => 'Save Changes',
        ])
    </form>
</div>
@endsection
