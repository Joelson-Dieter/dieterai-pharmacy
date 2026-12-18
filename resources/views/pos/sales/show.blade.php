@extends('layouts.app')

@section('title', 'Point of Sale')

@section('content')
@php
    $subtotal = (float) $sale->subtotal;
    $discount = (float) $sale->discount_amount;
    $tax = (float) $sale->tax_amount;
    $total = (float) $sale->total_amount;
    $paid = (float) $sale->amount_paid;
    $balance = (float) $sale->balance_due;

    $isDraft = $sale->sale_status === 'draft';
    $isCompleted = $sale->sale_status === 'completed';
    $isCredit = $sale->sale_status === 'credit';
    $isVoided = $sale->sale_status === 'voided';

    $isOutstandingCredit = ($isCredit || $isCompleted) && $balance > 0;
    $isCreditSale = $isCredit || ($isCompleted && $balance > 0);
    $canPrintReceipt = $isCompleted || $isCreditSale;

    $displayStatus = $isOutstandingCredit ? 'Credit' : ucfirst($sale->sale_status);

    $money = fn ($amount) => 'KSh ' . number_format((float) $amount, 2);

    $itemCount = $sale->items->count();
    $unitCount = $sale->items->sum('quantity');
    $customer = $sale->customer;

    $customerName = $customer
        ? collect([
            $customer->first_name ?? null,
            $customer->middle_name ?? null,
            $customer->last_name ?? null,
        ])->filter(fn ($part) => filled($part))->implode(' ')
        : 'Walk-in Customer';

    $customerName = $customerName ?: 'Walk-in Customer';
    $customerAllowsCredit = (bool) ($customer->allow_credit ?? false);
    $customerCreditLimit = (float) ($customer->credit_limit ?? 0);
@endphp

