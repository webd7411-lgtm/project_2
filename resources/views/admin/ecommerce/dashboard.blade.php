@extends('admin.layouts.app')

@section('title', 'E-Commerce Overview')

@section('content')
@include('admin.ecommerce.partials.nav')

<div class="row g-3 mb-4">
    @php
        $cards = [
            ['label' => 'Published Products', 'value' => $stats['published'], 'icon' => 'box-seam', 'color' => 'success'],
            ['label' => 'Pending Orders', 'value' => $stats['pending_orders'], 'icon' => 'hourglass-split', 'color' => 'warning'],
            ['label' => 'Total Orders', 'value' => $stats['total_orders'], 'icon' => 'receipt', 'color' => 'primary'],
            ['label' => 'Website Revenue', 'value' => \App\Models\Setting::getValue('currency_symbol', 'Rs.') . ' ' . number_format((float) $stats['revenue'], 0), 'icon' => 'cash-stack', 'color' => 'info'],
        ];
    @endphp
    @foreach($cards as $card)
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="text-muted small text-uppercase fw-semibold">{{ $card['label'] }}</div>
                            <div class="h4 fw-bold mb-0 mt-2">{{ $card['value'] }}</div>
                        </div>
                        <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-{{ $card['color'] }} bg-opacity-10 text-{{ $card['color'] }}" style="width:42px;height:42px;">
                            <i class="bi bi-{{ $card['icon'] }}"></i>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <strong>Recent website orders</strong>
                <a href="{{ route('admin.ecommerce.orders.index') }}" class="btn btn-sm btn-outline-dark">All orders</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse($recentOrders as $order)
                            <tr>
                                <td><span class="fw-semibold">{{ $order->order_number }}</span><div class="small text-muted">{{ $order->created_at->format('d M, h:i A') }}</div></td>
                                <td>{{ $order->customer_name }}<div class="small text-muted">{{ $order->phone }}</div></td>
                                <td>{{ \App\Models\Setting::getValue('currency_symbol', 'Rs.') }} {{ number_format((float) $order->total, 0) }}</td>
                                <td><span class="badge text-bg-{{ $order->status === 'cancelled' ? 'danger' : ($order->status === 'delivered' ? 'success' : 'warning') }}">{{ $order->status_label }}</span></td>
                                <td class="text-end"><a href="{{ route('admin.ecommerce.orders.show', $order) }}" class="btn btn-sm btn-outline-dark">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No website orders yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><strong>Top selling pieces</strong></div>
            <div class="list-group list-group-flush">
                @forelse($topProducts as $product)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold small">{{ $product->product->name ?? '—' }}</div>
                            <div class="text-muted small">{{ number_format((float) $product->sold_count, 0) }} sold</div>
                        </div>
                        <a href="{{ route('shop.product', $product->slug) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-box-arrow-up-right"></i></a>
                    </div>
                @empty
                    <div class="list-group-item text-muted small">No sales data yet.</div>
                @endforelse
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white"><strong>Low stock</strong></div>
            <div class="list-group list-group-flush">
                @forelse($lowStock as $product)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <span class="small fw-semibold">{{ $product->name }}</span>
                        <span class="badge text-bg-danger">{{ (float) $product->quantity }} left</span>
                    </div>
                @empty
                    <div class="list-group-item text-muted small">Stock levels look healthy.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mt-1">
    <div class="col-md-4">
        <a href="{{ route('admin.ecommerce.reviews') }}" class="card border-0 shadow-sm text-decoration-none h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div><div class="fw-semibold">Reviews awaiting approval</div><div class="display-6 fw-bold">{{ $stats['reviews_pending'] }}</div></div>
                <i class="bi bi-star fs-1 text-warning"></i>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div><div class="fw-semibold">Newsletter subscribers</div><div class="display-6 fw-bold">{{ $stats['subscribers'] }}</div></div>
                <i class="bi bi-envelope-paper fs-1 text-info"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div><div class="fw-semibold">Unpublished products</div><div class="display-6 fw-bold">{{ $stats['unpublished'] }}</div></div>
                <i class="bi bi-eye-slash fs-1 text-secondary"></i>
            </div>
        </div>
    </div>
</div>
@endsection
