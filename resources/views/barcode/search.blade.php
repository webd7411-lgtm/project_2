@extends('admin.layouts.app')

@section('title', 'Barcode Search')

@section('content')
<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Search Product by Barcode</h5>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
            </a>
        </div>
        <div class="card-body">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="input-group mb-3">
                        <input type="text" id="barcodeInput" class="form-control form-control-lg" placeholder="Scan or type barcode..." autofocus>
                        <button class="btn btn-primary" onclick="searchBarcode()"><i class="bi bi-search"></i> Search</button>
                    </div>
                    <div id="barcodeResult"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header"><h5 class="mb-0">All Products Barcodes</h5></div>
        <div class="card-body">
            <table class="table table-hover datatable">
                <thead><tr><th>Barcode</th><th>Product</th><th>Price</th><th>Stock</th></tr></thead>
                <tbody>
                    @foreach(\App\Models\Product::all() as $p)
                    <tr>
                        <td><code>{{ $p->barcode }}</code></td>
                        <td>{{ $p->name }}</td>
                        <td>{{ number_format($p->selling_price, 2) }}</td>
                        <td>{{ fmt_qty($p->quantity) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    var input = document.getElementById('barcodeInput');
    var result = document.getElementById('barcodeResult');

    if (input) {
        input.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') searchBarcode();
        });
    }

    window.searchBarcode = function() {
        var barcode = input.value.trim();
        if (!barcode) return;
        fetch('{{ route("admin.barcode.search.product") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ barcode: barcode })
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.found) {
                var p = res.product;
                var cat = p.category ? p.category.name : '-';
                var brand = p.brand ? p.brand.name : '-';
                result.innerHTML = '<div class="alert alert-success">' +
                    '<h5><i class="bi bi-check-circle"></i> Product Found</h5>' +
                    '<table class="table table-sm mb-0">' +
                    '<tr><th>Name:</th><td>' + p.name + '</td></tr>' +
                    '<tr><th>Barcode:</th><td><code>' + p.barcode + '</code></td></tr>' +
                    '<tr><th>Category:</th><td>' + cat + '</td></tr>' +
                    '<tr><th>Brand:</th><td>' + brand + '</td></tr>' +
                    '<tr><th>Selling Price:</th><td><strong>' + window.fmtNum(p.selling_price) + '</strong></td></tr>' +
                    '<tr><th>Stock:</th><td>' + p.quantity + '</td></tr>' +
                    '</table></div>';
            } else {
                result.innerHTML = '<div class="alert alert-danger"><i class="bi bi-x-circle"></i> ' + res.message + '</div>';
            }
        })
        .catch(function() {
            result.innerHTML = '<div class="alert alert-danger">Error searching barcode</div>';
        });
    };
})();
</script>
@endpush
