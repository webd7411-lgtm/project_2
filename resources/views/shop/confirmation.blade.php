@extends('shop.layouts.app')

@section('title', 'Order ' . $order->order_number . ' — ' . $store->siteName())

@section('content')
<section class="section section-confirmation">
    <div class="container-fluid px-3 px-lg-5">
        <div class="confirmation-hero reveal">
            <span class="confirmation-icon"><i class="bi bi-check2"></i></span>
            <p class="eyebrow">Order received</p>
            <h1>Thank you, {{ $order->customer_name }}.</h1>
            <p>Your order <strong>{{ $order->order_number }}</strong> has been placed. We have sent the details to our atelier and will be in touch shortly.</p>
            <div class="confirmation-actions">
                <a href="{{ route('shop.index') }}" class="btn-lux">Continue shopping</a>
                <a href="{{ route('shop.track') }}" class="btn-outline-lux">Track this order</a>
            </div>
        </div>

        <div class="confirmation-grid">
            <div class="confirmation-card">
                <h2>Order details</h2>
                <div class="detail-rows">
                    <div><span>Order number</span><strong>{{ $order->order_number }}</strong></div>
                    <div><span>Placed</span><span>{{ $order->created_at->format('d M Y, h:i A') }}</span></div>
                    <div><span>Status</span><span class="status-pill status-{{ $order->status }}">{{ $order->status_label }}</span></div>
                    <div><span>Payment</span><span>{{ $order->payment_method }} · {{ $order->payment_status_label }}</span></div>
                    @if($order->coupon_code)<div><span>Coupon</span><span>{{ $order->coupon_code }}</span></div>@endif
                </div>

                <h3>Delivery address</h3>
                <p class="detail-address">{{ $order->customer_name }}<br>{{ $order->phone }}<br>{{ $order->address }}<br>{{ $order->city }}</p>
                @if($order->notes)<p class="muted"><strong>Notes:</strong> {{ $order->notes }}</p>@endif
            </div>

            <div class="confirmation-card">
                <h2>Your pieces</h2>
                <div class="confirmation-items">
                    @foreach($order->items as $item)
                        <div class="checkout-item">
                            <div class="checkout-item-copy">
                                <strong>{{ $item->product_name }}</strong>
                                <small>
                                    @if($item->variant_name){{ $item->variant_name }} · @endif
                                    {{ rtrim(rtrim(number_format($item->unit_quantity, 2, '.', ''), '0'), '.') }} × {{ $item->unit }}
                                    @if($item->item_type === 'set') (complete set)@elseif($item->item_type === 'piece') (single piece)@endif
                                </small>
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

        <div class="order-timeline reveal">
            @php
                $steps = ['pending' => 'Pending', 'confirmed' => 'Confirmed', 'processing' => 'Processing', 'ready_for_dispatch' => 'Ready', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];
                $currentIndex = array_search($order->status, array_keys($steps), true);
                if ($currentIndex === false) { $currentIndex = 0; }
            @endphp
            @foreach($steps as $key => $label)
                <div class="timeline-step {{ $loop->index <= $currentIndex ? 'done' : '' }} {{ $key === $order->status ? 'current' : '' }}">
                    <span class="timeline-dot"></span>
                    <span>{{ $label }}</span>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
