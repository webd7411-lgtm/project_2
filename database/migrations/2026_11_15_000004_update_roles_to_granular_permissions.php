<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use App\Models\Role;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $allPermissions = Role::allPermissionsList();

        // 1. Admin: Has all permissions
        DB::table('roles')->where('slug', 'admin')->update([
            'permissions' => json_encode($allPermissions),
            'description' => 'Full unrestricted access to all modules, CRUD actions, financial controls, and system settings.',
        ]);

        // 2. Manager: Can create, view, edit all shop modules, inventory, sales, purchases, expenses and reports. Cannot modify roles/settings.
        $managerPerms = array_values(array_filter($allPermissions, function ($p) {
            return !str_starts_with($p, 'roles.') && !str_starts_with($p, 'settings.') && $p !== 'users.delete';
        }));
        DB::table('roles')->where('slug', 'manager')->update([
            'permissions' => json_encode($managerPerms),
            'description' => 'Oversees day-to-day operations: stock, purchases, sales, expenses, and business reports.',
        ]);

        // 3. Cashier / POS Operator
        $cashierPerms = [
            'dashboard.view',
            'sales.view',
            'sales.create',
            'returns.sales_view',
            'returns.sales_create',
            'customers.view',
            'customers.create',
            'customers.payment',
            'products.view',
            'barcode.search',
            'reports.cashbook',
        ];
        DB::table('roles')->where('slug', 'cashier')->update([
            'permissions' => json_encode($cashierPerms),
            'description' => 'Operates POS counter, issues customer invoices, accepts cash, and processes customer returns.',
        ]);

        // 4. Accountant / Finance
        $accountantPerms = [
            'dashboard.view',
            'finance.overview',
            'finance.payment_in',
            'finance.payment_out',
            'finance.transfers',
            'accounts.view',
            'accounts.statement',
            'expenses.view',
            'expenses.create',
            'expenses.edit',
            'customers.view',
            'customers.payment',
            'suppliers.view',
            'suppliers.payment',
            'sales.view',
            'purchases.view',
            'reports.sales',
            'reports.purchases',
            'reports.profit',
            'reports.cashbook',
            'reports.business_summary',
            'reports.expenses',
            'reports.customer_ledger',
            'reports.vendor_ledger',
        ];
        DB::table('roles')->where('slug', 'accountant')->update([
            'permissions' => json_encode($accountantPerms),
            'description' => 'Handles bank/cash accounts, customer recovery, supplier payments, expenses, and financial reports.',
        ]);

        // 5. Stock Keeper
        $stockKeeperPerms = [
            'dashboard.view',
            'products.view',
            'products.create',
            'products.edit',
            'products.stock_history',
            'categories.view',
            'categories.create',
            'categories.edit',
            'brands.view',
            'brands.create',
            'brands.edit',
            'barcode.generate',
            'barcode.search',
            'warehouses.view',
            'warehouses.create',
            'warehouses.edit',
            'stock_transfers.view',
            'stock_transfers.create',
            'stock_adjustments.view',
            'stock_adjustments.create',
            'purchases.view',
            'reports.stock',
        ];
        DB::table('roles')->where('slug', 'stock-keeper')->update([
            'permissions' => json_encode($stockKeeperPerms),
            'description' => 'Manages catalog items, stock audits, warehouse godowns, and transfers.',
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reversible if needed
    }
};
