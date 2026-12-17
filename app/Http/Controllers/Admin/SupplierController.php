<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Models\Account;
use App\Models\FinanceTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class SupplierController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:suppliers.view')->only(['index', 'show']);
        $this->middleware('permission:suppliers.create')->only(['create', 'store']);
        $this->middleware('permission:suppliers.edit')->only(['edit', 'update']);
        $this->middleware('permission:suppliers.delete')->only(['destroy']);
        $this->middleware('permission:suppliers.payment')->only(['addPayment']);
    }
    public function index()
    {
        $suppliers = Supplier::withCount('purchases')->whereNull('deleted_at')->latest()->get();
        return view('suppliers.index', compact('suppliers'));
    }

    public function create()
    {
        return redirect()->route('admin.suppliers.index', ['open_modal' => 1]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'balance' => 'nullable|numeric|min:0',
        ]);
        $validated['balance'] = $request->balance ?: 0;
        $supplier = Supplier::create($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Supplier / Vendor created successfully.',
                'supplier' => $supplier,
            ]);
        }

        return redirect()->route('admin.suppliers.index')->with('success', 'Supplier created successfully.');
    }

    public function show(Supplier $supplier)
    {
        $supplier->load(['purchases' => fn($q) => $q->latest()->take(20), 'payments']);
        return view('suppliers.show', compact('supplier'));
    }

    public function edit(Supplier $supplier)
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
        ]);
        $supplier->update($validated);
        return redirect()->route('admin.suppliers.index')->with('success', 'Supplier updated successfully.');
    }

    public function destroy(Supplier $supplier)
    {
        $hasPurchases = $supplier->purchases()->exists();
        $hasPayments = $supplier->payments()->exists();
        $hasFinance = class_exists(\App\Models\FinanceTransaction::class) && \App\Models\FinanceTransaction::where('supplier_id', $supplier->id)->exists();
        $hasBalance = abs((float)$supplier->balance) > 0.001;

        if ($hasPurchases || $hasPayments || $hasFinance || $hasBalance) {
            // Deactivate instead of delete when there is ledger / balance
            $supplier->update(['is_active' => false]);

            return redirect()->route('admin.suppliers.index')
                ->with('info', "Supplier / Vendor '{$supplier->name}' delete nahi kiya gaya kyunke iska ledger / record connect hai. Isay unactive (deactivate) kar diya gaya hai.");
        }

        $supplier->delete();

        return redirect()->route('admin.suppliers.index')
            ->with('success', "Supplier '{$supplier->name}' kamiyabi se delete ho gaya (soft delete).");
    }

    /**
     * Display soft-deleted suppliers.
     */
    public function deleted()
    {
        $suppliers = Supplier::withCount('purchases')->onlyTrashed()->get();
        return view('suppliers.deleted', compact('suppliers'));
    }

    /**
     * Restore a soft-deleted supplier.
     */
    public function restore(Supplier $supplier)
    {
        $supplier->restore();
        $supplier->update(['is_active' => true]);

        return redirect()->route('admin.suppliers.deleted')
            ->with('success', "Supplier '{$supplier->name}' restore kar diya gaya.");
    }

    public function addPayment(Request $request, Supplier $supplier)
    {
        $request->validate([
            'amount'         => 'required|numeric|min:0.01',
            'account_id'     => 'nullable|exists:accounts,id',
            'payment_method' => 'nullable|string',
            'payment_date'   => 'required|date',
            'notes'          => 'nullable|string|max:255',
        ]);

        $account = null;
        if ($request->account_id) {
            $account = Account::find($request->account_id);
        }
        if (!$account && $request->payment_method) {
            $account = Account::where('name', $request->payment_method)->first();
        }
        if (!$account) {
            $account = Account::where('is_active', true)->first() ?? Account::first();
        }

        DB::transaction(function () use ($request, $supplier, $account) {
            $paymentMethodName = $account ? $account->name : ($request->payment_method ?: 'Cash');

            $supplier->payments()->create([
                'amount'           => $request->amount,
                'account_id'       => $account ? $account->id : null,
                'payment_method'   => $paymentMethodName,
                'payment_date'     => $request->payment_date,
                'notes'            => $request->notes,
                'paymentable_type' => Supplier::class,
                'paymentable_id'   => $supplier->id,
            ]);

            $supplier->decrement('balance', $request->amount);

            if ($account) {
                // Debit the software account (paisa account se ada hua)
                $account->debit((float)$request->amount);

                // Record in Finance Transactions / Account Statement
                FinanceTransaction::create([
                    'voucher_number'   => FinanceTransaction::generateVoucherNumber('payment_out'),
                    'type'             => 'payment_out',
                    'category'         => 'supplier_payment',
                    'account_id'       => $account->id,
                    'supplier_id'      => $supplier->id,
                    'amount'           => (float)$request->amount,
                    'payment_method'   => $account->name,
                    'payment_date'     => $request->payment_date,
                    'reference_number' => 'PAY-SUPP-' . $supplier->id,
                    'notes'            => 'Supplier Payment: ' . $supplier->name . ($request->notes ? ' - ' . $request->notes : ''),
                    'user_id'          => Auth::id(),
                ]);
            }

            if (class_exists(\App\Models\AuditLog::class)) {
                \App\Models\AuditLog::record('Supplier Payment', "Supplier: {$supplier->name}, Amount: {$request->amount}, Account: {$paymentMethodName}");
            }
        });

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'     => true,
                'message'     => 'Supplier payment of Rs. ' . number_format($request->amount, 2) . ' recorded successfully!',
                'new_balance' => $supplier->fresh()->balance,
            ]);
        }

        return redirect()->back()->with('success', 'Supplier payment of Rs. ' . number_format($request->amount, 2) . ' recorded successfully to ' . $supplier->name . '.');
    }
}
