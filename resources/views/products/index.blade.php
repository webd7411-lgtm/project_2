@extends('admin.layouts.app')

@section('title', 'Products')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold">Products</h4>
        @if(auth()->user()->hasPermission('products.create'))
        <a href="{{ route('admin.products.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add Product</a>
        @endif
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
                        <td><span class="fw-semibold text-dark">{{ $product->name }}</span></td>
                        <td>{{ $product->category->name ?? '-' }}</td>
                        <td>{{ $product->brand->name ?? '-' }}</td>
                        <td>
                            <div>{{ number_format($product->selling_price, 2) }} <small class="text-muted">/ {{ $product->unit ?? 'pc' }}</small></div>
                            @if($product->hasSubUnit() && $product->sub_unit_price)
                                <small class="text-primary fw-semibold">{{ number_format($product->sub_unit_price, 2) }} / {{ $product->sub_unit }}</small>
                            @endif
                        </td>
                        <td>
                            @if($product->quantity <= $product->min_stock_alert)
                                <span class="badge bg-danger">{{ $product->quantity + 0 }} {{ $product->unit ?? 'pc' }}</span>
                            @else
                                <span class="badge bg-success">{{ $product->quantity + 0 }} {{ $product->unit ?? 'pc' }}</span>
                            @endif
                            @if($product->hasSubUnit())
                                <br><small class="text-muted">({{ floor($product->quantity / $product->conversion_factor) }} {{ $product->sub_unit }})</small>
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
                            @if(auth()->user()->hasPermission('products.edit'))
                            <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-warning" title="Edit"><i class="bi bi-pencil"></i></a>
                            @endif
                            @if(auth()->user()->hasPermission('barcode.generate'))
                            <a href="{{ route('admin.barcode.generate') }}?product_id={{ $product->id }}" class="btn btn-sm btn-info" title="Barcode"><i class="bi bi-upc-scan"></i></a>
                            @endif
                            @if(auth()->user()->hasPermission('products.delete'))
                            <form action="{{ route('admin.products.destroy', $product) }}" method="POST" class="d-inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')"><i class="bi bi-trash"></i></button>
                            </form>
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
