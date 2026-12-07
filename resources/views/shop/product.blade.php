@extends('shop.layouts.app')

@php
    $productModel = $product;
    $gallery = $ecom->gallery;
    $isSet = $productModel->isSet();
    $isVolume = $productModel->isVolume();
    $setSize = max(1, (float) ($productModel->conversion_factor ?: 1));
    $availableBase = (float) $productModel->quantity;
    $setPrice = (float) $ecom->current_price;
    $setCompare = (float) $ecom->base_price;
    $piecePrice = (float) $productModel->selling_price;
    if ((float) $productModel->discount > 0) {
        $piecePrice = max(0, $piecePrice - (float) $productModel->discount);
    }
    $pieceCompare = (float) $productModel->selling_price;
    $availableSets = $isSet ? floor($availableBase / $setSize) : $availableBase;
    $loosePieces = $isSet ? round($availableBase - ($availableSets * $setSize), 2) : 0;
    $defaultMode = $isSet ? 'set' : ($isVolume ? 'volume' : 'normal');
    $defaultVariant = $isVolume ? $productModel->variants->firstWhere('is_active', true) : null;
    $defaultPrice = $isVolume ? (float) ($defaultVariant->selling_price ?? $ecom->current_price) : ($isSet ? $setPrice : (float) $ecom->current_price);
@endphp

@section('title', $ecom->seo_title ?: (($productModel->name) . ' — ' . $store->siteName()))
@section('meta_description', $ecom->seo_description ?: \Illuminate\Support\Str::limit(strip_tags($ecom->description ?: $productModel->name), 155))
@section('og_image', $gallery[0] ?? '')

@push('styles')
<style>
    .zoom-wrap { position: relative; overflow: hidden; cursor: zoom-in; }
    .zoom-wrap img { transition: transform .6s cubic-bezier(.2,.8,.2,1); }
    .zoom-wrap:hover img { transform: scale(1.35); }
</style>
@endpush

@section('content')
<div class="container-fluid px-3 px-lg-5">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('shop.home') }}">Home</a><span>/</span>
        <a href="{{ route('shop.index') }}">Shop</a><span>/</span>
        @if($productModel->category)
            @php $cat = $productModel->category->ecomCategory; @endphp
            @if($cat)<a href="{{ route('shop.category', $cat->slug) }}">{{ $productModel->category->name }}</a><span>/</span>@endif
        @endif
        <span class="current">{{ $productModel->name }}</span>
    </nav>
</div>

