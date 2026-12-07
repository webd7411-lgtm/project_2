@php
    $items = $summary['items'] ?? [];
@endphp
@if(empty($items))
    <div class="drawer-empty">
        <i class="bi bi-bag"></i>
        <h3>Your bag is empty</h3>
        <p>Discover the new season and find your next signature piece.</p>
        <a href="{{ route('shop.index') }}" class="btn-lux" data-cart-close>Explore the collection</a>
    </div>
@else
    <div class="drawer-items">
        @foreach($items as $item)
            <div class="drawer-item" data-cart-line="{{ $item['key'] }}">
                <a href="{{ route('shop.product', $item['ecom']->slug) }}" class="drawer-item-image">
                    @if($item['image'])
                        <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" loading="lazy">
                    @else
                        <span class="image-fallback">{{ strtoupper(substr($item['name'], 0, 1)) }}</span>
                    @endif
                </a>
                <div class="drawer-item-body">
                    <div class="drawer-item-top">
                        <div>
                            <a href="{{ route('shop.product', $item['ecom']->slug) }}" class="drawer-item-name">{{ $item['name'] }}</a>
                            @if($item['variant_name'])<p class="drawer-item-meta">Volume: {{ $item['variant_name'] }}</p>@endif
                            @if($item['mode'] === 'set')<p class="drawer-item-meta">Complete set · {{ rtrim(rtrim(number_format($item['set_size'], 2, '.', ''), '0'), '.') }} pieces</p>@endif
                            @if($item['mode'] === 'piece')<p class="drawer-item-meta">Single piece</p>@endif
                        </div>
                        <button type="button" class="drawer-remove" data-cart-remove="{{ $item['key'] }}" aria-label="Remove">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                    <div class="drawer-item-bottom">
                        <div class="qty-control qty-sm">
                            <button type="button" data-cart-decrease="{{ $item['key'] }}">−</button>
                            <input type="number" value="{{ $item['quantity'] }}" min="0" step="1" data-cart-qty="{{ $item['key'] }}" aria-label="Quantity">
                            <button type="button" data-cart-increase="{{ $item['key'] }}">+</button>
                        </div>
                        <span class="drawer-item-price">{{ $store->money($item['unit_price'] * $item['quantity']) }}</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="drawer-summary">
        @if($summary['coupon'])
            <div class="drawer-row discount-row">
                <span>Coupon {{ $summary['coupon']['code'] }}</span>
                <span>−{{ $summary['discount_label'] }}</span>
            </div>
        @endif
        <div class="drawer-row">
            <span>Subtotal</span>
            <span>{{ $summary['subtotal_label'] }}</span>
        </div>
        <div class="drawer-row muted">
            <span>Shipping</span>
            <span>{{ $summary['shipping_label'] }}</span>
        </div>
        <div class="drawer-row total">
            <span>Total</span>
            <span>{{ $summary['total_label'] }}</span>
        </div>
        <a href="{{ route('shop.checkout') }}" class="btn-lux w-100">Proceed to checkout</a>
        <a href="{{ route('shop.cart') }}" class="drawer-view-bag">View bag</a>
        <p class="drawer-note"><i class="bi bi-shield-check"></i> Secure checkout · Easy returns</p>
    </div>
@endif
