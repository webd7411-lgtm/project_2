<?php

/**
 * Ali Cut Peace — App Shell navigation registry (Phase 3)
 *
 * Single source of truth for the command palette (Ctrl + K).
 * Every item is permission-aware; the layout filters this list against the
 * logged-in user before it reaches the browser.
 *
 * Fields:
 *   group      Palette section heading
 *   label      Visible title
 *   route      Laravel route name (skipped automatically if it does not exist)
 *   icon       Bootstrap Icons class
 *   permission Permission module / ability name (null = always visible)
 *   keywords   Extra search terms (Roman Urdu + English synonyms)
 */
return [

    'groups' => [

        'Quick Actions' => [
            ['label' => 'New Sale (POS)',   'route' => 'admin.sales.pos',              'icon' => 'bi-cart-plus-fill',      'permission' => 'sales',                'keywords' => 'pos sell sale checkout naya bikri bill'],
            ['label' => 'Add Product',      'route' => 'admin.products.create',        'icon' => 'bi-box-seam-fill',       'permission' => 'products.create',      'keywords' => 'naya product item maal add'],
            ['label' => 'New Purchase',     'route' => 'admin.purchases.create',       'icon' => 'bi-cart-check-fill',     'permission' => 'purchases.create',     'keywords' => 'kharid purchase bill supplier'],
            ['label' => 'Add Customer',     'route' => 'admin.customers.create',       'icon' => 'bi-person-plus-fill',    'permission' => 'customers.create',     'keywords' => 'naya customer grahak party'],
            ['label' => 'Add Supplier',     'route' => 'admin.suppliers.create',       'icon' => 'bi-truck',               'permission' => 'suppliers.create',     'keywords' => 'naya supplier vendor'],
            ['label' => 'Add Expense',      'route' => 'admin.expenses.create',        'icon' => 'bi-wallet2',             'permission' => 'expenses.create',      'keywords' => 'kharcha expense'],
            ['label' => 'Payment In',       'route' => 'admin.finance.payment-in.create',  'icon' => 'bi-arrow-down-circle-fill', 'permission' => 'finance.payment_in',  'keywords' => 'wasooli receive cash in jama'],
            ['label' => 'Payment Out',      'route' => 'admin.finance.payment-out.create', 'icon' => 'bi-arrow-up-circle-fill',   'permission' => 'finance.payment_out', 'keywords' => 'adaigi pay cash out'],
            ['label' => 'Fund Transfer',    'route' => 'admin.finance.transfers.create',   'icon' => 'bi-arrow-left-right',       'permission' => 'finance.transfers',   'keywords' => 'account transfer khatay paisa'],
        ],

        'Pages' => [
            ['label' => 'Dashboard',        'route' => 'admin.dashboard',               'icon' => 'bi-grid-1x2-fill',       'permission' => 'dashboard',            'keywords' => 'home overview kpi'],
            ['label' => 'Products',         'route' => 'admin.products.index',          'icon' => 'bi-box-seam-fill',       'permission' => 'products',             'keywords' => 'items maal stock list'],
            ['label' => 'Categories',       'route' => 'admin.categories.index',        'icon' => 'bi-tags-fill',           'permission' => 'categories',           'keywords' => 'category qisam'],
            ['label' => 'Brands',           'route' => 'admin.brands.index',            'icon' => 'bi-bookmark-star-fill',  'permission' => 'brands',               'keywords' => 'brand company'],
            ['label' => 'Customers',        'route' => 'admin.customers.index',         'icon' => 'bi-person-fill',         'permission' => 'customers',            'keywords' => 'customer party grahak udhar dues'],
            ['label' => 'Suppliers',        'route' => 'admin.suppliers.index',         'icon' => 'bi-truck',               'permission' => 'suppliers',            'keywords' => 'supplier vendor payable'],
            ['label' => 'Warehouses',       'route' => 'admin.warehouses.index',        'icon' => 'bi-building',            'permission' => 'warehouses',           'keywords' => 'warehouse godown'],
            ['label' => 'Warehouse Stock',  'route' => 'admin.warehouses.stock',        'icon' => 'bi-boxes',               'permission' => 'warehouses',           'keywords' => 'stock inventory godown maal'],
            ['label' => 'Stock Transfers',  'route' => 'admin.stock-transfers.index',   'icon' => 'bi-arrow-left-right',    'permission' => 'stock-transfers',      'keywords' => 'transfer godown movement'],
            ['label' => 'Stock Adjustments','route' => 'admin.stock-adjustments.index', 'icon' => 'bi-sliders',             'permission' => 'stock-adjustments',    'keywords' => 'adjustment correction stock'],
            ['label' => 'Purchases',        'route' => 'admin.purchases.index',         'icon' => 'bi-cart-check-fill',     'permission' => 'purchases',            'keywords' => 'purchase kharid bills'],
            ['label' => 'Bilties',          'route' => 'admin.bilties.index',           'icon' => 'bi-truck-flatbed',       'permission' => 'purchases',            'keywords' => 'bilty transport loading'],
            ['label' => 'Sales List',       'route' => 'admin.sales.index',             'icon' => 'bi-receipt',             'permission' => 'sales',                'keywords' => 'sales invoice bills'],
            ['label' => 'Held Sales',       'route' => 'admin.sales.held',              'icon' => 'bi-pause-circle-fill',   'permission' => 'sales',                'keywords' => 'hold parked sale'],
            ['label' => 'Sales Returns',    'route' => 'admin.returns.sales',           'icon' => 'bi-arrow-return-left',   'permission' => 'returns',              'keywords' => 'return wapsi exchange'],
            ['label' => 'Purchase Returns', 'route' => 'admin.returns.purchases',       'icon' => 'bi-arrow-return-right',  'permission' => 'returns',              'keywords' => 'return wapsi supplier'],
            ['label' => 'Expenses',         'route' => 'admin.expenses.index',          'icon' => 'bi-wallet2',             'permission' => 'expenses',             'keywords' => 'kharcha expense'],
        ],

        'Finance' => [
            ['label' => 'Finance Dashboard','route' => 'admin.finance.dashboard',            'icon' => 'bi-cash-coin',                 'permission' => 'finance', 'keywords' => 'finance overview cash'],
            ['label' => 'Account Statement','route' => 'admin.finance.statement',            'icon' => 'bi-file-earmark-spreadsheet-fill','permission' => 'finance', 'keywords' => 'ledger statement khatay'],
            ['label' => 'Payment In',       'route' => 'admin.finance.payment-in.index',     'icon' => 'bi-arrow-down-circle-fill',    'permission' => 'finance', 'keywords' => 'receive wasooli jama'],
            ['label' => 'Payment Out',      'route' => 'admin.finance.payment-out.index',    'icon' => 'bi-arrow-up-circle-fill',      'permission' => 'finance', 'keywords' => 'pay adaigi'],
            ['label' => 'Fund Transfers',   'route' => 'admin.finance.transfers.index',      'icon' => 'bi-arrow-left-right',          'permission' => 'finance', 'keywords' => 'transfer accounts'],
            ['label' => 'Payment Accounts', 'route' => 'admin.finance.accounts.index',       'icon' => 'bi-bank2',                     'permission' => 'finance', 'keywords' => 'accounts khatay bank cash'],
        ],

        'Reports' => [
            ['label' => 'Sales Report',     'route' => 'admin.reports.sales',            'icon' => 'bi-graph-up',                    'permission' => 'reports', 'keywords' => 'report sales'],
            ['label' => 'Purchases Report', 'route' => 'admin.reports.purchases',        'icon' => 'bi-cart-check-fill',             'permission' => 'reports', 'keywords' => 'report purchase'],
            ['label' => 'Profit & Loss',    'route' => 'admin.reports.profit',           'icon' => 'bi-cash-stack',                  'permission' => 'reports', 'keywords' => 'profit loss munafa nuqsan'],
            ['label' => 'Business Summary', 'route' => 'admin.reports.business-summary', 'icon' => 'bi-briefcase-fill',              'permission' => 'reports', 'keywords' => 'summary business'],
            ['label' => 'Cashbook Register','route' => 'admin.reports.cashbook',         'icon' => 'bi-journal-bookmark-fill',       'permission' => 'reports', 'keywords' => 'cashbook register roznamcha'],
            ['label' => 'Stock Report',     'route' => 'admin.reports.stock',            'icon' => 'bi-box-seam',                    'permission' => 'reports', 'keywords' => 'stock report inventory'],
            ['label' => 'Expense Report',   'route' => 'admin.reports.expenses',         'icon' => 'bi-wallet',                      'permission' => 'reports', 'keywords' => 'expense report kharcha'],
            ['label' => 'Customer Ledger',  'route' => 'admin.reports.customer-ledger',  'icon' => 'bi-person-lines-fill',           'permission' => 'reports', 'keywords' => 'ledger customer khata'],
            ['label' => 'Vendor Ledger',    'route' => 'admin.reports.vendor-ledger',    'icon' => 'bi-truck-flatbed',               'permission' => 'reports', 'keywords' => 'ledger vendor supplier khata'],
        ],

        'Settings' => [
            ['label' => 'Users',            'route' => 'admin.users.index',    'icon' => 'bi-people-fill',       'permission' => 'users',    'keywords' => 'users staff team'],
            ['label' => 'Roles & Permissions','route' => 'admin.roles.index',  'icon' => 'bi-shield-lock-fill',  'permission' => 'roles',    'keywords' => 'roles permissions access'],
            ['label' => 'Shop Settings',    'route' => 'admin.settings.index', 'icon' => 'bi-gear-fill',         'permission' => 'settings', 'keywords' => 'settings shop profile'],
            ['label' => 'AI Permissions',   'route' => 'admin.ai.manage',      'icon' => 'bi-stars',             'permission' => 'settings', 'keywords' => 'ai assistant permissions'],
        ],
    ],
];
