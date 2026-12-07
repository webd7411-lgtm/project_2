@php
    $p = $item;
    $gallery = $p->gallery;
    $image = $gallery[0] ?? null;
    $hover = $gallery[1] ?? null;
    $productModel = $p->product;
    $badge = null;
    if ($p->discount_percent) {
        $badge = '−' . $p->discount_percent . '%';
    } elseif ($p->is_new_arrival) {
        $badge = 'New';
    } elseif ($productModel && $productModel->isSet()) {
        $badge = 'Set';
    } elseif ($productModel && $productModel->isVolume()) {
        $badge = 'Volumes';
    }
@endphp
<article class="product-card reveal" style="--delay: {{ ($index ?? 0) * 60 }}ms">
    <a href="{{ route('shop.product', $p->slug) }}" class="product-media">
        @if($image)
            <img src="{{ $image }}" alt="{{ $p->product->name ?? 'Product' }}" loading="lazy" class="product-img primary">
            @if($hover)<img src="{{ $hover }}" alt="" loading="lazy" class="product-img secondary">@endif
        @else
            <span class="product-fallback"><span>{{ strtoupper(substr($p->product->name ?? 'A', 0, 1)) }}</span></span>
        @endif
        @if($badge)<span class="product-badge {{ $p->discount_percent ? 'sale' : '' }}">{{ $badge }}</span>@endif
        @if(!$p->in_stock)<span class="product-soldout">Sold out</span>@endif
        <span class="product-quick">View piece <i class="bi bi-arrow-up-right"></i></span>
    </a>
    <div class="product-info">
        <div class="product-meta">
            <span>{{ $p->product->brand->name ?? $p->product->category->name ?? 'The Atelier' }}</span>
            @if($productModel && $productModel->isVolume())<span class="dot">·</span><span>Volume edit</span>@endif
            @if($productModel && $productModel->isSet())<span class="dot">·</span><span>Set of {{ (int) $productModel->conversion_factor }}</span>@endif
        </div>
        <h3><a href="{{ route('shop.product', $p->slug) }}">{{ $p->product->name ?? 'Product' }}</a></h3>
        <div class="product-price">
            @if($p->sale_price)
                <span class="price-now">{{ $store->money($p->current_price) }}</span>
                <span class="price-was">{{ $store->money($p->base_price) }}</span>
            @else
                <span class="price-now">{{ $store->money($p->base_price) }}</span>
            @endif
        </div>
    </div>
</article>
