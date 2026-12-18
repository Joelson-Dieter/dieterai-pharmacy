@extends('layouts.app')

@section('title', 'Sales Report')

@section('content')

@php
    $summary = $report['summary'] ?? [];
    $collections = $report['collections'] ?? [];
    $dailyPerformance = $report['daily_performance'] ?? [];
    $productPerformance = $report['product_performance'] ?? [];
    $cashierPerformance = $report['cashier_performance'] ?? [];
    $customerPerformance = $report['customer_performance'] ?? [];
    $outstandingSales = $report['outstanding_sales'] ?? [];

    $startDate = $filters['start_date']
        ?? $report['period']['start_date']
        ?? now()->startOfMonth()->toDateString();

    $endDate = $filters['end_date']
        ?? $report['period']['end_date']
        ?? now()->toDateString();

    $money = fn ($value) => 'KSh ' . number_format((float) ($value ?? 0), 2);

    $percentage = fn ($value) => number_format((float) ($value ?? 0), 2) . '%';

    // Standardise status labels without changing database values.
    $statusLabel = fn ($status) => \Illuminate\Support\Str::headline(
        str_replace('_', ' ', (string) ($status ?: 'Unknown'))
    );

    // Standardise badge CSS classes.
    $statusClass = function ($status) {
        $status = strtolower((string) ($status ?? 'unknown'));

        if (in_array($status, ['partial', 'partially_paid', 'partially-paid'], true)) {
            return 'partial';
        }

        return str_replace('_', '-', $status);
    };

    $paymentMethods = [
        'cash' => 'Cash',
        'mpesa' => 'M-Pesa',
        'card' => 'Card',
        'bank_transfer' => 'Bank Transfer',
        'other' => 'Other',
    ];
@endphp

