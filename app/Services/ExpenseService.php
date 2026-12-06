<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Expense;
use App\Models\FinanceTransaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Records an expense: expense row, account debit and the matching finance
 * transaction so the account statement always agrees with expenses.
 */
class ExpenseService
{
    /**
     * @param  array{category:string, account_id:int, amount:float|string, description?:string|null, expense_date:string}  $data
     */
    public function record(array $data, ?int $userId = null): Expense
    {
        return DB::transaction(function () use ($data, $userId) {
            $account = Account::lockForUpdate()->findOrFail($data['account_id']);
            $amount  = (float) $data['amount'];

            $expense = Expense::create([
                'category'     => $data['category'],
                'account_id'   => $account->id,
                'amount'       => $amount,
                'description'  => $data['description'] ?? null,
                'expense_date' => $data['expense_date'],
            ]);

            $account->debit($amount);

            FinanceTransaction::create([
                'voucher_number'   => FinanceTransaction::generateVoucherNumber('payment_out'),
                'type'             => 'payment_out',
                'category'         => 'direct_expense',
                'account_id'       => $account->id,
                'amount'           => $amount,
                'payment_method'   => $account->name,
                'payment_date'     => $data['expense_date'],
                'reference_number' => 'EXP-' . $expense->id,
                'notes'            => 'Expense: ' . $expense->category . ($expense->description ? ' (' . $expense->description . ')' : ''),
                'user_id'          => $userId ?: Auth::id(),
            ]);

            return $expense;
        });
    }
}
