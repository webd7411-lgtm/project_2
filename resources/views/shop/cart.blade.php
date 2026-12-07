@extends('shop.layouts.app')

@section('title', 'Shopping Bag — ' . $store->siteName())

@section('content')
<section class="page-hero compact">
    <div class="container-fluid px-3 px-lg-5">
        <div class="page-hero-inner reveal">
            <p class="eyebrow">Your selection</p>
            <h1>Shopping Bag</h1>
            <p>{{ $summary['count_label'] }} {{ \Illuminate\Support\Str::plural('piece', (float) $summary['count']) }} selected</p>
        </div>
    </div>
</section>

<section class="section section-cart">
    <div class="container-fluid px-3 px-lg-5">
        @if(empty($summary['items']))
            <div class="empty-state">
                <i class="bi bi-bag"></i>
                <h2>Your bag is empty</h2>
                <p>Discover the new season and find your next signature piece.</p>
                <a href="{{ route('shop.index') }}" class="btn-lux">Explore the collection</a>
            </div>
        @else
            <div class="cart-layout">
                <div class="cart-main">
                    <div class="cart-head">
                        <span>Piece</span><span>Quantity</span><span>Total</span>
                    </div>
                    @foreach($summary['items'] as $item)
                        <div class="cart-line" data-cart-line="{{ $item['key'] }}">
                            <div class="cart-line-product">
                                <a href="{{ route('shop.product', $item['ecom']->slug) }}" class="cart-line-image">
                                    @if($item['image'])
                                        <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" loading="lazy">
                                    @else
                                        <span class="image-fallback">{{ strtoupper(substr($item['name'], 0, 1)) }}</span>
                                    @endif
                                </a>
                                <div>
                                    <a href="{{ route('shop.product', $item['ecom']->slug) }}" class="cart-line-name">{{ $item['name'] }}</a>
                                    <p class="cart-line-meta">
                                        @if($item['variant_name']) Volume: {{ $item['variant_name'] }} · @endif
                                        @if($item['mode'] === 'set') Complete set ({{ rtrim(rtrim(number_format($item['set_size'], 2, '.', ''), '0'), '.') }} pieces)
                                        @elseif($item['mode'] === 'piece') Single piece
                                        @else {{ ucfirst($item['mode']) }} @endif
                                    </p>
                                    <p class="cart-line-price">{{ $store->money($item['unit_price']) }} each</p>
                                    <button type="button" class="cart-line-remove" data-cart-remove="{{ $item['key'] }}">Remove</button>
                                </div>
                            </div>
                            <div class="cart-line-qty">
                                <div class="qty-control qty-sm">
                                    <button type="button" data-cart-decrease="{{ $item['key'] }}">−</button>
                                    <input type="number" value="{{ $item['quantity'] }}" min="0" step="1" data-cart-qty="{{ $item['key'] }}" aria-label="Quantity for {{ $item['name'] }}">
                                    <button type="button" data-cart-increase="{{ $item['key'] }}">+</button>
                                </div>
                                @if($item['mode'] === 'set')
                                    <small>{{ rtrim(rtrim(number_format($item['base_quantity'], 2, '.', ''), '0'), '.') }} pieces total</small>
                                @endif
                            </div>
                            <div class="cart-line-total">{{ $store->money($item['unit_price'] * $item['quantity']) }}</div>
                        </div>
                    @endforeach

                    <div class="cart-actions">
                        <a href="{{ route('shop.index') }}" class="link-underline"><i class="bi bi-arrow-left"></i> Continue shopping</a>
                        <button type="button" class="cart-clear" data-cart-clear>Clear bag</button>
                    </div>
                </div>

                <aside class="cart-summary">
                    <h2>Order summary</h2>
                    <form action="{{ route('shop.cart.coupon') }}" method="POST" class="coupon-form" data-coupon-form>
                        @csrf
                        <label for="coupon">Promotion code</label>
                        <div class="coupon-input">
                            <input type="text" id="coupon" name="code" value="{{ $summary['coupon']['code'] ?? '' }}" placeholder="Enter code">
                            <button type="submit">{{ $summary['coupon'] ? 'Update' : 'Apply' }}</button>
                        </div>
                    </form>
                    @if($summary['coupon'])
                        <button type="button" class="coupon-remove" data-coupon-remove>Remove {{ $summary['coupon']['code'] }}</button>
                    @endif

                    <div class="summary-rows">
                        <div><span>Subtotal</span><span>{{ $summary['subtotal_label'] }}</span></div>
                        @if($summary['discount'] > 0)
                            <div class="discount-row"><span>Discount</span><span>−{{ $summary['discount_label'] }}</span></div>
                        @endif
                        <div><span>Shipping</span><span>{{ $summary['shipping_label'] }}</span></div>
                        <div class="summary-total"><span>Total</span><span>{{ $summary['total_label'] }}</span></div>
                    </div>

                    <a href="{{ route('shop.checkout') }}" class="btn-lux w-100">Proceed to checkout</a>
                    <p class="summary-note"><i class="bi bi-shield-check"></i> Secure checkout · Stock validated before payment</p>
                </aside>
            </div>
        @endif
    </div>
</section>
@endsection
