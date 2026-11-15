@extends('admin.layouts.app')

@section('title', 'Shop Settings')

@section('content')
<div class="container-fluid px-2 px-md-3">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-gear-wide-connected text-primary me-2"></i>Shop Settings</h4>
            <p class="text-muted small mb-0">Configure your shop identity, logo, billing details and invoice printing settings.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>

    <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="row g-4">
            <!-- 1. Shop Identity & Logo -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-shop text-primary me-2"></i>Shop Identity & Branding</h6>
                    </div>
                    <div class="card-body p-4">
                        <!-- Logo Upload & Preview -->
                        <div class="mb-4 text-center text-sm-start d-sm-flex align-items-center gap-4">
                            @php 
                                $logoPath = \App\Models\Setting::getValue('shop_logo'); 
                                $hasLogo = $logoPath && file_exists(public_path('storage/' . $logoPath));
                            @endphp
                            <div class="logo-preview-box mx-auto mx-sm-0 mb-3 mb-sm-0 d-flex align-items-center justify-content-center bg-light rounded-3 border p-2" style="width: 110px; height: 110px; flex-shrink: 0;">
                                <img id="logoPreviewImg" src="{{ $hasLogo ? asset('storage/' . $logoPath) : '' }}" alt="Shop Logo" class="{{ $hasLogo ? '' : 'd-none' }}" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                <div id="logoPlaceholder" class="{{ $hasLogo ? 'd-none' : '' }} text-center text-muted">
                                    <i class="bi bi-image fs-1 d-block text-secondary"></i>
                                    <small style="font-size: 10px;">No Logo</small>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <label class="form-label fw-semibold small">Shop Logo</label>
                                <input type="file" name="shop_logo" id="shopLogoInput" class="form-control form-control-sm mb-2" accept="image/*">
                                <small class="text-muted d-block" style="font-size: 11px;">Recommended: PNG, JPG, or SVG (Max 3MB). Transparent background works best on dark navbar.</small>
                                @if($hasLogo)
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="removeLogoCheck">
                                    <label class="form-check-label text-danger small" for="removeLogoCheck">
                                        <i class="bi bi-trash me-1"></i> Remove current logo
                                    </label>
                                </div>
                                @endif
                            </div>
                        </div>

                        <!-- Shop Name -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Shop Name <span class="text-danger">*</span></label>
                            <input type="text" name="shop_name" class="form-control" value="{{ \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace') }}" placeholder="e.g. Ali Cut Peace" required>
                            <small class="text-muted">Shows on the navbar, mobile sidebar, receipts, and reports.</small>
                        </div>

                        <!-- Tagline / Slogan -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Shop Tagline / Slogan</label>
                            <input type="text" name="shop_tagline" class="form-control" value="{{ \App\Models\Setting::getValue('shop_tagline', 'Premium Cloth Shop') }}" placeholder="e.g. Premium Cloth Shop & Wholesale Dealer">
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Contact & Address -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-geo-alt text-primary me-2"></i>Contact & Location</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold small">Primary Phone</label>
                                <input type="text" name="shop_phone" class="form-control" value="{{ \App\Models\Setting::getValue('shop_phone', '') }}" placeholder="e.g. +92-300-1234567">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold small">Secondary Phone / WhatsApp</label>
                                <input type="text" name="shop_phone_alt" class="form-control" value="{{ \App\Models\Setting::getValue('shop_phone_alt', '') }}" placeholder="e.g. +92-321-7654321">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold small">Shop Email</label>
                                <input type="email" name="shop_email" class="form-control" value="{{ \App\Models\Setting::getValue('shop_email', '') }}" placeholder="e.g. info@alicutpeace.com">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold small">Shop Address</label>
                                <textarea name="shop_address" class="form-control" rows="3" placeholder="Shop #, Street / Bazar, City, Pakistan">{{ \App\Models\Setting::getValue('shop_address', '') }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Currency, Financials & Tax -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-cash-stack text-primary me-2"></i>Currency & Tax Settings</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold small">Currency Code <span class="text-danger">*</span></label>
                                <input type="text" name="currency" class="form-control" value="{{ \App\Models\Setting::getValue('currency', 'PKR') }}" placeholder="e.g. PKR, USD, AED" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold small">Currency Symbol</label>
                                <input type="text" name="currency_symbol" class="form-control" value="{{ \App\Models\Setting::getValue('currency_symbol', 'Rs.') }}" placeholder="e.g. Rs., $, د.إ">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold small">Default Tax Rate (%)</label>
                                <input type="number" step="0.01" name="tax_rate" class="form-control" value="{{ \App\Models\Setting::getValue('tax_rate', '0') }}" placeholder="0">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold small">NTN / Tax Registration Number</label>
                                <input type="text" name="shop_ntn" class="form-control" value="{{ \App\Models\Setting::getValue('shop_ntn', '') }}" placeholder="e.g. 1234567-8">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. Invoice & Thermal Print Receipt Settings -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-receipt text-primary me-2"></i>Receipt & Invoice Printing</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Receipt Header Greeting</label>
                            <input type="text" name="receipt_header" class="form-control" value="{{ \App\Models\Setting::getValue('receipt_header', 'بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ') }}" placeholder="e.g. Bismillah or Welcoming Line">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Receipt Footer Note</label>
                            <input type="text" name="receipt_footer" class="form-control" value="{{ \App\Models\Setting::getValue('receipt_footer', 'Thank you for shopping with us!') }}" placeholder="e.g. Thank you for your business!">
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold small">Return / Exchange Policy (Printed on Invoice)</label>
                            <textarea name="invoice_policy" class="form-control" rows="3" placeholder="1. Cut pieces sold are not returnable once cut.&#10;2. Exchange possible within 7 days with invoice.">{{ \App\Models\Setting::getValue('invoice_policy', '') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-4 pb-4">
            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold shadow-sm">
                <i class="bi bi-check-circle-fill me-2"></i>Save All Settings
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var shopLogoInput = document.getElementById('shopLogoInput');
    var logoPreviewImg = document.getElementById('logoPreviewImg');
    var logoPlaceholder = document.getElementById('logoPlaceholder');

    if (shopLogoInput) {
        shopLogoInput.addEventListener('change', function (e) {
            var file = e.target.files[0];
            if (file) {
                var reader = new FileReader();
                reader.onload = function (event) {
                    if (logoPreviewImg) {
                        logoPreviewImg.src = event.target.result;
                        logoPreviewImg.classList.remove('d-none');
                    }
                    if (logoPlaceholder) {
                        logoPlaceholder.classList.add('d-none');
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    }
});
</script>
@endpush
