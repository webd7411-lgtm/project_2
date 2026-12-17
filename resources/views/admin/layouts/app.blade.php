<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0a1322">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <title>@yield('title', 'Dashboard') - {{ \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace') }}</title>

    <!-- Theme bootstrap: runs before first paint so dark mode never flashes light -->
    <script>
        (function () {
            try {
                if (localStorage.getItem('acp-theme') === 'dark') {
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
            } catch (e) { /* storage blocked */ }
        })();
    </script>
    <!-- Bootstrap Icons & Fonts -->
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Premium Typography (CDN — zero build step) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Static Assets (Zero NPM Dependency) -->
    @php
        $hasManifest = file_exists(public_path('build/manifest.json'));
        $manifest = $hasManifest ? @json_decode(file_get_contents(public_path('build/manifest.json')), true) : null;
        $cssBuild = $manifest['resources/css/app.css']['file'] ?? null;
        $jsBuild  = $manifest['resources/js/app.js']['file'] ?? null;
    @endphp

    @if($cssBuild && file_exists(public_path('build/' . $cssBuild)))
        <link rel="stylesheet" href="{{ asset('build/' . $cssBuild) }}">
    @else
        <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @endif

    @if($jsBuild && file_exists(public_path('build/' . $jsBuild)))
        <script type="module" src="{{ asset('build/' . $jsBuild) }}"></script>
    @else
        <script src="{{ asset('js/app.js') }}"></script>
    @endif
    <script src="{{ asset('js/number-format.js') }}?v={{ filemtime(public_path('js/number-format.js')) }}"></script>
    <link rel="stylesheet" href="{{ asset('css/responsive-premium.css') }}?v={{ filemtime(public_path('css/responsive-premium.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/acp-theme.css') }}?v={{ filemtime(public_path('css/acp-theme.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/acp-motion.css') }}?v={{ filemtime(public_path('css/acp-motion.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/acp-shell.css') }}?v={{ filemtime(public_path('css/acp-shell.css')) }}">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('css/acp-responsive.css') }}?v={{ filemtime(public_path('css/acp-responsive.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/acp-mobile-premium.css') }}?v={{ filemtime(public_path('css/acp-mobile-premium.css')) }}">
    <style>
        /* Top Navbar Global & Mobile App Styling */
        .top-navbar {
            background: linear-gradient(120deg, #050a13 0%, #0e1a2e 55%, #0a1322 100%) !important;
            border-bottom: 1px solid rgba(212, 175, 55, 0.22) !important;
            box-shadow: 0 14px 34px -22px rgba(5, 10, 19, 0.95) !important;
            padding-top: 0.4rem !important;
            padding-bottom: 0.4rem !important;
            min-height: 56px;
        }
        .brand-icon-box {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: linear-gradient(135deg, #ecd27f 0%, #d4af37 50%, #b8912a 100%);
            color: #050a13;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            flex-shrink: 0;
            box-shadow: 0 6px 16px -6px rgba(184, 145, 42, 0.75);
        }
        .brand-logo-img {
            height: 36px;
            max-width: 140px;
            object-fit: contain;
            border-radius: 6px;
        }
        .brand-title {
            font-size: 1.05rem;
            font-weight: 800;
            color: #ffffff;
            letter-spacing: -0.02em;
            line-height: 1.2;
        }
        .user-avatar-circle {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            flex-shrink: 0;
        }

        @media (max-width: 991.98px) {
            .top-navbar {
                padding-top: 0.35rem !important;
                padding-bottom: 0.35rem !important;
                min-height: 52px;
            }
            .top-navbar .container-fluid {
                padding-left: 0.5rem !important;
                padding-right: 0.5rem !important;
                flex-wrap: nowrap !important;
                gap: 0.4rem;
                max-width: 100%;
            }
            #sidebarCollapse {
                flex-shrink: 0 !important;
                width: 34px !important;
                height: 34px !important;
                padding: 0 !important;
                margin-right: 0.15rem !important;
                display: inline-flex !important;
                align-items: center;
                justify-content: center;
                background: rgba(255, 255, 255, 0.12) !important;
                color: #ffffff !important;
                border-radius: 8px !important;
            }
            .top-navbar .navbar-brand {
                min-width: 0 !important;
                flex: 1 1 auto !important;
                overflow: hidden;
                margin-right: 0.25rem !important;
            }
            .top-navbar .navbar-brand > div {
                min-width: 0;
                overflow: hidden;
            }
            .brand-title {
                font-size: 0.88rem !important;
                font-weight: 700 !important;
                max-width: 100%;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                display: block;
            }
            .brand-icon-box {
                width: 30px !important;
                height: 30px !important;
                font-size: 0.95rem !important;
                border-radius: 8px !important;
            }
            .brand-logo-img {
                height: 30px !important;
                max-width: 80px !important;
            }
            .user-avatar-circle {
                width: 30px !important;
                height: 30px !important;
                font-size: 0.8rem !important;
            }
        }
        @media (max-width: 767.98px) {
            .user-dropdown-btn {
                padding: 2px !important;
                width: 36px !important;
                height: 36px !important;
                border-radius: 50% !important;
                justify-content: center !important;
                gap: 0 !important;
            }
            .user-dropdown-btn::after {
                display: none !important;
            }
        }
    </style>
</head>
<body class="{{ request()->routeIs('admin.sales.pos') ? 'is-pos-page' : '' }}">

    <!-- TOP NAVBAR (Primary navigation on Laptop / Desktop; Brand & mobile toggle on Mobile) -->
    <nav class="navbar navbar-expand-lg top-navbar sticky-top">
        <div class="container-fluid px-3">
            <!-- Mobile Toggle Button (Visible only on mobile/tablet < 992px) -->
            <button type="button" id="sidebarCollapse" class="btn btn-sm btn-outline-light border-0 d-lg-none flex-shrink-0" aria-label="Toggle navigation">
                <i class="bi bi-list fs-4"></i>
            </button>

            <!-- Brand Logo & Shop Name -->
            <a class="navbar-brand d-flex align-items-center gap-2 m-0 me-3" href="{{ route('admin.dashboard') }}">
                @php 
                    $shopLogo = \App\Models\Setting::getValue('shop_logo'); 
                    $hasLogo = $shopLogo && file_exists(public_path('storage/' . $shopLogo));
                @endphp
                @if($hasLogo)
                    <img src="{{ asset('storage/' . $shopLogo) }}" alt="{{ \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace') }}" class="brand-logo-img">
                @else
                    <span class="brand-icon-box"><i class="bi bi-gem"></i></span>
                @endif
                <div class="d-flex flex-column">
                    <span class="brand-title">{{ \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace') }}</span>
                    @php $shopTagline = \App\Models\Setting::getValue('shop_tagline'); @endphp
                    @if($shopTagline)
                        <small class="text-white-50 d-none d-xxl-inline" style="font-size: 0.65rem; line-height: 1;">{{ $shopTagline }}</small>
                    @endif
                </div>
            </a>

            <!-- Desktop Horizontal Navigation (Visible only on Laptop / Desktop >= 992px) -->
            <div class="d-none d-lg-flex align-items-center flex-grow-1" id="desktopNavbarNav">
                <ul class="navbar-nav me-auto mb-0 align-items-center flex-nowrap">
                    
                    <!-- 1. Dashboard -->
                    @if(auth()->user()->hasPermission('dashboard'))
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.dashboard*') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                            <i class="bi bi-grid-1x2-fill me-1"></i> Dashboard
                        </a>
                    </li>
                    @endif

                    <!-- 2. Management (Products, Categories, Brands, Customers, Suppliers, Warehouses, Stock Transfers) -->
                    @if(auth()->user()->hasAnyPermission(['categories', 'brands', 'products', 'customers', 'suppliers', 'warehouses', 'stock-transfers']))
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ request()->routeIs('admin.products*') || request()->routeIs('admin.categories*') || request()->routeIs('admin.brands*') || request()->routeIs('admin.customers*') || request()->routeIs('admin.suppliers*') || request()->routeIs('admin.warehouses*') || request()->routeIs('admin.stock-transfers*') ? 'active' : '' }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-gear-wide-connected me-1"></i> Management
                        </a>
                        <ul class="dropdown-menu dropdown-menu-dark shadow border-0">
                            @if(auth()->user()->hasPermission('products'))
                            <li><a class="dropdown-item {{ request()->routeIs('admin.products*') ? 'active' : '' }}" href="{{ route('admin.products.index') }}"><i class="bi bi-box-seam-fill me-2 text-warning"></i> Products</a></li>
                            @endif
                            @if(auth()->user()->hasPermission('categories'))
                            <li><a class="dropdown-item {{ request()->routeIs('admin.categories*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}"><i class="bi bi-tags-fill me-2 text-info"></i> Categories</a></li>
                            @endif
                            @if(auth()->user()->hasPermission('brands'))
                            <li><a class="dropdown-item {{ request()->routeIs('admin.brands*') ? 'active' : '' }}" href="{{ route('admin.brands.index') }}"><i class="bi bi-bookmark-star-fill me-2 text-primary"></i> Brands</a></li>
                            @endif
                            <li><hr class="dropdown-divider border-secondary border-opacity-25"></li>
                            @if(auth()->user()->hasPermission('customers'))
                            <li><a class="dropdown-item {{ request()->routeIs('admin.customers*') ? 'active' : '' }}" href="{{ route('admin.customers.index') }}"><i class="bi bi-person-fill me-2 text-success"></i> Customers</a></li>
                            @endif
                            @if(auth()->user()->hasPermission('suppliers'))
                            <li><a class="dropdown-item {{ request()->routeIs('admin.suppliers*') ? 'active' : '' }}" href="{{ route('admin.suppliers.index') }}"><i class="bi bi-truck me-2 text-danger"></i> Suppliers (Vendors)</a></li>
                            @endif
                            <li><hr class="dropdown-divider border-secondary border-opacity-25"></li>
                            @if(auth()->user()->hasPermission('warehouses'))
                            <li><a class="dropdown-item {{ request()->routeIs('admin.warehouses.index') ? 'active' : '' }}" href="{{ route('admin.warehouses.index') }}"><i class="bi bi-building me-2"></i> All Warehouses</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.warehouses.stock*') ? 'active' : '' }}" href="{{ route('admin.warehouses.stock') }}"><i class="bi bi-boxes me-2 text-warning"></i> Warehouse Stock</a></li>
                            @endif
                            @if(auth()->user()->hasPermission('stock-transfers'))
                            <li><a class="dropdown-item {{ request()->routeIs('admin.stock-transfers*') ? 'active' : '' }}" href="{{ route('admin.stock-transfers.index') }}"><i class="bi bi-arrow-left-right me-2 text-info"></i> Stock Transfers</a></li>
                            @endif
                            @if(auth()->user()->hasAnyPermission(['warehouses', 'stock-adjustments', 'products']))
                            <li><a class="dropdown-item {{ request()->routeIs('admin.stock-adjustments*') ? 'active' : '' }}" href="{{ route('admin.stock-adjustments.index') }}"><i class="bi bi-sliders me-2 text-success"></i> Stock Adjustments</a></li>
                            @endif
                        </ul>
                    </li>
                    @endif

                    <!-- 3. Sales (POS, Sales List, Sales Returns) -->
                    @if(auth()->user()->hasAnyPermission(['sales', 'returns']))
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ request()->routeIs('admin.sales*') || request()->routeIs('admin.returns.sales*') ? 'active' : '' }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-cart-fill me-1"></i> Sales
                        </a>
                        <ul class="dropdown-menu dropdown-menu-dark shadow border-0">
                            @if(auth()->user()->hasPermission('sales'))
                            <li><a class="dropdown-item {{ request()->routeIs('admin.sales.pos') ? 'active' : '' }}" href="{{ route('admin.sales.pos') }}"><i class="bi bi-cart-plus-fill me-2 text-warning"></i> POS Sales Screen</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.sales.index') ? 'active' : '' }}" href="{{ route('admin.sales.index') }}"><i class="bi bi-receipt me-2 text-info"></i> All Sales List</a></li>
                            @endif
                            @if(auth()->user()->hasPermission('returns'))
                            <li><hr class="dropdown-divider border-secondary border-opacity-25"></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.returns.sales') ? 'active' : '' }}" href="{{ route('admin.returns.sales') }}"><i class="bi bi-arrow-return-left me-2 text-danger"></i> Sales Return</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.returns.sales.new*') ? 'active' : '' }}" href="{{ route('admin.returns.sales.new') }}"><i class="bi bi-plus-circle me-2 text-warning"></i> New Sale Return</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.returns.sales.exchange*') ? 'active' : '' }}" href="{{ route('admin.returns.sales.exchange') }}"><i class="bi bi-arrow-left-right me-2 text-info"></i> Sale Exchange</a></li>
                            @endif
                        </ul>
                    </li>
                    @endif

                    <!-- 4. Purchases (Create, List, Purchase Returns) -->
                    @if(auth()->user()->hasAnyPermission(['purchases', 'returns']))
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ request()->routeIs('admin.purchases*') || request()->routeIs('admin.bilties*') || request()->routeIs('admin.grn*') || request()->routeIs('admin.returns.purchases*') ? 'active' : '' }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-cart-plus-fill me-1"></i> Purchases
                        </a>
                        <ul class="dropdown-menu dropdown-menu-dark shadow border-0">
                            @if(auth()->user()->hasPermission('purchases'))
                            <li><a class="dropdown-item {{ request()->routeIs('admin.purchases.create') ? 'active' : '' }}" href="{{ route('admin.purchases.create') }}"><i class="bi bi-plus-circle-fill me-2 text-success"></i> New Purchase Bill</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.purchases.index') ? 'active' : '' }}" href="{{ route('admin.purchases.index') }}"><i class="bi bi-clipboard-data-fill me-2 text-primary"></i> All Purchases List</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.bilties*') ? 'active' : '' }}" href="{{ route('admin.bilties.index') }}"><i class="bi bi-truck me-2 text-info"></i> Bilty / Dispatch</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.grn*') ? 'active' : '' }}" href="{{ route('admin.grn.index') }}"><i class="bi bi-box-arrow-in-down me-2 text-success"></i> Goods Receiving (GRN)</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.reports.purchase-transit') ? 'active' : '' }}" href="{{ route('admin.reports.purchase-transit') }}"><i class="bi bi-graph-up-arrow me-2 text-warning"></i> In-Transit Stock</a></li>
                            @endif
                            @if(auth()->user()->hasPermission('returns'))
                            <li><hr class="dropdown-divider border-secondary border-opacity-25"></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.returns.purchases') ? 'active' : '' }}" href="{{ route('admin.returns.purchases') }}"><i class="bi bi-arrow-return-right me-2 text-warning"></i> Purchase Return</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.returns.purchases.new*') ? 'active' : '' }}" href="{{ route('admin.returns.purchases.new') }}"><i class="bi bi-plus-circle me-2 text-success"></i> New Purchase Return</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.returns.purchases.exchange*') ? 'active' : '' }}" href="{{ route('admin.returns.purchases.exchange') }}"><i class="bi bi-arrow-left-right me-2 text-info"></i> Purchase Exchange</a></li>
                            @endif
                        </ul>
                    </li>
                    @endif

                    <!-- 5. Finance (Overview, Expenses, Payment In, Payment Out, Fund Transfers, Accounts) -->
                    @if(auth()->user()->hasAnyPermission(['finance', 'expenses']))
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ request()->routeIs('admin.finance*') || request()->routeIs('admin.expenses*') ? 'active' : '' }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-cash-coin me-1"></i> Finance
                        </a>
                        <ul class="dropdown-menu dropdown-menu-dark shadow border-0">
                            <li><a class="dropdown-item {{ request()->routeIs('admin.finance.dashboard') ? 'active' : '' }}" href="{{ route('admin.finance.dashboard') }}"><i class="bi bi-speedometer2 me-2 text-info"></i> Finance Overview</a></li>
                            <li><hr class="dropdown-divider border-secondary border-opacity-25"></li>
                            @if(auth()->user()->hasPermission('expenses'))
                            <li><a class="dropdown-item {{ request()->routeIs('admin.expenses*') ? 'active' : '' }}" href="{{ route('admin.expenses.index') }}"><i class="bi bi-wallet2 me-2 text-warning"></i> Expenses (Kharchay)</a></li>
                            @endif
                            <li><a class="dropdown-item {{ request()->routeIs('admin.finance.payment-in*') ? 'active' : '' }}" href="{{ route('admin.finance.payment-in.index') }}"><i class="bi bi-arrow-down-left-circle-fill text-success me-2"></i> Payment In (Wasooli)</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.finance.payment-out*') ? 'active' : '' }}" href="{{ route('admin.finance.payment-out.index') }}"><i class="bi bi-arrow-up-right-circle-fill text-danger me-2"></i> Payment Out (Adaigi)</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.finance.transfers*') ? 'active' : '' }}" href="{{ route('admin.finance.transfers.index') }}"><i class="bi bi-arrow-left-right text-primary me-2"></i> Fund Transfers</a></li>
                            <li><hr class="dropdown-divider border-secondary border-opacity-25"></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.finance.accounts*') ? 'active' : '' }}" href="{{ route('admin.finance.accounts.index') }}"><i class="bi bi-bank2 text-warning me-2"></i> Payment Accounts (Khatay)</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.finance.statement*') ? 'active' : '' }}" href="{{ route('admin.finance.statement') }}"><i class="bi bi-file-earmark-spreadsheet-fill text-info me-2"></i> Account Statement (Ledger)</a></li>
                        </ul>
                    </li>
                    @endif

                    <!-- 6. Reports (Sales, Profit, Stock, Expenses, Ledgers) -->
                    @if(auth()->user()->hasPermission('reports'))
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ request()->routeIs('admin.reports*') ? 'active' : '' }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-bar-chart-fill me-1"></i> Reports
                        </a>
                        <ul class="dropdown-menu dropdown-menu-dark shadow border-0">
                            <li><a class="dropdown-item {{ request()->routeIs('admin.reports.sales') ? 'active' : '' }}" href="{{ route('admin.reports.sales') }}"><i class="bi bi-graph-up me-2 text-success"></i> Sales Report</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.reports.purchases') ? 'active' : '' }}" href="{{ route('admin.reports.purchases') }}"><i class="bi bi-cart-check-fill me-2 text-primary"></i> Purchases Report</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.reports.purchase-transit') ? 'active' : '' }}" href="{{ route('admin.reports.purchase-transit') }}"><i class="bi bi-truck me-2 text-info"></i> Purchase Transit & Bilty</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.reports.profit') ? 'active' : '' }}" href="{{ route('admin.reports.profit') }}"><i class="bi bi-cash-stack me-2 text-warning"></i> Profit & Loss Report</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.reports.business-summary') ? 'active' : '' }}" href="{{ route('admin.reports.business-summary') }}"><i class="bi bi-briefcase-fill me-2 text-info"></i> Business Summary</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.reports.cashbook') ? 'active' : '' }}" href="{{ route('admin.reports.cashbook') }}"><i class="bi bi-journal-bookmark-fill me-2 text-warning"></i> Cashbook Register (Roznamcha)</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.reports.stock') ? 'active' : '' }}" href="{{ route('admin.reports.stock') }}"><i class="bi bi-box-seam me-2 text-info"></i> Stock Report</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.reports.expenses') ? 'active' : '' }}" href="{{ route('admin.reports.expenses') }}"><i class="bi bi-wallet me-2 text-danger"></i> Expense Report</a></li>
                            <li><hr class="dropdown-divider border-secondary border-opacity-25"></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.finance.statement*') ? 'active' : '' }}" href="{{ route('admin.finance.statement') }}"><i class="bi bi-file-earmark-spreadsheet-fill me-2 text-info"></i> Account Statement</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.reports.customer-ledger*') ? 'active' : '' }}" href="{{ route('admin.reports.customer-ledger') }}"><i class="bi bi-person-lines-fill me-2 text-primary"></i> Customer Ledger</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.reports.vendor-ledger*') ? 'active' : '' }}" href="{{ route('admin.reports.vendor-ledger') }}"><i class="bi bi-truck-flatbed me-2 text-secondary"></i> Vendor Ledger</a></li>
                        </ul>
                    </li>
                    @endif

                    <!-- 7. Users & Roles / Settings -->
                    @if(auth()->user()->hasAnyPermission(['users', 'settings']))
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ request()->routeIs('admin.users*') || request()->routeIs('admin.roles*') || request()->routeIs('admin.settings*') || request()->routeIs('admin.ai.manage*') ? 'active' : '' }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-gear me-1"></i> Users & Roles
                        </a>
                        <ul class="dropdown-menu dropdown-menu-dark shadow border-0">
                            @if(auth()->user()->hasPermission('users.view'))
                            <li><a class="dropdown-item {{ request()->routeIs('admin.users*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}"><i class="bi bi-people-fill me-2 text-info"></i> Users Management</a></li>
                            @endif
                            @if(auth()->user()->hasPermission('roles.view'))
                            <li><a class="dropdown-item {{ request()->routeIs('admin.roles*') ? 'active' : '' }}" href="{{ route('admin.roles.index') }}"><i class="bi bi-shield-lock-fill me-2 text-warning"></i> Roles & Permissions</a></li>
                            @endif
                            @if(auth()->user()->hasPermission('settings'))
                            <li><hr class="dropdown-divider border-secondary border-opacity-25"></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.settings*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}"><i class="bi bi-gear-fill me-2 text-warning"></i> Shop Settings</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('admin.ai.manage*') ? 'active' : '' }}" href="{{ route('admin.ai.manage') }}"><i class="bi bi-stars me-2 text-info"></i> AI Assistant Permissions</a></li>
                            @endif
                        </ul>
                    </li>
                    @endif

                </ul>
            </div>

            <!-- Right Side Controls (Search, Theme, Alerts, POS Sale & Cashbook Quick Buttons & Profile) -->
            <div class="d-flex align-items-center gap-1.5 gap-sm-2 ms-auto flex-shrink-0">
                <button type="button"
                        class="acp-search-trigger"
                        data-acp-palette-open
                        aria-label="Search (Ctrl + K)">
                    <i class="bi bi-search"></i>
                    <span class="acp-search-label">Search…</span>
                    <span class="acp-kbd d-none d-xl-inline-flex">Ctrl K</span>
                </button>

                <button type="button"
                        class="acp-nav-btn"
                        data-acp-theme-toggle
                        aria-label="Switch to dark mode"
                        title="Switch to dark mode"></button>

                @include('admin.partials.notifications')

                @if(auth()->user()->hasAnyPermission(['reports', 'finance']))
                <a href="{{ route('admin.reports.cashbook') }}" 
                   class="btn btn-sm fw-bold d-none d-md-inline-flex align-items-center gap-1.5 shadow-sm px-2.5 py-1 text-white"
                   style="{{ request()->routeIs('admin.reports.cashbook') ? 'background-color: #ffffff !important; color: #0f172a !important; border: 1px solid #ffffff !important;' : 'background-color: rgba(255, 255, 255, 0.12) !important; color: #ffffff !important; border: 1px solid rgba(255, 255, 255, 0.25) !important;' }}">
                    <i class="bi bi-journal-bookmark-fill text-warning"></i>
                    <span style="{{ request()->routeIs('admin.reports.cashbook') ? 'color: #0f172a !important;' : 'color: #ffffff !important;' }}">Cashbook Register</span>
                </a>
                @endif

                @if(auth()->user()->hasPermission('sales'))
                <a href="{{ route('admin.sales.pos') }}" class="btn btn-warning btn-sm fw-bold d-inline-flex align-items-center gap-1 shadow-sm px-2 px-sm-3 py-1 text-dark" style="border-radius: 8px; font-size: 0.82rem;">
                    <i class="bi bi-cart-fill"></i>
                    <span>POS</span><span class="d-none d-sm-inline"> Sale</span>
                </a>
                @endif

                <!-- User Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-dark border border-secondary border-opacity-50 dropdown-toggle user-dropdown-btn d-flex align-items-center gap-1 gap-md-2 py-1 px-1 px-md-2 rounded-pill" type="button" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false">
                        <span class="user-avatar-circle bg-primary text-white fw-bold">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>
                        <span class="d-none d-md-inline text-white small fw-semibold text-start">
                            {{ Auth::user()->name }}
                            <span class="badge bg-{{ Auth::user()->role == 'admin' ? 'warning text-dark' : 'info' }} ms-1" style="font-size: 0.65rem;">{{ ucfirst(Auth::user()->role) }}</span>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end dropdown-menu-dark shadow border-0 mt-2" style="right: 0 !important; left: auto !important; top: 100% !important; transform: none !important;">
                        <li class="px-3 py-2 border-bottom border-secondary border-opacity-25">
                            <div class="fw-bold text-white">{{ Auth::user()->name }}</div>
                            <small class="text-white-50">{{ Auth::user()->email }}</small>
                            <span class="badge bg-{{ Auth::user()->role == 'admin' ? 'warning text-dark' : 'info' }} d-inline-block mt-1">{{ ucfirst(Auth::user()->role) }}</span>
                        </li>
                        <li><a class="dropdown-item py-2" href="{{ route('profile.edit') }}"><i class="bi bi-person-circle me-2"></i> Profile</a></li>
                        <li><hr class="dropdown-divider border-secondary border-opacity-25"></li>
                        <li>
                            <a class="dropdown-item py-2 text-danger" href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                <i class="bi bi-box-arrow-right me-2"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- MOBILE SIDEBAR BACKDROP (Visible only on mobile/tablet when sidebar is open) -->
    <div id="sidebarBackdrop" class="sidebar-backdrop"></div>

    <!-- MOBILE SIDEBAR (Visible only on mobile/tablet < 992px; Hidden on Laptop/Desktop) -->
    <nav id="sidebar" class="mobile-sidebar">
        <div class="sidebar-header d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                @if($hasLogo)
                    <img src="{{ asset('storage/' . $shopLogo) }}" alt="Logo" class="brand-logo-img">
                @else
                    <span class="brand-icon-box"><i class="bi bi-gem"></i></span>
                @endif
                <div>
                    <h3 class="mb-0 fs-6">{{ \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace') }}</h3>
                    <small class="text-white-50">{{ \App\Models\Setting::getValue('shop_tagline', 'Premium Cloth Shop') }}</small>
                </div>
            </div>
            <button type="button" id="sidebarClose" class="btn btn-sm text-white-50 p-1 border-0" aria-label="Close sidebar">
                <i class="bi bi-x-lg fs-5"></i>
            </button>
        </div>

        <ul class="components list-unstyled">
            <!-- Dashboard -->
            @if(auth()->user()->hasPermission('dashboard'))
            <li class="{{ request()->routeIs('admin.dashboard*') ? 'active' : '' }}">
                <a href="{{ route('admin.dashboard') }}"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
            </li>
            @endif

            <!-- Direct Quick Access: POS Sale & Cashbook Register -->
            @if(auth()->user()->hasPermission('sales'))
            <li class="{{ request()->routeIs('admin.sales.pos') ? 'active' : '' }}">
                <a href="{{ route('admin.sales.pos') }}" class="text-warning fw-bold"><i class="bi bi-cart-fill text-warning"></i> POS Sale</a>
            </li>
            @endif

            @if(auth()->user()->hasAnyPermission(['reports', 'finance']))
            <li class="{{ request()->routeIs('admin.reports.cashbook') ? 'active' : '' }}">
                <a href="{{ route('admin.reports.cashbook') }}" class="text-info fw-bold"><i class="bi bi-journal-bookmark-fill text-warning"></i> Cashbook Register</a>
            </li>
            @endif

            <!-- Management -->
            @if(auth()->user()->hasAnyPermission(['categories', 'brands', 'products', 'customers', 'suppliers', 'warehouses', 'stock-transfers']))
            <div class="sidebar-divider"></div>
            <li class="sidebar-dropdown">
                <a href="#" aria-expanded="{{ request()->routeIs('admin.products*') || request()->routeIs('admin.categories*') || request()->routeIs('admin.brands*') || request()->routeIs('admin.customers*') || request()->routeIs('admin.suppliers*') || request()->routeIs('admin.warehouses*') || request()->routeIs('admin.stock-transfers*') ? 'true' : 'false' }}">
                    <i class="bi bi-gear-wide-connected"></i> Management <i class="bi bi-chevron-right menu-arrow"></i>
                </a>
                <ul class="list-unstyled" style="display: {{ request()->routeIs('admin.products*') || request()->routeIs('admin.categories*') || request()->routeIs('admin.brands*') || request()->routeIs('admin.customers*') || request()->routeIs('admin.suppliers*') || request()->routeIs('admin.warehouses*') || request()->routeIs('admin.stock-transfers*') ? 'block' : 'none' }}">
                    @if(auth()->user()->hasPermission('products'))
                    <li class="{{ request()->routeIs('admin.products*') ? 'active' : '' }}">
                        <a href="{{ route('admin.products.index') }}"><i class="bi bi-box-seam-fill"></i> Products</a>
                    </li>
                    @endif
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
                    @if(auth()->user()->hasPermission('customers'))
                    <li class="{{ request()->routeIs('admin.customers*') ? 'active' : '' }}">
                        <a href="{{ route('admin.customers.index') }}"><i class="bi bi-person-fill"></i> Customers</a>
                    </li>
                    @endif
                    @if(auth()->user()->hasPermission('suppliers'))
                    <li class="{{ request()->routeIs('admin.suppliers*') ? 'active' : '' }}">
                        <a href="{{ route('admin.suppliers.index') }}"><i class="bi bi-truck"></i> Suppliers (Vendors)</a>
                    </li>
                    @endif
                    @if(auth()->user()->hasPermission('warehouses'))
                    <li class="{{ request()->routeIs('admin.warehouses.index') ? 'active' : '' }}">
                        <a href="{{ route('admin.warehouses.index') }}"><i class="bi bi-building"></i> All Warehouses</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.warehouses.stock*') ? 'active' : '' }}">
                        <a href="{{ route('admin.warehouses.stock') }}"><i class="bi bi-boxes"></i> Warehouse Stock</a>
                    </li>
                    @endif
                    @if(auth()->user()->hasPermission('stock-transfers'))
                    <li class="{{ request()->routeIs('admin.stock-transfers*') ? 'active' : '' }}">
                        <a href="{{ route('admin.stock-transfers.index') }}"><i class="bi bi-arrow-left-right"></i> Stock Transfers</a>
                    </li>
                    @endif
                    @if(auth()->user()->hasAnyPermission(['warehouses', 'stock-adjustments', 'products']))
                    <li class="{{ request()->routeIs('admin.stock-adjustments*') ? 'active' : '' }}">
                        <a href="{{ route('admin.stock-adjustments.index') }}"><i class="bi bi-sliders"></i> Stock Adjustments</a>
                    </li>
                    @endif
                </ul>
            </li>
            @endif

            <!-- Sales -->
            @if(auth()->user()->hasAnyPermission(['sales', 'returns']))
            <li class="sidebar-dropdown">
                <a href="#" aria-expanded="{{ request()->routeIs('admin.sales*') || request()->routeIs('admin.returns.sales*') ? 'true' : 'false' }}">
                    <i class="bi bi-cart-fill"></i> Sales <i class="bi bi-chevron-right menu-arrow"></i>
                </a>
                <ul class="list-unstyled" style="display: {{ request()->routeIs('admin.sales*') || request()->routeIs('admin.returns.sales*') ? 'block' : 'none' }}">
                    @if(auth()->user()->hasPermission('sales'))
                    <li class="{{ request()->routeIs('admin.sales.pos') ? 'active' : '' }}">
                        <a href="{{ route('admin.sales.pos') }}"><i class="bi bi-cart-plus-fill"></i> POS Sales Screen</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.sales.index') ? 'active' : '' }}">
                        <a href="{{ route('admin.sales.index') }}"><i class="bi bi-receipt"></i> All Sales List</a>
                    </li>
                    @endif
                    @if(auth()->user()->hasPermission('returns'))
                    <li class="{{ request()->routeIs('admin.returns.sales') ? 'active' : '' }}">
                        <a href="{{ route('admin.returns.sales') }}"><i class="bi bi-arrow-return-left"></i> Sales Return</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.returns.sales.new*') ? 'active' : '' }}">
                        <a href="{{ route('admin.returns.sales.new') }}"><i class="bi bi-plus-circle"></i> New Sale Return</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.returns.sales.exchange*') ? 'active' : '' }}">
                        <a href="{{ route('admin.returns.sales.exchange') }}"><i class="bi bi-arrow-left-right"></i> Sale Exchange</a>
                    </li>
                    @endif
                </ul>
            </li>
            @endif

            <!-- Purchases -->
            @if(auth()->user()->hasAnyPermission(['purchases', 'returns']))
            <li class="sidebar-dropdown">
                <a href="#" aria-expanded="{{ request()->routeIs('admin.purchases*') || request()->routeIs('admin.bilties*') || request()->routeIs('admin.grn*') || request()->routeIs('admin.returns.purchases*') ? 'true' : 'false' }}">
                    <i class="bi bi-cart-plus-fill"></i> Purchases <i class="bi bi-chevron-right menu-arrow"></i>
                </a>
                <ul class="list-unstyled" style="display: {{ request()->routeIs('admin.purchases*') || request()->routeIs('admin.bilties*') || request()->routeIs('admin.grn*') || request()->routeIs('admin.returns.purchases*') ? 'block' : 'none' }}">
                    @if(auth()->user()->hasPermission('purchases'))
                    <li class="{{ request()->routeIs('admin.purchases.create') ? 'active' : '' }}">
                        <a href="{{ route('admin.purchases.create') }}"><i class="bi bi-plus-circle-fill"></i> New Purchase Bill</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.purchases.index') ? 'active' : '' }}">
                        <a href="{{ route('admin.purchases.index') }}"><i class="bi bi-clipboard-data-fill"></i> All Purchases List</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.bilties*') ? 'active' : '' }}">
                        <a href="{{ route('admin.bilties.index') }}"><i class="bi bi-truck"></i> Bilty / Dispatch</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.grn*') ? 'active' : '' }}">
                        <a href="{{ route('admin.grn.index') }}"><i class="bi bi-box-arrow-in-down"></i> Goods Receiving (GRN)</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.reports.purchase-transit') ? 'active' : '' }}">
                        <a href="{{ route('admin.reports.purchase-transit') }}"><i class="bi bi-graph-up-arrow"></i> In-Transit Stock</a>
                    </li>
                    @endif
                    @if(auth()->user()->hasPermission('returns'))
                    <li class="{{ request()->routeIs('admin.returns.purchases') ? 'active' : '' }}">
                        <a href="{{ route('admin.returns.purchases') }}"><i class="bi bi-arrow-return-right"></i> Purchase Return</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.returns.purchases.new*') ? 'active' : '' }}">
                        <a href="{{ route('admin.returns.purchases.new') }}"><i class="bi bi-plus-circle"></i> New Purchase Return</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.returns.purchases.exchange*') ? 'active' : '' }}">
                        <a href="{{ route('admin.returns.purchases.exchange') }}"><i class="bi bi-arrow-left-right"></i> Purchase Exchange</a>
                    </li>
                    @endif
                </ul>
            </li>
            @endif

            <!-- Finance -->
            @if(auth()->user()->hasAnyPermission(['finance', 'expenses']))
            <div class="sidebar-divider"></div>
            <li class="sidebar-dropdown">
                <a href="#" aria-expanded="{{ request()->routeIs('admin.finance*') || request()->routeIs('admin.expenses*') ? 'true' : 'false' }}">
                    <i class="bi bi-cash-coin"></i> Finance & Accounts <i class="bi bi-chevron-right menu-arrow"></i>
                </a>
                <ul class="list-unstyled" style="display: {{ request()->routeIs('admin.finance*') || request()->routeIs('admin.expenses*') ? 'block' : 'none' }}">
                    <li class="{{ request()->routeIs('admin.finance.dashboard') ? 'active' : '' }}">
                        <a href="{{ route('admin.finance.dashboard') }}"><i class="bi bi-speedometer2"></i> Finance Overview</a>
                    </li>
                    @if(auth()->user()->hasPermission('expenses'))
                    <li class="{{ request()->routeIs('admin.expenses*') ? 'active' : '' }}">
                        <a href="{{ route('admin.expenses.index') }}"><i class="bi bi-wallet2"></i> Expenses (Kharchay)</a>
                    </li>
                    @endif
                    <li class="{{ request()->routeIs('admin.finance.payment-in*') ? 'active' : '' }}">
                        <a href="{{ route('admin.finance.payment-in.index') }}"><i class="bi bi-arrow-down-left-circle-fill text-success"></i> Payment In (Wasooli)</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.finance.payment-out*') ? 'active' : '' }}">
                        <a href="{{ route('admin.finance.payment-out.index') }}"><i class="bi bi-arrow-up-right-circle-fill text-danger"></i> Payment Out (Adaigi)</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.finance.transfers*') ? 'active' : '' }}">
                        <a href="{{ route('admin.finance.transfers.index') }}"><i class="bi bi-arrow-left-right text-primary"></i> Fund Transfers</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.finance.accounts*') ? 'active' : '' }}">
                        <a href="{{ route('admin.finance.accounts.index') }}"><i class="bi bi-bank2 text-warning"></i> Payment Accounts (Khatay)</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.finance.statement*') ? 'active' : '' }}">
                        <a href="{{ route('admin.finance.statement') }}"><i class="bi bi-file-earmark-spreadsheet-fill text-info"></i> Account Statement (Ledger)</a>
                    </li>
                </ul>
            </li>
            @endif

            <!-- Reports -->
            @if(auth()->user()->hasPermission('reports'))
            <li class="sidebar-dropdown">
                <a href="#" aria-expanded="{{ request()->routeIs('admin.reports*') || request()->routeIs('admin.finance.statement*') ? 'true' : 'false' }}">
                    <i class="bi bi-bar-chart-fill"></i> Reports <i class="bi bi-chevron-right menu-arrow"></i>
                </a>
                <ul class="list-unstyled" style="display: {{ request()->routeIs('admin.reports*') || request()->routeIs('admin.finance.statement*') ? 'block' : 'none' }}">
                    <li class="{{ request()->routeIs('admin.reports.sales') ? 'active' : '' }}">
                        <a href="{{ route('admin.reports.sales') }}"><i class="bi bi-graph-up"></i> Sales Report</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.reports.purchases') ? 'active' : '' }}">
                        <a href="{{ route('admin.reports.purchases') }}"><i class="bi bi-cart-check-fill"></i> Purchases Report</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.reports.profit') ? 'active' : '' }}">
                        <a href="{{ route('admin.reports.profit') }}"><i class="bi bi-cash-stack"></i> Profit & Loss Report</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.reports.business-summary') ? 'active' : '' }}">
                        <a href="{{ route('admin.reports.business-summary') }}"><i class="bi bi-briefcase-fill"></i> Business Summary</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.reports.cashbook') ? 'active' : '' }}">
                        <a href="{{ route('admin.reports.cashbook') }}"><i class="bi bi-journal-bookmark-fill"></i> Cashbook Register</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.reports.stock') ? 'active' : '' }}">
                        <a href="{{ route('admin.reports.stock') }}"><i class="bi bi-box-seam"></i> Stock Report</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.reports.expenses') ? 'active' : '' }}">
                        <a href="{{ route('admin.reports.expenses') }}"><i class="bi bi-wallet"></i> Expense Report</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.finance.statement*') ? 'active' : '' }}">
                        <a href="{{ route('admin.finance.statement') }}"><i class="bi bi-file-earmark-spreadsheet-fill text-info"></i> Account Statement</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.reports.customer-ledger*') ? 'active' : '' }}">
                        <a href="{{ route('admin.reports.customer-ledger') }}"><i class="bi bi-person-lines-fill"></i> Customer Ledger</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.reports.vendor-ledger*') ? 'active' : '' }}">
                        <a href="{{ route('admin.reports.vendor-ledger') }}"><i class="bi bi-truck-flatbed"></i> Vendor Ledger</a>
                    </li>
                </ul>
            </li>
            @endif

            <!-- Users & Roles / Settings -->
            @if(auth()->user()->hasAnyPermission(['users', 'settings']))
            <div class="sidebar-divider"></div>
            <li class="sidebar-dropdown">
                <a href="#" aria-expanded="{{ request()->routeIs('admin.users*') || request()->routeIs('admin.roles*') || request()->routeIs('admin.settings*') ? 'true' : 'false' }}">
                    <i class="bi bi-person-gear"></i> Users & Roles <i class="bi bi-chevron-right menu-arrow"></i>
                </a>
                <ul class="list-unstyled" style="display: {{ request()->routeIs('admin.users*') || request()->routeIs('admin.roles*') || request()->routeIs('admin.settings*') ? 'block' : 'none' }}">
                    @if(auth()->user()->hasPermission('users.view'))
                    <li class="{{ request()->routeIs('admin.users*') ? 'active' : '' }}">
                        <a href="{{ route('admin.users.index') }}"><i class="bi bi-people-fill"></i> Users Management</a>
                    </li>
                    @endif
                    @if(auth()->user()->hasPermission('roles.view'))
                    <li class="{{ request()->routeIs('admin.roles*') ? 'active' : '' }}">
                        <a href="{{ route('admin.roles.index') }}"><i class="bi bi-shield-lock-fill"></i> Roles & Permissions</a>
                    </li>
                    @endif
                    @if(auth()->user()->hasPermission('settings'))
                    <li class="{{ request()->routeIs('admin.settings*') ? 'active' : '' }}">
                        <a href="{{ route('admin.settings.index') }}"><i class="bi bi-gear-fill"></i> Shop Settings</a>
                    </li>
                    <li class="{{ request()->routeIs('admin.ai.manage*') ? 'active' : '' }}">
                        <a href="{{ route('admin.ai.manage') }}"><i class="bi bi-stars"></i> AI Permissions</a>
                    </li>
                    @endif
                </ul>
            </li>
            @endif

            <hr style="border-color: rgba(255,255,255,0.1);">

            <!-- Install Mobile App (PWA Add to Home Screen) -->
            <li class="d-none" data-acp-install-btn>
                <a href="#" class="acp-sidebar-install-link">
                    <i class="bi bi-download text-warning"></i> Install Mobile App
                </a>
            </li>

            <!-- Profile & Logout -->
            <li>
                <a href="{{ route('profile.edit') }}"><i class="bi bi-person-circle"></i> Profile</a>
            </li>
            <li>
                <a href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </li>
        </ul>
    </nav>

    <!-- Logout Form -->
    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
        @csrf
    </form>

    @unless(request()->routeIs('admin.sales.pos'))
    <nav class="acp-mobile-bottom-nav" aria-label="Primary navigation">
        @if(auth()->user()->hasPermission('dashboard'))
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard*') ? 'active' : '' }}" @if(request()->routeIs('admin.dashboard*')) aria-current="page" @endif>
            <i class="bi bi-grid-1x2-fill"></i><span>Home</span>
        </a>
        @endif
        @if(auth()->user()->hasPermission('sales'))
        <a href="{{ route('admin.sales.pos') }}" class="{{ request()->routeIs('admin.sales.pos') ? 'active' : '' }}" @if(request()->routeIs('admin.sales.pos')) aria-current="page" @endif>
            <i class="bi bi-cart-check-fill"></i><span>POS</span>
        </a>
        @endif
        @if(auth()->user()->hasPermission('products'))
        <a href="{{ route('admin.products.index') }}" class="{{ request()->routeIs('admin.products*') ? 'active' : '' }}" @if(request()->routeIs('admin.products*')) aria-current="page" @endif>
            <i class="bi bi-box-seam-fill"></i><span>Products</span>
        </a>
        @endif
        @if(auth()->user()->hasAnyPermission(['reports', 'finance']))
        <a href="{{ route('admin.reports.cashbook') }}" class="{{ request()->routeIs('admin.reports*', 'admin.finance*') ? 'active' : '' }}" @if(request()->routeIs('admin.reports*', 'admin.finance*')) aria-current="page" @endif>
            <i class="bi bi-bar-chart-line-fill"></i><span>Reports</span>
        </a>
        @endif
        <button type="button" data-acp-mobile-menu aria-label="Open navigation menu">
            <i class="bi bi-grid"></i><span>More</span>
        </button>
    </nav>
    @endunless

    <!-- Main Page Content -->
    <main id="content">
        <div class="page-content p-3 p-md-4">
            @include('admin.partials.breadcrumbs')

            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" data-acp-flash="success">
                    <i class="bi bi-check-circle me-2"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" data-acp-flash="danger">
                    <i class="bi bi-exclamation-triangle me-2"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    @include('admin.partials.command-palette')

@if(app(\App\Services\AiPermissionService::class)->canUseAssistant(auth()->user()))
@include('admin.partials.ai-chat-widget')
@endif

    <!-- Native PWA Install App Banner (Add to Home Screen — Zero APK) -->
    <div id="acpInstallBanner" class="acp-install-banner" role="region" aria-label="Install Mobile App">
        <div class="acp-install-banner-left">
            <span class="acp-install-icon"><i class="bi bi-gem"></i></span>
            <div class="acp-install-text">
                <strong>{{ \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace') }} App</strong>
                <span>Add to Home Screen • Fast App Mode</span>
            </div>
        </div>
        <div class="acp-install-actions">
            <button type="button" class="acp-install-cta" data-acp-install-btn>
                <i class="bi bi-download"></i> Install
            </button>
            <button type="button" class="acp-install-close" data-acp-install-dismiss aria-label="Dismiss install banner">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    </div>

<script src="{{ asset('js/acp-ui.js') }}?v={{ filemtime(public_path('js/acp-ui.js')) }}"></script>
<script src="{{ asset('js/acp-shell.js') }}?v={{ filemtime(public_path('js/acp-shell.js')) }}"></script>
<script src="{{ asset('js/responsive-premium.js') }}?v={{ filemtime(public_path('js/responsive-premium.js')) }}"></script>
<script src="{{ asset('js/acp-responsive.js') }}?v={{ filemtime(public_path('js/acp-responsive.js')) }}"></script>
<script src="{{ asset('js/acp-pwa.js') }}?v={{ filemtime(public_path('js/acp-pwa.js')) }}"></script>
@stack('scripts')
</body>
</html>
