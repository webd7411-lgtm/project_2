<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // The legacy unique index prevents storing stock for more than one
        // volume of the same product in the same warehouse.
        $indexes = collect(DB::select('SHOW INDEX FROM warehouse_stock'))
            ->pluck('Key_name')
            ->unique();

        if (!$indexes->contains('warehouse_stock_product_id_index')) {
            Schema::table('warehouse_stock', function (Blueprint $table) {
                $table->index('product_id', 'warehouse_stock_product_id_index');
            });
        }

        if ($indexes->contains('warehouse_stock_warehouse_id_product_id_unique')) {
            DB::statement('ALTER TABLE `warehouse_stock` DROP INDEX `warehouse_stock_warehouse_id_product_id_unique`');
        }
    }

    public function down(): void
    {
        // Not restored: the legacy index conflicts with variant stock rows.
    }
};
