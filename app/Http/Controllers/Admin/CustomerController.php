<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Account;
use App\Models\FinanceTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class CustomerController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:customers.view')->only(['index', 'show']);
        $this->middleware('permission:customers.create')->only(['create', 'store']);
        $this->middleware('permission:customers.edit')->only(['edit', 'update']);
        $this->middleware('permission:customers.delete')->only(['destroy']);
        $this->middleware('permission:customers.payment')->only(['addPayment']);
    }
    public function index()
    {
        $customers = Customer::withCount('sales')->latest()->get();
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
            'balance' => 'nullable|numeric|min:0',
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
            $reasons = [];
            if ($hasSales) $reasons[] = 'Sales invoices mojood hain';
            if ($hasPayments) $reasons[] = 'Payment recovery records hain';
            if ($hasFinance) $reasons[] = 'Finance transactions mojood hain';
            if ($hasBalance) $reasons[] = 'Baqaya Balance mojood hai (Rs. ' . number_format($customer->balance, 2) . ')';

            return redirect()->route('admin.customers.index')
                ->with('error', "Customer '{$customer->name}' delete nahi ho sakta kyunke iska ledger / record connect hai: " . implode(', ', $reasons) . ".");
        }

        $customer->delete();
        return redirect()->route('admin.customers.index')->with('success', "Customer '{$customer->name}' kamiyabi se delete ho gaya.");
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

        DB::transaction(function () use ($request, $customer, $account) {
            $paymentMethodName = $account ? $account->name : ($request->payment_method ?: 'Cash');

            $customer->payments()->create([
                'amount'           => $request->amount,
                'account_id'       => $account ? $account->id : null,
                'payment_method'   => $paymentMethodName,
                'payment_date'     => $request->payment_date,
                'notes'            => $request->notes,
                'paymentable_type' => Customer::class,
                'paymentable_id'   => $customer->id,
            ]);

            $customer->decrement('balance', $request->amount);

            if ($account) {
                // Credit software account
                $account->credit((float)$request->amount);

                // Create Finance Transaction for Account Statement / Ledger
                FinanceTransaction::create([
                    'voucher_number'   => FinanceTransaction::generateVoucherNumber('payment_in'),
                    'type'             => 'payment_in',
                    'category'         => 'customer_payment',
                    'account_id'       => $account->id,
                    'customer_id'      => $customer->id,
                    'amount'           => (float)$request->amount,
                    'payment_method'   => $account->name,
                    'payment_date'     => $request->payment_date,
                    'reference_number' => 'REC-CUST-' . $customer->id,
                    'notes'            => 'Customer Recovery: ' . $customer->name . ($request->notes ? ' - ' . $request->notes : ''),
                    'user_id'          => Auth::id(),
                ]);
            }

            if (class_exists(\App\Models\AuditLog::class)) {
                \App\Models\AuditLog::record('Customer Recovery', "Customer: {$customer->name}, Amount: {$request->amount}, Account: {$paymentMethodName}");
            }
        });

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
