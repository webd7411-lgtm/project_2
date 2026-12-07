@extends('shop.layouts.app')

@section('title', 'My Orders — ' . $store->siteName())

@section('content')
<section class="page-hero compact">
    <div class="container-fluid px-3 px-lg-5">
        <div class="page-hero-inner reveal">
            <p class="eyebrow">Client account</p>
            <h1>My orders</h1>
        </div>
    </div>
</section>

<section class="section">
    <div class="container-fluid px-3 px-lg-5">
        <div class="account-layout">
            @include('shop.account.partials.nav')
            <div class="account-main reveal" style="--delay: 80ms">
                @if($orders->count())
                    <div class="order-list">
                        @foreach($orders as $order)
                            <a href="{{ route('shop.account.order', $order->order_number) }}" class="order-list-card">
                                <div>
                                    <span class="eyebrow">{{ $order->created_at->format('d M Y') }}</span>
                                    <strong>{{ $order->order_number }}</strong>
                                    <small>{{ $order->items->count() }} {{ \Illuminate\Support\Str::plural('piece', $order->items->count()) }} · {{ $store->money($order->total) }}</small>
                                </div>
                                <div class="order-list-right">
                                    <span class="status-pill status-{{ $order->status }}">{{ $order->status_label }}</span>
                                    <i class="bi bi-arrow-right"></i>
                                </div>
                            </a>
                        @endforeach
                    </div>
                    {{ $orders->links('shop.partials.pagination') }}
                @else
                    <div class="empty-state">
                        <i class="bi bi-bag"></i>
                        <h2>No orders yet</h2>
                        <p>Your first considered piece is waiting.</p>
                        <a href="{{ route('shop.index') }}" class="btn-lux">Explore the collection</a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
