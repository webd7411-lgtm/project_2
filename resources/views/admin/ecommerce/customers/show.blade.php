@extends('admin.layouts.app')

@section('title', 'Website Customer — ' . $customer->name)

@section('content')
@include('admin.ecommerce.partials.nav')

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <a href="{{ route('admin.ecommerce.customers.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i> All website customers</a>
        <h3 class="fw-bold mb-1 mt-2">{{ $customer->name }}</h3>
        <div class="text-muted small">{{ $customer->email }} · {{ $customer->phone ?: 'No phone' }} · Joined {{ $customer->created_at->format('d M Y') }}</div>
    </div>
    <div class="text-end">
        <div class="text-muted small text-uppercase fw-semibold">Lifetime value</div>
        <div class="h4 fw-bold mb-0">{{ \App\Models\Setting::getValue('currency_symbol', 'Rs.') }} {{ number_format((float) $total, 0) }}</div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3"><strong>Order history</strong></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Order</th><th>Date</th><th class="text-center">Items</th><th class="text-end">Total</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse($customer->orders->sortByDesc('created_at') as $order)
                            <tr>
                                <td class="fw-semibold">{{ $order->order_number }}</td>
                                <td class="small text-muted">{{ $order->created_at->format('d M Y') }}</td>
                                <td class="text-center">{{ $order->items->count() }}</td>
                                <td class="text-end">{{ \App\Models\Setting::getValue('currency_symbol', 'Rs.') }} {{ number_format((float) $order->total, 0) }}</td>
                                <td><span class="badge text-bg-{{ $order->status === 'cancelled' || $order->status === 'returned' ? 'danger' : ($order->status === 'delivered' ? 'success' : 'primary') }}">{{ $order->status_label }}</span></td>
                                <td class="text-end"><a href="{{ route('admin.ecommerce.orders.show', $order) }}" class="btn btn-sm btn-outline-dark"><i class="bi bi-eye"></i></a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No orders yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3"><strong>Saved addresses</strong></div>
            <div class="list-group list-group-flush">
                @forelse($customer->addresses as $address)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between">
                            <strong class="small">{{ $address->label ?: 'Address' }}</strong>
                            @if($address->is_default)<span class="badge text-bg-success">Default</span>@endif
                        </div>
                        <div class="small text-muted mt-1">{{ $address->name }} · {{ $address->phone }}</div>
                        <div class="small mt-1">{{ $address->address }}, {{ $address->city }}</div>
                    </div>
                @empty
                    <div class="list-group-item text-muted small">No saved addresses.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
