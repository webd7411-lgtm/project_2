@extends('admin.layouts.app')

@section('title', 'Homepage & Content')

@section('content')
@include('admin.ecommerce.partials.nav')

<ul class="nav nav-pills gap-2 mb-4" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-banners" type="button"><i class="bi bi-images me-1"></i> Banners</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-sections" type="button"><i class="bi bi-layout-text-window me-1"></i> Homepage sections</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-testimonials" type="button"><i class="bi bi-chat-quote me-1"></i> Testimonials</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-gallery" type="button"><i class="bi bi-instagram me-1"></i> Gallery</button></li>
</ul>

<div class="tab-content">
    {{-- Banners --}}
    <div class="tab-pane fade show active" id="tab-banners">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3"><strong><i class="bi bi-plus-circle me-1"></i> Add banner</strong></div>
                    <div class="card-body">
                        <form action="{{ route('admin.ecommerce.banners.store') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Type</label>
                                    <select name="type" class="form-select form-select-sm" required>
                                        <option value="hero">Hero</option>
                                        <option value="promo">Promo</option>
                                        <option value="editorial">Editorial</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Position</label>
                                    <input type="text" name="position" class="form-control form-control-sm" value="home">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Title</label>
                                    <input type="text" name="title" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Kicker</label>
                                    <input type="text" name="kicker" class="form-control form-control-sm">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Subtitle</label>
                                    <input type="text" name="subtitle" class="form-control form-control-sm">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Button text</label>
                                    <input type="text" name="button_text" class="form-control form-control-sm">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Button link</label>
                                    <input type="text" name="button_link" class="form-control form-control-sm" placeholder="/shop">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Theme</label>
                                    <select name="theme" class="form-select form-select-sm">
                                        <option value="">Default</option>
                                        <option value="light">Light</option>
                                        <option value="dark">Dark</option>
                                        <option value="sand">Sand</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Sort order</label>
                                    <input type="number" min="0" name="sort_order" class="form-control form-control-sm" value="0">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Image</label>
                                    <input type="file" name="image" accept="image/*" class="form-control form-control-sm">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Mobile image (optional)</label>
                                    <input type="file" name="mobile_image" accept="image/*" class="form-control form-control-sm">
                                </div>
                                <div class="col-12">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="newBannerActive" value="1" checked>
                                        <label class="form-check-label small" for="newBannerActive">Active</label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-dark btn-sm w-100">Create banner</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3"><strong>Existing banners</strong></div>
                    <div class="accordion accordion-flush" id="bannerAccordion">
                        @forelse($banners as $banner)
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#banner-{{ $banner->id }}">
                                        <span class="badge text-bg-light text-dark me-2">{{ ucfirst($banner->type) }}</span>
                                        <span class="fw-semibold">{{ $banner->title }}</span>
                                        <span class="ms-auto me-3 badge text-bg-{{ $banner->is_active ? 'success' : 'secondary' }}">{{ $banner->is_active ? 'Active' : 'Hidden' }}</span>
                                    </button>
                                </h2>
                                <div id="banner-{{ $banner->id }}" class="accordion-collapse collapse" data-bs-parent="#bannerAccordion">
                                    <div class="accordion-body">
                                        <form action="{{ route('admin.ecommerce.banners.update', $banner) }}" method="POST" enctype="multipart/form-data">
                                            @csrf
                                            @method('PUT')
                                            <div class="row g-2">
                                                <div class="col-md-3">
                                                    <label class="form-label small fw-semibold">Type</label>
                                                    <select name="type" class="form-select form-select-sm">
                                                        @foreach(['hero' => 'Hero', 'promo' => 'Promo', 'editorial' => 'Editorial'] as $val => $label)
                                                            <option value="{{ $val }}" @selected($banner->type === $val)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label small fw-semibold">Position</label>
                                                    <input type="text" name="position" class="form-control form-control-sm" value="{{ $banner->position }}">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label small fw-semibold">Sort order</label>
                                                    <input type="number" min="0" name="sort_order" class="form-control form-control-sm" value="{{ $banner->sort_order }}">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label small fw-semibold">Theme</label>
                                                    <select name="theme" class="form-select form-select-sm">
                                                        <option value="">Default</option>
                                                        @foreach(['light', 'dark', 'sand'] as $theme)
                                                            <option value="{{ $theme }}" @selected($banner->theme === $theme)>{{ ucfirst($theme) }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold">Title</label>
                                                    <input type="text" name="title" class="form-control form-control-sm" value="{{ $banner->title }}" required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold">Kicker</label>
                                                    <input type="text" name="kicker" class="form-control form-control-sm" value="{{ $banner->kicker }}">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold">Subtitle</label>
                                                    <input type="text" name="subtitle" class="form-control form-control-sm" value="{{ $banner->subtitle }}">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label small fw-semibold">Button text</label>
                                                    <input type="text" name="button_text" class="form-control form-control-sm" value="{{ $banner->button_text }}">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label small fw-semibold">Button link</label>
                                                    <input type="text" name="button_link" class="form-control form-control-sm" value="{{ $banner->button_link }}">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold">Replace image</label>
                                                    <input type="file" name="image" accept="image/*" class="form-control form-control-sm">
                                                    @if($banner->image_url)<img src="{{ $banner->image_url }}" alt="" class="mt-2 rounded" style="height:56px;">@endif
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold">Replace mobile image</label>
                                                    <input type="file" name="mobile_image" accept="image/*" class="form-control form-control-sm">
                                                    <div class="form-check form-switch mt-2">
                                                        <input class="form-check-input" type="checkbox" name="is_active" id="banner-active-{{ $banner->id }}" value="1" @checked($banner->is_active)>
                                                        <label class="form-check-label small" for="banner-active-{{ $banner->id }}">Active</label>
                                                    </div>
                                                </div>
                                                <div class="col-12 d-flex gap-2">
                                                    <button type="submit" class="btn btn-dark btn-sm">Save banner</button>
                                                </div>
                                            </div>
                                        </form>
                                        <form action="{{ route('admin.ecommerce.banners.destroy', $banner) }}" method="POST" class="mt-2" onsubmit="return confirm('Delete this banner?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i> Delete banner</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="p-4 text-muted">No banners yet. The homepage falls back to product imagery and gradients.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Sections --}}
    <div class="tab-pane fade" id="tab-sections">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <strong>Homepage sections</strong>
                <div class="small text-muted">Control the order, copy and visibility of each homepage block.</div>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach($sections as $section)
                        <div class="col-md-6">
                            <form action="{{ route('admin.ecommerce.sections.update', $section) }}" method="POST" class="border rounded p-3 h-100">
                                @csrf
                                @method('PUT')
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <code class="fw-bold">{{ $section->key }}</code>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="section-active-{{ $section->id }}" value="1" @checked($section->is_active)>
                                        <label class="form-check-label small" for="section-active-{{ $section->id }}">Active</label>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Title</label>
                                    <input type="text" name="title" class="form-control form-control-sm" value="{{ $section->title }}">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Subtitle</label>
                                    <input type="text" name="subtitle" class="form-control form-control-sm" value="{{ $section->subtitle }}">
                                </div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">Item limit</label>
                                        <input type="number" min="1" max="24" name="limit_count" class="form-control form-control-sm" value="{{ $section->limit_count }}">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">Sort order</label>
                                        <input type="number" min="0" name="sort_order" class="form-control form-control-sm" value="{{ $section->sort_order }}">
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-dark btn-sm w-100 mt-3">Save section</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Testimonials --}}
    <div class="tab-pane fade" id="tab-testimonials">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3"><strong>Add testimonial</strong></div>
                    <div class="card-body">
                        <form action="{{ route('admin.ecommerce.testimonials.store') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="row g-2">
                                <div class="col-12"><label class="form-label small fw-semibold">Name</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                                <div class="col-12"><label class="form-label small fw-semibold">Designation</label><input type="text" name="designation" class="form-control form-control-sm"></div>
                                <div class="col-12"><label class="form-label small fw-semibold">Quote</label><textarea name="quote" rows="3" class="form-control form-control-sm" required></textarea></div>
                                <div class="col-6"><label class="form-label small fw-semibold">Rating</label><input type="number" min="1" max="5" name="rating" class="form-control form-control-sm" value="5"></div>
                                <div class="col-6"><label class="form-label small fw-semibold">Sort</label><input type="number" min="0" name="sort_order" class="form-control form-control-sm" value="0"></div>
                                <div class="col-12"><label class="form-label small fw-semibold">Photo</label><input type="file" name="image" accept="image/*" class="form-control form-control-sm"></div>
                                <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" id="newTestiActive" value="1" checked><label class="form-check-label small" for="newTestiActive">Active</label></div></div>
                                <div class="col-12"><button type="submit" class="btn btn-dark btn-sm w-100">Add testimonial</button></div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3"><strong>Testimonials</strong></div>
                    <div class="accordion accordion-flush" id="testiAccordion">
                        @forelse($testimonials as $testimonial)
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#testi-{{ $testimonial->id }}">
                                        <span class="fw-semibold">{{ $testimonial->name }}</span>
                                        <span class="ms-2 text-warning small">{{ str_repeat('★', (int) $testimonial->rating) }}</span>
                                        <span class="ms-auto me-3 badge text-bg-{{ $testimonial->is_active ? 'success' : 'secondary' }}">{{ $testimonial->is_active ? 'Active' : 'Hidden' }}</span>
                                    </button>
                                </h2>
                                <div id="testi-{{ $testimonial->id }}" class="accordion-collapse collapse" data-bs-parent="#testiAccordion">
                                    <div class="accordion-body">
                                        <form action="{{ route('admin.ecommerce.testimonials.update', $testimonial) }}" method="POST" enctype="multipart/form-data">
                                            @csrf
                                            @method('PUT')
                                            <div class="row g-2">
                                                <div class="col-md-6"><label class="form-label small fw-semibold">Name</label><input type="text" name="name" class="form-control form-control-sm" value="{{ $testimonial->name }}" required></div>
                                                <div class="col-md-6"><label class="form-label small fw-semibold">Designation</label><input type="text" name="designation" class="form-control form-control-sm" value="{{ $testimonial->designation }}"></div>
                                                <div class="col-12"><label class="form-label small fw-semibold">Quote</label><textarea name="quote" rows="3" class="form-control form-control-sm" required>{{ $testimonial->quote }}</textarea></div>
                                                <div class="col-md-3"><label class="form-label small fw-semibold">Rating</label><input type="number" min="1" max="5" name="rating" class="form-control form-control-sm" value="{{ $testimonial->rating }}"></div>
                                                <div class="col-md-3"><label class="form-label small fw-semibold">Sort</label><input type="number" min="0" name="sort_order" class="form-control form-control-sm" value="{{ $testimonial->sort_order }}"></div>
                                                <div class="col-md-3"><label class="form-label small fw-semibold">Photo</label><input type="file" name="image" accept="image/*" class="form-control form-control-sm"></div>
                                                <div class="col-md-3 d-flex align-items-end"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" id="testi-active-{{ $testimonial->id }}" value="1" @checked($testimonial->is_active)><label class="form-check-label small" for="testi-active-{{ $testimonial->id }}">Active</label></div></div>
                                                <div class="col-12"><button type="submit" class="btn btn-dark btn-sm">Save testimonial</button></div>
                                            </div>
                                        </form>
                                        <form action="{{ route('admin.ecommerce.testimonials.destroy', $testimonial) }}" method="POST" class="mt-2" onsubmit="return confirm('Delete this testimonial?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i> Delete</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="p-4 text-muted">No testimonials yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Gallery --}}
    <div class="tab-pane fade" id="tab-gallery">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3"><strong>Add gallery image</strong></div>
                    <div class="card-body">
                        <form action="{{ route('admin.ecommerce.gallery.store') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="row g-2">
                                <div class="col-12"><label class="form-label small fw-semibold">Title</label><input type="text" name="title" class="form-control form-control-sm"></div>
                                <div class="col-12"><label class="form-label small fw-semibold">Link (optional)</label><input type="text" name="link" class="form-control form-control-sm" placeholder="https://instagram.com/…"></div>
                                <div class="col-6"><label class="form-label small fw-semibold">Sort</label><input type="number" min="0" name="sort_order" class="form-control form-control-sm" value="0"></div>
                                <div class="col-6 d-flex align-items-end"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" id="newGalleryActive" value="1" checked><label class="form-check-label small" for="newGalleryActive">Active</label></div></div>
                                <div class="col-12"><label class="form-label small fw-semibold">Image</label><input type="file" name="image" accept="image/*" class="form-control form-control-sm" required></div>
                                <div class="col-12"><button type="submit" class="btn btn-dark btn-sm w-100">Add image</button></div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3"><strong>Gallery</strong></div>
                    <div class="card-body">
                        <div class="row g-3">
                            @forelse($gallery as $image)
                                <div class="col-6 col-md-4">
                                    <div class="border rounded p-2 h-100 d-flex flex-column">
                                        <img src="{{ $image->image_url }}" alt="{{ $image->title }}" style="width:100%;aspect-ratio:1;object-fit:cover;" class="rounded mb-2">
                                        <div class="small fw-semibold text-truncate">{{ $image->title ?: 'Untitled' }}</div>
                                        <div class="small text-muted mb-2">Sort {{ $image->sort_order }} · {{ $image->is_active ? 'Active' : 'Hidden' }}</div>
                                        <form action="{{ route('admin.ecommerce.gallery.destroy', $image) }}" method="POST" class="mt-auto" onsubmit="return confirm('Remove this image?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm w-100">Remove</button>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <div class="col-12 text-muted">No gallery images yet.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
