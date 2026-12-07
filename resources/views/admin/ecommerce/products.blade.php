@extends('admin.layouts.app')

@section('title', 'Website Product Publishing')

@section('content')
@include('admin.ecommerce.partials.nav')

<div class="row g-3 mb-4">
    @foreach([
        ['label' => 'All products', 'value' => $stats['total'], 'icon' => 'box-seam', 'color' => 'secondary'],
        ['label' => 'Published', 'value' => $stats['published'], 'icon' => 'globe2', 'color' => 'success'],
        ['label' => 'Featured', 'value' => $stats['featured'], 'icon' => 'star', 'color' => 'warning'],
        ['label' => 'Not published', 'value' => $stats['unpublished'], 'icon' => 'eye-slash', 'color' => 'danger'],
    ] as $card)
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold">{{ $card['label'] }}</div>
                        <div class="h4 fw-bold mb-0 mt-1">{{ $card['value'] }}</div>
                    </div>
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-{{ $card['color'] }} bg-opacity-10 text-{{ $card['color'] }}" style="width:42px;height:42px;">
                        <i class="bi bi-{{ $card['icon'] }}"></i>
                    </span>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <form method="GET" action="{{ route('admin.ecommerce.products') }}" class="col-lg-9">
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Search</label>
                        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Name or barcode">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Website status</label>
                        <select name="status" class="form-select">
                            <option value="">All</option>
                            <option value="published" @selected(request('status') === 'published')>Published</option>
                            <option value="unpublished" @selected(request('status') === 'unpublished')>Not published</option>
                            <option value="featured" @selected(request('status') === 'featured')>Featured</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Type</label>
                        <select name="type" class="form-select">
                            <option value="">All types</option>
                            <option value="normal" @selected(request('type') === 'normal')>Normal</option>
                            <option value="set" @selected(request('type') === 'set')>Set</option>
                            <option value="volume" @selected(request('type') === 'volume')>Volume</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-dark"><i class="bi bi-funnel me-1"></i> Filter</button>
                        <a href="{{ route('admin.ecommerce.products') }}" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </div>
            </form>
            <div class="col-lg-3 text-lg-end">
                <form method="POST" action="{{ route('admin.ecommerce.products.sync') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-dark"><i class="bi bi-arrow-repeat me-1"></i> Sync catalogue</button>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- External forms: avoids nesting forms inside the table --}}
<form id="bulkForm" method="POST" action="{{ route('admin.ecommerce.products.bulk') }}" class="d-none">@csrf</form>
@foreach($products as $product)
    <form id="toggle-{{ $product->id }}" action="{{ route('admin.ecommerce.products.toggle', $product) }}" method="POST" class="d-none">@csrf</form>
