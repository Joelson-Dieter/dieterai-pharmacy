<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dieterai Pharmacy - Trial Balance</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            color: #263449;
            font-size: 12px;
            margin: 30px;
        }

        .header {
            text-align: center;
            margin-bottom: 25px;
        }

        .header h1 {
            margin: 0 0 5px;
            font-size: 21px;
        }

        .header p {
            margin: 4px 0;
            color: #64748b;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 10px;
            border-bottom: 1px solid #e2e8f0;
        }

        th {
            background: #f1f5f9;
            text-align: left;
        }

        .number {
            text-align: right;
        }

        tfoot {
            font-weight: bold;
            background: #f1f5f9;
        }

        .status {
            margin-top: 20px;
            font-weight: bold;
        }

        @media print {
            body {
                margin: 10mm;
            }

            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body>

<div class="no-print" style="text-align:right;margin-bottom:20px;">
    <button onclick="window.print()">Print Report</button>
</div>

<div class="header">
    <h1>DIETERAI PHARMACY</h1>
    <h2>TRIAL BALANCE</h2>
    <p>As at {{ \Illuminate\Support\Carbon::parse($asAt)->format('d F Y') }}</p>
    <p>Generated: {{ now()->format('d M Y H:i') }}</p>
</div>

<table>
    <thead>
        <tr>
            <th>Account Code</th>
            <th>Account Name</th>
            <th class="number">Debit (KSh)</th>
            <th class="number">Credit (KSh)</th>
        </tr>
    </thead>

    <tbody>
        @foreach($rows as $row)
            <tr>
                <td>{{ $row->account->code }}</td>
                <td>{{ $row->account->name }}</td>
                <td class="number">
                    {{ $row->debit_balance > 0 ? number_format($row->debit_balance, 2) : '—' }}
                </td>
                <td class="number">
                    {{ $row->credit_balance > 0 ? number_format($row->credit_balance, 2) : '—' }}
                </td>
            </tr>
        @endforeach
    </tbody>

    <tfoot>
        <tr>
            <td colspan="2">TOTAL</td>
            <td class="number">{{ number_format($totalDebits, 2) }}</td>
            <td class="number">{{ number_format($totalCredits, 2) }}</td>
        </tr>
    </tfoot>
</table>

<p class="status">
    Status:
    {{ $isBalanced ? 'BALANCED' : 'OUT OF BALANCE' }}
</p>

</body>
</html>
