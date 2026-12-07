@extends('shop.layouts.app')

@section('title', 'Our Story — ' . $store->siteName())

@section('content')
@php $aboutImage = $store->get('ecom_about_image'); @endphp
<section class="page-hero tall">
    <div class="container-fluid px-3 px-lg-5">
        <div class="page-hero-inner reveal">
            <p class="eyebrow">The atelier</p>
            <h1>{{ $store->siteName() }}</h1>
            <p>{{ $store->tagline() }}</p>
        </div>
    </div>
</section>

<section class="section">
    <div class="container-fluid px-3 px-lg-5">
        <div class="story-grid">
            <div class="story-copy reveal">
                <p class="eyebrow">Our philosophy</p>
                <h2 class="section-title">Considered clothing, quietly confident.</h2>
                <p>{{ $store->get('ecom_about_text', 'We believe in clothing that earns its place — considered fabrics, precise cuts and a quiet confidence that lasts beyond the season. Each piece is selected to live in your wardrobe, not just for it.') }}</p>
                <p>Our edit brings together everyday essentials and occasion pieces, chosen for their fabric, finish and fit. We work closely with the atelier and our production partners to keep quality consistent, and we keep our collections small enough to care about every piece.</p>
            </div>
            <div class="story-image reveal" style="--delay: 100ms">
                @if($aboutImage)
                    <img src="{{ asset('storage/' . $aboutImage) }}" alt="{{ $store->siteName() }} atelier" loading="lazy">
                @else
                    <span class="category-gradient g-2"></span>
                @endif
            </div>
        </div>
    </div>
</section>

<section class="section section-tinted">
    <div class="container-fluid px-3 px-lg-5">
        <div class="value-grid">
            <div class="value-card reveal"><span class="value-number">01</span><h3>Considered design</h3><p>Every piece is selected for cut, fabric and longevity — not for a passing trend.</p></div>
            <div class="value-card reveal" style="--delay: 80ms"><span class="value-number">02</span><h3>Honest quality</h3><p>We work with trusted mills and ateliers, and we inspect what we sell.</p></div>
            <div class="value-card reveal" style="--delay: 160ms"><span class="value-number">03</span><h3>Personal service</h3><p>Real people, considered advice and a straightforward returns process.</p></div>
        </div>
    </div>
</section>

<section class="section section-newsletter">
    <div class="container-fluid px-3 px-lg-5">
        <div class="newsletter-card reveal">
            <div class="newsletter-copy">
                <p class="eyebrow">Private list</p>
                <h2>Join the inner circle</h2>
                <p>Private previews and considered edits, delivered.</p>
            </div>
            <form action="{{ route('shop.newsletter') }}" method="POST" class="newsletter-form" data-ajax-newsletter>
                @csrf
                <input type="email" name="email" placeholder="Your email address" required aria-label="Email address">
                <button type="submit" class="btn-lux light">Subscribe</button>
            </form>
        </div>
    </div>
</section>
@endsection
