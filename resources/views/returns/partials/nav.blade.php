@php
    $side = $side ?? 'sales';
    $withBill = $side === 'sales' ? route('admin.returns.sales') : route('admin.returns.purchases');
    $new = $side === 'sales' ? route('admin.returns.sales.new') : route('admin.returns.purchases.new');
    $exchange = $side === 'sales' ? route('admin.returns.sales.exchange') : route('admin.returns.purchases.exchange');
@endphp
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ $withBill }}" class="btn btn-sm {{ request()->routeIs($side === 'sales' ? 'admin.returns.sales' : 'admin.returns.purchases') ? 'btn-primary' : 'btn-outline-secondary' }}">
        <i class="bi bi-receipt me-1"></i> With Bill
    </a>
    <a href="{{ $new }}" class="btn btn-sm {{ request()->routeIs('admin.returns.' . $side . '.new') ? 'btn-primary' : 'btn-outline-secondary' }}">
        <i class="bi bi-plus-circle me-1"></i> New (Without Bill)
    </a>
    <a href="{{ $exchange }}" class="btn btn-sm {{ request()->routeIs('admin.returns.' . $side . '.exchange') ? 'btn-primary' : 'btn-outline-secondary' }}">
        <i class="bi bi-arrow-left-right me-1"></i> Exchange
    </a>
</div>