<section class="section product-detail">
    <div class="container-fluid px-3 px-lg-5">
        <div class="product-detail-grid">
            <div class="product-gallery reveal">
                <div class="gallery-main zoom-wrap" id="galleryMain">
                    @if(count($gallery))
                        <img src="{{ $gallery[0] }}" alt="{{ $productModel->name }}" id="galleryImage" fetchpriority="high">
                    @else
                        <span class="product-fallback large"><span>{{ strtoupper(substr($productModel->name, 0, 1)) }}</span></span>
                    @endif
                    @if($ecom->discount_percent)<span class="product-badge sale">−{{ $ecom->discount_percent }}%</span>@endif
                </div>
                @if(count($gallery) > 1)
                    <div class="gallery-thumbs">
                        @foreach($gallery as $index => $image)
                            <button type="button" class="gallery-thumb {{ $index === 0 ? 'active' : '' }}" data-gallery-thumb="{{ $image }}" aria-label="View image {{ $index + 1 }}">
                                <img src="{{ $image }}" alt="{{ $productModel->name }} view {{ $index + 1 }}" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="product-info-panel reveal" style="--delay: 100ms">
                <p class="eyebrow">{{ $productModel->brand->name ?? 'The Atelier' }} @if($productModel->category)<span class="dot">·</span> {{ $productModel->category->name }}@endif</p>
                <h1 class="product-detail-title">{{ $productModel->name }}</h1>

                <div class="product-rating">
                    @if($rating)
                        <span class="stars">
                            @for($i = 1; $i <= 5; $i++)<i class="bi {{ $i <= round($rating) ? 'bi-star-fill' : 'bi-star' }}"></i>@endfor
                        </span>
                        <span>{{ $rating }} / 5</span>
                        <a href="#reviews">{{ $reviews->count() }} {{ \Illuminate\Support\Str::plural('review', $reviews->count()) }}</a>
                    @else
                        <span class="muted">No reviews yet</span>
                        <a href="#reviews">Be the first to review</a>
                    @endif
                </div>

                <div class="product-detail-price" id="detailPrice">
                    @if($isVolume)
                        <span class="price-now" id="priceNow">{{ $store->money($defaultPrice) }}</span>
                    @elseif($isSet)
                        <span class="price-now" id="priceNow">{{ $store->money($setPrice) }}</span>
                        @if($setCompare > $setPrice)<span class="price-was" id="priceWas">{{ $store->money($setCompare) }}</span>@endif
                    @else
                        <span class="price-now" id="priceNow">{{ $store->money($ecom->current_price) }}</span>
                        @if($ecom->sale_price)<span class="price-was">{{ $store->money($ecom->base_price) }}</span>@endif
                    @endif
                </div>

                <p class="product-short-description">{{ \Illuminate\Support\Str::limit(strip_tags($ecom->description ?: 'A considered piece from our latest collection.'), 260) }}</p>

                @if($isSet)
                    <div class="set-availability">
                        <span><i class="bi bi-box-seam"></i> {{ $availableSets }} {{ \Illuminate\Support\Str::plural('complete set', $availableSets) }} available</span>
                        @if($loosePieces > 0)<span><i class="bi bi-collection"></i> {{ rtrim(rtrim(number_format($loosePieces, 2, '.', ''), '0'), '.') }} loose {{ \Illuminate\Support\Str::plural('piece', $loosePieces) }}</span>@endif
                    </div>
                @elseif($isVolume)
                    <div class="set-availability">
                        <span><i class="bi bi-layers"></i> {{ $productModel->variants->where('is_active', true)->count() }} volumes available</span>
                    </div>
                @else
                    <div class="set-availability">
                        <span><i class="bi bi-check2-circle"></i> {{ $availableBase > 0 ? 'In stock' : 'Currently sold out' }}</span>
                    </div>
                @endif

                <form action="{{ route('shop.cart.add') }}" method="POST" class="product-form" data-product-form
                      data-product-id="{{ $productModel->id }}"
                      data-set-price="{{ $setPrice }}" data-set-compare="{{ $setCompare }}"
                      data-piece-price="{{ $piecePrice }}" data-piece-compare="{{ $pieceCompare }}"
                      data-set-size="{{ $setSize }}" data-allow-piece="{{ $ecom->allow_piece_sale ? '1' : '0' }}"
                      data-available-sets="{{ $availableSets }}" data-available-pieces="{{ $availableBase }}"
                      data-currency="{{ $store->currencySymbol() }}">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $productModel->id }}">
                    <input type="hidden" name="variant_id" value="{{ $defaultVariant->id ?? '' }}" data-variant-input>
                    <input type="hidden" name="mode" value="{{ $defaultMode }}" data-mode-input>

                    @if($isVolume)
                        <div class="option-block">
                            <div class="option-head"><span>Select volume</span><span class="option-hint" data-volume-hint>{{ $defaultVariant?->name }}</span></div>
                            <div class="volume-options">
                                @foreach($productModel->variants->where('is_active', true) as $variant)
                                    @php $vPrice = (float) ($variant->selling_price > 0 ? $variant->selling_price : $productModel->selling_price); @endphp
                                    <label class="volume-option {{ (float) $variant->quantity <= 0 ? 'disabled' : '' }}">
                                        <input type="radio" name="volume_choice" value="{{ $variant->id }}"
                                               data-price="{{ $vPrice }}" data-stock="{{ (float) $variant->quantity }}"
                                               data-label="{{ $variant->name }}"
                                               @checked($defaultVariant && $defaultVariant->id === $variant->id)
                                               @disabled((float) $variant->quantity <= 0)>
                                        <span class="volume-card">
                                            <strong>{{ $variant->name }}</strong>
                                            <span>{{ $store->money($vPrice) }}</span>
                                            <small>{{ (float) $variant->quantity > 0 ? (float) $variant->quantity . ' available' : 'Sold out' }}</small>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($isSet && $ecom->allow_piece_sale)
                        <div class="option-block">
                            <div class="option-head"><span>Choose your purchase</span></div>
                            <div class="mode-options">
                                <label class="mode-option active">
                                    <input type="radio" name="purchase_mode" value="set" checked data-mode-choice>
                                    <span><strong>Complete set</strong><small>{{ (int) $setSize }} pieces · {{ $store->money($setPrice) }}</small></span>
                                </label>
                                <label class="mode-option">
                                    <input type="radio" name="purchase_mode" value="piece" data-mode-choice>
                                    <span><strong>Single piece</strong><small>One piece · {{ $store->money($piecePrice) }}</small></span>
                                </label>
                            </div>
                        </div>
                    @endif

                    <div class="product-form-row">
                        <div class="qty-control">
                            <button type="button" data-qty-minus>−</button>
                            <input type="number" name="quantity" value="1" min="1" step="1" data-qty-input aria-label="Quantity">
                            <button type="button" data-qty-plus>+</button>
                        </div>
                        <button type="submit" class="btn-lux flex-grow-1" data-add-btn {{ $availableBase <= 0 ? 'disabled' : '' }}>
                            <span>{{ $availableBase > 0 ? 'Add to bag' : 'Sold out' }}</span>
                        </button>
                    </div>
                    <button type="button" class="btn-outline-lux w-100" data-buy-now {{ $availableBase <= 0 ? 'disabled' : '' }}>Buy it now</button>
                </form>

                <div class="product-assurance">
                    <div><i class="bi bi-truck"></i><span><strong>Delivery</strong>{{ $store->get('ecom_shipping_note', 'Nationwide delivery, carefully packaged.') }}</span></div>
                    <div><i class="bi bi-arrow-repeat"></i><span><strong>Returns</strong>{{ $store->get('ecom_return_note', 'Easy returns within 7 days of delivery.') }}</span></div>
                    <div><i class="bi bi-shield-check"></i><span><strong>Secure payment</strong>Cash on delivery, bank transfer or online.</span></div>
                </div>

                <div class="product-accordion">
                    <details open>
                        <summary>Description <i class="bi bi-plus"></i></summary>
                        <div class="accordion-body">
                            {!! nl2br(e($ecom->description ?: $productModel->description ?: 'No description available.')) !!}
                            <ul class="product-specs">
                                @if($productModel->fabric)<li><span>Fabric</span><span>{{ $productModel->fabric }}</span></li>@endif
                                @if($productModel->color)<li><span>Colour</span><span>{{ $productModel->color }}</span></li>@endif
                                @if($productModel->size)<li><span>Size</span><span>{{ $productModel->size }}</span></li>@endif
                                @if($productModel->barcode)<li><span>SKU</span><span>{{ $productModel->barcode }}</span></li>@endif
                                @if($isSet)<li><span>Set size</span><span>{{ (int) $setSize }} pieces</span></li>@endif
                            </ul>
                        </div>
                    </details>
                    <details>
                        <summary>Delivery & payment <i class="bi bi-plus"></i></summary>
                        <div class="accordion-body">
                            <p>{{ $store->get('ecom_shipping_note', 'Orders are dispatched within 1–2 working days. Delivery times vary by city.') }}</p>
                            <p>We accept cash on delivery, bank transfer and online payment where configured.</p>
                        </div>
                    </details>
                    <details>
                        <summary>Returns & exchanges <i class="bi bi-plus"></i></summary>
                        <div class="accordion-body">
                            <p>{{ $store->get('ecom_return_note', 'Unworn pieces with tags can be returned within 7 days. Sale pieces may be final sale.') }}</p>
                        </div>
                    </details>
                </div>
            </div>
        </div>
    </div>
