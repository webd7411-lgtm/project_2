@extends('admin.layouts.app')

@section('title', 'Purchase '.$purchase->purchase_number)

@section('content')
<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Purchase: {{ $purchase->purchase_number }} @if($purchase->is_cancelled) <span class="badge bg-danger ms-2">CANCELLED</span> @endif</h5>
            <div class="d-flex gap-2">
                @if(!$purchase->is_cancelled)
                    <a href="{{ route('admin.purchases.edit', $purchase) }}" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square"></i> Edit Purchase</a>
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
            <div class="row mb-4">
                <div class="col-md-6">
                    <table class="table table-sm">
                        <tr><th>Supplier</th><td>{{ $purchase->supplier->name ?? 'N/A' }}</td></tr>
                        <tr><th>Warehouse</th><td>{{ $purchase->warehouse->name ?? 'N/A' }}</td></tr>
                        <tr><th>Date</th><td>{{ $purchase->purchase_date }}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm">
                        <tr><th>Total Cost</th><td>{{ number_format($purchase->total_cost, 2) }}</td></tr>
                        <tr><th>Paid</th><td>{{ number_format($purchase->paid_amount, 2) }}</td></tr>
                        @if($purchase->paid_amount > 0)
                        <tr><th>Paid Account</th><td><span class="badge bg-light text-dark border">{{ $purchase->account->name ?? 'Cash Account' }}</span></td></tr>
                        @endif
                        <tr><th>Due</th><td>{{ number_format($purchase->total_cost - $purchase->paid_amount, 2) }}</td></tr>
                        <tr><th>Status</th><td>{!! $purchase->payment_status == 'Paid' ? '<span class="badge bg-success">Paid</span>' : ($purchase->payment_status == 'Partial' ? '<span class="badge bg-warning">Partial</span>' : '<span class="badge bg-danger">Due</span>') !!}</td></tr>
                    </table>
                </div>
            </div>
            <h6>Items</h6>
            <table class="table table-hover">
                <thead><tr><th>Product</th><th>Qty</th><th>Cost Price</th><th>Total</th></tr></thead>
                <tbody>
                    @foreach($purchase->items as $item)
                    <tr>
                        <td>
                            {{ $item->product->name ?? 'Deleted' }}
                            @if(!empty($item->unit) && !empty($item->base_quantity) && $item->base_quantity != $item->unit_quantity)
                                <small class="text-muted d-block">Stock added: {{ $item->base_quantity + 0 }} {{ $item->product->unit ?? 'pc' }}</small>
                            @endif
                        </td>
                        <td>{{ ($item->unit_quantity ?? $item->quantity) + 0 }} {{ $item->unit ?? ($item->product->unit ?? 'pc') }}</td>
                        <td>{{ number_format($item->cost_price, 2) }}</td>
                        <td>{{ number_format(($item->unit_quantity ?? $item->quantity) * $item->cost_price, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="fw-bold"><td colspan="3" class="text-end">Total:</td><td>{{ number_format($purchase->total_cost, 2) }}</td></tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
