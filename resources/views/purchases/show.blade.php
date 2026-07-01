@extends('admin.layouts.app')

@section('title', 'Purchase '.$purchase->purchase_number)

@section('content')
<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Purchase: {{ $purchase->purchase_number }}</h5>
            <a href="{{ route('admin.purchases.index') }}" class="btn btn-secondary btn-sm">Back</a>
        </div>
        <div class="card-body">
            <div class="row mb-4">
                <div class="col-md-6">
                    <table class="table table-sm">
                        <tr><th>Supplier</th><td>{{ $purchase->supplier->name ?? 'N/A' }}</td></tr>
                        <tr><th>Date</th><td>{{ $purchase->purchase_date }}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm">
                        <tr><th>Total Cost</th><td>${{ number_format($purchase->total_cost, 2) }}</td></tr>
                        <tr><th>Paid</th><td>${{ number_format($purchase->paid_amount, 2) }}</td></tr>
                        <tr><th>Due</th><td>${{ number_format($purchase->total_cost - $purchase->paid_amount, 2) }}</td></tr>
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
                        <td>{{ $item->product->name ?? 'Deleted' }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>${{ number_format($item->cost_price, 2) }}</td>
                        <td>${{ number_format($item->quantity * $item->cost_price, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="fw-bold"><td colspan="3" class="text-end">Total:</td><td>${{ number_format($purchase->total_cost, 2) }}</td></tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
