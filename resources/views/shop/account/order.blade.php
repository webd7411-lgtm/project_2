@extends('shop.layouts.app')

@section('title', 'Order ' . $order->order_number . ' — ' . $store->siteName())

@section('content')
<section class="page-hero compact">
    <div class="container-fluid px-3 px-lg-5">
        <div class="page-hero-inner reveal">
            <p class="eyebrow">Order detail</p>
            <h1>{{ $order->order_number }}</h1>
            <p>{{ $order->created_at->format('d M Y, h:i A') }} · <span class="status-pill status-{{ $order->status }}">{{ $order->status_label }}</span></p>
        </div>
    </div>
</section>

<section class="section">
    <div class="container-fluid px-3 px-lg-5">
        <div class="account-layout">
            @include('shop.account.partials.nav')
            <div class="account-main reveal" style="--delay: 80ms">
                <div class="confirmation-grid">
                    <div class="account-card">
                        <h2>Delivery</h2>
                        <p class="detail-address">{{ $order->customer_name }}<br>{{ $order->phone }}<br>{{ $order->address }}<br>{{ $order->city }}</p>
                        <div class="detail-rows">
                            <div><span>Payment</span><span>{{ $order->payment_method }}</span></div>
                            <div><span>Payment status</span><span>{{ $order->payment_status_label }}</span></div>
                            @if($order->notes)<div><span>Notes</span><span>{{ $order->notes }}</span></div>@endif
                        </div>
                    </div>
                    <div class="account-card">
                        <h2>Pieces</h2>
                        <div class="confirmation-items">
                            @foreach($order->items as $item)
                                <div class="checkout-item">
                                    <div class="checkout-item-copy">
                                        <strong>{{ $item->product_name }}</strong>
                                        <small>{{ rtrim(rtrim(number_format($item->unit_quantity, 2, '.', ''), '0'), '.') }} × {{ $item->unit }} @if($item->variant_name)· {{ $item->variant_name }}@endif</small>
                                    </div>
                                    <span class="checkout-item-total">{{ $store->money($item->total) }}</span>
                                </div>
                            @endforeach
                        </div>
                        <div class="summary-rows">
                            <div><span>Subtotal</span><span>{{ $store->money($order->subtotal) }}</span></div>
                            @if((float) $order->discount > 0)<div class="discount-row"><span>Discount</span><span>−{{ $store->money($order->discount) }}</span></div>@endif
                            <div><span>Shipping</span><span>{{ (float) $order->shipping > 0 ? $store->money($order->shipping) : 'Free' }}</span></div>
                            <div class="summary-total"><span>Total</span><span>{{ $store->money($order->total) }}</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
