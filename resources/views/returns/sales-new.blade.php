@extends('admin.layouts.app')

@section('title', 'New Sale Return (Without Bill)')

@section('content')
<div class="container-fluid">
    @include('returns.partials.nav', ['side' => 'sales'])
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-arrow-return-left me-2 text-warning"></i> New Sale Return — Bill ke bina</h5>
            <a href="{{ route('admin.returns.sales') }}" class="btn btn-outline-secondary btn-sm">Back to History</a>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.returns.sales.new.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Customer (optional)</label>
                        <select name="customer_id" class="form-select">
                            <option value="">Walk-in customer</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}">{{ $c->name }} @if($c->phone)({{ $c->phone }})@endif</option>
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
                            <option value="cash">Cash / Account refund</option>
                            <option value="due">Adjust in customer dues</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Refund Account (Khatay)</label>
                        <select name="account_id" class="form-select">
                            <option value="">Auto select cash account</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->name }} (Rs. {{ number_format($acc->current_balance, 2) }})</option>
                            @endforeach
                        </select>
                        <small class="text-muted" style="font-size: 11px;">Cash settlement me refund is account se diya jayega.</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Reason</label>
                        <input type="text" name="reason" class="form-control" placeholder="Defective / wrong item / etc.">
                    </div>
                </div>

                <hr class="my-4">
                <h6 class="mb-3">Returned Items</h6>
                @include('returns.partials.item-table', ['rowPrefix' => 'items', 'products' => $products, 'priceLabel' => 'Refund Rate'])

                <button type="submit" class="btn btn-warning"><i class="bi bi-check-circle me-1"></i> Save Sale Return</button>
            </form>
        </div>
    </div>
</div>
@endsection
