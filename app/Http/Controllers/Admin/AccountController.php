<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\FinanceTransaction;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:accounts.view')->only(['index', 'show']);
        $this->middleware('permission:accounts.create')->only(['create', 'store']);
        $this->middleware('permission:accounts.edit')->only(['edit', 'update']);
        $this->middleware('permission:accounts.delete')->only(['destroy']);
    }
    /**
     * Display a listing of accounts.
     */
    public function index()
    {
        $accounts = Account::withCount('transactions')->whereNull('deleted_at')->get();
        $totalBalance = $accounts->sum('current_balance');

        return view('admin.finance.accounts.index', compact('accounts', 'totalBalance'));
    }

    /**
     * Display soft-deleted accounts.
     */
    public function deleted()
    {
        $accounts = Account::withCount('transactions')->onlyTrashed()->get();
        return view('admin.finance.accounts.deleted', compact('accounts'));
    }

    /**
     * Show the form for creating a new account.
     */
    public function create()
    {
        return view('admin.finance.accounts.create');
    }

    /**
     * Store a newly created account.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name'            => 'required|string|max:255',
            'bank_name'       => 'nullable|string|max:255',
            'account_number'  => 'nullable|string|max:100',
            'branch'          => 'nullable|string|max:255',
            'opening_balance' => 'required|numeric|min:0',
            'notes'           => 'nullable|string',
        ]);

        $account = Account::create([
            'name'            => $request->name,
            'bank_name'       => $request->bank_name,
            'account_number'  => $request->account_number,
            'branch'          => $request->branch,
            'opening_balance' => $request->opening_balance,
            'current_balance' => $request->opening_balance, // starts with opening balance
            'notes'           => $request->notes,
            'is_active'       => true,
        ]);

        if (class_exists(AuditLog::class)) {
            AuditLog::record('Account Created', "Account: {$account->name}, Opening Balance: Rs. {$account->opening_balance}");
        }

        return redirect()->route('admin.finance.accounts.index')->with('success', 'Account created successfully.');
    }

    /**
     * Display account ledger / details.
     */
    public function show(Account $account, Request $request)
    {
        $query = FinanceTransaction::with(['customer', 'supplier', 'user', 'toAccount', 'account'])
            ->where(function ($q) use ($account) {
                $q->where('account_id', $account->id)
                  ->orWhere('to_account_id', $account->id);
            });

        if ($request->filled('from')) {
            $query->whereDate('payment_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('payment_date', '<=', $request->to);
        }

        $transactions = $query->orderBy('payment_date', 'asc')->orderBy('id', 'asc')->get();

        // Calculate statistics
        $totalIn = 0;
        $totalOut = 0;

        foreach ($transactions as $t) {
            if ($t->type === 'payment_in' || ($t->type === 'transfer' && $t->to_account_id == $account->id)) {
                $totalIn += $t->amount;
            } else {
                $totalOut += $t->amount;
            }
        }

        return view('admin.finance.accounts.show', compact('account', 'transactions', 'totalIn', 'totalOut'));
    }

    /**
     * Show the form for editing an account.
     */
    public function edit(Account $account)
    {
        return view('admin.finance.accounts.edit', compact('account'));
    }

    /**
     * Update the specified account.
     */
    public function update(Request $request, Account $account)
    {
        $request->validate([
            'name'           => 'required|string|max:255',
            'bank_name'      => 'nullable|string|max:255',
            'account_number' => 'nullable|string|max:100',
            'branch'         => 'nullable|string|max:255',
            'notes'          => 'nullable|string',
            'is_active'      => 'boolean',
        ]);

        $account->update($request->only(['name', 'bank_name', 'account_number', 'branch', 'notes', 'is_active']));

        if (class_exists(AuditLog::class)) {
            AuditLog::record('Account Updated', "Account: {$account->name} updated");
        }

        return redirect()->route('admin.finance.accounts.index')->with('success', 'Account updated successfully.');
    }

    /**
     * Remove / Deactivate the specified account.
     */
    public function destroy(Account $account)
    {
        $hasTransactions = $account->transactions()->exists();
        $hasIncoming = $account->incomingTransfers()->exists();
        $hasBalance = abs((float)$account->current_balance) > 0.001;

        if ($hasTransactions || $hasIncoming || $hasBalance) {
            // Deactivate instead of delete when there are transactions / balance
            $account->update(['is_active' => false]);

            if (class_exists(AuditLog::class)) {
                AuditLog::record('Account Deactivated', "Account: {$account->name} deactivated (has transactions/balance)");
            }

            return redirect()->route('admin.finance.accounts.index')
                ->with('info', "Account '{$account->name}' delete nahi kiya gaya kyunke isme transactions / balance mojood hai. Isay unactive (deactivate) kar diya gaya hai.");
        }

        $account->delete();

        if (class_exists(AuditLog::class)) {
            AuditLog::record('Account Deleted', "Account: {$account->name} soft-deleted");
        }

        return redirect()->route('admin.finance.accounts.index')
            ->with('success', "Account '{$account->name}' kamiyabi se delete ho gaya (soft delete).");
    }

    /**
     * Restore a soft-deleted account.
     */
    public function restore(Account $account)
    {
        $account->restore();
        $account->update(['is_active' => true]);

        if (class_exists(AuditLog::class)) {
            AuditLog::record('Account Restored', "Account: {$account->name} restored");
        }

        return redirect()->route('admin.finance.accounts.deleted')
            ->with('success', "Account '{$account->name}' restore kar diya gaya.");
    }
}
