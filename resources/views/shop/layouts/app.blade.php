@php
    $store = $store ?? app(\App\Services\StorefrontService::class);
    $cartSummary = $cartSummary ?? ['count' => 0, 'count_label' => '0', 'items' => [], 'subtotal' => 0, 'discount' => 0, 'shipping' => 0, 'total' => 0, 'subtotal_label' => $store->money(0), 'discount_label' => $store->money(0), 'shipping_label' => 'Free', 'total_label' => $store->money(0), 'coupon' => null];
    $navCategories = $navCategories ?? $store->navCategories();
    $metaTitle = trim($__env->yieldContent('title')) ?: ($store->get('ecom_meta_title') ?: $store->siteName() . ' — ' . $store->tagline());
    $metaDescription = trim($__env->yieldContent('meta_description')) ?: ($store->get('ecom_meta_description') ?: $store->tagline());
    $ogImage = trim($__env->yieldContent('og_image')) ?: $store->logoUrl() ?: ($store->get('ecom_hero_image') ? asset('storage/' . $store->get('ecom_hero_image')) : null);
    $account = auth('ecom')->user();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $metaTitle)</title>
    <meta name="description" content="{{ $metaDescription }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $store->siteName() }}">
    <meta property="og:title" content="{{ trim($__env->yieldContent('title')) ?: $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endif
    <meta name="twitter:card" content="summary_large_image">
    @if($store->faviconUrl())<link rel="icon" href="{{ $store->faviconUrl() }}">@else<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">@endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400&family=Manrope:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/storefront.css') }}?v={{ file_exists(public_path('css/storefront.css')) ? filemtime(public_path('css/storefront.css')) : '1' }}">
    <style>
        :root {
            --ink: {{ $store->get('ecom_dark_color', '#1c1a17') }};
            --accent: {{ $store->get('ecom_accent_color', '#b08d57') }};
            --primary: {{ $store->get('ecom_primary_color', '#1c1a17') }};
            --cream: {{ $store->get('ecom_cream_color', '#f7f4ef') }};
        }
    </style>
    @stack('styles')