</section>

@if($reviews->count())
<section class="section section-reviews section-tinted" id="reviews">
    <div class="container-fluid px-3 px-lg-5">
        <div class="section-head reveal">
            <div>
                <p class="eyebrow">Client notes</p>
                <h2 class="section-title">Reviews</h2>
            </div>
            <span class="review-summary">{{ $rating }} / 5 · {{ $reviews->count() }} {{ \Illuminate\Support\Str::plural('review', $reviews->count()) }}</span>
        </div>
        <div class="review-grid">
            @foreach($reviews as $review)
                <article class="review-card reveal">
                    <div class="testimonial-stars">
                        @for($i = 1; $i <= 5; $i++)<i class="bi {{ $i <= $review->rating ? 'bi-star-fill' : 'bi-star' }}"></i>@endfor
                    </div>
                    @if($review->title)<h3>{{ $review->title }}</h3>@endif
                    <p>{{ $review->comment }}</p>
                    <footer><strong>{{ $review->name }}</strong><small>{{ $review->created_at->format('M Y') }}</small></footer>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="section" id="write-review">
    <div class="container-fluid px-3 px-lg-5">
        <div class="review-form-card reveal">
            <div>
                <p class="eyebrow">Share your thoughts</p>
                <h2 class="section-title">Write a review</h2>
                <p class="muted">Your review will appear after approval.</p>
            </div>
            <form action="{{ route('shop.review.store', $ecom->slug) }}" method="POST" class="review-form">
                @csrf
                <div class="form-row">
                    <label>Your name<input type="text" name="name" value="{{ old('name', auth('ecom')->user()?->name) }}" required></label>
                    <label>Email (optional)<input type="email" name="email" value="{{ old('email', auth('ecom')->user()?->email) }}"></label>
                </div>
                <label>Rating
                    <select name="rating" required>
                        @for($i = 5; $i >= 1; $i--)<option value="{{ $i }}" @selected(old('rating') == $i)>{{ $i }} star{{ $i > 1 ? 's' : '' }}</option>@endfor
                    </select>
                </label>
                <label>Title<input type="text" name="title" value="{{ old('title') }}" placeholder="Optional"></label>
                <label>Review<textarea name="comment" rows="4" required placeholder="Tell us about the fit, fabric and feel…">{{ old('comment') }}</textarea></label>
                <button type="submit" class="btn-lux">Submit review</button>
            </form>
        </div>
    </div>
