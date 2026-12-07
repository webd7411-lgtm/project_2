@extends('admin.layouts.app')

@section('title', 'Website Customers')

@section('content')
@include('admin.ecommerce.partials.nav')

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.ecommerce.customers.index') }}" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Search</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Name, email or phone">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-dark"><i class="bi bi-search me-1"></i> Search</button>
                <a href="{{ route('admin.ecommerce.customers.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <strong>Registered website customers</strong>
                <span class="text-muted small">{{ $customers->total() }} total</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Customer</th><th>Contact</th><th class="text-center">Orders</th><th class="text-end">Spent</th><th>Joined</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse($customers as $customer)
                            <tr>
                                <td><div class="fw-semibold">{{ $customer->name }}</div></td>
                                <td>
                                    <div class="small">{{ $customer->email }}</div>
                                    <div class="small text-muted">{{ $customer->phone ?: '—' }}</div>
                                </td>
                                <td class="text-center"><span class="badge text-bg-light text-dark">{{ $customer->orders_count }}</span></td>
                                <td class="text-end">{{ \App\Models\Setting::getValue('currency_symbol', 'Rs.') }} {{ number_format((float) $customer->spent, 0) }}</td>
                                <td class="small text-muted">{{ $customer->created_at->format('d M Y') }}</td>
                                <td class="text-end"><a href="{{ route('admin.ecommerce.customers.show', $customer) }}" class="btn btn-sm btn-outline-dark"><i class="bi bi-eye"></i></a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-5">No registered website customers yet. Guest orders appear on the right.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($customers->hasPages())
                <div class="card-footer bg-white">{{ $customers->links() }}</div>
            @endif
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3"><strong>Recent guest orders</strong></div>
            <div class="list-group list-group-flush">
                @forelse($guestOrders as $order)
                    <a href="{{ route('admin.ecommerce.orders.show', $order) }}" class="list-group-item list-group-item-action">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="fw-semibold small">{{ $order->customer_name }}</div>
                                <div class="small text-muted">{{ $order->phone }} · {{ $order->city }}</div>
                                <div class="small text-muted">{{ $order->order_number }}</div>
                            </div>
                            <div class="text-end">
                                <div class="small fw-semibold">{{ \App\Models\Setting::getValue('currency_symbol', 'Rs.') }} {{ number_format((float) $order->total, 0) }}</div>
                                <span class="badge text-bg-light text-dark">{{ $order->status_label }}</span>
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="list-group-item text-muted small">No guest orders yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
