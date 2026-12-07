@extends('admin.layouts.app')

@section('title', 'Website Orders')

@section('content')
@include('admin.ecommerce.partials.nav')

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.ecommerce.orders.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Search</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Order number, name, phone or email">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <option value="">All statuses</option>
                    @foreach(\App\Models\EcomOrder::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }} ({{ $counts[$key] ?? 0 }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Payment</label>
                <select name="payment_status" class="form-select">
                    <option value="">All payments</option>
                    @foreach(\App\Models\EcomOrder::PAYMENT_STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected(request('payment_status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-dark w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="{{ route('admin.ecommerce.orders.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <strong>Orders</strong>
        <span class="text-muted small">{{ $orders->total() }} total</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td>
                            <a href="{{ route('admin.ecommerce.orders.show', $order) }}" class="fw-semibold text-decoration-none">{{ $order->order_number }}</a>
                            <div class="small text-muted">{{ $order->created_at->format('d M Y, h:i A') }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $order->customer_name }}</div>
                            <div class="small text-muted">{{ $order->phone }} · {{ $order->city }}</div>
                        </td>
                        <td><span class="badge text-bg-light text-dark">{{ $order->items->sum('unit_quantity') + 0 }}</span></td>
                        <td class="fw-semibold">{{ \App\Models\Setting::getValue('currency_symbol', 'Rs.') }} {{ number_format((float) $order->total, 0) }}</td>
                        <td>
                            <div class="small">{{ $order->payment_method }}</div>
                            <span class="badge text-bg-{{ $order->payment_status === 'paid' ? 'success' : ($order->payment_status === 'refunded' ? 'secondary' : 'warning') }}">{{ $order->payment_status_label }}</span>
                        </td>
                        <td><span class="badge text-bg-{{ $order->status === 'cancelled' || $order->status === 'returned' ? 'danger' : ($order->status === 'delivered' ? 'success' : 'primary') }}">{{ $order->status_label }}</span></td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-1">
                                <a href="{{ route('admin.ecommerce.orders.show', $order) }}" class="btn btn-sm btn-outline-dark"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('admin.ecommerce.orders.invoice', $order) }}" class="btn btn-sm btn-outline-secondary" target="_blank"><i class="bi bi-printer"></i></a>
                                @if($order->sale_id)
                                    <a href="{{ route('admin.sales.show', $order->sale_id) }}" class="btn btn-sm btn-outline-info" title="Linked sale"><i class="bi bi-receipt"></i></a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-5">No website orders yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($orders->hasPages())
        <div class="card-footer bg-white">{{ $orders->links() }}</div>
    @endif
</div>
@endsection
