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
                        <tr><th>Product Type</th>
                            <td>
                                @if($product->isSet())
                                    <span class="badge bg-info text-dark">Set / Bundle</span>
                                @elseif($product->isVolume())
                                    <span class="badge bg-primary">Volume-Based</span>
                                @else
                                    <span class="badge bg-secondary">Normal</span>
                                @endif
                            </td>
                        </tr>
                        <tr><th>Barcode</th><td><code>{{ $product->barcode }}</code></td></tr>
                        <tr><th>Category</th><td>{{ $product->category->name ?? '-' }}</td></tr>
                        <tr><th>Brand</th><td>{{ $product->brand->name ?? '-' }}</td></tr>
                        <tr><th>Size / Color</th><td>{{ $product->size ?? '-' }} / {{ $product->color ?? '-' }}</td></tr>
                        <tr><th>Fabric</th><td>{{ $product->fabric ?? '-' }}</td></tr>
                        <tr><th>Base Unit</th><td><span class="badge bg-secondary">{{ $product->unit ?? 'pc' }}</span></td></tr>
                        @if($product->isSet())
                        <tr><th>Pieces per Set</th><td><strong>1 {{ $product->sub_unit ?: 'Set' }}</strong> = {{ fmt_qty($product->conversion_factor) }} {{ $product->unit ?? 'pc' }}</td></tr>
                        @elseif($product->hasSubUnit())
                        <tr><th>Packaging (Sub-Unit)</th><td><strong>1 {{ $product->sub_unit }}</strong> = {{ fmt_qty($product->conversion_factor) }} {{ $product->unit ?? 'pc' }}</td></tr>
                        <tr><th>Sub-Unit Rate (Set/Carton)</th><td>Rs. {{ number_format($product->sub_unit_price, 2) }} <small class="text-muted">(Cost: Rs. {{ number_format($product->sub_unit_purchase_price, 2) }})</small></td></tr>
                        @endif
                        <tr><th>Purchase Price</th><td>Rs. {{ number_format($product->lastPurchaseCostPerUnit(), 2) }} / {{ $product->unit ?? 'pc' }}</td></tr>
                        <tr><th>Selling Price</th><td>Rs. {{ number_format($product->selling_price, 2) }} / {{ $product->unit ?? 'pc' }}</td></tr>
                        <tr><th>Discount</th><td>Rs. {{ number_format($product->discount, 2) }}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm">
                        <tr><th>Current Stock</th>
                            <td>
                                @if($product->quantity <= $product->min_stock_alert)
                                    <span class="badge bg-danger fs-6">{{ fmt_qty($product->quantity) }} {{ $product->unit ?? 'pc' }}</span>
                                @else
                                    <span class="badge bg-success fs-6">{{ fmt_qty($product->quantity) }} {{ $product->unit ?? 'pc' }}</span>
                                @endif
                                @if($product->isSet() && $product->conversion_factor > 1)
                                    <div class="mt-1 small text-muted"><strong>Sets + Loose:</strong> {{ $product->stockDisplay() }}</div>
                                @elseif($product->hasSubUnit())
                                    <div class="mt-1 small text-muted"><strong>Stock Breakdown:</strong> {{ $product->stock_summary }}</div>
                                @endif
                            </td>
                        </tr>
                        <tr><th>Min Stock Alert</th><td>{{ fmt_qty($product->min_stock_alert) }}</td></tr>
                        <tr><th>Stock Value</th><td>{{ number_format($product->quantity * $product->lastPurchaseCostPerUnit(), 2) }}</td></tr>
                        <tr><th>Description</th><td>{{ $product->description ?? '-' }}</td></tr>
                    </table>
                </div>
            </div>

            @if($product->isVolume())
            <h6 class="mt-4"><i class="bi bi-collection me-1"></i> Volume-wise Stock</h6>
            <table class="table table-sm table-hover">
                <thead><tr><th>Volume</th><th>SKU / Barcode</th><th class="text-end">Purchase</th><th class="text-end">Selling</th><th class="text-end">Available Stock</th></tr></thead>
                <tbody>
                    @foreach($product->variants as $variant)
                    <tr>
                        <td class="fw-semibold">{{ $variant->name }}</td>
                        <td>{{ $variant->sku ?: $variant->barcode ?: '-' }}</td>
                        <td class="text-end">Rs. {{ number_format($variant->lastPurchaseCostPerUnit(), 2) }}</td>
                        <td class="text-end">Rs. {{ number_format($variant->selling_price, 2) }}</td>
                        <td class="text-end">
                            <span class="badge {{ $variant->quantity <= $variant->min_stock_alert ? 'bg-danger' : 'bg-success' }}">
                                {{ fmt_qty($variant->quantity) }} {{ $product->unit ?? 'pc' }}
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif

            @if($product->warehouseStock->count() > 0)
            <h6 class="mt-4">Warehouse Stock Breakdown</h6>
            <table class="table table-sm table-hover">
                <thead><tr><th>Warehouse</th><th>Quantity</th></tr></thead>
                <tbody>
                    @foreach($product->warehouseStock as $ws)
                    <tr>
                        <td>{{ $ws->warehouse->name ?? 'N/A' }}</td>
                        <td>{{ fmt_qty($ws->quantity) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif

            @if($product->stockAdjustments->count() > 0)
            <h6 class="mt-4">Stock History</h6>
            <table class="table table-sm table-hover">
                <thead><tr><th>Date</th><th>Type</th><th>Volume</th><th>Reference</th><th>Previous</th><th>Change</th><th>New</th><th>Unit</th><th>Warehouse</th><th>Reason</th></tr></thead>
                <tbody>
                    @foreach($product->stockAdjustments as $adj)
                    <tr>
                        <td>{{ $adj->created_at->format('d M Y h:i A') }}</td>
                        <td><span class="badge bg-{{ in_array($adj->type, ['Sale','Sale Return','Purchase Return']) ? 'danger' : (in_array($adj->type, ['Purchase','Initial Stock']) ? 'success' : 'info') }}">{{ $adj->type }}</span></td>
                        <td>{{ $adj->variant->name ?? '-' }}</td>
                        <td>{{ $adj->reference_number ?? '-' }}</td>
                        <td>{{ $adj->previous_stock !== null ? fmt_qty($adj->previous_stock) : '-' }}</td>
                        <td>
                            <span class="text-{{ $adj->quantity_change > 0 ? 'success' : 'danger' }}">
                                {{ $adj->quantity_change > 0 ? '+' : '' }}{{ fmt_qty($adj->quantity_change) }}
                            </span>
                        </td>
                        <td>{{ $adj->new_stock !== null ? fmt_qty($adj->new_stock) : '-' }}</td>
                        <td>{{ $adj->unit ?: ($product->unit ?? 'pc') }}</td>
                        <td>{{ $adj->warehouse->name ?? 'N/A' }}</td>
                        <td class="small">{{ $adj->reason ?? '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>
    </div>
</div>
@endsection
