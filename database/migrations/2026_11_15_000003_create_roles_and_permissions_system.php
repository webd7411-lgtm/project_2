<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Roles table
        if (!Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->json('permissions')->nullable();
                $table->boolean('is_system')->default(false);
                $table->timestamps();
            });
        }

        // 2. Add role_id, status, phone to users table
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'role_id')) {
                $table->foreignId('role_id')->nullable()->after('role')->constrained('roles')->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'status')) {
                $table->string('status')->default('active')->after('role_id');
            }
            if (!Schema::hasColumn('users', 'phone')) {
                $table->string('phone')->nullable()->after('email');
            }
        });

        // 3. Seed Default Roles
        $allPerms = [
            'dashboard', 'categories', 'brands', 'products', 'customers',
            'suppliers', 'purchases', 'sales', 'returns', 'expenses',
            'finance', 'reports', 'barcode', 'warehouses', 'stock-transfers',
            'stock-adjustments', 'settings', 'users'
        ];

        $defaultRoles = [
            [
                'name' => 'Administrator / Owner',
                'slug' => 'admin',
                'description' => 'Full unrestricted access to all modules, financial data, and system settings.',
                'permissions' => json_encode($allPerms),
                'is_system' => true,
            ],
            [
                'name' => 'Shop Manager',
                'slug' => 'manager',
                'description' => 'Oversees sales, inventory, purchases, expenses and reports. Cannot modify user accounts or core settings.',
                'permissions' => json_encode([
                    'dashboard', 'categories', 'brands', 'products', 'customers',
                    'suppliers', 'purchases', 'sales', 'returns', 'expenses',
                    'reports', 'barcode', 'warehouses', 'stock-transfers', 'stock-adjustments'
                ]),
                'is_system' => false,
            ],
            [
                'name' => 'Cashier / POS Operator',
                'slug' => 'cashier',
                'description' => 'Operates POS counter, issues invoices, receives payments, and views customers.',
                'permissions' => json_encode([
                    'dashboard', 'sales', 'customers', 'returns'
                ]),
                'is_system' => false,
            ],
            [
                'name' => 'Accountant / Finance',
                'slug' => 'accountant',
                'description' => 'Manages cash flow, Payment In/Out, Bank accounts, expenses, reports, and customer/vendor ledgers.',
                'permissions' => json_encode([
                    'dashboard', 'finance', 'expenses', 'reports', 'customers', 'suppliers'
                ]),
                'is_system' => false,
            ],
            [
                'name' => 'Stock / Inventory Keeper',
                'slug' => 'stock-keeper',
                'description' => 'Manages product catalog, stock transfers, barcode labels, and warehouse inventories.',
                'permissions' => json_encode([
                    'dashboard', 'products', 'categories', 'brands', 'purchases',
                    'warehouses', 'stock-transfers', 'stock-adjustments', 'barcode'
                ]),
                'is_system' => false,
            ],
        ];

        foreach ($defaultRoles as $role) {
            $existing = DB::table('roles')->where('slug', $role['slug'])->first();
            if (!$existing) {
                DB::table('roles')->insert(array_merge($role, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }

        // Link existing admin users to the admin role
        $adminRole = DB::table('roles')->where('slug', 'admin')->first();
        if ($adminRole) {
            DB::table('users')->where('role', 'admin')->whereNull('role_id')->update([
                'role_id' => $adminRole->id,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'role_id')) {
                $table->dropForeign(['role_id']);
                $table->dropColumn('role_id');
            }
            if (Schema::hasColumn('users', 'status')) {
                $table->dropColumn('status');
            }
            if (Schema::hasColumn('users', 'phone')) {
                $table->dropColumn('phone');
            }
        });

        Schema::dropIfExists('roles');
    }
};
