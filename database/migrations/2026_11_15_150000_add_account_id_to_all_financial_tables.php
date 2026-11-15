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
        if (Schema::hasTable('sales') && !Schema::hasColumn('sales', 'account_id')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->foreignId('account_id')->nullable()->after('payment_method')->constrained('accounts')->nullOnDelete();
            });
        }

        if (Schema::hasTable('purchases') && !Schema::hasColumn('purchases', 'account_id')) {
            Schema::table('purchases', function (Blueprint $table) {
                $table->foreignId('account_id')->nullable()->after('payment_status')->constrained('accounts')->nullOnDelete();
            });
        }

        if (Schema::hasTable('expenses') && !Schema::hasColumn('expenses', 'account_id')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->foreignId('account_id')->nullable()->after('category')->constrained('accounts')->nullOnDelete();
            });
        }

        if (Schema::hasTable('returns') && !Schema::hasColumn('returns', 'account_id')) {
            Schema::table('returns', function (Blueprint $table) {
                $table->foreignId('account_id')->nullable()->after('reason')->constrained('accounts')->nullOnDelete();
            });
        }

        if (Schema::hasTable('payments') && !Schema::hasColumn('payments', 'account_id')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->foreignId('account_id')->nullable()->after('payment_method')->constrained('accounts')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('sales') && Schema::hasColumn('sales', 'account_id')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->dropForeign(['account_id']);
                $table->dropColumn('account_id');
            });
        }

        if (Schema::hasTable('purchases') && Schema::hasColumn('purchases', 'account_id')) {
            Schema::table('purchases', function (Blueprint $table) {
                $table->dropForeign(['account_id']);
                $table->dropColumn('account_id');
            });
        }

        if (Schema::hasTable('expenses') && Schema::hasColumn('expenses', 'account_id')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropForeign(['account_id']);
                $table->dropColumn('account_id');
            });
        }

        if (Schema::hasTable('returns') && Schema::hasColumn('returns', 'account_id')) {
            Schema::table('returns', function (Blueprint $table) {
                $table->dropForeign(['account_id']);
                $table->dropColumn('account_id');
            });
        }

        if (Schema::hasTable('payments') && Schema::hasColumn('payments', 'account_id')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropForeign(['account_id']);
                $table->dropColumn('account_id');
            });
        }
    }
};
