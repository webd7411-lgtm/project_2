<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Products table
        Schema::table('products', function (Blueprint $table) {
            $table->string('unit')->default('pc')->after('fabric'); // e.g. pc, meter, gaz, kg
            $table->string('sub_unit')->nullable()->after('unit'); // e.g. set, carton, dozen, box, packet
            $table->decimal('conversion_factor', 10, 2)->default(1.00)->after('sub_unit'); // e.g. 10 (1 set = 10 pcs)
            $table->decimal('sub_unit_price', 10, 2)->nullable()->after('selling_price'); // selling price of 1 set
            $table->decimal('sub_unit_purchase_price', 10, 2)->nullable()->after('purchase_price'); // purchase cost of 1 set
        });

        // Convert integer quantities to decimal for Gaz, Meter, Kg, etc. support
        DB::statement("ALTER TABLE `products` MODIFY `quantity` DECIMAL(10,2) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `products` MODIFY `min_stock_alert` DECIMAL(10,2) NOT NULL DEFAULT 5.00");

        // 2. Sale Items table
        Schema::table('sale_items', function (Blueprint $table) {
            $table->string('unit')->nullable()->after('quantity'); // unit used in sale: e.g. 'pc' or 'set'
            $table->decimal('unit_quantity', 10, 2)->nullable()->after('unit'); // quantity entered e.g. 1 set
            $table->decimal('base_quantity', 10, 2)->nullable()->after('unit_quantity'); // base units deducted e.g. 10 pcs
        });
        DB::statement("ALTER TABLE `sale_items` MODIFY `quantity` DECIMAL(10,2) NOT NULL");

        // 3. Purchase Items table
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->string('unit')->nullable()->after('quantity');
            $table->decimal('unit_quantity', 10, 2)->nullable()->after('unit');
            $table->decimal('base_quantity', 10, 2)->nullable()->after('unit_quantity');
        });
        DB::statement("ALTER TABLE `purchase_items` MODIFY `quantity` DECIMAL(10,2) NOT NULL");

        // 4. Warehouse Stock table
        DB::statement("ALTER TABLE `warehouse_stock` MODIFY `quantity` DECIMAL(10,2) NOT NULL DEFAULT 0.00");

        // 5. Stock Adjustments table
        DB::statement("ALTER TABLE `stock_adjustments` MODIFY `quantity_change` DECIMAL(10,2) NOT NULL");

        // 6. Returns table
        DB::statement("ALTER TABLE `returns` MODIFY `quantity` DECIMAL(10,2) NOT NULL");
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['unit', 'sub_unit', 'conversion_factor', 'sub_unit_price', 'sub_unit_purchase_price']);
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn(['unit', 'unit_quantity', 'base_quantity']);
        });

        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropColumn(['unit', 'unit_quantity', 'base_quantity']);
        });

        DB::statement("ALTER TABLE `products` MODIFY `quantity` INT NOT NULL DEFAULT 0");
        DB::statement("ALTER TABLE `products` MODIFY `min_stock_alert` INT NOT NULL DEFAULT 5");
        DB::statement("ALTER TABLE `sale_items` MODIFY `quantity` INT NOT NULL");
        DB::statement("ALTER TABLE `purchase_items` MODIFY `quantity` INT NOT NULL");
        DB::statement("ALTER TABLE `warehouse_stock` MODIFY `quantity` INT NOT NULL DEFAULT 0");
        DB::statement("ALTER TABLE `stock_adjustments` MODIFY `quantity_change` INT NOT NULL");
        DB::statement("ALTER TABLE `returns` MODIFY `quantity` INT NOT NULL");
    }
};
