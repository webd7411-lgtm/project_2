<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Purchase header: lifecycle status + extra purchase details
        Schema::table('purchases', function (Blueprint $table) {
            if (!Schema::hasColumn('purchases', 'status')) {
                // Existing purchases already added their stock, so they count as received.
                $table->string('status', 30)->default('received')->after('purchase_date')->index();
            }
            if (!Schema::hasColumn('purchases', 'dispatched_at')) {
                $table->timestamp('dispatched_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('purchases', 'supplier_invoice_no')) {
                $table->string('supplier_invoice_no')->nullable()->after('purchase_number');
            }
            if (!Schema::hasColumn('purchases', 'discount')) {
                $table->decimal('discount', 10, 2)->default(0.00)->after('total_cost');
            }
        });

        // 2. Per-line receiving counters (quantities are in base units)
        Schema::table('purchase_items', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_items', 'received_quantity')) {
                $table->decimal('received_quantity', 10, 2)->default(0.00)->after('base_quantity');
            }
            if (!Schema::hasColumn('purchase_items', 'damaged_quantity')) {
                $table->decimal('damaged_quantity', 10, 2)->default(0.00)->after('received_quantity');
            }
            if (!Schema::hasColumn('purchase_items', 'short_quantity')) {
                $table->decimal('short_quantity', 10, 2)->default(0.00)->after('damaged_quantity');
            }
        });

        // Historical purchases already moved stock: mark them fully received so
        // they never ask for a GRN and never add stock twice.
        DB::table('purchase_items')->update(['received_quantity' => DB::raw('quantity')]);
        DB::table('purchases')->update(['status' => 'received']);

        // 3. Bilty / transport document
        if (!Schema::hasTable('bilties')) {
            Schema::create('bilties', function (Blueprint $table) {
                $table->id();
                $table->string('bilty_number')->unique();
                $table->string('transport_company')->nullable()->index();
                $table->date('bilty_date')->nullable();
                $table->date('dispatch_date')->nullable();
                $table->string('origin_city')->nullable();
                $table->string('destination_city')->nullable();
                $table->string('driver_name')->nullable();
                $table->string('vehicle_number')->nullable();
                $table->date('expected_arrival_date')->nullable();
                $table->decimal('transport_charges', 10, 2)->default(0.00);
                $table->decimal('bilty_charges', 10, 2)->default(0.00);
                $table->decimal('other_charges', 10, 2)->default(0.00);
                $table->string('attachment_path')->nullable();
                $table->text('remarks')->nullable();
                $table->string('status', 30)->default('in_transit')->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 4. One bilty may carry many purchases; one purchase may ship in many bilties
        if (!Schema::hasTable('bilty_purchase')) {
            Schema::create('bilty_purchase', function (Blueprint $table) {
                $table->id();
                $table->foreignId('bilty_id')->constrained()->cascadeOnDelete();
                $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['bilty_id', 'purchase_id']);
            });
        }

        // 5. Goods Receiving Note (GRN) header
        if (!Schema::hasTable('goods_receipts')) {
            Schema::create('goods_receipts', function (Blueprint $table) {
                $table->id();
                $table->string('grn_number')->unique();
                $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
                $table->foreignId('bilty_id')->nullable()->constrained()->nullOnDelete();
                $table->date('receipt_date');
                $table->text('remarks')->nullable();
                $table->decimal('total_received', 10, 2)->default(0.00);
                $table->decimal('total_damaged', 10, 2)->default(0.00);
                $table->decimal('total_short', 10, 2)->default(0.00);
                $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 6. Goods Receiving Note lines
        if (!Schema::hasTable('goods_receipt_items')) {
            Schema::create('goods_receipt_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('goods_receipt_id')->constrained()->cascadeOnDelete();
                $table->foreignId('purchase_item_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
                $table->string('unit', 20)->nullable();
                $table->decimal('ordered_quantity', 10, 2)->default(0.00);
                $table->decimal('previously_received_quantity', 10, 2)->default(0.00);
                $table->decimal('received_quantity', 10, 2)->default(0.00);
                $table->decimal('damaged_quantity', 10, 2)->default(0.00);
                $table->decimal('short_quantity', 10, 2)->default(0.00);
                $table->string('remarks')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('goods_receipt_items');
        Schema::dropIfExists('goods_receipts');
        Schema::dropIfExists('bilty_purchase');
        Schema::dropIfExists('bilties');

        Schema::table('purchase_items', function (Blueprint $table) {
            foreach (['received_quantity', 'damaged_quantity', 'short_quantity'] as $column) {
                if (Schema::hasColumn('purchase_items', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('purchases', function (Blueprint $table) {
            foreach (['status', 'dispatched_at', 'supplier_invoice_no', 'discount'] as $column) {
                if (Schema::hasColumn('purchases', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
