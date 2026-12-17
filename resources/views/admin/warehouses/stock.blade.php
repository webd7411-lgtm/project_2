@extends('admin.layouts.app')

@section('title', 'Warehouse Stock - ' . ($selectedWarehouse->name ?? 'All Warehouses'))

@push('styles')
<style>
    .badge-soft-danger { background-color: #fee2e2; color: #dc2626; }
    .badge-soft-success { background-color: #d1fae5; color: #059669; }
    .badge-soft-warning { background-color: #fef3c7; color: #d97706; }
    .badge-soft-primary { background-color: #e0e7ff; color: #4f46e5; }
    .badge-soft-secondary { background-color: #f1f5f9; color: #475569; }

    .warehouse-nav-pill {
        border-radius: 0.65rem;
        padding: 0.55rem 1rem;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.2s;
    }
    .warehouse-nav-pill.active {
        background: #1e293b;
        color: #fff !important;
        box-shadow: 0 4px 12px rgba(30, 41, 59, 0.25);
    }
    .warehouse-nav-pill:not(.active) {
        background: #fff;
        color: #475569;
        border: 1px solid #e2e8f0;
    }
    .warehouse-nav-pill:not(.active):hover {
        background: #f8fafc;
        border-color: #cbd5e1;
    }

    @media print {
        #sidebar, .top-navbar, .btn-print-hide, .stock-filter-card, .warehouse-nav-container, .stock-action-col {
            display: none !important;
        }
        .page-content, .container-fluid {
            padding: 0 !important;
            margin: 0 !important;
        }
        .card { border: none !important; box-shadow: none !important; }
        .print-wh-header { display: block !important; margin-bottom: 20px; }
    }
    .print-wh-header { display: none; }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4">

    <!-- Print Header -->
    <div class="print-wh-header text-center">
        <h3 class="fw-bold mb-1">Ali Cut Peace</h3>
        <h5>Warehouse Stock Inventory Sheet - {{ $selectedWarehouse->name ?? 'All' }}</h5>
        <p class="text-muted small">Generated on: {{ now()->format('d M Y, h:i A') }}</p>
        <hr>
    </div>

    <!-- Page Header & Action Buttons -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 btn-print-hide">
        <div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('admin.warehouses.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left"></i> Warehouses List
                </a>
                <h4 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-boxes text-primary me-2"></i>Warehouse Stock Management
                </h4>
            </div>
            <p class="text-muted small mb-0 mt-1">Per-location inventory levels, valuations, and stock adjustments</p>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1 shadow-sm">
                <i class="bi bi-printer"></i> Print Sheet
            </button>
            <button onclick="exportWarehouseStockCSV('warehouse_stock_{{ Str::slug($selectedWarehouse->name ?? 'all') }}.csv')" class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1 shadow-sm">
                <i class="bi bi-file-earmark-excel"></i> Export CSV
            </button>
            <a href="{{ route('admin.stock-transfers.create') }}" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1 shadow-sm">
                <i class="bi bi-arrow-left-right"></i> Transfer Stock
            </a>
            <a href="{{ route('admin.stock-adjustments.index') }}" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-sm">
                <i class="bi bi-sliders"></i> Stock Adjustments
            </a>
        </div>
    </div>

    <!-- Warehouse Tabs / Selector -->
    @if($warehouses->count() > 1)
    <div class="d-flex flex-wrap gap-2 mb-4 warehouse-nav-container btn-print-hide">
        @foreach($warehouses as $w)
            <a href="{{ route('admin.warehouses.stock', ['warehouse_id' => $w->id]) }}" class="warehouse-nav-pill d-inline-flex align-items-center gap-2 {{ ($selectedWarehouse && $selectedWarehouse->id == $w->id) ? 'active' : '' }}">
                <i class="bi bi-building"></i>
                <span>{{ $w->name }}</span>
            </a>
        @endforeach
    </div>
    @endif

    <!-- Summary KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white h-100 border-start border-4 border-primary">
                <small class="text-muted fw-semibold text-uppercase">Items Stored (SKUs)</small>
                <h4 class="fw-bold text-dark mt-2 mb-0">{{ number_format($totalProducts) }}</h4>
                <small class="text-muted mt-1">{{ $selectedWarehouse->name ?? 'Current Location' }}</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white h-100 border-start border-4 border-info">
                <small class="text-muted fw-semibold text-uppercase">Total Stock Quantity</small>
                <h4 class="fw-bold text-dark mt-2 mb-0">{{ number_format($totalUnits) }}</h4>
                <small class="text-muted mt-1">Available Units</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white h-100 border-start border-4 border-success">
                <small class="text-muted fw-semibold text-uppercase">Stock Valuation</small>
                <h4 class="fw-bold text-success mt-2 mb-0">Rs. {{ number_format($totalCostValuation, 0) }}</h4>
                <small class="text-muted mt-1">Cost Price Value</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white h-100 border-start border-4 border-danger">
                <small class="text-muted fw-semibold text-uppercase">Stock Alerts</small>
                <h4 class="fw-bold text-danger mt-2 mb-0">{{ $lowStockCount + $outOfStockCount }}</h4>
                <small class="text-danger mt-1">{{ $outOfStockCount }} Out | {{ $lowStockCount }} Low</small>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card stock-filter-card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.warehouses.stock') }}" class="row g-2 align-items-end">
                <input type="hidden" name="warehouse_id" value="{{ $selectedWarehouse->id ?? '' }}">

                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Search Product</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Name, Barcode, Fabric..." value="{{ request('search') }}">
                    </div>
                </div>

                <div class="col-6 col-md-3">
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
                    <label class="form-label small fw-semibold text-muted mb-1">Stock Level</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="in" {{ request('status') === 'in' ? 'selected' : '' }}>In Stock</option>
                        <option value="low" {{ request('status') === 'low' ? 'selected' : '' }}>Low Stock</option>
                        <option value="out" {{ request('status') === 'out' ? 'selected' : '' }}>Out of Stock (0)</option>
                    </select>
                </div>

                <div class="col-6 col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold" title="Filter">
                        <i class="bi bi-funnel"></i>
                    </button>
                    @if(request()->hasAny(['search', 'category_id', 'brand_id', 'status']))
                        <a href="{{ route('admin.warehouses.stock', ['warehouse_id' => $selectedWarehouse->id ?? '']) }}" class="btn btn-outline-secondary btn-sm" title="Clear Filters">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Warehouse Stock Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0 text-dark">
                <i class="bi bi-building text-primary me-2"></i>Stock Inventory - {{ $selectedWarehouse->name ?? 'Warehouse' }}
            </h6>
            <span class="badge bg-light text-muted border px-2.5 py-1">
                {{ $warehouseProducts->count() }} Products Found
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="warehouseStockTable">
                    <thead class="table-light border-bottom">
                        <tr class="text-uppercase small fw-bold text-muted">
                            <th class="ps-3">#</th>
                            <th>Product Name</th>
                            <th>Barcode / SKU</th>
                            <th>Category</th>
                            <th>Brand</th>
                            <th class="text-center">Unit</th>
                            <th class="text-center">Warehouse Stock</th>
                            <th class="text-center">Total Shop Stock</th>
                            <th class="text-end">Cost Price</th>
                            <th class="text-end">Location Valuation</th>
                            <th class="text-center">Status</th>
                            <th class="text-center pe-3 stock-action-col btn-print-hide">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($warehouseProducts as $index => $product)
                            @php
                                $whStock = (float)$product->current_warehouse_stock;
                                $valuation = (float)$product->warehouse_valuation;
                            @endphp
                            <tr class="{{ $whStock <= 0 ? 'table-danger' : ($whStock <= $product->min_stock_alert ? 'table-warning' : '') }}">
                                <td class="ps-3 text-muted small">{{ $index + 1 }}</td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $product->name }}</div>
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
                                    <span class="badge bg-light text-dark border">{{ $product->unit ?: 'pc' }}</span>
                                </td>
                                <td class="text-center">
                                    <span class="fw-bold fs-6 {{ $whStock <= 0 ? 'text-danger' : ($whStock <= $product->min_stock_alert ? 'text-warning' : 'text-success') }}">
                                        {{ number_format($whStock) }}
                                    </span>
                                </td>
                                <td class="text-center text-muted small">
                                    {{ number_format($product->quantity) }}
                                </td>
                                <td class="text-end small">Rs. {{ number_format($product->lastPurchaseCostPerUnit(), 2) }}</td>
                                <td class="text-end fw-semibold small">Rs. {{ number_format($valuation, 2) }}</td>
                                <td class="text-center">
                                    @if($whStock <= 0)
                                        <span class="badge bg-danger">Out of Stock</span>
                                    @elseif($whStock <= $product->min_stock_alert)
                                        <span class="badge bg-warning text-dark">Low Stock</span>
                                    @else
                                        <span class="badge bg-success">In Stock</span>
                                    @endif
                                </td>
                                <td class="text-center pe-3 stock-action-col btn-print-hide">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" 
                                                class="btn btn-outline-primary btn-sm py-0 px-2 quick-adjust-btn"
                                                data-product-id="{{ $product->id }}"
                                                data-product-name="{{ $product->name }}"
                                                data-warehouse-id="{{ $selectedWarehouse->id ?? '' }}"
                                                data-current-stock="{{ $whStock }}"
                                                data-unit="{{ $product->unit ?: 'pc' }}"
                                                title="Adjust Stock">
                                            <i class="bi bi-sliders"></i> Adjust
                                        </button>
                                        <a href="{{ route('admin.stock-transfers.create', ['product_id' => $product->id, 'from_warehouse' => $selectedWarehouse->id ?? '']) }}" class="btn btn-outline-secondary btn-sm py-0 px-2" title="Transfer to another warehouse">
                                            <i class="bi bi-arrow-left-right"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="text-center py-5 text-muted">
                                    <i class="bi bi-boxes fs-1 d-block mb-2 text-muted"></i>
                                    No products found for this warehouse matching your filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($warehouseProducts->count() > 0)
                    <tfoot class="table-light fw-bold border-top">
                        <tr>
                            <td colspan="6" class="ps-3 text-end">Totals:</td>
                            <td class="text-center text-success fs-6">{{ number_format($totalUnits) }}</td>
                            <td colspan="2"></td>
                            <td class="text-end text-success">Rs. {{ number_format($totalCostValuation, 2) }}</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>

</div>

<!-- Quick Stock Adjustment Modal -->
<div class="modal fade" id="quickAdjustmentModal" tabindex="-1" aria-labelledby="quickAdjustmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 1rem;">
            <div class="modal-header bg-dark text-white" style="border-top-left-radius: 1rem; border-top-right-radius: 1rem;">
                <h5 class="modal-title fw-bold" id="quickAdjustmentModalLabel">
                    <i class="bi bi-sliders text-primary me-2"></i>Adjust Stock Quantity
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.stock-adjustments.store') }}" method="POST">
                @csrf
                <input type="hidden" name="product_id" id="modalAdjProductId">
                <input type="hidden" name="warehouse_id" id="modalAdjWarehouseId">

                <div class="modal-body p-4">
                    <div class="p-3 mb-3 bg-light rounded border">
                        <div class="fw-bold fs-6 text-dark" id="modalAdjProductName">-</div>
                        <div class="text-muted small">Warehouse: <strong>{{ $selectedWarehouse->name ?? 'Default' }}</strong> | Current Stock: <span class="fw-bold text-primary" id="modalAdjCurrentStock">-</span></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark">Action Type <span class="text-danger">*</span></label>
                        <select name="action_type" id="modalAdjActionType" class="form-select form-select-lg" required>
                            <option value="add">Add Stock (+) - Surplus / Unrecorded</option>
                            <option value="subtract">Subtract Stock (-) - Damage / Missing / Expired</option>
                            <option value="set">Set Exact Quantity (=) - Recount Audit</option>
                        </select>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-dark">Adjustment Quantity <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="quantity" class="form-control form-control-lg fw-bold" placeholder="0" required min="0.01">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-dark">Category / Reason Type</label>
                            <select name="adjustment_type" class="form-select form-select-lg" required>
                                <option value="Recount / Audit" selected>Physical Audit</option>
                                <option value="Damage / Loss">Damaged Goods</option>
                                <option value="Expired">Expired</option>
                                <option value="Excess / Found">Surplus Found</option>
                                <option value="Correction">Data Correction</option>
                                <option value="Manual Adjustment">Manual Adjustment</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-semibold text-dark">Notes / Explanation</label>
                        <input type="text" name="reason" class="form-control" placeholder="e.g. Physical inventory count discrepancy">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i> Save Adjustment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('quickAdjustmentModal');
    const modal = new bootstrap.Modal(modalEl);
    const prodIdInput = document.getElementById('modalAdjProductId');
    const whIdInput = document.getElementById('modalAdjWarehouseId');
    const prodNameEl = document.getElementById('modalAdjProductName');
    const curStockEl = document.getElementById('modalAdjCurrentStock');

    document.querySelectorAll('.quick-adjust-btn').forEach(function (button) {
        button.addEventListener('click', function () {
            prodIdInput.value = this.getAttribute('data-product-id');
            whIdInput.value = this.getAttribute('data-warehouse-id');
            prodNameEl.textContent = this.getAttribute('data-product-name');
            curStockEl.textContent = this.getAttribute('data-current-stock') + ' ' + this.getAttribute('data-unit');
            modal.show();
        });
    });
});

function exportWarehouseStockCSV(filename) {
    let csv = [];
    let rows = document.querySelectorAll("#warehouseStockTable tr");
    
    for (let i = 0; i < rows.length; i++) {
        let row = [], cols = rows[i].querySelectorAll("td, th");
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
