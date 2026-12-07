@extends('admin.layouts.app')

@section('title', 'Website Settings')

@section('content')
@include('admin.ecommerce.partials.nav')

@php
    $v = fn ($key, $default = '') => \App\Models\Setting::getValue($key, $default);
@endphp

<form action="{{ route('admin.ecommerce.settings.update') }}" method="POST" enctype="multipart/form-data">
    @csrf

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Please review the highlighted fields.</strong>
            <ul class="mb-0 mt-1 small">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-shop text-primary me-2"></i>Store Identity</h6>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">Website name</label>
                            <input type="text" name="ecom_site_name" class="form-control" value="{{ old('ecom_site_name', $v('ecom_site_name', $v('shop_name', 'Ali Cut Peace'))) }}">
                            <small class="text-muted">Falls back to the shop name when empty.</small>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">Tagline</label>
                            <input type="text" name="ecom_tagline" class="form-control" value="{{ old('ecom_tagline', $v('ecom_tagline', $v('shop_tagline'))) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Announcement bar</label>
                            <input type="text" name="ecom_announcement" class="form-control" value="{{ old('ecom_announcement', $v('ecom_announcement')) }}" placeholder="New season — complimentary delivery over Rs. 5,000">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">SEO title</label>
                            <input type="text" name="ecom_meta_title" class="form-control" value="{{ old('ecom_meta_title', $v('ecom_meta_title')) }}">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">SEO description</label>
                            <input type="text" name="ecom_meta_description" class="form-control" value="{{ old('ecom_meta_description', $v('ecom_meta_description')) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">About text</label>
                            <textarea name="ecom_about_text" rows="3" class="form-control">{{ old('ecom_about_text', $v('ecom_about_text')) }}</textarea>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">Favicon</label>
                            <input type="file" name="ecom_favicon" class="form-control form-control-sm" accept="image/*">
                            @if($v('ecom_favicon'))
                                <small class="text-muted d-block mt-1">Current: {{ $v('ecom_favicon') }}</small>
                            @endif
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">Hero image</label>
                            <input type="file" name="ecom_hero_image" class="form-control form-control-sm" accept="image/*">
                            @if($v('ecom_hero_image'))
                                <small class="text-muted d-block mt-1">Current: {{ $v('ecom_hero_image') }}</small>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-palette text-primary me-2"></i>Theme & Hero Copy</h6>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">Hero kicker</label>
                            <input type="text" name="ecom_hero_kicker" class="form-control" value="{{ old('ecom_hero_kicker', $v('ecom_hero_kicker')) }}">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">Hero title</label>
                            <input type="text" name="ecom_hero_title" class="form-control" value="{{ old('ecom_hero_title', $v('ecom_hero_title')) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Hero subtitle</label>
                            <input type="text" name="ecom_hero_subtitle" class="form-control" value="{{ old('ecom_hero_subtitle', $v('ecom_hero_subtitle')) }}">
                        </div>
                        @foreach(['ecom_dark_color' => 'Ink / dark', 'ecom_accent_color' => 'Accent', 'ecom_primary_color' => 'Primary', 'ecom_cream_color' => 'Cream'] as $key => $label)
                            <div class="col-6 col-sm-3">
                                <label class="form-label fw-semibold small">{{ $label }}</label>
                                <input type="color" name="{{ $key }}" class="form-control form-control-color w-100" value="{{ old($key, $v($key, $key === 'ecom_accent_color' ? '#b08d57' : ($key === 'ecom_cream_color' ? '#f7f4ef' : '#1c1a17'))) }}">
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-truck text-primary me-2"></i>Shipping, Stock & Payments</h6>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">Flat shipping rate</label>
                            <input type="number" step="0.01" min="0" name="ecom_shipping_flat" class="form-control" value="{{ old('ecom_shipping_flat', $v('ecom_shipping_flat', 250)) }}">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">Free shipping over</label>
                            <input type="number" step="0.01" min="0" name="ecom_free_shipping_threshold" class="form-control" value="{{ old('ecom_free_shipping_threshold', $v('ecom_free_shipping_threshold', 0)) }}">
                            <small class="text-muted">0 disables free shipping.</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">City rates (JSON)</label>
                            <textarea name="ecom_city_shipping" rows="3" class="form-control font-monospace small" placeholder='{"Lahore": 200, "Karachi": 300}'>{{ old('ecom_city_shipping', $v('ecom_city_shipping')) }}</textarea>
                            <small class="text-muted">Keys must match city names exactly. Falls back to flat rate.</small>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">Stock reservation</label>
                            <select name="ecom_stock_reservation" class="form-select">
                                <option value="order" @selected($v('ecom_stock_reservation', 'order') === 'order')>Reserve when order is placed</option>
                                <option value="confirm" @selected($v('ecom_stock_reservation') === 'confirm')>Reserve when order is confirmed</option>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">Order notification email</label>
                            <input type="email" name="ecom_notify_email" class="form-control" value="{{ old('ecom_notify_email', $v('ecom_notify_email')) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Bank transfer details</label>
                            <textarea name="ecom_bank_details" rows="3" class="form-control">{{ old('ecom_bank_details', $v('ecom_bank_details')) }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Online payment note</label>
                            <textarea name="ecom_online_note" rows="2" class="form-control">{{ old('ecom_online_note', $v('ecom_online_note')) }}</textarea>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">Shipping note</label>
                            <input type="text" name="ecom_shipping_note" class="form-control" value="{{ old('ecom_shipping_note', $v('ecom_shipping_note')) }}">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">Return note</label>
                            <input type="text" name="ecom_return_note" class="form-control" value="{{ old('ecom_return_note', $v('ecom_return_note')) }}">
                        </div>
                        <div class="col-12">
                            <div class="d-flex flex-wrap gap-4 pt-1">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="ecom_cod_enabled" id="codEnabled" value="1" @checked((string) $v('ecom_cod_enabled', '1') === '1')>
                                    <label class="form-check-label small fw-semibold" for="codEnabled">Cash on delivery</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="ecom_bank_enabled" id="bankEnabled" value="1" @checked((string) $v('ecom_bank_enabled', '1') === '1')>
                                    <label class="form-check-label small fw-semibold" for="bankEnabled">Bank transfer</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="ecom_online_enabled" id="onlineEnabled" value="1" @checked((string) $v('ecom_online_enabled', '0') === '1')>
                                    <label class="form-check-label small fw-semibold" for="onlineEnabled">Online payment</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="ecom_auto_publish" id="autoPublish" value="1" @checked((string) $v('ecom_auto_publish', '1') === '1')>
                                    <label class="form-check-label small fw-semibold" for="autoPublish">Auto-publish new products</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-telephone text-primary me-2"></i>Contact & Social</h6>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">Contact email</label>
                            <input type="email" name="ecom_contact_email" class="form-control" value="{{ old('ecom_contact_email', $v('ecom_contact_email', $v('shop_email'))) }}">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">Contact phone</label>
                            <input type="text" name="ecom_contact_phone" class="form-control" value="{{ old('ecom_contact_phone', $v('ecom_contact_phone', $v('shop_phone'))) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Address</label>
                            <input type="text" name="ecom_contact_address" class="form-control" value="{{ old('ecom_contact_address', $v('ecom_contact_address', $v('shop_address'))) }}">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">Instagram URL</label>
                            <input type="url" name="ecom_instagram" class="form-control" value="{{ old('ecom_instagram', $v('ecom_instagram')) }}">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">Facebook URL</label>
                            <input type="url" name="ecom_facebook" class="form-control" value="{{ old('ecom_facebook', $v('ecom_facebook')) }}">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">TikTok URL</label>
                            <input type="url" name="ecom_tiktok" class="form-control" value="{{ old('ecom_tiktok', $v('ecom_tiktok')) }}">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">YouTube URL</label>
                            <input type="url" name="ecom_youtube" class="form-control" value="{{ old('ecom_youtube', $v('ecom_youtube')) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">WhatsApp link or number</label>
                            <input type="text" name="ecom_whatsapp" class="form-control" value="{{ old('ecom_whatsapp', $v('ecom_whatsapp')) }}" placeholder="https://wa.me/923001234567">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-4 mb-5">
        <a href="{{ url('/') }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">
            <i class="bi bi-box-arrow-up-right me-1"></i> Preview website
        </a>
        <button type="submit" class="btn btn-dark px-4">
            <i class="bi bi-check2-circle me-1"></i> Save settings
        </button>
    </div>
</form>
@endsection
