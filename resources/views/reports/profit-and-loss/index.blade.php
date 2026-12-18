@extends('layouts.app')

@section('title', 'Profit & Loss')

@section('content')
@php
    $summary = $report['summary'] ?? [];

    $money = fn ($value) => 'KSh ' . number_format((float) ($value ?? 0), 2);

    $start = $startDate ?? request('start_date', now()->startOfMonth()->format('Y-m-d'));
    $end = $endDate ?? request('end_date', now()->format('Y-m-d'));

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

<style>
    .pl-page {
        --pl-primary: #1034A6;
        --pl-primary-dark: #0B277E;
        --pl-stone: #738BA5;
        --pl-bg: #F3F6FA;
        --pl-text: #263449;
        --pl-muted: #718096;
        color: var(--pl-text);
        width: 100%;
    }

    .pl-page * { box-sizing: border-box; }

    .pl-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .pl-title {
        font-size: 23px;
        font-weight: 750;
        letter-spacing: -.5px;
        margin: 0;
        color: #172B4D;
    }

    .pl-subtitle {
        color: var(--pl-muted);
        font-size: 13px;
        margin: 5px 0 0;
    }

    .pl-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .pl-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        border: 1px solid #D8E0EA;
        border-radius: 8px;
        padding: 9px 13px;
        background: #fff;
        color: #34445B;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
    }

    .pl-btn-primary {
        background: var(--pl-primary);
        border-color: var(--pl-primary);
        color: #fff;
    }

    .pl-btn:hover { opacity: .9; }

    .pl-filter, .pl-card, .pl-statement {
        background: #fff;
        border: 1px solid #E3E9F0;
        border-radius: 11px;
        box-shadow: 0 2px 7px rgba(20, 40, 70, .035);
    }

    .pl-filter {
        padding: 15px;
        margin-bottom: 17px;
    }

    .pl-filter-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(160px, 1fr)) auto;
        align-items: end;
        gap: 12px;
    }

    .pl-field label {
        display: block;
        font-size: 11px;
        color: #607087;
        font-weight: 750;
        margin-bottom: 6px;
    }

    .pl-field input {
        width: 100%;
        height: 39px;
        border: 1px solid #D8E0EA;
        border-radius: 7px;
        padding: 0 10px;
        color: #263449;
        background: #fff;
        font-size: 13px;
    }

    .pl-summary-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 17px;
    }

    .pl-card {
        padding: 15px;
        min-width: 0;
    }

    .pl-card-label {
        color: #718096;
        font-size: 11px;
        font-weight: 750;
        text-transform: uppercase;
        letter-spacing: .35px;
    }

    .pl-card-value {
        font-size: clamp(17px, 2vw, 23px);
        font-weight: 800;
        margin-top: 9px;
        letter-spacing: -.4px;
        overflow-wrap: anywhere;
    }

    .pl-card-note {
        color: #8794A6;
        font-size: 11px;
        margin-top: 5px;
    }

    .pl-card-accent {
        border-top: 3px solid var(--pl-primary);
    }

    .pl-card-profit {
        border-top: 3px solid #15966A;
    }

    .pl-card-loss {
        border-top: 3px solid #D94848;
    }

    .pl-positive { color: #11845D; }
    .pl-negative { color: #C43D48; }
    .pl-primary-text { color: var(--pl-primary); }

    .pl-content-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.5fr) minmax(280px, .85fr);
        gap: 15px;
        align-items: start;
    }

    .pl-section-title {
        font-size: 14px;
        font-weight: 800;
        margin: 0;
        color: #243650;
    }

    .pl-section-subtitle {
        color: var(--pl-muted);
        font-size: 11px;
        margin: 4px 0 0;
    }

    .pl-statement {
        padding: 18px;
    }

    .pl-statement-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        padding-bottom: 14px;
        border-bottom: 1px solid #E8EDF3;
        margin-bottom: 10px;
    }

    .pl-period {
        font-size: 11px;
        color: var(--pl-muted);
        text-align: right;
    }

    .pl-line {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 12px;
        padding: 8px 2px;
        font-size: 12px;
    }

    .pl-line-label { color: #526176; }
    .pl-line-value {
        font-weight: 650;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .pl-line-indent { padding-left: 17px; }

    .pl-line-total {
        border-top: 1px solid #E5EAF0;
        margin-top: 5px;
        padding-top: 11px;
        font-weight: 800;
    }

    .pl-line-major {
        background: #F4F7FC;
        border-radius: 7px;
        padding: 10px;
        margin: 5px 0;
        font-weight: 800;
    }

    .pl-line-final {
        background: #EDF2FF;
        border: 1px solid #D9E3FF;
        border-radius: 8px;
        padding: 13px 10px;
        margin-top: 12px;
        font-size: 14px;
        font-weight: 850;
    }

    .pl-divider {
        border: 0;
        border-top: 1px dashed #DCE3EC;
        margin: 12px 0;
    }

    .pl-side-stack {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .pl-side-card {
        padding: 16px;
    }

    .pl-category-row {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 0;
        border-bottom: 1px solid #EEF1F5;
        font-size: 12px;
    }

    .pl-category-row:last-child { border-bottom: 0; }

    .pl-category-name {
        color: #526176;
        font-weight: 600;
    }

    .pl-category-amount {
        font-weight: 750;
        white-space: nowrap;
    }

    .pl-table-wrap {
        overflow-x: auto;
        width: 100%;
    }

    .pl-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 680px;
        font-size: 12px;
    }

    .pl-table th {
        text-align: left;
        color: #68788E;
        background: #F7F9FC;
        padding: 11px 12px;
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: .35px;
        white-space: nowrap;
    }

    .pl-table td {
        padding: 11px 12px;
        border-top: 1px solid #EDF1F5;
        color: #40516A;
    }

    .pl-table .numeric {
        text-align: right;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .pl-empty {
        color: #8290A3;
        text-align: center;
        padding: 22px 10px;
        font-size: 12px;
    }

    .pl-bottom { margin-top: 15px; }

    .pl-margin-row {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        padding: 9px 0;
        font-size: 12px;
    }

    .pl-margin-track {
        height: 7px;
        background: #E9EEF5;
        border-radius: 20px;
        overflow: hidden;
        margin: 5px 0 12px;
    }

    .pl-margin-fill {
        height: 100%;
        background: var(--pl-primary);
        border-radius: 20px;
    }

    @media (max-width: 1050px) {
        .pl-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .pl-content-grid { grid-template-columns: 1fr; }
    }

    @media (max-width: 600px) {
        .pl-title { font-size: 20px; }
        .pl-filter-grid { grid-template-columns: 1fr 1fr; }
        .pl-filter-grid .pl-filter-submit { grid-column: 1 / -1; }
        .pl-summary-grid { gap: 8px; }
        .pl-card { padding: 12px; }
        .pl-card-value { font-size: 17px; }
        .pl-statement { padding: 13px; }
        .pl-header { align-items: stretch; }
        .pl-actions { width: 100%; }
        .pl-actions .pl-btn { flex: 1; }
    }

    @media print {
        .pl-no-print, .sidebar, aside, nav, header {
            display: none !important;
        }

        .pl-page { color: #111; }
        .pl-card, .pl-statement {
            box-shadow: none;
            break-inside: avoid;
        }

        .pl-content-grid { grid-template-columns: 1fr 1fr; }
        body { background: #fff !important; }
    }
</style>

<div class="pl-page">
    <div class="pl-header">
        <div>
            <h1 class="pl-title">Profit &amp; Loss</h1>
            <p class="pl-subtitle">
                Financial performance, sales revenue, cost of sales and expenses for the selected period.
            </p>
        </div>

        <div class="pl-actions pl-no-print">
            <a href="{{ route('reports.profit-and-loss.csv', ['start_date' => $start, 'end_date' => $end]) }}"
               class="pl-btn">
                <span>↓</span> Export CSV
            </a>

            <a href="{{ route('reports.profit-and-loss.print', ['start_date' => $start, 'end_date' => $end]) }}"
               target="_blank"
               class="pl-btn pl-btn-primary">
                <span>▤</span> Print Report
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('reports.profit-and-loss.index') }}"
          class="pl-filter pl-no-print">
        <div class="pl-filter-grid">
            <div class="pl-field">
                <label for="start_date">Start date</label>
                <input type="date" id="start_date" name="start_date"
                       value="{{ $start }}" required>
            </div>

            <div class="pl-field">
                <label for="end_date">End date</label>
                <input type="date" id="end_date" name="end_date"
                       value="{{ $end }}" required>
            </div>

            <div class="pl-filter-submit">
                <button type="submit" class="pl-btn pl-btn-primary" style="height:39px;width:100%;">
                    Apply Filter
                </button>
            </div>
        </div>
    </form>

    <div class="pl-summary-grid">
        <div class="pl-card pl-card-accent">
            <div class="pl-card-label">Net Sales</div>
            <div class="pl-card-value pl-primary-text">{{ $money($netSales) }}</div>
            <div class="pl-card-note">After sales discounts</div>
        </div>

        <div class="pl-card">
            <div class="pl-card-label">Cost of Goods Sold</div>
            <div class="pl-card-value">{{ $money($costOfGoods) }}</div>
            <div class="pl-card-note">Cost of medicines sold</div>
        </div>

        <div class="pl-card pl-card-profit">
            <div class="pl-card-label">Gross Profit</div>
            <div class="pl-card-value {{ $grossProfit >= 0 ? 'pl-positive' : 'pl-negative' }}">
                {{ $money($grossProfit) }}
            </div>
            <div class="pl-card-note">Gross margin: {{ number_format($grossMargin, 2) }}%</div>
        </div>

        <div class="pl-card {{ $netProfit >= 0 ? 'pl-card-profit' : 'pl-card-loss' }}">
            <div class="pl-card-label">Net Profit / (Loss)</div>
            <div class="pl-card-value {{ $netProfit >= 0 ? 'pl-positive' : 'pl-negative' }}">
                {{ $money($netProfit) }}
            </div>
            <div class="pl-card-note">Net margin: {{ number_format($netMargin, 2) }}%</div>
        </div>
    </div>

    <div class="pl-content-grid">
        <section class="pl-statement">
            <div class="pl-statement-header">
                <div>
                    <h2 class="pl-section-title">Statement of Profit or Loss</h2>
                    <p class="pl-section-subtitle">Accrual-based financial summary</p>
                </div>
                <div class="pl-period">
                    Reporting period<br>
                    <strong>{{ \Carbon\Carbon::parse($start)->format('d M Y') }}</strong>
                    to
                    <strong>{{ \Carbon\Carbon::parse($end)->format('d M Y') }}</strong>
                </div>
            </div>

            <div class="pl-line">
                <span class="pl-line-label"><strong>Revenue</strong></span>
                <span class="pl-line-value">{{ $money($grossSales) }}</span>
            </div>
            <div class="pl-line pl-line-indent">
                <span class="pl-line-label">Less: Sales discounts</span>
                <span class="pl-line-value pl-negative">({{ $money($discounts) }})</span>
            </div>
            <div class="pl-line pl-line-total">
                <span>Net sales revenue</span>
                <span>{{ $money($netSales) }}</span>
            </div>

            <div class="pl-line pl-line-indent">
                <span class="pl-line-label">Less: Cost of goods sold</span>
                <span class="pl-line-value">({{ $money($costOfGoods) }})</span>
            </div>
            <div class="pl-line pl-line-major">
                <span>Gross profit</span>
                <span>{{ $money($grossProfit) }}</span>
            </div>

            <hr class="pl-divider">

            <div class="pl-line">
                <span class="pl-line-label"><strong>Operating expenses</strong></span>
                <span class="pl-line-value">({{ $money($operatingExpenses) }})</span>
            </div>
            <div class="pl-line">
                <span class="pl-line-label">Finance costs</span>
                <span class="pl-line-value">({{ $money($financeCosts) }})</span>
            </div>
            <div class="pl-line">
                <span class="pl-line-label">Stock losses</span>
                <span class="pl-line-value">({{ $money($stockLosses) }})</span>
            </div>
            <div class="pl-line">
                <span class="pl-line-label">Other expenses</span>
                <span class="pl-line-value">({{ $money($otherExpenses) }})</span>
            </div>
            <div class="pl-line pl-line-total">
                <span>Total expenses</span>
                <span>{{ $money($totalExpenses) }}</span>
            </div>

            <div class="pl-line pl-line-final">
                <span>NET PROFIT / (LOSS)</span>
                <span class="{{ $netProfit >= 0 ? 'pl-positive' : 'pl-negative' }}">
                    {{ $money($netProfit) }}
                </span>
            </div>

            <hr class="pl-divider">

            <div class="pl-line">
                <span class="pl-line-label">Sales tax collected (disclosed separately)</span>
                <span class="pl-line-value">{{ $money($salesTax) }}</span>
            </div>
            <p class="pl-section-subtitle" style="line-height:1.6;">
                Sales tax is shown separately and is not included in sales revenue or profit.
                Customer collections and supplier payments are not treated as revenue or expenses
                in this report.
            </p>
        </section>

        <div class="pl-side-stack">
            <section class="pl-card pl-side-card">
                <h2 class="pl-section-title">Expense Breakdown</h2>
                <p class="pl-section-subtitle">Posted expenses recognised in this period</p>

                @if(count($expenses))
                    @foreach($expenses as $expense)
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

                        <div class="pl-category-row">
                            <span class="pl-category-name">{{ $categoryName }}</span>
                            <span class="pl-category-amount">{{ $money($categoryAmount) }}</span>
                        </div>
                    @endforeach
                @else
                    <div class="pl-empty">No posted expenses found for this period.</div>
                @endif

                <div class="pl-category-row" style="border-top:1px solid #DDE5EE;margin-top:5px;">
                    <strong>Total expenses</strong>
                    <strong>{{ $money($totalExpenses) }}</strong>
                </div>
            </section>

            <section class="pl-card pl-side-card">
                <h2 class="pl-section-title">Profitability</h2>
                <p class="pl-section-subtitle">Margins for the selected reporting period</p>

                <div class="pl-margin-row">
                    <span>Gross profit margin</span>
                    <strong>{{ number_format($grossMargin, 2) }}%</strong>
                </div>
                <div class="pl-margin-track">
                    <div class="pl-margin-fill"
                         style="width:{{ min(100, max(0, $grossMargin)) }}%;"></div>
                </div>

                <div class="pl-margin-row">
                    <span>Net profit margin</span>
                    <strong>{{ number_format($netMargin, 2) }}%</strong>
                </div>
                <div class="pl-margin-track">
                    <div class="pl-margin-fill"
                         style="width:{{ min(100, max(0, $netMargin)) }}%;"></div>
                </div>
            </section>
        </div>
    </div>

    <section class="pl-card pl-bottom">
        <div style="margin-bottom:13px;">
            <h2 class="pl-section-title">Monthly Performance</h2>
            <p class="pl-section-subtitle">Sales, cost of goods sold and profit by month within the selected period</p>
        </div>

        <div class="pl-table-wrap">
            <table class="pl-table">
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
                            $monthGross = (float) (data_get($month, 'gross_profit') ?? ($monthSales - $monthCost));
                            $monthExpenses = (float) (data_get($month, 'expenses')
                                ?? data_get($month, 'total_expenses') ?? 0);
                            $monthProfit = (float) (data_get($month, 'net_profit')
                                ?? ($monthGross - $monthExpenses));
                        @endphp
                        <tr>
                            <td><strong>{{ $monthName }}</strong></td>
                            <td class="numeric">{{ $money($monthSales) }}</td>
                            <td class="numeric">{{ $money($monthCost) }}</td>
                            <td class="numeric">{{ $money($monthGross) }}</td>
                            <td class="numeric">{{ $money($monthExpenses) }}</td>
                            <td class="numeric {{ $monthProfit >= 0 ? 'pl-positive' : 'pl-negative' }}">
                                <strong>{{ $money($monthProfit) }}</strong>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="pl-empty">
                                No monthly performance data available for this period.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <p class="pl-subtitle" style="text-align:right;margin-top:12px;">
        Report generated on {{ now()->format('d M Y, h:i A') }}
    </p>
</div>
@endsection
