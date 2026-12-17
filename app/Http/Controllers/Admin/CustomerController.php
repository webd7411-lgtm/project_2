<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Account;
use App\Services\CustomerPaymentService;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    protected CustomerPaymentService $payments;

    public function __construct(CustomerPaymentService $payments)
    {
        $this->payments = $payments;

        $this->middleware('permission:customers.view')->only(['index', 'show']);
        $this->middleware('permission:customers.create')->only(['create', 'store']);
        $this->middleware('permission:customers.edit')->only(['edit', 'update']);
        $this->middleware('permission:customers.delete')->only(['destroy']);
        $this->middleware('permission:customers.payment')->only(['addPayment']);
    }
    public function index()
    {
        $customers = Customer::withCount('sales')->whereNull('deleted_at')->latest()->get();
        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        return redirect()->route('admin.customers.index', ['open_modal' => 1]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'balance' => 'nullable|numeric|min:0',
            'credit_allowed' => 'nullable',
            'credit_limit' => 'nullable|numeric|min:0',
        ]);

        $validated['credit_allowed'] = $request->boolean('credit_allowed', true);
        $validated['credit_limit'] = $request->credit_limit ?: 0;
        $validated['balance'] = $request->balance ?: 0;

        $customer = Customer::create($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'id' => $customer->id,
                'message' => 'Customer created successfully.',
                'customer' => $customer,
            ]);
        }

        return redirect()->route('admin.customers.index')->with('success', 'Customer created successfully.');
    }

    public function show(Customer $customer)
    {
        $customer->load(['sales' => fn($q) => $q->latest()->take(20), 'payments']);
        return view('customers.show', compact('customer'));
    }

    public function edit(Customer $customer)
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'credit_allowed' => 'nullable',
            'credit_limit' => 'nullable|numeric|min:0',
        ]);
        $validated['credit_allowed'] = $request->boolean('credit_allowed', false);
        $validated['credit_limit'] = $request->credit_limit ?: 0;

        $customer->update($validated);
        return redirect()->route('admin.customers.index')->with('success', 'Customer updated successfully.');
    }

    public function destroy(Customer $customer)
    {
        $hasSales = $customer->sales()->exists();
        $hasPayments = $customer->payments()->exists();
        $hasFinance = class_exists(\App\Models\FinanceTransaction::class) && \App\Models\FinanceTransaction::where('customer_id', $customer->id)->exists();
        $hasBalance = abs((float)$customer->balance) > 0.001;

        if ($hasSales || $hasPayments || $hasFinance || $hasBalance) {
            // Deactivate instead of delete when there is ledger / balance
            $customer->update(['is_active' => false]);

            return redirect()->route('admin.customers.index')
                ->with('info', "Customer '{$customer->name}' delete nahi kiya gaya kyunke iska ledger / record connect hai. Isay unactive (deactivate) kar diya gaya hai.");
        }

        $customer->delete();

        return redirect()->route('admin.customers.index')
            ->with('success', "Customer '{$customer->name}' kamiyabi se delete ho gaya (soft delete).");
    }

    /**
     * Display soft-deleted customers.
     */
    public function deleted()
    {
        $customers = Customer::withCount('sales')->onlyTrashed()->get();
        return view('customers.deleted', compact('customers'));
    }

    /**
     * Restore a soft-deleted customer.
     */
    public function restore(Customer $customer)
    {
        $customer->restore();
        $customer->update(['is_active' => true]);

        return redirect()->route('admin.customers.deleted')
            ->with('success', "Customer '{$customer->name}' restore kar diya gaya.");
    }

    public function addPayment(Request $request, Customer $customer)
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

        $this->payments->record(
            $customer,
            $account,
            (float) $request->amount,
            $request->payment_date,
            $request->notes
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'     => true,
                'message'     => 'Recovery payment of Rs. ' . number_format($request->amount, 2) . ' recorded successfully!',
                'new_balance' => $customer->fresh()->balance,
            ]);
        }

        return redirect()->back()->with('success', 'Recovery payment of Rs. ' . number_format($request->amount, 2) . ' recorded successfully from ' . $customer->name . '.');
    }
}
