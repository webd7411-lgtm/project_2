@extends('shop.layouts.app')

@section('title', $store->get('ecom_meta_title') ?: $store->siteName() . ' — ' . $store->tagline())
@section('meta_description', $store->get('ecom_meta_description') ?: $store->tagline())

@section('content')
@php
    $heroImage = $store->get('ecom_hero_image');
    $fallbackImage = $heroImage ? asset('storage/' . $heroImage) : ($newArrivals->first()?->gallery[0] ?? null);
@endphp

<section class="hero">
    @if($heroBanners->count())
        <div class="hero-slider" data-hero-slider>
            @foreach($heroBanners as $i => $banner)
                <div class="hero-slide {{ $i === 0 ? 'active' : '' }}" data-hero-slide>
                    @if($banner->image_url)
                        <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" class="hero-image" {!! $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' !!}>
                    @else
                        <div class="hero-gradient theme-{{ $banner->theme ?: 'default' }}"></div>
                    @endif
                    <div class="hero-overlay"></div>
                    <div class="container-fluid px-3 px-lg-5 hero-content">
                        <div class="hero-copy">
                            @if($banner->kicker)<p class="eyebrow hero-kicker">{{ $banner->kicker }}</p>@endif
                            <h1 class="hero-title">{{ $banner->title }}</h1>
                            @if($banner->subtitle)<p class="hero-sub">{{ $banner->subtitle }}</p>@endif
                            <div class="hero-actions">
                                <a href="{{ $banner->button_link ?: route('shop.index') }}" class="btn-lux light">{{ $banner->button_text ?: 'Explore the collection' }}</a>
                                <a href="{{ route('shop.collection', 'new') }}" class="link-underline light">New arrivals <i class="bi bi-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
            @if($heroBanners->count() > 1)
                <div class="hero-dots">
                    @foreach($heroBanners as $i => $banner)
                        <button type="button" class="{{ $i === 0 ? 'active' : '' }}" data-hero-dot="{{ $i }}" aria-label="Slide {{ $i + 1 }}"></button>
                    @endforeach
                </div>
            @endif
        </div>
    @else
        <div class="hero-slide active">
            @if($fallbackImage)
                <img src="{{ $fallbackImage }}" alt="{{ $store->siteName() }}" class="hero-image" fetchpriority="high">
            @else
                <div class="hero-gradient theme-default"></div>
            @endif
            <div class="hero-overlay"></div>
            <div class="container-fluid px-3 px-lg-5 hero-content">
                <div class="hero-copy">
                    <p class="eyebrow hero-kicker">{{ $store->get('ecom_hero_kicker', 'The new season') }}</p>
                    <h1 class="hero-title">{{ $store->get('ecom_hero_title', 'Quiet luxury, considered for every day.') }}</h1>
                    <p class="hero-sub">{{ $store->get('ecom_hero_subtitle', $store->tagline()) }}</p>
                    <div class="hero-actions">
                        <a href="{{ route('shop.index') }}" class="btn-lux light">Explore the collection</a>
                        <a href="{{ route('shop.collection', 'new') }}" class="link-underline light">New arrivals <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>
            </div>
        </div>
    @endif
    <div class="hero-scroll"><span>Scroll</span><i class="bi bi-arrow-down"></i></div>
</section>

