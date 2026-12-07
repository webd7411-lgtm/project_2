@extends('shop.layouts.app')

@section('title', $title . ' — ' . $store->siteName())
@section('meta_description', $activeCategory?->description ?: 'Explore ' . $title . ' at ' . $store->siteName() . '. ' . $store->tagline())

@section('content')
<section class="page-hero">
    <div class="container-fluid px-3 px-lg-5">
        <div class="page-hero-inner reveal">
            <p class="eyebrow">{{ $activeCategory ? 'Category' : 'The collection' }}</p>
            <h1>{{ $title }}</h1>
            <p>{{ $activeCategory?->description ?: 'Considered pieces, presented with intention. Filter the collection to find your signature.' }}</p>
        </div>
    </div>
</section>

<section class="section section-listing">
    <div class="container-fluid px-3 px-lg-5">
        <div class="listing-toolbar reveal">
            <button class="filter-toggle" type="button" data-filter-toggle><i class="bi bi-sliders"></i> Filters</button>
            <span class="result-count">{{ $products->total() }} {{ \Illuminate\Support\Str::plural('piece', $products->total()) }}</span>
            <div class="listing-sort">
                <label for="sortSelect">Sort</label>
                <select id="sortSelect" form="filterForm" name="sort" onchange="document.getElementById('filterForm').submit()">
                    <option value="newest" @selected(request('sort') === 'newest')>Newest</option>
                    <option value="price_asc" @selected(request('sort') === 'price_asc')>Price: low to high</option>
                    <option value="price_desc" @selected(request('sort') === 'price_desc')>Price: high to low</option>
                    <option value="best_selling" @selected(request('sort') === 'best_selling')>Best selling</option>
                    <option value="name" @selected(request('sort') === 'name')>Name</option>
                </select>
            </div>
        </div>

        <div class="listing-layout">
            <aside class="filter-panel" id="filterPanel">
                <div class="filter-panel-head">
                    <h2>Filters</h2>
                    <a href="{{ route('shop.index') }}" class="filter-clear">Clear all</a>
                </div>
                <form method="GET" action="{{ url()->current() }}" id="filterForm">
                    @if(request('q'))<input type="hidden" name="q" value="{{ request('q') }}">@endif
                    <input type="hidden" name="sort" value="{{ request('sort', 'newest') }}">

                    <div class="filter-group">
                        <h3>Category</h3>
                        <div class="filter-links">
                            @foreach($categories as $category)
                                @php $ecomCat = $category->ecomCategory; @endphp
                                @if($ecomCat)
                                    <a href="{{ route('shop.category', $ecomCat->slug) }}" class="{{ $activeCategory && $activeCategory->id === $ecomCat->id ? 'active' : '' }}">
                                        {{ $category->name }} <span>{{ $category->products_count }}</span>
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <div class="filter-group">
                        <h3>Brand</h3>
                        <select name="brand" class="filter-select">
                            <option value="">All brands</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}" @selected((string) request('brand') === (string) $brand->id)>{{ $brand->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="filter-group">
                        <h3>Product type</h3>
                        <div class="filter-chips">
                            <label><input type="radio" name="type" value="" @checked(!request('type'))><span>All</span></label>
                            <label><input type="radio" name="type" value="normal" @checked(request('type') === 'normal')><span>Normal</span></label>
                            <label><input type="radio" name="type" value="set" @checked(request('type') === 'set')><span>Set</span></label>
                            <label><input type="radio" name="type" value="volume" @checked(request('type') === 'volume')><span>Volume</span></label>
                        </div>
                    </div>

                    @if($volumes->count())
                        <div class="filter-group">
                            <h3>Volume</h3>
                            <select name="volume" class="filter-select">
                                <option value="">All volumes</option>
                                @foreach($volumes as $volume)
                                    <option value="{{ $volume }}" @selected(request('volume') === $volume)>{{ $volume }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="filter-group">
                        <h3>Price</h3>
                        <div class="filter-price">
                            <input type="number" name="min_price" min="0" placeholder="{{ (int) ($priceRange->min_price ?? 0) }}" value="{{ request('min_price') }}" aria-label="Minimum price">
                            <span>—</span>
                            <input type="number" name="max_price" min="0" placeholder="{{ (int) ($priceRange->max_price ?? 0) }}" value="{{ request('max_price') }}" aria-label="Maximum price">
                        </div>
                    </div>

                    <div class="filter-group">
                        <h3>Availability</h3>
                        <div class="filter-chips">
                            <label><input type="radio" name="availability" value="" @checked(!request('availability'))><span>All</span></label>
                            <label><input type="radio" name="availability" value="in_stock" @checked(request('availability') === 'in_stock')><span>In stock</span></label>
                            <label><input type="radio" name="availability" value="out_of_stock" @checked(request('availability') === 'out_of_stock')><span>Sold out</span></label>
                        </div>
                    </div>

                    <button type="submit" class="btn-lux w-100">Apply filters</button>
                </form>
            </aside>

            <div class="listing-results">
                @if($products->count())
                    <div class="product-grid">
                        @foreach($products as $index => $item)
                            @include('shop.partials.product-card', ['item' => $item, 'index' => $index])
                        @endforeach
                    </div>
                    {{ $products->links('shop.partials.pagination') }}
                @else
                    <div class="empty-state">
                        <i class="bi bi-search"></i>
                        <h2>Nothing matches yet</h2>
                        <p>Try adjusting your filters, or explore the full collection.</p>
                        <a href="{{ route('shop.index') }}" class="btn-lux">View all pieces</a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
