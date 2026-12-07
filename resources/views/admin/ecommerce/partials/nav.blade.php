@php
    $tabs = [
        ['route' => 'admin.ecommerce.dashboard', 'label' => 'Overview', 'icon' => 'speedometer2', 'match' => 'admin.ecommerce.dashboard', 'perm' => 'sales.view'],
        ['route' => 'admin.ecommerce.orders.index', 'label' => 'Website Orders', 'icon' => 'receipt-cutoff', 'match' => 'admin.ecommerce.orders*', 'perm' => 'sales.view'],
        ['route' => 'admin.ecommerce.products', 'label' => 'Product Publishing', 'icon' => 'box-seam', 'match' => 'admin.ecommerce.products', 'perm' => 'products.view'],
        ['route' => 'admin.ecommerce.categories', 'label' => 'Categories', 'icon' => 'tags', 'match' => 'admin.ecommerce.categories', 'perm' => 'products.view'],
        ['route' => 'admin.ecommerce.content', 'label' => 'Homepage & Banners', 'icon' => 'layout-text-window', 'match' => 'admin.ecommerce.content', 'perm' => 'settings.view'],
        ['route' => 'admin.ecommerce.coupons', 'label' => 'Coupons', 'icon' => 'ticket-perforated', 'match' => 'admin.ecommerce.coupons', 'perm' => 'sales.view'],
        ['route' => 'admin.ecommerce.customers.index', 'label' => 'Customers', 'icon' => 'people', 'match' => 'admin.ecommerce.customers*', 'perm' => 'customers.view'],
        ['route' => 'admin.ecommerce.reviews', 'label' => 'Reviews', 'icon' => 'star', 'match' => 'admin.ecommerce.reviews', 'perm' => 'products.view'],
        ['route' => 'admin.ecommerce.settings', 'label' => 'Website Settings', 'icon' => 'sliders', 'match' => 'admin.ecommerce.settings', 'perm' => 'settings.view'],
    ];
@endphp
<div class="ecom-admin-nav mb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <div>
            <div class="text-uppercase small fw-bold text-muted" style="letter-spacing:.12em;">E-Commerce</div>
            <h1 class="h3 fw-bold mb-0">Website Management</h1>
        </div>
        <a href="{{ url('/') }}" target="_blank" rel="noopener" class="btn btn-dark btn-sm">
            <i class="bi bi-box-arrow-up-right me-1"></i> View Live Website
        </a>
    </div>
    <div class="d-flex gap-2 overflow-auto pb-1">
        @foreach($tabs as $tab)
            @if(auth()->user()->hasPermission($tab['perm']))
                <a href="{{ route($tab['route']) }}" class="btn btn-sm {{ request()->routeIs($tab['match']) ? 'btn-dark' : 'btn-outline-secondary' }} text-nowrap">
                    <i class="bi bi-{{ $tab['icon'] }} me-1"></i> {{ $tab['label'] }}
                </a>
            @endif
        @endforeach
    </div>
</div>
