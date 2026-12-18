@php
    $summary = $report['summary'] ?? [];

    $money = fn ($value) => 'KSh ' . number_format((float) ($value ?? 0), 2);

    $start = $startDate ?? request('start_date');
    $end = $endDate ?? request('end_date');

    $expenses = $report['expenses_by_category'] ?? $report['expense_categories'] ?? [];
    $monthly = $report['monthly_performance'] ?? [];

    $grossSales = (float) ($summary['gross_sales'] ?? 0);
    $discounts = (float) ($summary['sales_discounts'] ?? 0);
    $netSales = (float) ($summary['net_sales'] ?? 0);
    $salesTax = (float) ($summary['sales_tax'] ?? 0);
    $costOfGoods = (float) ($summary['cost_of_goods_sold'] ?? 0);
    $grossProfit = (float) ($summary['gross_profit'] ?? 0);
    $operatingExpenses = (float) ($summary['operating_expenses'] ?? 0);
    $financeCosts = (float) ($summary['finance_costs'] ?? 0);
    $stockLosses = (float) ($summary['stock_losses'] ?? 0);
    $otherExpenses = (float) ($summary['other_expenses'] ?? 0);
    $totalExpenses = (float) ($summary['total_expenses'] ?? 0);
    $netProfit = (float) ($summary['net_profit'] ?? 0);
    $grossMargin = (float) ($summary['gross_profit_margin'] ?? 0);
    $netMargin = (float) ($summary['net_profit_margin'] ?? 0);
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profit & Loss Report</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            background: #fff;
            color: #263449;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
        }

        .report {
            max-width: 1050px;
            margin: 0 auto;
        }

        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            padding-bottom: 18px;
            border-bottom: 3px solid #1034A6;
            margin-bottom: 22px;
        }

        .brand {
            color: #1034A6;
            font-size: 24px;
            font-weight: 800;
            margin: 0 0 5px;
        }

        .report-title {
            font-size: 19px;
            font-weight: 800;
            margin: 0 0 5px;
        }

        .muted {
            color: #718096;
            font-size: 11px;
        }

        .period {
            text-align: right;
            line-height: 1.8;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 22px;
        }

        .summary-card {
            border: 1px solid #DCE4EF;
            border-top: 3px solid #1034A6;
            border-radius: 6px;
            padding: 12px;
        }

        .summary-card.profit {
            border-top-color: #15966A;
        }

        .summary-label {
            color: #718096;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .summary-value {
            font-size: 16px;
            font-weight: 800;
        }

        .positive {
            color: #11845D;
        }

        .negative {
            color: #C43D48;
        }

        .columns {
            display: grid;
            grid-template-columns: 1.35fr 1fr;
            gap: 18px;
            align-items: start;
        }

        .section {
            border: 1px solid #E0E6EE;
            border-radius: 6px;
            padding: 15px;
            margin-bottom: 16px;
        }

        .section-title {
            font-size: 14px;
            font-weight: 800;
            margin: 0 0 4px;
        }

        .section-subtitle {
            color: #718096;
            font-size: 10px;
            margin: 0 0 12px;
        }

        .line {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 8px 2px;
            border-bottom: 1px solid #F0F2F5;
        }

        .line:last-child {
            border-bottom: 0;
        }

        .line span:last-child {
            white-space: nowrap;
            font-weight: 600;
        }

        .indent {
            padding-left: 18px;
            color: #607087;
        }

        .total {
            border-top: 1px solid #DCE3EC;
            margin-top: 5px;
            padding-top: 11px;
            font-weight: 800;
        }

        .major {
            background: #F1F5FC;
            padding: 11px;
            margin: 7px 0;
            border-radius: 5px;
            font-weight: 800;
        }

        .final {
            background: #EDF2FF;
            border: 1px solid #D6E0FF;
            border-radius: 5px;
            padding: 13px 10px;
            margin-top: 12px;
            font-size: 14px;
            font-weight: 800;
        }

        .category-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            padding: 9px 0;
            border-bottom: 1px solid #EDF1F5;
        }

        .category-row:last-child {
            border-bottom: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 11px;
        }

        th {
            text-align: left;
            background: #F2F5FA;
            color: #526176;
            padding: 10px;
            font-size: 10px;
            text-transform: uppercase;
        }

        td {
            padding: 9px 10px;
            border-bottom: 1px solid #E8EDF3;
        }

        .numeric {
            text-align: right;
            white-space: nowrap;
        }

        .footer {
            border-top: 1px solid #DCE3EC;
            padding-top: 12px;
            margin-top: 22px;
            display: flex;
            justify-content: space-between;
            color: #718096;
            font-size: 10px;
        }

        .no-data {
            color: #718096;
            padding: 12px 0;
            text-align: center;
        }

        @media print {
            body {
                padding: 0;
            }

            .report {
                max-width: none;
            }

            .section, .summary-card {
                break-inside: avoid;
            }

            .no-print {
                display: none !important;
            }

            @page {
                size: A4;
                margin: 12mm;
            }
        }

        @media screen and (max-width: 700px) {
            body {
                padding: 12px;
            }

            .summary {
                grid-template-columns: repeat(2, 1fr);
            }

            .columns {
                grid-template-columns: 1fr;
            }

            .report-header {
                flex-direction: column;
            }

            .period {
                text-align: left;
            }
        }
    </style>
