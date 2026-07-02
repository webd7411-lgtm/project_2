<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Ali Cut Peace') - {{ config('app.name', 'Ali Cut Peace') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
<div class="wrapper">
    <!-- Sidebar -->
    <nav id="sidebar">
        <div class="sidebar-header">
            <h3><i class="bi bi-gem me-2"></i>Ali Cut Peace</h3>
            <small>Premium Cloth Shop</small>
        </div>

        <ul class="components">
            @if(auth()->user()->hasPermission('dashboard'))
            <li class="{{ request()->routeIs('admin.dashboard*') ? 'active' : '' }}">
                <a href="{{ route('admin.dashboard') }}"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
            </li>
            @endif

            @if(auth()->user()->hasAnyPermission(['categories', 'brands', 'products']))
            <div class="sidebar-divider"></div>
            <!-- Shop Management -->
            <li class="sidebar-dropdown">
                <a href="#">
                    <i class="bi bi-shop"></i> Shop Management <i class="bi bi-chevron-right menu-arrow"></i>
                </a>
                <ul class="list-unstyled" style="display: {{ request()->routeIs('admin.categories*') || request()->routeIs('admin.brands*') || request()->routeIs('admin.products*') ? 'block' : 'none' }}">
                    @if(auth()->user()->hasPermission('categories'))
                    <li class="{{ request()->routeIs('admin.categories*') ? 'active' : '' }}">
                        <a href="{{ route('admin.categories.index') }}"><i class="bi bi-tags-fill"></i> Categories</a>
                    </li>
                    @endif
                    @if(auth()->user()->hasPermission('brands'))
                    <li class="{{ request()->routeIs('admin.brands*') ? 'active' : '' }}">
                        <a href="{{ route('admin.brands.index') }}"><i class="bi bi-bookmark-star-fill"></i> Brands</a>
                    </li>
                    @endif
                    @if(auth()->user()->hasPermission('products'))
                    <li class="{{ request()->routeIs('admin.products*') ? 'active' : '' }}">
                        <a href="{{ route('admin.products.index') }}"><i class="bi bi-box-seam-fill"></i> Products</a>
                    </li>
                    @endif
                </ul>
            </li>
            @endif

            @if(auth()->user()->hasAnyPermission(['customers', 'suppliers']))
            <!-- Customers & Suppliers -->
            <li class="sidebar-dropdown">
                <a href="#">
                    <i class="bi bi-people-fill"></i> People <i class="bi bi-chevron-right menu-arrow"></i>
                </a>
                <ul class="list-unstyled" style="display: {{ request()->routeIs('admin.customers*') || request()->routeIs('admin.suppliers*') ? 'block' : 'none' }}">
                    @if(auth()->user()->hasPermission('customers'))
                    <li class="{{ request()->routeIs('admin.customers*') ? 'active' : '' }}">
                        <a href="{{ route('admin.customers.index') }}"><i class="bi bi-person-fill"></i> Customers</a>
                    </li>
                    @endif
                    @if(auth()->user()->hasPermission('suppliers'))
                    <li class="{{ request()->routeIs('admin.suppliers*') ? 'active' : '' }}">
                        <a href="{{ route('admin.suppliers.index') }}"><i class="bi bi-truck"></i> Suppliers</a>
                    </li>
                    @endif
                </ul>
            </li>
            @endif

            @if(auth()->user()->hasPermission('purchases'))
            <!-- Purchases -->
            <li class="{{ request()->routeIs('admin.purchases*') ? 'active' : '' }}">
                <a href="{{ route('admin.purchases.index') }}"><i class="bi bi-cart-plus-fill"></i> Purchases</a>
            </li>
            @endif

            @if(auth()->user()->hasPermission('sales'))
            <!-- POS / Sales -->
            <li class="{{ request()->routeIs('admin.sales*') && !request()->routeIs('admin.sales.pos') ? 'active' : '' }}">
                <a href="{{ route('admin.sales.pos') }}"><i class="bi bi-cart-fill"></i> POS Sales</a>
            </li>
            <li class="{{ request()->routeIs('admin.sales*') && !request()->routeIs('admin.sales.pos') ? 'active' : '' }}">
                <a href="{{ route('admin.sales.index') }}"><i class="bi bi-receipt"></i> Sales List</a>
            </li>
            @endif

            @if(auth()->user()->hasPermission('returns'))
            <!-- Returns -->
            <li class="sidebar-dropdown">
                <a href="#">
                    <i class="bi bi-arrow-return-left"></i> Returns <i class="bi bi-chevron-right menu-arrow"></i>
                </a>
                <ul class="list-unstyled" style="display: {{ request()->routeIs('admin.returns.sales*') || request()->routeIs('admin.returns.purchases*') ? 'block' : 'none' }}">
                    <li class="{{ request()->routeIs('admin.returns.sales*') ? 'active' : '' }}">
                        <a href="{{ route('admin.returns.sales') }}"><i class="bi bi-arrow-return-left"></i> Sales Return</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.returns.purchases*') ? 'active' : '' }}">
                        <a href="{{ route('admin.returns.purchases') }}"><i class="bi bi-arrow-return-right"></i> Purchase Return</a>
                    </li>
                </ul>
            </li>
            @endif

            @if(auth()->user()->hasPermission('expenses'))
            <!-- Expenses -->
            <li class="{{ request()->routeIs('admin.expenses*') ? 'active' : '' }}">
                <a href="{{ route('admin.expenses.index') }}"><i class="bi bi-wallet2"></i> Expenses</a>
            </li>
            @endif

            @if(auth()->user()->hasPermission('barcode'))
            <!-- Barcode -->
            <li class="sidebar-dropdown">
                <a href="#">
                    <i class="bi bi-upc-scan"></i> Barcode <i class="bi bi-chevron-right menu-arrow"></i>
                </a>
                <ul class="list-unstyled" style="display: {{ request()->routeIs('admin.barcode.generate*') || request()->routeIs('admin.barcode.search*') ? 'block' : 'none' }}">
                    <li class="{{ request()->routeIs('admin.barcode.generate*') ? 'active' : '' }}">
                        <a href="{{ route('admin.barcode.generate') }}"><i class="bi bi-upc-scan"></i> Generate</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.barcode.search*') ? 'active' : '' }}">
                        <a href="{{ route('admin.barcode.search') }}"><i class="bi bi-search"></i> Search</a>
                    </li>
                </ul>
            </li>
            @endif

            @if(auth()->user()->hasPermission('reports'))
            <!-- Reports -->
            <li class="sidebar-dropdown">
                <a href="#">
                    <i class="bi bi-bar-chart-fill"></i> Reports <i class="bi bi-chevron-right menu-arrow"></i>
                </a>
                <ul class="list-unstyled" style="display: {{ request()->routeIs('admin.reports*') ? 'block' : 'none' }}">
                    <li class="{{ request()->routeIs('admin.reports.sales') ? 'active' : '' }}">
                        <a href="{{ route('admin.reports.sales') }}"><i class="bi bi-graph-up"></i> Sales Report</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.reports.profit') ? 'active' : '' }}">
                        <a href="{{ route('admin.reports.profit') }}"><i class="bi bi-cash-stack"></i> Profit Report</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.reports.stock') ? 'active' : '' }}">
                        <a href="{{ route('admin.reports.stock') }}"><i class="bi bi-box"></i> Stock Report</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.reports.expenses') ? 'active' : '' }}">
                        <a href="{{ route('admin.reports.expenses') }}"><i class="bi bi-wallet"></i> Expense Report</a>
                    </li>
                </ul>
            </li>
            @endif

            @if(auth()->user()->hasPermission('users'))
            <!-- Users -->
            <li class="{{ request()->routeIs('admin.users*') ? 'active' : '' }}">
                <a href="{{ route('admin.users.index') }}"><i class="bi bi-person-gear"></i> Users</a>
            </li>
            @endif

            @if(auth()->user()->hasPermission('settings'))
            <!-- Settings -->
            <li class="{{ request()->routeIs('admin.settings*') ? 'active' : '' }}">
                <a href="{{ route('admin.settings.index') }}"><i class="bi bi-gear-fill"></i> Settings</a>
            </li>
            @endif

            <hr style="border-color: rgba(255,255,255,0.1);">

            <!-- Profile & Logout -->
            <li>
                <a href="{{ route('profile.edit') }}"><i class="bi bi-person-circle"></i> Profile</a>
            </li>
            <li>
                <a href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
            </li>
        </ul>
    </nav>

    <!-- Page Content -->
    <div id="content">
        <nav class="navbar navbar-expand-lg navbar-custom">
            <div class="container-fluid">
                <button type="button" id="sidebarCollapse" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-list"></i>
                </button>

                <div class="ms-auto d-flex align-items-center gap-3">
                    <span class="text-muted small">
                        <i class="bi bi-person-circle me-1"></i> {{ Auth::user()->name }}
                        <span class="badge bg-{{ Auth::user()->role == 'admin' ? 'warning' : 'info' }} ms-1">
                            {{ ucfirst(Auth::user()->role) }}
                        </span>
                    </span>
                </div>
            </div>
        </nav>

        <div class="page-content p-4">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle me-2"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="bi bi-exclamation-triangle me-2"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </div>
</div>

@stack('scripts')
</body>
</html>
