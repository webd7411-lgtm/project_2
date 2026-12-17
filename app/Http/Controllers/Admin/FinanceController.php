<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\FinanceTransaction;
use App\Models\Payment;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FinanceController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:finance.overview')->only(['dashboard']);
        $this->middleware('permission:finance.payment_in')->only(['paymentInIndex', 'paymentInCreate', 'paymentInStore', 'paymentInEdit', 'paymentInUpdate']);
        $this->middleware('permission:finance.payment_out')->only(['paymentOutIndex', 'paymentOutCreate', 'paymentOutStore', 'paymentOutEdit', 'paymentOutUpdate']);
        $this->middleware('permission:finance.transfers')->only(['transferIndex', 'transferCreate', 'transferStore']);
        $this->middleware('permission:finance.delete_transaction')->only(['destroy']);
        $this->middleware('permission:accounts.statement')->only(['statement', 'voucher']);
    }
    /**
     * Finance Dashboard & Overview
     */
    public function dashboard()
    {
        $accounts = Account::where('is_active', true)->get();
        $totalAccountBalance = $accounts->sum('current_balance');
        $totalReceivables = Customer::sum('balance'); // Customers owe us
        $totalPayables = Supplier::sum('balance');     // We owe suppliers

        $today = now()->toDateString();
        $todayIn = FinanceTransaction::where('type', 'payment_in')->whereDate('payment_date', $today)->sum('amount');
        $todayOut = FinanceTransaction::where('type', 'payment_out')->whereDate('payment_date', $today)->sum('amount');

        $thisMonth = now()->format('Y-m');
        $monthIn = FinanceTransaction::where('type', 'payment_in')->where('payment_date', 'like', "$thisMonth%")->sum('amount');
        $monthOut = FinanceTransaction::where('type', 'payment_out')->where('payment_date', 'like', "$thisMonth%")->sum('amount');

        $recentTransactions = FinanceTransaction::with(['account', 'toAccount', 'customer', 'supplier', 'user'])
            ->latest('payment_date')
            ->latest('id')
            ->take(15)
            ->get();

        return view('admin.finance.dashboard', compact(
            'accounts',
            'totalAccountBalance',
            'totalReceivables',
            'totalPayables',
            'todayIn',
            'todayOut',
            'monthIn',
            'monthOut',
            'recentTransactions'
        ));
    }

    /**
     * Payment In (Money Received / Customer Recovery) Index
     */
    public function paymentInIndex(Request $request)
    {
        $query = FinanceTransaction::with(['account', 'customer', 'user'])
            ->where('type', 'payment_in')
            ->where('category', '!=', 'pos_sale')
            ->where(function ($q) {
                $q->whereNull('reference_number')
                  ->orWhere('reference_number', 'not like', 'INV-%');
            })
            ->where(function ($q) {
                $q->whereNull('notes')
                  ->orWhere('notes', 'not like', '%POS Sale%');
            });

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }
        if ($request->filled('account_id')) {
            $query->where('account_id', $request->account_id);
        }
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }
        if ($request->filled('from')) {
            $query->whereDate('payment_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('payment_date', '<=', $request->to);
        }

        $totalAmount = (clone $query)->sum('amount');
        $transactions = $query->latest('payment_date')->latest('id')->paginate(25);

        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $accounts = Account::where('is_active', true)->get();

        return view('admin.finance.payment_in.index', compact('transactions', 'totalAmount', 'customers', 'accounts'));
    }

    /**
     * Create Payment In
     */
    public function paymentInCreate(Request $request)
    {
        return redirect()->route('admin.finance.payment-in.index', array_merge($request->query(), ['open_modal' => 1]));
    }

    /**
     * Store Payment In
     */
    public function paymentInStore(Request $request)
    {
        $request->validate([
            'category'       => 'required|in:customer_payment,direct_income',
            'customer_id'    => 'nullable|required_if:category,customer_payment|exists:customers,id',
            'account_id'     => 'required|exists:accounts,id',
            'amount'         => 'required|numeric|min:0.01',
            'payment_method' => 'required|string',
            'payment_date'   => 'required|date',
            'reference_number' => 'nullable|string|max:100',
            'notes'          => 'nullable|string|max:500',
        ]);

        return DB::transaction(function () use ($request) {
            $voucherNumber = FinanceTransaction::generateVoucherNumber('payment_in');

            $transaction = FinanceTransaction::create([
                'voucher_number'   => $voucherNumber,
                'type'             => 'payment_in',
                'category'         => $request->category,
                'account_id'       => $request->account_id,
                'customer_id'      => $request->category === 'customer_payment' ? $request->customer_id : null,
                'amount'           => $request->amount,
                'payment_method'   => $request->payment_method,
                'payment_date'     => $request->payment_date,
                'reference_number' => $request->reference_number,
                'notes'            => $request->notes,
                'user_id'          => Auth::id(),
            ]);

            // Credit the account
            $account = Account::findOrFail($request->account_id);
            $account->credit($request->amount);

            // Deduct customer due balance if customer payment
            if ($request->category === 'customer_payment' && $request->customer_id) {
                $customer = Customer::findOrFail($request->customer_id);
                $customer->decrement('balance', $request->amount);

                // Also maintain legacy payments table for backward compatibility
                $customer->payments()->create([
                    'amount'           => $request->amount,
                    'payment_method'   => $request->payment_method,
                    'payment_date'     => $request->payment_date,
                    'notes'            => "Voucher #{$voucherNumber} - " . ($request->notes ?? ''),
                    'paymentable_type' => Customer::class,
                    'paymentable_id'   => $customer->id,
                ]);
            }

            if (class_exists(AuditLog::class)) {
                $party = $transaction->customer ? $transaction->customer->name : 'Direct Income';
                AuditLog::record('Payment In', "Voucher: {$voucherNumber}, Amount: Rs. {$request->amount}, From: {$party}");
            }

            return redirect()->route('admin.finance.payment-in.index')
                ->with('success', "Payment In (Voucher #{$voucherNumber}) of Rs. " . number_format($request->amount, 2) . " recorded successfully!")
                ->with('voucher_id', $transaction->id);
        });
    }

    /**
     * Edit Payment In
     */
    public function paymentInEdit(FinanceTransaction $transaction)
    {
        if ($transaction->type !== 'payment_in') {
            abort(404);
        }
        if ($this->isLinkedSystemVoucher($transaction)) {
            return redirect()->route('admin.finance.payment-in.index')
                ->with('error', 'Yeh voucher Sale / Purchase / Return / Expense se linked hai. Isay directly Finance se edit nahi kiya ja sakta — asal bill/record se edit karein.');
        }
        $customers = Customer::where('is_active', true)
            ->when($transaction->customer_id, fn($q) => $q->orWhere('id', $transaction->customer_id))
            ->orderBy('name')
            ->get();
        $accounts = Account::where('is_active', true)->get();
        return view('admin.finance.payment_in.edit', compact('transaction', 'customers', 'accounts'));
    }

    /**
     * Update Payment In
     */
    public function paymentInUpdate(Request $request, FinanceTransaction $transaction)
    {
        if ($transaction->type !== 'payment_in') {
            abort(404);
        }
        if ($this->isLinkedSystemVoucher($transaction)) {
            return redirect()->route('admin.finance.payment-in.index')
                ->with('error', 'Yeh voucher Sale / Purchase / Return / Expense se linked hai. Isay directly Finance se edit nahi kiya ja sakta.');
        }

        $request->validate([
            'category'       => 'required|in:customer_payment,direct_income',
            'customer_id'    => 'nullable|required_if:category,customer_payment|exists:customers,id',
            'account_id'     => 'required|exists:accounts,id',
            'amount'         => 'required|numeric|min:0.01',
            'payment_method' => 'required|string',
            'payment_date'   => 'required|date',
            'reference_number' => 'nullable|string|max:100',
            'notes'          => 'nullable|string|max:500',
        ]);

        return DB::transaction(function () use ($request, $transaction) {
            // 1. REVERT PREVIOUS:
            $oldAccount = Account::find($transaction->account_id);
            if ($oldAccount) {
                $oldAccount->debit((float)$transaction->amount);
            }
            if ($transaction->category === 'customer_payment' && $transaction->customer_id) {
                $oldCustomer = Customer::find($transaction->customer_id);
                if ($oldCustomer) {
                    $oldCustomer->increment('balance', (float)$transaction->amount);
                }
            }

            // 2. APPLY NEW:
            $newAccount = Account::findOrFail($request->account_id);
            $newAccount->credit((float)$request->amount);

            if ($request->category === 'customer_payment' && $request->customer_id) {
                $newCustomer = Customer::findOrFail($request->customer_id);
                $newCustomer->decrement('balance', (float)$request->amount);
            }

            // Sync legacy payments row so Customer Ledger & Dashboard stay accurate
            $legacyPayment = Payment::where('paymentable_type', Customer::class)
                ->where('notes', 'like', "Voucher #{$transaction->voucher_number}%")
                ->first();
            if ($request->category === 'customer_payment' && $request->customer_id) {
                $legacyData = [
                    'amount'           => $request->amount,
                    'payment_method'   => $request->payment_method,
                    'payment_date'     => $request->payment_date,
                    'notes'            => "Voucher #{$transaction->voucher_number} - " . ($request->notes ?? ''),
                    'paymentable_type' => Customer::class,
                    'paymentable_id'   => $request->customer_id,
                ];
                if ($legacyPayment) {
                    $legacyPayment->update($legacyData);
                } else {
                    Payment::create($legacyData);
                }
            } elseif ($legacyPayment) {
                $legacyPayment->delete();
            }

            $transaction->update([
                'category'         => $request->category,
                'account_id'       => $request->account_id,
                'customer_id'      => $request->category === 'customer_payment' ? $request->customer_id : null,
                'amount'           => $request->amount,
                'payment_method'   => $request->payment_method,
                'payment_date'     => $request->payment_date,
                'reference_number' => $request->reference_number,
                'notes'            => $request->notes,
            ]);

            return redirect()->route('admin.finance.payment-in.index')
                ->with('success', "Payment In (Voucher #{$transaction->voucher_number}) updated successfully!");
        });
    }

    /**
     * Payment Out (Money Paid / Supplier Payment) Index
     */
    public function paymentOutIndex(Request $request)
    {
        $query = FinanceTransaction::with(['account', 'supplier', 'user'])
            ->where('type', 'payment_out');

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }
        if ($request->filled('account_id')) {
            $query->where('account_id', $request->account_id);
        }
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }
        if ($request->filled('from')) {
            $query->whereDate('payment_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('payment_date', '<=', $request->to);
        }

        $totalAmount = (clone $query)->sum('amount');
        $transactions = $query->latest('payment_date')->latest('id')->paginate(25);

        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $accounts = Account::where('is_active', true)->get();

        return view('admin.finance.payment_out.index', compact('transactions', 'totalAmount', 'suppliers', 'accounts'));
    }

    /**
     * Create Payment Out
     */
    public function paymentOutCreate(Request $request)
    {
        return redirect()->route('admin.finance.payment-out.index', array_merge($request->query(), ['open_modal' => 1]));
    }

    /**
     * Store Payment Out
     */
    public function paymentOutStore(Request $request)
    {
        $request->validate([
            'category'       => 'required|in:supplier_payment,direct_expense',
            'supplier_id'    => 'nullable|required_if:category,supplier_payment|exists:suppliers,id',
            'account_id'     => 'required|exists:accounts,id',
            'amount'         => 'required|numeric|min:0.01',
            'payment_method' => 'required|string',
            'payment_date'   => 'required|date',
            'reference_number' => 'nullable|string|max:100',
            'notes'          => 'nullable|string|max:500',
        ]);

        return DB::transaction(function () use ($request) {
            $account = Account::lockForUpdate()->findOrFail($request->account_id);
            if ((float) $account->current_balance < (float) $request->amount - 0.009) {
                return redirect()->back()->withInput()
                    ->with('error', "Insufficient balance in '{$account->name}'. Available: Rs. " . number_format((float) $account->current_balance, 2) . ", Requested: Rs. " . number_format((float) $request->amount, 2) . ".");
            }

            $voucherNumber = FinanceTransaction::generateVoucherNumber('payment_out');

            $transaction = FinanceTransaction::create([
                'voucher_number'   => $voucherNumber,
                'type'             => 'payment_out',
                'category'         => $request->category,
                'account_id'       => $request->account_id,
                'supplier_id'      => $request->category === 'supplier_payment' ? $request->supplier_id : null,
                'amount'           => $request->amount,
                'payment_method'   => $request->payment_method,
                'payment_date'     => $request->payment_date,
                'reference_number' => $request->reference_number,
                'notes'            => $request->notes,
                'user_id'          => Auth::id(),
            ]);

            // Debit the account
            $account->debit($request->amount);

            // Deduct supplier payable balance if supplier payment
            if ($request->category === 'supplier_payment' && $request->supplier_id) {
                $supplier = Supplier::findOrFail($request->supplier_id);
                $supplier->decrement('balance', $request->amount);

                // Legacy payments table sync
                $supplier->payments()->create([
                    'amount'           => $request->amount,
                    'payment_method'   => $request->payment_method,
                    'payment_date'     => $request->payment_date,
                    'notes'            => "Voucher #{$voucherNumber} - " . ($request->notes ?? ''),
                    'paymentable_type' => Supplier::class,
                    'paymentable_id'   => $supplier->id,
                ]);
            }

            if (class_exists(AuditLog::class)) {
                $party = $transaction->supplier ? $transaction->supplier->name : 'Direct Payment';
                AuditLog::record('Payment Out', "Voucher: {$voucherNumber}, Amount: Rs. {$request->amount}, To: {$party}");
            }

            return redirect()->route('admin.finance.payment-out.index')
                ->with('success', "Payment Out (Voucher #{$voucherNumber}) of Rs. " . number_format($request->amount, 2) . " recorded successfully!")
                ->with('voucher_id', $transaction->id);
        });
    }

    /**
     * Edit Payment Out
     */
    public function paymentOutEdit(FinanceTransaction $transaction)
    {
        if ($transaction->type !== 'payment_out') {
            abort(404);
        }
        if ($this->isLinkedSystemVoucher($transaction)) {
            return redirect()->route('admin.finance.payment-out.index')
                ->with('error', 'Yeh voucher Sale / Purchase / Return / Expense se linked hai. Isay directly Finance se edit nahi kiya ja sakta — asal bill/record se edit karein.');
        }
        $suppliers = Supplier::where('is_active', true)
            ->when($transaction->supplier_id, fn($q) => $q->orWhere('id', $transaction->supplier_id))
            ->orderBy('name')
            ->get();
        $accounts = Account::where('is_active', true)->get();
        return view('admin.finance.payment_out.edit', compact('transaction', 'suppliers', 'accounts'));
    }

    /**
     * Update Payment Out
     */
    public function paymentOutUpdate(Request $request, FinanceTransaction $transaction)
    {
        if ($transaction->type !== 'payment_out') {
            abort(404);
        }
        if ($this->isLinkedSystemVoucher($transaction)) {
            return redirect()->route('admin.finance.payment-out.index')
                ->with('error', 'Yeh voucher Sale / Purchase / Return / Expense se linked hai. Isay directly Finance se edit nahi kiya ja sakta.');
        }

        $request->validate([
            'category'       => 'required|in:supplier_payment,direct_expense',
            'supplier_id'    => 'nullable|required_if:category,supplier_payment|exists:suppliers,id',
            'account_id'     => 'required|exists:accounts,id',
            'amount'         => 'required|numeric|min:0.01',
            'payment_method' => 'required|string',
            'payment_date'   => 'required|date',
            'reference_number' => 'nullable|string|max:100',
            'notes'          => 'nullable|string|max:500',
        ]);

        return DB::transaction(function () use ($request, $transaction) {
            // Check overdraft before mutating balances
            $targetAccount = Account::lockForUpdate()->findOrFail($request->account_id);
            $effectiveAvailable = (float) $targetAccount->current_balance
                + ((int) $targetAccount->id === (int) $transaction->account_id ? (float) $transaction->amount : 0.0);
            if ($effectiveAvailable < (float) $request->amount - 0.009) {
                return redirect()->back()->withInput()
                    ->with('error', "Insufficient balance in '{$targetAccount->name}'. Available: Rs. " . number_format($effectiveAvailable, 2) . ".");
            }

            // 1. REVERT PREVIOUS:
            $oldAccount = Account::find($transaction->account_id);
            if ($oldAccount) {
                $oldAccount->credit((float)$transaction->amount);
            }
            if ($transaction->category === 'supplier_payment' && $transaction->supplier_id) {
                $oldSupplier = Supplier::find($transaction->supplier_id);
                if ($oldSupplier) {
                    $oldSupplier->increment('balance', (float)$transaction->amount);
                }
            }

            // 2. APPLY NEW:
            $newAccount = Account::findOrFail($request->account_id);
            $newAccount->debit((float)$request->amount);

            if ($request->category === 'supplier_payment' && $request->supplier_id) {
                $newSupplier = Supplier::findOrFail($request->supplier_id);
                $newSupplier->decrement('balance', (float)$request->amount);
            }

            // Sync legacy payments row so Vendor Ledger & Dashboard stay accurate
            $legacyPayment = Payment::where('paymentable_type', Supplier::class)
                ->where('notes', 'like', "Voucher #{$transaction->voucher_number}%")
                ->first();
            if ($request->category === 'supplier_payment' && $request->supplier_id) {
                $legacyData = [
                    'amount'           => $request->amount,
                    'payment_method'   => $request->payment_method,
                    'payment_date'     => $request->payment_date,
                    'notes'            => "Voucher #{$transaction->voucher_number} - " . ($request->notes ?? ''),
                    'paymentable_type' => Supplier::class,
                    'paymentable_id'   => $request->supplier_id,
                ];
                if ($legacyPayment) {
                    $legacyPayment->update($legacyData);
                } else {
                    Payment::create($legacyData);
                }
            } elseif ($legacyPayment) {
                $legacyPayment->delete();
            }

            $transaction->update([
                'category'         => $request->category,
                'account_id'       => $request->account_id,
                'supplier_id'      => $request->category === 'supplier_payment' ? $request->supplier_id : null,
                'amount'           => $request->amount,
                'payment_method'   => $request->payment_method,
                'payment_date'     => $request->payment_date,
                'reference_number' => $request->reference_number,
                'notes'            => $request->notes,
            ]);

            return redirect()->route('admin.finance.payment-out.index')
                ->with('success', "Payment Out (Voucher #{$transaction->voucher_number}) updated successfully!");
        });
    }

    /**
     * Account Transfers List
     */
    public function transferIndex()
    {
        $transfers = FinanceTransaction::with(['account', 'toAccount', 'user'])
            ->where('type', 'transfer')
            ->latest('payment_date')
            ->latest('id')
            ->paginate(25);

        return view('admin.finance.transfers.index', compact('transfers'));
    }

    /**
     * Create Fund Transfer
     */
    public function transferCreate()
    {
        $accounts = Account::where('is_active', true)->get();
        return view('admin.finance.transfers.create', compact('accounts'));
    }

    /**
     * Store Fund Transfer
     */
    public function transferStore(Request $request)
    {
        $request->validate([
            'from_account_id' => 'required|exists:accounts,id|different:to_account_id',
            'to_account_id'   => 'required|exists:accounts,id',
            'amount'          => 'required|numeric|min:0.01',
            'payment_date'    => 'required|date',
            'notes'           => 'nullable|string|max:500',
        ]);

        return DB::transaction(function () use ($request) {
            $fromAccount = Account::lockForUpdate()->findOrFail($request->from_account_id);
            $toAccount   = Account::lockForUpdate()->findOrFail($request->to_account_id);

            if ((float) $fromAccount->current_balance < (float) $request->amount - 0.009) {
                return redirect()->back()->withInput()
                    ->with('error', "Insufficient balance in '{$fromAccount->name}'. Available: Rs. " . number_format((float) $fromAccount->current_balance, 2) . ", Requested: Rs. " . number_format((float) $request->amount, 2) . ".");
            }

            $voucherNumber = FinanceTransaction::generateVoucherNumber('transfer');

            $transaction = FinanceTransaction::create([
                'voucher_number'   => $voucherNumber,
                'type'             => 'transfer',
                'category'         => 'transfer',
                'account_id'       => $fromAccount->id,
                'to_account_id'    => $toAccount->id,
                'amount'           => $request->amount,
                'payment_method'   => 'Internal Transfer',
                'payment_date'     => $request->payment_date,
                'notes'            => $request->notes,
                'user_id'          => Auth::id(),
            ]);

            // Transfer money
            $fromAccount->debit($request->amount);
            $toAccount->credit($request->amount);

            if (class_exists(AuditLog::class)) {
                AuditLog::record('Fund Transfer', "Transfer #{$voucherNumber} of Rs. {$request->amount} from {$fromAccount->name} to {$toAccount->name}");
            }

            return redirect()->route('admin.finance.transfers.index')
                ->with('success', "Transfer #{$voucherNumber} of Rs. " . number_format($request->amount, 2) . " completed successfully!");
        });
    }

    /**
     * Printable Voucher
     */
    public function voucher(FinanceTransaction $transaction)
    {
        $transaction->load(['account', 'toAccount', 'customer', 'supplier', 'user']);
        return view('admin.finance.voucher', compact('transaction'));
    }

    /**
     * Delete Transaction (Reverse entries)
     */
    public function destroy(FinanceTransaction $transaction)
    {
        if ($this->isLinkedSystemVoucher($transaction)) {
            return redirect()->back()
                ->with('error', 'Yeh voucher Sale / Purchase / Return / Expense se linked hai. Isay directly Finance se delete nahi kiya ja sakta — asal Sale/Purchase/Expense cancel ya delete karein.');
        }

        return DB::transaction(function () use ($transaction) {
            // Revert balances
            if ($transaction->type === 'payment_in') {
                if ($transaction->account) {
                    $transaction->account->debit($transaction->amount);
                }
                if ($transaction->category === 'customer_payment' && $transaction->customer) {
                    $transaction->customer->increment('balance', $transaction->amount);
                }
            } elseif ($transaction->type === 'payment_out') {
                if ($transaction->account) {
                    $transaction->account->credit($transaction->amount);
                }
                if ($transaction->category === 'supplier_payment' && $transaction->supplier) {
                    $transaction->supplier->increment('balance', $transaction->amount);
                }
            } elseif ($transaction->type === 'transfer') {
                if ($transaction->account) {
                    $transaction->account->credit($transaction->amount);
                }
                if ($transaction->toAccount) {
                    $transaction->toAccount->debit($transaction->amount);
                }
            }

            $voucherNumber = $transaction->voucher_number;

            // Remove matching legacy Payment row so Customer/Vendor Ledgers & Dashboard never show ghost entries
            if ($voucherNumber) {
                Payment::where('notes', 'like', "Voucher #{$voucherNumber}%")->delete();
            }

            $transaction->delete();

            if (class_exists(AuditLog::class)) {
                AuditLog::record('Transaction Deleted', "Deleted voucher #{$voucherNumber} and reversed balances.");
            }

            return redirect()->back()->with('success', "Transaction #{$voucherNumber} was deleted and balances were reversed.");
        });
    }

    /**
     * System-generated vouchers linked to Sales, Purchases, Returns, Exchanges, or Expenses
     * must be modified/cancelled from their originating module so accounts & bills stay in sync.
     */
    protected function isLinkedSystemVoucher(FinanceTransaction $transaction): bool
    {
        if ($transaction->sale_id !== null || $transaction->purchase_id !== null) {
            return true;
        }

        if (in_array($transaction->category, [
            'pos_sale',
            'customer_return',
            'supplier_return',
            'sale_exchange',
            'purchase_exchange',
        ], true)) {
            return true;
        }

        $ref = (string) ($transaction->reference_number ?? '');
        foreach (['EXP-', 'RET-', 'INV-', 'PUR-', 'RSN-', 'RPN-', 'EXS-'] as $prefix) {
            if ($ref !== '' && str_starts_with($ref, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Account Statement / Ledger History (Specific Account or All Accounts)
     */
    public function statement(Request $request)
    {
        $accounts = Account::where('is_active', true)->orderBy('name')->get();
        $selectedAccountId = $request->query('account_id');
        $selectedAccount = $selectedAccountId ? Account::find($selectedAccountId) : null;

        $from = $request->query('from');
        $to = $request->query('to');
        $type = $request->query('type'); // all, payment_in, payment_out, transfer
        $search = $request->query('search');

        // 1. Calculate Opening Balance before $from date
        $openingBalance = 0;

        if ($selectedAccount) {
            $openingBalance = (float) $selectedAccount->opening_balance;

            if ($from) {
                // Inflows before $from
                $priorIn = FinanceTransaction::where(function ($q) use ($selectedAccount) {
                        $q->where(function ($sq) use ($selectedAccount) {
                            $sq->where('account_id', $selectedAccount->id)
                               ->where('type', 'payment_in');
                        })->orWhere(function ($sq) use ($selectedAccount) {
                            $sq->where('to_account_id', $selectedAccount->id)
                               ->where('type', 'transfer');
                        });
                    })
                    ->whereDate('payment_date', '<', $from)
                    ->sum('amount');

                // Outflows before $from
                $priorOut = FinanceTransaction::where(function ($q) use ($selectedAccount) {
                        $q->where('account_id', $selectedAccount->id)
                          ->whereIn('type', ['payment_out', 'transfer']);
                    })
                    ->whereDate('payment_date', '<', $from)
                    ->sum('amount');

                $openingBalance = $openingBalance + (float) $priorIn - (float) $priorOut;
            }
        } else {
            // Consolidated all accounts
            $openingBalance = (float) Account::sum('opening_balance');

            if ($from) {
                $priorIn = FinanceTransaction::where('type', 'payment_in')
                    ->whereDate('payment_date', '<', $from)
                    ->sum('amount');

                $priorOut = FinanceTransaction::where('type', 'payment_out')
                    ->whereDate('payment_date', '<', $from)
                    ->sum('amount');

                $openingBalance = $openingBalance + (float) $priorIn - (float) $priorOut;
            }
        }

        // 2. Fetch Period Transactions
        $query = FinanceTransaction::with(['account', 'toAccount', 'customer', 'supplier', 'user']);

        if ($selectedAccount) {
            $query->where(function ($q) use ($selectedAccount) {
                $q->where('account_id', $selectedAccount->id)
                  ->orWhere('to_account_id', $selectedAccount->id);
            });
        }

        if ($from) {
            $query->whereDate('payment_date', '>=', $from);
        }
        if ($to) {
            $query->whereDate('payment_date', '<=', $to);
        }

        if ($type && $type !== 'all') {
            $query->where('type', $type);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('voucher_number', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%");
                  })
                  ->orWhereHas('supplier', function ($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        $transactions = $query->orderBy('payment_date', 'asc')->orderBy('id', 'asc')->get();

        // 3. Compute running balance and summary totals
        $runningBalance = $openingBalance;
        $totalIn = 0;
        $totalOut = 0;
        $statementRows = [];

        foreach ($transactions as $t) {
            $inAmount = 0;
            $outAmount = 0;

            if ($selectedAccount) {
                if ($t->type === 'payment_in' || ($t->type === 'transfer' && $t->to_account_id == $selectedAccount->id)) {
                    $inAmount = (float) $t->amount;
                    $totalIn += $inAmount;
                    $runningBalance += $inAmount;
                } else {
                    $outAmount = (float) $t->amount;
                    $totalOut += $outAmount;
                    $runningBalance -= $outAmount;
                }
            } else {
                // Consolidated view
                if ($t->type === 'payment_in') {
                    $inAmount = (float) $t->amount;
                    $totalIn += $inAmount;
                    $runningBalance += $inAmount;
                } elseif ($t->type === 'payment_out') {
                    $outAmount = (float) $t->amount;
                    $totalOut += $outAmount;
                    $runningBalance -= $outAmount;
                } elseif ($t->type === 'transfer') {
                    // Internal transfer between accounts (net cash position unchanged)
                    $inAmount = (float) $t->amount;
                    $outAmount = (float) $t->amount;
                }
            }

            $statementRows[] = [
                'transaction'     => $t,
                'in'              => $inAmount,
                'out'             => $outAmount,
                'running_balance' => $runningBalance,
            ];
        }

        $netCashFlow = $totalIn - $totalOut;
        $closingBalance = $runningBalance;

        return view('admin.finance.statement', compact(
            'accounts',
            'selectedAccount',
            'selectedAccountId',
            'from',
            'to',
            'type',
            'search',
            'openingBalance',
            'statementRows',
            'totalIn',
            'totalOut',
            'netCashFlow',
            'closingBalance'
        ));
    }
}
