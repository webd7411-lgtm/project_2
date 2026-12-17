<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('returns', function (Blueprint $table) {
            $table->string('return_number', 40)->nullable()->after('type');
            $table->string('kind', 20)->default('bill')->after('return_number');
            $table->string('direction', 10)->nullable()->after('kind');
            $table->unsignedBigInteger('customer_id')->nullable()->after('reference_id');
            $table->unsignedBigInteger('supplier_id')->nullable()->after('customer_id');
            $table->unsignedBigInteger('warehouse_id')->nullable()->after('supplier_id');
            $table->string('unit', 50)->nullable()->after('quantity');
            $table->decimal('base_quantity', 10, 2)->default(0)->after('unit');
            $table->string('exchange_number', 40)->nullable()->after('base_quantity');
            $table->string('reference_number', 80)->nullable()->after('exchange_number');

            $table->index('kind');
            $table->index('exchange_number');
            $table->index('customer_id');
            $table->index('supplier_id');
        });
    }

    public function down(): void
    {
        Schema::table('returns', function (Blueprint $table) {
            $table->dropIndex(['kind']);
            $table->dropIndex(['exchange_number']);
            $table->dropIndex(['customer_id']);
            $table->dropIndex(['supplier_id']);

            $table->dropColumn([
                'reference_number', 'exchange_number', 'base_quantity', 'unit',
                'warehouse_id', 'supplier_id', 'customer_id', 'direction', 'kind', 'return_number',
            ]);
        });
    }
};