<style>
    .sr-page {
        width: 100%;
        max-width: 100%;
        color: #263449;
        font-family: 'Instrument Sans', sans-serif;
    }

    .sr-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 22px;
    }

    .sr-title {
        font-size: 23px;
        font-weight: 750;
        color: #1034A6;
        margin: 0;
        letter-spacing: -.4px;
    }

    .sr-subtitle {
        color: #718096;
        font-size: 13px;
        margin-top: 5px;
    }

    .sr-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .sr-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 9px 14px;
        border-radius: 7px;
        border: 1px solid #dce3ec;
        background: #fff;
        color: #34445a;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
    }

    .sr-btn-primary {
        background: #1034A6;
        color: #fff;
        border-color: #1034A6;
    }

    .sr-btn:hover {
        opacity: .88;
    }

    .sr-panel {
        background: #fff;
        border: 1px solid #e4eaf1;
        border-radius: 10px;
        margin-bottom: 18px;
        overflow: hidden;
    }

    .sr-panel-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 14px 17px;
        border-bottom: 1px solid #edf1f5;
    }

    .sr-panel-title {
        font-size: 14px;
        font-weight: 750;
        color: #263449;
        margin: 0;
    }

    .sr-panel-description {
        font-size: 11px;
        color: #8793a5;
        margin-top: 3px;
    }

    .sr-panel-body {
        padding: 16px;
    }

    .sr-filter-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 13px;
    }

    .sr-field label {
        display: block;
        color: #536176;
        font-size: 11px;
        font-weight: 700;
        margin-bottom: 6px;
    }

    .sr-control {
        width: 100%;
        min-height: 38px;
        border: 1px solid #dce3ec;
        border-radius: 6px;
        padding: 8px 10px;
        background: #fff;
        color: #263449;
        font-size: 12px;
        outline: none;
    }

    .sr-control:focus {
        border-color: #1034A6;
        box-shadow: 0 0 0 2px rgba(16, 52, 166, .08);
    }

    .sr-filter-actions {
        display: flex;
        align-items: end;
        gap: 8px;
    }

    .sr-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .sr-stat {
        background: #fff;
        border: 1px solid #e4eaf1;
        border-radius: 9px;
        padding: 15px;
        min-width: 0;
    }

    .sr-stat-label {
        color: #718096;
        font-size: 11px;
        font-weight: 650;
        margin-bottom: 9px;
    }

    .sr-stat-value {
        color: #263449;
        font-size: 19px;
        line-height: 1.3;
        font-weight: 800;
        overflow-wrap: anywhere;
    }

    .sr-stat-note {
        color: #8995a5;
        font-size: 10px;
        margin-top: 6px;
    }

    .sr-stat-primary {
        border-top: 3px solid #1034A6;
    }

    .sr-stat-success {
        border-top: 3px solid #16865b;
    }

    .sr-stat-warning {
        border-top: 3px solid #d28b20;
    }

    .sr-stat-muted {
        border-top: 3px solid #738BA5;
    }

    .sr-two-column {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .sr-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .sr-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 11px;
        white-space: nowrap;
    }

    .sr-table th {
        padding: 11px 12px;
        background: #f5f7fa;
        color: #657287;
        text-align: left;
        font-size: 10px;
        font-weight: 750;
        text-transform: uppercase;
        letter-spacing: .35px;
        border-bottom: 1px solid #e6ebf1;
    }

    .sr-table td {
        padding: 11px 12px;
        border-bottom: 1px solid #edf1f5;
        color: #39485c;
        vertical-align: middle;
    }

    .sr-table tbody tr:hover {
        background: #fafbfd;
    }

    .sr-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .sr-number {
        text-align: right !important;
        font-variant-numeric: tabular-nums;
    }

    .sr-muted {
        color: #8995a5;
    }

    .sr-strong {
        font-weight: 750;
        color: #263449;
    }

    .sr-badge {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 750;
        text-transform: none;
    }

    .sr-badge-completed,
    .sr-badge-paid {
        background: #e7f6ee;
        color: #16764c;
    }

    .sr-badge-credit,
    .sr-badge-partial {
        background: #fff4df;
        color: #9b6712;
    }

    .sr-badge-draft,
    .sr-badge-unpaid,
    .sr-badge-voided,
    .sr-badge-cancelled {
        background: #fcebea;
        color: #b33b36;
    }

    .sr-badge-pending,
    .sr-badge-unknown {
        background: #edf1f5;
        color: #526b86;
    }

    .sr-summary-list {
        display: grid;
        gap: 0;
    }

    .sr-summary-row {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        padding: 10px 0;
        border-bottom: 1px solid #edf1f5;
        font-size: 12px;
    }

    .sr-summary-row:last-child {
        border-bottom: 0;
    }

    .sr-summary-label {
        color: #718096;
    }

    .sr-summary-value {
        color: #263449;
        font-weight: 750;
        text-align: right;
        font-variant-numeric: tabular-nums;
    }

    .sr-empty {
        padding: 24px 14px !important;
        text-align: center;
        color: #8995a5 !important;
        white-space: normal;
    }

    .sr-pagination {
        padding: 14px 16px;
        border-top: 1px solid #edf1f5;
    }

    .sr-pagination nav {
        display: flex;
        justify-content: space-between;
        flex-wrap: wrap;
    }

    .sr-pagination svg {
        width: 16px;
        height: 16px;
    }

    .sr-section-heading {
        color: #1034A6;
        font-size: 13px;
        font-weight: 800;
        margin: 0 0 12px;
    }

    @media (max-width: 1050px) {
        .sr-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .sr-filter-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 650px) {
        .sr-title {
            font-size: 20px;
        }

        .sr-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }

        .sr-stat {
            padding: 12px;
        }

        .sr-stat-value {
            font-size: 16px;
        }

        .sr-filter-grid,
        .sr-two-column {
            grid-template-columns: 1fr;
        }

        .sr-filter-actions {
            grid-column: 1 / -1;
        }

        .sr-filter-actions .sr-btn {
            flex: 1;
        }

        .sr-panel-body {
            padding: 12px;
        }
    }
</style>