@foreach($sections as $key => $section)
    @continue(!$section->is_active)

    @switch($key)
        @case('categories')
            @if($categories->count())
                <section class="section section-categories">
                    <div class="container-fluid px-3 px-lg-5">
                        <div class="section-head reveal">
                            <div>
                                <p class="eyebrow">The wardrobe</p>
                                <h2 class="section-title">{{ $section->title ?: 'Shop by Category' }}</h2>
                            </div>
                            <p class="section-sub">{{ $section->subtitle }}</p>
                        </div>
                        <div class="category-grid">
                            @foreach($categories->take($section->limit_count ?: 6) as $index => $category)
                                @php $ecomCat = $category->ecomCategory; @endphp
                                <a href="{{ route('shop.category', $ecomCat->slug) }}" class="category-card reveal" style="--delay: {{ $index * 80 }}ms">
                                    @if($ecomCat && $ecomCat->image_url)
                                        <img src="{{ $ecomCat->image_url }}" alt="{{ $category->name }}" loading="lazy">
                                    @else
                                        <span class="category-gradient g-{{ ($index % 4) + 1 }}"></span>
                                    @endif
                                    <span class="category-overlay"></span>
                                    <span class="category-content">
                                        <span class="category-name">{{ $category->name }}</span>
                                        <span class="category-count">{{ $category->products_count }} {{ \Illuminate\Support\Str::plural('piece', $category->products_count) }}</span>
                                    </span>
                                    <span class="category-arrow"><i class="bi bi-arrow-up-right"></i></span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif
            @break

        @case('new_arrivals')
            @if($newArrivals->count())
                <section class="section section-products">
                    <div class="container-fluid px-3 px-lg-5">
                        <div class="section-head reveal">
                            <div>
                                <p class="eyebrow">Just arrived</p>
                                <h2 class="section-title">{{ $section->title ?: 'New Arrivals' }}</h2>
                            </div>
                            <div class="section-head-actions">
                                <p class="section-sub d-none d-md-block">{{ $section->subtitle }}</p>
                                <a href="{{ route('shop.collection', 'new') }}" class="link-underline">View all <i class="bi bi-arrow-right"></i></a>
                            </div>
                        </div>
                        <div class="product-grid">
                            @foreach($newArrivals as $index => $item)
                                @include('shop.partials.product-card', ['item' => $item, 'index' => $index])
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif
            @break

        @case('featured_collections')
            @if($featured->count())
                <section class="section section-featured">
                    <div class="container-fluid px-3 px-lg-5">
                        <div class="section-head reveal">
                            <div>
                                <p class="eyebrow">Curated</p>
                                <h2 class="section-title">{{ $section->title ?: 'Featured Collections' }}</h2>
                            </div>
                            <a href="{{ route('shop.collection', 'featured') }}" class="link-underline">View all <i class="bi bi-arrow-right"></i></a>
                        </div>
                        <div class="featured-grid">
                            @foreach($featured->take(4) as $index => $item)
                                @php $img = $item->gallery[0] ?? null; @endphp
                                <a href="{{ route('shop.product', $item->slug) }}" class="featured-card reveal {{ $index === 0 ? 'featured-large' : '' }}" style="--delay: {{ $index * 90 }}ms">
                                    @if($img)
                                        <img src="{{ $img }}" alt="{{ $item->product->name }}" loading="lazy">
                                    @else
                                        <span class="category-gradient g-{{ ($index % 4) + 1 }}"></span>
                                    @endif
                                    <span class="featured-overlay"></span>
                                    <span class="featured-copy">
                                        <span class="eyebrow">{{ $item->product->brand->name ?? 'The Atelier' }}</span>
                                        <span class="featured-title">{{ $item->product->name }}</span>
                                        <span class="featured-price">{{ $store->money($item->current_price) }}</span>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif
            @break

        @case('best_sellers')
            @if($bestSellers->count())
                <section class="section section-products section-tinted">
                    <div class="container-fluid px-3 px-lg-5">
                        <div class="section-head reveal">
                            <div>
                                <p class="eyebrow">Most loved</p>
                                <h2 class="section-title">{{ $section->title ?: 'Best Sellers' }}</h2>
                            </div>
                            <a href="{{ route('shop.collection', 'best') }}" class="link-underline">View all <i class="bi bi-arrow-right"></i></a>
                        </div>
                        <div class="product-grid">
                            @foreach($bestSellers as $index => $item)
                                @include('shop.partials.product-card', ['item' => $item, 'index' => $index])
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif
            @break

        @case('volume_collections')
            @if($volumeProducts->count())
                <section class="section section-products">
                    <div class="container-fluid px-3 px-lg-5">
                        <div class="section-head reveal">
                            <div>
                                <p class="eyebrow">Volume edit</p>
                                <h2 class="section-title">{{ $section->title ?: 'Volume Collections' }}</h2>
                            </div>
                            <div class="section-head-actions">
                                <p class="section-sub d-none d-md-block">{{ $section->subtitle ?: 'Each volume carries its own price and availability.' }}</p>
                                <a href="{{ route('shop.collection', 'volume') }}" class="link-underline">View all <i class="bi bi-arrow-right"></i></a>
                            </div>
                        </div>
                        <div class="product-grid">
                            @foreach($volumeProducts as $index => $item)
                                @include('shop.partials.product-card', ['item' => $item, 'index' => $index])
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif
            @break

        @case('set_collections')
            @if($setProducts->count())
                <section class="section section-products section-tinted">
                    <div class="container-fluid px-3 px-lg-5">
                        <div class="section-head reveal">
                            <div>
                                <p class="eyebrow">Complete looks</p>
                                <h2 class="section-title">{{ $section->title ?: 'The Set Edit' }}</h2>
                            </div>
                            <div class="section-head-actions">
                                <p class="section-sub d-none d-md-block">{{ $section->subtitle ?: 'Buy the complete set or a single piece.' }}</p>
                                <a href="{{ route('shop.collection', 'set') }}" class="link-underline">View all <i class="bi bi-arrow-right"></i></a>
                            </div>
                        </div>
                        <div class="product-grid">
                            @foreach($setProducts as $index => $item)
                                @include('shop.partials.product-card', ['item' => $item, 'index' => $index])
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif
            @break

        @case('trending')
            @if($trending->count())
                <section class="section section-products">
                    <div class="container-fluid px-3 px-lg-5">
                        <div class="section-head reveal">
                            <div>
                                <p class="eyebrow">The mood</p>
                                <h2 class="section-title">{{ $section->title ?: 'Trending Now' }}</h2>
                            </div>
                            <a href="{{ route('shop.collection', 'trending') }}" class="link-underline">View all <i class="bi bi-arrow-right"></i></a>
                        </div>
                        <div class="product-grid">
                            @foreach($trending as $index => $item)
                                @include('shop.partials.product-card', ['item' => $item, 'index' => $index])
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif
            @break

        @case('promo')
            @if($promoBanners->count())
                <section class="section section-promo">
                    <div class="container-fluid px-3 px-lg-5">
                        <div class="promo-grid {{ $promoBanners->count() === 1 ? 'single' : '' }}">
                            @foreach($promoBanners as $index => $banner)
                                <a href="{{ $banner->button_link ?: route('shop.collection', 'sale') }}" class="promo-card reveal" style="--delay: {{ $index * 100 }}ms">
                                    @if($banner->image_url)
                                        <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" loading="lazy">
                                    @else
                                        <span class="promo-gradient p-{{ ($index % 3) + 1 }}"></span>
                                    @endif
                                    <span class="promo-copy">
                                        @if($banner->kicker)<span class="eyebrow">{{ $banner->kicker }}</span>@endif
                                        <span class="promo-title">{{ $banner->title }}</span>
                                        @if($banner->subtitle)<span class="promo-sub">{{ $banner->subtitle }}</span>@endif
                                        <span class="btn-lux light mt-3">{{ $banner->button_text ?: 'Discover' }}</span>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif
            @break

        @case('brand_story')
            <section class="section section-story">
                <div class="container-fluid px-3 px-lg-5">
                    <div class="story-grid">
                        <div class="story-image reveal">
                            @if($fallbackImage)
                                <img src="{{ $fallbackImage }}" alt="{{ $store->siteName() }}" loading="lazy">
                            @else
                                <span class="category-gradient g-2"></span>
                            @endif
                        </div>
                        <div class="story-copy reveal" style="--delay: 120ms">
                            <p class="eyebrow">The atelier</p>
                            <h2 class="section-title">{{ $section->title ?: 'Our Story' }}</h2>
                            <p class="story-lead">{{ $section->subtitle ?: 'Crafted with intention, worn with ease.' }}</p>
                            <p>{{ $store->get('ecom_about_text', 'We believe in clothing that earns its place — considered fabrics, precise cuts and a quiet confidence that lasts beyond the season. Each piece is selected to live in your wardrobe, not just for it.') }}</p>
                            <a href="{{ route('shop.about') }}" class="btn-lux">Discover the atelier</a>
                        </div>
                    </div>
                </div>
            </section>
            @break

        @case('testimonials')
            @if($testimonials->count())
                <section class="section section-testimonials section-tinted">
                    <div class="container-fluid px-3 px-lg-5">
                        <div class="section-head reveal text-center">
                            <div class="mx-auto">
                                <p class="eyebrow">Client notes</p>
                                <h2 class="section-title">{{ $section->title ?: 'Words From Our Clients' }}</h2>
                            </div>
                        </div>
                        <div class="testimonial-grid">
                            @foreach($testimonials as $index => $testimonial)
                                <figure class="testimonial-card reveal" style="--delay: {{ $index * 80 }}ms">
                                    <div class="testimonial-stars">
                                        @for($i = 1; $i <= 5; $i++)<i class="bi {{ $i <= $testimonial->rating ? 'bi-star-fill' : 'bi-star' }}"></i>@endfor
                                    </div>
                                    <blockquote>“{{ $testimonial->quote }}”</blockquote>
                                    <figcaption>
                                        @if($testimonial->image_url)<img src="{{ $testimonial->image_url }}" alt="{{ $testimonial->name }}" loading="lazy">@endif
                                        <span><strong>{{ $testimonial->name }}</strong><small>{{ $testimonial->designation }}</small></span>
                                    </figcaption>
                                </figure>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif
            @break

        @case('gallery')
            @if($gallery->count())
                <section class="section section-gallery">
                    <div class="container-fluid px-3 px-lg-5">
                        <div class="section-head reveal">
                            <div>
                                <p class="eyebrow">Social</p>
                                <h2 class="section-title">{{ $section->title ?: 'The Journal' }}</h2>
                            </div>
                            @if($store->get('ecom_instagram'))
                                <a href="{{ $store->get('ecom_instagram') }}" target="_blank" rel="noopener" class="link-underline">Follow us <i class="bi bi-instagram"></i></a>
                            @endif
                        </div>
                        <div class="gallery-grid">
                            @foreach($gallery as $index => $image)
                                <a href="{{ $image->link ?: ($store->get('ecom_instagram') ?: route('shop.index')) }}" class="gallery-item reveal" style="--delay: {{ $index * 60 }}ms" @if($image->link) target="_blank" rel="noopener" @endif>
                                    <img src="{{ $image->image_url }}" alt="{{ $image->title ?: $store->siteName() }}" loading="lazy">
                                    <span class="gallery-hover"><i class="bi bi-instagram"></i></span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif
            @break

        @case('newsletter')
            <section class="section section-newsletter">
                <div class="container-fluid px-3 px-lg-5">
                    <div class="newsletter-card reveal">
                        <div class="newsletter-copy">
                            <p class="eyebrow">Private list</p>
                            <h2>{{ $section->title ?: 'Join the Inner Circle' }}</h2>
                            <p>{{ $section->subtitle ?: 'Private previews and considered edits, delivered.' }}</p>
                        </div>
                        <form action="{{ route('shop.newsletter') }}" method="POST" class="newsletter-form" data-ajax-newsletter>
                            @csrf
                            <input type="email" name="email" placeholder="Your email address" required aria-label="Email address">
                            <button type="submit" class="btn-lux light">Subscribe</button>
                        </form>
                    </div>
                </div>
            </section>
            @break
    @endswitch
@endforeach
@endsection
