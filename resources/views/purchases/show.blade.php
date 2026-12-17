@extends('admin.layouts.app')

@section('title', 'Purchase '.$purchase->purchase_number)

@section('content')
<div class="container-fluid">
    <div class="card border-0 shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="mb-0">
                    Purchase: {{ $purchase->purchase_number }}
                    <span class="badge bg-{{ $purchase->status_color }} ms-2">{{ $purchase->status_label }}</span>
                    @if($purchase->is_cancelled) <span class="badge bg-danger ms-1">CANCELLED</span> @endif
                </h5>
                @if($purchase->supplier_invoice_no)
                    <small class="text-muted">Supplier Invoice: {{ $purchase->supplier_invoice_no }}</small>
                @endif
            </div>
            <div class="d-flex gap-2 flex-wrap">
                @if(!$purchase->is_cancelled && $totals['pending'] > 0)
                    <a href="{{ route('admin.purchases.receive', $purchase) }}" class="btn btn-success btn-sm"><i class="bi bi-box-arrow-in-down me-1"></i> Receive Goods (GRN)</a>
                @endif
                @if(!$purchase->is_cancelled && auth()->user()->hasPermission('purchases.create'))
                    <a href="{{ route('admin.bilties.create', ['purchase_id' => $purchase->id]) }}" class="btn btn-primary btn-sm"><i class="bi bi-truck me-1"></i> Add Bilty</a>
                @endif
                @if(!$purchase->is_cancelled)
                    <a href="{{ route('admin.purchases.edit', $purchase) }}" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square"></i> Edit</a>
                @endif
                <a href="{{ route('admin.purchases.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
            </div>
        </div>
        <div class="card-body">
            @if($purchase->is_cancelled)
            <div class="alert alert-danger d-flex align-items-center mb-4 border-2 border-danger">
                <i class="bi bi-x-octagon-fill fs-2 me-3 text-danger"></i>
                <div>
                    <h6 class="fw-bold mb-1 text-danger">THIS PURCHASE BILL IS CANCELLED / VOIDED</h6>
                    <p class="mb-0 small text-dark">
                        Cancelled on <strong>{{ $purchase->cancelled_at ? \Carbon\Carbon::parse($purchase->cancelled_at)->format('d M, Y h:i A') : 'N/A' }}</strong>
                        by <strong>{{ $purchase->cancelledBy->name ?? 'Admin' }}</strong>.
                        <span class="d-block mt-1 text-muted"><strong>Reason:</strong> "{{ $purchase->cancellation_reason }}"</span>
                    </p>
                </div>
            </div>
            @endif

            <div class="row g-2 mb-4">
                <div class="col-6 col-md-3"><div class="border rounded p-2 bg-light"><div class="text-muted small">Ordered Qty</div><div class="fw-bold">{{ fmt_qty($totals['ordered']) }}</div></div></div>
                <div class="col-6 col-md-3"><div class="border rounded p-2 bg-light"><div class="text-muted small">Dispatched</div><div class="fw-bold text-primary">{{ fmt_qty($totals['dispatched']) }}</div></div></div>
                <div class="col-6 col-md-3"><div class="border rounded p-2 bg-light"><div class="text-muted small">Received</div><div class="fw-bold text-success">{{ fmt_qty($totals['received']) }}</div></div></div>
                <div class="col-6 col-md-3"><div class="border rounded p-2 bg-light"><div class="text-muted small">In Transit / Pending</div><div class="fw-bold text-danger">{{ fmt_qty($totals['in_transit']) }} / {{ fmt_qty($totals['pending']) }}</div></div></div>
            </div>

            <div class="row mb-4">
                <div class="col-md-6">
                    <table class="table table-sm">
                        <tr><th>Supplier</th><td>{{ $purchase->supplier->name ?? 'N/A' }}</td></tr>
                        <tr><th>Warehouse</th><td>{{ $purchase->warehouse->name ?? 'N/A' }}</td></tr>
                        <tr><th>Date</th><td>{{ \Carbon\Carbon::parse($purchase->purchase_date)->format('d M Y') }}</td></tr>
                        <tr><th>Dispatched At</th><td>{{ $purchase->dispatched_at ? $purchase->dispatched_at->format('d M Y h:i A') : 'Not dispatched' }}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm">
                        <tr><th>Total Cost</th><td>{{ number_format($purchase->total_cost, 2) }}</td></tr>
                        @if($purchase->discount > 0)
                        <tr><th>Discount</th><td>{{ number_format($purchase->discount, 2) }}</td></tr>
                        @endif
                        <tr><th>Paid</th><td>{{ number_format($purchase->paid_amount, 2) }}</td></tr>
                        @if($purchase->paid_amount > 0)
                        <tr><th>Paid Account</th><td><span class="badge bg-light text-dark border">{{ $purchase->account->name ?? 'Cash Account' }}</span></td></tr>
                        @endif
                        <tr><th>Due</th><td>{{ number_format($purchase->total_cost - $purchase->paid_amount, 2) }}</td></tr>
                        <tr><th>Payment Status</th><td>{!! $purchase->payment_status == 'Paid' ? '<span class="badge bg-success">Paid</span>' : ($purchase->payment_status == 'Partial' ? '<span class="badge bg-warning">Partial</span>' : ($purchase->payment_status == 'Cancelled' ? '<span class="badge bg-danger">Cancelled</span>' : '<span class="badge bg-danger">Due</span>')) !!}</td></tr>
                    </table>
                </div>
            </div>

            <h6 class="fw-bold"><i class="bi bi-box-seam me-1"></i> Items & Receiving</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr class="small text-uppercase text-muted">
                            <th>Product</th><th class="text-center">Ordered</th><th class="text-center">Received</th>
                            <th class="text-center">Pending</th><th class="text-center">Damaged</th><th class="text-center">Short</th>
                            <th class="text-end">Cost</th><th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($purchase->items as $item)
                        <tr>
                            <td>
                                {{ $item->product->name ?? 'Deleted' }}
                                @if($item->variant)
                                    <small class="badge bg-primary bg-opacity-10 text-primary border ms-1">{{ $item->variant->name }}</small>
                                @endif
                                @if(!empty($item->unit) && !empty($item->base_quantity) && $item->base_quantity != $item->unit_quantity)
                                    <small class="text-muted d-block">Entered: {{ fmt_qty($item->unit_quantity) }} {{ $item->unit }} = {{ fmt_qty($item->base_quantity) }} {{ $item->product->unit ?? 'pc' }}</small>
                                @endif
                            </td>
                            <td class="text-center">{{ fmt_qty($item->quantity) }} <small class="text-muted">{{ $item->product->unit ?? 'pc' }}</small></td>
                            <td class="text-center text-success fw-semibold">{{ fmt_qty($item->received_quantity) }}</td>
                            <td class="text-center text-danger fw-semibold">{{ fmt_qty($item->pending_quantity) }}</td>
                            <td class="text-center text-warning">{{ fmt_qty($item->damaged_quantity) }}</td>
                            <td class="text-center text-danger">{{ fmt_qty($item->short_quantity) }}</td>
                            <td class="text-end">{{ number_format($item->cost_price, 2) }}</td>
                            <td class="text-end">{{ number_format(($item->unit_quantity ?? $item->quantity) * $item->cost_price, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold"><td colspan="7" class="text-end">Total:</td><td class="text-end">{{ number_format($purchase->total_cost, 2) }}</td></tr>
                    </tfoot>
                </table>
            </div>

            <div class="row g-3 mt-2">
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-light fw-bold d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-truck me-1"></i> Bilty / Shipments</span>
                            @if(!$purchase->is_cancelled && auth()->user()->hasPermission('purchases.create'))
                                <a href="{{ route('admin.bilties.create', ['purchase_id' => $purchase->id]) }}" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:0.75rem;">+ Add</a>
                            @endif
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0 align-middle">
                                <thead class="table-light"><tr class="small text-muted"><th class="ps-3">Bilty</th><th>Transport</th><th>Dispatch</th><th class="text-end pe-3">Status</th></tr></thead>
                                <tbody>
                                    @forelse($purchase->bilties as $bilty)
                                    <tr>
                                        <td class="ps-3"><a href="{{ route('admin.bilties.show', $bilty) }}" class="font-monospace">{{ $bilty->bilty_number }}</a></td>
                                        <td class="small">{{ $bilty->transport_company ?: '-' }}</td>
                                        <td class="small">{{ $bilty->dispatch_date ? $bilty->dispatch_date->format('d M Y') : '-' }}</td>
                                        <td class="text-end pe-3"><span class="badge bg-{{ $bilty->status_color }}">{{ $bilty->status_label }}</span></td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="4" class="text-center text-muted py-3">Koi bilty link nahi hui.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-light fw-bold d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-box-arrow-in-down me-1"></i> Receiving History (GRN)</span>
                            <a href="{{ route('admin.grn.index') }}" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:0.75rem;">All GRNs</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0 align-middle">
                                <thead class="table-light"><tr class="small text-muted"><th class="ps-3">GRN</th><th>Date</th><th class="text-end">Received</th><th class="text-end pe-3">Damaged/Short</th></tr></thead>
                                <tbody>
                                    @forelse($purchase->receipts->sortByDesc('receipt_date') as $receipt)
                                    <tr>
                                        <td class="ps-3"><a href="{{ route('admin.grn.show', $receipt) }}" class="font-monospace">{{ $receipt->grn_number }}</a></td>
                                        <td class="small">{{ $receipt->receipt_date ? $receipt->receipt_date->format('d M Y') : '-' }}</td>
                                        <td class="text-end text-success">{{ fmt_qty($receipt->total_received) }}</td>
                                        <td class="text-end pe-3 small text-warning">{{ fmt_qty($receipt->total_damaged) }} / <span class="text-danger">{{ fmt_qty($receipt->total_short) }}</span></td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="4" class="text-center text-muted py-3">Abhi koi goods receive nahi hui.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            @if($purchase->status === 'in_transit' || $purchase->status === 'awaiting_dispatch')
            <div class="alert alert-primary py-2 small mt-3 mb-0">
                <i class="bi bi-info-circle me-1"></i>
                Ye goods abhi physical stock me nahi hain. Stock sirf GRN save karne par add hoga.
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
