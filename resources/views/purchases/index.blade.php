@extends('admin.layouts.app')

@section('title', 'Purchases')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold">Purchases</h4>
        @if(auth()->user()->hasPermission('purchases.create'))
        <a href="{{ route('admin.purchases.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New Purchase</a>
        @endif
    </div>
    <div class="card">
        <div class="card-body">
            <table class="table table-hover datatable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Purchase #</th>
                        <th>Supplier</th>
                        <th>Warehouse</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <th class="text-center">Received / Ordered</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($purchases as $purchase)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><span class="fw-semibold text-dark font-monospace">{{ $purchase->purchase_number }}</span></td>
                        <td>{{ $purchase->supplier->name ?? 'N/A' }}</td>
                        <td>{{ $purchase->warehouse->name ?? 'N/A' }}</td>
                        <td>{{ $purchase->purchase_date }}</td>
                        <td>{{ number_format($purchase->total_cost, 2) }}</td>
                        <td>{{ number_format($purchase->paid_amount, 2) }}</td>
                        <td class="text-center small">
                            <span class="text-success fw-semibold">{{ fmt_qty($purchase->received_quantity) }}</span>
                            <span class="text-muted">/</span>
                            <span class="fw-semibold">{{ fmt_qty($purchase->ordered_quantity) }}</span>
                            @if($purchase->pending_quantity > 0)
                                <div class="text-danger" style="font-size:0.72rem;">Pending {{ fmt_qty($purchase->pending_quantity) }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-{{ $purchase->status_color }}">{{ $purchase->status_label }}</span>
                            @unless($purchase->is_cancelled)
                                <div class="mt-1">
                                    @if($purchase->payment_status == 'Paid')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Paid</span>
                                    @elseif($purchase->payment_status == 'Partial')
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Partial</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Due</span>
                                    @endif
                                </div>
                            @endunless
                        </td>
                        <td>
                            <a href="{{ route('admin.purchases.show', $purchase) }}" class="btn btn-sm btn-info text-white" title="View"><i class="bi bi-eye"></i></a>
                            @if(!$purchase->is_cancelled && $purchase->pending_quantity > 0)
                                <a href="{{ route('admin.purchases.receive', $purchase) }}" class="btn btn-sm btn-success" title="Receive Goods (GRN)"><i class="bi bi-box-arrow-in-down"></i></a>
                            @endif
                            @if(!$purchase->is_cancelled)
                                <a href="{{ route('admin.purchases.edit', $purchase) }}" class="btn btn-sm btn-warning" title="Edit Purchase"><i class="bi bi-pencil-square"></i></a>
                                @if(auth()->user()->hasPermission('purchases.delete'))
                                <button type="button" class="btn btn-sm btn-danger" 
                                        onclick="openCancelPurchaseModal('{{ route('admin.purchases.destroy', $purchase) }}', '{{ $purchase->purchase_number }}', 'Rs. {{ number_format($purchase->total_cost, 2) }}')" 
                                        title="Secure Cancel / Void Purchase">
                                    <i class="bi bi-x-octagon"></i>
                                </button>
                                @endif
                            @else
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1" title="Reason: {{ $purchase->cancellation_reason }}">
                                    <i class="bi bi-slash-circle me-1"></i>Voided
                                </span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Security Authorization Modal: Cancel / Void Purchase (Plans 1, 2 & 3) -->
<div class="modal fade" id="cancelPurchaseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-danger text-white py-2.5 px-3">
                <h6 class="modal-title mb-0 fw-bold"><i class="bi bi-shield-lock-fill me-2"></i>Security Authorization - Cancel / Void Purchase</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="cancelPurchaseForm" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="modal-body p-3">
                    <div class="alert alert-warning py-2 px-3 small mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-1 text-danger"></i>
                        <strong>Sensitive Action:</strong> Yeh purchase bill cancel (void) karne se khareeda gaya stock inventory aur godam se deduct ho jayega aur supplier ka hisaab/balance revert ho jayega. Record audit trail ke liye safe rahega.
                    </div>

                    <div class="mb-3 p-2 bg-light rounded border">
                        <div class="d-flex justify-content-between small">
                            <span class="text-muted">Purchase Bill #:</span>
                            <strong class="font-monospace text-dark" id="modalPurchaseNumber"></strong>
                        </div>
                        <div class="d-flex justify-content-between small mt-1">
                            <span class="text-muted">Total Bill Cost:</span>
                            <strong class="text-danger" id="modalPurchaseTotal"></strong>
                        </div>
                    </div>

                    <!-- Plan 1: Admin Password / Security PIN -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold mb-1">
                            <i class="bi bi-key-fill text-danger me-1"></i> Admin Password / Security PIN <span class="text-danger">*</span>
                        </label>
                        <input type="password" name="admin_password" class="form-control form-control-sm" placeholder="Enter Admin Password or PIN to authorize" required autocomplete="current-password">
                        <small class="text-muted" style="font-size: 11px;">Sirf authorized Admin ya Master PIN holder hi is purchase bill ko cancel kar sakta hai.</small>
                    </div>

                    <!-- Plan 2: Reason for Cancellation -->
                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">
                            <i class="bi bi-chat-left-dots text-primary me-1"></i> Reason for Cancellation (Wajah) <span class="text-danger">*</span>
                        </label>
                        <textarea name="cancellation_reason" class="form-control form-control-sm" rows="2" placeholder="Wajah darj karein (e.g. Returned to supplier, Wrong bill entered...)" required minlength="4"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-3">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Keep Bill</button>
                    <button type="submit" class="btn btn-danger btn-sm px-3 fw-bold">
                        <i class="bi bi-x-octagon-fill me-1"></i> Confirm Void & Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openCancelPurchaseModal(actionUrl, purchaseNo, total) {
    document.getElementById('cancelPurchaseForm').action = actionUrl;
    document.getElementById('modalPurchaseNumber').textContent = purchaseNo;
    document.getElementById('modalPurchaseTotal').textContent = total;
    var modal = new bootstrap.Modal(document.getElementById('cancelPurchaseModal'));
    modal.show();
}
</script>
@endsection
