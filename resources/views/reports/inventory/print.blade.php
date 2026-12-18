<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detailed Inventory Report</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px;
            color: #263449;
            background: #fff;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
        }

        .print-container {
            width: 100%;
            max-width: 100%;
            margin: auto;
        }

        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 16px;
            margin-bottom: 18px;
            border-bottom: 2px solid #1034A6;
        }

        .brand {
            color: #1034A6;
            font-size: 22px;
            font-weight: 800;
        }

        .report-title {
            margin-top: 6px;
            font-size: 17px;
            font-weight: 700;
        }

        .report-subtitle {
            margin-top: 5px;
            color: #718096;
            font-size: 10px;
        }

        .report-meta {
            text-align: right;
            line-height: 1.7;
            color: #526176;
        }

        .section {
            margin-bottom: 20px;
            page-break-inside: auto;
        }

        .section-title {
            margin: 0 0 10px;
            padding-bottom: 7px;
            border-bottom: 1px solid #dce3ec;
            color: #1034A6;
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
        }

        .summary-card {
            padding: 10px;
            border: 1px solid #e1e7ef;
            border-radius: 5px;
            page-break-inside: avoid;
        }

        .summary-label {
            color: #718096;
            font-size: 8px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .summary-value {
            margin-top: 6px;
            color: #263449;
            font-size: 15px;
            font-weight: 800;
        }

        .summary-note {
            margin-top: 4px;
            color: #8491a3;
            font-size: 8px;
        }

        .danger {
            color: #b42318;
        }

        .warning {
            color: #956200;
        }

        .success {
            color: #247344;
        }

        .table-wrap {
            width: 100%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8px;
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
        }

        th {
            padding: 7px 6px;
            background: #edf1f5;
            color: #34445a;
            border: 1px solid #dce3ec;
            text-align: left;
            font-size: 7px;
            font-weight: 800;
            text-transform: uppercase;
        }

        td {
            padding: 6px;
            border: 1px solid #e5eaf0;
            vertical-align: top;
        }

        tbody tr:nth-child(even) {
            background: #f9fafc;
        }

        .right {
            text-align: right;
        }

        .center {
            text-align: center;
        }

        .muted {
            color: #718096;
        }

        .badge {
            display: inline-block;
            padding: 3px 5px;
            border-radius: 3px;
            background: #edf1f5;
            font-size: 7px;
            font-weight: 700;
        }

        .badge-danger {
            background: #fdebea;
            color: #b42318;
        }

        .badge-warning {
            background: #fff4dc;
            color: #956200;
        }

        .badge-success {
            background: #e8f5ed;
            color: #247344;
        }

        .two-column {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .expiry-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
        }

        .expiry-card {
            padding: 10px;
            border: 1px solid #e1e7ef;
            border-radius: 5px;
        }

        .expiry-card strong {
            display: block;
            margin-bottom: 6px;
            color: #526176;
            font-size: 9px;
        }

        .expiry-value {
            font-size: 15px;
            font-weight: 800;
        }

        .footer {
            margin-top: 25px;
            padding-top: 10px;
            border-top: 1px solid #dce3ec;
            color: #718096;
            font-size: 8px;
            text-align: center;
        }

        .print-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-bottom: 15px;
        }

        .print-button {
            padding: 9px 15px;
            border: 0;
            border-radius: 5px;
            background: #1034A6;
            color: #fff;
            font-weight: 700;
            cursor: pointer;
        }

        .back-button {
            padding: 9px 15px;
            border: 1px solid #dce3ec;
            border-radius: 5px;
            background: #fff;
            color: #34445a;
            text-decoration: none;
            font-weight: 700;
        }

        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        @media print {
            body {
                padding: 0;
            }

            .print-actions {
                display: none !important;
            }

            .summary-card,
            .expiry-card {
                break-inside: avoid;
            }

            .section {
                page-break-inside: auto;
            }
        }

        @media screen {
            body {
                background: #eef2f7;
            }

            .print-container {
                max-width: 1400px;
                padding: 25px;
                background: #fff;
            }
        }
    </style>
</head>

<body>

@php
    $summary = $report['summary'];
    $expirySummary = $report['expiry_summary'];
    $movementTotals = $report['movement_totals'];

    $money = fn ($value) => 'KSh ' . number_format((float) $value, 2);
    $quantity = fn ($value) => number_format((float) $value, 2);

    $expiryLabels = [
        30 => 'Next 30 Days',
        60 => 'Next 60 Days',
        90 => 'Next 90 Days',
        180 => 'Next 180 Days',
    ];
