<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Account;
use App\Models\FinanceTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class ExpenseController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:expenses.view')->only(['index', 'show']);
        $this->middleware('permission:expenses.create')->only(['create', 'store']);
        $this->middleware('permission:expenses.edit')->only(['edit', 'update']);
        $this->middleware('permission:expenses.delete')->only(['destroy']);
    }
    public function index(Request $request)
    {
        $query = Expense::with('account');
        if ($request->filled('category')) $query->where('category', $request->category);
        if ($request->filled('account_id')) $query->where('account_id', $request->account_id);
        if ($request->filled('from')) $query->whereDate('expense_date', '>=', $request->from);
        if ($request->filled('to')) $query->whereDate('expense_date', '<=', $request->to);
        
        $expenses = $query->latest('expense_date')->latest('id')->get();
        $categories = Expense::distinct('category')->pluck('category');
        $accounts = Account::where('is_active', true)->get();
        $totalExpenses = $query->sum('amount');
        return view('expenses.index', compact('expenses', 'categories', 'accounts', 'totalExpenses'));
    }

    public function create()
    {
        $accounts = Account::where('is_active', true)->get();
        if ($accounts->isEmpty()) {
            $accounts = Account::all();
        }
        return view('expenses.create', compact('accounts'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'category'     => 'required|string|max:255',
            'account_id'   => 'required|exists:accounts,id',
            'amount'       => 'required|numeric|min:0.01',
            'description'  => 'nullable|string',
            'expense_date' => 'required|date',
        ]);

        DB::transaction(function () use ($request) {
            $account = Account::findOrFail($request->account_id);
            $amount = (float)$request->amount;

            $expense = Expense::create($request->all());

            // Deduct from software account
            $account->debit($amount);

            // Record in Finance Transactions / Account Statement
            FinanceTransaction::create([
                'voucher_number'   => FinanceTransaction::generateVoucherNumber('payment_out'),
                'type'             => 'payment_out',
                'category'         => 'direct_expense',
                'account_id'       => $account->id,
                'amount'           => $amount,
                'payment_method'   => $account->name,
                'payment_date'     => $request->expense_date,
                'reference_number' => 'EXP-' . $expense->id,
                'notes'            => 'Expense: ' . $expense->category . ($expense->description ? ' (' . $expense->description . ')' : ''),
                'user_id'          => Auth::id(),
            ]);
        });

        return redirect()->route('admin.expenses.index')->with('success', 'Expense recorded and deducted from account successfully.');
    }

    public function edit(Expense $expense)
    {
        $accounts = Account::where('is_active', true)->get();
        if ($accounts->isEmpty()) {
            $accounts = Account::all();
        }
        return view('expenses.edit', compact('expense', 'accounts'));
    }

    public function update(Request $request, Expense $expense)
    {
        $request->validate([
            'category'     => 'required|string|max:255',
            'account_id'   => 'required|exists:accounts,id',
            'amount'       => 'required|numeric|min:0.01',
            'description'  => 'nullable|string',
            'expense_date' => 'required|date',
        ]);

        DB::transaction(function () use ($request, $expense) {
            // Revert old transaction and account debit
            if ($expense->account_id && $expense->amount > 0) {
                $oldAcc = Account::find($expense->account_id);
                if ($oldAcc) {
                    $oldAcc->credit((float)$expense->amount);
                }
                FinanceTransaction::where('reference_number', 'EXP-' . $expense->id)->delete();
            }

            $expense->update($request->all());

            // Apply new debit to account
            $newAcc = Account::findOrFail($request->account_id);
            $newAmount = (float)$request->amount;
            $newAcc->debit($newAmount);

            // Record updated Finance Transaction
            FinanceTransaction::create([
                'voucher_number'   => FinanceTransaction::generateVoucherNumber('payment_out'),
                'type'             => 'payment_out',
                'category'         => 'direct_expense',
                'account_id'       => $newAcc->id,
                'amount'           => $newAmount,
                'payment_method'   => $newAcc->name,
                'payment_date'     => $request->expense_date,
                'reference_number' => 'EXP-' . $expense->id,
                'notes'            => 'Expense: ' . $expense->category . ($expense->description ? ' (' . $expense->description . ')' : ''),
                'user_id'          => Auth::id(),
            ]);
        });

        return redirect()->route('admin.expenses.index')->with('success', 'Expense updated successfully.');
    }

    public function destroy(Expense $expense)
    {
        DB::transaction(function () use ($expense) {
            if ($expense->account_id && $expense->amount > 0) {
                $acc = Account::find($expense->account_id);
                if ($acc) {
                    $acc->credit((float)$expense->amount);
                }
                FinanceTransaction::where('reference_number', 'EXP-' . $expense->id)->delete();
            }
            $expense->delete();
        });

        return redirect()->route('admin.expenses.index')->with('success', 'Expense deleted and refunded to account successfully.');
    }
}
