@extends('admin.layouts.app')

@section('title', $brand->name)

@section('content')
<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">{{ $brand->name }}</h5>
            <div>
                <a href="{{ route('admin.brands.edit', $brand) }}" class="btn btn-warning btn-sm"><i class="bi bi-pencil"></i> Edit</a>
                <a href="{{ route('admin.brands.index') }}" class="btn btn-secondary btn-sm">Back</a>
            </div>
        </div>
        <div class="card-body">
            <p><strong>Created:</strong> {{ $brand->created_at->format('d M Y h:i A') }}</p>
            <p><strong>Total Products:</strong> {{ $brand->products->count() }}</p>

            <h6 class="mt-4">Products under this Brand</h6>
            <table class="table table-hover">
                <thead><tr><th>Name</th><th>Price</th><th>Stock</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse($brand->products as $product)
                    <tr>
                        <td>{{ $product->name }}</td>
                        <td>{{ number_format($product->selling_price, 2) }}</td>
                        <td>{{ fmt_qty($product->quantity) }}</td>
                        <td><a href="{{ route('admin.products.show', $product) }}" class="btn btn-sm btn-info">View</a></td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="text-center text-muted">No products for this brand</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
