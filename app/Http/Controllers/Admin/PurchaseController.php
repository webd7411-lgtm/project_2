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
use App\Models\ProductVariant;
use App\Models\ProductReturn;
use App\Models\Setting;
use App\Services\InventoryService;
use App\Services\PurchaseTransitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class PurchaseController extends Controller
{
    protected InventoryService $inventory;
    protected PurchaseTransitService $transit;

    public function __construct(InventoryService $inventory, PurchaseTransitService $transit)
    {
        $this->inventory = $inventory;
        $this->transit = $transit;

        $this->middleware('permission:purchases.view')->only(['index', 'show']);
        $this->middleware('permission:purchases.create')->only(['create', 'store']);
        $this->middleware('permission:purchases.edit')->only(['edit', 'update']);
        $this->middleware('permission:purchases.delete')->only(['destroy']);
    }
    public function index()
    {
        $purchases = Purchase::with(['supplier', 'warehouse', 'items.product', 'items.variant', 'bilties'])->latest()->get();
        return view('purchases.index', compact('purchases'));
    }

    public function create()
    {
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $products = Product::with('activeVariants')->orderBy('name')->get();
        $warehouses = Warehouse::where('status', true)->get();
        $accounts = Account::where('is_active', true)->get();
        if ($accounts->isEmpty()) {
            $accounts = Account::all();
        }
        $purchaseNumber = \App\Services\CodeGenerator::next('purchases', 'purchase_number', 'PUR');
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
            'supplier_invoice_no' => 'nullable|string|max:100',
            'discount' => 'nullable|numeric|min:0',
            'total_cost' => 'required|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_status' => 'required|string|in:Paid,Partial,Due',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.variant_id' => 'nullable|exists:product_variants,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit' => 'nullable|string',
            'items.*.cost_price' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request) {
            // Server-side authoritative total calculation from item lines
            $resolvedLines = [];
            $itemsSubtotal = 0.0;
            foreach ($request->items as $item) {
                [$product, $variant, $unit, $unitQty, $baseQtyAdded, $isSubUnit] = $this->resolveLine($item);
                $costPrice = max(0.0, (float) $item['cost_price']);
                $itemsSubtotal += round($unitQty * $costPrice, 2);
                $resolvedLines[] = [$product, $variant, $unit, $unitQty, $baseQtyAdded, $costPrice];
            }

            $discount = round(min($itemsSubtotal, max(0.0, (float) ($request->discount ?? 0))), 2);
            $totalCost = round(max(0.0, $itemsSubtotal - $discount), 2);
            $paid = round(min(max(0.0, (float) ($request->paid_amount ?? 0)), $totalCost), 2);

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

            $purchaseData = $request->only(['purchase_number', 'supplier_invoice_no', 'supplier_id', 'warehouse_id', 'purchase_date']);
            $purchaseData['total_cost'] = $totalCost;
            $purchaseData['discount'] = $discount;
            $purchaseData['paid_amount'] = $paid;
            $purchaseData['payment_status'] = $paymentStatus;
            $purchaseData['account_id'] = $account ? $account->id : null;
            // Goods are booked immediately but stock only moves when a GRN is received.
            $purchaseData['status'] = PurchaseTransitService::STATUS_AWAITING_DISPATCH;
            $purchase = Purchase::create($purchaseData);

            foreach ($resolvedLines as [$product, $variant, $unit, $unitQty, $baseQtyAdded, $costPrice]) {
                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'quantity' => $baseQtyAdded,
                    'unit' => $unit,
                    'unit_quantity' => $unitQty,
                    'base_quantity' => $baseQtyAdded,
                    'received_quantity' => 0,
                    'cost_price' => $costPrice,
                ]);
                // No stock movement here: goods are in transit until a GRN is saved.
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
                    'purchase_id'      => $purchase->id,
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
                $due = round(max(0.0, $totalCost - $paid), 2);
                if ($due > 0) {
                    $supplier = Supplier::find($request->supplier_id);
                    if ($supplier) {
                        $supplier->increment('balance', $due);
                    }
                }
            }
        });

        return redirect()->route('admin.purchases.index')->with('success', 'Purchase recorded. Goods are awaiting dispatch / in transit until received through a GRN.');
    }

    public function show(Purchase $purchase)
    {
        $purchase->load([
            'supplier', 'warehouse', 'account',
            'items.product', 'items.variant',
            'bilties', 'receipts.items.product', 'receipts.items.variant',
        ]);
        $totals = $this->transit->totals($purchase);
        return view('purchases.show', compact('purchase', 'totals'));
    }

    public function edit(Purchase $purchase)
    {
        if ($purchase->is_cancelled) {
            return redirect()->route('admin.purchases.show', $purchase->id)
                ->with('error', 'Cancelled / Voided purchase edit nahi ki ja sakti.');
        }

        $purchase->load(['supplier', 'warehouse', 'account', 'items.product']);
        $suppliers = Supplier::where('is_active', true)
            ->when($purchase->supplier_id, fn($q) => $q->orWhere('id', $purchase->supplier_id))
            ->orderBy('name')
            ->get();
        $warehouses = Warehouse::where('status', true)->orderBy('name')->get();
        $accounts = Account::where('is_active', true)->orderBy('name')->get();
        if ($accounts->isEmpty()) {
            $accounts = Account::all();
        }
        $products = Product::with('activeVariants')->orderBy('name')->get();

        return view('purchases.edit', compact('purchase', 'suppliers', 'warehouses', 'accounts', 'products'));
    }

    public function update(Request $request, Purchase $purchase)
    {
        if ($purchase->is_cancelled) {
            return redirect()->route('admin.purchases.show', $purchase->id)
                ->with('error', 'Cancelled / Voided purchase edit nahi ki ja sakti.');
        }

        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'supplier_invoice_no' => 'nullable|string|max:100',
            'discount' => 'nullable|numeric|min:0',
            'purchase_date' => 'required|date',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'account_id' => 'nullable|exists:accounts,id',
            'total_cost' => 'required|numeric|min:0',
            'paid_amount' => 'required|numeric|min:0',
            'items' => 'nullable|array',
            'items.*.product_id' => 'required_with:items|exists:products,id',
            'items.*.variant_id' => 'nullable|exists:product_variants,id',
            'items.*.quantity' => 'required_with:items|numeric|min:0.01',
            'items.*.unit' => 'nullable|string',
            'items.*.cost_price' => 'required_with:items|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $purchase) {
            // Stock was never added at purchase entry (goods are in transit), so an
            // edit only touches the bill. Once goods are received the item lines are
            // locked; quantities must be corrected through returns/GRN instead.
            $hasReceipts = $purchase->receipts()->exists();
            if ($hasReceipts) {
                $request->merge(['items' => []]);
            }

            // a) Revert supplier balance due
            $oldDue = (float)$purchase->total_cost - (float)$purchase->paid_amount;
            if ($oldDue > 0 && $purchase->supplier_id) {
                $oldSupplier = Supplier::find($purchase->supplier_id);
                if ($oldSupplier) {
                    $oldSupplier->decrement('balance', $oldDue);
                }
            }

            // c) Revert only this purchase bill's own payment vouchers.
            $this->revertPurchasePayments($purchase);

            if (!$hasReceipts) {
                $purchase->items()->delete();
            }

            // 2. APPLY NEW VALUES:
            $resolvedLines = [];
            $itemsSubtotal = 0.0;
            if (!$hasReceipts && !empty($request->items)) {
                foreach ($request->items as $item) {
                    [$product, $variant, $unit, $unitQty, $baseQtyAdded, $isSubUnit] = $this->resolveLine($item);
                    $costPrice = max(0.0, (float) $item['cost_price']);
                    $itemsSubtotal += round($unitQty * $costPrice, 2);
                    $resolvedLines[] = [$product, $variant, $unit, $unitQty, $baseQtyAdded, $costPrice];
                }
                $discount = round(min($itemsSubtotal, max(0.0, (float) ($request->discount ?? 0))), 2);
                $totalCost = round(max(0.0, $itemsSubtotal - $discount), 2);
            } else {
                // Items are locked after GRN; recompute from existing locked items
                $itemsSubtotal = (float) $purchase->items->sum(fn ($i) => round(((float) ($i->unit_quantity ?: $i->quantity)) * (float) $i->cost_price, 2));
                $discount = round(min($itemsSubtotal, max(0.0, (float) ($request->discount ?? 0))), 2);
                $totalCost = round(max(0.0, $itemsSubtotal - $discount), 2);
            }

            $paid = round(min(max(0.0, (float) $request->paid_amount), $totalCost), 2);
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
                'supplier_invoice_no' => $request->supplier_invoice_no,
                'supplier_id' => $request->supplier_id,
                'warehouse_id' => $request->warehouse_id,
                'purchase_date' => $request->purchase_date,
                'total_cost' => $totalCost,
                'discount' => $discount,
                'paid_amount' => $paid,
                'payment_status' => $paymentStatus,
                'account_id' => $account ? $account->id : null,
            ]);

            // Apply new item lines (no stock movement until goods are received)
            foreach ($resolvedLines as [$product, $variant, $unit, $unitQty, $baseQtyAdded, $costPrice]) {
                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'quantity' => $baseQtyAdded,
                    'unit' => $unit,
                    'unit_quantity' => $unitQty,
                    'base_quantity' => $baseQtyAdded,
                    'received_quantity' => 0,
                    'cost_price' => $costPrice,
                ]);
            }

            $this->transit->refreshStatus($purchase->fresh('items'));

            // Deduct paid amount from software account and create Finance Transaction
            if ($paid > 0 && $account) {
                $account->debit($paid);

                FinanceTransaction::create([
                    'voucher_number'   => FinanceTransaction::generateVoucherNumber('payment_out'),
                    'type'             => 'payment_out',
                    'category'         => 'supplier_payment',
                    'account_id'       => $account->id,
                    'supplier_id'      => $request->supplier_id,
                    'purchase_id'      => $purchase->id,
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
                $due = max(0, $totalCost - $paid);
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

        $hasReturns = ProductReturn::where('type', 'Purchase')
            ->where('reference_id', $purchase->id)
            ->exists();
        if ($hasReturns) {
            return back()->with('error', 'Is purchase bill par pehle se return/exchange record mojood hai — direct cancel karne se stock aur supplier ledger double-adjust ho sakte hain. Baqi items ke liye Purchase Return use karein.');
        }

        $request->validate([
            'admin_password'      => 'required|string',
            'cancellation_reason' => 'required|string|min:4|max:500',
        ]);

        if (!$this->verifyAdminSecurity($request)) {
            return back()->with('error', 'Security Check Failed: Ghalat Admin Password ya Security PIN! Purchase delete / cancel nahi ho sakti.');
        }

        DB::transaction(function () use ($purchase, $request) {
            // 1. Revert only this bill's own payment vouchers
            $this->revertPurchasePayments($purchase);

            // 2. Revert supplier balance due if any
            $due = (float)$purchase->total_cost - (float)$purchase->paid_amount;
            if ($due > 0 && $purchase->supplier_id) {
                $supplier = Supplier::find($purchase->supplier_id);
                if ($supplier) {
                    $supplier->decrement('balance', $due);
                }
            }

            // 3. Revert only the stock that was actually received through GRNs (minus any already-returned qty).
            // In-transit quantities were never added, so they must not be removed.
            foreach ($purchase->items as $item) {
                $received = (float) $item->received_quantity;
                if ($received <= 0) {
                    continue;
                }

                $alreadyReturned = (float) ProductReturn::where('type', 'Purchase')
                    ->where('reference_id', $purchase->id)
                    ->where('product_id', $item->product_id)
                    ->where('variant_id', $item->variant_id)
                    ->where(function ($q) {
                        $q->whereNull('direction')->orWhere('direction', 'out');
                    })
                    ->sum(DB::raw('CASE WHEN base_quantity > 0 THEN base_quantity ELSE quantity END'));

                $revertQty = max(0.0, $received - $alreadyReturned);
                if ($revertQty <= 0.00001) {
                    continue;
                }

                $product = Product::find($item->product_id);
                if ($product) {
                    $this->inventory->change($product, -$revertQty, [
                        'warehouse_id' => $purchase->warehouse_id,
                        'variant_id' => $item->variant_id,
                        'type' => 'Purchase Return',
                        'reference_number' => $purchase->purchase_number,
                        'unit' => $item->unit ?: ($product->unit ?: 'pc'),
                        'allow_negative' => true,
                        'reason' => 'Purchase #' . $purchase->purchase_number . ' Cancelled: ' . $request->cancellation_reason,
                    ]);
                }
            }

            // 4. Mark Purchase as CANCELLED (Preserve record for audit trail - Plan 3)
            $purchase->update([
                'is_cancelled'        => true,
                'status'              => PurchaseTransitService::STATUS_CANCELLED,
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

    /**
     * Resolve a purchase line into product, optional volume, unit and base quantity.
     *
     * @return array{0:Product,1:?ProductVariant,2:string,3:float,4:float,5:bool}
     */
    protected function resolveLine(array $item): array
    {
        $product = Product::findOrFail($item['product_id']);
        $unit = $item['unit'] ?? ($product->unit ?: 'pc');
        $unitQty = (float) $item['quantity'];

        if ($product->isVolume()) {
            $variant = ProductVariant::where('product_id', $product->id)->find($item['variant_id'] ?? null);
            if (!$variant) {
                throw new \RuntimeException("Please select a volume for {$product->name}.");
            }
            $unit = $product->unit ?: 'pc';
            return [$product, $variant, $unit, $unitQty, $unitQty, false];
        }

        $isSubUnit = (!empty($product->sub_unit) && strtolower($unit) === strtolower($product->sub_unit) && $product->conversion_factor > 0);
        $baseQty = $isSubUnit ? ($unitQty * (float) $product->conversion_factor) : $unitQty;

        return [$product, null, $unit, $unitQty, $baseQty, $isSubUnit];
    }

    /**
     * Reverse only the payment vouchers that belong to this purchase bill.
     * Manually recorded supplier payments and later recoveries stay untouched.
     */
    protected function revertPurchasePayments(Purchase $purchase): void
    {
        $payments = FinanceTransaction::where('category', 'supplier_payment')
            ->where(function ($query) use ($purchase) {
                $query->where('purchase_id', $purchase->id)
                    ->orWhere(function ($legacy) use ($purchase) {
                        $legacy->whereNull('purchase_id')
                            ->where('reference_number', $purchase->purchase_number)
                            ->where('notes', 'like', 'Purchase payment%');
                    });
            })
            ->get();

        if ($payments->isEmpty()) {
            if ($purchase->account_id && (float) $purchase->paid_amount > 0) {
                $account = Account::find($purchase->account_id);
                if ($account) {
                    $account->credit((float) $purchase->paid_amount);
                }
            }

            return;
        }

        foreach ($payments as $payment) {
            $account = Account::find($payment->account_id);
            if ($account) {
                $account->credit((float) $payment->amount);
            }
            $payment->delete();
        }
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
