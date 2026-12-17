@php
    $routeName = request()->route() ? request()->route()->getName() : '';
    $segments = $routeName ? explode('.', $routeName) : [];

    if (! empty($segments) && $segments[0] === 'admin') {
        array_shift($segments);
    }

    $segments = array_values(array_filter($segments, function ($segment) {
        return ! in_array($segment, ['index', 'id'], true);
    }));

    $labels = [
        'dashboard'        => 'Dashboard',
        'products'         => 'Products',
        'categories'       => 'Categories',
        'brands'           => 'Brands',
        'customers'        => 'Customers',
        'suppliers'        => 'Suppliers',
        'warehouses'       => 'Warehouses',
        'stock'            => 'Stock',
        'stock-transfers'  => 'Stock Transfers',
        'stock-adjustments'=> 'Stock Adjustments',
        'stock-history'    => 'Stock History',
        'purchases'        => 'Purchases',
        'bilties'          => 'Bilties',
        'sales'            => 'Sales',
        'pos'              => 'POS',
        'held'             => 'Held Sales',
        'returns'          => 'Returns',
        'expenses'         => 'Expenses',
        'finance'          => 'Finance',
        'payment-in'       => 'Payment In',
        'payment-out'      => 'Payment Out',
        'transfers'        => 'Fund Transfers',
        'accounts'         => 'Payment Accounts',
        'statement'        => 'Account Statement',
        'reports'          => 'Reports',
        'profit'           => 'Profit & Loss',
        'business-summary' => 'Business Summary',
        'cashbook'         => 'Cashbook',
        'customer-ledger'  => 'Customer Ledger',
        'vendor-ledger'    => 'Vendor Ledger',
        'users'            => 'Users',
        'roles'            => 'Roles',
        'settings'         => 'Settings',
        'ai'               => 'AI',
        'manage'           => 'Permissions',
        'edit'             => 'Edit',
        'create'           => 'Create',
        'show'             => 'Details',
        'deleted'          => 'Deleted',
        'new'              => 'New',
        'exchange'         => 'Exchange',
        'invoice'          => 'Invoice',
        'print'            => 'Print',
        'receive'          => 'Receive',
    ];

    // Fallback links for intermediate segments (deep routes rarely have an .index)
    $fallbacks = [
        'finance' => 'admin.finance.dashboard',
        'reports' => 'admin.reports.sales',
        'returns' => 'admin.returns.sales',
        'ai'      => 'admin.ai.manage',
    ];

    $crumbs = [];
    $walked = [];

    foreach ($segments as $segment) {
        $walked[] = $segment;
        $isLast = $segment === end($segments);

        $label = $labels[$segment] ?? \Illuminate\Support\Str::headline($segment);

        $url = null;

        if (! $isLast) {
            $candidates = [
                'admin.' . implode('.', $walked) . '.index',
                'admin.' . implode('.', $walked),
            ];

            if (isset($fallbacks[$segment])) {
                $candidates[] = $fallbacks[$segment];
            }

            foreach ($candidates as $candidate) {
                if (\Illuminate\Support\Facades\Route::has($candidate)) {
                    $url = route($candidate);
                    break;
                }
            }
        }

        // Avoid duplicated labels (e.g. Sales → Sales List)
        $previous = end($crumbs);
        if ($previous && strcasecmp($previous['label'], $label) === 0) {
            continue;
        }

        $crumbs[] = ['label' => $label, 'url' => $url];
    }
@endphp

@if(count($crumbs) >= 1 && ! (count($crumbs) === 1 && $crumbs[0]['label'] === 'Dashboard'))
    <nav class="acp-breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('admin.dashboard') }}" class="acp-home">
            <i class="bi bi-house-door-fill"></i> Home
        </a>

        @foreach($crumbs as $crumb)
            <span class="acp-sep" aria-hidden="true"><i class="bi bi-chevron-right"></i></span>

            @if($crumb['url'] && ! $loop->last)
                <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
            @else
                <span class="acp-current" aria-current="page">{{ $crumb['label'] }}</span>
            @endif
        @endforeach
    </nav>
@endif
