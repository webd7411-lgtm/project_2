@extends('admin.layouts.app')

@section('title', 'Invoice '.$sale->invoice_number)

@section('content')
<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Sale: {{ $sale->invoice_number }} @if($sale->is_cancelled) <span class="badge bg-danger ms-2">CANCELLED</span> @endif</h5>
            <div class="d-flex gap-2">
                @if(!$sale->is_cancelled)
                    <a href="{{ route('admin.sales.edit', $sale) }}" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square"></i> Edit Sale</a>
                @endif
                <a href="{{ route('admin.sales.invoice', $sale) }}" data-print-inline="true" class="btn btn-secondary btn-sm"><i class="bi bi-printer"></i> Print</a>
                <a href="{{ route('admin.sales.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
            </div>
        </div>
        <div class="card-body">
            @if($sale->is_cancelled)
            <div class="alert alert-danger d-flex align-items-center mb-4 border-2 border-danger">
                <i class="bi bi-x-octagon-fill fs-2 me-3 text-danger"></i>
                <div>
                    <h6 class="fw-bold mb-1 text-danger">THIS SALE INVOICE IS CANCELLED / VOIDED</h6>
                    <p class="mb-0 small text-dark">
                        Cancelled on <strong>{{ $sale->cancelled_at ? \Carbon\Carbon::parse($sale->cancelled_at)->format('d M, Y h:i A') : 'N/A' }}</strong> 
                        by <strong>{{ $sale->cancelledBy->name ?? 'Admin' }}</strong>.
                        <span class="d-block mt-1 text-muted"><strong>Reason:</strong> "{{ $sale->cancellation_reason }}"</span>
                    </p>
                </div>
            </div>
            @endif
            <div class="row mb-4">
                <div class="col-md-6">
                    <table class="table table-sm">
                        <tr><th>Customer</th><td>{{ $sale->customer->name ?? 'Walk-in' }}</td></tr>
                        <tr><th>Warehouse</th><td>{{ $sale->warehouse->name ?? 'N/A' }}</td></tr>
                        <tr><th>Date</th><td>{{ $sale->sale_date }}</td></tr>
                        <tr><th>Payment Method</th><td>{{ $sale->payment_method }}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm">
                        <tr><th>Subtotal</th><td>{{ number_format($sale->subtotal, 2) }}</td></tr>
                        <tr><th>Discount</th><td>{{ number_format($sale->discount, 2) }}</td></tr>
                        <tr><th>Total</th><td>{{ number_format($sale->total, 2) }}</td></tr>
                        <tr><th>Paid</th><td>{{ number_format($sale->paid_amount, 2) }}</td></tr>
                        <tr><th>Due</th><td>{{ number_format($sale->total - $sale->paid_amount, 2) }}</td></tr>
                        <tr><th>Status</th><td>{!! $sale->payment_status == 'Paid' ? '<span class="badge bg-success">Paid</span>' : ($sale->payment_status == 'Partial' ? '<span class="badge bg-warning">Partial</span>' : '<span class="badge bg-danger">Due</span>') !!}</td></tr>
                    </table>
                </div>
            </div>
            <h6>Items Sold</h6>
            <table class="table table-hover">
                <thead><tr><th>Product</th><th>Price</th><th>Qty</th><th>Disc</th><th>Total</th></tr></thead>
                <tbody>
                    @foreach($sale->items as $item)
                    <tr>
                        <td>
                            {{ $item->product->name ?? 'Deleted' }}
                            @if($item->variant)
                                <small class="badge bg-primary bg-opacity-10 text-primary border ms-1">{{ $item->variant->name }}</small>
                            @endif
                            @if(!empty($item->unit) && !empty($item->base_quantity) && $item->base_quantity != $item->unit_quantity)
                                <small class="text-muted d-block">Deducted: {{ fmt_qty($item->base_quantity) }} {{ $item->product->unit ?? 'pc' }}</small>
                            @endif
                        </td>
                        <td>{{ number_format($item->price, 2) }}</td>
                        <td>{{ fmt_qty($item->unit_quantity ?? $item->quantity) }} {{ $item->unit ?? ($item->product->unit ?? 'pc') }}</td>
                        <td>{{ number_format($item->discount, 2) }}</td>
                        <td>{{ number_format($item->total, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="fw-bold"><td colspan="4" class="text-end">Total:</td><td>{{ number_format($sale->total, 2) }}</td></tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