@endphp

<div class="print-container">

    <div class="print-actions">
        <a href="{{ route('reports.inventory.index', request()->query()) }}"
           class="back-button">
            Back to Report
        </a>

        <button onclick="window.print()" class="print-button">
            Print Report
        </button>
    </div>

    {{-- Header --}}
    <header class="report-header">
        <div>
            <div class="brand">DIETERAI PHARMACY</div>
            <div class="report-title">Detailed Inventory Report</div>
            <div class="report-subtitle">
                Inventory valuation, stock balances, batch tracking,
                expiry monitoring and movement analysis.
            </div>
        </div>

        <div class="report-meta">
            <strong>Report Date:</strong> {{ now()->format('d M Y') }}<br>
            <strong>Generated:</strong> {{ now()->format('h:i A') }}<br>
            <strong>Report Type:</strong> Inventory Management<br>
            <strong>Currency:</strong> Kenya Shillings (KSh)
        </div>
    </header>

    {{-- Inventory Overview --}}
    <section class="section">
        <h2 class="section-title">Inventory Overview</h2>

        <div class="summary-grid">

            <div class="summary-card">
                <div class="summary-label">Total Medicines</div>
                <div class="summary-value">
                    {{ number_format($summary['total_medicines']) }}
                </div>
                <div class="summary-note">
                    {{ number_format($summary['active_medicines']) }} active /
                    {{ number_format($summary['inactive_medicines']) }} inactive
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-label">Total Batches</div>
                <div class="summary-value">
                    {{ number_format($summary['total_batches']) }}
                </div>
                <div class="summary-note">Recorded inventory batches</div>
            </div>

            <div class="summary-card">
                <div class="summary-label">Available Units</div>
                <div class="summary-value">
                    {{ $quantity($summary['available_units']) }}
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-label">Physical Units</div>
                <div class="summary-value">
                    {{ $quantity($summary['physical_units']) }}
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-label">Purchase Valuation</div>
                <div class="summary-value">
                    {{ $money($summary['purchase_value']) }}
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-label">Potential Sales Value</div>
                <div class="summary-value">
                    {{ $money($summary['potential_sales_value']) }}
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-label">Low Stock Medicines</div>
                <div class="summary-value warning">
                    {{ number_format($summary['low_stock_medicines']) }}
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-label">Out of Stock Medicines</div>
                <div class="summary-value danger">
                    {{ number_format($summary['out_of_stock_medicines']) }}
                </div>
            </div>

        </div>
    </section>

    {{-- Stock Valuation --}}
    <section class="section">
        <h2 class="section-title">Stock Valuation Breakdown</h2>

        <div class="summary-grid">

            <div class="summary-card">
                <div class="summary-label">Usable Stock Units</div>
                <div class="summary-value">
                    {{ $quantity($summary['usable_units']) }}
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-label">Usable Purchase Value</div>
                <div class="summary-value">
                    {{ $money($summary['usable_purchase_value']) }}
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-label">Usable Sales Value</div>
                <div class="summary-value">
                    {{ $money($summary['usable_sales_value']) }}
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-label">Reserved Purchase Value</div>
                <div class="summary-value">
                    {{ $money($summary['reserved_purchase_value']) }}
                </div>
            </div>

        </div>
    </section>

    {{-- Expiry Monitoring --}}
    <section class="section">
        <h2 class="section-title">Expiry Monitoring</h2>

        <div class="expiry-grid">
            @foreach ($expiryLabels as $days => $label)
                @php
                    $expiry = $expirySummary[$days];
                @endphp

                <div class="expiry-card">
                    <strong>{{ $label }}</strong>

                    <div class="expiry-value">
                        {{ number_format((int) ($expiry->batch_count ?? 0)) }}
                        <span class="muted" style="font-size: 8px;">batches</span>
                    </div>

                    <div class="summary-note">
                        Units: {{ $quantity($expiry->units ?? 0) }}
                    </div>

                    <div class="summary-note">
                        Value: {{ $money($expiry->purchase_value ?? 0) }}
                    </div>
                </div>
            @endforeach
        </div>

        <div class="summary-grid" style="margin-top: 9px;">

            <div class="summary-card">
                <div class="summary-label">Expired Batches</div>
                <div class="summary-value danger">
                    {{ number_format($summary['expired_batches']) }}
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-label">Expired Units</div>
                <div class="summary-value danger">
                    {{ $quantity($summary['expired_units']) }}
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-label">Expired Purchase Value</div>
                <div class="summary-value danger">
                    {{ $money($summary['expired_purchase_value']) }}
                </div>
            </div>

        </div>
    </section>

    {{-- Low Stock --}}
    <section class="section">
        <h2 class="section-title">Low Stock Medicines</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Medicine Code</th>
                        <th>Medicine</th>
                        <th class="right">Available Stock</th>
                        <th class="right">Reorder Level</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($lowStockMedicines as $medicine)
                        <tr>
                            <td>{{ $medicine->medicine_code }}</td>
                            <td>{{ $medicine->name }}</td>
                            <td class="right">
                                {{ $quantity($medicine->available_stock) }}
                            </td>
                            <td class="right">
                                {{ $quantity($medicine->reorder_level) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="center">
                                No low-stock medicines found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Out of Stock --}}
    <section class="section">
        <h2 class="section-title">Out of Stock Medicines</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Medicine Code</th>
                        <th>Medicine</th>
                        <th class="right">Available Stock</th>
                        <th class="right">Reorder Level</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($outOfStockMedicines as $medicine)
                        <tr>
                            <td>{{ $medicine->medicine_code }}</td>
                            <td>{{ $medicine->name }}</td>
                            <td class="right danger">
                                {{ $quantity($medicine->available_stock) }}
                            </td>
                            <td class="right">
                                {{ $quantity($medicine->reorder_level) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="center">
                                No out-of-stock medicines found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Medicine Register --}}
    <section class="section">
        <h2 class="section-title">Medicine Stock Register</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Medicine</th>
                        <th>Category</th>
                        <th>Manufacturer</th>
                        <th class="right">Available</th>
                        <th class="right">Reserved</th>
                        <th class="right">Physical</th>
                        <th class="right">Reorder Level</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($medicines as $medicine)
                        <tr>
                            <td>{{ $medicine->medicine_code }}</td>
                            <td>
                                {{ $medicine->name }}
                                @if ($medicine->generic_name)
                                    <div class="muted">{{ $medicine->generic_name }}</div>
                                @endif
                            </td>
                            <td>{{ $medicine->category?->name ?? '—' }}</td>
                            <td>{{ $medicine->manufacturer?->name ?? '—' }}</td>
                            <td class="right">
                                {{ $quantity($medicine->available_stock) }}
                            </td>
                            <td class="right">
                                {{ $quantity($medicine->reserved_stock) }}
                            </td>
                            <td class="right">
                                {{ $quantity($medicine->physical_stock) }}
                            </td>
                            <td class="right">
                                {{ $quantity($medicine->reorder_level) }}
                            </td>
                            <td>
                                @if (!$medicine->is_active)
                                    Inactive
                                @elseif ((float) $medicine->available_stock <= 0)
                                    Out of stock
                                @elseif (
                                    (float) $medicine->reorder_level > 0 &&
                                    (float) $medicine->available_stock <= (float) $medicine->reorder_level
                                )
                                    Low stock
                                @else
                                    In stock
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="center">
                                No medicines found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Batch Register --}}
    <section class="section">
        <h2 class="section-title">Inventory Batch Register</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Batch Code</th>
                        <th>Medicine</th>
                        <th>Batch Number</th>
                        <th>Supplier</th>
                        <th>Received Date</th>
                        <th>Expiry Date</th>
                        <th class="right">Received</th>
                        <th class="right">Available</th>
                        <th class="right">Reserved</th>
                        <th class="right">Purchase Price</th>
                        <th class="right">Selling Price</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($batches as $batch)
                        @php
                            $isExpired = $batch->expiry_date &&
                                \Carbon\Carbon::parse($batch->expiry_date)->lt(today());

                            $isExpiring = !$isExpired &&
                                $batch->expiry_date &&
                                \Carbon\Carbon::parse($batch->expiry_date)->lte(today()->addDays(90));
                        @endphp

                        <tr>
                            <td>{{ $batch->batch_code }}</td>
                            <td>{{ $batch->medicine?->name ?? '—' }}</td>
                            <td>{{ $batch->batch_number }}</td>
                            <td>{{ $batch->supplier?->name ?? '—' }}</td>
                            <td>
                                {{ $batch->received_date ? \Carbon\Carbon::parse($batch->received_date)->format('d M Y') : '—' }}
                            </td>
                            <td>
                                {{ $batch->expiry_date ? \Carbon\Carbon::parse($batch->expiry_date)->format('d M Y') : '—' }}

                                @if ($isExpired)
                                    <span class="badge badge-danger">Expired</span>
                                @elseif ($isExpiring)
                                    <span class="badge badge-warning">Expiring</span>
                                @endif
                            </td>
                            <td class="right">
                                {{ $quantity($batch->received_quantity) }}
                            </td>
                            <td class="right">
                                {{ $quantity($batch->available_quantity) }}
                            </td>
                            <td class="right">
                                {{ $quantity($batch->reserved_quantity) }}
                            </td>
                            <td class="right">
                                {{ $money($batch->purchase_price) }}
                            </td>
                            <td class="right">
                                {{ $money($batch->selling_price) }}
                            </td>
                            <td>{{ ucfirst($batch->status) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="center">
                                No inventory batches found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Movement Summary --}}
    <section class="section">
        <h2 class="section-title">Stock Movement Analysis</h2>

        <div class="summary-grid">

            <div class="summary-card">
                <div class="summary-label">Total Movements</div>
                <div class="summary-value">
                    {{ number_format($movementTotals['movement_count']) }}
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-label">Total Stock In</div>
                <div class="summary-value">
                    {{ $quantity($movementTotals['total_quantity_in']) }}
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-label">Total Stock Out</div>
                <div class="summary-value">
                    {{ $quantity($movementTotals['total_quantity_out']) }}
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-label">Net Movement</div>
                <div class="summary-value">
                    {{ $quantity($movementTotals['net_quantity']) }}
                </div>
            </div>

        </div>

        <h3 style="margin: 14px 0 8px; font-size: 10px;">
            Movement Type Summary
        </h3>

        <table>
            <thead>
                <tr>
                    <th>Movement Type</th>
                    <th class="right">Transactions</th>
                    <th class="right">Quantity In</th>
                    <th class="right">Quantity Out</th>
                    <th class="right">Net Quantity</th>
                    <th class="right">Movement Cost</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($report['movement_summary'] as $movement)
                    <tr>
                        <td>
                            {{ ucwords(str_replace('_', ' ', $movement->movement_type)) }}
                        </td>
                        <td class="right">
                            {{ number_format($movement->movement_count) }}
                        </td>
                        <td class="right">
                            {{ $quantity($movement->total_quantity_in) }}
                        </td>
                        <td class="right">
                            {{ $quantity($movement->total_quantity_out) }}
                        </td>
                        <td class="right">
                            {{ $quantity($movement->net_quantity) }}
                        </td>
                        <td class="right">
                            {{ $money($movement->total_movement_cost) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="center">
                            No stock movement summary found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    {{-- Detailed Movement Register --}}
    <section class="section">
        <h2 class="section-title">Stock Movement Register</h2>

        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Movement Number</th>
                    <th>Medicine</th>
                    <th>Batch</th>
                    <th>Movement Type</th>
                    <th class="right">Before</th>
                    <th class="right">Stock In</th>
                    <th class="right">Stock Out</th>
                    <th class="right">After</th>
                    <th class="right">Unit Cost</th>
                    <th>Performed By</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($movements as $movement)
                    <tr>
                        <td>
                            {{ $movement->movement_date?->format('d M Y H:i') ?? '—' }}
                        </td>
                        <td>{{ $movement->movement_number }}</td>
                        <td>{{ $movement->medicine?->name ?? '—' }}</td>
                        <td>{{ $movement->inventoryBatch?->batch_code ?? '—' }}</td>
                        <td>
                            {{ ucwords(str_replace('_', ' ', $movement->movement_type)) }}
                        </td>
                        <td class="right">
                            {{ $quantity($movement->quantity_before) }}
                        </td>
                        <td class="right">
                            {{ $quantity($movement->quantity_in) }}
                        </td>
                        <td class="right">
                            {{ $quantity($movement->quantity_out) }}
                        </td>
                        <td class="right">
                            {{ $quantity($movement->quantity_after) }}
                        </td>
                        <td class="right">
                            {{ $money($movement->unit_cost) }}
                        </td>
                        <td>{{ $movement->performer?->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="center">
                            No stock movements found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <footer class="footer">
        Dieterai Pharmacy Management System · Detailed Inventory Report ·
        Generated {{ now()->format('d M Y, h:i A') }}
        <br>
        This report is intended for internal inventory management and reconciliation.
    </footer>

</div>

</body>
</html>
