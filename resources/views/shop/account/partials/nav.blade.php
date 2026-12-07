@php $customer = auth('ecom')->user(); @endphp
<aside class="account-nav reveal">
    <div class="account-nav-head">
        <span class="account-avatar">{{ strtoupper(substr($customer->name, 0, 1)) }}</span>
        <div>
            <strong>{{ $customer->name }}</strong>
            <small>{{ $customer->email }}</small>
        </div>
    </div>
    <nav>
        <a href="{{ route('shop.account.profile') }}" class="{{ request()->routeIs('shop.account.profile') ? 'active' : '' }}"><i class="bi bi-person"></i> Profile</a>
        <a href="{{ route('shop.account.orders') }}" class="{{ request()->routeIs('shop.account.orders') || request()->routeIs('shop.account.order') ? 'active' : '' }}"><i class="bi bi-bag-check"></i> My orders</a>
        <a href="{{ route('shop.account.addresses') }}" class="{{ request()->routeIs('shop.account.addresses') ? 'active' : '' }}"><i class="bi bi-geo-alt"></i> Addresses</a>
        <a href="{{ route('shop.track') }}"><i class="bi bi-truck"></i> Track order</a>
    </nav>
    <form action="{{ route('shop.account.logout') }}" method="POST">
        @csrf
        <button type="submit" class="account-logout"><i class="bi bi-box-arrow-right"></i> Sign out</button>
    </form>
</aside>
