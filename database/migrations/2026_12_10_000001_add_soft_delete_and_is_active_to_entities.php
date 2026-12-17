<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // --- Accounts: add soft delete ---
        Schema::table('accounts', function (Blueprint $table) {
            $table->softDeletes();
        });

        // --- Customers: add is_active + soft delete ---
        Schema::table('customers', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('balance');
            $table->softDeletes();
        });

        // --- Suppliers: add is_active + soft delete ---
        Schema::table('suppliers', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('balance');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn('is_active');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn('is_active');
        });

        Schema::table('accounts', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
