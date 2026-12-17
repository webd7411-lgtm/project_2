<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\SaleHold;
use App\Models\SaleItem;
use App\Models\Product;
use App\Models\Category;
use App\Models\Customer;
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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class SaleController extends Controller
{
    protected InventoryService $inventory;

    public function __construct(InventoryService $inventory)
    {
        $this->inventory = $inventory;

        $this->middleware('permission:sales.view')->only(['index', 'show', 'invoice', 'heldSales', 'showHeldSale']);
        $this->middleware('permission:sales.create')->only(['pos', 'store', 'holdSale', 'destroyHeldSale']);
        $this->middleware('permission:sales.edit')->only(['edit', 'update']);
        $this->middleware('permission:sales.delete')->only(['destroy']);
    }
    public function index()
    {
        $sales = Sale::with(['customer', 'warehouse', 'items.product'])->latest()->get();
        return view('sales.index', compact('sales'));
    }

    public function pos()
    {
        $products = Product::with(['category', 'brand', 'warehouseStock', 'activeVariants'])->orderBy('name')->get();
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::where('status', true)->get();
        $categories = Category::withCount('products')->get();
        $accounts = Account::where('is_active', true)->get();
        if ($accounts->isEmpty()) {
            $accounts = Account::all();
        }
        $defaultWarehouse = Warehouse::getShopWarehouse();
        return view('sales.pos', compact('products', 'customers', 'warehouses', 'categories', 'accounts', 'defaultWarehouse'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'sale_date' => 'required|date',
            'subtotal' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'total' => 'required|numeric|min:0',
            'paid_amount' => 'required|numeric|min:0',
            'payment_method' => 'required|string|max:100',
            'payment_status' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.variant_id' => 'nullable|exists:product_variants,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit' => 'nullable|string',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.total' => 'required|numeric|min:0',
        ]);

        $invoiceNumber = \App\Services\CodeGenerator::next('sales', 'invoice_number', 'INV');
        $saleId = null;

        // Server-side authoritative totals: client se aane wale totals par bharosa nahi.
        [$lines, $subtotal, $discount, $tax, $total] = $this->buildLines(
            $request->items,
            (float) ($request->discount ?? 0),
            (float) ($request->tax ?? 0)
        );

        $shopWarehouse = Warehouse::getShopWarehouse();
        $warehouseId = $request->warehouse_id ?: ($shopWarehouse ? $shopWarehouse->id : Warehouse::value('id'));

        // Cap applied payment at invoice total (change given back to customer must not enter cashbox).
        $rawPaid = max(0.0, (float) $request->paid_amount);
        $paid = round(min($rawPaid, $total), 2);
        $due = round(max(0.0, $total - $paid), 2);

        // Business rule: Walk-in (no customer) cannot take credit/due sales.
        if (!$request->customer_id && $due > 0.009) {
            return response()->json([
                'success' => false,
                'message' => 'Walk-in customer ko udhaar (credit) sale allowed nahi hai. Customer select karein ya poori payment lein.',
            ], 422);
        }

        // Business rule: Enforce customer credit_allowed and credit_limit when sale has unpaid due.
        if ($request->customer_id && $due > 0.009) {
            $creditCustomer = Customer::find($request->customer_id);
            if ($creditCustomer) {
                if (!$creditCustomer->credit_allowed) {
                    return response()->json([
                        'success' => false,
                        'message' => "Customer '{$creditCustomer->name}' ke liye udhaar (credit) allowed nahi hai. Poori payment lein.",
                    ], 422);
                }
                if ((float) $creditCustomer->credit_limit > 0 && ((float) $creditCustomer->balance + $due) > (float) $creditCustomer->credit_limit + 0.009) {
                    $availableLimit = max(0, (float) $creditCustomer->credit_limit - (float) $creditCustomer->balance);
                    return response()->json([
                        'success' => false,
                        'message' => "Customer '{$creditCustomer->name}' ki credit limit (Rs. " . number_format((float) $creditCustomer->credit_limit, 2) . ") exceed ho rahi hai. Available credit: Rs. " . number_format($availableLimit, 2) . ".",
                    ], 422);
                }
            }
        }

        // Auto-determine payment status from server-authoritative totals
        if ($paid >= $total && $total > 0) {
            $paymentStatus = 'Paid';
        } elseif ($paid > 0) {
            $paymentStatus = 'Partial';
        } else {
            $paymentStatus = 'Due';
        }

        try {
        DB::transaction(function () use ($request, $invoiceNumber, &$saleId, $warehouseId, $paymentStatus, $lines, $subtotal, $discount, $tax, $total, $paid, $due) {
            // Find software payment account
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

            $sale = Sale::create([
                'invoice_number' => $invoiceNumber,
                'customer_id' => $request->customer_id,
                'warehouse_id' => $warehouseId,
                'sale_date' => $request->sale_date,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'total' => $total,
                'paid_amount' => $paid,
                'account_id' => $account ? $account->id : null,
                'payment_method' => $account ? $account->name : ($request->payment_method ?: 'Cash'),
                'payment_status' => $paymentStatus,
                'is_held' => false,
            ]);

            // Credit account and record finance transaction if payment received
            if ($account && $paid > 0) {
                $account->credit($paid);

                FinanceTransaction::create([
                    'voucher_number'   => FinanceTransaction::generateVoucherNumber('payment_in'),
                    'type'             => 'payment_in',
                    'category'         => 'pos_sale',
                    'account_id'       => $account->id,
                    'customer_id'      => $request->customer_id ?: null,
                    'sale_id'          => $sale->id,
                    'amount'           => $paid,
                    'payment_method'   => $account->name,
                    'payment_date'     => $request->sale_date,
                    'reference_number' => $invoiceNumber,
                    'notes'            => 'POS Sale Payment received against Invoice #' . $invoiceNumber,
                    'user_id'          => Auth::id(),
                ]);
            }

            foreach ($lines as $item) {
                [$product, $variant, $unit, $unitQty, $baseQtyDeducted, $isSubUnit] = $this->resolveLine($item);
                $unitCostAtSale = $variant
                    ? (float) $variant->lastPurchaseCostPerUnit()
                    : (float) $product->lastPurchaseCostPerUnit();

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'quantity' => $baseQtyDeducted,
                    'unit' => $unit,
                    'unit_quantity' => $unitQty,
                    'base_quantity' => $baseQtyDeducted,
                    'price' => $item['price'],
                    'cost_price' => $unitCostAtSale,
                    'discount' => $item['discount'],
                    'total' => $item['total'],
                ]);

                $this->inventory->change($product, -$baseQtyDeducted, [
                    'warehouse_id' => $warehouseId,
                    'variant_id' => $variant?->id,
                    'type' => 'Sale',
                    'reference_number' => $invoiceNumber,
                    'unit' => $unit,
                    // POS me stock 0 ho to bhi sale rukni nahi chahiye (purchase
                    // entry bhool jane par counter block na ho).
                    'allow_negative' => $request->boolean('allow_negative_stock'),
                    'reason' => 'Sale #' . $invoiceNumber . ($isSubUnit ? " ({$unitQty} {$unit} = {$baseQtyDeducted} {$product->unit})" : ''),
                ]);
            }

            if ($request->customer_id && $due > 0) {
                Customer::whereKey($request->customer_id)->increment('balance', $due);
            }

            $saleId = $sale->id;
        });
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Sale completed successfully.',
            'sale_id' => $saleId,
            'invoice_number' => $invoiceNumber,
        ]);
    }

    public function show(Sale $sale)
    {
        $sale->load(['customer', 'warehouse', 'items.product', 'items.variant']);
        return view('sales.show', compact('sale'));
    }

    public function invoice(Sale $sale)
    {
        $sale->load(['customer', 'warehouse', 'items.product', 'items.variant']);
        return view('sales.invoice', compact('sale'));
    }

    public function edit(Sale $sale)
    {
        if ($sale->is_cancelled) {
            return redirect()->route('admin.sales.show', $sale->id)
                ->with('error', 'Cancelled / Voided sale edit nahi ki ja sakti.');
        }

        $sale->load(['customer', 'warehouse', 'account', 'items.product']);
        $customers = Customer::where('is_active', true)
            ->when($sale->customer_id, fn($q) => $q->orWhere('id', $sale->customer_id))
            ->orderBy('name')
            ->get();
        $warehouses = Warehouse::where('status', true)->orderBy('name')->get();
        $accounts = Account::where('is_active', true)->orderBy('name')->get();
        $products = Product::with(['category', 'brand', 'activeVariants'])->orderBy('name')->get();

        return view('sales.edit', compact('sale', 'customers', 'warehouses', 'accounts', 'products'));
    }

    public function update(Request $request, Sale $sale)
    {
        if ($sale->is_cancelled) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Cancelled / Voided sale edit nahi ki ja sakti.'], 422);
            }
            return redirect()->route('admin.sales.show', $sale->id)
                ->with('error', 'Cancelled / Voided sale edit nahi ki ja sakti.');
        }

        $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'sale_date' => 'required|date',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'account_id' => 'nullable|exists:accounts,id',
            'subtotal' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'total' => 'required|numeric|min:0',
            'paid_amount' => 'required|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.variant_id' => 'nullable|exists:product_variants,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit' => 'nullable|string',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.total' => 'required|numeric|min:0',
        ]);

        // Server-side authoritative totals
        [$lines, $subtotal, $discount, $tax, $total] = $this->buildLines(
            $request->items,
            (float) ($request->discount ?? 0),
            (float) ($request->tax ?? 0)
        );

        DB::transaction(function () use ($request, $sale, $lines, $subtotal, $discount, $tax, $total) {
            // 1. REVERT PREVIOUS EFFECTS:
            // a) Return previous stock to the exact product/variant it came from
            foreach ($sale->items as $oldItem) {
                $oldProduct = Product::find($oldItem->product_id);
                if ($oldProduct) {
                    $this->inventory->change($oldProduct, (float) $oldItem->quantity, [
                        'warehouse_id' => $sale->warehouse_id,
                        'variant_id' => $oldItem->variant_id,
                        'type' => 'Sale Reversal',
                        'reference_number' => $sale->invoice_number,
                        'unit' => $oldItem->unit ?: ($oldProduct->unit ?: 'pc'),
                        'allow_negative' => true,
                        'reason' => 'Sale #' . $sale->invoice_number . ' (reversed for edit)',
                    ]);
                }
            }

            // b) Revert customer due balance
            $oldDue = (float)$sale->total - (float)$sale->paid_amount;
            if ($sale->customer_id && $oldDue > 0) {
                $oldCust = Customer::find($sale->customer_id);
                if ($oldCust) {
                    $oldCust->decrement('balance', $oldDue);
                }
            }

            // c) Revert only this sale's own payment vouchers (recoveries untouched).
            $this->revertSalePayments($sale);

            $sale->items()->delete();

            // 2. APPLY NEW VALUES:
            $defaultWarehouseId = Warehouse::where('status', true)->where('name', 'like', '%warehouse%')->value('id') 
                ?? Warehouse::where('status', true)->value('id');
            $warehouseId = $request->warehouse_id ?: ($sale->warehouse_id ?: $defaultWarehouseId);

            $paid = round(min(max(0.0, (float) $request->paid_amount), $total), 2);
            $newDue = round(max(0.0, $total - $paid), 2);

            if (!$request->customer_id && $newDue > 0.009) {
                throw new \RuntimeException('Walk-in customer ko udhaar (credit) sale allowed nahi hai. Customer select karein ya poori payment lein.');
            }

            if ($request->customer_id && $newDue > 0.009) {
                $creditCustomer = Customer::find($request->customer_id);
                if ($creditCustomer) {
                    if (!$creditCustomer->credit_allowed) {
                        throw new \RuntimeException("Customer '{$creditCustomer->name}' ke liye udhaar (credit) allowed nahi hai.");
                    }
                    if ((float) $creditCustomer->credit_limit > 0 && ((float) $creditCustomer->balance + $newDue) > (float) $creditCustomer->credit_limit + 0.009) {
                        throw new \RuntimeException("Customer '{$creditCustomer->name}' ki credit limit exceed ho rahi hai.");
                    }
                }
            }

            if ($paid >= $total && $total > 0) {
                $paymentStatus = 'Paid';
            } elseif ($paid > 0) {
                $paymentStatus = 'Partial';
            } else {
                $paymentStatus = 'Due';
            }

            $account = null;
            if ($request->account_id) {
                $account = Account::find($request->account_id);
            }
            if (!$account && $request->payment_method) {
                $account = Account::where('name', $request->payment_method)->first();
            }
            if (!$account) {
                $account = Account::where('is_active', true)->first();
            }

            $sale->update([
                'customer_id' => $request->customer_id,
                'warehouse_id' => $warehouseId,
                'sale_date' => $request->sale_date,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'total' => $total,
                'paid_amount' => $paid,
                'account_id' => $account ? $account->id : null,
                'payment_method' => $account ? $account->name : ($request->payment_method ?: 'Cash'),
                'payment_status' => $paymentStatus,
            ]);

            // Credit account and create Finance Transaction if payment made
            if ($account && $paid > 0) {
                $account->credit($paid);

                FinanceTransaction::create([
                    'voucher_number'   => FinanceTransaction::generateVoucherNumber('payment_in'),
                    'type'             => 'payment_in',
                    'category'         => 'pos_sale',
                    'account_id'       => $account->id,
                    'customer_id'      => $request->customer_id ?: null,
                    'sale_id'          => $sale->id,
                    'amount'           => $paid,
                    'payment_method'   => $account->name,
                    'payment_date'     => $request->sale_date,
                    'reference_number' => $sale->invoice_number,
                    'notes'            => 'Sale Payment (Updated) against Invoice #' . $sale->invoice_number,
                    'user_id'          => Auth::id(),
                ]);
            }

            // Deduct new items from stock
            foreach ($lines as $item) {
                [$product, $variant, $unit, $unitQty, $baseQtyDeducted, $isSubUnit] = $this->resolveLine($item);
                $unitCostAtSale = $variant
                    ? (float) $variant->lastPurchaseCostPerUnit()
                    : (float) $product->lastPurchaseCostPerUnit();

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'quantity' => $baseQtyDeducted,
                    'unit' => $unit,
                    'unit_quantity' => $unitQty,
                    'base_quantity' => $baseQtyDeducted,
                    'price' => $item['price'],
                    'cost_price' => $unitCostAtSale,
                    'discount' => $item['discount'],
                    'total' => $item['total'],
                ]);

                $this->inventory->change($product, -$baseQtyDeducted, [
                    'warehouse_id' => $warehouseId,
                    'variant_id' => $variant?->id,
                    'type' => 'Sale',
                    'reference_number' => $sale->invoice_number,
                    'unit' => $unit,
                    'reason' => 'Sale #' . $sale->invoice_number . ' (Updated)',
                ]);
            }

            // Customer Due increment
            if ($request->customer_id && $newDue > 0) {
                Customer::whereKey($request->customer_id)->increment('balance', $newDue);
            }
        });

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Sale updated successfully.',
                'sale_id' => $sale->id,
                'invoice_url' => route('admin.sales.invoice', $sale->id)
            ]);
        }

        return redirect()->route('admin.sales.show', $sale->id)->with('success', 'Sale updated successfully.');
    }

    public function destroy(Request $request, Sale $sale)
    {
        if ($sale->is_cancelled) {
            return back()->with('error', 'Yeh sale pehle se hi Cancelled / Voided hai.');
        }

        $hasReturns = ProductReturn::where('type', 'Sale')
            ->where('reference_id', $sale->id)
            ->exists();
        if ($hasReturns) {
            return back()->with('error', 'Is sale par pehle se return/exchange record mojood hai — direct cancel karne se stock aur ledger double-adjust ho sakte hain. Baqi items ke liye Sales Return use karein.');
        }

        $request->validate([
            'admin_password'      => 'required|string',
            'cancellation_reason' => 'required|string|min:4|max:500',
        ]);

        if (!$this->verifyAdminSecurity($request)) {
            return back()->with('error', 'Security Check Failed: Ghalat Admin Password ya Security PIN! Sale delete / cancel nahi ho sakti.');
        }

        DB::transaction(function () use ($sale, $request) {
            // 1. Revert only this sale's own payment vouchers (recoveries untouched)
            $this->revertSalePayments($sale);

            // 2. Revert customer due balance if any
            $due = (float)$sale->total - (float)$sale->paid_amount;
            if ($sale->customer_id && $due > 0) {
                $customer = Customer::find($sale->customer_id);
                if ($customer) {
                    $customer->decrement('balance', $due);
                }
            }

            // 3. Restore stock to the exact product/variant sold (subtracting any already-returned qty as defense-in-depth)
            foreach ($sale->items as $item) {
                $soldQty = (float) ($item->base_quantity > 0 ? $item->base_quantity : $item->quantity);
                $alreadyReturned = (float) ProductReturn::where('type', 'Sale')
                    ->where('reference_id', $sale->id)
                    ->where('product_id', $item->product_id)
                    ->where('variant_id', $item->variant_id)
                    ->where(function ($q) {
                        $q->whereNull('direction')->orWhere('direction', 'in');
                    })
                    ->sum(DB::raw('CASE WHEN base_quantity > 0 THEN base_quantity ELSE quantity END'));

                $restoreQty = max(0.0, $soldQty - $alreadyReturned);
                if ($restoreQty <= 0.00001) {
                    continue;
                }

                $product = Product::find($item->product_id);
                if ($product) {
                    $this->inventory->change($product, $restoreQty, [
                        'warehouse_id' => $sale->warehouse_id,
                        'variant_id' => $item->variant_id,
                        'type' => 'Sale Return',
                        'reference_number' => $sale->invoice_number,
                        'unit' => $item->unit ?: ($product->unit ?: 'pc'),
                        'allow_negative' => true,
                        'reason' => 'Sale #' . $sale->invoice_number . ' Cancelled: ' . $request->cancellation_reason,
                    ]);
                }
            }

            // 4. Mark Sale as CANCELLED (Preserve record for audit trail - Plan 3)
            $sale->update([
                'is_cancelled'        => true,
                'payment_status'      => 'Cancelled',
                'cancelled_at'        => now(),
                'cancelled_by'        => Auth::id(),
                'cancellation_reason' => $request->cancellation_reason,
            ]);

            // 5. Plan 2: Record in Audit Log
            AuditLog::record(
                'Sale Cancelled',
                "Invoice #{$sale->invoice_number} (Total Rs. " . number_format($sale->total, 2) . ") was VOIDED/CANCELLED by " . Auth::user()->name . ". Reason: {$request->cancellation_reason}"
            );
        });

        return redirect()->route('admin.sales.index')->with('success', "Sale #{$sale->invoice_number} kamyabi se Cancel / Void kar di gayi hai. Stock aur accounts revert ho gaye hain.");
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

    /**
     * Resolve a sale line into product, optional volume, unit and base quantity.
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

    /* ------------------------------------------------------------------ */
    /* HOLD / RESUME (POS)                                                 */
    /* ------------------------------------------------------------------ */

    public function heldSales()
    {
        $holds = SaleHold::with('customer')->latest()->take(100)->get()->map(function (SaleHold $hold) {
            return [
                'id' => $hold->id,
                'hold_number' => $hold->hold_number,
                'customer' => $hold->customer?->name,
                'items' => count($hold->items ?? []),
                'total' => (float) $hold->total,
                'created_at' => $hold->created_at?->format('d M Y, h:i A'),
                'note' => $hold->note,
            ];
        })->values();

        return response()->json(['success' => true, 'holds' => $holds]);
    }

    public function holdSale(Request $request)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.variant_id' => 'nullable|exists:product_variants,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0',
            'customer_id' => 'nullable|exists:customers,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'account_id' => 'nullable|exists:accounts,id',
            'note' => 'nullable|string|max:255',
        ]);

        $items = [];
        $subtotal = 0.0;
        $discount = 0.0;

        foreach ($request->items as $item) {
            $qty = (float) $item['quantity'];
            $price = (float) $item['price'];
            $disc = min(max(0, (float) ($item['discount'] ?? 0)), round($qty * $price, 2));

            $subtotal += $qty * $price;
            $discount += $disc;

            $items[] = [
                'id' => (int) $item['product_id'],
                'name' => $item['name'] ?? null,
                'barcode' => $item['barcode'] ?? null,
                'base_unit' => $item['base_unit'] ?? null,
                'sub_unit' => $item['sub_unit'] ?? null,
                'conversion_factor' => (float) ($item['conversion_factor'] ?? 1),
                'unit' => $item['unit'] ?? null,
                'variant' => $item['variant'] ?? null,
                'variant_id' => $item['variant_id'] ?? null,
                'qty' => $qty,
                'price' => $price,
                'discount' => $disc,
                'stock' => (float) ($item['stock'] ?? 0),
            ];
        }

        $subtotal = round($subtotal, 2);
        $discount = round($discount, 2);

        $hold = SaleHold::create([
            'hold_number' => \App\Services\CodeGenerator::next('sale_holds', 'hold_number', 'HLD'),
            'customer_id' => $request->customer_id ?: null,
            'warehouse_id' => $request->warehouse_id ?: null,
            'account_id' => $request->account_id ?: null,
            'items' => $items,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => max(0, round($subtotal - $discount, 2)),
            'note' => $request->note,
            'user_id' => Auth::id(),
        ]);

        return response()->json([
            'success' => true,
            'hold_id' => $hold->id,
            'hold_number' => $hold->hold_number,
        ]);
    }

    public function showHeldSale(SaleHold $saleHold)
    {
        return response()->json([
            'success' => true,
            'hold' => [
                'id' => $saleHold->id,
                'hold_number' => $saleHold->hold_number,
                'customer_id' => $saleHold->customer_id,
                'warehouse_id' => $saleHold->warehouse_id,
                'account_id' => $saleHold->account_id,
                'note' => $saleHold->note,
                'items' => $saleHold->items ?? [],
            ],
        ]);
    }

    public function destroyHeldSale(SaleHold $saleHold)
    {
        $saleHold->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Reverse only the finance vouchers created for this sale. Customer
     * recoveries (category customer_payment) are never touched.
     */
    protected function revertSalePayments(Sale $sale): void
    {
        $payments = FinanceTransaction::where('category', 'pos_sale')
            ->where(function ($query) use ($sale) {
                $query->where('sale_id', $sale->id)
                    ->orWhere(function ($legacy) use ($sale) {
                        $legacy->whereNull('sale_id')
                            ->where('reference_number', $sale->invoice_number);
                    });
            })
            ->get();

        if ($payments->isEmpty()) {
            if ($sale->account_id && (float) $sale->paid_amount > 0) {
                $account = Account::find($sale->account_id);
                if ($account) {
                    $account->debit((float) $sale->paid_amount);
                }
            }

            return;
        }

        foreach ($payments as $payment) {
            $account = Account::find($payment->account_id);
            if ($account) {
                $account->debit((float) $payment->amount);
            }
            $payment->delete();
        }
    }

    /**
     * Recalculate line totals and sale totals on the server.
     *
     * @return array{0:array,1:float,2:float,3:float,4:float}
     */
    protected function buildLines(array $items, float $saleDiscount, float $tax): array
    {
        $lines = [];
        $subtotal = 0.0;
        $lineDiscount = 0.0;

        foreach ($items as $index => $item) {
            $qty = (float) ($item['quantity'] ?? 0);
            $price = (float) ($item['price'] ?? 0);
            $gross = round($qty * $price, 2);
            $discount = min(max(0, (float) ($item['discount'] ?? 0)), $gross);

            $lines[$index] = array_merge($item, [
                'discount' => $discount,
                'total' => round($gross - $discount, 2),
            ]);

            $subtotal += $gross;
            $lineDiscount += $discount;
        }

        $subtotal = round($subtotal, 2);
        $discount = round(min($subtotal, max($lineDiscount, $saleDiscount)), 2);
        $tax = round(max(0, $tax), 2);

        return [$lines, $subtotal, $discount, $tax, max(0, round($subtotal - $discount + $tax, 2))];
    }
}
