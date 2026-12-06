<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Product type: normal (default) | set | volume
        if (!Schema::hasColumn('products', 'product_type')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('product_type', 20)->default('normal')->after('name')->index();
            });
        }

        // 2. Volume variants (one row per volume of the same product)
        if (!Schema::hasTable('product_variants')) {
            Schema::create('product_variants', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->string('name'); // e.g. "Volume 24"
                $table->string('sku')->nullable();
                $table->string('barcode')->nullable()->index();
                $table->decimal('purchase_price', 10, 2)->default(0.00);
                $table->decimal('selling_price', 10, 2)->default(0.00);
                $table->decimal('quantity', 10, 2)->default(0.00);
                $table->decimal('min_stock_alert', 10, 2)->default(0.00);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['product_id', 'name']);
            });
        }

        // 3. Variant reference on transaction lines
        foreach (['purchase_items', 'sale_items'] as $tableName) {
            if (!Schema::hasColumn($tableName, 'variant_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreignId('variant_id')->nullable()->after('product_id')
                        ->constrained('product_variants')->nullOnDelete();
                });
            }
        }

        if (!Schema::hasColumn('returns', 'variant_id')) {
            Schema::table('returns', function (Blueprint $table) {
                $table->foreignId('variant_id')->nullable()->after('product_id')
                    ->constrained('product_variants')->nullOnDelete();
            });
        }

        // 4. Stock ledger additions (product type is derived from product, volume from variant)
        Schema::table('stock_adjustments', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_adjustments', 'variant_id')) {
                $table->foreignId('variant_id')->nullable()->after('product_id')
                    ->constrained('product_variants')->nullOnDelete();
            }
            if (!Schema::hasColumn('stock_adjustments', 'reference_number')) {
                $table->string('reference_number')->nullable()->after('type');
            }
            if (!Schema::hasColumn('stock_adjustments', 'unit')) {
                $table->string('unit', 20)->nullable()->after('quantity_change');
            }
            if (!Schema::hasColumn('stock_adjustments', 'previous_stock')) {
                $table->decimal('previous_stock', 12, 2)->nullable()->after('unit');
            }
            if (!Schema::hasColumn('stock_adjustments', 'new_stock')) {
                $table->decimal('new_stock', 12, 2)->nullable()->after('previous_stock');
            }
        });

        // 5. Warehouse stock per volume (variant_id = 0 means the base product row)
        Schema::table('warehouse_stock', function (Blueprint $table) {
            if (!Schema::hasColumn('warehouse_stock', 'variant_id')) {
                $table->unsignedBigInteger('variant_id')->default(0)->after('product_id')->index();
            }
        });

        // Replace the (warehouse, product) unique index with a variant-aware one.
        try {
            Schema::table('warehouse_stock', function (Blueprint $table) {
                $table->dropUnique('warehouse_stock_warehouse_id_product_id_unique');
            });
        } catch (\Throwable $e) {
            // Index already changed on a previous partial run.
        }

        try {
            Schema::table('warehouse_stock', function (Blueprint $table) {
                $table->unique(['warehouse_id', 'product_id', 'variant_id'], 'warehouse_stock_location_unique');
            });
        } catch (\Throwable $e) {
            // Index already exists.
        }
    }

    public function down(): void
    {
        try {
            Schema::table('warehouse_stock', function (Blueprint $table) {
                $table->dropUnique('warehouse_stock_location_unique');
            });
        } catch (\Throwable $e) {
        }

        Schema::table('warehouse_stock', function (Blueprint $table) {
            if (Schema::hasColumn('warehouse_stock', 'variant_id')) {
                $table->dropColumn('variant_id');
            }
        });

        Schema::table('stock_adjustments', function (Blueprint $table) {
            foreach (['previous_stock', 'new_stock', 'unit', 'reference_number'] as $col) {
                if (Schema::hasColumn('stock_adjustments', $col)) {
                    $table->dropColumn($col);
                }
            }
            if (Schema::hasColumn('stock_adjustments', 'variant_id')) {
                $table->dropConstrainedForeignId('variant_id');
            }
        });

        if (Schema::hasColumn('returns', 'variant_id')) {
            Schema::table('returns', function (Blueprint $table) {
                $table->dropConstrainedForeignId('variant_id');
            });
        }

        foreach (['purchase_items', 'sale_items'] as $tableName) {
            if (Schema::hasColumn($tableName, 'variant_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropConstrainedForeignId('variant_id');
                });
            }
        }

        Schema::dropIfExists('product_variants');

        if (Schema::hasColumn('products', 'product_type')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('product_type');
            });
        }
    }
};
