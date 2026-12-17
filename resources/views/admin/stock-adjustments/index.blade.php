@extends('admin.layouts.app')

@section('title', 'Stock Adjustments')

@push('styles')
<style>
    .badge-soft-danger { background-color: #fee2e2; color: #dc2626; }
    .badge-soft-success { background-color: #d1fae5; color: #059669; }
    .badge-soft-warning { background-color: #fef3c7; color: #d97706; }
    .badge-soft-primary { background-color: #e0e7ff; color: #4f46e5; }
    .badge-soft-secondary { background-color: #f1f5f9; color: #475569; }
    .badge-soft-info { background-color: #cffafe; color: #0891b2; }

    @media print {
        #sidebar, .top-navbar, .btn-print-hide, .stock-filter-card, .pagination-container {
            display: none !important;
        }
        .card { border: none !important; box-shadow: none !important; }
        .print-header { display: block !important; margin-bottom: 20px; }
    }
    .print-header { display: none; }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-md-4">

    <!-- Print Header -->
    <div class="print-header text-center">
        <h3 class="fw-bold mb-1">Hamza Cut Peace</h3>
        <h5>Stock Adjustments Audit Log</h5>
        <p class="text-muted small">Generated on: {{ now()->format('d M Y, h:i A') }}</p>
        <hr>
    </div>

    <!-- Page Header & Action Buttons -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 btn-print-hide">
        <div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('admin.warehouses.stock') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-boxes"></i> Warehouse Stock
                </a>
                <h4 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-sliders text-primary me-2"></i>Stock Adjustments
                </h4>
            </div>
            <p class="text-muted small mb-0 mt-1">Manual inventory corrections, audit counts, damages, and written-off items</p>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1 shadow-sm">
                <i class="bi bi-printer"></i> Print Log
            </button>
            <a href="{{ route('admin.reports.stock') }}" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1 shadow-sm">
                <i class="bi bi-graph-up-arrow"></i> Item Stock Report
            </a>
            <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-sm" data-bs-toggle="modal" data-bs-target="#newAdjustmentModal">
                <i class="bi bi-plus-circle"></i> New Adjustment
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (isset($errors) && $errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <i class="bi bi-exclamation-circle-fill me-2"></i><strong>Validation errors:</strong>
            <ul class="mb-0 mt-1 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Summary KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Total Adjustments</span>
                        <div class="rounded-2 p-2 bg-light text-primary">
                            <i class="bi bi-journal-text fs-5"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-0 text-dark">{{ number_format($totalAdjustments) }}</h3>
                    <small class="text-muted">Logged transactions</small>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Stock Added</span>
                        <div class="rounded-2 p-2 bg-light text-success">
                            <i class="bi bi-plus-square fs-5"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-0 text-success">+{{ number_format($totalPositiveChange) }}</h3>
                    <small class="text-muted">Items added to inventory</small>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Stock Deducted</span>
                        <div class="rounded-2 p-2 bg-light text-danger">
                            <i class="bi bi-dash-square fs-5"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-0 text-danger">-{{ number_format($totalNegativeChange) }}</h3>
                    <small class="text-muted">Damaged, lost, or corrected</small>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Net Stock Impact</span>
                        <div class="rounded-2 p-2 bg-light {{ $netChange >= 0 ? 'text-primary' : 'text-danger' }}">
                            <i class="bi bi-arrow-left-right fs-5"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-0 {{ $netChange >= 0 ? 'text-primary' : 'text-danger' }}">
                        {{ $netChange > 0 ? '+' : '' }}{{ number_format($netChange) }}
                    </h3>
                    <small class="text-muted">Overall quantity balance</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm mb-4 stock-filter-card">
        <div class="card-body p-3">
            <form action="{{ route('admin.stock-adjustments.index') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Search Product</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control border-start-0" placeholder="Product name or barcode...">
                    </div>
                </div>

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Warehouse</label>
                    <select name="warehouse_id" class="form-select form-select-sm">
                        <option value="">All Warehouses</option>
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}" {{ request('warehouse_id') == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Adjustment Type</label>
                    <select name="type" class="form-select form-select-sm">
                        <option value="">All Types</option>
                        <option value="Damage / Broken" {{ request('type') == 'Damage / Broken' ? 'selected' : '' }}>Damage / Broken</option>
                        <option value="Inventory Audit Correction" {{ request('type') == 'Inventory Audit Correction' ? 'selected' : '' }}>Audit Correction</option>
                        <option value="Loss / Stolen" {{ request('type') == 'Loss / Stolen' ? 'selected' : '' }}>Loss / Stolen</option>
                        <option value="Expired Stock" {{ request('type') == 'Expired Stock' ? 'selected' : '' }}>Expired Stock</option>
                        <option value="Found Uncounted" {{ request('type') == 'Found Uncounted' ? 'selected' : '' }}>Found Uncounted</option>
                        <option value="Addition" {{ request('type') == 'Addition' ? 'selected' : '' }}>Manual Addition</option>
                        <option value="Deduction" {{ request('type') == 'Deduction' ? 'selected' : '' }}>Manual Deduction</option>
                        @foreach($distinctTypes as $dtype)
                            @if(!in_array($dtype, ['Damage / Broken', 'Inventory Audit Correction', 'Loss / Stolen', 'Expired Stock', 'Found Uncounted', 'Addition', 'Deduction']))
                                <option value="{{ $dtype }}" {{ request('type') == $dtype ? 'selected' : '' }}>{{ $dtype }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Date From</label>
                    <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm">
                </div>

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Date To</label>
                    <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm">
                </div>

                <div class="col-12 col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold" title="Filter Adjustments">
                        <i class="bi bi-funnel-fill"></i> Filter
                    </button>
                    @if(request()->hasAny(['search', 'warehouse_id', 'type', 'from', 'to']))
                        <a href="{{ route('admin.stock-adjustments.index') }}" class="btn btn-outline-secondary btn-sm" title="Clear Filters">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Adjustments Log Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light border-bottom">
                        <tr class="text-uppercase small fw-bold text-muted">
                            <th class="ps-3">#</th>
                            <th>Date & Time</th>
                            <th>Product Name</th>
                            <th>Barcode</th>
                            <th>Warehouse</th>
                            <th>Adjustment Type</th>
                            <th class="text-center">Quantity Change</th>
                            <th>Reason / Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($adjustments as $index => $adj)
                            @php
                                $qtyChange = (float) $adj->quantity_change;
                                $isPositive = $qtyChange > 0;
                            @endphp
                            <tr>
                                <td class="ps-3 text-muted small">
                                    {{ $adjustments->firstItem() + $index }}
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark small">{{ $adj->created_at->format('d M Y') }}</div>
                                    <small class="text-muted" style="font-size: 0.72rem;">{{ $adj->created_at->format('h:i A') }}</small>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $adj->product->name ?? 'Unknown Product' }}</div>
                                    @if($adj->variant)
                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25" style="font-size:0.68rem;"><i class="bi bi-collection me-1"></i>{{ $adj->variant->name }}</span>
                                    @endif
                                    @if($adj->reference_number)
                                        <small class="text-muted d-block" style="font-size:0.7rem;">Ref: {{ $adj->reference_number }}</small>
                                    @endif
                                    @if($adj->product && ($adj->product->fabric || $adj->product->color))
                                        <small class="text-muted">{{ $adj->product->fabric }} {{ $adj->product->color ? '• ' . $adj->product->color : '' }}</small>
                                    @endif
                                </td>
                                <td>
                                    @if($adj->product && $adj->product->barcode)
                                        <code class="text-dark bg-light px-2 py-0.5 rounded small">{{ $adj->product->barcode }}</code>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($adj->warehouse)
                                        <span class="badge bg-light text-dark border">
                                            <i class="bi bi-building me-1 text-muted"></i>{{ $adj->warehouse->name }}
                                        </span>
                                    @else
                                        <span class="badge bg-light text-muted border">Global / All</span>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $typeLower = strtolower($adj->type ?? '');
                                        $badgeClass = 'badge-soft-secondary';
                                        if (str_contains($typeLower, 'damage') || str_contains($typeLower, 'broken') || str_contains($typeLower, 'loss') || str_contains($typeLower, 'stolen')) {
                                            $badgeClass = 'badge-soft-danger';
                                        } elseif (str_contains($typeLower, 'audit') || str_contains($typeLower, 'correction')) {
                                            $badgeClass = 'badge-soft-primary';
                                        } elseif (str_contains($typeLower, 'found') || str_contains($typeLower, 'addition')) {
                                            $badgeClass = 'badge-soft-success';
                                        } elseif (str_contains($typeLower, 'expired')) {
                                            $badgeClass = 'badge-soft-warning';
                                        }
                                    @endphp
                                    <span class="badge {{ $badgeClass }} px-2 py-1 fw-semibold">
                                        {{ $adj->type ?: 'Adjustment' }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="fw-bold fs-6 {{ $isPositive ? 'text-success' : 'text-danger' }}">
                                        {{ $isPositive ? '+' : '' }}{{ number_format($qtyChange) }}
                                        <small class="text-muted fw-normal" style="font-size: 0.72rem;">{{ $adj->unit ?: ($adj->product->unit ?? 'pc') }}</small>
                                    </span>
                                    @if($adj->previous_stock !== null && $adj->new_stock !== null)
                                        <div class="text-muted" style="font-size:0.7rem;">{{ fmt_qty($adj->previous_stock) }} &rarr; <strong>{{ fmt_qty($adj->new_stock) }}</strong></div>
                                    @endif
                                </td>
                                <td>
                                    <div class="text-muted small text-truncate" style="max-width: 320px;" title="{{ $adj->reason }}">
                                        {{ $adj->reason ?: '-' }}
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-sliders fs-1 d-block mb-2 text-muted"></i>
                                    No stock adjustments found. Click <strong>"New Adjustment"</strong> to record one.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($adjustments->hasPages())
                <div class="card-footer bg-white border-0 py-3 pagination-container">
                    {{ $adjustments->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Modal: New Stock Adjustment -->
<div class="modal fade" id="newAdjustmentModal" tabindex="-1" aria-labelledby="newAdjustmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-0">
                <h5 class="modal-title fw-bold text-dark" id="newAdjustmentModalLabel">
                    <i class="bi bi-sliders text-primary me-2"></i>Record Stock Adjustment
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.stock-adjustments.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Product <span class="text-danger">*</span></label>
                        <select name="product_id" id="modal_product_id" class="form-select" required>
                            <option value="">-- Select Product --</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}"
                                        data-qty="{{ $p->quantity }}"
                                        data-unit="{{ $p->unit ?: 'pc' }}"
                                        data-product-type="{{ $p->product_type ?? 'normal' }}"
                                        data-variants="{{ $p->activeVariants->map(fn($v) => ['id' => $v->id, 'name' => $v->name, 'quantity' => (float) $v->quantity])->values()->toJson() }}">
                                    {{ $p->name }} {{ $p->barcode ? '['.$p->barcode.']' : '' }} (Current Total: {{ number_format($p->quantity) }} {{ $p->unit ?: 'pc' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3" id="modal_variant_wrap" style="display:none;">
                        <label class="form-label small fw-bold text-dark">Volume <span class="text-danger">*</span></label>
                        <select name="variant_id" id="modal_variant_id" class="form-select"></select>
                        <small class="text-muted" style="font-size: 0.72rem;">Stock adjustment sirf selected volume par lagega.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Warehouse (Location)</label>
                        <select name="warehouse_id" id="modal_warehouse_id" class="form-select">
                            <option value="">-- Global / Default Location --</option>
                            @foreach($warehouses as $wh)
                                <option value="{{ $wh->id }}">{{ $wh->name }}</option>
                            @endforeach
                        </select>
                        <small class="text-muted" style="font-size: 0.72rem;">Select specific warehouse or leave blank for main stock</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Action Type <span class="text-danger">*</span></label>
                        <select name="action_type" id="modal_action_type" class="form-select" required>
                            <option value="subtract">Subtract from Stock (-) [Damage, Loss, Shrinkage]</option>
                            <option value="add">Add to Stock (+) [Found Inventory, Return]</option>
                            <option value="set">Set Exact Count (=) [Physical Audit Reconciliation]</option>
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold text-dark">Quantity <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" step="any" min="0.01" name="quantity" id="modal_quantity" class="form-control" placeholder="0" required>
                                <span class="input-group-text bg-light text-muted small" id="modal_unit_addon">pc</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold text-dark">Reason Category <span class="text-danger">*</span></label>
                            <select name="adjustment_type" id="modal_adjustment_type" class="form-select" required>
                                <option value="Damage / Broken">Damage / Broken</option>
                                <option value="Loss / Stolen">Loss / Stolen</option>
                                <option value="Inventory Audit Correction">Audit Correction</option>
                                <option value="Expired Stock">Expired Stock</option>
                                <option value="Found Uncounted">Found Uncounted</option>
                                <option value="Other">Other Reason</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Remarks / Audit Note</label>
                        <textarea name="reason" rows="2" class="form-control" placeholder="e.g. Physical inventory count verified, 3 damaged pieces discarded..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-semibold">
                        <i class="bi bi-check-circle me-1"></i> Save Adjustment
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
    const productSelect = document.getElementById('modal_product_id');
    const unitAddon = document.getElementById('modal_unit_addon');
    const actionSelect = document.getElementById('modal_action_type');
    const typeSelect = document.getElementById('modal_adjustment_type');

    const variantWrap = document.getElementById('modal_variant_wrap');
    const variantSelect = document.getElementById('modal_variant_id');

    function refreshVariantSelect() {
        if (!productSelect || !variantSelect || !variantWrap) return;
        const selectedOpt = productSelect.options[productSelect.selectedIndex];
        let variants = [];
        if (selectedOpt && selectedOpt.value && selectedOpt.getAttribute('data-variants')) {
            try { variants = JSON.parse(selectedOpt.getAttribute('data-variants')) || []; } catch (e) { variants = []; }
        }
        if (selectedOpt && selectedOpt.value && selectedOpt.getAttribute('data-product-type') === 'volume') {
            variantSelect.innerHTML = '<option value="">-- Select Volume --</option>' + variants.map(function (v) {
                return '<option value="' + v.id + '">' + v.name + ' (Stock: ' + v.quantity + ')</option>';
            }).join('');
            variantWrap.style.display = '';
            variantSelect.required = true;
        } else {
            variantSelect.innerHTML = '';
            variantWrap.style.display = 'none';
            variantSelect.required = false;
        }
    }

    if (productSelect) {
        productSelect.addEventListener('change', function () {
            const selectedOpt = this.options[this.selectedIndex];
            const unit = selectedOpt ? selectedOpt.getAttribute('data-unit') : 'pc';
            if (unitAddon) unitAddon.textContent = unit || 'pc';
            refreshVariantSelect();
        });
    }

    if (actionSelect && typeSelect) {
        actionSelect.addEventListener('change', function () {
            if (this.value === 'add') {
                typeSelect.value = 'Found Uncounted';
            } else if (this.value === 'subtract') {
                typeSelect.value = 'Damage / Broken';
            } else if (this.value === 'set') {
                typeSelect.value = 'Inventory Audit Correction';
            }
        });
    }
});
</script>
@endpush
