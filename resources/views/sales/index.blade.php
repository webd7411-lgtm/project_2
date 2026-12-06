@extends('admin.layouts.app')

@section('title', 'Sales')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold">Sales</h4>
        @if(auth()->user()->hasPermission('sales.create'))
        <a href="{{ route('admin.sales.pos') }}" class="btn btn-primary"><i class="bi bi-cart-fill"></i> New POS Sale</a>
        @endif
    </div>
    <div class="card">
        <div class="card-body">
            <table class="table table-hover datatable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Invoice</th>
                        <th>Customer</th>
                        <th>Warehouse</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <th>Method</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sales as $sale)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><span class="fw-semibold text-dark font-monospace">{{ $sale->invoice_number }}</span></td>
                        <td>{{ $sale->customer->name ?? 'Walk-in' }}</td>
                        <td>{{ $sale->warehouse->name ?? 'N/A' }}</td>
                        <td>{{ $sale->sale_date }}</td>
                        <td>{{ number_format($sale->total, 2) }}</td>
                        <td>{{ number_format($sale->paid_amount, 2) }}</td>
                        <td>{{ $sale->payment_method }}</td>
                        <td>
                            @if($sale->is_cancelled)
                                <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Cancelled</span>
                            @elseif($sale->payment_status == 'Paid')
                                <span class="badge bg-success">Paid</span>
                            @elseif($sale->payment_status == 'Partial')
                                <span class="badge bg-warning">Partial</span>
                            @else
                                <span class="badge bg-danger">Due</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('admin.sales.show', $sale) }}" class="btn btn-sm btn-info text-white" title="View"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('admin.sales.invoice', $sale) }}" class="btn btn-sm btn-secondary" data-print-inline="true" title="Print"><i class="bi bi-printer"></i></a>
                            @if(!$sale->is_cancelled)
                                <a href="{{ route('admin.sales.edit', $sale) }}" class="btn btn-sm btn-warning" title="Edit Sale"><i class="bi bi-pencil-square"></i></a>
                                @if(auth()->user()->hasPermission('sales.delete'))
                                <button type="button" class="btn btn-sm btn-danger" 
                                        onclick="openCancelSaleModal('{{ route('admin.sales.destroy', $sale) }}', '{{ $sale->invoice_number }}', 'Rs. {{ number_format($sale->total, 2) }}')" 
                                        title="Secure Cancel / Void Sale">
                                    <i class="bi bi-x-octagon"></i>
                                </button>
                                @endif
                            @else
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1" title="Reason: {{ $sale->cancellation_reason }}">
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

<!-- Security Authorization Modal: Cancel / Void Sale (Plans 1, 2 & 3) -->
<div class="modal fade" id="cancelSaleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-danger text-white py-2.5 px-3">
                <h6 class="modal-title mb-0 fw-bold"><i class="bi bi-shield-lock-fill me-2"></i>Security Authorization - Cancel / Void Sale</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="cancelSaleForm" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="modal-body p-3">
                    <div class="alert alert-warning py-2 px-3 small mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-1 text-danger"></i>
                        <strong>Sensitive Action:</strong> Yeh sale cancel (void) karne se becha gaya stock wapis dukaan ke inventory me add ho jayega aur customer ka hisaab/balance revert ho jayega. Record audit trail ke liye safe rahega.
                    </div>

                    <div class="mb-3 p-2 bg-light rounded border">
                        <div class="d-flex justify-content-between small">
                            <span class="text-muted">Invoice #:</span>
                            <strong class="font-monospace text-dark" id="modalSaleInvoice"></strong>
                        </div>
                        <div class="d-flex justify-content-between small mt-1">
                            <span class="text-muted">Total Amount:</span>
                            <strong class="text-danger" id="modalSaleTotal"></strong>
                        </div>
                    </div>

                    <!-- Plan 1: Admin Password / Security PIN -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold mb-1">
                            <i class="bi bi-key-fill text-danger me-1"></i> Admin Password / Security PIN <span class="text-danger">*</span>
                        </label>
                        <input type="password" name="admin_password" class="form-control form-control-sm" placeholder="Enter Admin Password or PIN to authorize" required autocomplete="current-password">
                        <small class="text-muted" style="font-size: 11px;">Sirf authorized Admin ya Master PIN holder hi is action ko approve kar sakta hai.</small>
                    </div>

                    <!-- Plan 2: Reason for Cancellation -->
                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">
                            <i class="bi bi-chat-left-dots text-primary me-1"></i> Reason for Cancellation (Wajah) <span class="text-danger">*</span>
                        </label>
                        <textarea name="cancellation_reason" class="form-control form-control-sm" rows="2" placeholder="Wajah darj karein (e.g. Customer returned items, Ghalat bill ban gaya tha...)" required minlength="4"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-3">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Keep Sale</button>
                    <button type="submit" class="btn btn-danger btn-sm px-3 fw-bold">
                        <i class="bi bi-x-octagon-fill me-1"></i> Confirm Void & Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openCancelSaleModal(actionUrl, invoiceNo, total) {
    document.getElementById('cancelSaleForm').action = actionUrl;
    document.getElementById('modalSaleInvoice').textContent = invoiceNo;
    document.getElementById('modalSaleTotal').textContent = total;
    var modal = new bootstrap.Modal(document.getElementById('cancelSaleModal'));
    modal.show();
}
</script>
@endsection
