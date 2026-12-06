<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\FinanceTransaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Records money received from a customer: legacy payments row, customer
 * balance, account credit and the finance transaction (voucher) in one place.
 */
class CustomerPaymentService
{
    public function record(
        Customer $customer,
        ?Account $account,
        float $amount,
        ?string $paymentDate,
        ?string $note = null,
        ?int $userId = null
    ): ?FinanceTransaction {
        return DB::transaction(function () use ($customer, $account, $amount, $paymentDate, $note, $userId) {
            $paymentMethod = $account ? $account->name : 'Cash';

            $customer->payments()->create([
                'amount'           => $amount,
                'account_id'       => $account?->id,
                'payment_method'   => $paymentMethod,
                'payment_date'     => $paymentDate ?: now()->toDateString(),
                'notes'            => $note,
                'paymentable_type' => Customer::class,
                'paymentable_id'   => $customer->id,
            ]);

            $customer->decrement('balance', $amount);

            $transaction = null;

            if ($account) {
                $account->credit($amount);

                $transaction = FinanceTransaction::create([
                    'voucher_number'   => FinanceTransaction::generateVoucherNumber('payment_in'),
                    'type'             => 'payment_in',
                    'category'         => 'customer_payment',
                    'account_id'       => $account->id,
                    'customer_id'      => $customer->id,
                    'amount'           => $amount,
                    'payment_method'   => $account->name,
                    'payment_date'     => $paymentDate ?: now()->toDateString(),
                    'reference_number' => 'REC-CUST-' . $customer->id,
                    'notes'            => 'Customer Recovery: ' . $customer->name . ($note ? ' - ' . $note : ''),
                    'user_id'          => $userId ?: Auth::id(),
                ]);
            }

            AuditLog::record(
                'Customer Recovery',
                "Customer: {$customer->name}, Amount: {$amount}, Account: {$paymentMethod}"
            );

            return $transaction;
        });
    }
}
