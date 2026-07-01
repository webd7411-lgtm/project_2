@extends('admin.layouts.app')

@section('title', 'Invoice '.$sale->invoice_number)

@section('content')
<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Sale: {{ $sale->invoice_number }}</h5>
            <div>
                <a href="{{ route('admin.sales.invoice', $sale) }}" target="_blank" class="btn btn-secondary btn-sm"><i class="bi bi-printer"></i> Print</a>
                <a href="{{ route('admin.sales.index') }}" class="btn btn-secondary btn-sm">Back</a>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-4">
                <div class="col-md-6">
                    <table class="table table-sm">
                        <tr><th>Customer</th><td>{{ $sale->customer->name ?? 'Walk-in' }}</td></tr>
                        <tr><th>Date</th><td>{{ $sale->sale_date }}</td></tr>
                        <tr><th>Payment Method</th><td>{{ $sale->payment_method }}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm">
                        <tr><th>Subtotal</th><td>${{ number_format($sale->subtotal, 2) }}</td></tr>
                        <tr><th>Discount</th><td>${{ number_format($sale->discount, 2) }}</td></tr>
                        <tr><th>Total</th><td>${{ number_format($sale->total, 2) }}</td></tr>
                        <tr><th>Paid</th><td>${{ number_format($sale->paid_amount, 2) }}</td></tr>
                        <tr><th>Due</th><td>${{ number_format($sale->total - $sale->paid_amount, 2) }}</td></tr>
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
                        <td>{{ $item->product->name ?? 'Deleted' }}</td>
                        <td>${{ number_format($item->price, 2) }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>${{ number_format($item->discount, 2) }}</td>
                        <td>${{ number_format($item->total, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="fw-bold"><td colspan="4" class="text-end">Total:</td><td>${{ number_format($sale->total, 2) }}</td></tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
