<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Report - Dieterai Pharmacy</title>

    <style>
        @page {
            size: A4 landscape;
            margin: 12mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
            color: #263449;
            background: #fff;
        }

        .report {
            width: 100%;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 3px solid #1034A6;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }

        .brand h1 {
            margin: 0 0 4px;
            color: #1034A6;
            font-size: 23px;
            font-weight: 700;
        }

        .brand p,
        .report-meta p {
            margin: 3px 0;
            color: #718096;
        }

        .report-meta {
            text-align: right;
        }

        .report-title {
            margin: 18px 0 4px;
            font-size: 19px;
            color: #263449;
        }

        .subtitle {
            color: #718096;
            margin-bottom: 15px;
        }

        .filters {
            display: flex;
            flex-wrap: wrap;
            gap: 18px;
            padding: 10px;
            background: #f3f6fa;
            border: 1px solid #dce3ec;
            margin-bottom: 16px;
        }

        .section {
            margin-top: 18px;
        }

        .section-title {
            font-size: 12px;
            font-weight: 700;
            color: #1034A6;
            padding-bottom: 6px;
            border-bottom: 1px solid #dce3ec;
            margin-bottom: 9px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
        }

        .summary-card {
            border: 1px solid #dce3ec;
            padding: 9px;
            border-radius: 4px;
        }

        .summary-card span {
            display: block;
            color: #718096;
            font-size: 9px;
            margin-bottom: 5px;
        }

        .summary-card strong {
            font-size: 14px;
            color: #263449;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 7px;
        }

        th {
            background: #1034A6;
            color: #fff;
            font-weight: 700;
            text-align: left;
            padding: 7px 6px;
            font-size: 9px;
        }

        td {
            padding: 6px;
            border-bottom: 1px solid #e5eaf0;
            vertical-align: top;
        }

        tbody tr:nth-child(even) {
            background: #f8fafd;
        }

        .number {
            text-align: right;
            white-space: nowrap;
        }

        .center {
            text-align: center;
        }

        .muted {
            color: #718096;
        }

        .status {
            display: inline-block;
            padding: 3px 6px;
            border-radius: 3px;
            font-size: 8px;
            font-weight: 700;
            background: #edf1f5;
            color: #526b86;
            white-space: nowrap;
        }

        .status-completed,
        .status-paid {
            background: #e6f5ec;
            color: #187344;
        }

        .status-credit,
        .status-partial,
        .status-partially-paid {
            background: #fff4df;
            color: #946200;
        }

        .status-draft,
        .status-unpaid,
        .status-voided {
            background: #fdeaea;
            color: #a52a2a;
        }

        .two-column {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .footer {
            border-top: 1px solid #dce3ec;
            margin-top: 25px;
            padding-top: 9px;
            display: flex;
            justify-content: space-between;
            color: #718096;
            font-size: 9px;
        }

        .no-data {
            padding: 12px;
            text-align: center;
            color: #718096;
            border: 1px solid #e5eaf0;
        }

        .print-actions {
            margin-bottom: 15px;
            text-align: right;
        }

        .print-button {
            background: #1034A6;
            color: #fff;
            border: 0;
            padding: 9px 16px;
            cursor: pointer;
            border-radius: 4px;
        }

        .total-row td {
            font-weight: 700;
            background: #edf1f5;
        }

        @media print {
            .print-actions {
                display: none;
            }

            body {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            thead {
                display: table-header-group;
            }

            tr {
                page-break-inside: avoid;
            }

            .section-title {
                page-break-after: avoid;
            }
        }
    </style>
</head>

<body>

@php
    /*
    |--------------------------------------------------------------------------
    | Report data
    |--------------------------------------------------------------------------
    */

    $summary = $report['summary'] ?? [];
    $collections = $report['collections'] ?? [];

    $dailyPerformance = $report['daily_performance'] ?? [];
    $productPerformance = $report['product_performance'] ?? [];
    $cashierPerformance = $report['cashier_performance'] ?? [];
    $customerPerformance = $report['customer_performance'] ?? [];
    $outstandingSales = $report['outstanding_sales'] ?? [];

    $sales = $report['sales'] ?? collect();

    /*
    |--------------------------------------------------------------------------
    | Safe array / object accessor
    |--------------------------------------------------------------------------
    */

    $value = function ($row, string $key, $default = null) {
        if (is_array($row)) {
            return $row[$key] ?? $default;
        }

        if (is_object($row)) {
            return $row->{$key} ?? $default;
        }

        return $default;
    };

    /*
    |--------------------------------------------------------------------------
    | Formatting helpers
    |--------------------------------------------------------------------------
    */

    $money = fn ($amount) =>
        'KSh ' . number_format((float) ($amount ?? 0), 2);

    $date = function ($value) {
        if (!$value) {
            return '—';
        }

        try {
            return \Illuminate\Support\Carbon::parse($value)->format('d M Y');
        } catch (\Throwable $e) {
            return '—';
        }
    };

    $dateTime = function ($value) {
        if (!$value) {
            return '—';
        }

        try {
            return \Illuminate\Support\Carbon::parse($value)->format('d M Y H:i');
        } catch (\Throwable $e) {
            return '—';
        }
    };

    $statusLabel = fn ($status) =>
        \Illuminate\Support\Str::headline(
            str_replace('_', ' ', (string) ($status ?: 'Unknown'))
        );

    $statusClass = function ($status) {
        $status = strtolower(str_replace('_', '-', (string) ($status ?: 'unknown')));

        if (in_array($status, ['partially-paid', 'partial'], true)) {
            return 'partial';
        }

        return preg_replace('/[^a-z0-9-]/', '', $status);
    };

    /*
    |--------------------------------------------------------------------------
    | Customer name formatter
    |--------------------------------------------------------------------------
    */

    $customerName = function ($customer) {
        if (!$customer) {
            return 'Walk-in Customer';
        }

        if (is_array($customer)) {
            $name = trim(implode(' ', array_filter([
                $customer['first_name'] ?? null,
                $customer['middle_name'] ?? null,
                $customer['last_name'] ?? null,
            ])));

            return $name ?: ($customer['name'] ?? 'Walk-in Customer');
        }

        if (is_object($customer)) {
            $name = trim(implode(' ', array_filter([
                $customer->first_name ?? null,
                $customer->middle_name ?? null,
                $customer->last_name ?? null,
            ])));

            return $name ?: ($customer->name ?? 'Walk-in Customer');
        }

        return 'Walk-in Customer';
    };

    /*
    |--------------------------------------------------------------------------
    | Filters
    |--------------------------------------------------------------------------
    */

    $filters = $filters ?? [];

    $fromDate = $filters['date_from'] ?? request('date_from');
    $toDate = $filters['date_to'] ?? request('date_to');

    /*
    |--------------------------------------------------------------------------
    | Summary figures
    |--------------------------------------------------------------------------
    */

    $grossSales = $value($summary, 'gross_sales', 0);
    $discounts = $value($summary, 'discounts', 0);
    $netSales = $value($summary, 'net_sales', 0);
    $tax = $value($summary, 'tax', $value($summary, 'sales_tax', 0));
    $totalSales = $value($summary, 'total_sales', 0);

    $costOfGoods = $value($summary, 'cost_of_goods_sold', 0);
    $grossProfit = $value($summary, 'gross_profit', 0);
    $averageSale = $value($summary, 'average_sale_value', 0);

    $totalCollections = $value(
        $collections,
        'total_collections',
        $value($collections, 'total', 0)
    );

    $paymentMethods = $value(
        $collections,
        'by_method',
        $value($collections, 'methods', [])
    );

    if ($paymentMethods instanceof \Illuminate\Support\Collection) {
        $paymentMethods = $paymentMethods->all();
    }

    if ($paymentMethods instanceof \Illuminate\Pagination\AbstractPaginator) {
        $paymentMethods = $paymentMethods->items();
    }

    if (!is_iterable($paymentMethods)) {
        $paymentMethods = [];
    }

    if ($sales instanceof \Illuminate\Pagination\AbstractPaginator) {
        $salesRows = $sales->getCollection();
    } else {
        $salesRows = $sales;
    }
@endphp

<div class="report">

    <div class="print-actions">
        <button class="print-button" onclick="window.print()">
            Print Report
        </button>
    </div>

    <div class="header">
        <div class="brand">
            <h1>DIETERAI PHARMACY</h1>
            <p>Pharmacy Management System</p>
            <p>Sales and Financial Performance Report</p>
        </div>

        <div class="report-meta">
            <p><strong>Report:</strong> Sales Report</p>
            <p><strong>Generated:</strong> {{ now()->format('d M Y, H:i') }}</p>
            <p><strong>Generated by:</strong> {{ auth()->user()?->name ?? 'System' }}</p>
        </div>
    </div>

    <h2 class="report-title">Sales Report</h2>

    <div class="subtitle">
        Sales performance, collections, profitability and outstanding customer balances.
    </div>

    <div class="filters">
        <div>
            <strong>From:</strong> {{ $date($fromDate) }}
        </div>

        <div>
            <strong>To:</strong> {{ $date($toDate) }}
        </div>

        <div>
            <strong>Customer:</strong>
            {{ $filters['customer_id'] ?? 'All Customers' }}
        </div>

        <div>
            <strong>Cashier:</strong>
            {{ $filters['cashier_id'] ?? 'All Cashiers' }}
        </div>
    </div>

    {{-- SALES OVERVIEW --}}

    <div class="section">
        <div class="section-title">Sales Overview</div>

        <div class="summary-grid">

            <div class="summary-card">
                <span>Gross Sales</span>
                <strong>{{ $money($grossSales) }}</strong>
            </div>

            <div class="summary-card">
                <span>Sales Discounts</span>
                <strong>{{ $money($discounts) }}</strong>
            </div>

            <div class="summary-card">
                <span>Net Sales</span>
                <strong>{{ $money($netSales) }}</strong>
            </div>

            <div class="summary-card">
                <span>Sales Tax</span>
                <strong>{{ $money($tax) }}</strong>
            </div>

            <div class="summary-card">
                <span>Total Sales</span>
                <strong>{{ $money($totalSales) }}</strong>
            </div>

            <div class="summary-card">
                <span>Cost of Goods Sold</span>
                <strong>{{ $money($costOfGoods) }}</strong>
            </div>

            <div class="summary-card">
                <span>Gross Profit</span>
                <strong>{{ $money($grossProfit) }}</strong>
            </div>

            <div class="summary-card">
                <span>Average Sale Value</span>
                <strong>{{ $money($averageSale) }}</strong>
            </div>

        </div>
    </div>

    {{-- COLLECTION SUMMARY --}}

    <div class="section">
        <div class="section-title">Payment Collections</div>

        <div class="summary-grid">

            <div class="summary-card">
                <span>Total Collections</span>
                <strong>{{ $money($totalCollections) }}</strong>
            </div>

            <div class="summary-card">
                <span>Recorded Amount Paid on Sales</span>
                <strong>{{ $money($value($summary, 'amount_paid', 0)) }}</strong>
            </div>

            <div class="summary-card">
                <span>Outstanding Balance</span>
                <strong>{{ $money($value($summary, 'outstanding_balance', 0)) }}</strong>
            </div>

            <div class="summary-card">
                <span>Collection Difference</span>
                <strong>{{ $money($value($summary, 'collection_difference', 0)) }}</strong>
            </div>

        </div>

        <table>
            <thead>
                <tr>
                    <th>Payment Method</th>
                    <th class="number">Transactions</th>
                    <th class="number">Amount Collected</th>
                </tr>
            </thead>

            <tbody>
                @forelse($paymentMethods as $method)
                    <tr>
                        <td>
                            {{ \Illuminate\Support\Str::headline(
                                $value($method, 'payment_method', $value($method, 'method', 'Other'))
                            ) }}
                        </td>

                        <td class="number">
                            {{ number_format((int) $value($method, 'transaction_count', $value($method, 'count', 0))) }}
                        </td>

                        <td class="number">
                            {{ $money($value($method, 'total_amount', $value($method, 'amount', 0))) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="no-data">
                            No payment collection data available.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- DAILY PERFORMANCE --}}

    <div class="section">
        <div class="section-title">Daily Sales Performance</div>

        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th class="number">Transactions</th>
                    <th class="number">Gross Sales</th>
                    <th class="number">Discounts</th>
                    <th class="number">Total Sales</th>
                    <th class="number">Recorded Amount Paid</th>
                </tr>
            </thead>

            <tbody>
                @forelse($dailyPerformance as $day)
                    <tr>
                        <td>
                            {{ $date($value($day, 'sale_date', $value($day, 'date'))) }}
                        </td>

                        <td class="number">
                            {{ number_format((int) $value($day, 'transactions', $value($day, 'sales_count', 0))) }}
                        </td>

                        <td class="number">
                            {{ $money($value($day, 'gross_sales', 0)) }}
                        </td>

                        <td class="number">
                            {{ $money($value($day, 'discounts', 0)) }}
                        </td>

                        <td class="number">
                            {{ $money($value($day, 'total_sales', $value($day, 'net_sales', 0))) }}
                        </td>

                        <td class="number">
                            {{ $money($value($day, 'recorded_amount_paid', $value($day, 'amount_paid', 0))) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="no-data">
                            No daily sales data available.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- PRODUCT AND CASHIER PERFORMANCE --}}

    <div class="two-column">

        <div class="section">
            <div class="section-title">Product Performance</div>

            <table>
                <thead>
                    <tr>
                        <th>Medicine</th>
                        <th class="number">Quantity Sold</th>
                        <th class="number">Net Sales</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($productPerformance as $product)
                        <tr>
                            <td>
                                {{ $value($product, 'medicine_name', $value($product, 'name', 'Unknown Medicine')) }}
                            </td>

                            <td class="number">
                                {{ number_format((float) $value($product, 'quantity_sold', $value($product, 'quantity', 0)), 2) }}
                            </td>

                            <td class="number">
                                {{ $money($value($product, 'net_sales', 0)) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="no-data">
                                No product data available.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="section">
            <div class="section-title">Cashier Performance</div>

            <table>
                <thead>
                    <tr>
                        <th>Cashier</th>
                        <th class="number">Transactions</th>
                        <th class="number">Sales</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($cashierPerformance as $cashier)
                        <tr>
                            <td>
                                {{ $value($cashier, 'cashier_name', $value($cashier, 'name', 'Unknown Cashier')) }}
                            </td>

                            <td class="number">
                                {{ number_format((int) $value($cashier, 'transactions', $value($cashier, 'sales_count', 0))) }}
                            </td>

                            <td class="number">
                                {{ $money($value($cashier, 'total_sales', $value($cashier, 'net_sales', 0))) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="no-data">
                                No cashier data available.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>

    {{-- CUSTOMER PERFORMANCE --}}

    <div class="section">
        <div class="section-title">Customer Performance</div>

        <table>
            <thead>
                <tr>
                    <th>Customer</th>
                    <th class="number">Transactions</th>
                    <th class="number">Total Sales</th>
                    <th class="number">Amount Paid</th>
                    <th class="number">Outstanding</th>
                </tr>
            </thead>

            <tbody>
                @forelse($customerPerformance as $customer)
                    <tr>
                        <td>
                            {{ $value($customer, 'customer_name', $value($customer, 'name', 'Walk-in Customer')) }}
                        </td>

                        <td class="number">
                            {{ number_format((int) $value($customer, 'transactions', $value($customer, 'sales_count', 0))) }}
                        </td>

                        <td class="number">
                            {{ $money($value($customer, 'total_sales', $value($customer, 'net_sales', 0))) }}
                        </td>

                        <td class="number">
                            {{ $money($value($customer, 'recorded_amount_paid', $value($customer, 'amount_paid', 0))) }}
                        </td>

                        <td class="number">
                            {{ $money($value($customer, 'outstanding', $value($customer, 'balance_due', 0))) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="no-data">
                            No customer performance data available.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- OUTSTANDING BALANCES --}}

    <div class="section">
        <div class="section-title">Outstanding Customer Balances</div>

        <table>
            <thead>
                <tr>
                    <th>Sale Number</th>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Sale Status</th>
                    <th>Payment Status</th>
                    <th class="number">Total</th>
                    <th class="number">Paid</th>
                    <th class="number">Balance Due</th>
                </tr>
            </thead>

            <tbody>
                @forelse($outstandingSales as $sale)
                    <tr>
                        <td>{{ $value($sale, 'sale_number', '—') }}</td>

                        <td>{{ $date($value($sale, 'sold_at')) }}</td>

                        <td>
                            {{ $customerName($value($sale, 'customer')) }}
                        </td>

                        <td>
                            <span class="status status-{{ $statusClass($value($sale, 'sale_status')) }}">
                                {{ $statusLabel($value($sale, 'sale_status')) }}
                            </span>
                        </td>

                        <td>
                            <span class="status status-{{ $statusClass($value($sale, 'payment_status')) }}">
                                {{ $statusLabel($value($sale, 'payment_status')) }}
                            </span>
                        </td>

                        <td class="number">
                            {{ $money($value($sale, 'total_amount', 0)) }}
                        </td>

                        <td class="number">
                            {{ $money($value($sale, 'amount_paid', 0)) }}
                        </td>

                        <td class="number">
                            <strong>{{ $money($value($sale, 'balance_due', 0)) }}</strong>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="no-data">
                            No outstanding customer balances found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- DETAILED SALES REGISTER --}}

    <div class="section">
        <div class="section-title">Detailed Sales Register</div>

        <table>
            <thead>
                <tr>
                    <th>Sale Number</th>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Cashier</th>
                    <th>Sale Status</th>
                    <th>Payment Status</th>
                    <th class="number">Subtotal</th>
                    <th class="number">Discount</th>
                    <th class="number">Total</th>
                    <th class="number">Paid</th>
                    <th class="number">Balance</th>
                </tr>
            </thead>

            <tbody>
                @forelse($salesRows as $sale)
                    <tr>
                        <td>{{ $sale->sale_number ?? '—' }}</td>

                        <td>{{ $dateTime($sale->sold_at ?? null) }}</td>

                        <td>{{ $customerName($sale->customer ?? null) }}</td>

                        <td>{{ $sale->completer?->name ?? '—' }}</td>

                        <td>
                            <span class="status status-{{ $statusClass($sale->sale_status ?? null) }}">
                                {{ $statusLabel($sale->sale_status ?? null) }}
                            </span>
                        </td>

                        <td>
                            <span class="status status-{{ $statusClass($sale->payment_status ?? null) }}">
                                {{ $statusLabel($sale->payment_status ?? null) }}
                            </span>
                        </td>

                        <td class="number">
                            {{ $money($sale->subtotal ?? 0) }}
                        </td>

                        <td class="number">
                            {{ $money($sale->discount_amount ?? 0) }}
                        </td>

                        <td class="number">
                            {{ $money($sale->total_amount ?? 0) }}
                        </td>

                        <td class="number">
                            {{ $money($sale->amount_paid ?? 0) }}
                        </td>

                        <td class="number">
                            {{ $money($sale->balance_due ?? 0) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="no-data">
                            No sales transactions found for the selected filters.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- FOOTER --}}

    <div class="footer">
        <span>Dieterai Pharmacy Management System</span>
        <span>Confidential Business Report</span>
        <span>Printed {{ now()->format('d M Y H:i') }}</span>
    </div>

</div>

</body>
</html>
