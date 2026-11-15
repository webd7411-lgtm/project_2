<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'permissions',
        'is_system',
    ];

    protected $casts = [
        'permissions' => 'array',
        'is_system'   => 'boolean',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    /**
     * Check if this role grants a specific granular permission.
     */
    public function hasPermission(string $permission): bool
    {
        if ($this->slug === 'admin') {
            return true;
        }

        $perms = $this->permissions ?? [];
        if (empty($perms)) {
            return false;
        }

        // Direct match
        if (in_array($permission, $perms) || in_array('*', $perms)) {
            return true;
        }

        $parts = explode('.', $permission);
        $module = $parts[0];

        // Module wildcard check (e.g. 'products.*')
        if (in_array($module . '.*', $perms)) {
            return true;
        }

        // Backward compatibility: If role has general module 'products', it has all 'products.*'
        if (in_array($module, $perms)) {
            return true;
        }

        // If checking top-level module e.g. 'products'
        if (count($parts) === 1) {
            foreach ($perms as $p) {
                if (str_starts_with($p, $module . '.')) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Get a flat list of all defined system permission keys.
     */
    public static function allPermissionsList(): array
    {
        $all = [];
        foreach (self::groupedPermissions() as $group) {
            foreach ($group['permissions'] as $key => $label) {
                $all[] = $key;
            }
        }
        return $all;
    }

    /**
     * Grouped granular permissions covering all pages and individual CRUD actions.
     */
    public static function groupedPermissions(): array
    {
        return [
            'Dashboard' => [
                'icon' => 'bi bi-speedometer2',
                'description' => 'Main Dashboard analytics and business KPI cards',
                'permissions' => [
                    'dashboard.view' => 'View Dashboard & Statistics',
                ],
            ],

            'Products & Catalog' => [
                'icon' => 'bi bi-box-seam',
                'description' => 'Manage product items, prices, barcodes and stock tracking',
                'permissions' => [
                    'products.view'          => 'View Products List & Details',
                    'products.create'        => 'Add New Product',
                    'products.edit'          => 'Edit Product & Change Prices',
                    'products.delete'        => 'Delete Product',
                    'products.stock_history' => 'View Stock In/Out History Card',
                ],
            ],

            'Categories' => [
                'icon' => 'bi bi-tags',
                'description' => 'Fabric / cloth categories organization',
                'permissions' => [
                    'categories.view'   => 'View Categories',
                    'categories.create' => 'Add Category',
                    'categories.edit'   => 'Edit Category',
                    'categories.delete' => 'Delete Category',
                ],
            ],

            'Brands' => [
                'icon' => 'bi bi-patch-check',
                'description' => 'Textile mills and brand manufacturers',
                'permissions' => [
                    'brands.view'   => 'View Brands',
                    'brands.create' => 'Add Brand',
                    'brands.edit'   => 'Edit Brand',
                    'brands.delete' => 'Delete Brand',
                ],
            ],

            'Barcode System' => [
                'icon' => 'bi bi-upc-scan',
                'description' => 'Thermal roll barcode printing and scanner lookup',
                'permissions' => [
                    'barcode.generate' => 'Generate & Print Barcode Labels',
                    'barcode.search'   => 'Search Product by Barcode Scanner',
                ],
            ],

            'Warehouses & Godowns' => [
                'icon' => 'bi bi-building',
                'description' => 'Shop shelves and separate godown locations',
                'permissions' => [
                    'warehouses.view'   => 'View Warehouses & Godown Stocks',
                    'warehouses.create' => 'Add New Warehouse',
                    'warehouses.edit'   => 'Edit Warehouse Details',
                    'warehouses.delete' => 'Delete Warehouse',
                ],
            ],

            'Stock Transfers & Adjustments' => [
                'icon' => 'bi bi-arrow-left-right',
                'description' => 'Inter-branch godown transfers and damage adjustments',
                'permissions' => [
                    'stock_transfers.view'     => 'View Stock Transfers',
                    'stock_transfers.create'   => 'Create Stock Transfer between Warehouses',
                    'stock_adjustments.view'   => 'View Stock Adjustments (Loss/Audit)',
                    'stock_adjustments.create' => 'Record Stock Damage / Physical Audit Adjustment',
                ],
            ],

            'Sales & POS Counter' => [
                'icon' => 'bi bi-cart3',
                'description' => 'Counter billing, thermal receipt printing, and invoices',
                'permissions' => [
                    'sales.view'   => 'View Sales List & Invoices',
                    'sales.create' => 'Create POS Sale & Issue Bill',
                    'sales.delete' => 'Delete / Cancel Sale Invoice',
                ],
            ],

            'Sales Returns' => [
                'icon' => 'bi bi-arrow-counterclockwise',
                'description' => 'Customer returns, refunds and exchange adjustments',
                'permissions' => [
                    'returns.sales_view'   => 'View Sales Returns History',
                    'returns.sales_create' => 'Process Customer Sales Return / Refund',
                ],
            ],

            'Purchases & Vendor Invoices' => [
                'icon' => 'bi bi-cart-plus',
                'description' => 'Incoming stock purchase bills from cloth mills & suppliers',
                'permissions' => [
                    'purchases.view'   => 'View Purchases List & Invoices',
                    'purchases.create' => 'Add New Purchase Bill',
                    'purchases.delete' => 'Delete Purchase Bill',
                ],
            ],

            'Purchase Returns' => [
                'icon' => 'bi bi-arrow-return-right',
                'description' => 'Returning defective thaan or cloth back to vendor',
                'permissions' => [
                    'returns.purchases_view'   => 'View Purchase Returns History',
                    'returns.purchases_create' => 'Return Stock to Vendor / Supplier',
                ],
            ],

            'Customers Management' => [
                'icon' => 'bi bi-people',
                'description' => 'Customer directory, credit limits and recovery',
                'permissions' => [
                    'customers.view'    => 'View Customers List & Profile',
                    'customers.create'  => 'Add New Customer',
                    'customers.edit'    => 'Edit Customer Details & Credit Limit',
                    'customers.delete'  => 'Delete Customer Record',
                    'customers.payment' => 'Receive Customer Payment (Wasooli)',
                ],
            ],

            'Suppliers & Vendors' => [
                'icon' => 'bi bi-truck',
                'description' => 'Supplier directory, credit balance and vendor payments',
                'permissions' => [
                    'suppliers.view'    => 'View Suppliers List & Profile',
                    'suppliers.create'  => 'Add New Supplier',
                    'suppliers.edit'    => 'Edit Supplier Details',
                    'suppliers.delete'  => 'Delete Supplier Record',
                    'suppliers.payment' => 'Pay Supplier (Vendor Adaigi)',
                ],
            ],

            'Expenses (Dukaan Kharchay)' => [
                'icon' => 'bi bi-wallet2',
                'description' => 'Daily shop expenses: rent, electricity, refreshments, tea',
                'permissions' => [
                    'expenses.view'   => 'View Daily Expenses List',
                    'expenses.create' => 'Add New Expense Record',
                    'expenses.edit'   => 'Edit Expense Record',
                    'expenses.delete' => 'Delete Expense Record',
                ],
            ],

            'Finance & Cash Flow' => [
                'icon' => 'bi bi-cash-stack',
                'description' => 'Cash in hand, bank accounts, recoveries, vouchers and transfers',
                'permissions' => [
                    'finance.overview'           => 'View Finance Overview Dashboard',
                    'finance.payment_in'         => 'Record Payment In (Customer Recovery)',
                    'finance.payment_out'        => 'Record Payment Out (Supplier Payment)',
                    'finance.transfers'          => 'Transfer Funds Between Accounts',
                    'finance.delete_transaction' => 'Delete Financial Transaction / Voucher',
                    'accounts.view'              => 'View Cash & Bank Accounts & Balances',
                    'accounts.create'            => 'Create New Cash / Bank Account',
                    'accounts.edit'              => 'Edit Account Details',
                    'accounts.delete'            => 'Delete Cash / Bank Account',
                    'accounts.statement'         => 'View Account Statement / Ledger',
                ],
            ],

            'Reports & Analytics' => [
                'icon' => 'bi bi-bar-chart-fill',
                'description' => 'Business health, P&L, register, stock and party ledgers',
                'permissions' => [
                    'reports.sales'            => 'View Sales Report',
                    'reports.purchases'        => 'View Purchases Report',
                    'reports.profit'           => 'View Profit & Loss Report',
                    'reports.business_summary' => 'View Full Business Summary Report',
                    'reports.cashbook'         => 'View Cashbook Register (Daily Roznamcha)',
                    'reports.stock'            => 'View Current Stock Report & Values',
                    'reports.expenses'         => 'View Expenses Report',
                    'reports.customer_ledger'  => 'View Customer Ledger (Khaata)',
                    'reports.vendor_ledger'    => 'View Vendor / Supplier Ledger',
                ],
            ],

            'Users & Staff Management' => [
                'icon' => 'bi bi-person-badge',
                'description' => 'Staff login accounts, passwords and status control',
                'permissions' => [
                    'users.view'          => 'View Staff Users List',
                    'users.create'        => 'Add New Staff User Account',
                    'users.edit'          => 'Edit Staff User & Password',
                    'users.delete'        => 'Delete Staff User Account',
                    'users.toggle_status' => 'Activate / Deactivate Staff Login',
                ],
            ],

            'Roles & Permissions' => [
                'icon' => 'bi bi-shield-lock',
                'description' => 'Role definition and granular module permission management',
                'permissions' => [
                    'roles.view'   => 'View Roles & Assigned Permissions',
                    'roles.create' => 'Create Custom Staff Role',
                    'roles.edit'   => 'Edit Role Details & Permissions',
                    'roles.delete' => 'Delete Custom Role',
                ],
            ],

            'Shop Settings' => [
                'icon' => 'bi bi-gear-fill',
                'description' => 'Store profile, tax, receipt footer and preferences',
                'permissions' => [
                    'settings.view' => 'View Shop Settings',
                    'settings.edit' => 'Update Store Profile, Logo & Invoice Settings',
                ],
            ],
        ];
    }
}
