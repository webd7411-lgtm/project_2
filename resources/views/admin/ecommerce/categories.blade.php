@extends('admin.layouts.app')

@section('title', 'Website Categories')

@section('content')
@include('admin.ecommerce.partials.nav')

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <div>
            <strong>Website categories</strong>
            <div class="small text-muted">Presentation and visibility of your existing product categories on the storefront.</div>
        </div>
        <span class="badge text-bg-secondary">{{ $categories->count() }} categories</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Category</th>
                    <th>Slug</th>
                    <th>Products</th>
                    <th>Visibility</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $category)
                    @php $ecom = $category->ecomCategory; @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if($ecom && $ecom->image_url)
                                    <img src="{{ $ecom->image_url }}" alt="" style="width:40px;height:40px;object-fit:cover;" class="rounded">
                                @endif
                                <div>
                                    <div class="fw-semibold">{{ $category->name }}</div>
                                    <div class="small text-muted">{{ \Illuminate\Support\Str::limit($ecom->description ?? '', 60) ?: 'No description' }}</div>
                                </div>
                            </div>
                        </td>
                        <td><code>{{ $ecom->slug ?? '—' }}</code></td>
                        <td><span class="badge text-bg-light text-dark">{{ $category->products_count }}</span></td>
                        <td>
                            @if($ecom?->is_visible)
                                <span class="badge text-bg-success">Visible</span>
                            @else
                                <span class="badge text-bg-secondary">Hidden</span>
                            @endif
                        </td>
                        <td class="text-end">
                            @if($ecom)
                                <a href="{{ route('shop.category', $ecom->slug) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary"><i class="bi bi-box-arrow-up-right"></i></a>
                            @endif
                            <button type="button" class="btn btn-sm btn-outline-dark" data-bs-toggle="collapse" data-bs-target="#cat-{{ $category->id }}"><i class="bi bi-pencil"></i> Edit</button>
                        </td>
                    </tr>
                    <tr class="collapse" id="cat-{{ $category->id }}">
                        <td colspan="5" class="bg-light">
                            <form action="{{ route('admin.ecommerce.categories.update', $category) }}" method="POST" enctype="multipart/form-data" class="p-3">
                                @csrf
                                @method('PUT')
                                <div class="row g-3 align-items-end">
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">URL slug</label>
                                        <input type="text" name="slug" class="form-control form-control-sm" value="{{ $ecom->slug ?? '' }}">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small fw-semibold">Sort order</label>
                                        <input type="number" min="0" name="sort_order" class="form-control form-control-sm" value="{{ $ecom->sort_order ?? 0 }}">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">Image</label>
                                        <input type="file" name="image" accept="image/*" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="is_visible" id="vis-{{ $category->id }}" value="1" @checked($ecom?->is_visible ?? true)>
                                            <label class="form-check-label small" for="vis-{{ $category->id }}">Visible</label>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <button type="submit" class="btn btn-dark btn-sm w-100">Save</button>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Description</label>
                                        <textarea name="description" rows="2" class="form-control form-control-sm">{{ $ecom->description ?? '' }}</textarea>
                                    </div>
                                </div>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-5">No categories found. Add categories in the main product module first.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
