@extends('layouts.app')

@section('title', 'Print Balance Sheet')

@section('content')
@php
    $money = fn ($amount) => number_format((float) $amount, 2);

    $formatBalance = function ($amount) use ($money) {
        $amount = (float) $amount;

        return $amount < 0
            ? '(' . $money(abs($amount)) . ')'
            : $money($amount);
    };

    $sections = [
        [
            'title' => 'ASSETS',
            'accounts' => $report['asset_accounts'] ?? [],
            'total' => $report['total_assets'] ?? 0,
        ],
        [
            'title' => 'LIABILITIES',
            'accounts' => $report['liability_accounts'] ?? [],
            'total' => $report['total_liabilities'] ?? 0,
        ],
        [
            'title' => 'EQUITY',
            'accounts' => $report['equity_accounts'] ?? [],
            'total' => $report['total_equity'] ?? 0,
        ],
    ];
@endphp

<style>
    .balance-print {
        max-width: 1050px;
        margin: 0 auto;
        color: #1e293b;
        font-family: Arial, Helvetica, sans-serif;
        font-size: 13px;
    }

    .balance-print-header {
        text-align: center;
        border-bottom: 2px solid #1034A6;
        padding-bottom: 18px;
        margin-bottom: 24px;
    }

    .balance-print-header h1 {
        color: #1034A6;
        font-size: 25px;
        font-weight: 800;
        margin: 0 0 7px;
        letter-spacing: .5px;
    }

    .balance-print-header p {
        margin: 4px 0;
        color: #64748b;
    }

    .report-date {
        font-weight: 700;
        color: #334155 !important;
        margin-top: 12px !important;
    }

    .print-section {
        margin-bottom: 22px;
        page-break-inside: avoid;
    }

    .print-section h2 {
        font-size: 14px;
        font-weight: 800;
        background: #f1f5f9;
        border-left: 4px solid #1034A6;
        padding: 10px 12px;
        margin: 0;
        color: #1e293b;
    }

    .print-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 0;
    }

    .print-table th,
    .print-table td {
        border-bottom: 1px solid #e2e8f0;
        padding: 9px 12px;
        text-align: left;
    }

    .print-table th {
        background: #f8fafc;
        color: #64748b;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: .4px;
    }

    .print-table .amount {
        text-align: right;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .print-table .account-code {
        color: #64748b;
        font-size: 11px;
        margin-top: 3px;
    }

    .print-table tfoot td {
        background: #f1f5f9;
        font-weight: 800;
        border-top: 2px solid #cbd5e1;
        color: #0f172a;
    }

    .position-summary {
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 16px;
        margin-top: 25px;
        page-break-inside: avoid;
    }

    .position-summary h2 {
        font-size: 15px;
        font-weight: 800;
        margin: 0 0 14px;
    }

    .summary-row {
        display: flex;
        justify-content: space-between;
        gap: 20px;
        padding: 8px 0;
        border-bottom: 1px solid #e2e8f0;
    }

    .summary-row:last-child {
        border-bottom: none;
    }

    .summary-row strong {
        font-variant-numeric: tabular-nums;
    }

    .summary-total {
        border-top: 2px solid #334155;
        margin-top: 7px;
        padding-top: 13px;
        font-size: 15px;
        font-weight: 800;
    }

    .balance-status {
        margin-top: 18px;
        padding: 12px 14px;
        border: 1px solid #cbd5e1;
        border-radius: 5px;
        page-break-inside: avoid;
    }

    .balance-status strong {
        display: block;
        margin-bottom: 5px;
    }

    .profit-summary {
        margin-top: 20px;
        padding: 14px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 5px;
        page-break-inside: avoid;
    }

    .profit-summary h3 {
        font-size: 14px;
        font-weight: 800;
        margin: 0 0 10px;
    }

    .profit-value {
        font-size: 19px;
        font-weight: 800;
    }

    .print-footer {
        margin-top: 30px;
        padding-top: 12px;
        border-top: 1px solid #cbd5e1;
        display: flex;
        justify-content: space-between;
        color: #64748b;
        font-size: 10px;
    }

    .print-actions {
        max-width: 1050px;
        margin: 0 auto 20px;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }

    .print-actions button,
    .print-actions a {
        border: 0;
        border-radius: 6px;
        padding: 9px 16px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
    }

    .print-button {
        background: #1034A6;
        color: white;
    }

    .back-button {
        background: #e2e8f0;
        color: #334155;
    }

    @media print {
        @page {
            size: A4 portrait;
            margin: 15mm;
        }

        body {
            background: white !important;
        }

        body * {
            visibility: hidden;
        }

        .balance-print,
        .balance-print * {
            visibility: visible;
        }

        .balance-print {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            max-width: none;
            margin: 0;
            font-size: 11px;
        }

        .print-actions {
            display: none !important;
        }

        .print-section {
            page-break-inside: avoid;
        }

        .print-section h2,
        .print-table th,
        .print-table tfoot td,
        .profit-summary {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>

<div class="print-actions">
    <a href="{{ route('reports.balance-sheet.index', ['as_at_date' => $asAtDate]) }}"
       class="back-button">
        Back to Report
    </a>

    <button type="button"
            onclick="window.print()"
            class="print-button">
        Print Balance Sheet
    </button>
</div>

<div class="balance-print">

    {{-- Header --}}
    <div class="balance-print-header">
        <h1>BALANCE SHEET</h1>
        <p>Statement of Financial Position</p>
        <p class="report-date">
            As at {{ \Carbon\Carbon::parse($asAtDate)->format('d F Y') }}
        </p>
    </div>

    {{-- Assets, Liabilities and Equity --}}
    @foreach($sections as $section)
        <div class="print-section">
            <h2>{{ $section['title'] }}</h2>

            <table class="print-table">
                <thead>
                    <tr>
                        <th>Account Description</th>
                        <th class="amount">Amount (KSh)</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($section['accounts'] as $account)
                        <tr>
                            <td>
                                <div>{{ $account['name'] }}</div>
                                <div class="account-code">
                                    {{ $account['code'] }}
                                </div>
                            </td>

                            <td class="amount">
                                {{ $formatBalance($account['amount'] ?? 0) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2">
                                No account balances recorded.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

                <tfoot>
                    <tr>
                        <td>Total {{ ucfirst(strtolower($section['title'])) }}</td>
                        <td class="amount">
                            {{ $money($section['total']) }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endforeach

    {{-- Financial Position --}}
    <div class="position-summary">
        <h2>FINANCIAL POSITION SUMMARY</h2>

        <div class="summary-row">
            <span>Total Assets</span>
            <strong>{{ $money($report['total_assets'] ?? 0) }}</strong>
        </div>

        <div class="summary-row">
            <span>Total Liabilities</span>
            <strong>{{ $money($report['total_liabilities'] ?? 0) }}</strong>
        </div>

        <div class="summary-row">
            <span>Total Equity</span>
            <strong>{{ $money($report['total_equity'] ?? 0) }}</strong>
        </div>

        <div class="summary-row summary-total">
            <span>Total Liabilities and Equity</span>
            <strong>
                {{ $money($report['total_liabilities_and_equity'] ?? 0) }}
            </strong>
        </div>

        <div class="balance-status">
            <strong>
                {{ ($report['is_balanced'] ?? false)
                    ? 'BALANCE SHEET BALANCED'
                    : 'BALANCE SHEET NOT BALANCED' }}
            </strong>

            <span>
                Balancing Difference:
                KSh {{ $formatBalance($report['difference'] ?? 0) }}
            </span>

            <p style="margin: 6px 0 0; color: #64748b;">
                {{ ($report['is_balanced'] ?? false)
                    ? 'Total assets equal total liabilities plus equity.'
                    : 'Please review the ledger balances and journal postings.' }}
            </p>
        </div>
    </div>

    {{-- Current Year Performance --}}
    <div class="profit-summary">
        <h3>CURRENT-YEAR PERFORMANCE</h3>

        <div style="display:flex; justify-content:space-between; align-items:center; gap:15px;">
            <span>Current-Year Profit / (Loss)</span>

            <strong class="profit-value">
                KSh {{ $formatBalance($report['current_year_profit'] ?? 0) }}
            </strong>
        </div>

        <p style="margin:8px 0 0; color:#64748b;">
            @if($report['is_loss'] ?? false)
                The business is operating at a loss for the current year.
            @elseif($report['is_profitable'] ?? false)
                The business is operating at a profit for the current year.
            @else
                The business is currently at break-even.
            @endif
        </p>
    </div>

    {{-- Footer --}}
    <div class="print-footer">
        <span>
            Balance Sheet | As at {{ \Carbon\Carbon::parse($asAtDate)->format('d M Y') }}
        </span>

        <span>
            Generated {{ now()->format('d M Y, h:i A') }}
        </span>
    </div>

</div>
@endsection
