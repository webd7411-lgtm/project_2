@extends('admin.layouts.app')

@section('title', 'Products')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold">Products</h4>
        <a href="{{ route('admin.products.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add Product</a>
    </div>
    <div class="card">
        <div class="card-body">
            <table class="table table-hover datatable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Barcode</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Brand</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($products as $product)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><code>{{ $product->barcode }}</code></td>
                        <td><a href="{{ route('admin.products.show', $product) }}">{{ $product->name }}</a></td>
                        <td>{{ $product->category->name ?? '-' }}</td>
                        <td>{{ $product->brand->name ?? '-' }}</td>
                        <td>${{ number_format($product->selling_price, 2) }}</td>
                        <td>
                            @if($product->quantity <= $product->min_stock_alert)
                                <span class="badge bg-danger">{{ $product->quantity }}</span>
                            @else
                                <span class="badge bg-success">{{ $product->quantity }}</span>
                            @endif
                        </td>
                        <td>
                            @if($product->quantity <= 0)
                                <span class="badge bg-dark">Out of Stock</span>
                            @elseif($product->quantity <= $product->min_stock_alert)
                                <span class="badge bg-warning">Low Stock</span>
                            @else
                                <span class="badge bg-success">Available</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                            <a href="{{ route('admin.barcode.generate') }}?product_id={{ $product->id }}" class="btn btn-sm btn-info"><i class="bi bi-upc-scan"></i></a>
                            <form action="{{ route('admin.products.destroy', $product) }}" method="POST" class="d-inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')"><i class="bi bi-trash"></i></button>
                            </form>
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
