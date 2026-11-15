<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Accounts Table (Cash, Bank, Mobile Wallets)
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g. Cash Counter, Meezan Bank, HBL, JazzCash
            $table->string('account_number')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('branch')->nullable();
            $table->decimal('opening_balance', 14, 2)->default(0.00);
            $table->decimal('current_balance', 14, 2)->default(0.00);
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Finance Transactions (Payment In, Payment Out, Fund Transfer)
        Schema::create('finance_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_number')->unique();
            $table->string('type'); // payment_in, payment_out, transfer
            $table->string('category'); // customer_payment, supplier_payment, direct_income, direct_expense, transfer
            $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->foreignId('to_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('payment_method')->default('Cash'); // Cash, Bank Transfer, Cheque, Online, Other
            $table->date('payment_date');
            $table->string('reference_number')->nullable(); // Cheque #, Trx ID, Slip #
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['type', 'payment_date']);
        });

        // Insert Default Account if none exists
        if (DB::table('accounts')->count() === 0) {
            DB::table('accounts')->insert([
                'name' => 'Cash in Hand (Counter)',
                'bank_name' => 'Cash Account',
                'account_number' => 'CASH-01',
                'opening_balance' => 0.00,
                'current_balance' => 0.00,
                'notes' => 'Primary cash counter account',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('finance_transactions');
        Schema::dropIfExists('accounts');
    }
};
