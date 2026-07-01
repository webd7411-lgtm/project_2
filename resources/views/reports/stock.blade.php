@extends('admin.layouts.app')

@section('title', 'Stock Report')

@section('content')
<div class="container-fluid">
    <div class="row g-2 mb-3">
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body"><h5>{{ $totalProducts }}</h5><small>Total Products</small></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body"><h5>{{ $totalStock }}</h5><small>Total Stock (Qty)</small></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body"><h5>${{ number_format($totalValue, 2) }}</h5><small>Stock Value</small></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body"><h5>{{ $lowStockItems->count() }}</h5><small>Low Stock Items</small></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <table class="table table-hover datatable">
                <thead><tr><th>Product</th><th>Barcode</th><th>Category</th><th>Stock</th><th>Min Alert</th><th>Value</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach($products as $product)
                    <tr class="{{ $product->quantity <= $product->min_stock_alert ? 'table-danger' : '' }}">
                        <td>{{ $product->name }}</td>
                        <td><code>{{ $product->barcode }}</code></td>
                        <td>{{ $product->category->name ?? '-' }}</td>
                        <td>{{ $product->quantity }}</td>
                        <td>{{ $product->min_stock_alert }}</td>
                        <td>${{ number_format($product->quantity * $product->purchase_price, 2) }}</td>
                        <td>
                            @if($product->quantity <= 0)
                                <span class="badge bg-dark">Out of Stock</span>
                            @elseif($product->quantity <= $product->min_stock_alert)
                                <span class="badge bg-danger">Low Stock</span>
                            @else
                                <span class="badge bg-success">In Stock</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>$(document).ready(function() { $('.datatable').DataTable(); });</script>
@endpush
