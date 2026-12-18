@extends('layouts.app')

@section('title', 'Purchase Order Details')

@section('content')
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

    $statusClass = $statusStyles[$purchaseOrder->status] ?? 'bg-slate-100 text-slate-700';
@endphp

<div class="space-y-6">

    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-800">{{ $purchaseOrder->order_number }}</h1>
                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
                    {{ ucwords(str_replace('_', ' ', $purchaseOrder->status)) }}
                </span>
            </div>
            <p class="mt-1 text-sm text-slate-500">Purchase order details, approval history and supplier order items.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('purchase-orders.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back
            </a>

            @if($purchaseOrder->canBeEdited() && auth()->user()->can('purchase-orders.update'))
                <a href="{{ route('purchase-orders.edit', $purchaseOrder) }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#0b2785]">
                    <i data-lucide="pencil" class="h-4 w-4"></i>
                    Edit Order
                </a>
            @endif
        </div>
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

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="font-semibold">Please correct the following:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Order Total</p>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ $purchaseOrder->currency }} {{ number_format((float) $purchaseOrder->grand_total, 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Including taxes and additional charges</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Ordered Quantity</p>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ number_format((float) $purchaseOrder->total_ordered_quantity, 3) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Total quantity across all items</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Received Quantity</p>
            <p class="mt-3 text-2xl font-bold text-emerald-700">
                {{ number_format((float) $purchaseOrder->total_received_quantity, 3) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Recorded as received so far</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Outstanding Quantity</p>
            <p class="mt-3 text-2xl font-bold text-amber-600">
                {{ number_format((float) $purchaseOrder->total_outstanding_quantity, 3) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Still awaiting receipt</p>
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Order Actions</h2>
            <p class="mt-1 text-sm text-slate-500">Available actions depend on the current order status and your permissions.</p>
        </div>

        <div class="flex flex-wrap gap-3 p-5">

            @if($purchaseOrder->canBeSubmitted() && auth()->user()->can('purchase-orders.submit'))
                <form method="POST" action="{{ route('purchase-orders.submit', $purchaseOrder) }}"
                      onsubmit="return confirm('Submit this purchase order for approval?');">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-lg bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-amber-700">
                        <i data-lucide="send" class="h-4 w-4"></i>
                        Submit for Approval
                    </button>
                </form>
            @endif

            @if($purchaseOrder->canBeApproved() && auth()->user()->can('purchase-orders.approve'))
                <form method="POST" action="{{ route('purchase-orders.approve', $purchaseOrder) }}"
                      class="flex flex-wrap items-center gap-2">
                    @csrf
                    <input type="text" name="approval_notes" maxlength="5000" placeholder="Approval notes (optional)"
                           class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    <button type="submit"
                            onclick="return confirm('Approve this purchase order?');"
                            class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                        <i data-lucide="check-circle" class="h-4 w-4"></i>
                        Approve
                    </button>
                </form>
            @endif

            @if($purchaseOrder->isPendingApproval() && auth()->user()->can('purchase-orders.reject'))
                <form method="POST" action="{{ route('purchase-orders.reject', $purchaseOrder) }}"
                      class="flex flex-wrap items-center gap-2">
                    @csrf
                    <input type="text" name="reason" maxlength="2000" required placeholder="Reason for rejection"
                           class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-1 focus:ring-red-500">
                    <button type="submit"
                            onclick="return confirm('Reject this purchase order?');"
                            class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700">
                        <i data-lucide="x-circle" class="h-4 w-4"></i>
                        Reject
                    </button>
                </form>
            @endif

            @if($purchaseOrder->canBeSent() && auth()->user()->can('purchase-orders.send'))
                <form method="POST" action="{{ route('purchase-orders.mark-sent', $purchaseOrder) }}"
                      class="flex flex-wrap items-center gap-2">
                    @csrf
                    <input type="text" name="supplier_reference" maxlength="100"
                           value="{{ old('supplier_reference', $purchaseOrder->supplier_reference) }}"
                           placeholder="Supplier reference (optional)"
                           class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#1034A6] focus:outline-none focus:ring-1 focus:ring-[#1034A6]">
                    <button type="submit"
                            onclick="return confirm('Mark this order as sent to the supplier?');"
                            class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                        <i data-lucide="mail" class="h-4 w-4"></i>
                        Mark as Sent
                    </button>
                </form>
            @endif

            @if($purchaseOrder->canBeCancelled() && auth()->user()->can('purchase-orders.cancel'))
                <form method="POST" action="{{ route('purchase-orders.cancel', $purchaseOrder) }}"
                      class="flex flex-wrap items-center gap-2">
                    @csrf
                    <input type="text" name="reason" maxlength="2000" required placeholder="Cancellation reason"
                           class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-1 focus:ring-red-500">
                    <button type="submit"
                            onclick="return confirm('Cancel this purchase order? This will not reverse any stock already received.');"
                            class="inline-flex items-center gap-2 rounded-lg border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-600 hover:bg-red-50">
                        <i data-lucide="ban" class="h-4 w-4"></i>
                        Cancel Order
                    </button>
                </form>
            @endif

            @if(
                !(
                    ($purchaseOrder->canBeSubmitted() && auth()->user()->can('purchase-orders.submit')) ||
                    ($purchaseOrder->canBeApproved() && auth()->user()->can('purchase-orders.approve')) ||
                    ($purchaseOrder->isPendingApproval() && auth()->user()->can('purchase-orders.reject')) ||
                    ($purchaseOrder->canBeSent() && auth()->user()->can('purchase-orders.send')) ||
                    ($purchaseOrder->canBeCancelled() && auth()->user()->can('purchase-orders.cancel'))
                )
            )
                <p class="text-sm text-slate-500">No additional actions are available for this order under your current permissions and its status.</p>
            @endif

        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">

        <div class="rounded-xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Supplier & Order Details</h2>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Supplier</p>
                    <p class="mt-1 font-semibold text-slate-800">{{ $purchaseOrder->supplier?->name ?? 'Supplier unavailable' }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ $purchaseOrder->supplier?->supplier_code ?? '' }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Supplier Reference</p>
                    <p class="mt-1 text-sm text-slate-700">{{ $purchaseOrder->supplier_reference ?: '—' }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Order Date</p>
                    <p class="mt-1 text-sm text-slate-700">{{ $purchaseOrder->order_date?->format('d M Y') ?? '—' }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Expected Delivery</p>
                    <p class="mt-1 text-sm text-slate-700">{{ $purchaseOrder->expected_delivery_date?->format('d M Y') ?? '—' }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Currency / Exchange Rate</p>
                    <p class="mt-1 text-sm text-slate-700">{{ $purchaseOrder->currency }} / {{ number_format((float) $purchaseOrder->exchange_rate, 6) }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Created By</p>
                    <p class="mt-1 text-sm text-slate-700">{{ $purchaseOrder->creator?->name ?? '—' }}</p>
                </div>

                <div class="sm:col-span-2">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Delivery Address</p>
                    <p class="mt-1 text-sm text-slate-700">{{ $purchaseOrder->delivery_address ?: '—' }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Delivery Contact</p>
                    <p class="mt-1 text-sm text-slate-700">{{ $purchaseOrder->delivery_contact_person ?: '—' }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ $purchaseOrder->delivery_contact_phone ?: '' }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Payment Terms</p>
                    <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $purchaseOrder->payment_terms ?: '—' }}</p>
                </div>

                <div class="sm:col-span-2">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Delivery Terms</p>
                    <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $purchaseOrder->delivery_terms ?: '—' }}</p>
                </div>

                @if($purchaseOrder->notes)
                    <div class="sm:col-span-2">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Supplier Notes</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $purchaseOrder->notes }}</p>
                    </div>
                @endif

                @if($purchaseOrder->internal_notes)
                    <div class="sm:col-span-2">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Internal Notes</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $purchaseOrder->internal_notes }}</p>
                    </div>
                @endif
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Order Summary</h2>
            </div>

            <div class="space-y-4 p-5 text-sm">
                <div class="flex justify-between gap-3">
                    <span class="text-slate-500">Subtotal</span>
                    <span class="font-medium text-slate-800">{{ $purchaseOrder->currency }} {{ number_format((float) $purchaseOrder->subtotal, 2) }}</span>
                </div>

                <div class="flex justify-between gap-3">
                    <span class="text-slate-500">Discount</span>
                    <span class="font-medium text-slate-800">{{ $purchaseOrder->currency }} {{ number_format((float) $purchaseOrder->discount_amount, 2) }}</span>
                </div>

                <div class="flex justify-between gap-3">
                    <span class="text-slate-500">Tax</span>
                    <span class="font-medium text-slate-800">{{ $purchaseOrder->currency }} {{ number_format((float) $purchaseOrder->tax_amount, 2) }}</span>
                </div>

                <div class="flex justify-between gap-3">
                    <span class="text-slate-500">Shipping</span>
                    <span class="font-medium text-slate-800">{{ $purchaseOrder->currency }} {{ number_format((float) $purchaseOrder->shipping_cost, 2) }}</span>
                </div>

                <div class="flex justify-between gap-3">
                    <span class="text-slate-500">Other Charges</span>
                    <span class="font-medium text-slate-800">{{ $purchaseOrder->currency }} {{ number_format((float) $purchaseOrder->other_charges, 2) }}</span>
                </div>

                <div class="border-t border-slate-200 pt-4">
                    <div class="flex justify-between gap-3">
                        <span class="font-semibold text-slate-800">Grand Total</span>
                        <span class="text-lg font-bold text-[#1034A6]">{{ $purchaseOrder->currency }} {{ number_format((float) $purchaseOrder->grand_total, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Ordered Medicines</h2>
            <p class="mt-1 text-sm text-slate-500">Quantities and prices recorded on this purchase order.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Medicine</th>
                        <th class="px-5 py-3 text-right font-semibold">Ordered</th>
                        <th class="px-5 py-3 text-right font-semibold">Received</th>
                        <th class="px-5 py-3 text-right font-semibold">Outstanding</th>
                        <th class="px-5 py-3 text-right font-semibold">Unit Price</th>
                        <th class="px-5 py-3 text-right font-semibold">Discount</th>
                        <th class="px-5 py-3 text-right font-semibold">Tax</th>
                        <th class="px-5 py-3 text-right font-semibold">Line Total</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse($purchaseOrder->items as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">{{ $item->medicine_name }}</p>
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ $item->medicine_code }}
                                    @if($item->strength) · {{ $item->strength }} @endif
                                    · {{ $item->unit }}
                                </p>
                                @if($item->description)
                                    <p class="mt-1 text-xs text-slate-500">{{ $item->description }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right text-slate-700">
                                {{ number_format((float) $item->ordered_quantity, 3) }}
                            </td>
                            <td class="px-5 py-4 text-right font-medium text-emerald-700">
                                {{ number_format((float) $item->received_quantity, 3) }}
                            </td>
                            <td class="px-5 py-4 text-right font-medium text-amber-700">
                                {{ number_format((float) $item->outstanding_quantity, 3) }}
                            </td>
                            <td class="px-5 py-4 text-right text-slate-700">
                                {{ $purchaseOrder->currency }} {{ number_format((float) $item->unit_price, 2) }}
                            </td>
                            <td class="px-5 py-4 text-right text-slate-700">
                                {{ number_format((float) $item->discount_amount, 2) }}
                            </td>
                            <td class="px-5 py-4 text-right text-slate-700">
                                {{ number_format((float) $item->tax_amount, 2) }}
                            </td>
                            <td class="px-5 py-4 text-right font-semibold text-slate-800">
                                {{ $purchaseOrder->currency }} {{ number_format((float) $item->line_total, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-sm text-slate-500">
                                No medicine items have been added to this purchase order.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($purchaseOrder->approval_notes || $purchaseOrder->rejection_reason || $purchaseOrder->cancellation_reason)
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold text-slate-800">Approval & Status Notes</h2>

            <div class="mt-4 space-y-4">
                @if($purchaseOrder->approval_notes)
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Approval Notes</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $purchaseOrder->approval_notes }}</p>
                    </div>
                @endif

                @if($purchaseOrder->rejection_reason)
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-red-500">Rejection Reason</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $purchaseOrder->rejection_reason }}</p>
                    </div>
                @endif

                @if($purchaseOrder->cancellation_reason)
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-red-500">Cancellation Reason</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $purchaseOrder->cancellation_reason }}</p>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-base font-semibold text-slate-800">Order Timeline</h2>

        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Created</p>
                <p class="mt-1 text-sm text-slate-700">{{ $purchaseOrder->created_at?->format('d M Y, h:i A') ?? '—' }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $purchaseOrder->creator?->name ?? '—' }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Submitted</p>
                <p class="mt-1 text-sm text-slate-700">{{ $purchaseOrder->submitted_at?->format('d M Y, h:i A') ?? '—' }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $purchaseOrder->submitter?->name ?? '—' }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Approved</p>
                <p class="mt-1 text-sm text-slate-700">{{ $purchaseOrder->approved_at?->format('d M Y, h:i A') ?? '—' }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $purchaseOrder->approver?->name ?? '—' }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Rejected</p>
                <p class="mt-1 text-sm text-slate-700">{{ $purchaseOrder->rejected_at?->format('d M Y, h:i A') ?? '—' }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $purchaseOrder->rejecter?->name ?? '—' }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Sent to Supplier</p>
                <p class="mt-1 text-sm text-slate-700">{{ $purchaseOrder->sent_at?->format('d M Y, h:i A') ?? '—' }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Completed</p>
                <p class="mt-1 text-sm text-slate-700">{{ $purchaseOrder->completed_at?->format('d M Y, h:i A') ?? '—' }}</p>
            </div>

            @if($purchaseOrder->cancelled_at)
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Cancelled</p>
                    <p class="mt-1 text-sm text-slate-700">{{ $purchaseOrder->cancelled_at->format('d M Y, h:i A') }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $purchaseOrder->canceller?->name ?? '—' }}</p>
                </div>
            @endif
        </div>
    </div>

</div>
@endsection
