@php
    $money = fn ($value) => 'KSh ' . number_format((float) ($value ?? 0), 2);

    $activitySections = [
        [
            'key' => 'operating_activities',
            'title' => 'Operating Activities',
            'net' => $report['net_operating_cash_flow'] ?? 0,
        ],
        [
            'key' => 'investing_activities',
            'title' => 'Investing Activities',
            'net' => $report['net_investing_cash_flow'] ?? 0,
        ],
        [
            'key' => 'financing_activities',
            'title' => 'Financing Activities',
            'net' => $report['net_financing_cash_flow'] ?? 0,
        ],
        [
            'key' => 'unclassified_activities',
            'title' => 'Unclassified Movements',
            'net' => $report['net_unclassified_cash_flow'] ?? 0,
        ],
    ];

    $transactions = $report['transactions'] ?? [];
    $cashBalances = $report['cash_account_balances'] ?? [];
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cash Flow Statement</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px;
            color: #263449;
            background: #fff;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            line-height: 1.5;
        }

        .report {
            max-width: 1100px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            padding-bottom: 18px;
            border-bottom: 2px solid #1034A6;
            margin-bottom: 20px;
        }

        .header h1 {
            color: #1034A6;
            font-size: 23px;
            margin: 0 0 5px;
            text-transform: uppercase;
            letter-spacing: .5px;
        }

        .header p {
            color: #718096;
            margin: 3px 0;
        }

        .period {
            margin-top: 10px;
            font-weight: bold;
            color: #263449;
        }

        .section {
            margin-bottom: 22px;
            page-break-inside: avoid;
        }

        .section-title {
            background: #eef2ff;
            color: #1034A6;
            font-weight: bold;
            padding: 9px 11px;
            border-left: 4px solid #1034A6;
            margin-bottom: 10px;
            font-size: 13px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }

        .summary-box {
            border: 1px solid #dce3ec;
            padding: 12px;
            border-radius: 4px;
        }

        .summary-label {
            color: #718096;
            font-size: 10px;
            margin-bottom: 5px;
            text-transform: uppercase;
        }

        .summary-value {
            font-size: 15px;
            font-weight: bold;
            color: #263449;
        }

        .positive {
            color: #198754;
        }

        .negative {
            color: #dc3545;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        th, td {
            padding: 8px 7px;
            border: 1px solid #dce3ec;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #f3f6fa;
            color: #263449;
            font-weight: bold;
        }

        .text-end {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .muted {
            color: #718096;
        }

        .total-row {
            background: #f3f6fa;
            font-weight: bold;
        }

        .closing-box {
            border: 2px solid #1034A6;
            padding: 14px;
            margin-top: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: bold;
            font-size: 15px;
        }

        .reconciliation {
            padding: 12px;
            border: 1px solid #dce3ec;
            margin-bottom: 20px;
        }

        .status {
            font-weight: bold;
        }

        .footer {
            margin-top: 30px;
            padding-top: 12px;
            border-top: 1px solid #dce3ec;
            color: #718096;
            font-size: 10px;
            text-align: center;
        }

        .print-actions {
            max-width: 1100px;
            margin: 0 auto 20px;
            text-align: right;
        }

        .print-button {
            background: #1034A6;
            color: #fff;
            border: 0;
            padding: 9px 18px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }

        @media print {
            body {
                padding: 0;
                font-size: 10px;
            }

            .report {
                max-width: none;
            }

            .print-actions {
                display: none;
            }

            .section {
                page-break-inside: avoid;
            }

            table {
                page-break-inside: auto;
            }

            tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }

            @page {
                size: A4 landscape;
                margin: 12mm;
            }
        }

        @media screen and (max-width: 700px) {
            body {
                padding: 12px;
            }

            .summary-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>

<body>

<div class="print-actions">
    <button onclick="window.print()" class="print-button">
        Print Statement
    </button>
</div>

<div class="report">

    {{-- Header --}}
    <div class="header">
        <h1>Cash Flow Statement</h1>
        <p>DIETERAI PHARMACY</p>
        <p>Direct Method</p>

        <div class="period">
            For the period
            {{ \Carbon\Carbon::parse($fromDate)->format('d F Y') }}
            to
            {{ \Carbon\Carbon::parse($toDate)->format('d F Y') }}
        </div>
    </div>

    {{-- Summary --}}
    <div class="summary-grid">
        <div class="summary-box">
            <div class="summary-label">Opening Cash</div>
            <div class="summary-value">
                {{ $money($report['opening_cash'] ?? 0) }}
            </div>
        </div>

        <div class="summary-box">
            <div class="summary-label">Net Cash Movement</div>
            <div class="summary-value {{ ($report['net_cash_movement'] ?? 0) < 0 ? 'negative' : 'positive' }}">
                {{ $money($report['net_cash_movement'] ?? 0) }}
            </div>
        </div>

        <div class="summary-box">
            <div class="summary-label">Calculated Closing Cash</div>
            <div class="summary-value">
                {{ $money($report['closing_cash'] ?? 0) }}
            </div>
        </div>

        <div class="summary-box">
            <div class="summary-label">Actual Closing Cash</div>
            <div class="summary-value">
                {{ $money($report['actual_closing_cash'] ?? 0) }}
            </div>
        </div>
    </div>

    {{-- Cash Flow Activities --}}
    <div class="section">
        <div class="section-title">Cash Flow Activities</div>

        <table>
            <thead>
                <tr>
                    <th>Activity</th>
                    <th class="text-end">Cash Inflows</th>
                    <th class="text-end">Cash Outflows</th>
                    <th class="text-end">Net Cash Flow</th>
                </tr>
            </thead>

            <tbody>
                @foreach($activitySections as $section)
                    @php
                        $activity = $report[$section['key']] ?? [];
                        $inflows = (float) ($activity['total_inflows'] ?? 0);
                        $outflows = (float) ($activity['total_outflows'] ?? 0);
                        $net = (float) ($section['net'] ?? 0);
                    @endphp

                    <tr>
                        <td>{{ $section['title'] }}</td>
                        <td class="text-end">{{ $money($inflows) }}</td>
                        <td class="text-end">{{ $money($outflows) }}</td>
                        <td class="text-end {{ $net < 0 ? 'negative' : 'positive' }}">
                            {{ $money($net) }}
                        </td>
                    </tr>
                @endforeach

                <tr class="total-row">
                    <td colspan="3">Net Cash Movement</td>
                    <td class="text-end">
                        {{ $money($report['net_cash_movement'] ?? 0) }}
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="closing-box">
            <span>Closing Cash Balance</span>
            <span>{{ $money($report['closing_cash'] ?? 0) }}</span>
        </div>
    </div>

    {{-- Reconciliation --}}
    <div class="section">
        <div class="section-title">Cash Reconciliation</div>

        <div class="reconciliation">
            <table>
                <tbody>
                    <tr>
                        <td>Calculated Closing Cash</td>
                        <td class="text-end">
                            {{ $money($report['closing_cash'] ?? 0) }}
                        </td>
                    </tr>
                    <tr>
                        <td>Actual Closing Cash</td>
                        <td class="text-end">
                            {{ $money($report['actual_closing_cash'] ?? 0) }}
                        </td>
                    </tr>
                    <tr>
                        <td>Reconciliation Difference</td>
                        <td class="text-end">
                            {{ $money($report['reconciliation_difference'] ?? 0) }}
                        </td>
                    </tr>
                    <tr>
                        <td>Reconciliation Status</td>
                        <td class="text-end status">
                            @if($report['is_reconciled'] ?? false)
                                <span class="positive">RECONCILED</span>
                            @else
                                <span class="negative">DIFFERENCE FOUND</span>
                            @endif
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Cash Account Breakdown --}}
    <div class="section">
        <div class="section-title">Cash and Bank Account Breakdown</div>

        <table>
            <thead>
                <tr>
                    <th>Account Code</th>
                    <th>Account Name</th>
                    <th class="text-end">Opening Balance</th>
                    <th class="text-end">Debit Movements</th>
                    <th class="text-end">Credit Movements</th>
                    <th class="text-end">Net Movement</th>
                    <th class="text-end">Closing Balance</th>
                </tr>
            </thead>

            <tbody>
                @forelse($cashBalances as $balance)
                    <tr>
                        <td>{{ $balance['account_code'] ?? '—' }}</td>
                        <td>{{ $balance['account_name'] ?? '—' }}</td>
                        <td class="text-end">
                            {{ $money($balance['opening_balance'] ?? 0) }}
                        </td>
                        <td class="text-end">
                            {{ $money($balance['total_inflows'] ?? 0) }}
                        </td>
                        <td class="text-end">
                            {{ $money($balance['total_outflows'] ?? 0) }}
                        </td>
                        <td class="text-end">
                            {{ $money($balance['net_movement'] ?? 0) }}
                        </td>
                        <td class="text-end">
                            {{ $money($balance['closing_balance'] ?? 0) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center muted">
                            No cash account balances found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Transaction Details --}}
    <div class="section">
        <div class="section-title">Detailed Cash Flow Transactions</div>

        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Journal Number</th>
                    <th>Description</th>
                    <th>Account</th>
                    <th>Activity</th>
                    <th class="text-end">Cash Inflow</th>
                    <th class="text-end">Cash Outflow</th>
                </tr>
            </thead>

            <tbody>
                @forelse($transactions as $transaction)
                    <tr>
                        <td>
                            {{ !empty($transaction['date']) ? \Carbon\Carbon::parse($transaction['date'])->format('d M Y') : '—' }}
                        </td>
                        <td>{{ $transaction['journal_number'] ?? '—' }}</td>
                        <td>{{ $transaction['description'] ?? '—' }}</td>
                        <td>
                            {{ $transaction['account_name'] ?? '—' }}
                            <br>
                            <span class="muted">
                                {{ $transaction['account_code'] ?? '' }}
                            </span>
                        </td>
                        <td>
                            {{ ucfirst(str_replace('_', ' ', $transaction['activity'] ?? 'unclassified')) }}
                        </td>
                        <td class="text-end">
                            {{ ($transaction['cash_inflow'] ?? 0) > 0 ? $money($transaction['cash_inflow']) : '—' }}
                        </td>
                        <td class="text-end">
                            {{ ($transaction['cash_outflow'] ?? 0) > 0 ? $money($transaction['cash_outflow']) : '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center muted">
                            No cash flow transactions found for this period.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Footer --}}
    <div class="footer">
        <p>
            Generated on {{ now()->format('d F Y, h:i A') }}
        </p>
        <p>
            This statement is generated from posted accounting journal entries.
            Unclassified movements should be reviewed.
        </p>
        <p>
            DIETERAI PHARMACY | Cash Flow Statement
        </p>
    </div>

</div>

</body>
</html>
