<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Models\StockAdjustment;
use App\Models\Account;
use App\Models\FinanceTransaction;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class PurchaseController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:purchases.view')->only(['index', 'show']);
        $this->middleware('permission:purchases.create')->only(['create', 'store']);
        $this->middleware('permission:purchases.edit')->only(['edit', 'update']);
        $this->middleware('permission:purchases.delete')->only(['destroy']);
    }
    public function index()
    {
        $purchases = Purchase::with(['supplier', 'items.product'])->latest()->get();
        return view('purchases.index', compact('purchases'));
    }

    public function create()
    {
        $suppliers = Supplier::all();
        $products = Product::all();
        $warehouses = Warehouse::where('status', true)->get();
        $accounts = Account::where('is_active', true)->get();
        if ($accounts->isEmpty()) {
            $accounts = Account::all();
        }
        $purchaseNumber = 'PUR-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
        return view('purchases.create', compact('suppliers', 'products', 'warehouses', 'accounts', 'purchaseNumber'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'purchase_number' => 'required|string|unique:purchases',
            'supplier_id' => 'required|exists:suppliers,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'account_id' => 'nullable|exists:accounts,id',
            'purchase_date' => 'required|date',
            'total_cost' => 'required|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_status' => 'required|string|in:Paid,Partial,Due',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit' => 'nullable|string',
            'items.*.cost_price' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request) {
            $account = null;
            $paid = (float)($request->paid_amount ?? 0);
            if ($paid > 0) {
                $account = Account::find($request->account_id) ?? Account::where('is_active', true)->first();
            }

            $purchaseData = $request->only(['purchase_number', 'supplier_id', 'warehouse_id', 'purchase_date', 'total_cost', 'paid_amount', 'payment_status']);
            $purchaseData['account_id'] = $account ? $account->id : null;
            $purchase = Purchase::create($purchaseData);

            foreach ($request->items as $item) {
                $product = Product::findOrFail($item['product_id']);
                $unit = $item['unit'] ?? ($product->unit ?: 'pc');
                $unitQty = (float) $item['quantity'];

                $isSubUnit = (!empty($product->sub_unit) && strtolower($unit) === strtolower($product->sub_unit) && $product->conversion_factor > 0);
                $baseQtyAdded = $isSubUnit ? ($unitQty * (float)$product->conversion_factor) : $unitQty;

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $baseQtyAdded,
                    'unit' => $unit,
                    'unit_quantity' => $unitQty,
                    'base_quantity' => $baseQtyAdded,
                    'cost_price' => $item['cost_price'],
                ]);

                $product->increment('quantity', $baseQtyAdded);

                // Update warehouse stock
                if ($request->warehouse_id) {
                    \App\Models\WarehouseStock::updateOrCreate(
                        ['warehouse_id' => $request->warehouse_id, 'product_id' => $item['product_id']],
                        ['quantity' => \DB::raw('quantity + ' . $baseQtyAdded)]
                    );
                }

                StockAdjustment::create([
                    'product_id' => $item['product_id'],
                    'warehouse_id' => $request->warehouse_id,
                    'type' => 'Purchase',
                    'quantity_change' => $baseQtyAdded,
                    'reason' => 'Purchase #' . $purchase->purchase_number . ($isSubUnit ? " ({$unitQty} {$unit} = {$baseQtyAdded} {$product->unit})" : ''),
                ]);
            }

            // Deduct paid amount from software account and create Finance Transaction
            if ($paid > 0 && $account) {
                $account->debit($paid);

                FinanceTransaction::create([
                    'voucher_number'   => FinanceTransaction::generateVoucherNumber('payment_out'),
                    'type'             => 'payment_out',
                    'category'         => 'supplier_payment',
                    'account_id'       => $account->id,
                    'supplier_id'      => $request->supplier_id,
                    'amount'           => $paid,
                    'payment_method'   => $account->name,
                    'payment_date'     => $request->purchase_date,
                    'reference_number' => $purchase->purchase_number,
                    'notes'            => 'Purchase payment paid against Bill #' . $purchase->purchase_number,
                    'user_id'          => Auth::id(),
                ]);
            }

            // Update Supplier Balance (Unpaid amount added to balance)
            if ($request->supplier_id) {
                $due = (float)$request->total_cost - $paid;
                if ($due > 0) {
                    $supplier = Supplier::find($request->supplier_id);
                    if ($supplier) {
                        $supplier->increment('balance', $due);
                    }
                }
            }
        });

        return redirect()->route('admin.purchases.index')->with('success', 'Purchase created successfully.');
    }

    public function show(Purchase $purchase)
    {
        $purchase->load(['supplier', 'warehouse', 'account', 'items.product']);
        return view('purchases.show', compact('purchase'));
    }

    public function edit(Purchase $purchase)
    {
        $purchase->load(['supplier', 'warehouse', 'account', 'items.product']);
        $suppliers = Supplier::orderBy('name')->get();
        $warehouses = Warehouse::where('status', true)->orderBy('name')->get();
        $accounts = Account::where('is_active', true)->orderBy('name')->get();
        if ($accounts->isEmpty()) {
            $accounts = Account::all();
        }
        $products = Product::orderBy('name')->get();

        return view('purchases.edit', compact('purchase', 'suppliers', 'warehouses', 'accounts', 'products'));
    }

    public function update(Request $request, Purchase $purchase)
    {
        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_date' => 'required|date',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'account_id' => 'nullable|exists:accounts,id',
            'total_cost' => 'required|numeric|min:0',
            'paid_amount' => 'required|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit' => 'nullable|string',
            'items.*.cost_price' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $purchase) {
            // 1. REVERT PREVIOUS EFFECTS:
            // a) Decrement previously added stock
            foreach ($purchase->items as $oldItem) {
                $oldProduct = Product::find($oldItem->product_id);
                if ($oldProduct) {
                    $oldProduct->decrement('quantity', $oldItem->quantity);
                }
                if ($purchase->warehouse_id) {
                    \App\Models\WarehouseStock::where('warehouse_id', $purchase->warehouse_id)
                        ->where('product_id', $oldItem->product_id)
                        ->decrement('quantity', $oldItem->quantity);
                }
            }
            StockAdjustment::where('reason', 'like', 'Purchase #' . $purchase->purchase_number . '%')->delete();

            // b) Revert supplier balance due
            $oldDue = (float)$purchase->total_cost - (float)$purchase->paid_amount;
            if ($oldDue > 0 && $purchase->supplier_id) {
                $oldSupplier = Supplier::find($purchase->supplier_id);
                if ($oldSupplier) {
                    $oldSupplier->decrement('balance', $oldDue);
                }
            }

            // c) Revert payment from account
            if ($purchase->account_id && (float)$purchase->paid_amount > 0) {
                $oldAcc = Account::find($purchase->account_id);
                if ($oldAcc) {
                    $oldAcc->credit((float)$purchase->paid_amount);
                }
                FinanceTransaction::where('reference_number', $purchase->purchase_number)->delete();
            }

            $purchase->items()->delete();

            // 2. APPLY NEW VALUES:
            $paid = (float)$request->paid_amount;
            $totalCost = (float)$request->total_cost;
            if ($paid >= $totalCost && $totalCost > 0) {
                $paymentStatus = 'Paid';
            } elseif ($paid > 0) {
                $paymentStatus = 'Partial';
            } else {
                $paymentStatus = 'Due';
            }

            $account = null;
            if ($paid > 0) {
                $account = Account::find($request->account_id) ?? Account::where('is_active', true)->first();
            }

            $purchase->update([
                'supplier_id' => $request->supplier_id,
                'warehouse_id' => $request->warehouse_id,
                'purchase_date' => $request->purchase_date,
                'total_cost' => $totalCost,
                'paid_amount' => $paid,
                'payment_status' => $paymentStatus,
                'account_id' => $account ? $account->id : null,
            ]);

            // Apply new items & increment stock
            foreach ($request->items as $item) {
                $product = Product::findOrFail($item['product_id']);
                $unit = $item['unit'] ?? ($product->unit ?: 'pc');
                $unitQty = (float) $item['quantity'];

                $isSubUnit = (!empty($product->sub_unit) && strtolower($unit) === strtolower($product->sub_unit) && $product->conversion_factor > 0);
                $baseQtyAdded = $isSubUnit ? ($unitQty * (float)$product->conversion_factor) : $unitQty;

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $baseQtyAdded,
                    'unit' => $unit,
                    'unit_quantity' => $unitQty,
                    'base_quantity' => $baseQtyAdded,
                    'cost_price' => $item['cost_price'],
                ]);

                $product->increment('quantity', $baseQtyAdded);

                if ($request->warehouse_id) {
                    \App\Models\WarehouseStock::updateOrCreate(
                        ['warehouse_id' => $request->warehouse_id, 'product_id' => $item['product_id']],
                        ['quantity' => DB::raw('quantity + ' . $baseQtyAdded)]
                    );
                }

                StockAdjustment::create([
                    'product_id' => $item['product_id'],
                    'warehouse_id' => $request->warehouse_id,
                    'type' => 'Purchase',
                    'quantity_change' => $baseQtyAdded,
                    'reason' => 'Purchase #' . $purchase->purchase_number . ' (Updated)',
                ]);
            }

            // Deduct paid amount from software account and create Finance Transaction
            if ($paid > 0 && $account) {
                $account->debit($paid);

                FinanceTransaction::create([
                    'voucher_number'   => FinanceTransaction::generateVoucherNumber('payment_out'),
                    'type'             => 'payment_out',
                    'category'         => 'supplier_payment',
                    'account_id'       => $account->id,
                    'supplier_id'      => $request->supplier_id,
                    'amount'           => $paid,
                    'payment_method'   => $account->name,
                    'payment_date'     => $request->purchase_date,
                    'reference_number' => $purchase->purchase_number,
                    'notes'            => 'Purchase payment (Updated) against Bill #' . $purchase->purchase_number,
                    'user_id'          => Auth::id(),
                ]);
            }

            // Update Supplier Balance (Unpaid amount added to balance)
            if ($request->supplier_id) {
                $due = $totalCost - $paid;
                if ($due > 0) {
                    $supplier = Supplier::find($request->supplier_id);
                    if ($supplier) {
                        $supplier->increment('balance', $due);
                    }
                }
            }
        });

        return redirect()->route('admin.purchases.show', $purchase->id)->with('success', 'Purchase updated successfully.');
    }

    public function destroy(Request $request, Purchase $purchase)
    {
        if ($purchase->is_cancelled) {
            return back()->with('error', 'Yeh purchase bill pehle se hi Cancelled / Voided hai.');
        }

        $request->validate([
            'admin_password'      => 'required|string',
            'cancellation_reason' => 'required|string|min:4|max:500',
        ]);

        if (!$this->verifyAdminSecurity($request)) {
            return back()->with('error', 'Security Check Failed: Ghalat Admin Password ya Security PIN! Purchase delete / cancel nahi ho sakti.');
        }

        DB::transaction(function () use ($purchase, $request) {
            // 1. Revert payment back to account if paid
            if ($purchase->account_id && (float)$purchase->paid_amount > 0) {
                $account = Account::find($purchase->account_id);
                if ($account) {
                    $account->credit((float)$purchase->paid_amount);
                }
                FinanceTransaction::where('reference_number', $purchase->purchase_number)->delete();
            }

            // 2. Revert supplier balance due if any
            $due = (float)$purchase->total_cost - (float)$purchase->paid_amount;
            if ($due > 0 && $purchase->supplier_id) {
                $supplier = Supplier::find($purchase->supplier_id);
                if ($supplier) {
                    $supplier->decrement('balance', $due);
                }
            }

            // 3. Revert stock (decrement items)
            foreach ($purchase->items as $item) {
                $product = Product::find($item->product_id);
                if ($product) {
                    $product->decrement('quantity', $item->quantity);
                }
                if ($purchase->warehouse_id) {
                    \App\Models\WarehouseStock::where('warehouse_id', $purchase->warehouse_id)
                        ->where('product_id', $item->product_id)
                        ->decrement('quantity', $item->quantity);
                }
                StockAdjustment::create([
                    'product_id' => $item->product_id,
                    'warehouse_id' => $purchase->warehouse_id,
                    'type' => 'Stock Out',
                    'quantity_change' => -$item->quantity,
                    'reason' => 'Purchase #' . $purchase->purchase_number . ' Cancelled: ' . $request->cancellation_reason,
                ]);
            }

            // 4. Mark Purchase as CANCELLED (Preserve record for audit trail - Plan 3)
            $purchase->update([
                'is_cancelled'        => true,
                'payment_status'      => 'Cancelled',
                'cancelled_at'        => now(),
                'cancelled_by'        => Auth::id(),
                'cancellation_reason' => $request->cancellation_reason,
            ]);

            // 5. Plan 2: Record in Audit Log
            AuditLog::record(
                'Purchase Cancelled',
                "Purchase Bill #{$purchase->purchase_number} (Total Rs. " . number_format($purchase->total_cost, 2) . ") was VOIDED/CANCELLED by " . Auth::user()->name . ". Reason: {$request->cancellation_reason}"
            );
        });

        return redirect()->route('admin.purchases.index')->with('success', "Purchase Bill #{$purchase->purchase_number} kamyabi se Cancel / Void kar di gayi hai. Stock aur accounts revert ho gaye hain.");
    }

    protected function verifyAdminSecurity(Request $request): bool
    {
        $password = $request->input('admin_password');
        if (empty($password)) {
            return false;
        }

        if (Hash::check($password, Auth::user()->password)) {
            return true;
        }

        $adminUsers = User::where('role', 'admin')->get();
        foreach ($adminUsers as $admin) {
            if (Hash::check($password, $admin->password)) {
                return true;
            }
        }

        $pin = Setting::getValue('master_security_pin');
        if ($pin && (string)$pin === (string)$password) {
            return true;
        }

        return false;
    }
}