</head>

<body>
<div class="report">

    <div class="report-header">
        <div>
            <h1 class="brand">DIETERAI PHARMACY</h1>
            <h2 class="report-title">Profit &amp; Loss Statement</h2>
            <div class="muted">Financial performance report</div>
        </div>

        <div class="period">
            <strong>Reporting period</strong><br>
            {{ \Carbon\Carbon::parse($start)->format('d M Y') }}
            –
            {{ \Carbon\Carbon::parse($end)->format('d M Y') }}<br>
            <span class="muted">
                Generated {{ now()->format('d M Y, h:i A') }}
            </span>
        </div>
    </div>

    <div class="summary">
        <div class="summary-card">
            <div class="summary-label">Net Sales</div>
            <div class="summary-value">{{ $money($netSales) }}</div>
        </div>

        <div class="summary-card">
            <div class="summary-label">Cost of Goods Sold</div>
            <div class="summary-value">{{ $money($costOfGoods) }}</div>
        </div>

        <div class="summary-card profit">
            <div class="summary-label">Gross Profit</div>
            <div class="summary-value {{ $grossProfit >= 0 ? 'positive' : 'negative' }}">
                {{ $money($grossProfit) }}
            </div>
        </div>

        <div class="summary-card profit">
            <div class="summary-label">Net Profit / (Loss)</div>
            <div class="summary-value {{ $netProfit >= 0 ? 'positive' : 'negative' }}">
                {{ $money($netProfit) }}
            </div>
        </div>
    </div>

    <div class="columns">
        <section class="section">
            <h3 class="section-title">Statement of Profit or Loss</h3>
            <p class="section-subtitle">Amounts in Kenya Shillings (KSh)</p>

            <div class="line">
                <strong>Gross sales</strong>
                <span>{{ $money($grossSales) }}</span>
            </div>

            <div class="line indent">
                <span>Less: Sales discounts</span>
                <span>({{ $money($discounts) }})</span>
            </div>

            <div class="line total">
                <strong>Net sales revenue</strong>
                <span>{{ $money($netSales) }}</span>
            </div>

            <div class="line indent">
                <span>Less: Cost of goods sold</span>
                <span>({{ $money($costOfGoods) }})</span>
            </div>

            <div class="line major">
                <span>Gross profit</span>
                <span>{{ $money($grossProfit) }}</span>
            </div>

            <br>

            <div class="line">
                <strong>Operating expenses</strong>
                <span>({{ $money($operatingExpenses) }})</span>
            </div>

            <div class="line">
                <span>Finance costs</span>
                <span>({{ $money($financeCosts) }})</span>
            </div>

            <div class="line">
                <span>Stock losses</span>
                <span>({{ $money($stockLosses) }})</span>
            </div>

            <div class="line">
                <span>Other expenses</span>
                <span>({{ $money($otherExpenses) }})</span>
            </div>

            <div class="line total">
                <strong>Total expenses</strong>
                <span>{{ $money($totalExpenses) }}</span>
            </div>

            <div class="line final">
                <span>NET PROFIT / (LOSS)</span>
                <span class="{{ $netProfit >= 0 ? 'positive' : 'negative' }}">
                    {{ $money($netProfit) }}
                </span>
            </div>

            <br>

            <div class="line">
                <span>Sales tax disclosed separately</span>
                <span>{{ $money($salesTax) }}</span>
            </div>

            <p class="muted">
                Sales tax is excluded from revenue and profit in this statement.
                Customer collections and supplier payments are not treated as
                revenue or expenses.
            </p>
        </section>

        <div>
            <section class="section">
                <h3 class="section-title">Expense Breakdown</h3>
                <p class="section-subtitle">Posted expenses by category</p>

                @forelse($expenses as $expense)
                    @php
                        $categoryName = data_get($expense, 'category')
                            ?? data_get($expense, 'category_name')
                            ?? data_get($expense, 'name')
                            ?? 'Uncategorised';

                        $categoryAmount = data_get($expense, 'amount')
                            ?? data_get($expense, 'total')
                            ?? data_get($expense, 'total_amount')
                            ?? 0;
                    @endphp

                    <div class="category-row">
                        <span>{{ $categoryName }}</span>
                        <strong>{{ $money($categoryAmount) }}</strong>
                    </div>
                @empty
                    <div class="no-data">No posted expenses for this period.</div>
                @endforelse

                <div class="category-row total">
                    <strong>Total expenses</strong>
                    <strong>{{ $money($totalExpenses) }}</strong>
                </div>
            </section>

            <section class="section">
                <h3 class="section-title">Profitability Ratios</h3>

                <div class="category-row">
                    <span>Gross profit margin</span>
                    <strong>{{ number_format($grossMargin, 2) }}%</strong>
                </div>

                <div class="category-row">
                    <span>Net profit margin</span>
                    <strong>{{ number_format($netMargin, 2) }}%</strong>
                </div>
            </section>
        </div>
    </div>

    <section class="section">
        <h3 class="section-title">Monthly Performance</h3>
        <p class="section-subtitle">
            Financial performance within the selected reporting period
        </p>

        <table>
            <thead>
                <tr>
                    <th>Period</th>
                    <th class="numeric">Net Sales</th>
                    <th class="numeric">Cost of Goods</th>
                    <th class="numeric">Gross Profit</th>
                    <th class="numeric">Expenses</th>
                    <th class="numeric">Net Profit / (Loss)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($monthly as $month)
                    @php
                        $monthName = data_get($month, 'month')
                            ?? data_get($month, 'period')
                            ?? data_get($month, 'label')
                            ?? '—';

                        $monthSales = (float) (data_get($month, 'net_sales') ?? 0);
                        $monthCost = (float) (data_get($month, 'cost_of_goods_sold')
                            ?? data_get($month, 'cogs') ?? 0);
                        $monthGross = (float) (data_get($month, 'gross_profit')
                            ?? ($monthSales - $monthCost));
                        $monthExpenses = (float) (data_get($month, 'expenses')
                            ?? data_get($month, 'total_expenses') ?? 0);
                        $monthProfit = (float) (data_get($month, 'net_profit')
                            ?? ($monthGross - $monthExpenses));
                    @endphp

                    <tr>
                        <td>{{ $monthName }}</td>
                        <td class="numeric">{{ $money($monthSales) }}</td>
                        <td class="numeric">{{ $money($monthCost) }}</td>
                        <td class="numeric">{{ $money($monthGross) }}</td>
                        <td class="numeric">{{ $money($monthExpenses) }}</td>
                        <td class="numeric {{ $monthProfit >= 0 ? 'positive' : 'negative' }}">
                            <strong>{{ $money($monthProfit) }}</strong>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="no-data">
                            No monthly performance data available.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <div class="footer">
        <span>Dieterai Pharmacy Management System</span>
        <span>Confidential Financial Report</span>
    </div>

    <div class="no-print" style="text-align:center;margin-top:20px;">
        <button onclick="window.print()"
                style="background:#1034A6;color:#fff;border:0;border-radius:6px;padding:10px 20px;cursor:pointer;">
            Print Report
        </button>
    </div>

</div>

<script>
    window.addEventListener('load', function () {
        window.print();
    });
</script>
</body>
</html>
