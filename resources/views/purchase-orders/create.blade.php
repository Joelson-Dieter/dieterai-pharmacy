@extends('layouts.app')

@section('title', 'Create Purchase Order')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Create Purchase Order</h1>
            <p class="mt-1 text-sm text-slate-500">Prepare a new medicine order for a registered supplier.</p>
        </div>

        <a href="{{ route('purchase-orders.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Purchase Orders
        </a>
    </div>

    <form method="POST" action="{{ route('purchase-orders.store') }}">
        @csrf
        @include('purchase-orders._form')
    </form>

</div>
@endsection
