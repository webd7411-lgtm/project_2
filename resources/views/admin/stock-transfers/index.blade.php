@extends('admin.layouts.app')

@section('title', 'Stock Transfers')

@section('content')
<div class="container-fluid">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <h5 class="mb-0 fw-bold"><i class="bi bi-arrow-left-right me-2 text-primary"></i>Stock Transfers (Godam / Outlet Muntaqili)</h5>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createTransferModal">
                <i class="bi bi-plus-lg me-1"></i> New Transfer
            </button>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show m-3 mb-0" role="alert">
                <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show m-3 mb-0" role="alert">
                <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle datatable">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th>Product</th>
                            <th>Warehouse</th>
                            <th>Type</th>
                            <th>Quantity</th>
                            <th>Reason / Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transfers as $t)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $t->created_at->format('d M Y H:i') }}</td>
                            <td class="fw-bold">{{ $t->product->name ?? 'Deleted' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $t->warehouse->name ?? 'Main Shop' }}</span></td>
                            <td>
                                <span class="badge bg-{{ $t->quantity_change > 0 ? 'success' : 'warning text-dark' }}">
                                    {{ $t->quantity_change > 0 ? 'Received (In)' : 'Sent (Out)' }}
                                </span>
                            </td>
                            <td class="fw-bold">{{ abs($t->quantity_change) + 0 }} {{ $t->product->unit ?? 'pc' }}</td>
                            <td><small class="text-muted">{{ $t->reason }}</small></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if(method_exists($transfers, 'links'))
                <div class="mt-3">{{ $transfers->links() }}</div>
            @endif
        </div>
    </div>
</div>

<!-- Add Stock Transfer Modal -->
<div class="modal fade" id="createTransferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-primary text-white py-2.5 px-3">
                <h6 class="modal-title mb-0 fw-bold"><i class="bi bi-arrow-left-right me-1"></i> Transfer Stock (Mal Muntaqil Karein)</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.stock-transfers.store') }}" method="POST">
                @csrf
                <div class="modal-body p-3">
                    <div class="row g-2 mb-2.5">
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">From (Kahan Se) <span class="text-danger">*</span></label>
                            <select name="from_warehouse" id="from_warehouse" class="form-select form-select-sm" required>
                                <option value="">Select Source</option>
                                @foreach($warehouses as $w)
                                    <option value="{{ $w->id }}">{{ $w->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">To (Kahan Tak) <span class="text-danger">*</span></label>
                            <select name="to_warehouse" id="to_warehouse" class="form-select form-select-sm" required>
                                <option value="">Select Destination</option>
                                @foreach($warehouses as $w)
                                    <option value="{{ $w->id }}">{{ $w->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-2.5">
                        <label class="form-label small fw-bold mb-1">Select Product <span class="text-danger">*</span></label>
                        <select name="product_id" id="transfer_product_id" class="form-select form-select-sm" required onchange="updateTransferUnit(this)">
                            <option value="">Select Product</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}" data-unit="{{ $p->unit ?? 'pc' }}" data-stock="{{ (float)$p->quantity }}">
                                    {{ $p->name }} ({{ $p->barcode }}) - [Shop: {{ $p->shop_stock + 0 }} | Godam: {{ $p->godown_stock + 0 }}]
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Transfer Quantity <span class="text-danger">*</span></label>
                        <div class="input-group input-group-sm">
                            <input type="number" step="0.01" min="0.01" name="quantity" id="transfer_qty" class="form-control" placeholder="Quantity to transfer" required>
                            <span class="input-group-text bg-light" id="transfer_unit_label">pc</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2 px-3 bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-bold">Transfer Stock</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function updateTransferUnit(select) {
    var opt = select.options[select.selectedIndex];
    if (opt && opt.value) {
        var unit = opt.getAttribute('data-unit') || 'pc';
        document.getElementById('transfer_unit_label').textContent = unit;
    }
}
</script>
@endpush
