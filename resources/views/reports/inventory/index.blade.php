@extends('layouts.app')

@section('title', 'Detailed Inventory Report')

@section('content')
@php
    $summary = $report['summary'];
    $expirySummary = $report['expiry_summary'];
    $movementTotals = $report['movement_totals'];
    $expiredStock = $report['expired_stock'];

    $money = fn ($value) => 'KSh ' . number_format((float) $value, 2);
    $quantity = fn ($value) => number_format((float) $value, 2);

    $expiryLabels = [
        30 => 'Next 30 Days',
        60 => 'Next 60 Days',
        90 => 'Next 90 Days',
        180 => 'Next 180 Days',
    ];

    $selectedCategory = $categories->firstWhere('id', $filters['category_id'] ?? null);
    $selectedManufacturer = $manufacturers->firstWhere('id', $filters['manufacturer_id'] ?? null);
    $selectedSupplier = $suppliers->firstWhere('id', $filters['supplier_id'] ?? null);
    $selectedMedicine = $medicineOptions->firstWhere('id', $filters['medicine_id'] ?? null);
@endphp

<style>
    .ir-page {
        width: 100%;
        max-width: 100%;
        color: #263449;
        font-family: 'Instrument Sans', sans-serif;
    }

    .ir-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 22px;
    }

    .ir-title {
        margin: 0;
        font-size: 23px;
        font-weight: 750;
        color: #1034A6;
    }

    .ir-subtitle {
        margin: 5px 0 0;
        font-size: 13px;
        color: #718096;
    }

    .ir-actions {
        display: flex;
        gap: 9px;
        flex-wrap: wrap;
    }

    .ir-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 9px 14px;
        border: 1px solid #dce3ec;
        border-radius: 8px;
        background: #fff;
        color: #34445a;
        font-size: 13px;
        font-weight: 650;
        text-decoration: none;
        cursor: pointer;
    }

    .ir-btn-primary {
        background: #1034A6;
        color: #fff;
        border-color: #1034A6;
    }

    .ir-btn:hover {
        opacity: .9;
    }

    .ir-section {
        margin-bottom: 22px;
    }

    .ir-section-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-bottom: 12px;
    }

    .ir-section-title {
        margin: 0;
        color: #263449;
        font-size: 15px;
        font-weight: 750;
    }

    .ir-section-note {
        color: #718096;
        font-size: 11px;
    }

    .ir-cards {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
    }

    .ir-card {
        min-width: 0;
        padding: 15px;
        background: #fff;
        border: 1px solid #e5eaf0;
        border-radius: 10px;
    }

    .ir-card-label {
        color: #718096;
        font-size: 11px;
        font-weight: 650;
        text-transform: uppercase;
        letter-spacing: .35px;
    }

    .ir-card-value {
        margin-top: 7px;
        color: #263449;
        font-size: 21px;
        font-weight: 750;
        overflow-wrap: anywhere;
    }

    .ir-card-foot {
        margin-top: 5px;
        color: #8491a3;
        font-size: 11px;
    }

    .ir-card-primary {
        border-top: 3px solid #1034A6;
    }

    .ir-card-blue {
        border-top: 3px solid #738BA5;
    }

    .ir-card-warning {
        border-top: 3px solid #d69b28;
    }

    .ir-card-danger {
        border-top: 3px solid #d9534f;
    }

    .ir-panel {
        background: #fff;
        border: 1px solid #e5eaf0;
        border-radius: 10px;
        overflow: hidden;
    }

    .ir-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 16px;
        border-bottom: 1px solid #e9edf2;
    }

    .ir-panel-body {
        padding: 15px 16px;
    }

    .ir-filters {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
    }

    .ir-field {
        min-width: 0;
    }

    .ir-field label {
        display: block;
        margin-bottom: 5px;
        color: #526176;
        font-size: 11px;
        font-weight: 700;
    }

    .ir-field input,
    .ir-field select {
        width: 100%;
        min-height: 38px;
        padding: 8px 10px;
        border: 1px solid #dce3ec;
        border-radius: 7px;
        background: #fff;
        color: #263449;
        font-size: 12px;
        outline: none;
    }

    .ir-field input:focus,
    .ir-field select:focus {
        border-color: #1034A6;
        box-shadow: 0 0 0 3px rgba(16, 52, 166, .08);
    }

    .ir-search-select {
        position: relative;
    }

    .ir-search-select input {
        padding-right: 32px;
    }

    .ir-search-select::after {
        content: '⌄';
        position: absolute;
        right: 12px;
        top: 7px;
        color: #738BA5;
        font-size: 17px;
        pointer-events: none;
    }

    .ir-field-hint {
        display: block;
        margin-top: 4px;
        color: #8491a3;
        font-size: 10px;
    }

    .ir-filter-actions {
        display: flex;
        align-items: flex-end;
        gap: 8px;
    }

    .ir-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .ir-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
        white-space: nowrap;
    }

    .ir-table th {
        padding: 11px 12px;
        background: #f5f7fa;
        color: #526176;
        text-align: left;
        font-size: 10px;
        font-weight: 750;
        text-transform: uppercase;
        letter-spacing: .35px;
        border-bottom: 1px solid #e5eaf0;
    }

    .ir-table td {
        padding: 11px 12px;
        border-bottom: 1px solid #edf0f4;
        color: #34445a;
        vertical-align: middle;
    }

    .ir-table tr:last-child td {
        border-bottom: 0;
    }

    .ir-table .text-right {
        text-align: right;
    }

    .ir-muted {
        color: #8491a3;
    }

    .ir-badge {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 700;
        background: #edf1f5;
        color: #526176;
    }

    .ir-badge-success {
        background: #e8f5ed;
        color: #247344;
    }

    .ir-badge-warning {
        background: #fff4dc;
        color: #956200;
    }

    .ir-badge-danger {
        background: #fdebea;
        color: #b42318;
    }

    .ir-badge-info {
        background: #e9eeff;
        color: #1034A6;
    }

    .ir-expiry-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
    }

    .ir-expiry-card {
        padding: 14px;
        border: 1px solid #e5eaf0;
        border-radius: 9px;
        background: #fff;
    }

    .ir-expiry-card strong {
        display: block;
        margin-bottom: 8px;
        font-size: 12px;
        color: #526176;
    }

    .ir-expiry-number {
        font-size: 20px;
        font-weight: 750;
        color: #263449;
    }

    .ir-expiry-meta {
        margin-top: 5px;
        font-size: 11px;
        color: #718096;
    }

    .ir-empty {
        padding: 25px;
        text-align: center;
        color: #8491a3;
        font-size: 12px;
    }

    .ir-pagination {
        padding: 12px 15px;
        border-top: 1px solid #edf0f4;
    }

    .ir-two-columns {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    @media (max-width: 1100px) {
        .ir-cards,
        .ir-expiry-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .ir-filters {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 650px) {
        .ir-cards,
        .ir-expiry-grid,
        .ir-filters,
        .ir-two-columns {
            grid-template-columns: 1fr;
        }

        .ir-card-value {
            font-size: 19px;
        }

        .ir-header {
            display: block;
        }

        .ir-actions {
            margin-top: 13px;
        }

        .ir-actions .ir-btn {
            flex: 1;
        }
    }

    @media print {
        @page {
            size: landscape;
            margin: 12mm;
        }

        body {
            background: #fff !important;
        }

        .ir-actions,
        .ir-filters-panel,
        .ir-pagination,
        .ir-no-print {
            display: none !important;
        }

        .ir-page {
            font-size: 10px;
        }

        .ir-card,
        .ir-panel,
        .ir-expiry-card {
            break-inside: avoid;
        }

        .ir-table {
            font-size: 9px;
        }

        .ir-table th,
        .ir-table td {
            padding: 6px;
        }

        .ir-panel {
            overflow: visible;
        }

        .ir-table-wrap {
            overflow: visible;
        }
    }
</style>

<div class="ir-page">

    {{-- Page Header --}}
    <div class="ir-header">
        <div>
            <h1 class="ir-title">Detailed Inventory Report</h1>
            <p class="ir-subtitle">
                Inventory valuation, medicine balances, batch tracking,
                expiry monitoring and stock movement analysis.
            </p>
        </div>

        <div class="ir-actions">
            <button type="button" onclick="window.print()" class="ir-btn">
                Print Report
            </button>

            <a href="{{ route('reports.inventory.index') }}" class="ir-btn">
                Reset Filters
            </a>
        </div>
    </div>

    {{-- Filters --}}
    <div class="ir-panel ir-section ir-filters-panel">
        <div class="ir-panel-header">
            <h2 class="ir-section-title">Report Filters</h2>
            <span class="ir-section-note">
                Movement dates apply to movement analysis.
            </span>
        </div>

        <div class="ir-panel-body">
            <form method="GET" action="{{ route('reports.inventory.index') }}" id="inventoryReportFilters">

                <div class="ir-filters">

                    {{-- General Search --}}
                    <div class="ir-field">
                        <label for="search">Search Medicine / Batch</label>
                        <input
                            type="text"
                            name="search"
                            id="search"
                            value="{{ $filters['search'] ?? '' }}"
                            placeholder="Name, code, barcode or batch"
                        >
                    </div>

                    {{-- Medicine Search --}}
                    <div class="ir-field">
                        <label for="medicine_search">Medicine</label>

                        <div class="ir-search-select">
                            <input
                                type="text"
                                id="medicine_search"
                                list="medicine_options"
                                value="{{ $selectedMedicine ? $selectedMedicine->name . ' (' . $selectedMedicine->medicine_code . ')' : '' }}"
                                placeholder="Search medicine..."
                                autocomplete="off"
                            >
                        </div>

                        <datalist id="medicine_options">
                            @foreach ($medicineOptions as $medicineOption)
                                <option value="{{ $medicineOption->name }} ({{ $medicineOption->medicine_code }})"></option>
                            @endforeach
                        </datalist>

                        <input
                            type="hidden"
                            name="medicine_id"
                            id="medicine_id"
                            value="{{ $filters['medicine_id'] ?? '' }}"
                        >

                        <span class="ir-field-hint">Search by name or medicine code</span>
                    </div>

                    {{-- Category Search --}}
                    <div class="ir-field">
                        <label for="category_search">Category</label>

                        <div class="ir-search-select">
                            <input
                                type="text"
                                id="category_search"
                                list="category_options"
                                value="{{ $selectedCategory?->name ?? '' }}"
                                placeholder="Search category..."
                                autocomplete="off"
                            >
                        </div>

                        <datalist id="category_options">
                            @foreach ($categories as $category)
                                <option value="{{ $category->name }}"></option>
                            @endforeach
                        </datalist>

                        <input
                            type="hidden"
                            name="category_id"
                            id="category_id"
                            value="{{ $filters['category_id'] ?? '' }}"
                        >
                    </div>

                    {{-- Manufacturer Search --}}
                    <div class="ir-field">
                        <label for="manufacturer_search">Manufacturer</label>

                        <div class="ir-search-select">
                            <input
                                type="text"
                                id="manufacturer_search"
                                list="manufacturer_options"
                                value="{{ $selectedManufacturer?->name ?? '' }}"
                                placeholder="Search manufacturer..."
                                autocomplete="off"
                            >
                        </div>

                        <datalist id="manufacturer_options">
                            @foreach ($manufacturers as $manufacturer)
                                <option value="{{ $manufacturer->name }}"></option>
                            @endforeach
                        </datalist>

                        <input
                            type="hidden"
                            name="manufacturer_id"
                            id="manufacturer_id"
                            value="{{ $filters['manufacturer_id'] ?? '' }}"
                        >
                    </div>

                    {{-- Supplier Search --}}
                    <div class="ir-field">
                        <label for="supplier_search">Supplier</label>

                        <div class="ir-search-select">
                            <input
                                type="text"
                                id="supplier_search"
                                list="supplier_options"
                                value="{{ $selectedSupplier?->name ?? '' }}"
                                placeholder="Search supplier..."
                                autocomplete="off"
                            >
                        </div>

                        <datalist id="supplier_options">
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->name }}"></option>
                            @endforeach
                        </datalist>

                        <input
                            type="hidden"
                            name="supplier_id"
                            id="supplier_id"
                            value="{{ $filters['supplier_id'] ?? '' }}"
                        >
                    </div>

                    {{-- Batch Status --}}
                    <div class="ir-field">
                        <label for="batch_status">Batch Status</label>
                        <select name="batch_status" id="batch_status">
                            <option value="">All statuses</option>

                            @foreach (['active', 'inactive', 'depleted', 'quarantined'] as $status)
                                <option
                                    value="{{ $status }}"
                                    @selected(($filters['batch_status'] ?? '') === $status)
                                >
                                    {{ ucfirst($status) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Expiry Status --}}
                    <div class="ir-field">
                        <label for="expiry_status">Expiry Status</label>
                        <select name="expiry_status" id="expiry_status">
                            <option value="">All expiry statuses</option>

                            <option
                                value="expired"
                                @selected(($filters['expiry_status'] ?? '') === 'expired')
                            >
                                Expired
                            </option>

                            <option
                                value="expiring"
                                @selected(($filters['expiry_status'] ?? '') === 'expiring')
                            >
                                Expiring within 90 days
                            </option>

                            <option
                                value="good"
                                @selected(($filters['expiry_status'] ?? '') === 'good')
                            >
                                More than 90 days
                            </option>
                        </select>
                    </div>

                    {{-- Movement Start Date --}}
                    <div class="ir-field">
                        <label for="start_date">Movement From</label>
                        <input
                            type="date"
                            name="start_date"
                            id="start_date"
                            value="{{ $filters['start_date'] ?? '' }}"
                        >
                    </div>

                    {{-- Movement End Date --}}
                    <div class="ir-field">
                        <label for="end_date">Movement To</label>
                        <input
                            type="date"
                            name="end_date"
                            id="end_date"
                            value="{{ $filters['end_date'] ?? '' }}"
                        >
                    </div>

                    <div class="ir-filter-actions">
                        <button type="submit" class="ir-btn ir-btn-primary">
                            Apply Filters
                        </button>

                        <a href="{{ route('reports.inventory.index') }}" class="ir-btn">
                            Clear
                        </a>
                    </div>

                </div>
            </form>
        </div>
    </div>

    {{-- Inventory Overview --}}
    <section class="ir-section">
        <div class="ir-section-heading">
            <h2 class="ir-section-title">Inventory Overview</h2>
            <span class="ir-section-note">Current inventory position</span>
        </div>

        <div class="ir-cards">

            <div class="ir-card ir-card-primary">
                <div class="ir-card-label">Total Medicines</div>
                <div class="ir-card-value">
                    {{ number_format($summary['total_medicines']) }}
                </div>
                <div class="ir-card-foot">
                    {{ number_format($summary['active_medicines']) }} active ·
                    {{ number_format($summary['inactive_medicines']) }} inactive
                </div>
            </div>

            <div class="ir-card ir-card-blue">
                <div class="ir-card-label">Total Batches</div>
                <div class="ir-card-value">
                    {{ number_format($summary['total_batches']) }}
                </div>
                <div class="ir-card-foot">Recorded inventory batches</div>
            </div>

            <div class="ir-card ir-card-primary">
                <div class="ir-card-label">Available Units</div>
                <div class="ir-card-value">
                    {{ $quantity($summary['available_units']) }}
                </div>
                <div class="ir-card-foot">
                    Current available quantity across all batches
                </div>
            </div>

            <div class="ir-card ir-card-blue">
                <div class="ir-card-label">Physical Units</div>
                <div class="ir-card-value">
                    {{ $quantity($summary['physical_units']) }}
                </div>
                <div class="ir-card-foot">
                    Available plus reserved quantities
                </div>
            </div>

            <div class="ir-card ir-card-primary">
                <div class="ir-card-label">Purchase Valuation</div>
                <div class="ir-card-value">
                    {{ $money($summary['purchase_value']) }}
                </div>
                <div class="ir-card-foot">Recorded batch purchase value</div>
            </div>

            <div class="ir-card ir-card-blue">
                <div class="ir-card-label">Potential Sales Value</div>
                <div class="ir-card-value">
                    {{ $money($summary['potential_sales_value']) }}
                </div>
                <div class="ir-card-foot">Based on available batch selling prices</div>
            </div>

            <div class="ir-card ir-card-warning">
                <div class="ir-card-label">Low Stock Medicines</div>
                <div class="ir-card-value">
                    {{ number_format($summary['low_stock_medicines']) }}
                </div>
                <div class="ir-card-foot">At or below reorder level</div>
            </div>

            <div class="ir-card ir-card-danger">
                <div class="ir-card-label">Out of Stock Medicines</div>
                <div class="ir-card-value">
                    {{ number_format($summary['out_of_stock_medicines']) }}
                </div>
                <div class="ir-card-foot">No usable stock available</div>
            </div>

        </div>
    </section>

    {{-- Usable and Reserved Stock --}}
    <section class="ir-section">
        <div class="ir-section-heading">
            <h2 class="ir-section-title">Stock Valuation Breakdown</h2>
        </div>

        <div class="ir-cards">

            <div class="ir-card">
                <div class="ir-card-label">Usable Stock Units</div>
                <div class="ir-card-value">
                    {{ $quantity($summary['usable_units']) }}
                </div>
                <div class="ir-card-foot">Active and unexpired batches</div>
            </div>

            <div class="ir-card">
                <div class="ir-card-label">Usable Purchase Value</div>
                <div class="ir-card-value">
                    {{ $money($summary['usable_purchase_value']) }}
                </div>
                <div class="ir-card-foot">Cost of usable available stock</div>
            </div>

            <div class="ir-card">
                <div class="ir-card-label">Usable Sales Value</div>
                <div class="ir-card-value">
                    {{ $money($summary['usable_sales_value']) }}
                </div>
                <div class="ir-card-foot">Potential value of usable stock</div>
            </div>

            <div class="ir-card">
                <div class="ir-card-label">Reserved Purchase Value</div>
                <div class="ir-card-value">
                    {{ $money($summary['reserved_purchase_value']) }}
                </div>
                <div class="ir-card-foot">Value of reserved quantities</div>
            </div>

        </div>
    </section>

    {{-- Expiry Monitoring --}}
    <section class="ir-section">
        <div class="ir-section-heading">
            <h2 class="ir-section-title">Expiry Monitoring</h2>
            <span class="ir-section-note">Active batches approaching expiry</span>
        </div>

        <div class="ir-expiry-grid">
            @foreach ($expiryLabels as $days => $label)
                @php
                    $expiry = $expirySummary[$days];
                @endphp

                <div class="ir-expiry-card">
                    <strong>{{ $label }}</strong>

                    <div class="ir-expiry-number">
                        {{ number_format((int) ($expiry->batch_count ?? 0)) }}
                        <span class="ir-muted" style="font-size: 11px;">batches</span>
                    </div>

                    <div class="ir-expiry-meta">
                        Units: {{ $quantity($expiry->units ?? 0) }}
                    </div>

                    <div class="ir-expiry-meta">
                        Purchase value: {{ $money($expiry->purchase_value ?? 0) }}
                    </div>
                </div>
            @endforeach
        </div>

        <div class="ir-cards" style="margin-top: 12px;">

            <div class="ir-card ir-card-danger">
                <div class="ir-card-label">Expired Batches</div>
                <div class="ir-card-value">
                    {{ number_format($summary['expired_batches']) }}
                </div>
                <div class="ir-card-foot">Expired stock records</div>
            </div>

            <div class="ir-card ir-card-danger">
                <div class="ir-card-label">Expired Units</div>
                <div class="ir-card-value">
                    {{ $quantity($summary['expired_units']) }}
                </div>
                <div class="ir-card-foot">
                    Remaining quantity in expired batches
                </div>
            </div>

            <div class="ir-card ir-card-danger">
                <div class="ir-card-label">Expired Purchase Value</div>
                <div class="ir-card-value">
                    {{ $money($summary['expired_purchase_value']) }}
                </div>
                <div class="ir-card-foot">
                    Cost value of remaining expired stock
                </div>
            </div>

        </div>
    </section>

    {{-- Low and Out of Stock --}}
    <div class="ir-two-columns ir-section">

        <div class="ir-panel">
            <div class="ir-panel-header">
                <h2 class="ir-section-title">Low Stock Medicines</h2>
                <span class="ir-badge ir-badge-warning">
                    {{ number_format($summary['low_stock_medicines']) }}
                </span>
            </div>

            <div class="ir-table-wrap">
                <table class="ir-table">
                    <thead>
                        <tr>
                            <th>Medicine</th>
                            <th>Available</th>
                            <th>Reorder Level</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($lowStockMedicines as $medicine)
                            <tr>
                                <td>
                                    <strong>{{ $medicine->name }}</strong>
                                    <div class="ir-muted">
                                        {{ $medicine->medicine_code }}
                                    </div>
                                </td>

                                <td>
                                    {{ $quantity($medicine->available_stock) }}
                                </td>

                                <td>
                                    {{ $quantity($medicine->reorder_level) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="ir-empty">
                                    No low-stock medicines found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($lowStockMedicines->hasPages())
                <div class="ir-pagination">
                    {{ $lowStockMedicines->links() }}
                </div>
            @endif
        </div>

        <div class="ir-panel">
            <div class="ir-panel-header">
                <h2 class="ir-section-title">Out of Stock Medicines</h2>
                <span class="ir-badge ir-badge-danger">
                    {{ number_format($summary['out_of_stock_medicines']) }}
                </span>
            </div>

            <div class="ir-table-wrap">
                <table class="ir-table">
                    <thead>
                        <tr>
                            <th>Medicine</th>
                            <th>Available</th>
                            <th>Reorder Level</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($outOfStockMedicines as $medicine)
                            <tr>
                                <td>
                                    <strong>{{ $medicine->name }}</strong>
                                    <div class="ir-muted">
                                        {{ $medicine->medicine_code }}
                                    </div>
                                </td>

                                <td>
                                    <span class="ir-badge ir-badge-danger">
                                        {{ $quantity($medicine->available_stock) }}
                                    </span>
                                </td>

                                <td>
                                    {{ $quantity($medicine->reorder_level) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="ir-empty">
                                    No out-of-stock medicines found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($outOfStockMedicines->hasPages())
                <div class="ir-pagination">
                    {{ $outOfStockMedicines->links() }}
                </div>
            @endif
        </div>

    </div>

    {{-- Medicine Register --}}
    <section class="ir-section">
        <div class="ir-panel">
            <div class="ir-panel-header">
                <h2 class="ir-section-title">Medicine Stock Register</h2>
                <span class="ir-section-note">
                    Current usable stock by medicine
                </span>
            </div>

            <div class="ir-table-wrap">
                <table class="ir-table">
                    <thead>
                        <tr>
                            <th>Medicine Code</th>
                            <th>Medicine</th>
                            <th>Category</th>
                            <th>Manufacturer</th>
                            <th class="text-right">Available</th>
                            <th class="text-right">Reserved</th>
                            <th class="text-right">Physical</th>
                            <th class="text-right">Reorder Level</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($medicines as $medicine)
                            <tr>
                                <td>{{ $medicine->medicine_code }}</td>

                                <td>
                                    <strong>{{ $medicine->name }}</strong>

                                    @if ($medicine->generic_name)
                                        <div class="ir-muted">
                                            {{ $medicine->generic_name }}
                                        </div>
                                    @endif
                                </td>

                                <td>{{ $medicine->category?->name ?? '—' }}</td>
                                <td>{{ $medicine->manufacturer?->name ?? '—' }}</td>

                                <td class="text-right">
                                    {{ $quantity($medicine->available_stock) }}
                                </td>

                                <td class="text-right">
                                    {{ $quantity($medicine->reserved_stock) }}
                                </td>

                                <td class="text-right">
                                    {{ $quantity($medicine->physical_stock) }}
                                </td>

                                <td class="text-right">
                                    {{ $quantity($medicine->reorder_level) }}
                                </td>

                                <td>
                                    @if (!$medicine->is_active)
                                        <span class="ir-badge">Inactive</span>
                                    @elseif ((float) $medicine->available_stock <= 0)
                                        <span class="ir-badge ir-badge-danger">Out of stock</span>
                                    @elseif (
                                        (float) $medicine->reorder_level > 0 &&
                                        (float) $medicine->available_stock <= (float) $medicine->reorder_level
                                    )
                                        <span class="ir-badge ir-badge-warning">Low stock</span>
                                    @else
                                        <span class="ir-badge ir-badge-success">In stock</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="ir-empty">
                                    No medicines found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($medicines->hasPages())
                <div class="ir-pagination">
                    {{ $medicines->links() }}
                </div>
            @endif
        </div>
    </section>

    {{-- Batch Register --}}
    <section class="ir-section">
        <div class="ir-panel">
            <div class="ir-panel-header">
                <h2 class="ir-section-title">Inventory Batch Register</h2>
                <span class="ir-section-note">
                    Batch quantities, costs and expiry dates
                </span>
            </div>

            <div class="ir-table-wrap">
                <table class="ir-table">
                    <thead>
                        <tr>
                            <th>Batch Code</th>
                            <th>Medicine</th>
                            <th>Batch Number</th>
                            <th>Supplier</th>
                            <th>Received Date</th>
                            <th>Expiry Date</th>
                            <th class="text-right">Received</th>
                            <th class="text-right">Available</th>
                            <th class="text-right">Reserved</th>
                            <th class="text-right">Purchase Price</th>
                            <th class="text-right">Selling Price</th>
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
                                <td><strong>{{ $batch->batch_code }}</strong></td>

                                <td>
                                    {{ $batch->medicine?->name ?? '—' }}
                                    <div class="ir-muted">
                                        {{ $batch->medicine?->medicine_code }}
                                    </div>
                                </td>

                                <td>{{ $batch->batch_number }}</td>
                                <td>{{ $batch->supplier?->name ?? '—' }}</td>

                                <td>
                                    {{ $batch->received_date ? \Carbon\Carbon::parse($batch->received_date)->format('d M Y') : '—' }}
                                </td>

                                <td>
                                    @if ($batch->expiry_date)
                                        {{ \Carbon\Carbon::parse($batch->expiry_date)->format('d M Y') }}

                                        @if ($isExpired)
                                            <div>
                                                <span class="ir-badge ir-badge-danger">Expired</span>
                                            </div>
                                        @elseif ($isExpiring)
                                            <div>
                                                <span class="ir-badge ir-badge-warning">Expiring</span>
                                            </div>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>

                                <td class="text-right">
                                    {{ $quantity($batch->received_quantity) }}
                                </td>

                                <td class="text-right">
                                    {{ $quantity($batch->available_quantity) }}
                                </td>

                                <td class="text-right">
                                    {{ $quantity($batch->reserved_quantity) }}
                                </td>

                                <td class="text-right">
                                    {{ $money($batch->purchase_price) }}
                                </td>

                                <td class="text-right">
                                    {{ $money($batch->selling_price) }}
                                </td>

                                <td>
                                    @if ($batch->status === 'active')
                                        <span class="ir-badge ir-badge-success">Active</span>
                                    @else
                                        <span class="ir-badge">{{ ucfirst($batch->status) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="ir-empty">
                                    No inventory batches found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($batches->hasPages())
                <div class="ir-pagination">
                    {{ $batches->links() }}
                </div>
            @endif
        </div>
    </section>

    {{-- Stock Movement Summary --}}
    <section class="ir-section">
        <div class="ir-section-heading">
            <h2 class="ir-section-title">Stock Movement Analysis</h2>
            <span class="ir-section-note">
                Based on selected movement dates and medicine filter
            </span>
        </div>

        <div class="ir-cards">

            <div class="ir-card">
                <div class="ir-card-label">Total Movements</div>
                <div class="ir-card-value">
                    {{ number_format($movementTotals['movement_count']) }}
                </div>
            </div>

            <div class="ir-card">
                <div class="ir-card-label">Total Stock In</div>
                <div class="ir-card-value">
                    {{ $quantity($movementTotals['total_quantity_in']) }}
                </div>
            </div>

            <div class="ir-card">
                <div class="ir-card-label">Total Stock Out</div>
                <div class="ir-card-value">
                    {{ $quantity($movementTotals['total_quantity_out']) }}
                </div>
            </div>

            <div class="ir-card">
                <div class="ir-card-label">Net Movement</div>
                <div class="ir-card-value">
                    {{ $quantity($movementTotals['net_quantity']) }}
                </div>
            </div>

        </div>

        <div class="ir-panel" style="margin-top: 14px;">
            <div class="ir-panel-header">
                <h2 class="ir-section-title">Movement Type Summary</h2>
                <span class="ir-section-note">
                    Total movement cost: {{ $money($movementTotals['total_movement_cost']) }}
                </span>
            </div>

            <div class="ir-table-wrap">
                <table class="ir-table">
                    <thead>
                        <tr>
                            <th>Movement Type</th>
                            <th class="text-right">Transactions</th>
                            <th class="text-right">Quantity In</th>
                            <th class="text-right">Quantity Out</th>
                            <th class="text-right">Net Quantity</th>
                            <th class="text-right">Movement Cost</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($report['movement_summary'] as $movement)
                            <tr>
                                <td>
                                    <strong>
                                        {{ ucwords(str_replace('_', ' ', $movement->movement_type)) }}
                                    </strong>
                                </td>

                                <td class="text-right">
                                    {{ number_format($movement->movement_count) }}
                                </td>

                                <td class="text-right">
                                    {{ $quantity($movement->total_quantity_in) }}
                                </td>

                                <td class="text-right">
                                    {{ $quantity($movement->total_quantity_out) }}
                                </td>

                                <td class="text-right">
                                    {{ $quantity($movement->net_quantity) }}
                                </td>

                                <td class="text-right">
                                    {{ $money($movement->total_movement_cost) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="ir-empty">
                                    No stock movements found for the selected filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- Stock Movement Register --}}
    <section class="ir-section">
        <div class="ir-panel">
            <div class="ir-panel-header">
                <h2 class="ir-section-title">Stock Movement Register</h2>
                <span class="ir-section-note">
                    Detailed inventory transaction history
                </span>
            </div>

            <div class="ir-table-wrap">
                <table class="ir-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Movement Number</th>
                            <th>Medicine</th>
                            <th>Batch</th>
                            <th>Movement Type</th>
                            <th class="text-right">Before</th>
                            <th class="text-right">Stock In</th>
                            <th class="text-right">Stock Out</th>
                            <th class="text-right">After</th>
                            <th class="text-right">Unit Cost</th>
                            <th>Performed By</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($movements as $movement)
                            <tr>
                                <td>
                                    {{ $movement->movement_date?->format('d M Y H:i') ?? '—' }}
                                </td>

                                <td>
                                    <strong>{{ $movement->movement_number }}</strong>
                                </td>

                                <td>
                                    {{ $movement->medicine?->name ?? '—' }}
                                    <div class="ir-muted">
                                        {{ $movement->medicine?->medicine_code }}
                                    </div>
                                </td>

                                <td>
                                    {{ $movement->inventoryBatch?->batch_code ?? '—' }}
                                </td>

                                <td>
                                    <span class="ir-badge ir-badge-info">
                                        {{ ucwords(str_replace('_', ' ', $movement->movement_type)) }}
                                    </span>
                                </td>

                                <td class="text-right">
                                    {{ $quantity($movement->quantity_before) }}
                                </td>

                                <td class="text-right">
                                    {{ $quantity($movement->quantity_in) }}
                                </td>

                                <td class="text-right">
                                    {{ $quantity($movement->quantity_out) }}
                                </td>

                                <td class="text-right">
                                    {{ $quantity($movement->quantity_after) }}
                                </td>

                                <td class="text-right">
                                    {{ $money($movement->unit_cost) }}
                                </td>

                                <td>
                                    {{ $movement->performer?->name ?? '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="ir-empty">
                                    No stock movements found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($movements->hasPages())
                <div class="ir-pagination">
                    {{ $movements->links() }}
                </div>
            @endif
        </div>
    </section>

    <div class="ir-section-note" style="text-align: right; padding: 5px 0 15px;">
        Report generated on {{ now()->format('d M Y, h:i A') }}
    </div>

</div>

{{-- Searchable filter handling --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const filterMappings = [
        {
            input: 'medicine_search',
            hidden: 'medicine_id',
            options: @json($medicineOptions->map(fn ($item) => [
                'id' => $item->id,
                'label' => $item->name . ' (' . $item->medicine_code . ')',
            ])->values()),
        },
        {
            input: 'category_search',
            hidden: 'category_id',
            options: @json($categories->map(fn ($item) => [
                'id' => $item->id,
                'label' => $item->name,
            ])->values()),
        },
        {
            input: 'manufacturer_search',
            hidden: 'manufacturer_id',
            options: @json($manufacturers->map(fn ($item) => [
                'id' => $item->id,
                'label' => $item->name,
            ])->values()),
        },
        {
            input: 'supplier_search',
            hidden: 'supplier_id',
            options: @json($suppliers->map(fn ($item) => [
                'id' => $item->id,
                'label' => $item->name,
            ])->values()),
        },
    ];

    filterMappings.forEach(function (mapping) {
        const input = document.getElementById(mapping.input);
        const hidden = document.getElementById(mapping.hidden);

        if (!input || !hidden) {
            return;
        }

        function findMatchingOption(value) {
            const normalizedValue = value.trim().toLowerCase();

            if (!normalizedValue) {
                return null;
            }

            return mapping.options.find(function (option) {
                return option.label.trim().toLowerCase() === normalizedValue;
            }) || null;
        }

        input.addEventListener('input', function () {
            const match = findMatchingOption(input.value);

            hidden.value = match ? match.id : '';
        });

        input.addEventListener('change', function () {
            const match = findMatchingOption(input.value);

            hidden.value = match ? match.id : '';
        });
    });

    const form = document.getElementById('inventoryReportFilters');

    if (form) {
        form.addEventListener('submit', function (event) {
            const invalidSelections = filterMappings.filter(function (mapping) {
                const input = document.getElementById(mapping.input);
                const hidden = document.getElementById(mapping.hidden);

                return input && input.value.trim() !== '' && (!hidden || !hidden.value);
            });

            if (invalidSelections.length > 0) {
                event.preventDefault();

                alert(
                    'Please select a valid medicine, category, manufacturer or supplier from the suggested list.'
                );

                const firstInput = document.getElementById(invalidSelections[0].input);

                if (firstInput) {
                    firstInput.focus();
                }
            }
        });
    }
});
</script>
@endsection