@endforeach

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between gap-2 py-3">
        <div class="d-flex align-items-center gap-2">
            <strong>Products</strong>
            <span class="text-muted small">({{ $products->total() }})</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <select name="action" form="bulkForm" class="form-select form-select-sm" style="width:auto;" required>
                <option value="">Bulk action…</option>
                <option value="publish">Publish to website</option>
                <option value="unpublish">Unpublish</option>
                <option value="feature">Mark featured</option>
                <option value="unfeature">Remove featured</option>
                <option value="new">Mark new arrival</option>
                <option value="best">Mark best seller</option>
                <option value="trending">Mark trending</option>
            </select>
            <button type="submit" form="bulkForm" class="btn btn-sm btn-dark" onclick="return confirm('Apply this bulk action to selected products?')">Apply</button>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:34px;"><input type="checkbox" class="form-check-input" onclick="document.querySelectorAll('.product-check').forEach(c=>c.checked=this.checked)"></th>
                    <th>Product</th>
                    <th>Type</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Website</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                    @php $ecom = $product->ecomProduct; @endphp
                    <tr>
                        <td><input type="checkbox" form="bulkForm" name="ids[]" value="{{ $product->id }}" class="form-check-input product-check"></td>
                        <td>
                            <div class="fw-semibold">{{ $product->name }}</div>
                            <div class="small text-muted">
                                {{ $product->category->name ?? '—' }} · {{ $product->brand->name ?? '—' }}
                                @if($product->barcode) · <code>{{ $product->barcode }}</code>@endif
                            </div>
                        </td>
                        <td>
                            @if($product->isSet())
                                <span class="badge text-bg-info text-dark">Set</span>
                            @elseif($product->isVolume())
                                <span class="badge text-bg-primary">Volume</span>
                            @else
                                <span class="badge text-bg-secondary">Normal</span>
                            @endif
                        </td>
                        <td>
                            <div>{{ number_format((float) ($ecom->current_price ?? $product->selling_price), 0) }}</div>
                            @if($ecom && $ecom->sale_price)
                                <small class="text-muted text-decoration-line-through">{{ number_format((float) $ecom->base_price, 0) }}</small>
                            @endif
                        </td>
                        <td>
                            <span class="badge text-bg-{{ $product->quantity > 0 ? 'success' : 'danger' }}">{{ (float) $product->quantity }} {{ $product->unit ?: 'pc' }}</span>
                        </td>
                        <td>
                            <div class="d-flex flex-column gap-1">
                                @if($ecom && $ecom->is_published)
                                    <span class="badge text-bg-success align-self-start">Published</span>
                                @else
                                    <span class="badge text-bg-secondary align-self-start">Hidden</span>
                                @endif
                                <div class="small text-muted d-flex flex-wrap gap-2">
                                    @if($ecom?->is_featured)<span><i class="bi bi-star-fill text-warning"></i> Featured</span>@endif
                                    @if($ecom?->is_new_arrival)<span><i class="bi bi-stars text-info"></i> New</span>@endif
                                    @if($ecom?->is_best_seller)<span><i class="bi bi-fire text-danger"></i> Best</span>@endif
                                    @if($ecom?->is_trending)<span><i class="bi bi-graph-up-arrow text-success"></i> Trending</span>@endif
                                </div>
                            </div>
                        </td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-1">
                                @if($ecom)
                                    <a href="{{ route('shop.product', $ecom->slug) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary" title="View on website">
                                        <i class="bi bi-box-arrow-up-right"></i>
                                    </a>
                                @endif
                                <button type="button" class="btn btn-sm btn-outline-dark" data-bs-toggle="collapse" data-bs-target="#edit-{{ $product->id }}">
                                    <i class="bi bi-pencil"></i> Edit
                                </button>
                                <button type="submit" form="toggle-{{ $product->id }}" class="btn btn-sm {{ $ecom?->is_published ? 'btn-outline-warning' : 'btn-outline-success' }}" title="{{ $ecom?->is_published ? 'Unpublish' : 'Publish' }}">
                                    <i class="bi bi-{{ $ecom?->is_published ? 'eye-slash' : 'globe2' }}"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr class="collapse" id="edit-{{ $product->id }}">
                        <td colspan="7" class="bg-light">
                            <form action="{{ route('admin.ecommerce.products.update', $product) }}" method="POST" enctype="multipart/form-data" class="p-3">
                                @csrf
                                @method('PUT')
                                <div class="row g-3">
                                    <div class="col-lg-5">
                                        <div class="row g-2">
                                            <div class="col-sm-6">
                                                <label class="form-label small fw-semibold">URL slug</label>
                                                <input type="text" name="slug" class="form-control form-control-sm" value="{{ $ecom->slug ?? '' }}" placeholder="{{ \Illuminate\Support\Str::slug($product->name) }}">
                                            </div>
                                            <div class="col-sm-3">
                                                <label class="form-label small fw-semibold">Website price</label>
                                                <input type="number" step="0.01" min="0" name="website_price" class="form-control form-control-sm" value="{{ $ecom->website_price ?? '' }}" placeholder="{{ (float) $product->selling_price }}">
                                            </div>
                                            <div class="col-sm-3">
                                                <label class="form-label small fw-semibold">Sale price</label>
                                                <input type="number" step="0.01" min="0" name="sale_price" class="form-control form-control-sm" value="{{ $ecom?->getRawOriginal('sale_price') ?? '' }}">
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label small fw-semibold">Website description</label>
                                                <textarea name="website_description" rows="3" class="form-control form-control-sm">{{ $ecom->website_description ?? '' }}</textarea>
                                            </div>
                                            <div class="col-sm-6">
                                                <label class="form-label small fw-semibold">SEO title</label>
                                                <input type="text" name="seo_title" class="form-control form-control-sm" value="{{ $ecom->seo_title ?? '' }}">
                                            </div>
                                            <div class="col-sm-6">
                                                <label class="form-label small fw-semibold">SEO description</label>
                                                <input type="text" name="seo_description" class="form-control form-control-sm" value="{{ $ecom->seo_description ?? '' }}">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-lg-4">
                                        <label class="form-label small fw-semibold">Images</label>
                                        <input type="file" name="images[]" multiple accept="image/*" class="form-control form-control-sm mb-2">
                                        @if($ecom && $ecom->images)
                                            <div class="d-flex flex-wrap gap-2">
                                                @foreach($ecom->images as $img)
                                                    <label class="border rounded p-1 text-center" style="width:64px;">
                                                        <img src="{{ asset('storage/' . $img) }}" alt="" style="width:56px;height:56px;object-fit:cover;" class="mb-1">
                                                        <span class="d-block small text-danger">
                                                            <input type="checkbox" name="remove_images[]" value="{{ $img }}"> remove
                                                        </span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        @else
                                            <small class="text-muted">No website images. The product image is used as fallback.</small>
                                        @endif
                                    </div>

                                    <div class="col-lg-3">
                                        <label class="form-label small fw-semibold">Sort order</label>
                                        <input type="number" min="0" name="sort_order" class="form-control form-control-sm mb-2" value="{{ $ecom->sort_order ?? 0 }}">
                                        <div class="d-grid gap-1">
                                            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_published" id="pub-{{ $product->id }}" value="1" @checked($ecom?->is_published)><label class="form-check-label small" for="pub-{{ $product->id }}">Published</label></div>
                                            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_featured" id="feat-{{ $product->id }}" value="1" @checked($ecom?->is_featured)><label class="form-check-label small" for="feat-{{ $product->id }}">Featured</label></div>
                                            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_new_arrival" id="new-{{ $product->id }}" value="1" @checked($ecom?->is_new_arrival)><label class="form-check-label small" for="new-{{ $product->id }}">New arrival</label></div>
                                            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_best_seller" id="best-{{ $product->id }}" value="1" @checked($ecom?->is_best_seller)><label class="form-check-label small" for="best-{{ $product->id }}">Best seller</label></div>
                                            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_trending" id="trend-{{ $product->id }}" value="1" @checked($ecom?->is_trending)><label class="form-check-label small" for="trend-{{ $product->id }}">Trending</label></div>
                                            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="allow_piece_sale" id="piece-{{ $product->id }}" value="1" @checked($ecom?->allow_piece_sale ?? true)><label class="form-check-label small" for="piece-{{ $product->id }}">Allow single-piece sale (sets)</label></div>
                                        </div>
                                        <button type="submit" class="btn btn-dark btn-sm w-100 mt-2"><i class="bi bi-check2 me-1"></i> Save product</button>
                                    </div>
                                </div>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-5">No products match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($products->hasPages())
        <div class="card-footer bg-white">{{ $products->links() }}</div>
    @endif
</div>
@endsection
