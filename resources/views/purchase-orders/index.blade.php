@extends('layouts.app')

@section('title', 'Purchase Orders')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Purchase Orders</h1>
            <p class="mt-1 text-sm text-slate-500">Create, review and track orders placed with pharmacy suppliers.</p>
        </div>

        @can('purchase-orders.create')
            <a href="{{ route('purchase-orders.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Create Purchase Order
            </a>
        @endcan
    </div>

    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Orders</p>
                <i data-lucide="file-text" class="h-5 w-5 text-slate-400"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">{{ number_format($totalOrders) }}</p>
            <p class="mt-1 text-xs text-slate-400">All purchase orders</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Awaiting Approval</p>
                <i data-lucide="clock" class="h-5 w-5 text-amber-500"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">{{ number_format($pendingApprovalOrders) }}</p>
            <p class="mt-1 text-xs text-slate-400">Submitted for review</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Approved / Sent</p>
                <i data-lucide="send" class="h-5 w-5 text-blue-500"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">{{ number_format($approvedOrders) }}</p>
            <p class="mt-1 text-xs text-slate-400">Orders approved or sent to suppliers</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Receiving</p>
                <i data-lucide="package-check" class="h-5 w-5 text-emerald-500"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">{{ number_format($receivingOrders) }}</p>
            <p class="mt-1 text-xs text-slate-400">Partially or fully received</p>
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <form method="GET" action="{{ route('purchase-orders.index') }}" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-3">
                <div class="xl:col-span-2">
                    <label for="search" class="mb-1 block text-sm font-medium text-slate-700">Search</label>
                    <input type="text" name="search" id="search"
                           value="{{ request('search') }}"
                           placeholder="Order number, supplier or reference..."
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>

                <div>
                    <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                    <select name="status" id="status"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All statuses</option>
                        @foreach(['draft', 'pending_approval', 'approved', 'rejected', 'sent', 'partially_received', 'received', 'completed', 'cancelled'] as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>
                                {{ ucwords(str_replace('_', ' ', $status)) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="supplier_id" class="mb-1 block text-sm font-medium text-slate-700">Supplier</label>
                    <select name="supplier_id" id="supplier_id"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                        <option value="">All suppliers</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((string) request('supplier_id') === (string) $supplier->id)>
                                {{ $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#0b2785]">
                        <i data-lucide="search" class="h-4 w-4"></i>
                        Filter
                    </button>
                    <a href="{{ route('purchase-orders.index') }}"
                       class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">
                        Reset
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="date_from" class="mb-1 block text-sm font-medium text-slate-700">Order date from</label>
                    <input type="date" name="date_from" id="date_from" value="{{ request('date_from') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>
                <div>
                    <label for="date_to" class="mb-1 block text-sm font-medium text-slate-700">Order date to</label>
                    <input type="date" name="date_to" id="date_to" value="{{ request('date_to') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                </div>
            </div>
        </form>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-200 p-5">
            <div>
                <h2 class="text-base font-semibold text-slate-800">Purchase Order Register</h2>
                <p class="mt-1 text-sm text-slate-500">A record of supplier orders and their receiving progress.</p>
            </div>
            <div class="text-sm text-slate-500">
                Total order value:
                <span class="font-semibold text-slate-800">KSh {{ number_format((float) $totalOrderValue, 2) }}</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1050px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Order</th>
                        <th class="px-5 py-3 font-semibold">Supplier</th>
                        <th class="px-5 py-3 font-semibold">Order Date</th>
                        <th class="px-5 py-3 font-semibold">Expected Delivery</th>
                        <th class="px-5 py-3 text-right font-semibold">Items</th>
                        <th class="px-5 py-3 text-right font-semibold">Order Total</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 text-right font-semibold">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse($purchaseOrders as $order)
                        @php
                            $statusStyles = [
                                'draft' => 'bg-slate-100 text-slate-700',
                                'pending_approval' => 'bg-amber-100 text-amber-700',
                                'approved' => 'bg-blue-100 text-blue-700',
                                'rejected' => 'bg-red-100 text-red-700',
                                'sent' => 'bg-indigo-100 text-indigo-700',
                                'partially_received' => 'bg-orange-100 text-orange-700',
                                'received' => 'bg-emerald-100 text-emerald-700',
                                'completed' => 'bg-green-100 text-green-700',
                                'cancelled' => 'bg-red-100 text-red-700',
                            ];
                            $statusClass = $statusStyles[$order->status] ?? 'bg-slate-100 text-slate-700';
                        @endphp

                        <tr class="transition-colors duration-150 hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <a href="{{ route('purchase-orders.show', $order) }}"
                                   class="font-semibold text-[#1034A6] hover:underline">
                                    {{ $order->order_number }}
                                </a>
                                @if($order->supplier_reference)
                                    <p class="mt-1 text-xs text-slate-400">Ref: {{ $order->supplier_reference }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-800">{{ $order->supplier?->name ?? 'Supplier unavailable' }}</p>
                                <p class="mt-1 text-xs text-slate-400">{{ $order->supplier?->supplier_code ?? '' }}</p>
                            </td>
                            <td class="px-5 py-4 text-slate-600">
                                {{ $order->order_date?->format('d M Y') ?? '—' }}
                            </td>
                            <td class="px-5 py-4 text-slate-600">
                                {{ $order->expected_delivery_date?->format('d M Y') ?? '—' }}
                                @if($order->is_overdue)
                                    <span class="mt-1 block text-xs font-medium text-red-600">Overdue</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right text-slate-600">
                                {{ number_format($order->items_count ?? $order->items->count()) }}
                            </td>
                            <td class="px-5 py-4 text-right font-semibold text-slate-800">
                                {{ $order->currency }} {{ number_format((float) $order->grand_total, 2) }}
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClass }}">
                                    {{ ucwords(str_replace('_', ' ', $order->status)) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('purchase-orders.show', $order) }}"
                                   class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:border-[#1034A6] hover:text-[#1034A6]">
                                    View
                                    <i data-lucide="arrow-up-right" class="h-3.5 w-3.5"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                                    <i data-lucide="file-search" class="h-6 w-6 text-slate-400"></i>
                                </div>
                                <p class="mt-3 font-semibold text-slate-700">No purchase orders found</p>
                                <p class="mt-1 text-sm text-slate-500">Create a purchase order or adjust your search filters.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($purchaseOrders->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $purchaseOrders->withQueryString()->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