<div class="pos-page">

    <div class="pos-header">
        <div>
            <div class="pos-breadcrumb">
                <a href="{{ route('pos.sales.index') }}">POS Sales</a>
                <span>/</span>
                <span>Sale Details</span>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <h1 class="pos-title">Point of Sale</h1>
                <span class="status-badge {{ $isDraft ? 'status-draft' : '' }} {{ $isCompleted ? 'status-completed' : '' }} {{ $isOutstandingCredit ? 'status-credit' : '' }} {{ $isVoided ? 'status-voided' : '' }}">
                    {{ $displayStatus }}
                </span>
            </div>

            <p class="pos-subtitle">Process medicine sales, manage payments and update pharmacy stock.</p>
        </div>

        <div class="pos-header-actions">
            <div class="sale-reference">
                <span>SALE NO.</span>
                <strong>{{ $sale->sale_number }}</strong>
            </div>

            <a href="{{ route('pos.sales.index') }}" class="pos-btn pos-btn-light">
                <i data-lucide="history"></i> Sales History
            </a>

            @if($canPrintReceipt)
                <button type="button" onclick="window.print()" class="pos-btn pos-btn-primary">
                    <i data-lucide="printer"></i> Print Receipt
                </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="pos-alert pos-alert-success">
            <i data-lucide="check-circle"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="pos-alert pos-alert-error">
            <i data-lucide="alert-circle"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="pos-alert pos-alert-error">
            <i data-lucide="alert-triangle"></i>
            <div>
                <strong>Please correct the following:</strong>
                <ul class="list-disc pl-5 mt-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="pos-info-grid">
        <div class="pos-info-card">
            <div class="pos-info-icon teal"><i data-lucide="receipt"></i></div>
            <div><span>Sale Number</span><strong>{{ $sale->sale_number }}</strong></div>
        </div>

        <div class="pos-info-card">
            <div class="pos-info-icon blue"><i data-lucide="user-round"></i></div>
            <div><span>Cashier</span><strong>{{ $sale->creator?->name ?? auth()->user()->name }}</strong></div>
        </div>

        <div class="pos-info-card">
            <div class="pos-info-icon violet"><i data-lucide="calendar-clock"></i></div>
            <div>
                <span>Transaction Date</span>
                <strong>{{ ($sale->sold_at ?? $sale->created_at)?->format('d M Y, h:i A') ?? '—' }}</strong>
            </div>
        </div>
    </div>

    @if($isOutstandingCredit)
        <div class="credit-notice">
            <i data-lucide="clock-3"></i>
            <div>
                <strong>Credit Sale</strong>
                <span>
                    This sale has an outstanding balance of {{ $money($balance) }}.
                    Record an additional payment below. The sale will become completed
                    automatically when the full balance is paid.
                </span>
            </div>
        </div>
    @endif

    @if($isDraft)
        <section class="pos-card pos-search-card">
            <div class="pos-section-heading">
                <div class="pos-heading-icon"><i data-lucide="pill"></i></div>
                <div>
                    <h2>Search Medicine</h2>
                    <p>Search by medicine name, generic name or barcode.</p>
                </div>
            </div>

            <div class="pos-search-area">
                <div class="pos-search-input-wrap">
                    <i data-lucide="search"></i>
                    <input type="search" id="medicine-search" autocomplete="off"
                           placeholder="Search medicine or scan barcode...">
                    <span class="search-shortcut">Search</span>
                </div>

                <div id="search-status" class="search-status hidden"></div>
                <div id="medicine-results" class="medicine-results hidden"></div>

                <p class="pos-helper">
                    <i data-lucide="info"></i>
                    Type at least 2 characters to search. Click a result to add it to cart.
                </p>
            </div>
        </section>
    @endif

    <div class="pos-main-grid">
        <div class="pos-main-column">

            <section class="pos-card">
                <div class="pos-card-header">
                    <div>
                        <h2>Sale Items</h2>
                        <p>Review medicines added to this transaction.</p>
                    </div>

                    <div class="pos-counts">
                        <span class="count-pill">
                            <i data-lucide="list"></i>
                            {{ $itemCount }} {{ $itemCount === 1 ? 'item' : 'items' }}
                        </span>
                        <span class="count-pill count-pill-teal">
                            <i data-lucide="package"></i>
                            {{ number_format((float) $unitCount, 3) }} units
                        </span>
                    </div>
                </div>

                @if($sale->items->isNotEmpty())
                    <div class="pos-table-wrap">
                        <table class="pos-table">
                            <thead>
                                <tr>
                                    <th>Medicine</th>
                                    <th>Batch</th>
                                    <th>Expiry</th>
                                    <th class="text-right">Price</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-right">Discount</th>
                                    <th class="text-right">Total</th>
                                    @if($isDraft)<th></th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($sale->items as $item)
                                    <tr>
                                        <td>
                                            <div class="medicine-name">
                                                {{ $item->medicine_name ?: $item->medicine?->name ?: 'Unknown Medicine' }}
                                            </div>
                                            <div class="medicine-code">{{ $item->medicine_code ?: '—' }}</div>
                                        </td>
                                        <td><span class="table-secondary">{{ $item->inventoryBatch?->batch_number ?? '—' }}</span></td>
                                        <td><span class="table-secondary">{{ $item->inventoryBatch?->expiry_date?->format('d M Y') ?? '—' }}</span></td>
                                        <td class="text-right whitespace-nowrap">{{ $money($item->unit_price) }}</td>
                                        <td class="text-center">
                                            @if($isDraft)
                                                <form action="{{ route('pos.sales.items.update', [$sale, $item]) }}"
                                                      method="POST" class="quantity-form">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="number" name="quantity" min="0.001"
                                                           step="0.001" value="{{ $item->quantity }}" required>
                                                    <button type="submit" title="Update quantity">
                                                        <i data-lucide="check"></i>
                                                    </button>
                                                </form>
                                            @else
                                                {{ number_format((float) $item->quantity, 3) }}
                                            @endif
                                        </td>
                                        <td class="text-right whitespace-nowrap">{{ $money($item->discount_amount) }}</td>
                                        <td class="text-right font-bold whitespace-nowrap">{{ $money($item->line_total) }}</td>

                                        @if($isDraft)
                                            <td class="text-right">
                                                <form action="{{ route('pos.sales.items.destroy', [$sale, $item]) }}"
                                                      method="POST"
                                                      onsubmit="return confirm('Remove this medicine from the sale?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="remove-item-btn" title="Remove item">
                                                        <i data-lucide="trash-2"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="pos-empty-state">
                        <div class="empty-icon"><i data-lucide="shopping-basket"></i></div>
                        <h3>No medicines added</h3>
                        <p>Search for a medicine above to begin the sale.</p>
                    </div>
                @endif
            </section>

            <section class="pos-card">
                <div class="pos-card-header">
                    <div>
                        <h2>Customer / Patient</h2>
                        <p>Attach a customer to this sale or process it as a walk-in transaction.</p>
                    </div>
                    <div class="pos-heading-icon"><i data-lucide="users"></i></div>
                </div>

                @if($isDraft)
                    <form action="{{ route('pos.sales.details.update', $sale) }}"
                          method="POST" class="customer-selection-form">
                        @csrf
                        @method('PATCH')

                        <div class="customer-selection-field">
                            <label for="customer_id">Select Customer</label>
                            <select name="customer_id" id="customer_id">
                                <option value="">Walk-in Customer</option>
                                @foreach($customers ?? [] as $availableCustomer)
                                    @php
                                        $availableCustomerName = collect([
                                            $availableCustomer->first_name ?? null,
                                            $availableCustomer->middle_name ?? null,
                                            $availableCustomer->last_name ?? null,
                                        ])->filter(fn ($part) => filled($part))->implode(' ');

                                        $availableCustomerName = $availableCustomerName ?: 'Unnamed Customer';

                                        $customerDetails = array_filter([
                                            $availableCustomer->code ?? null,
                                            $availableCustomer->phone ?? null,
                                        ]);
                                    @endphp
                                    <option value="{{ $availableCustomer->id }}"
                                        {{ (string) old('customer_id', $sale->customer_id) === (string) $availableCustomer->id ? 'selected' : '' }}>
                                        {{ $availableCustomerName }}
                                        @if(count($customerDetails))
                                            — {{ implode(' | ', $customerDetails) }}
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                            <small>Select an existing customer or leave as Walk-in Customer.</small>
                        </div>

                        <div class="customer-selection-actions">
                            <button type="submit" class="pos-btn pos-btn-primary">
                                <i data-lucide="user-check"></i> Save Customer
                            </button>
                        </div>
                    </form>
                @endif

                <div class="customer-summary">
                    <div class="customer-avatar"><i data-lucide="user-round"></i></div>
                    <div class="customer-summary-details">
                        <span>Current sale customer</span>
                        <strong>{{ $customerName }}</strong>
                        <small>
                            @if($customer)
                                {{ $customer->code ?? 'Customer ID: '.$sale->customer_id }}
                                @if($customer->phone) · {{ $customer->phone }} @endif
                            @else
                                This is a normal walk-in sale. No customer is attached.
                            @endif
                        </small>
                    </div>
                    <span class="customer-type-badge">{{ $customer ? 'Customer' : 'Walk-in' }}</span>
                </div>

                @if($customer)
                    <div class="customer-credit-information">
                        <div>
                            <span>Credit eligibility</span>
                            <strong class="{{ $customerAllowsCredit ? 'credit-enabled' : 'credit-disabled' }}">
                                {{ $customerAllowsCredit ? 'Credit enabled' : 'Credit not enabled' }}
                            </strong>
                        </div>
                        <div>
                            <span>Credit limit</span>
                            <strong>{{ $money($customerCreditLimit) }}</strong>
                        </div>
                    </div>
                @endif

                @if($isDraft)
                    <form action="{{ route('pos.sales.details.update', $sale) }}"
                          method="POST" class="pos-notes-form">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="customer_id" value="{{ $sale->customer_id }}">
                        <label for="sale-notes">Sale Notes</label>
                        <textarea name="notes" id="sale-notes" rows="2" maxlength="2000"
                                  placeholder="Optional notes about this sale...">{{ old('notes', $sale->notes) }}</textarea>
                        <div class="notes-footer">
                            <span>Optional notes about this transaction.</span>
                            <button type="submit" class="pos-btn pos-btn-light">
                                <i data-lucide="save"></i> Save Notes
                            </button>
                        </div>
                    </form>
                @else
                    <div class="saved-notes">
                        <span>Sale Notes</span>
                        <p>{{ $sale->notes ?: 'No sale notes.' }}</p>
                    </div>
                @endif
            </section>
        </div>

        <aside class="pos-side-column">

            <section class="pos-card summary-card">
                <div class="pos-card-header">
                    <div><h2>Sale Summary</h2><p>Transaction breakdown</p></div>
                    <div class="pos-heading-icon"><i data-lucide="calculator"></i></div>
                </div>

                <div class="summary-lines">
                    <div><span>Items</span><strong>{{ $itemCount }}</strong></div>
                    <div><span>Subtotal</span><strong>{{ $money($subtotal) }}</strong></div>
                    <div><span>Sale Discount</span><strong class="discount-value">- {{ $money($discount) }}</strong></div>
                    <div><span>Tax</span><strong>{{ $money($tax) }}</strong></div>
                </div>

                <div class="summary-total">
                    <span>Total</span><strong>{{ $money($total) }}</strong>
                </div>

                <div class="summary-payment-lines">
                    <div><span>Amount Paid</span><strong class="paid-value">{{ $money($paid) }}</strong></div>
                    <div><span>Balance Due</span><strong class="balance-value">{{ $money($balance) }}</strong></div>
                </div>
            </section>

            @if($isDraft)
                <section class="pos-card payment-card">
                    <div class="pos-card-header">
                        <div><h2>Payment</h2><p>Record cash, card or bank payments.</p></div>
                        <div class="pos-heading-icon"><i data-lucide="credit-card"></i></div>
                    </div>

                    <form action="{{ route('pos.sales.complete', $sale) }}"
                          method="POST" id="complete-sale-form">
                        @csrf

                        <div class="payment-field">
                            <label for="payment-method">Payment Method</label>
                            <select name="payments[0][method]" id="payment-method">
                                <option value="">No Payment — Credit Sale</option>
                                <option value="cash" {{ old('payments.0.method') === 'cash' ? 'selected' : '' }}>Cash</option>
                                <option value="card" {{ old('payments.0.method') === 'card' ? 'selected' : '' }}>Card</option>
                                <option value="bank_transfer" {{ old('payments.0.method') === 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                                <option value="other" {{ old('payments.0.method') === 'other' ? 'selected' : '' }}>Other</option>
                            </select>
                            <small>M-Pesa payments must be confirmed through STK Push below.</small>
                        </div>

                        <div class="payment-field">
                            <label for="payment-amount">Amount Received (KES)</label>
                            <div class="amount-input-wrap">
                                <span>KES</span>
                                <input type="number" name="payments[0][amount]" id="payment-amount"
                                       min="0.01" max="{{ $total }}" step="0.01"
                                       value="{{ old('payments.0.amount') }}"
                                       placeholder="Enter actual amount received">
                            </div>
                            <small>Leave blank for an unpaid credit sale.</small>
                        </div>

                        <div class="payment-field">
                            <label for="payment-reference">
                                Transaction Reference
                                <span id="payment-reference-required" class="text-red-500 hidden">*</span>
                            </label>
                            <input type="text" name="payments[0][reference]" id="payment-reference"
                                   maxlength="150" value="{{ old('payments.0.reference') }}"
                                   placeholder="Optional reference">
                            <small id="payment-reference-hint">Required for bank transfer only.</small>
                        </div>

                        <div class="payment-field">
                            <label for="payment-notes">Payment Notes</label>
                            <textarea name="payments[0][notes]" id="payment-notes" rows="2"
                                      maxlength="1000" placeholder="Optional payment notes...">{{ old('payments.0.notes') }}</textarea>
                        </div>

                        <div class="payment-hint">
                            <i data-lucide="info"></i>
                            <span>
                                Leave the payment method and amount blank to record an unpaid
                                Credit Sale. A partial payment leaves an outstanding balance.
                            </span>
                        </div>

                        <button type="submit" class="complete-sale-btn"
                                onclick="return confirm('Process this sale and deduct the allocated stock? Any unpaid balance will be recorded as a Credit Sale.')">
                            <i data-lucide="check-circle"></i> Complete Sale
                        </button>
                    </form>
                </section>

                <section class="pos-card payment-card stk-card">
                    <div class="pos-card-header">
                        <div>
                            <h2>M-Pesa STK Push</h2>
                            <p>Send a payment prompt to the customer's phone.</p>
                        </div>
                        <div class="pos-heading-icon"><i data-lucide="smartphone"></i></div>
                    </div>

                    <div class="stk-explanation">
                        The customer will receive an M-Pesa prompt and enter their PIN.
                        The sale is updated only after payment confirmation from Safaricom.
                    </div>

                    <form action="{{ route('pos.sales.mpesa.initiate', $sale) }}" method="POST">
                        @csrf

                        <div class="payment-field">
                            <label for="stk-phone">Customer M-Pesa Phone Number</label>
                            <input type="tel" name="phone_number" id="stk-phone"
                                   value="{{ old('phone_number', $customer?->phone) }}"
                                   placeholder="07XXXXXXXX or 2547XXXXXXXX"
                                   maxlength="20" autocomplete="tel" required>
                        </div>

                        <div class="payment-field">
                            <label for="stk-amount">Amount to Request (KES)</label>
                            <input type="number" name="amount" id="stk-amount"
                                   min="1" max="{{ $total }}" step="1"
                                   value="{{ old('amount', $total) }}"
                                   required>
                            <small>Enter a whole-KSh amount not exceeding the sale total.</small>
                        </div>

                        <button type="submit" class="complete-sale-btn stk-button"
                                onclick="return confirm('Send an M-Pesa payment request to this phone number?')">
                            <i data-lucide="smartphone"></i> Send STK Push
                        </button>
                    </form>
                </section>
            @endif

            @if($isOutstandingCredit)
                <section class="pos-card payment-card">
                    <div class="pos-card-header">
                        <div><h2>Receive Credit Payment</h2><p>Collect a manual payment against this Credit Sale.</p></div>
                        <div class="pos-heading-icon"><i data-lucide="wallet"></i></div>
                    </div>

                    <div class="outstanding-balance">
                        Outstanding Credit <strong>{{ $money($balance) }}</strong>
                    </div>

                    <form action="{{ route('pos.sales.payments.store', $sale) }}" method="POST">
                        @csrf

                        <div class="payment-field">
                            <label for="additional-payment-method">Payment Method</label>
                            <select name="method" id="additional-payment-method" required>
                                <option value="cash">Cash</option>
                                <option value="card">Card</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="other">Other</option>
                            </select>
                        </div>

                        <div class="payment-field">
                            <label for="additional-payment-amount">Amount (KES)</label>
                            <input type="number" name="amount" id="additional-payment-amount"
                                   min="0.01" max="{{ $balance }}" step="0.01" required
                                   placeholder="Enter amount">
                        </div>

                        <div class="payment-field">
                            <label for="additional-payment-reference">
                                Transaction Reference
                                <span id="additional-payment-reference-required" class="text-red-500 hidden">*</span>
                            </label>
                            <input type="text" name="reference" id="additional-payment-reference"
                                   maxlength="150" placeholder="Optional reference">
                            <small id="additional-payment-reference-hint">Required for bank transfer only.</small>
                        </div>

                        <div class="payment-field">
                            <label for="additional-payment-notes">Notes</label>
                            <textarea name="notes" id="additional-payment-notes" rows="2"
                                      maxlength="1000" placeholder="Optional notes..."></textarea>
                        </div>

                        <button type="submit" class="complete-sale-btn"
                                onclick="return confirm('Record this payment against the Credit Sale?')">
                            <i data-lucide="wallet"></i> Record Credit Payment
                        </button>
                    </form>
                </section>

                <section class="pos-card payment-card stk-card">
                    <div class="pos-card-header">
                        <div><h2>M-Pesa STK Push</h2><p>Collect the outstanding balance by phone.</p></div>
                        <div class="pos-heading-icon"><i data-lucide="smartphone"></i></div>
                    </div>

                    <div class="outstanding-balance">
                        Outstanding Credit <strong>{{ $money($balance) }}</strong>
                    </div>

                    <div class="stk-explanation">
                        The customer enters their M-Pesa PIN. The outstanding balance
                        changes only after Safaricom confirms the payment.
                    </div>

                    <form action="{{ route('pos.sales.mpesa.initiate', $sale) }}" method="POST">
                        @csrf

                        <div class="payment-field">
                            <label for="credit-stk-phone">Customer M-Pesa Phone Number</label>
                            <input type="tel" name="phone_number" id="credit-stk-phone"
                                   value="{{ old('phone_number', $customer?->phone) }}"
                                   placeholder="07XXXXXXXX or 2547XXXXXXXX"
                                   maxlength="20" autocomplete="tel" required>
                        </div>

                        <div class="payment-field">
                            <label for="credit-stk-amount">Amount to Request (KES)</label>
                            <input type="number" name="amount" id="credit-stk-amount"
                                   min="1" max="{{ $balance }}" step="1"
                                   value="{{ old('amount', $balance) }}" required>
                            <small>Enter a whole-KSh amount not exceeding the outstanding balance.</small>
                        </div>

                        <button type="submit" class="complete-sale-btn stk-button"
                                onclick="return confirm('Send an M-Pesa payment request for this credit balance?')">
                            <i data-lucide="smartphone"></i> Send STK Push
                        </button>
                    </form>
                </section>
            @endif
        </aside>
    </div>

    @if($sale->payments->isNotEmpty())
        <section class="pos-card history-card">
            <div class="pos-card-header">
                <div><h2>Payment History</h2><p>Payments and payment requests against this sale.</p></div>
                <div class="pos-heading-icon"><i data-lucide="history"></i></div>
            </div>

            <div class="pos-table-wrap">
                <table class="pos-table">
                    <thead>
                        <tr>
                            <th>Payment Number</th>
                            <th>Method</th>
                            <th>Status</th>
                            <th>Phone / Reference</th>
                            <th>Received By</th>
                            <th>Date</th>
                            <th class="text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sale->payments as $payment)
                            @php
                                $paymentStatus = $payment->payment_status ?? 'completed';
                                $paymentStatusLabel = ucfirst(str_replace('_', ' ', $paymentStatus));
                            @endphp
                            <tr>
                                <td class="font-semibold">{{ $payment->payment_number }}</td>
                                <td>{{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}</td>
                                <td>
                                    <span class="payment-status-badge payment-status-{{ $paymentStatus }}">
                                        {{ $paymentStatusLabel }}
                                    </span>
                                </td>
                                <td>
                                    @if($payment->payer_reference)
                                        <div>{{ $payment->payer_reference }}</div>
                                    @endif
                                    <div>{{ $payment->transaction_reference ?: '—' }}</div>
                                </td>
                                <td>{{ $payment->receiver?->name ?? '—' }}</td>
                                <td>{{ $payment->paid_at?->format('d M Y, h:i A') ?? '—' }}</td>
                                <td class="text-right font-bold">{{ $money($payment->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if($sale->auditLogs->isNotEmpty())
        <section class="pos-card history-card">
            <div class="pos-card-header">
                <div><h2>Sale Activity</h2><p>Transaction activity and audit history.</p></div>
                <div class="pos-heading-icon"><i data-lucide="activity"></i></div>
            </div>

            <div class="activity-list">
                @foreach($sale->auditLogs as $log)
                    <div class="activity-row">
                        <div>
                            <strong>{{ ucfirst(str_replace('_', ' ', $log->event ?? 'Activity')) }}</strong>
                            <span>{{ $log->performer?->name ?? 'System' }}</span>
                        </div>
                        <time>{{ $log->performed_at?->format('d M Y, h:i A') ?? '—' }}</time>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    function configurePaymentReference(methodId, referenceId, requiredId, hintId) {
        const method = document.getElementById(methodId);
        const reference = document.getElementById(referenceId);
        const required = document.getElementById(requiredId);
        const hint = document.getElementById(hintId);

        if (!method || !reference) return;

        function updateReferenceRequirement() {
            const selectedMethod = method.value;
            const referenceRequired = selectedMethod === 'bank_transfer';

            reference.required = referenceRequired;

            if (required) {
                required.classList.toggle('hidden', !referenceRequired);
            }

            if (hint) {
                switch (selectedMethod) {
                    case 'bank_transfer':
                        hint.textContent = 'Enter the bank transaction reference. This field is required.';
                        break;
                    case 'cash':
                        hint.textContent = 'No transaction reference is required for cash payments.';
                        break;
                    case 'card':
                        hint.textContent = 'Card transaction reference is optional.';
                        break;
                    case 'other':
                        hint.textContent = 'Transaction reference is optional for this payment method.';
                        break;
                    default:
                        hint.textContent = 'Leave the payment method blank for an unpaid credit sale.';
                }
            }

            if (selectedMethod === 'cash' || selectedMethod === '') {
                reference.value = '';
            }

            reference.placeholder = selectedMethod === 'bank_transfer'
                ? 'Enter bank transaction reference'
                : 'Optional reference';
        }

        method.addEventListener('change', updateReferenceRequirement);
        updateReferenceRequirement();
    }

    configurePaymentReference(
        'payment-method',
        'payment-reference',
        'payment-reference-required',
        'payment-reference-hint'
    );

    configurePaymentReference(
        'additional-payment-method',
        'additional-payment-reference',
        'additional-payment-reference-required',
        'additional-payment-reference-hint'
    );

    const searchInput = document.getElementById('medicine-search');
    const resultsBox = document.getElementById('medicine-results');
    const statusBox = document.getElementById('search-status');

    if (!searchInput || !resultsBox || !statusBox) return;

    let searchTimer = null;
    let activeRequest = null;

    const searchUrl = @json(route('pos.sales.medicines.search'));
    const csrfToken = @json(csrf_token());

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (character) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[character];
        });
    }

    function money(value) {
        return 'KSh ' + Number(value || 0).toLocaleString('en-KE', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function setStatus(message, visible = true) {
        statusBox.textContent = message;
        statusBox.classList.toggle('hidden', !visible);
    }

    function renderResults(items) {
        if (!items.length) {
            resultsBox.innerHTML = '<div class="p-5 text-center text-sm text-slate-500">No eligible medicines found.</div>';
            resultsBox.classList.remove('hidden');
            return;
        }

        resultsBox.innerHTML = items.map(function (item) {
            const canSell = item.can_sell === true;
            const description = [item.generic_name, item.strength, item.dosage_form]
                .filter(Boolean).join(' · ');

            const expiry = item.expiry_date
                ? new Date(item.expiry_date + 'T00:00:00').toLocaleDateString('en-KE')
                : 'Not specified';

            return `
                <div class="medicine-result">
                    <div class="medicine-result-details">
                        <strong>${escapeHtml(item.medicine_name)}</strong>
                        <span>${escapeHtml(description)}</span>
                        <small>Code: ${escapeHtml(item.medicine_code)} · Batch: ${escapeHtml(item.batch_number)}</small>
                        <small>Expiry: ${escapeHtml(expiry)} · Available: ${escapeHtml(item.available_quantity)}</small>
                    </div>
                    <div class="medicine-result-action">
                        <div class="medicine-result-price">
                            <strong>${money(item.selling_price)}</strong>
                            <span class="${canSell ? 'available-text' : 'unavailable-text'}">
                                ${canSell ? 'Available' : escapeHtml(item.price_issue || 'Not available for sale')}
                            </span>
                        </div>
                        ${
                            canSell
                            ? `<form action="{{ route('pos.sales.items.store', $sale) }}" method="POST" class="add-medicine-form">
                                <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}">
                                <input type="hidden" name="medicine_id" value="${Number(item.medicine_id)}">
                                <input type="hidden" name="batch_id" value="${Number(item.batch_id)}">
                                <input type="number" name="quantity" value="1" min="0.001"
                                       max="${Number(item.available_quantity)}" step="0.001" required>
                                <button type="submit"><i data-lucide="plus"></i> Add</button>
                            </form>`
                            : `<span class="unavailable-text">Unavailable</span>`
                        }
                    </div>
                </div>
            `;
        }).join('');

        resultsBox.classList.remove('hidden');

        if (window.lucide) window.lucide.createIcons();
    }

    searchInput.addEventListener('input', function () {
        const query = searchInput.value.trim();
        clearTimeout(searchTimer);

        if (activeRequest) activeRequest.abort();

        if (query.length < 2) {
            resultsBox.classList.add('hidden');
            setStatus('Type at least 2 characters to search.', true);
            return;
        }

        setStatus('Searching medicines...', true);

        searchTimer = setTimeout(async function () {
            activeRequest = new AbortController();

            try {
                const url = new URL(searchUrl, window.location.origin);
                url.searchParams.set('q', query);

                const response = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    signal: activeRequest.signal
                });

                if (!response.ok) throw new Error('Medicine search failed.');

                const result = await response.json();
                if (!result.success) throw new Error('Unable to search medicines.');

                renderResults(result.data || []);
                setStatus(`${result.count || 0} matching inventory batches found.`, true);
            } catch (error) {
                if (error.name === 'AbortError') return;

                resultsBox.innerHTML = `<div class="p-4 text-sm text-red-600">${escapeHtml(error.message)}</div>`;
                resultsBox.classList.remove('hidden');
                setStatus('Search could not be completed.', true);
            }
        }, 300);
    });

    document.addEventListener('click', function (event) {
        if (!searchInput.contains(event.target) && !resultsBox.contains(event.target)) {
            resultsBox.classList.add('hidden');
        }
    });

    searchInput.addEventListener('focus', function () {
        if (searchInput.value.trim().length >= 2 && resultsBox.innerHTML) {
            resultsBox.classList.remove('hidden');
        }
    });
});
</script>

