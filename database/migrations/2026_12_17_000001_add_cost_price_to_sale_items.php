<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('sale_items', 'cost_price')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->decimal('cost_price', 15, 2)->nullable()->after('price');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sale_items', 'cost_price')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->dropColumn('cost_price');
            });
        }
    }
};
