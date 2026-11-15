@extends('admin.layouts.app')

@section('title', 'Barcode Generator')

@push('styles')
<style>
.barcode-label { border: 1px dashed #ccc; padding: 15px; text-align: center; display: inline-block; margin: 10px; background: #fff; }
.barcode-label .product-name { font-size: 11px; margin-bottom: 5px; }
.barcode-label .price { font-size: 14px; font-weight: bold; color: #8B4513; }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Generate Barcodes</h5>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
            </a>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2">
                <div class="col-md-4">
                    <select name="product_id" class="form-select">
                        <option value="">Select Product</option>
                        @foreach($products as $p)
                        <option value="{{ $p->id }}" {{ request('product_id') == $p->id ? 'selected' : '' }}>{{ $p->name }} ({{ $p->barcode }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="number" name="copies" class="form-control" value="{{ request('copies', 1) }}" min="1" max="50" placeholder="Copies">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">Generate</button>
                    @if(request('product_id'))
                    <button type="button" class="btn btn-success" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @if(request('product_id'))
        @php $product = $products->find(request('product_id')); @endphp
        @if($product)
        <div class="card">
            <div class="card-body text-center" id="barcodeArea">
                @for($i = 0; $i < (int)request('copies', 1); $i++)
                <div class="barcode-label">
                    <div class="product-name">{{ $product->name }}</div>
                    <div>{!! DNS1D::getBarcodeHTML($product->barcode, 'C128', 2, 50) !!}</div>
                    <div class="price">{{ number_format($product->selling_price, 2) }}</div>
                    <div style="font-size:10px;color:#666;">{{ $product->barcode }}</div>
                </div>
                @endfor
            </div>
        </div>
        @endif
    @else
    <div class="card">
        <div class="card-body">
            <div class="row">
                @foreach($products as $p)
                <div class="col-md-3 col-6 text-center mb-3">
                    <div class="barcode-label">
                        <div class="product-name">{{ $p->name }}</div>
                        <div>{!! DNS1D::getBarcodeHTML($p->barcode, 'C128', 1.5, 35) !!}</div>
                        <div class="price">{{ number_format($p->selling_price, 2) }}</div>
                        <div style="font-size:9px;color:#666;">{{ $p->barcode }}</div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