<style>
.pos-page{width:100%;max-width:none;margin:0;padding:12px 10px 25px;color:#243746;font-size:14px;box-sizing:border-box}
.pos-page *,.pos-page *:before,.pos-page *:after{box-sizing:border-box}
.pos-header{display:flex;justify-content:space-between;align-items:center;gap:18px;margin-bottom:14px}
.pos-breadcrumb{display:flex;gap:8px;color:#94a3b8;font-size:12px;margin-bottom:7px}
.pos-breadcrumb a{color:#0d746c;text-decoration:none}
.pos-title{font-size:23px;line-height:1.3;font-weight:750;color:#173b46;letter-spacing:-.5px}
.pos-subtitle{color:#788995;font-size:13px;margin-top:4px}
.status-badge{display:inline-flex;align-items:center;border-radius:30px;padding:5px 11px;font-size:11px;font-weight:700}
.status-draft{background:#fff4d6;color:#956300}.status-completed{background:#dcfce7;color:#166534}.status-credit{background:#fff1e6;color:#b45309}.status-voided{background:#fee2e2;color:#b91c1c}
.pos-header-actions{display:flex;align-items:center;gap:9px;flex-wrap:wrap}
.sale-reference{display:flex;flex-direction:column;gap:3px;padding-right:12px;margin-right:3px;border-right:1px solid #e5ebef}
.sale-reference span{color:#94a3b8;font-size:9px;font-weight:700;letter-spacing:.8px}.sale-reference strong{color:#244650;font-size:13px}
.pos-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;border-radius:7px;padding:9px 13px;font-size:12px;font-weight:650;text-decoration:none;cursor:pointer;transition:.18s}
.pos-btn svg{width:15px;height:15px}.pos-btn-light{color:#425765;border:1px solid #dce4e9;background:#fff}.pos-btn-light:hover{background:#f7fafb}
.pos-btn-primary{color:#fff;background:#0d7169;border:1px solid #0d7169}.pos-btn-primary:hover{background:#095c56}
.pos-alert{display:flex;align-items:flex-start;gap:10px;border-radius:8px;padding:11px 13px;margin-bottom:12px;font-size:13px}
.pos-alert svg{width:17px;height:17px;flex-shrink:0}.pos-alert-success{color:#166534;background:#f0fdf4;border:1px solid #bbf7d0}.pos-alert-error{color:#b91c1c;background:#fef2f2;border:1px solid #fecaca}
.credit-notice{display:flex;gap:10px;padding:12px 14px;margin-bottom:12px;border:1px solid #fed7aa;border-radius:8px;background:#fff7ed;color:#9a3412}
.credit-notice>svg{width:19px;height:19px;flex-shrink:0}.credit-notice div{display:flex;flex-direction:column;gap:3px}.credit-notice strong{font-size:12px}.credit-notice span{font-size:11px;line-height:1.5}
.pos-info-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-bottom:12px}
.pos-info-card{display:flex;align-items:center;gap:11px;min-width:0;padding:10px 13px;background:#fff;border:1px solid #e6ecef;border-radius:9px}
.pos-info-icon,.pos-heading-icon{display:flex;align-items:center;justify-content:center;flex-shrink:0;width:34px;height:34px;border-radius:8px;background:#e9f7f5;color:#0d7169}
.pos-info-icon svg,.pos-heading-icon svg{width:18px;height:18px}.pos-info-icon.blue{background:#edf4ff;color:#3972bd}.pos-info-icon.violet{background:#f3efff;color:#7556bd}
.pos-info-card div:last-child{min-width:0;display:flex;flex-direction:column;gap:3px}.pos-info-card span{color:#8997a1;font-size:11px}
.pos-info-card strong{color:#304b57;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.pos-card{min-width:0;background:#fff;border:1px solid #e5ebef;border-radius:9px;overflow:hidden}
.pos-search-card{margin-bottom:12px;overflow:visible}
.pos-section-heading,.pos-card-header{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border-bottom:1px solid #edf1f3}
.pos-section-heading{justify-content:flex-start}.pos-section-heading>div:last-child,.pos-card-header>div:first-child{min-width:0}
.pos-section-heading h2,.pos-card-header h2{color:#24434e;font-size:14px;font-weight:750}
.pos-section-heading p,.pos-card-header p{color:#91a0a9;font-size:11px;margin-top:3px}
.pos-search-area{position:relative;padding:12px 14px}.pos-search-input-wrap{position:relative;display:flex;align-items:center}
.pos-search-input-wrap>svg{position:absolute;left:13px;width:18px;height:18px;color:#8b9ba5}
.pos-search-input-wrap input{width:100%;height:42px;border:1px solid #d8e2e7;border-radius:8px;background:#f9fbfc;padding:0 90px 0 41px;color:#243746;font-size:13px;outline:none}
.pos-search-input-wrap input:focus{border-color:#168c83;background:#fff;box-shadow:0 0 0 3px rgba(22,140,131,.09)}
.search-shortcut{position:absolute;right:12px;color:#93a2aa;font-size:10px}.search-status{margin-top:8px;font-size:11px;color:#73838e}
.pos-helper{display:flex;align-items:center;gap:6px;margin-top:8px;color:#8b9aa3;font-size:11px}.pos-helper svg{width:13px;height:13px}
.pos-main-grid{display:grid;grid-template-columns:minmax(0,1fr) 330px;align-items:start;gap:12px;width:100%}
.pos-main-column,.pos-side-column{display:flex;flex-direction:column;gap:12px;min-width:0}
.pos-counts{display:flex;align-items:center;gap:7px;flex-wrap:wrap}
.count-pill{display:inline-flex;align-items:center;gap:5px;border-radius:6px;background:#f1f4f6;color:#657681;padding:5px 8px;font-size:10px;font-weight:700;white-space:nowrap}
.count-pill svg{width:13px;height:13px}.count-pill-teal{background:#e9f7f5;color:#0d7169}
.pos-table-wrap{width:100%;overflow-x:auto}.pos-table{width:100%;border-collapse:collapse;white-space:nowrap}.pos-table thead{background:#f8fafb}
.pos-table th{padding:10px 9px;color:#84939c;font-size:10px;font-weight:750;text-align:left;text-transform:uppercase;letter-spacing:.3px;border-bottom:1px solid #e9eef1}
.pos-table td{padding:10px 9px;color:#405560;font-size:12px;border-bottom:1px solid #edf1f3;vertical-align:middle}
.pos-table tbody tr:last-child td{border-bottom:0}.pos-table tbody tr:hover{background:#fbfdfd}
.medicine-name{color:#2d4853;font-size:12px;font-weight:700}.medicine-code,.table-secondary{display:block;margin-top:3px;color:#91a0a9;font-size:10px}
.quantity-form{display:flex;align-items:center;justify-content:center;gap:5px}.quantity-form input{width:65px;height:29px;border:1px solid #dce4e8;border-radius:5px;padding:3px 5px;text-align:center;font-size:11px}
.quantity-form button,.remove-item-btn{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border:0;border-radius:5px;cursor:pointer}
.quantity-form button{color:#0d7169;background:#e9f7f5}.quantity-form button svg,.remove-item-btn svg{width:14px;height:14px}.remove-item-btn{color:#d35d5d;background:#fff1f1}
.pos-empty-state{padding:34px 15px;text-align:center}.empty-icon{display:flex;align-items:center;justify-content:center;width:44px;height:44px;margin:0 auto 11px;border-radius:10px;background:#f1f5f7;color:#9aabb4}
.empty-icon svg{width:22px;height:22px}.pos-empty-state h3{color:#405762;font-size:13px;font-weight:700}.pos-empty-state p{margin-top:4px;color:#98a6ae;font-size:11px}
.customer-selection-form{padding:13px 14px 0}.customer-selection-field label{display:block;margin-bottom:6px;color:#657781;font-size:11px;font-weight:700}
.customer-selection-field select{width:100%;min-height:39px;border:1px solid #dce4e8;border-radius:7px;background:#fff;padding:8px 10px;color:#344c57;font-size:12px;outline:none}
.customer-selection-field select:focus{border-color:#168c83;box-shadow:0 0 0 3px rgba(22,140,131,.08)}
.customer-selection-field small{display:block;margin-top:5px;color:#94a2aa;font-size:10px}
.customer-selection-actions{display:flex;justify-content:flex-end;margin-top:9px}
.customer-summary{display:flex;align-items:center;gap:11px;margin:12px 14px;padding:11px;background:#f8fafb;border:1px solid #edf1f3;border-radius:8px}
.customer-avatar{display:flex;align-items:center;justify-content:center;width:35px;height:35px;flex-shrink:0;border-radius:50%;background:#e8f5f3;color:#0d7169}
.customer-avatar svg{width:17px;height:17px}.customer-summary-details{display:flex;flex-direction:column;min-width:0;flex:1;gap:2px}
.customer-summary-details span{color:#8c9aa3;font-size:10px}.customer-summary-details strong{color:#304b56;font-size:12px}.customer-summary-details small{color:#94a2aa;font-size:10px}
.customer-type-badge{flex-shrink:0;padding:5px 8px;border-radius:5px;color:#0d7169;background:#e9f7f5;font-size:10px;font-weight:700}
.customer-credit-information{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:0 14px 12px;padding:10px;background:#f8fafb;border:1px solid #edf1f3;border-radius:7px}
.customer-credit-information div{display:flex;flex-direction:column;gap:4px}.customer-credit-information span{color:#8c9aa3;font-size:10px}
.customer-credit-information strong{color:#405762;font-size:11px}.customer-credit-information .credit-enabled{color:#16845c}.customer-credit-information .credit-disabled{color:#bd5757}
.pos-notes-form{padding:0 14px 13px}.pos-notes-form label,.payment-field label{display:block;margin-bottom:6px;color:#657781;font-size:11px;font-weight:700}
.pos-notes-form textarea,.payment-field textarea,.payment-field input,.payment-field select{width:100%;border:1px solid #dce4e8;border-radius:7px;background:#fff;padding:9px 10px;color:#344c57;font-size:12px;outline:none}
.pos-notes-form textarea:focus,.payment-field textarea:focus,.payment-field input:focus,.payment-field select:focus{border-color:#168c83;box-shadow:0 0 0 3px rgba(22,140,131,.08)}
.pos-notes-form textarea::placeholder,.payment-field input::placeholder,.payment-field textarea::placeholder{color:#a5b0b7}
.notes-footer{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:8px}.notes-footer>span{color:#9aa7ae;font-size:10px}
.saved-notes{padding:13px 14px}.saved-notes span{color:#8c9aa3;font-size:10px;font-weight:700}.saved-notes p{margin-top:5px;color:#405560;font-size:12px;white-space:pre-line}
.summary-card,.payment-card{padding-bottom:12px}.summary-lines{padding:11px 14px 7px}
.summary-lines>div,.summary-payment-lines>div{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:11px;color:#788992;font-size:12px}
.summary-lines strong,.summary-payment-lines strong{color:#3d5661;font-weight:650}.summary-lines .discount-value{color:#15916c}
.summary-total{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:0 14px;padding:12px 0;border-top:1px solid #e8eef0;border-bottom:1px solid #e8eef0}
.summary-total span{color:#304a55;font-size:13px;font-weight:750}.summary-total strong{color:#0d7169;font-size:20px;font-weight:800;letter-spacing:-.5px}
.summary-payment-lines{padding:12px 14px 0}.summary-payment-lines>div:last-child{margin-bottom:0}.summary-payment-lines .paid-value{color:#15916c}.summary-payment-lines .balance-value{color:#d05c5c}
.payment-card form{padding:12px 14px 0}.payment-field{margin-bottom:11px}.payment-field label span{color:#dc5757}
.payment-field small{display:block;margin-top:5px;color:#8999a2;font-size:10px}
.amount-input-wrap{display:flex;align-items:center;border:1px solid #dce4e8;border-radius:7px;overflow:hidden}
.amount-input-wrap>span{align-self:stretch;display:flex;align-items:center;padding:0 10px;background:#f4f7f8;color:#71828b;font-size:11px;font-weight:700;border-right:1px solid #dce4e8}
.amount-input-wrap input{border:0;border-radius:0;height:38px;font-size:15px;font-weight:700}.amount-input-wrap input:focus{box-shadow:none}
.payment-hint{display:flex;align-items:flex-start;gap:7px;padding:9px;border-radius:7px;background:#f0f6ff;color:#55749a;font-size:10px;line-height:1.5;margin-bottom:12px}
.payment-hint svg{width:14px;height:14px;flex-shrink:0}
.complete-sale-btn{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;min-height:41px;border:0;border-radius:7px;background:#0d7169;color:#fff;font-size:12px;font-weight:750;cursor:pointer;transition:.18s}
.complete-sale-btn:hover{background:#095c56}.complete-sale-btn svg{width:16px;height:16px}
.stk-card{border-color:#c9e5e1}.stk-card .pos-card-header{background:#f5fbfa}
.stk-explanation{margin:12px 14px 0;padding:10px;border-radius:7px;background:#edf8f6;color:#47746f;font-size:11px;line-height:1.5}
.stk-button{background:#087b70}.stk-button:hover{background:#075e56}
.outstanding-balance{display:flex;justify-content:space-between;gap:8px;margin:12px 14px 0;padding:10px;border-radius:7px;background:#fff5f5;color:#a45b5b;font-size:11px}
.outstanding-balance strong{color:#c33f3f}
.history-card{margin-top:12px}.activity-list{padding:0 14px}
.activity-row{display:flex;justify-content:space-between;gap:15px;padding:11px 0;border-bottom:1px solid #edf1f3}
.activity-row:last-child{border-bottom:0}.activity-row div{display:flex;flex-direction:column;gap:3px}
.activity-row strong{color:#405762;font-size:12px}.activity-row span,.activity-row time{color:#93a1a9;font-size:10px}
.payment-status-badge{display:inline-flex;padding:4px 8px;border-radius:20px;font-size:10px;font-weight:700}
.payment-status-pending{background:#fff4d6;color:#956300}.payment-status-completed{background:#dcfce7;color:#166534}
.payment-status-failed{background:#fee2e2;color:#b91c1c}
.medicine-results{position:absolute;z-index:50;top:calc(100% - 1px);left:0;right:0;max-height:390px;overflow-y:auto;border:1px solid #dce5e9;border-radius:8px;background:#fff;box-shadow:0 12px 30px rgba(30,55,65,.13)}
.medicine-result{display:flex;align-items:center;justify-content:space-between;gap:15px;padding:11px 13px;border-bottom:1px solid #edf1f3}
.medicine-result:last-child{border-bottom:0}.medicine-result:hover{background:#f8fbfb}
.medicine-result-details{display:flex;flex-direction:column;gap:3px;min-width:0}.medicine-result-details strong{color:#304b56;font-size:12px}
.medicine-result-details span,.medicine-result-details small{color:#8999a2;font-size:10px}
.medicine-result-action{display:flex;align-items:center;gap:12px;flex-shrink:0}
.medicine-result-price{display:flex;flex-direction:column;align-items:flex-end;gap:3px}.medicine-result-price strong{color:#304b56;font-size:12px}
.medicine-result-price span,.available-text,.unavailable-text{font-size:10px}.available-text{color:#16845c}.unavailable-text{color:#c64d4d}
.add-medicine-form{display:flex;align-items:center;gap:5px}.add-medicine-form input{width:56px;height:31px;border:1px solid #dce4e8;border-radius:5px;text-align:center;font-size:11px}
.add-medicine-form button{display:flex;align-items:center;gap:4px;height:31px;padding:0 10px;border:0;border-radius:5px;background:#0d7169;color:#fff;font-size:10px;font-weight:700;cursor:pointer}
.add-medicine-form button svg{width:13px;height:13px}
@media(min-width:1600px){.pos-page{padding-left:12px;padding-right:12px}.pos-main-grid{grid-template-columns:minmax(0,1fr) 350px}}
@media(max-width:1100px){.pos-main-grid{grid-template-columns:minmax(0,1fr) 310px}}
@media(max-width:900px){.pos-main-grid{grid-template-columns:1fr}.pos-side-column{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.payment-card{grid-column:span 2}}
@media(max-width:640px){.pos-page{padding:12px 8px 22px}.pos-header{align-items:flex-start;flex-direction:column}.pos-header-actions{width:100%}.sale-reference{margin-right:auto}
.pos-info-grid{grid-template-columns:1fr;gap:8px}.pos-side-column{display:flex}.pos-card-header{align-items:flex-start}.pos-counts{justify-content:flex-start}
.medicine-result{align-items:flex-start;flex-direction:column}.medicine-result-action{width:100%;justify-content:space-between}
.notes-footer{align-items:flex-start;flex-direction:column}.customer-summary{align-items:flex-start}
.customer-credit-information{grid-template-columns:1fr 1fr}.pos-table{min-width:760px}}
@media print{
nav,aside,header,button,form,a,.pos-header-actions,.pos-search-card,.pos-notes-form,.customer-selection-form,.quantity-form,.remove-item-btn,.payment-card{display:none!important}
body{background:#fff!important}.pos-page{max-width:100%!important;padding:0!important}
.pos-card,.pos-info-card{box-shadow:none!important;break-inside:avoid}
.pos-main-grid{display:block!important}.pos-side-column{display:block!important}.pos-card{margin-bottom:12px}
@page{margin:12mm}
}
</style>
@endsection
