@extends('admin.layouts.app')

@section('title', 'Item Stock Report')

@push('styles')
<style>
    .stat-card-stock {
        border-radius: 0.85rem;
        border: none;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .stat-card-stock:hover {
        transform: translateY(-2px);
    }
    .badge-soft-danger { background-color: #fee2e2; color: #dc2626; }
    .badge-soft-success { background-color: #d1fae5; color: #059669; }
    .badge-soft-warning { background-color: #fef3c7; color: #d97706; }
    .badge-soft-primary { background-color: #e0e7ff; color: #4f46e5; }
    .badge-soft-secondary { background-color: #f1f5f9; color: #475569; }

    @media print {
        #sidebar, .navbar, .stock-filter-card, .btn-print-hide, .stock-action-col {
            display: none !important;
        }
        .page-content, .container-fluid {
            padding: 0 !important;
            margin: 0 !important;
        }
        .card {
            border: none !important;
            box-shadow: none !important;
        }
        .print-header {
            display: block !important;
            margin-bottom: 20px;
        }
    }
    .print-header {
        display: none;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4">

    <!-- Print Header -->
    <div class="print-header text-center">
        <h3 class="fw-bold mb-1">Ali Cut Peace</h3>
        <h5>Item Stock Valuation Report</h5>
        <p class="text-muted small">Generated on: {{ now()->format('d M Y, h:i A') }}</p>
        <hr>
    </div>

    <!-- Page Header & Action Buttons -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="bi bi-box-seam-fill text-primary me-2"></i>Item Stock & Valuation Report
            </h4>
            <p class="text-muted small mb-0">Detailed inventory asset valuation, stock levels, and alert tracking</p>
        </div>
        <div class="d-flex gap-2 btn-print-hide">
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1 shadow-sm">
                <i class="bi bi-arrow-left"></i> Dashboard
            </a>
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1 shadow-sm">
                <i class="bi bi-printer"></i> Print Report
            </button>
            <button onclick="exportStockTableToCSV('item_stock_report.csv')" class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1 shadow-sm">
                <i class="bi bi-file-earmark-excel"></i> Export Excel/CSV
            </button>
            <a href="{{ route('admin.products.create') }}" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-sm">
                <i class="bi bi-plus-lg"></i> Add New Product
            </a>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card stat-card-stock bg-white shadow-sm h-100 p-3 border-start border-4 border-primary">
                <span class="text-muted small fw-semibold text-uppercase">Total Items (SKUs)</span>
                <h4 class="fw-bold text-dark mt-2 mb-0">{{ number_format($totalProductsCount) }}</h4>
                <small class="text-muted mt-1">{{ $filteredProductsCount }} showing</small>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card stat-card-stock bg-white shadow-sm h-100 p-3 border-start border-4 border-info">
                <span class="text-muted small fw-semibold text-uppercase">Total Stock (Units)</span>
                <h4 class="fw-bold text-dark mt-2 mb-0">{{ number_format($totalStockUnits) }}</h4>
                <small class="text-muted mt-1">Available in inventory</small>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card stat-card-stock bg-white shadow-sm h-100 p-3 border-start border-4 border-warning">
                <span class="text-muted small fw-semibold text-uppercase">Cost Valuation</span>
                <h4 class="fw-bold text-dark mt-2 mb-0">Rs. {{ number_format($totalCostValue, 0) }}</h4>
                <small class="text-muted mt-1">At Purchase Price</small>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card stat-card-stock bg-white shadow-sm h-100 p-3 border-start border-4 border-success">
                <span class="text-muted small fw-semibold text-uppercase">Retail Valuation</span>
                <h4 class="fw-bold text-dark mt-2 mb-0">Rs. {{ number_format($totalRetailValue, 0) }}</h4>
                <small class="text-muted mt-1">At Selling Price</small>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card stat-card-stock bg-white shadow-sm h-100 p-3 border-start border-4 border-purple" style="border-left-color: #8b5cf6 !important;">
                <span class="text-muted small fw-semibold text-uppercase">Potential Profit</span>
                <h4 class="fw-bold text-dark mt-2 mb-0" style="color: #6d28d9 !important;">Rs. {{ number_format($potentialProfit, 0) }}</h4>
                <small class="text-muted mt-1">Expected Margin</small>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card stat-card-stock bg-white shadow-sm h-100 p-3 border-start border-4 border-danger">
                <span class="text-muted small fw-semibold text-uppercase">Stock Alerts</span>
                <h4 class="fw-bold text-danger mt-2 mb-0">{{ $lowStockCount + $outOfStockCount }}</h4>
                <small class="text-danger mt-1">{{ $outOfStockCount }} Out | {{ $lowStockCount }} Low</small>
            </div>
        </div>
    </div>

    <!-- Advanced Filter Bar -->
    <div class="card stock-filter-card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.reports.stock') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Search Item</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Name, Barcode, Fabric..." value="{{ request('search') }}">
                    </div>
                </div>

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Warehouse</label>
                    <select name="warehouse_id" class="form-select form-select-sm">
                        <option value="">All Warehouses</option>
                        @foreach($warehouses as $w)
                            <option value="{{ $w->id }}" {{ $selectedWarehouse == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Category</label>
                    <select name="category_id" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Brand</label>
                    <select name="brand_id" class="form-select form-select-sm">
                        <option value="">All Brands</option>
                        @foreach($brands as $brand)
                            <option value="{{ $brand->id }}" {{ request('brand_id') == $brand->id ? 'selected' : '' }}>{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Stock Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="in" {{ request('status') === 'in' ? 'selected' : '' }}>In Stock</option>
                        <option value="low" {{ request('status') === 'low' ? 'selected' : '' }}>Low Stock Alert</option>
                        <option value="out" {{ request('status') === 'out' ? 'selected' : '' }}>Out of Stock</option>
                    </select>
                </div>

                <div class="col-12 col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold" title="Filter">
                        <i class="bi bi-funnel-fill"></i> Filter
                    </button>
                    @if(request()->hasAny(['search', 'warehouse_id', 'category_id', 'brand_id', 'status']))
                        <a href="{{ route('admin.reports.stock') }}" class="btn btn-outline-secondary btn-sm" title="Clear Filters">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Stock Data Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="stockReportTable">
                    <thead class="table-light border-bottom">
                        <tr class="text-uppercase small fw-bold text-muted">
                            <th class="ps-3">#</th>
                            <th>Product Name</th>
                            <th>Barcode / SKU</th>
                            <th>Category</th>
                            <th>Brand</th>
                            <th class="text-center">Unit</th>
                            <th class="text-end">Cost Price</th>
                            <th class="text-end">Selling Price</th>
                            <th class="text-center">{{ $selectedWarehouse ? 'Warehouse Stock' : 'Stock Qty' }}</th>
                            <th class="text-center">Alert Lvl</th>
                            <th class="text-end">Cost Valuation</th>
                            <th class="text-end">Retail Valuation</th>
                            <th class="text-center">Status</th>
                            <th class="text-center pe-3 stock-action-col">History</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($products as $index => $product)
                            @php
                                $displayQty = $selectedWarehouse ? $product->stockInWarehouse($selectedWarehouse) : $product->quantity;
                                $costValuation = (float)$displayQty * $product->lastPurchaseCostPerUnit();
                                $retailValuation = (float)$displayQty * (float)$product->selling_price;
                            @endphp
                            <tr class="{{ $displayQty <= 0 ? 'table-danger' : ($displayQty <= $product->min_stock_alert ? 'table-warning' : '') }}">
                                <td class="ps-3 text-muted small">{{ $index + 1 }}</td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $product->name }}</div>
                                    @if($product->isSet())
                                        <span class="badge badge-soft-info">Set: 1 {{ $product->sub_unit ?: 'Set' }} = {{ fmt_qty($product->conversion_factor) }} {{ $product->unit ?: 'pc' }}</span>
                                    @elseif($product->isVolume())
                                        <span class="badge badge-soft-primary">Volume-Based</span>
                                    @endif
                                    @if($product->fabric || $product->color)
                                        <small class="text-muted">{{ $product->fabric }} {{ $product->color ? '• ' . $product->color : '' }}</small>
                                    @endif
                                </td>
                                <td>
                                    @if($product->barcode)
                                        <code class="text-dark bg-light px-2 py-1 rounded">{{ $product->barcode }}</code>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge badge-soft-primary">{{ $product->category->name ?? 'General' }}</span>
                                </td>
                                <td>
                                    <span class="badge badge-soft-secondary">{{ $product->brand->name ?? '-' }}</span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border fw-semibold px-2 py-1">
                                        {{ $product->unit ?: 'pc' }}
                                    </span>
                                    @if($product->hasSubUnit())
                                        <div class="text-muted" style="font-size: 0.68rem;">1 {{ $product->sub_unit }} = {{ fmt_qty($product->conversion_factor) }} {{ $product->unit ?: 'pc' }}</div>
                                    @endif
                                </td>
                                <td class="text-end small">Rs. {{ number_format($product->lastPurchaseCostPerUnit(), 2) }}</td>
                                <td class="text-end fw-semibold text-dark small">Rs. {{ number_format($product->selling_price, 2) }}</td>
                                <td class="text-center">
                                    <span class="fw-bold fs-6 {{ $displayQty <= 0 ? 'text-danger' : ($displayQty <= $product->min_stock_alert ? 'text-warning' : 'text-success') }}">
                                        {{ number_format($displayQty) }} <small class="text-muted fw-normal" style="font-size: 0.72rem;">{{ $product->unit ?: 'pc' }}</small>
                                    </span>
                                    @if($product->isSet() && $product->conversion_factor > 1)
                                        @php
                                            $setQty = (int) floor($displayQty / $product->conversion_factor);
                                            $looseQty = round($displayQty - ($setQty * $product->conversion_factor), 2);
                                        @endphp
                                        <div class="text-muted" style="font-size: 0.7rem;">{{ $setQty }} {{ $product->sub_unit ?: 'Set' }} + {{ $looseQty }} loose</div>
                                    @endif
                                    @if($product->isVolume())
                                        <div class="mt-1">
                                            @foreach($product->activeVariants as $v)
                                                <div class="text-muted" style="font-size: 0.7rem;">{{ $v->name }}: <strong>{{ fmt_qty($v->quantity) }}</strong></div>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center text-muted small">{{ $product->min_stock_alert }}</td>
                                <td class="text-end fw-semibold small">Rs. {{ number_format($costValuation, 2) }}</td>
                                <td class="text-end fw-bold text-success small">Rs. {{ number_format($retailValuation, 2) }}</td>
                                <td class="text-center">
                                    @if($displayQty <= 0)
                                        <span class="badge bg-danger">Out of Stock</span>
                                    @elseif($displayQty <= $product->min_stock_alert)
                                        <span class="badge bg-warning text-dark">Low Stock</span>
                                    @else
                                        <span class="badge bg-success">In Stock</span>
                                    @endif
                                </td>
                                <td class="text-center pe-3 stock-action-col">
                                    <button type="button" class="btn btn-outline-info btn-sm px-2.5 py-1 view-stock-history-btn shadow-sm" data-id="{{ $product->id }}" data-name="{{ $product->name }}" title="View Stock Movement History">
                                        <i class="bi bi-clock-history me-1"></i> History
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="14" class="text-center py-5 text-muted">
                                    <i class="bi bi-box-seam fs-1 d-block mb-2 text-muted"></i>
                                    No products found matching your filter criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($products->count() > 0)
                    <tfoot class="table-light fw-bold border-top">
                        <tr>
                            <td colspan="8" class="ps-3 text-end">Grand Totals:</td>
                            <td class="text-center text-primary">{{ number_format($totalStockUnits) }}</td>
                            <td></td>
                            <td class="text-end">Rs. {{ number_format($totalCostValue, 2) }}</td>
                            <td class="text-end text-success">Rs. {{ number_format($totalRetailValue, 2) }}</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>

    <!-- Stock History Modal -->
    <div class="modal fade" id="stockHistoryModal" tabindex="-1" aria-labelledby="stockHistoryModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 1rem;">
                <div class="modal-header bg-dark text-white" style="border-top-left-radius: 1rem; border-top-right-radius: 1rem;">
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="stockHistoryModalLabel">
                            <i class="bi bi-clock-history text-info me-2"></i>Item Stock History
                        </h5>
                        <small class="text-white-50" id="modalProductSubtitle">Loading item details...</small>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <!-- Product Overview Summary Chips -->
                    <div class="row g-2 mb-3" id="modalProductOverview">
                        <div class="col-6 col-md-3">
                            <div class="p-2 border rounded bg-light text-center">
                                <small class="text-muted d-block" style="font-size: 0.72rem;">CURRENT STOCK</small>
                                <span class="fw-bold fs-6" id="modalCurrentStock">-</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-2 border rounded bg-light text-center">
                                <small class="text-muted d-block" style="font-size: 0.72rem;">BARCODE</small>
                                <code class="fw-bold fs-6 text-dark" id="modalBarcode">-</code>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-2 border rounded bg-light text-center">
                                <small class="text-muted d-block" style="font-size: 0.72rem;">COST PRICE</small>
                                <span class="fw-bold fs-6 text-dark" id="modalPurchasePrice">-</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-2 border rounded bg-light text-center">
                                <small class="text-muted d-block" style="font-size: 0.72rem;">SELLING PRICE</small>
                                <span class="fw-bold fs-6 text-success" id="modalSellingPrice">-</span>
                            </div>
                        </div>
                    </div>

                    <!-- Warehouse Distribution Breakdown -->
                    <div id="modalWarehouseStockContainer" class="mb-3 d-none">
                        <small class="fw-bold text-muted text-uppercase d-block mb-1" style="font-size: 0.72rem;">Warehouse Distribution</small>
                        <div class="d-flex flex-wrap gap-2" id="modalWarehouseBadges"></div>
                    </div>

                    <!-- Stock History Table -->
                    <h6 class="fw-bold text-dark mb-2">
                        <i class="bi bi-journal-text me-1 text-primary"></i>Movement Records (Purchases, Sales, Adjustments)
                    </h6>
                    <div class="table-responsive border rounded" style="max-height: 320px; overflow-y: auto;">
                        <table class="table table-hover align-middle table-sm mb-0">
                            <thead class="table-light sticky-top">
                                <tr class="small text-muted text-uppercase">
                                    <th class="ps-3">Date & Time</th>
                                    <th>Type</th>
                                    <th class="text-center">Qty Change</th>
                                    <th>Warehouse</th>
                                    <th>Reason / Reference</th>
                                </tr>
                            </thead>
                            <tbody id="modalHistoryTableBody">
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                                        Loading stock history...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <a href="#" id="modalFullDetailsLink" class="btn btn-outline-primary btn-sm px-3">
                        <i class="bi bi-box-arrow-up-right me-1"></i> Full Product Details
                    </a>
                    <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const historyModalEl = document.getElementById('stockHistoryModal');
    const historyModal = new bootstrap.Modal(historyModalEl);
    const subtitleEl = document.getElementById('modalProductSubtitle');
    const stockEl = document.getElementById('modalCurrentStock');
    const barcodeEl = document.getElementById('modalBarcode');
    const costEl = document.getElementById('modalPurchasePrice');
    const priceEl = document.getElementById('modalSellingPrice');
    const tableBody = document.getElementById('modalHistoryTableBody');
    const fullLinkEl = document.getElementById('modalFullDetailsLink');
    const whContainer = document.getElementById('modalWarehouseStockContainer');
    const whBadges = document.getElementById('modalWarehouseBadges');

    document.querySelectorAll('.view-stock-history-btn').forEach(function (button) {
        button.addEventListener('click', function () {
            const productId = this.getAttribute('data-id');
            const productName = this.getAttribute('data-name');

            // Reset modal state
            subtitleEl.textContent = productName;
            stockEl.textContent = '...';
            barcodeEl.textContent = '...';
            costEl.textContent = '...';
            priceEl.textContent = '...';
            if (fullLinkEl) fullLinkEl.href = '#';
            whContainer.classList.add('d-none');
            whBadges.innerHTML = '';
            tableBody.innerHTML = `
                <tr>
                    <td colspan="5" class="text-center py-4 text-muted">
                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                        Fetching records for ${productName}...
                    </td>
                </tr>`;

            historyModal.show();

            // Fetch product history via AJAX
            fetch(`{{ url('admin/products') }}/${productId}/stock-history`)
                .then(response => {
                    if (!response.ok) throw new Error('Failed to load history');
                    return response.json();
                })
                .then(data => {
                    const p = data.product;
                    subtitleEl.textContent = `${p.name} • ${p.category} (${p.brand})`;
                    stockEl.innerHTML = `<span class="${p.quantity <= p.min_stock_alert ? 'text-danger' : 'text-success'}">${p.quantity} ${p.unit}</span>`;
                    barcodeEl.textContent = p.barcode || 'N/A';
                    costEl.textContent = `Rs. ${Number(p.last_purchase_cost ?? p.purchase_price).toLocaleString('en-US', {minimumFractionDigits: 2})}`;
                    priceEl.textContent = `Rs. ${Number(p.selling_price).toLocaleString('en-US', {minimumFractionDigits: 2})}`;
                    if (fullLinkEl && p.show_url) {
                        fullLinkEl.href = p.show_url;
                    }

                    // Warehouse breakdown
                    if (data.warehouse_stock && data.warehouse_stock.length > 0) {
                        whBadges.innerHTML = data.warehouse_stock.map(ws => 
                            `<span class="badge bg-light text-dark border px-2 py-1"><i class="bi bi-building me-1"></i>${ws.warehouse}: <strong>${ws.quantity}</strong></span>`
                        ).join('');
                        whContainer.classList.remove('d-none');
                    }

                    // Adjustments history
                    if (data.adjustments && data.adjustments.length > 0) {
                        tableBody.innerHTML = data.adjustments.map(adj => {
                            let badgeClass = 'bg-secondary';
                            if (adj.type === 'Sale') badgeClass = 'bg-danger';
                            else if (adj.type === 'Purchase') badgeClass = 'bg-success';
                            else if (adj.type === 'Return') badgeClass = 'bg-warning text-dark';
                            else if (adj.type === 'Adjustment') badgeClass = 'bg-info text-dark';
                            else if (adj.type === 'Transfer') badgeClass = 'bg-primary';

                            const qtyDisplay = adj.quantity_change > 0 
                                ? `<span class="fw-bold text-success">+${adj.quantity_change}</span>` 
                                : `<span class="fw-bold text-danger">${adj.quantity_change}</span>`;

                            return `
                                <tr>
                                    <td class="ps-3 text-dark small fw-semibold">${adj.date}</td>
                                    <td><span class="badge ${badgeClass}">${adj.type}</span></td>
                                    <td class="text-center">${qtyDisplay}</td>
                                    <td class="small text-muted">${adj.warehouse || 'Main'}</td>
                                    <td class="small text-dark">${adj.reason || '-'}</td>
                                </tr>
                            `;
                        }).join('');
                    } else {
                        tableBody.innerHTML = `
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    <i class="bi bi-clock-history fs-3 d-block mb-1 text-muted"></i>
                                    No stock adjustments or transactions recorded yet for this item.
                                </td>
                            </tr>
                        `;
                    }
                })
                .catch(err => {
                    console.error('Stock history load error:', err);
                    tableBody.innerHTML = `
                        <tr>
                            <td colspan="5" class="text-center py-4 text-danger">
                                <i class="bi bi-exclamation-triangle me-1"></i> Failed to load stock history.
                            </td>
                        </tr>
                    `;
                });
        });
    });
});

function exportStockTableToCSV(filename) {
    let csv = [];
    let rows = document.querySelectorAll("#stockReportTable tr");
    
    for (let i = 0; i < rows.length; i++) {
        let row = [], cols = rows[i].querySelectorAll("td, th");
        // Skip last column (action column)
        for (let j = 0; j < cols.length - 1; j++) {
            let text = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, " ").trim();
            text = text.replace(/"/g, '""');
            row.push('"' + text + '"');
        }
        if (row.length > 0) {
            csv.push(row.join(","));
        }
    }

    let csvFile = new Blob([csv.join("\n")], { type: "text/csv" });
    let downloadLink = document.createElement("a");
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = "none";
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}
</script>
@endpush
