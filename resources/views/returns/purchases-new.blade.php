@extends('admin.layouts.app')

@section('title', 'New Purchase Return (Without Bill)')

@section('content')
<div class="container-fluid">
    @include('returns.partials.nav', ['side' => 'purchases'])
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-arrow-return-right me-2 text-warning"></i> New Purchase Return — Bill ke bina</h5>
            <a href="{{ route('admin.returns.purchases') }}" class="btn btn-outline-secondary btn-sm">Back to History</a>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.returns.purchases.new.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Supplier (optional)</label>
                        <select name="supplier_id" class="form-select">
                            <option value="">No supplier selected</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}">{{ $s->name }} @if($s->phone)({{ $s->phone }})@endif</option>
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
                        <label class="form-label">Return Date</label>
                        <input type="date" name="return_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Settlement</label>
                        <select name="settlement" class="form-select" required>
                            <option value="cash">Cash / Bank refund received</option>
                            <option value="due">Adjust in supplier dues</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Receiving Account (Khatay)</label>
                        <select name="account_id" class="form-select">
                            <option value="">Auto select cash account</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->name }} (Rs. {{ number_format($acc->current_balance, 2) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Reason</label>
                        <input type="text" name="reason" class="form-control" placeholder="Damaged / wrong supply / etc.">
                    </div>
                </div>

                <hr class="my-4">
                <h6 class="mb-3">Returned Items (stock will be deducted)</h6>
                @include('returns.partials.item-table', ['rowPrefix' => 'items', 'products' => $products, 'priceLabel' => 'Cost Rate'])

                <button type="submit" class="btn btn-warning"><i class="bi bi-check-circle me-1"></i> Save Purchase Return</button>
            </form>
        </div>
    </div>
</div>
@endsection