</head>
<body class="shop-body">
    <div class="page-loader" id="pageLoader" aria-hidden="true">
        <div class="loader-mark">{{ strtoupper(substr($store->siteName(), 0, 1)) }}</div>
        <div class="loader-line"><span></span></div>
        <div class="loader-word">{{ $store->siteName() }}</div>
    </div>

    <div class="scroll-progress" id="scrollProgress"></div>

    <div class="announcement-bar">
        <div class="container-fluid px-3 px-lg-5 d-flex align-items-center justify-content-between">
            <span class="announcement-left d-none d-md-inline">{{ $store->get('ecom_shipping_note', 'Complimentary delivery on considered orders') }}</span>
            <span class="announcement-center">{{ $store->get('ecom_announcement', 'New season — complimentary delivery over ' . $store->money(5000)) }}</span>
            <span class="announcement-right d-none d-md-inline">
                @if($store->get('ecom_contact_phone', $store->get('shop_phone')))
                    <i class="bi bi-telephone me-1"></i>{{ $store->get('ecom_contact_phone', $store->get('shop_phone')) }}
                @else
                    <a href="{{ route('shop.track') }}">Track your order</a>
                @endif
            </span>
        </div>
    </div>

    <header class="site-header" id="siteHeader">
        <div class="container-fluid px-3 px-lg-5">
            <div class="header-inner">
                <button class="icon-btn d-lg-none" type="button" data-mobile-menu aria-label="Open menu">
                    <i class="bi bi-list"></i>
                </button>

                <a href="{{ route('shop.home') }}" class="brand">
                    @if($store->logoUrl())
                        <img src="{{ $store->logoUrl() }}" alt="{{ $store->siteName() }}" class="brand-logo">
                    @else
                        <span class="brand-word">{{ $store->siteName() }}</span>
                    @endif
                </a>

                <nav class="desktop-nav d-none d-lg-flex" aria-label="Primary">
                    <a href="{{ route('shop.index') }}" class="{{ request()->routeIs('shop.index') ? 'active' : '' }}">Shop</a>
                    <a href="{{ route('shop.collection', 'new') }}" class="{{ request()->routeIs('shop.collection') && request()->route('type') === 'new' ? 'active' : '' }}">New In</a>
                    <div class="nav-mega">
                        <button type="button" class="nav-mega-trigger">Collections <i class="bi bi-chevron-down"></i></button>
                        <div class="mega-panel">
                            <div class="mega-grid">
                                <div>
                                    <p class="mega-label">Categories</p>
                                    <div class="mega-links">
                                        @foreach($navCategories->take(7) as $category)
                                            <a href="{{ route('shop.category', optional($category->ecomCategory)->slug ?? $category->id) }}">{{ $category->name }}</a>
                                        @endforeach
                                    </div>
                                </div>
                                <div>
                                    <p class="mega-label">Edits</p>
                                    <div class="mega-links">
                                        <a href="{{ route('shop.collection', 'featured') }}">Featured</a>
                                        <a href="{{ route('shop.collection', 'best') }}">Best Sellers</a>
                                        <a href="{{ route('shop.collection', 'volume') }}">Volume Collections</a>
                                        <a href="{{ route('shop.collection', 'set') }}">The Set Edit</a>
                                        <a href="{{ route('shop.collection', 'sale') }}">Sale</a>
                                    </div>
                                </div>
                                <div class="mega-feature d-none d-xl-block">
                                    <p class="mega-label">The Atelier</p>
                                    <p class="mega-copy">{{ $store->tagline() }}</p>
                                    <a href="{{ route('shop.about') }}" class="link-underline">Discover our story <i class="bi bi-arrow-right"></i></a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <a href="{{ route('shop.collection', 'sale') }}" class="nav-sale">Sale</a>
                    <a href="{{ route('shop.about') }}">Our Story</a>
                </nav>

                <div class="header-actions">
                    <button class="icon-btn" type="button" data-search-open aria-label="Search">
                        <i class="bi bi-search"></i>
                    </button>
                    <a class="icon-btn d-none d-sm-inline-flex" href="{{ $account ? route('shop.account.orders') : route('shop.account.login') }}" aria-label="Account">
                        <i class="bi bi-person"></i>
                    </a>
                    <button class="icon-btn cart-btn" type="button" data-cart-open aria-label="Open bag">
                        <i class="bi bi-bag"></i>
                        <span class="cart-count" id="cartCount">{{ $cartSummary['count_label'] }}</span>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <div class="mobile-menu" id="mobileMenu" aria-hidden="true">
        <div class="mobile-menu-head">
            <span class="brand-word">{{ $store->siteName() }}</span>
            <button class="icon-btn" type="button" data-mobile-close aria-label="Close menu"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="mobile-menu-body">
            <a href="{{ route('shop.index') }}">Shop All</a>
            <a href="{{ route('shop.collection', 'new') }}">New In</a>
            <a href="{{ route('shop.collection', 'best') }}">Best Sellers</a>
            <a href="{{ route('shop.collection', 'volume') }}">Volume Collections</a>
            <a href="{{ route('shop.collection', 'set') }}">The Set Edit</a>
            <a href="{{ route('shop.collection', 'sale') }}" class="text-accent">Sale</a>
            <div class="mobile-menu-divider"></div>
            <p class="mega-label">Categories</p>
            @foreach($navCategories as $category)
                <a href="{{ route('shop.category', optional($category->ecomCategory)->slug ?? $category->id) }}" class="mobile-sub">{{ $category->name }}</a>
            @endforeach
            <div class="mobile-menu-divider"></div>
            <a href="{{ $account ? route('shop.account.orders') : route('shop.account.login') }}">{{ $account ? 'My Account' : 'Sign In' }}</a>
            <a href="{{ route('shop.track') }}">Track Order</a>
            <a href="{{ route('shop.about') }}">Our Story</a>
            <a href="{{ route('shop.contact') }}">Contact</a>
        </div>
    </div>

    <div class="search-overlay" id="searchOverlay" aria-hidden="true">
        <button class="search-close" type="button" data-search-close aria-label="Close search"><i class="bi bi-x-lg"></i></button>
        <div class="search-inner">
            <p class="eyebrow">Search the atelier</p>
            <form action="{{ route('shop.search') }}" method="GET" class="search-form">
                <input type="search" name="q" placeholder="Search for pieces, volumes, brands…" autocomplete="off" aria-label="Search products">
                <button type="submit"><i class="bi bi-arrow-right"></i></button>
            </form>
            <div class="search-suggestions">
                <span>Popular</span>
                <a href="{{ route('shop.search', ['q' => 'lawn']) }}">Lawn</a>
                <a href="{{ route('shop.search', ['q' => 'set']) }}">Sets</a>
                <a href="{{ route('shop.collection', 'new') }}">New In</a>
                <a href="{{ route('shop.collection', 'sale') }}">Sale</a>
            </div>
        </div>
    </div>

    <div class="drawer-backdrop" id="drawerBackdrop"></div>

    <aside class="cart-drawer" id="cartDrawer" aria-hidden="true">
        <div class="cart-drawer-head">
            <div>
                <p class="eyebrow mb-1">Your selection</p>
                <h2 class="drawer-title">Shopping Bag <span id="drawerCount">({{ $cartSummary['count_label'] }})</span></h2>
            </div>
            <button class="icon-btn" type="button" data-cart-close aria-label="Close bag"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="cart-drawer-body" id="cartDrawerBody">
            @include('shop.partials.cart-drawer-body', ['summary' => $cartSummary])
        </div>
    </aside>

    <div class="toast-stack" id="toastStack" aria-live="polite"></div>

    <main class="site-main" id="siteMain">
        @if(session('success'))
            <div class="container-fluid px-3 px-lg-5 mt-3"><div class="shop-alert success"><i class="bi bi-check-circle"></i> {{ session('success') }}</div></div>
        @endif
        @if(session('error'))
            <div class="container-fluid px-3 px-lg-5 mt-3"><div class="shop-alert error"><i class="bi bi-exclamation-circle"></i> {{ session('error') }}</div></div>
        @endif
        @if($errors->any() && !request()->routeIs('shop.checkout*'))
            <div class="container-fluid px-3 px-lg-5 mt-3"><div class="shop-alert error"><i class="bi bi-exclamation-circle"></i> {{ $errors->first() }}</div></div>
        @endif

        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container-fluid px-3 px-lg-5">
            <div class="footer-top">
                <div class="footer-brand">
                    <span class="brand-word">{{ $store->siteName() }}</span>
                    <p>{{ $store->get('ecom_about_text', 'A modern atelier for considered clothing — designed to be worn, loved and kept.') }}</p>
                    <div class="footer-social">
                        @if($store->get('ecom_instagram'))<a href="{{ $store->get('ecom_instagram') }}" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram"></i></a>@endif
                        @if($store->get('ecom_facebook'))<a href="{{ $store->get('ecom_facebook') }}" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>@endif
                        @if($store->get('ecom_tiktok'))<a href="{{ $store->get('ecom_tiktok') }}" target="_blank" rel="noopener" aria-label="TikTok"><i class="bi bi-tiktok"></i></a>@endif
                        @if($store->get('ecom_whatsapp'))<a href="{{ $store->get('ecom_whatsapp') }}" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>@endif
                    </div>
                </div>

                <div class="footer-col">
                    <h4>Shop</h4>
                    <a href="{{ route('shop.index') }}">All Pieces</a>
                    <a href="{{ route('shop.collection', 'new') }}">New Arrivals</a>
                    <a href="{{ route('shop.collection', 'best') }}">Best Sellers</a>
                    <a href="{{ route('shop.collection', 'sale') }}">Sale</a>
                </div>

                <div class="footer-col">
                    <h4>Client Care</h4>
                    <a href="{{ route('shop.contact') }}">Contact</a>
                    <a href="{{ route('shop.track') }}">Track Order</a>
                    <a href="{{ route('shop.about') }}">Shipping & Returns</a>
                    <a href="{{ route('shop.account.login') }}">My Account</a>
                </div>

                <div class="footer-newsletter">
                    <h4>Join the inner circle</h4>
                    <p>Private previews, new arrivals and considered edits.</p>
                    <form action="{{ route('shop.newsletter') }}" method="POST" class="footer-form" data-ajax-newsletter>
                        @csrf
                        <input type="email" name="email" placeholder="Email address" required>
                        <button type="submit" aria-label="Subscribe"><i class="bi bi-arrow-right"></i></button>
                    </form>
                    <div class="footer-contact">
                        @if($store->get('ecom_contact_phone', $store->get('shop_phone')))<span><i class="bi bi-telephone"></i> {{ $store->get('ecom_contact_phone', $store->get('shop_phone')) }}</span>@endif
                        @if($store->get('ecom_contact_email', $store->get('shop_email')))<span><i class="bi bi-envelope"></i> {{ $store->get('ecom_contact_email', $store->get('shop_email')) }}</span>@endif
                    </div>
                </div>
            </div>

            <div class="footer-bottom">
                <span>&copy; {{ date('Y') }} {{ $store->siteName() }}. All rights reserved.</span>
                <div class="footer-bottom-links">
                    <a href="{{ route('shop.contact') }}">Privacy</a>
                    <a href="{{ route('shop.contact') }}">Terms</a>
                    <a href="{{ route('software') }}">Management</a>
                </div>
                <span class="footer-payments"><i class="bi bi-credit-card"></i> Secure checkout · Cash on Delivery · Bank Transfer</span>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        window.SHOP = {
            addUrl: @json(route('shop.cart.add')),
            updateUrl: @json(route('shop.cart.update')),
            removeUrl: @json(route('shop.cart.remove')),
            couponUrl: @json(route('shop.cart.coupon')),
            summaryUrl: @json(route('shop.cart.summary')),
            cartUrl: @json(route('shop.cart')),
            money: @json($store->currencySymbol())
        };
    </script>
    <script src="{{ asset('js/storefront.js') }}?v={{ file_exists(public_path('js/storefront.js')) ? filemtime(public_path('js/storefront.js')) : '1' }}"></script>
    @stack('scripts')
</body>
</html>
