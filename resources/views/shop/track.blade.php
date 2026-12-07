@extends('shop.layouts.app')

@section('title', 'Track Your Order — ' . $store->siteName())

@section('content')
<section class="page-hero compact">
    <div class="container-fluid px-3 px-lg-5">
        <div class="page-hero-inner reveal">
            <p class="eyebrow">Client care</p>
            <h1>Track your order</h1>
            <p>Enter your order number and the mobile number used at checkout.</p>
        </div>
    </div>
</section>

<section class="section">
    <div class="container-fluid px-3 px-lg-5">
        <div class="track-layout">
            <form action="{{ route('shop.track.submit') }}" method="POST" class="track-form reveal">
                @csrf
                <label>Order number
                    <input type="text" name="order_number" value="{{ old('order_number', $order->order_number ?? '') }}" placeholder="WEB-20260101-XXXXXX" required>
                </label>
                <label>Mobile number
                    <input type="tel" name="phone" value="{{ old('phone', $order->phone ?? '') }}" placeholder="03xx xxxxxxx" required>
                </label>
                <button type="submit" class="btn-lux w-100">Track order</button>
                <p class="muted">You can find your order number in your confirmation email or on the order confirmation page.</p>
            </form>

            @if($order)
                <div class="track-result reveal" style="--delay: 100ms">
                    <div class="track-result-head">
                        <div>
                            <p class="eyebrow">Order</p>
                            <h2>{{ $order->order_number }}</h2>
                            <p class="muted">Placed {{ $order->created_at->format('d M Y') }} · {{ $store->money($order->total) }}</p>
                        </div>
                        <span class="status-pill status-{{ $order->status }}">{{ $order->status_label }}</span>
                    </div>

                    @php
                        $steps = ['pending' => 'Pending', 'confirmed' => 'Confirmed', 'processing' => 'Processing', 'ready_for_dispatch' => 'Ready', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];
                        $currentIndex = array_search($order->status, array_keys($steps), true);
                        if ($currentIndex === false) { $currentIndex = 0; }
                    @endphp
                    <div class="order-timeline">
                        @foreach($steps as $key => $label)
                            <div class="timeline-step {{ $loop->index <= $currentIndex ? 'done' : '' }} {{ $key === $order->status ? 'current' : '' }}">
                                <span class="timeline-dot"></span><span>{{ $label }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="detail-rows">
                        <div><span>Delivery</span><span>{{ $order->address }}, {{ $order->city }}</span></div>
                        <div><span>Payment</span><span>{{ $order->payment_method }} · {{ $order->payment_status_label }}</span></div>
                    </div>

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
                </div>
            @endif
        </div>
    </div>
</section>
@endsection