</section>

@if($related->count())
<section class="section section-products section-tinted">
    <div class="container-fluid px-3 px-lg-5">
        <div class="section-head reveal">
            <div><p class="eyebrow">Complete the look</p><h2 class="section-title">You may also like</h2></div>
            <a href="{{ route('shop.index') }}" class="link-underline">View all <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="product-grid">
            @foreach($related as $index => $item)
                @include('shop.partials.product-card', ['item' => $item, 'index' => $index])
            @endforeach
        </div>
    </div>
</section>
@endif

@if($recentlyViewed->count())
<section class="section section-products">
    <div class="container-fluid px-3 px-lg-5">
        <div class="section-head reveal">
            <div><p class="eyebrow">Your edit</p><h2 class="section-title">Recently viewed</h2></div>
        </div>
        <div class="product-grid">
            @foreach($recentlyViewed as $index => $item)
                @include('shop.partials.product-card', ['item' => $item, 'index' => $index])
            @endforeach
        </div>
    </div>
</section>
@endif

@push('scripts')
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Product",
  "name": @json($productModel->name),
  "image": @json($gallery),
  "description": @json(strip_tags($ecom->description ?: $productModel->description ?: '')),
  "sku": @json($productModel->barcode),
  "brand": {"@type": "Brand", "name": @json($productModel->brand->name ?? $store->siteName())},
  "offers": {
    "@type": "Offer",
    "url": @json(url()->current()),
    "priceCurrency": @json($store->get('currency', 'PKR')),
    "price": @json((float) $ecom->current_price),
    "availability": @json($availableBase > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock')
  }
  @if($rating)
  ,"aggregateRating": {"@type": "AggregateRating", "ratingValue": @json($rating), "reviewCount": @json($reviews->count())}
  @endif
}
</script>
@endpush
@endsection
