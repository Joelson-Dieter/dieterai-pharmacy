<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profit & Loss Statement</title>

    <style>
        * { box-sizing: border-box; }

        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #263449;
            background: #fff;
            margin: 0;
            padding: 30px;
            font-size: 13px;
        }

        .report {
            max-width: 950px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            border-bottom: 3px solid #1034A6;
            padding-bottom: 20px;
            margin-bottom: 25px;
        }

        .brand {
            color: #1034A6;
            font-size: 25px;
            font-weight: 800;
            margin-bottom: 6px;
        }

        .report-title {
            font-size: 20px;
            font-weight: 700;
            margin: 12px 0 5px;
            text-transform: uppercase;
        }

        .period {
            color: #64748b;
            font-size: 12px;
        }

        .section {
            margin-top: 25px;
        }

        .section-title {
            background: #edf1f5;
            color: #1034A6;
            padding: 10px 12px;
            font-weight: 700;
            border-left: 4px solid #1034A6;
            margin-bottom: 8px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 9px 10px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }

        th {
            color: #526b86;
            font-size: 11px;
            text-transform: uppercase;
            background: #f8fafc;
        }

        .amount {
            text-align: right;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        .total-row td {
            font-weight: 700;
            border-top: 2px solid #94a3b8;
            background: #f8fafc;
        }

        .grand-total {
            margin-top: 25px;
            padding: 18px;
            border: 2px solid #1034A6;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .grand-total .label {
            font-size: 17px;
            font-weight: 800;
        }

        .grand-total .value {
            font-size: 22px;
            font-weight: 800;
        }

        .profit { color: #15803d; }
        .loss { color: #b91c1c; }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-top: 20px;
        }

        .summary-card {
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            padding: 13px;
        }

        .summary-label {
            color: #64748b;
            font-size: 11px;
            margin-bottom: 7px;
        }

        .summary-value {
            font-size: 16px;
            font-weight: 700;
        }

        .footer {
            margin-top: 40px;
            padding-top: 12px;
            border-top: 1px solid #cbd5e1;
            color: #64748b;
            font-size: 11px;
            text-align: center;
        }

        .no-print {
            margin: 0 auto 20px;
            max-width: 950px;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .print-button {
            background: #1034A6;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 10px 18px;
            cursor: pointer;
            font-weight: 600;
        }

        .back-button {
            background: #e2e8f0;
            color: #263449;
            text-decoration: none;
            border-radius: 6px;
            padding: 10px 18px;
            font-weight: 600;
        }

        @media print {
            body { padding: 0; }

            .no-print { display: none !important; }

            .report { max-width: none; }

            .section, .grand-total, .summary-card {
                break-inside: avoid;
            }

            @page {
                size: A4;
                margin: 15mm;
            }
        }

        @media (max-width: 600px) {
            body { padding: 12px; }

            .summary-grid { grid-template-columns: 1fr; }

            .grand-total {
                gap: 10px;
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>

<body>

@php
    $money = fn ($value) => number_format((float) $value, 2);

    $grossRevenue = (float) ($report['gross_revenue'] ?? 0);
    $discounts = (float) ($report['sales_discounts_and_returns'] ?? 0);
    $netRevenue = (float) ($report['net_revenue'] ?? 0);
    $costOfSales = (float) ($report['total_cost_of_sales'] ?? 0);
    $grossProfit = (float) ($report['gross_profit'] ?? 0);

    $expenseSections = [
        [
            'title' => 'Operating Expenses',
            'accounts' => $report['operating_expense_accounts'] ?? [],
            'total' => (float) ($report['total_operating_expenses'] ?? 0),
        ],
        [
            'title' => 'Finance Costs',
            'accounts' => $report['finance_cost_accounts'] ?? [],
            'total' => (float) ($report['total_finance_costs'] ?? 0),
        ],
        [
            'title' => 'Stock Losses',
            'accounts' => $report['stock_loss_accounts'] ?? [],
            'total' => (float) ($report['total_stock_losses'] ?? 0),
        ],
        [
            'title' => 'Other Expenses',
            'accounts' => $report['other_expense_accounts'] ?? [],
            'total' => (float) ($report['total_other_expenses'] ?? 0),
        ],
    ];

    $totalExpenses = (float) (
        $report['total_expenses']
        ?? collect($expenseSections)->sum('total')
    );

    $netProfit = (float) ($report['net_profit'] ?? ($grossProfit - $totalExpenses));

    $isLoss = $report['is_loss'] ?? ($netProfit < 0);
    $isBreakEven = $report['is_break_even'] ?? ($netProfit == 0);

    $status = $isLoss
        ? 'LOSS'
        : ($isBreakEven ? 'BREAK-EVEN' : 'PROFIT');

    $sectionNumber = 4;
@endphp

<div class="no-print">
    <a href="{{ route('reports.profit-and-loss.index', request()->query()) }}"
       class="back-button">
        Back to Report
    </a>

    <button onclick="window.print()" class="print-button">
        Print Statement
    </button>
</div>

<div class="report">

    <div class="header">
        <div class="brand">DIETERAI PHARMACY</div>
        <div>Pharmacy Management & Accounting</div>

        <div class="report-title">Profit & Loss Statement</div>

        <div class="period">
            Reporting Period:
            {{ \Carbon\Carbon::parse($fromDate)->format('d M Y') }}
            –
            {{ \Carbon\Carbon::parse($toDate)->format('d M Y') }}
        </div>
    </div>

    <div class="summary-grid">
        <div class="summary-card">
            <div class="summary-label">Gross Revenue</div>
            <div class="summary-value">KES {{ $money($grossRevenue) }}</div>
        </div>

        <div class="summary-card">
            <div class="summary-label">Net Revenue</div>
            <div class="summary-value">KES {{ $money($netRevenue) }}</div>
        </div>

        <div class="summary-card">
            <div class="summary-label">Gross Profit</div>
            <div class="summary-value">KES {{ $money($grossProfit) }}</div>
        </div>
    </div>

    {{-- REVENUE --}}
    <div class="section">
        <div class="section-title">1. Revenue and Income</div>

        <table>
            <thead>
                <tr>
                    <th>Account Code</th>
                    <th>Account Name</th>
                    <th class="amount">Amount (KES)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['income_accounts'] ?? [] as $account)
                    <tr>
                        <td>{{ $account['code'] }}</td>
                        <td>{{ $account['name'] }}</td>
                        <td class="amount">
                            {{ $money($account['amount'] ?? $account['balance'] ?? 0) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3">No income recorded for this period.</td>
                    </tr>
                @endforelse

                <tr class="total-row">
                    <td colspan="2">Total Gross Revenue</td>
                    <td class="amount">{{ $money($grossRevenue) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- DISCOUNTS --}}
    <div class="section">
        <div class="section-title">2. Discounts and Returns</div>

        <table>
            <thead>
                <tr>
                    <th>Account Code</th>
                    <th>Account Name</th>
                    <th class="amount">Amount (KES)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['discount_accounts'] ?? [] as $account)
                    <tr>
                        <td>{{ $account['code'] }}</td>
                        <td>{{ $account['name'] }}</td>
                        <td class="amount">
                            ({{ $money($account['amount'] ?? $account['balance'] ?? 0) }})
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3">No separately recorded discounts or returns.</td>
                    </tr>
                @endforelse

                <tr class="total-row">
                    <td colspan="2">Total Discounts and Returns</td>
                    <td class="amount">({{ $money($discounts) }})</td>
                </tr>

                <tr class="total-row">
                    <td colspan="2">Net Revenue</td>
                    <td class="amount">{{ $money($netRevenue) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- COST OF SALES --}}
    <div class="section">
        <div class="section-title">3. Cost of Sales</div>

        <table>
            <thead>
                <tr>
                    <th>Account Code</th>
                    <th>Account Name</th>
                    <th class="amount">Amount (KES)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['cost_of_sales_accounts'] ?? [] as $account)
                    <tr>
                        <td>{{ $account['code'] }}</td>
                        <td>{{ $account['name'] }}</td>
                        <td class="amount">
                            {{ $money($account['amount'] ?? $account['balance'] ?? 0) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3">No cost of sales recorded.</td>
                    </tr>
                @endforelse

                <tr class="total-row">
                    <td colspan="2">Total Cost of Sales</td>
                    <td class="amount">{{ $money($costOfSales) }}</td>
                </tr>

                <tr class="total-row">
                    <td colspan="2">Gross Profit</td>
                    <td class="amount">{{ $money($grossProfit) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- EXPENSE SECTIONS --}}
    @foreach ($expenseSections as $section)
        <div class="section">
            <div class="section-title">
                {{ $sectionNumber }}. {{ $section['title'] }}
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Account Code</th>
                        <th>Account Name</th>
                        <th class="amount">Amount (KES)</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($section['accounts'] as $account)
                        <tr>
                            <td>{{ $account['code'] }}</td>
                            <td>{{ $account['name'] }}</td>
                            <td class="amount">
                                {{ $money($account['amount'] ?? $account['balance'] ?? 0) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">
                                No {{ strtolower($section['title']) }} recorded.
                            </td>
                        </tr>
                    @endforelse

                    <tr class="total-row">
                        <td colspan="2">
                            Total {{ $section['title'] }}
                        </td>
                        <td class="amount">
                            {{ $money($section['total']) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        @php $sectionNumber++; @endphp
    @endforeach

    {{-- FINAL RESULT --}}
    <div class="grand-total">
        <div>
            <div class="label">NET {{ $status }}</div>
            <div class="period">
                Gross Profit less all expenses
            </div>
        </div>

        <div class="value {{ $isLoss ? 'loss' : 'profit' }}">
            KES {{ $money(abs($netProfit)) }}

            @if ($isLoss)
                (LOSS)
            @elseif ($isBreakEven)
                (BREAK-EVEN)
            @else
                (PROFIT)
            @endif
        </div>
    </div>

    {{-- PROFITABILITY --}}
    <div class="section">
        <div class="section-title">
            {{ $sectionNumber }}. Profitability Analysis
        </div>

        <table>
            <tbody>
                <tr>
                    <td>Gross Profit Margin</td>
                    <td class="amount">
                        {{ number_format((float) ($report['gross_profit_margin'] ?? 0), 2) }}%
                    </td>
                </tr>

                <tr>
                    <td>Net Profit Margin</td>
                    <td class="amount">
                        {{ number_format((float) ($report['net_profit_margin'] ?? 0), 2) }}%
                    </td>
                </tr>

                <tr>
                    <td>Total Expenses</td>
                    <td class="amount">
                        KES {{ $money($totalExpenses) }}
                    </td>
                </tr>

                <tr>
                    <td>Financial Performance</td>
                    <td class="amount">
                        <strong>{{ $status }}</strong>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="footer">
        <p>
            This statement is generated from posted accounting journal entries
            for the reporting period indicated above.
        </p>

        <p>
            Revenue is recognised on an accrual basis. Customer receipts and
            outstanding balances are not treated as additional revenue.
        </p>

        <p>
            Generated on {{ now()->format('d M Y, h:i A') }}
        </p>

        <strong>DIETERAI PHARMACY — FINANCIAL REPORT</strong>
    </div>

</div>

</body>
</html>