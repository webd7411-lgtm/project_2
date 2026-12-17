<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finance_transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('finance_transactions', 'sale_id')) {
                $table->unsignedBigInteger('sale_id')->nullable()->after('supplier_id')->index();
            }
            if (! Schema::hasColumn('finance_transactions', 'purchase_id')) {
                $table->unsignedBigInteger('purchase_id')->nullable()->after('sale_id')->index();
            }
        });

        if (! Schema::hasTable('sale_holds')) {
            Schema::create('sale_holds', function (Blueprint $table) {
                $table->id();
                $table->string('hold_number')->unique();
                $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
                $table->unsignedBigInteger('account_id')->nullable();
                $table->json('items');
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->decimal('discount', 15, 2)->default(0);
                $table->decimal('total', 15, 2)->default(0);
                $table->string('note')->nullable();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_holds');

        Schema::table('finance_transactions', function (Blueprint $table) {
            if (Schema::hasColumn('finance_transactions', 'purchase_id')) {
                $table->dropColumn('purchase_id');
            }
            if (Schema::hasColumn('finance_transactions', 'sale_id')) {
                $table->dropColumn('sale_id');
            }
        });
    }
};