<div class="sr-page">

    {{-- PAGE HEADER --}}
    <div class="sr-header">
        <div>
            <h1 class="sr-title">Sales Report</h1>
            <div class="sr-subtitle">
                Sales performance, collections, product profitability and outstanding customer balances.
            </div>
        </div>

        <div class="sr-actions">
            <a href="{{ route('reports.sales.print', request()->query()) }}"
               target="_blank"
               class="sr-btn">
                Print Report
            </a>

            <a href="{{ route('reports.sales.csv', request()->query()) }}"
               class="sr-btn sr-btn-primary">
                Export CSV
            </a>
        </div>
    </div>

    {{-- FILTERS --}}
    <div class="sr-panel">
        <div class="sr-panel-header">
            <div>
                <h2 class="sr-panel-title">Report Filters</h2>
                <div class="sr-panel-description">
                    Select a reporting period and narrow down the transactions.
                </div>
            </div>
        </div>

        <div class="sr-panel-body">
            <form method="GET" action="{{ route('reports.sales.index') }}">
                <div class="sr-filter-grid">

                    <div class="sr-field">
                        <label for="start_date">Start Date</label>
                        <input type="date"
                               id="start_date"
                               name="start_date"
                               class="sr-control"
                               value="{{ $startDate }}">
                    </div>

                    <div class="sr-field">
                        <label for="end_date">End Date</label>
                        <input type="date"
                               id="end_date"
                               name="end_date"
                               class="sr-control"
                               value="{{ $endDate }}">
                    </div>

                    <div class="sr-field">
                        <label for="search">Search Sales</label>
                        <input type="text"
                               id="search"
                               name="search"
                               class="sr-control"
                               placeholder="Sale number, customer or phone"
                               value="{{ $filters['search'] ?? '' }}">
                    </div>

                    <div class="sr-field">
                        <label for="sale_status">Sale Status</label>
                        <select name="sale_status" id="sale_status" class="sr-control">
                            <option value="">All Sales</option>
                            <option value="completed" @selected(($filters['sale_status'] ?? '') === 'completed')>
                                Completed
                            </option>
                            <option value="credit" @selected(($filters['sale_status'] ?? '') === 'credit')>
                                Credit
                            </option>
                        </select>
                    </div>

                    <div class="sr-field">
                        <label for="payment_status">Payment Status</label>
                        <select name="payment_status" id="payment_status" class="sr-control">
                            <option value="">All Payment Statuses</option>
                            <option value="paid" @selected(($filters['payment_status'] ?? '') === 'paid')>
                                Paid
                            </option>
                            <option value="partial" @selected(($filters['payment_status'] ?? '') === 'partial')>
                                Partially Paid
                            </option>
                            <option value="unpaid" @selected(($filters['payment_status'] ?? '') === 'unpaid')>
                                Unpaid
                            </option>
                        </select>
                    </div>

                    <div class="sr-field">
                        <label for="payment_method">Payment Method</label>
                        <select name="payment_method" id="payment_method" class="sr-control">
                            <option value="">All Payment Methods</option>
                            @foreach($paymentMethods as $value => $label)
                                <option value="{{ $value }}"
                                    @selected(($filters['payment_method'] ?? '') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sr-field">
                        <label for="customer_id">Customer</label>
                        <select name="customer_id" id="customer_id" class="sr-control">
                            <option value="">All Customers</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}"
                                    @selected((string) ($filters['customer_id'] ?? '') === (string) $customer->id)>
                                    {{ trim($customer->first_name . ' ' . ($customer->middle_name ?? '') . ' ' . $customer->last_name) }}
                                    @if($customer->phone)
                                        — {{ $customer->phone }}
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sr-field">
                        <label for="cashier_id">Cashier</label>
                        <select name="cashier_id" id="cashier_id" class="sr-control">
                            <option value="">All Cashiers</option>
                            @foreach($cashiers as $cashier)
                                <option value="{{ $cashier->id }}"
                                    @selected((string) ($filters['cashier_id'] ?? '') === (string) $cashier->id)>
                                    {{ $cashier->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sr-field">
                        <label for="medicine_id">Medicine ID</label>
                        <input type="number"
                               min="1"
                               name="medicine_id"
                               id="medicine_id"
                               class="sr-control"
                               placeholder="Filter by medicine ID"
                               value="{{ $filters['medicine_id'] ?? '' }}">
                    </div>

                    <div class="sr-filter-actions">
                        <button type="submit" class="sr-btn sr-btn-primary">
                            Apply Filters
                        </button>

                        <a href="{{ route('reports.sales.index') }}" class="sr-btn">
                            Reset
                        </a>
                    </div>

                </div>
            </form>
        </div>
    </div>

    {{-- MAIN SALES SUMMARY --}}
    <h2 class="sr-section-heading">Sales Overview</h2>

    <div class="sr-stats">

        <div class="sr-stat sr-stat-primary">
            <div class="sr-stat-label">Gross Sales</div>
            <div class="sr-stat-value">{{ $money($summary['gross_sales'] ?? 0) }}</div>
            <div class="sr-stat-note">Before discounts</div>
        </div>

        <div class="sr-stat sr-stat-warning">
            <div class="sr-stat-label">Sales Discounts</div>
            <div class="sr-stat-value">{{ $money($summary['sales_discounts'] ?? 0) }}</div>
            <div class="sr-stat-note">Discounts granted</div>
        </div>

        <div class="sr-stat sr-stat-primary">
            <div class="sr-stat-label">Net Sales</div>
            <div class="sr-stat-value">{{ $money($summary['net_sales'] ?? 0) }}</div>
            <div class="sr-stat-note">After discounts, excluding tax</div>
        </div>

        <div class="sr-stat sr-stat-muted">
            <div class="sr-stat-label">Sales Tax</div>
            <div class="sr-stat-value">{{ $money($summary['sales_tax'] ?? 0) }}</div>
            <div class="sr-stat-note">Tax disclosed separately</div>
        </div>

        <div class="sr-stat sr-stat-muted">
            <div class="sr-stat-label">Total Sales</div>
            <div class="sr-stat-value">{{ $money($summary['total_sales'] ?? 0) }}</div>
            <div class="sr-stat-note">Including sales tax</div>
        </div>

        <div class="sr-stat sr-stat-warning">
            <div class="sr-stat-label">Cost of Goods Sold</div>
            <div class="sr-stat-value">{{ $money($summary['cost_of_goods_sold'] ?? 0) }}</div>
            <div class="sr-stat-note">Based on allocated batch costs</div>
        </div>

        <div class="sr-stat sr-stat-success">
            <div class="sr-stat-label">Gross Profit</div>
            <div class="sr-stat-value">{{ $money($summary['gross_profit'] ?? 0) }}</div>
            <div class="sr-stat-note">
                Margin: {{ $percentage($summary['gross_profit_margin'] ?? 0) }}
            </div>
        </div>

        <div class="sr-stat sr-stat-muted">
            <div class="sr-stat-label">Average Sale Value</div>
            <div class="sr-stat-value">{{ $money($summary['average_sale_value'] ?? 0) }}</div>
            <div class="sr-stat-note">
                {{ number_format((int) ($summary['transaction_count'] ?? 0)) }} recognised transactions
            </div>
        </div>

    </div>

    {{-- TRANSACTION AND COLLECTION SUMMARY --}}
    <div class="sr-two-column">

        <div class="sr-panel">
            <div class="sr-panel-header">
                <div>
                    <h2 class="sr-panel-title">Transaction Summary</h2>
                    <div class="sr-panel-description">
                        Recognised sales within the selected reporting period.
                    </div>
                </div>
            </div>

            <div class="sr-panel-body">
                <div class="sr-summary-list">

                    <div class="sr-summary-row">
                        <span class="sr-summary-label">Total Transactions</span>
                        <span class="sr-summary-value">
                            {{ number_format((int) ($summary['transaction_count'] ?? 0)) }}
                        </span>
                    </div>

                    <div class="sr-summary-row">
                        <span class="sr-summary-label">Fully Paid Transactions</span>
                        <span class="sr-summary-value">
                            {{ number_format((int) ($summary['paid_transactions'] ?? 0)) }}
                        </span>
                    </div>

                    <div class="sr-summary-row">
                        <span class="sr-summary-label">Partially Paid Transactions</span>
                        <span class="sr-summary-value">
                            {{ number_format((int) ($summary['partial_transactions'] ?? 0)) }}
                        </span>
                    </div>

                    <div class="sr-summary-row">
                        <span class="sr-summary-label">Unpaid Transactions</span>
                        <span class="sr-summary-value">
                            {{ number_format((int) ($summary['unpaid_transactions'] ?? 0)) }}
                        </span>
                    </div>

                    <div class="sr-summary-row">
                        <span class="sr-summary-label">Outstanding Balance</span>
                        <span class="sr-summary-value" style="color:#b7791f;">
                            {{ $money($summary['outstanding_balance'] ?? 0) }}
                        </span>
                    </div>

                </div>
            </div>
        </div>

        <div class="sr-panel">
            <div class="sr-panel-header">
                <div>
                    <h2 class="sr-panel-title">Payment Collections</h2>
                    <div class="sr-panel-description">
                        Actual completed payments received during the reporting period.
                    </div>
                </div>
            </div>

            <div class="sr-panel-body">
                <div class="sr-summary-list">

                    <div class="sr-summary-row">
                        <span class="sr-summary-label">Total Collections</span>
                        <span class="sr-summary-value">
                            {{ $money($collections['total'] ?? $summary['total_collections'] ?? 0) }}
                        </span>
                    </div>

                    <div class="sr-summary-row">
                        <span class="sr-summary-label">POS Sale Payments</span>
                        <span class="sr-summary-value">
                            {{ $money($collections['pos_total'] ?? $summary['pos_collections'] ?? 0) }}
                        </span>
                    </div>

                    <div class="sr-summary-row">
                        <span class="sr-summary-label">Customer Account Payments</span>
                        <span class="sr-summary-value">
                            {{ $money($collections['account_total'] ?? $summary['customer_account_collections'] ?? 0) }}
                        </span>
                    </div>

                    <div class="sr-summary-row">
                        <span class="sr-summary-label">Payment Transactions</span>
                        <span class="sr-summary-value">
                            {{ number_format((int) ($collections['payment_count'] ?? 0)) }}
                        </span>
                    </div>

                    <div class="sr-summary-row">
                        <span class="sr-summary-label">Collections Less Sales Value</span>
                        <span class="sr-summary-value">
                            {{ $money($summary['collection_gap'] ?? 0) }}
                        </span>
                    </div>

                </div>
            </div>
        </div>

    </div>

    {{-- COLLECTIONS BY PAYMENT METHOD --}}
    <div class="sr-panel">
        <div class="sr-panel-header">
            <div>
                <h2 class="sr-panel-title">Collections by Payment Method</h2>
                <div class="sr-panel-description">
                    Completed POS payments and customer account payments.
                </div>
            </div>
        </div>

        <div class="sr-table-wrap">
            <table class="sr-table">
                <thead>
                    <tr>
                        <th>Payment Method</th>
                        <th class="sr-number">Amount Collected</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse(($collections['by_method'] ?? []) as $method => $amount)
                        <tr>
                            <td class="sr-strong">
                                {{ $paymentMethods[$method] ?? ucwords(str_replace('_', ' ', $method)) }}
                            </td>
                            <td class="sr-number">{{ $money($amount) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="sr-empty">
                                No completed collections found for this period.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- DAILY PERFORMANCE --}}
    <div class="sr-panel">
        <div class="sr-panel-header">
            <div>
                <h2 class="sr-panel-title">Daily Sales Performance</h2>
                <div class="sr-panel-description">
                    Sales recognised on their completion dates.
                </div>
            </div>
        </div>

        <div class="sr-table-wrap">
            <table class="sr-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th class="sr-number">Transactions</th>
                        <th class="sr-number">Gross Sales</th>
                        <th class="sr-number">Discounts</th>
                        <th class="sr-number">Tax</th>
                        <th class="sr-number">Total Sales</th>
                        <th class="sr-number">Recorded Paid</th>
                        <th class="sr-number">Outstanding</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dailyPerformance as $day)
                        <tr>
                            <td class="sr-strong">
                                {{ \Carbon\Carbon::parse($day->sale_date)->format('d M Y') }}
                            </td>
                            <td class="sr-number">{{ number_format($day->transactions) }}</td>
                            <td class="sr-number">{{ $money($day->gross_sales) }}</td>
                            <td class="sr-number">{{ $money($day->discounts) }}</td>
                            <td class="sr-number">{{ $money($day->tax) }}</td>
                            <td class="sr-number sr-strong">{{ $money($day->total_sales) }}</td>
                            <td class="sr-number">{{ $money($day->recorded_amount_paid) }}</td>
                            <td class="sr-number">{{ $money($day->outstanding) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="sr-empty">
                                No daily sales performance available for this period.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- PRODUCT AND CASHIER PERFORMANCE --}}
    <div class="sr-two-column">

        <div class="sr-panel">
            <div class="sr-panel-header">
                <div>
                    <h2 class="sr-panel-title">Product Performance</h2>
                    <div class="sr-panel-description">
                        Medicine sales and gross profit contribution.
                    </div>
                </div>
            </div>

            <div class="sr-table-wrap">
                <table class="sr-table">
                    <thead>
                        <tr>
                            <th>Medicine</th>
                            <th class="sr-number">Qty Sold</th>
                            <th class="sr-number">Net Sales</th>
                            <th class="sr-number">COGS</th>
                            <th class="sr-number">Gross Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($productPerformance as $product)
                            <tr>
                                <td>
                                    <div class="sr-strong">{{ $product->medicine_name }}</div>
                                    <div class="sr-muted">
                                        {{ $product->medicine_code ?? '—' }}
                                    </div>
                                </td>
                                <td class="sr-number">{{ number_format((float) $product->quantity_sold, 3) }}</td>
                                <td class="sr-number">{{ $money($product->net_sales) }}</td>
                                <td class="sr-number">{{ $money($product->cost_of_goods_sold) }}</td>
                                <td class="sr-number sr-strong">{{ $money($product->gross_profit) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="sr-empty">
                                    No product sales found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="sr-panel">
            <div class="sr-panel-header">
                <div>
                    <h2 class="sr-panel-title">Cashier Performance</h2>
                    <div class="sr-panel-description">
                        Performance based on the user who completed each sale.
                    </div>
                </div>
            </div>

            <div class="sr-table-wrap">
                <table class="sr-table">
                    <thead>
                        <tr>
                            <th>Cashier</th>
                            <th class="sr-number">Transactions</th>
                            <th class="sr-number">Sales</th>
                            <th class="sr-number">Discounts</th>
                            <th class="sr-number">Recorded Paid</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($cashierPerformance as $cashier)
                            <tr>
                                <td class="sr-strong">{{ $cashier->cashier_name ?? 'Unknown' }}</td>
                                <td class="sr-number">{{ number_format($cashier->transactions) }}</td>
                                <td class="sr-number">{{ $money($cashier->total_sales) }}</td>
                                <td class="sr-number">{{ $money($cashier->discounts) }}</td>
                                <td class="sr-number">{{ $money($cashier->recorded_amount_paid) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="sr-empty">
                                    No cashier performance available.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    {{-- CUSTOMER PERFORMANCE --}}
    <div class="sr-panel">
        <div class="sr-panel-header">
            <div>
                <h2 class="sr-panel-title">Customer Performance</h2>
                <div class="sr-panel-description">
                    Customer purchasing activity and outstanding balances.
                </div>
            </div>
        </div>

        <div class="sr-table-wrap">
            <table class="sr-table">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th class="sr-number">Transactions</th>
                        <th class="sr-number">Total Sales</th>
                        <th class="sr-number">Recorded Paid</th>
                        <th class="sr-number">Outstanding</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customerPerformance as $customer)
                        <tr>
                            <td class="sr-strong">{{ $customer->customer_name ?? 'Walk-in Customer' }}</td>
                            <td class="sr-number">{{ number_format($customer->transactions) }}</td>
                            <td class="sr-number">{{ $money($customer->total_sales) }}</td>
                            <td class="sr-number">{{ $money($customer->recorded_amount_paid) }}</td>
                            <td class="sr-number">{{ $money($customer->outstanding) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="sr-empty">
                                No customer performance available.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- OUTSTANDING SALES --}}
    <div class="sr-panel">
        <div class="sr-panel-header">
            <div>
                <h2 class="sr-panel-title">Outstanding Customer Balances</h2>
                <div class="sr-panel-description">
                    Current unpaid balances on recognised sales within the selected sale-date period.
                </div>
            </div>
        </div>

        <div class="sr-table-wrap">
            <table class="sr-table">
                <thead>
                    <tr>
                        <th>Sale Number</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Sale Status</th>
                        <th>Payment Status</th>
                        <th class="sr-number">Sale Total</th>
                        <th class="sr-number">Paid</th>
                        <th class="sr-number">Balance Due</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($outstandingSales as $sale)
                        @php
                            $saleStatus = $sale['sale_status'] ?? 'unknown';
                            $paymentStatus = $sale['payment_status'] ?? 'unpaid';
                        @endphp

                        <tr>
                            <td class="sr-strong">
                                {{ $sale['sale_number'] ?? '—' }}
                            </td>

                            <td>
                                {{ !empty($sale['sold_at'])
                                    ? \Carbon\Carbon::parse($sale['sold_at'])->format('d M Y')
                                    : '—' }}
                            </td>

                            <td>
                                {{ $sale['customer'] ?? 'Walk-in Customer' }}
                            </td>

                            <td>
                                <span class="sr-badge sr-badge-{{ $statusClass($saleStatus) }}">
                                    {{ $statusLabel($saleStatus) }}
                                </span>
                            </td>

                            <td>
                                <span class="sr-badge sr-badge-{{ $statusClass($paymentStatus) }}">
                                    {{ $statusLabel($paymentStatus) }}
                                </span>
                            </td>

                            <td class="sr-number">
                                {{ $money($sale['total_amount'] ?? 0) }}
                            </td>

                            <td class="sr-number">
                                {{ $money($sale['amount_paid'] ?? 0) }}
                            </td>

                            <td class="sr-number sr-strong">
                                {{ $money($sale['balance_due'] ?? 0) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="sr-empty">
                                No outstanding customer balances found for this period.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- DETAILED SALES REGISTER --}}
    <div class="sr-panel">
        <div class="sr-panel-header">
            <div>
                <h2 class="sr-panel-title">Detailed Sales Register</h2>
                <div class="sr-panel-description">
                    Complete transaction register for the selected reporting period.
                </div>
            </div>

            <span class="sr-muted" style="font-size:11px;">
                {{ number_format($report['sales']->total()) }} records
            </span>
        </div>

        <div class="sr-table-wrap">
            <table class="sr-table">
                <thead>
                    <tr>
                        <th>Sale Number</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Cashier</th>
                        <th>Items</th>
                        <th>Sale Status</th>
                        <th>Payment Status</th>
                        <th class="sr-number">Subtotal</th>
                        <th class="sr-number">Discount</th>
                        <th class="sr-number">Tax</th>
                        <th class="sr-number">Total</th>
                        <th class="sr-number">Paid</th>
                        <th class="sr-number">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['sales'] as $sale)
                        @php
                            $customerName = $sale->customer
                                ? trim(implode(' ', array_filter([
                                    $sale->customer->first_name ?? '',
                                    $sale->customer->middle_name ?? '',
                                    $sale->customer->last_name ?? '',
                                ])))
                                : 'Walk-in Customer';

                            $cashierName = $sale->completer?->name ?? '—';

                            $saleStatus = $sale->sale_status ?? 'unknown';
                            $paymentStatus = $sale->payment_status ?? 'unpaid';
                        @endphp

                        <tr>
                            <td class="sr-strong">{{ $sale->sale_number }}</td>

                            <td>
                                {{ $sale->sold_at
                                    ? \Carbon\Carbon::parse($sale->sold_at)->format('d M Y, H:i')
                                    : '—' }}
                            </td>

                            <td>{{ $customerName ?: 'Walk-in Customer' }}</td>

                            <td>{{ $cashierName }}</td>

                            <td>
                                {{ number_format((int) ($sale->items_count ?? $sale->items->count())) }}
                            </td>

                            <td>
                                <span class="sr-badge sr-badge-{{ $statusClass($saleStatus) }}">
                                    {{ $statusLabel($saleStatus) }}
                                </span>
                            </td>

                            <td>
                                <span class="sr-badge sr-badge-{{ $statusClass($paymentStatus) }}">
                                    {{ $statusLabel($paymentStatus) }}
                                </span>
                            </td>

                            <td class="sr-number">{{ $money($sale->subtotal) }}</td>
                            <td class="sr-number">{{ $money($sale->discount_amount) }}</td>
                            <td class="sr-number">{{ $money($sale->tax_amount) }}</td>
                            <td class="sr-number sr-strong">{{ $money($sale->total_amount) }}</td>
                            <td class="sr-number">{{ $money($sale->amount_paid) }}</td>
                            <td class="sr-number">{{ $money($sale->balance_due) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" class="sr-empty">
                                No sales transactions found for the selected filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($report['sales']->hasPages())
            <div class="sr-pagination">
                {{ $report['sales']->links() }}
            </div>
        @endif
    </div>

    {{-- REPORT FOOTER --}}
    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:4px 2px 18px;color:#8995a5;font-size:10px;">
        <span>
            Reporting period:
            {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }}
            to
            {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}
        </span>

        <span>
            Dieterai Pharmacy Management System
        </span>
    </div>

</div>

@endsection
