@extends('admin.layouts.app')

@section('title', $product->name)

@section('content')
<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">{{ $product->name }}</h5>
            <div>
                <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-warning btn-sm"><i class="bi bi-pencil"></i></a>
                <a href="{{ route('admin.products.index') }}" class="btn btn-secondary btn-sm">Back</a>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <table class="table table-sm">
                        <tr><th>Barcode</th><td><code>{{ $product->barcode }}</code></td></tr>
                        <tr><th>Category</th><td>{{ $product->category->name ?? '-' }}</td></tr>
                        <tr><th>Brand</th><td>{{ $product->brand->name ?? '-' }}</td></tr>
                        <tr><th>Size / Color</th><td>{{ $product->size ?? '-' }} / {{ $product->color ?? '-' }}</td></tr>
                        <tr><th>Fabric</th><td>{{ $product->fabric ?? '-' }}</td></tr>
                        <tr><th>Purchase Price</th><td>${{ number_format($product->purchase_price, 2) }}</td></tr>
                        <tr><th>Selling Price</th><td>${{ number_format($product->selling_price, 2) }}</td></tr>
                        <tr><th>Discount</th><td>${{ number_format($product->discount, 2) }}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm">
                        <tr><th>Current Stock</th>
                            <td>
                                @if($product->quantity <= $product->min_stock_alert)
                                    <span class="badge bg-danger fs-6">{{ $product->quantity }}</span>
                                @else
                                    <span class="badge bg-success fs-6">{{ $product->quantity }}</span>
                                @endif
                            </td>
                        </tr>
                        <tr><th>Min Stock Alert</th><td>{{ $product->min_stock_alert }}</td></tr>
                        <tr><th>Stock Value</th><td>${{ number_format($product->quantity * $product->purchase_price, 2) }}</td></tr>
                        <tr><th>Description</th><td>{{ $product->description ?? '-' }}</td></tr>
                    </table>
                </div>
            </div>

            @if($product->stockAdjustments->count() > 0)
            <h6 class="mt-4">Stock History</h6>
            <table class="table table-sm table-hover">
                <thead><tr><th>Date</th><th>Type</th><th>Change</th><th>Reason</th></tr></thead>
                <tbody>
                    @foreach($product->stockAdjustments as $adj)
                    <tr>
                        <td>{{ $adj->created_at->format('d M Y h:i A') }}</td>
                        <td><span class="badge bg-{{ $adj->type == 'Sale' ? 'danger' : ($adj->type == 'Purchase' ? 'success' : 'info') }}">{{ $adj->type }}</span></td>
                        <td>
                            <span class="text-{{ $adj->quantity_change > 0 ? 'success' : 'danger' }}">
                                {{ $adj->quantity_change > 0 ? '+' : '' }}{{ $adj->quantity_change }}
                            </span>
                        </td>
                        <td>{{ $adj->reason ?? '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>
    </div>
</div>
@endsection
