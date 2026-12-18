@extends('layouts.app')

@section('title', 'Edit Purchase Order')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Edit Purchase Order</h1>
            <p class="mt-1 text-sm text-slate-500">
                Update order {{ $purchaseOrder->order_number }} before it is submitted for approval.
            </p>
        </div>

        <a href="{{ route('purchase-orders.show', $purchaseOrder) }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to Order
        </a>
    </div>

    <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        Editing is available while the purchase order is in draft or rejected status. Saving changes returns it to draft.
    </div>

    <form method="POST" action="{{ route('purchase-orders.update', $purchaseOrder) }}">
        @csrf
        @method('PUT')
        @include('purchase-orders._form')
    </form>

</div>
@endsection
