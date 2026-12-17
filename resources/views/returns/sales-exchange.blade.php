@extends('admin.layouts.app')

@section('title', 'Sale Exchange')

@section('content')
<div class="container-fluid">
    @include('returns.partials.nav', ['side' => 'sales'])
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-arrow-left-right me-2 text-info"></i> Sale Exchange</h5>
            <a href="{{ route('admin.returns.sales') }}" class="btn btn-outline-secondary btn-sm">Back to History</a>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.returns.sales.exchange.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Against Sale Bill (optional)</label>
                        <select name="sale_id" class="form-select" id="exchangeSale">
                            <option value="">Without bill</option>
                            @foreach($sales as $s)
                                <option value="{{ $s->id }}" data-customer="{{ $s->customer_id }}" data-warehouse="{{ $s->warehouse_id }}">{{ $s->invoice_number }} — {{ $s->customer->name ?? 'Walk-in' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Customer (if no bill)</label>
                        <select name="customer_id" class="form-select">
                            <option value="">Walk-in customer</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Warehouse</label>
                        <select name="warehouse_id" class="form-select">
                            <option value="">Default shop warehouse</option>
                            @foreach($warehouses as $w)
                                <option value="{{ $w->id }}">{{ $w->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Exchange Date</label>
                        <input type="date" name="exchange_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Settlement of difference</label>
                        <select name="settlement" class="form-select" required>
                            <option value="cash">Cash / Account</option>
                            <option value="due">Adjust in customer dues</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Account</label>
                        <select name="account_id" class="form-select">
                            <option value="">Auto select cash account</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Reason</label>
                        <input type="text" name="reason" class="form-control" placeholder="Exchange reason">
                    </div>
                </div>

                <hr class="my-4">
                <h6 class="mb-3 text-danger">1. Items returned by customer <small class="text-muted">(stock add)</small></h6>
                @include('returns.partials.item-table', ['rowPrefix' => 'return_items', 'products' => $products, 'priceLabel' => 'Rate'])

                <h6 class="mb-3 mt-4 text-success">2. Replacement items given <small class="text-muted">(stock deduct)</small></h6>
                @include('returns.partials.item-table', ['rowPrefix' => 'given_items', 'products' => $products, 'priceLabel' => 'Rate'])

                <div class="alert alert-light border mt-3 mb-3">
                    <strong>Difference:</strong> Rs. <span id="exchangeDifference">0.00</span>
                    <small class="d-block text-muted">Positive = customer pays / dues increase. Negative = refund to customer.</small>
                </div>

                <button type="submit" class="btn btn-info"><i class="bi bi-arrow-left-right me-1"></i> Complete Exchange</button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    function number(id) { return parseFloat(document.getElementById(id)?.textContent) || 0; }
    function refresh() {
        var el = document.getElementById('exchangeDifference');
        if (el) el.textContent = window.fmtNum(number('given_itemsTotal') - number('return_itemsTotal'));
    }
    document.addEventListener('DOMContentLoaded', refresh);
    document.addEventListener('itemsTotal:return_items', refresh);
    document.addEventListener('itemsTotal:given_items', refresh);
    refresh();
})();
</script>
@endpush
