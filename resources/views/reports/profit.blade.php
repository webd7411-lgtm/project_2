@extends('admin.layouts.app')

@section('title', 'Profit & Loss Report')

@push('styles')
<style>
    .pnl-kpi-card {
        border: none;
        border-radius: 0.9rem;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06);
        transition: transform 0.18s ease, box-shadow 0.18s ease;
        height: 100%;
    }
    .pnl-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.1);
    }
    .pnl-group-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 0.45rem;
    }
    .pnl-group-pill {
        border-radius: 999px;
        padding: 0.38rem 0.85rem;
        font-size: 0.8rem;
        font-weight: 600;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        text-decoration: none;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }
    .pnl-group-pill:hover {
        background: #f1f5f9;
        color: #0f172a;
        border-color: #94a3b8;
    }
    .pnl-group-pill.active {
        background: #4f46e5;
        color: #ffffff;
        border-color: #4f46e5;
        box-shadow: 0 4px 10px rgba(79, 70, 229, 0.25);
    }
    @media print {
        #sidebar, .navbar, .pnl-filter-card, .pnl-print-hide {
            display: none !important;
        }
        .page-content, .container-fluid {
            padding: 0 !important;
            margin: 0 !important;
        }
        .card {
            border: 1px solid #dee2e6 !important;
            box-shadow: none !important;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0 px-sm-2">
    <!-- Page Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-cash-stack text-warning me-2"></i>Profit & Loss Report</h4>
            <small class="text-muted">Detailed P&L list with Product, Category, Customer, Vendor, Sale & Date-Time filters</small>
        </div>
        <div class="d-flex flex-wrap gap-2 pnl-print-hide">
            <button type="button" class="btn btn-outline-success btn-sm" onclick="exportProfitCsv('profit-loss-report.csv')">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
            </button>
            <button type="button" class="btn btn-outline-dark btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Print
            </button>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Comprehensive Filters Card -->
    <div class="card border-0 shadow-sm mb-3 pnl-filter-card" style="border-radius: 0.9rem;">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.reports.profit') }}" id="pnlFilterForm">
                <input type="hidden" name="group_by" id="groupByInput" value="{{ $groupBy }}">

                <div class="row g-2">
                    <!-- Quick Search -->
                    <div class="col-12 col-sm-6 col-lg-3">
                        <label class="form-label small fw-semibold text-muted mb-1">Search (Invoice / Product / Customer)</label>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="Invoice #, item name, barcode..." value="{{ request('search') }}">
                    </div>

                    <!-- Date & Time Range -->
                    <div class="col-6 col-sm-3 col-lg-2">
                        <label class="form-label small fw-semibold text-muted mb-1">From Date</label>
                        <input type="date" name="from" class="form-control form-control-sm" value="{{ request('from') }}">
                    </div>
                    <div class="col-6 col-sm-3 col-lg-1">
                        <label class="form-label small fw-semibold text-muted mb-1">From Time</label>
                        <input type="time" name="from_time" class="form-control form-control-sm" value="{{ request('from_time') }}">
                    </div>
                    <div class="col-6 col-sm-3 col-lg-2">
                        <label class="form-label small fw-semibold text-muted mb-1">To Date</label>
                        <input type="date" name="to" class="form-control form-control-sm" value="{{ request('to') }}">
                    </div>
                    <div class="col-6 col-sm-3 col-lg-1">
                        <label class="form-label small fw-semibold text-muted mb-1">To Time</label>
                        <input type="time" name="to_time" class="form-control form-control-sm" value="{{ request('to_time') }}">
                    </div>

                    <!-- Warehouse -->
                    <div class="col-12 col-sm-6 col-lg-3">
                        <label class="form-label small fw-semibold text-muted mb-1">Warehouse</label>
                        <select name="warehouse_id" class="form-select form-select-sm">
                            <option value="">All Warehouses</option>
                            @foreach($warehouses as $w)
                                <option value="{{ $w->id }}" {{ request('warehouse_id') == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Product Wise -->
                    <div class="col-12 col-sm-6 col-lg-3">
                        <label class="form-label small fw-semibold text-muted mb-1">Product</label>
                        <select name="product_id" class="form-select form-select-sm">
                            <option value="">All Products</option>
                            @foreach($products as $prod)
                                <option value="{{ $prod->id }}" {{ request('product_id') == $prod->id ? 'selected' : '' }}>
                                    {{ $prod->name }} {{ $prod->barcode ? '(' . $prod->barcode . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Category Wise -->
                    <div class="col-12 col-sm-6 col-lg-2">
                        <label class="form-label small fw-semibold text-muted mb-1">Category</label>
                        <select name="category_id" class="form-select form-select-sm">
                            <option value="">All Categories</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Customer Wise -->
                    <div class="col-12 col-sm-6 col-lg-2">
                        <label class="form-label small fw-semibold text-muted mb-1">Customer</label>
                        <select name="customer_id" class="form-select form-select-sm">
                            <option value="">All Customers</option>
                            <option value="walkin" {{ request('customer_id') === 'walkin' ? 'selected' : '' }}>Walk-in Customer</option>
                            @foreach($customers as $cust)
                                <option value="{{ $cust->id }}" {{ request('customer_id') == $cust->id ? 'selected' : '' }}>{{ $cust->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Vendor / Supplier Wise -->
                    <div class="col-12 col-sm-6 col-lg-2">
                        <label class="form-label small fw-semibold text-muted mb-1">Vendor / Supplier</label>
                        <select name="supplier_id" class="form-select form-select-sm">
                            <option value="">All Vendors</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Sale / Invoice Wise -->
                    <div class="col-12 col-sm-6 col-lg-2">
                        <label class="form-label small fw-semibold text-muted mb-1">Sale / Invoice</label>
                        <select name="sale_id" class="form-select form-select-sm">
                            <option value="">All Sales</option>
                            @foreach($recentSales as $rs)
                                <option value="{{ $rs->id }}" {{ request('sale_id') == $rs->id ? 'selected' : '' }}>
                                    {{ $rs->invoice_number }} ({{ \Carbon\Carbon::parse($rs->sale_date)->format('d M') }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Profit Status -->
                    <div class="col-6 col-sm-4 col-lg-1">
                        <label class="form-label small fw-semibold text-muted mb-1">Result</label>
                        <select name="profit_status" class="form-select form-select-sm">
                            <option value="">All</option>
                            <option value="profit" {{ request('profit_status') === 'profit' ? 'selected' : '' }}>Profit</option>
                            <option value="loss" {{ request('profit_status') === 'loss' ? 'selected' : '' }}>Loss</option>
                        </select>
                    </div>

                    <!-- Filter Buttons -->
                    <div class="col-12 d-flex flex-wrap gap-2 justify-content-end pt-1">
                        <a href="{{ route('admin.reports.profit') }}" class="btn btn-sm btn-outline-secondary px-3">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                        </a>
                        <button type="submit" class="btn btn-sm btn-primary px-4">
                            <i class="bi bi-funnel-fill me-1"></i> Apply Filters
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- KPI Summary Cards -->
    <div class="row g-2 g-md-3 mb-3">
        <div class="col-6 col-md-4 col-xl">
            <div class="card pnl-kpi-card bg-primary text-white">
                <div class="card-body p-3">
                    <div class="small opacity-75">Total Revenue</div>
                    <h5 class="fw-bold mb-0 mt-1">Rs. {{ number_format($totalRevenue, 2) }}</h5>
                    <small class="opacity-75">{{ $uniqueSalesCount }} sales • {{ $totalItemsCount }} items</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="card pnl-kpi-card bg-danger text-white">
                <div class="card-body p-3">
                    <div class="small opacity-75">Total Cost (COGS)</div>
                    <h5 class="fw-bold mb-0 mt-1">Rs. {{ number_format($totalCost, 2) }}</h5>
                    <small class="opacity-75">Qty Sold: {{ number_format($totalQty, 2) }}</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="card pnl-kpi-card {{ $totalProfit >= 0 ? 'bg-success' : 'bg-danger' }} text-white">
                <div class="card-body p-3">
                    <div class="small opacity-75">Gross Profit</div>
                    <h5 class="fw-bold mb-0 mt-1">Rs. {{ number_format($totalProfit, 2) }}</h5>
                    <small class="opacity-75">Margin: {{ number_format($grossMargin, 1) }}%</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-6 col-xl">
            <div class="card pnl-kpi-card bg-warning text-dark">
                <div class="card-body p-3">
                    <div class="small opacity-75">Total Expenses</div>
                    <h5 class="fw-bold mb-0 mt-1">Rs. {{ number_format($totalExpenses, 2) }}</h5>
                    <small class="opacity-75">Operating expenses</small>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl">
            <div class="card pnl-kpi-card {{ $netProfit >= 0 ? 'bg-dark' : 'bg-danger' }} text-white">
                <div class="card-body p-3">
                    <div class="small opacity-75">Net Profit (After Expenses)</div>
                    <h5 class="fw-bold mb-0 mt-1">Rs. {{ number_format($netProfit, 2) }}</h5>
                    <small class="opacity-75">{{ $netProfit >= 0 ? 'Net Gain' : 'Net Loss' }}</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Group By / View Mode Tabs -->
    <div class="card border-0 shadow-sm mb-3" style="border-radius: 0.9rem;">
        <div class="card-body p-2 p-md-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="pnl-group-pills">
                @php
                    $modes = [
                        'item' => ['label' => 'All Items (Detailed)', 'icon' => 'bi-list-ul'],
                        'product' => ['label' => 'Product Wise', 'icon' => 'bi-box-seam'],
                        'category' => ['label' => 'Category Wise', 'icon' => 'bi-tags'],
                        'customer' => ['label' => 'Customer Wise', 'icon' => 'bi-people'],
                        'vendor' => ['label' => 'Vendor Wise', 'icon' => 'bi-truck'],
                        'sale' => ['label' => 'Sale / Invoice Wise', 'icon' => 'bi-receipt'],
                        'datetime' => ['label' => 'Date Wise', 'icon' => 'bi-calendar3'],
                    ];
                @endphp
                @foreach($modes as $modeKey => $modeInfo)
                    <a href="{{ request()->fullUrlWithQuery(['group_by' => $modeKey]) }}"
                       class="pnl-group-pill {{ $groupBy === $modeKey ? 'active' : '' }}">
                        <i class="bi {{ $modeInfo['icon'] }}"></i>
                        <span>{{ $modeInfo['label'] }}</span>
                    </a>
                @endforeach
            </div>
            <span class="badge bg-light text-dark border px-3 py-2">
                Showing {{ $groupBy === 'item' ? $rows->count() : $groupedRows->count() }} records
            </span>
        </div>
    </div>

    <!-- Profit & Loss List Table -->
    <div class="card border-0 shadow-sm mb-3" style="border-radius: 0.9rem;">
        <div class="card-body p-0">
            <div class="table-responsive">
                @if($groupBy === 'item')
                    <table class="table table-hover align-middle mb-0" id="pnlReportTable">
                        <thead class="table-light">
                            <tr class="small text-uppercase text-muted">
                                <th class="ps-3">Date & Time</th>
                                <th>Invoice #</th>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Customer</th>
                                <th>Vendor</th>
                                <th>Warehouse</th>
                                <th class="text-end">Qty</th>
                                <th class="text-end">Revenue</th>
                                <th class="text-end">Cost</th>
                                <th class="text-end">Profit / Loss</th>
                                <th class="text-end pe-3">Margin</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $row)
                                <tr>
                                    <td class="ps-3 small">
                                        <div class="fw-semibold text-dark">{{ $row['sale_date_formatted'] }}</div>
                                        @if($row['sale_time'])
                                            <div class="text-muted" style="font-size: 0.75rem;">{{ $row['sale_time'] }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @if($row['sale_url'])
                                            <a href="{{ $row['sale_url'] }}" class="fw-semibold text-decoration-none">{{ $row['invoice_number'] }}</a>
                                        @else
                                            <span class="fw-semibold">{{ $row['invoice_number'] }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $row['product_name'] }}</div>
                                        @if($row['variant_name'])
                                            <span class="badge bg-info-subtle text-info-emphasis">{{ $row['variant_name'] }}</span>
                                        @endif
                                        @if($row['barcode'] !== '-')
                                            <small class="text-muted d-block">{{ $row['barcode'] }}</small>
                                        @endif
                                    </td>
                                    <td><span class="badge bg-light text-dark border">{{ $row['category_name'] }}</span></td>
                                    <td class="small">{{ $row['customer_name'] }}</td>
                                    <td class="small text-muted">{{ $row['vendor_names'] }}</td>
                                    <td class="small">{{ $row['warehouse_name'] }}</td>
                                    <td class="text-end fw-semibold">{{ number_format($row['qty'], 2) }} <small class="text-muted">{{ $row['unit'] }}</small></td>
                                    <td class="text-end text-primary fw-semibold">Rs. {{ number_format($row['revenue'], 2) }}</td>
                                    <td class="text-end text-secondary">Rs. {{ number_format($row['cost'], 2) }}</td>
                                    <td class="text-end fw-bold {{ $row['profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                        {{ $row['profit'] >= 0 ? '+' : '' }}Rs. {{ number_format($row['profit'], 2) }}
                                    </td>
                                    <td class="text-end pe-3">
                                        <span class="badge {{ $row['profit'] >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                            {{ number_format($row['margin'], 1) }}%
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="12" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                        No sales records found for the selected filters.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($rows->isNotEmpty())
                        <tfoot class="table-light fw-bold border-top">
                            <tr>
                                <td colspan="7" class="ps-3">TOTAL ({{ $rows->count() }} items)</td>
                                <td class="text-end">{{ number_format($totalQty, 2) }}</td>
                                <td class="text-end text-primary">Rs. {{ number_format($totalRevenue, 2) }}</td>
                                <td class="text-end text-secondary">Rs. {{ number_format($totalCost, 2) }}</td>
                                <td class="text-end {{ $totalProfit >= 0 ? 'text-success' : 'text-danger' }}">
                                    Rs. {{ number_format($totalProfit, 2) }}
                                </td>
                                <td class="text-end pe-3">{{ number_format($grossMargin, 1) }}%</td>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                @else
                    @php
                        $groupTitle = match($groupBy) {
                            'sale' => 'Sale / Invoice',
                            'product' => 'Product',
                            'category' => 'Category',
                            'customer' => 'Customer',
                            'vendor' => 'Vendor / Supplier',
                            'datetime' => 'Date',
                        };
                    @endphp
                    <table class="table table-hover align-middle mb-0" id="pnlReportTable">
                        <thead class="table-light">
                            <tr class="small text-uppercase text-muted">
                                <th class="ps-3">#</th>
                                <th>{{ $groupTitle }}</th>
                                <th>Details</th>
                                <th class="text-center">Invoices</th>
                                <th class="text-center">Line Items</th>
                                <th class="text-end">Total Qty</th>
                                <th class="text-end">Revenue</th>
                                <th class="text-end">Cost</th>
                                <th class="text-end">Gross Profit</th>
                                <th class="text-end pe-3">Margin</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($groupedRows as $idx => $g)
                                <tr>
                                    <td class="ps-3 text-muted small">{{ $idx + 1 }}</td>
                                    <td class="fw-bold text-dark">
                                        @if($g['sale_url'])
                                            <a href="{{ $g['sale_url'] }}" class="text-decoration-none">{{ $g['label'] }}</a>
                                        @else
                                            {{ $g['label'] }}
                                        @endif
                                    </td>
                                    <td class="small text-muted">{{ $g['sub_label'] }}</td>
                                    <td class="text-center"><span class="badge bg-light text-dark border">{{ $g['invoices_count'] }}</span></td>
                                    <td class="text-center"><span class="badge bg-light text-dark border">{{ $g['items_count'] }}</span></td>
                                    <td class="text-end fw-semibold">{{ number_format($g['qty'], 2) }}</td>
                                    <td class="text-end text-primary fw-semibold">Rs. {{ number_format($g['revenue'], 2) }}</td>
                                    <td class="text-end text-secondary">Rs. {{ number_format($g['cost'], 2) }}</td>
                                    <td class="text-end fw-bold {{ $g['profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                        {{ $g['profit'] >= 0 ? '+' : '' }}Rs. {{ number_format($g['profit'], 2) }}
                                    </td>
                                    <td class="text-end pe-3">
                                        <span class="badge {{ $g['profit'] >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                            {{ number_format($g['margin'], 1) }}%
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                        No grouped records found for the selected filters.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($groupedRows->isNotEmpty())
                        <tfoot class="table-light fw-bold border-top">
                            <tr>
                                <td colspan="3" class="ps-3">TOTAL ({{ $groupedRows->count() }} groups)</td>
                                <td class="text-center">{{ $uniqueSalesCount }}</td>
                                <td class="text-center">{{ $totalItemsCount }}</td>
                                <td class="text-end">{{ number_format($totalQty, 2) }}</td>
                                <td class="text-end text-primary">Rs. {{ number_format($totalRevenue, 2) }}</td>
                                <td class="text-end text-secondary">Rs. {{ number_format($totalCost, 2) }}</td>
                                <td class="text-end {{ $totalProfit >= 0 ? 'text-success' : 'text-danger' }}">
                                    Rs. {{ number_format($totalProfit, 2) }}
                                </td>
                                <td class="text-end pe-3">{{ number_format($grossMargin, 1) }}%</td>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                @endif
            </div>
        </div>
    </div>

    <!-- Financial Summary List -->
    <div class="card border-0 shadow-sm" style="border-radius: 0.9rem;">
        <div class="card-header bg-white fw-bold py-3">
            <i class="bi bi-calculator me-2 text-primary"></i>Financial P&L Statement Summary
        </div>
        <div class="card-body p-0">
            <table class="table table-sm mb-0" data-no-card-table="true">
                <tbody>
                    <tr>
                        <td class="ps-3 py-2">Total Revenue (Sales)</td>
                        <td class="text-end pe-3 py-2 fw-semibold">Rs. {{ number_format($totalRevenue, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="ps-3 py-2">Total Cost of Goods Sold (COGS)</td>
                        <td class="text-end pe-3 py-2 text-danger">- Rs. {{ number_format($totalCost, 2) }}</td>
                    </tr>
                    <tr class="table-light fw-bold">
                        <td class="ps-3 py-2">Gross Profit ({{ number_format($grossMargin, 1) }}% Margin)</td>
                        <td class="text-end pe-3 py-2 {{ $totalProfit >= 0 ? 'text-success' : 'text-danger' }}">Rs. {{ number_format($totalProfit, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="ps-3 py-2">Total Operating Expenses</td>
                        <td class="text-end pe-3 py-2 text-warning-emphasis">- Rs. {{ number_format($totalExpenses, 2) }}</td>
                    </tr>
                    <tr class="fw-bold {{ $netProfit >= 0 ? 'table-success text-success' : 'table-danger text-danger' }}">
                        <td class="ps-3 py-2">Net Profit (After Expenses)</td>
                        <td class="text-end pe-3 py-2">Rs. {{ number_format($netProfit, 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function exportProfitCsv(filename) {
    const table = document.getElementById('pnlReportTable');
    if (!table) return;
    const csv = [];
    const rows = table.querySelectorAll('tr');
    for (let i = 0; i < rows.length; i++) {
        const cols = rows[i].querySelectorAll('td, th');
        const row = [];
        for (let j = 0; j < cols.length; j++) {
            const text = cols[j].innerText.replace(/\s+/g, ' ').trim().replace(/"/g, '""');
            row.push('"' + text + '"');
        }
        csv.push(row.join(','));
    }
    const blob = new Blob([csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename;
    link.style.display = 'none';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
</script>
@endpush
