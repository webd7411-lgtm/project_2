<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add role to users table if it doesn't exist
        if (!Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('staff')->after('password'); // admin or staff
            });
        }

        // 2. Categories
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        // 3. Brands
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        // 4. Products
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('barcode')->unique()->nullable();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->string('size')->nullable();
            $table->string('color')->nullable();
            $table->string('fabric')->nullable();
            $table->decimal('purchase_price', 10, 2)->default(0.00);
            $table->decimal('selling_price', 10, 2)->default(0.00);
            $table->decimal('discount', 10, 2)->default(0.00); // flat discount on item
            $table->integer('quantity')->default(0); // Current stock
            $table->integer('min_stock_alert')->default(5);
            $table->string('image_path')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // 5. Customers
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->decimal('balance', 10, 2)->default(0.00); // customer due/credit balance (positive = they owe us)
            $table->timestamps();
        });

        // 6. Suppliers
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->decimal('balance', 10, 2)->default(0.00); // supplier balance (positive = we owe them)
            $table->timestamps();
        });

        // 7. Expenses
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('category'); // Rent, Electricity, Salary, Transport, Internet, Miscellaneous
            $table->decimal('amount', 10, 2);
            $table->string('description')->nullable();
            $table->date('expense_date');
            $table->timestamps();
        });

        // 8. Purchases
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('purchase_number')->unique();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->date('purchase_date');
            $table->decimal('total_cost', 10, 2);
            $table->decimal('paid_amount', 10, 2)->default(0.00);
            $table->string('payment_status')->default('Due'); // Paid, Partial, Due
            $table->timestamps();
        });

        // 9. Purchase Items
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->integer('quantity');
            $table->decimal('cost_price', 10, 2);
            $table->timestamps();
        });

        // 10. Sales
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->date('sale_date');
            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount', 10, 2)->default(0.00);
            $table->decimal('tax', 10, 2)->default(0.00);
            $table->decimal('total', 10, 2);
            $table->decimal('paid_amount', 10, 2)->default(0.00);
            $table->string('payment_method')->default('Cash'); // Cash, Card, Bank, Mixed
            $table->string('payment_status')->default('Paid'); // Paid, Partial, Due
            $table->boolean('is_held')->default(false); // Held Invoice
            $table->string('hold_reference')->nullable();
            $table->timestamps();
        });

        // 11. Sale Items
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->integer('quantity');
            $table->decimal('price', 10, 2);
            $table->decimal('discount', 10, 2)->default(0.00);
            $table->decimal('total', 10, 2);
            $table->timestamps();
        });

        // 12. Payments (Customer recovery, supplier payments)
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('paymentable_type'); // App\Models\Customer or App\Models\Supplier
            $table->unsignedBigInteger('paymentable_id');
            $table->decimal('amount', 10, 2);
            $table->string('payment_method')->default('Cash'); // Cash, Card, Bank
            $table->date('payment_date');
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->index(['paymentable_type', 'paymentable_id']);
        });

        // 13. Stock Adjustments (Stock history, adjustment, damaged items)
        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // Adjustment, Damaged, Sale, Purchase, Return
            $table->integer('quantity_change'); // positive for additions, negative for reductions
            $table->string('reason')->nullable();
            $table->timestamps();
        });

        // 14. Returns (Sales Return, Purchase Return)
        Schema::create('returns', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // Sale, Purchase
            $table->unsignedBigInteger('reference_id'); // sale_id or purchase_id
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->integer('quantity');
            $table->decimal('refund_amount', 10, 2);
            $table->date('return_date');
            $table->string('reason')->nullable();
            $table->timestamps();
        });

        // 15. Settings
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // 16. Audit Logs
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->text('details')->nullable();
            $table->string('ip_address')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('returns');
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('products');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('categories');

        if (Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('role');
            });
        }
    }
};
