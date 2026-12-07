<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sale;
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

        $this->middleware('permission:sales.view')->only(['index', 'show', 'invoice']);
        $this->middleware('permission:sales.create')->only(['pos', 'store']);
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
        $products = Product::where('quantity', '>', 0)->with(['category', 'brand', 'warehouseStock', 'activeVariants'])->get();
        $customers = Customer::all();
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

        $shopWarehouse = Warehouse::getShopWarehouse();
        $warehouseId = $request->warehouse_id ?: ($shopWarehouse ? $shopWarehouse->id : Warehouse::value('id'));

        // Auto-determine payment status
        $paid = (float)$request->paid_amount;
        $total = (float)$request->total;
        $paymentStatus = $request->payment_status;
        if (empty($paymentStatus)) {
            if ($paid >= $total && $total > 0) {
                $paymentStatus = 'Paid';
            } elseif ($paid > 0) {
                $paymentStatus = 'Partial';
            } else {
                $paymentStatus = 'Due';
            }
        }

        try {
        DB::transaction(function () use ($request, $invoiceNumber, &$saleId, $warehouseId, $paymentStatus) {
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
                'subtotal' => $request->subtotal,
                'discount' => $request->discount ?? 0,
                'tax' => $request->tax ?? 0,
                'total' => $request->total,
                'paid_amount' => $request->paid_amount,
                'account_id' => $account ? $account->id : null,
                'payment_method' => $account ? $account->name : ($request->payment_method ?: 'Cash'),
                'payment_status' => $paymentStatus,
                'is_held' => false,
            ]);

            // Credit account and record finance transaction if payment received
            if ($account && (float)$request->paid_amount > 0) {
                $account->credit((float)$request->paid_amount);

                FinanceTransaction::create([
                    'voucher_number'   => FinanceTransaction::generateVoucherNumber('payment_in'),
                    'type'             => 'payment_in',
                    'category'         => 'pos_sale',
                    'account_id'       => $account->id,
                    'customer_id'      => $request->customer_id ?: null,
                    'amount'           => (float)$request->paid_amount,
                    'payment_method'   => $account->name,
                    'payment_date'     => $request->sale_date,
                    'reference_number' => $invoiceNumber,
                    'notes'            => 'POS Sale Payment received against Invoice #' . $invoiceNumber,
                    'user_id'          => Auth::id(),
                ]);
            }

            foreach ($request->items as $item) {
                [$product, $variant, $unit, $unitQty, $baseQtyDeducted, $isSubUnit] = $this->resolveLine($item);

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'quantity' => $baseQtyDeducted,
                    'unit' => $unit,
                    'unit_quantity' => $unitQty,
                    'base_quantity' => $baseQtyDeducted,
                    'price' => $item['price'],
                    'discount' => $item['discount'] ?? 0,
                    'total' => $item['total'],
                ]);

                $this->inventory->change($product, -$baseQtyDeducted, [
                    'warehouse_id' => $warehouseId,
                    'variant_id' => $variant?->id,
                    'type' => 'Sale',
                    'reference_number' => $invoiceNumber,
                    'unit' => $unit,
                    'reason' => 'Sale #' . $invoiceNumber . ($isSubUnit ? " ({$unitQty} {$unit} = {$baseQtyDeducted} {$product->unit})" : ''),
                ]);
            }

            if ($request->customer_id && $request->payment_status != 'Paid') {
                $customer = Customer::find($request->customer_id);
                $customer->increment('balance', $request->total - $request->paid_amount);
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
        $sale->load(['customer', 'warehouse', 'account', 'items.product']);
        $customers = Customer::orderBy('name')->get();
        $warehouses = Warehouse::where('status', true)->orderBy('name')->get();
        $accounts = Account::where('is_active', true)->orderBy('name')->get();
        $products = Product::with(['category', 'brand', 'activeVariants'])->orderBy('name')->get();

        return view('sales.edit', compact('sale', 'customers', 'warehouses', 'accounts', 'products'));
    }

    public function update(Request $request, Sale $sale)
    {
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

        DB::transaction(function () use ($request, $sale) {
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
            StockAdjustment::where('reason', 'like', 'Sale #' . $sale->invoice_number . '%')->delete();

            // b) Revert customer due balance
            $oldDue = (float)$sale->total - (float)$sale->paid_amount;
            if ($sale->customer_id && $oldDue > 0) {
                $oldCust = Customer::find($sale->customer_id);
                if ($oldCust) {
                    $oldCust->decrement('balance', $oldDue);
                }
            }

            // c) Revert payment from account & finance transaction
            if ($sale->account_id && (float)$sale->paid_amount > 0) {
                $oldAcc = Account::find($sale->account_id);
                if ($oldAcc) {
                    $oldAcc->debit((float)$sale->paid_amount);
                }
                FinanceTransaction::where('reference_number', $sale->invoice_number)->delete();
            }

            $sale->items()->delete();

            // 2. APPLY NEW VALUES:
            $defaultWarehouseId = Warehouse::where('status', true)->where('name', 'like', '%warehouse%')->value('id') 
                ?? Warehouse::where('status', true)->value('id');
            $warehouseId = $request->warehouse_id ?: ($sale->warehouse_id ?: $defaultWarehouseId);

            $paid = (float)$request->paid_amount;
            $total = (float)$request->total;
            $paymentStatus = $request->payment_status;
            if (empty($paymentStatus)) {
                if ($paid >= $total && $total > 0) {
                    $paymentStatus = 'Paid';
                } elseif ($paid > 0) {
                    $paymentStatus = 'Partial';
                } else {
                    $paymentStatus = 'Due';
                }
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
                'subtotal' => $request->subtotal,
                'discount' => $request->discount ?? 0,
                'tax' => $request->tax ?? 0,
                'total' => $request->total,
                'paid_amount' => $request->paid_amount,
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
                    'amount'           => $paid,
                    'payment_method'   => $account->name,
                    'payment_date'     => $request->sale_date,
                    'reference_number' => $sale->invoice_number,
                    'notes'            => 'Sale Payment (Updated) against Invoice #' . $sale->invoice_number,
                    'user_id'          => Auth::id(),
                ]);
            }

            // Deduct new items from stock
            foreach ($request->items as $item) {
                [$product, $variant, $unit, $unitQty, $baseQtyDeducted, $isSubUnit] = $this->resolveLine($item);

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'quantity' => $baseQtyDeducted,
                    'unit' => $unit,
                    'unit_quantity' => $unitQty,
                    'base_quantity' => $baseQtyDeducted,
                    'price' => $item['price'],
                    'discount' => $item['discount'] ?? 0,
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
            $newDue = $total - $paid;
            if ($request->customer_id && $newDue > 0) {
                $customer = Customer::find($request->customer_id);
                if ($customer) {
                    $customer->increment('balance', $newDue);
                }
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

        $request->validate([
            'admin_password'      => 'required|string',
            'cancellation_reason' => 'required|string|min:4|max:500',
        ]);

        if (!$this->verifyAdminSecurity($request)) {
            return back()->with('error', 'Security Check Failed: Ghalat Admin Password ya Security PIN! Sale delete / cancel nahi ho sakti.');
        }

        DB::transaction(function () use ($sale, $request) {
            // 1. Revert payment from account if paid
            if ($sale->account_id && (float)$sale->paid_amount > 0) {
                $account = Account::find($sale->account_id);
                if ($account) {
                    $account->debit((float)$sale->paid_amount);
                }
                FinanceTransaction::where('reference_number', $sale->invoice_number)->delete();
            }

            // 2. Revert customer due balance if any
            $due = (float)$sale->total - (float)$sale->paid_amount;
            if ($sale->customer_id && $due > 0) {
                $customer = Customer::find($sale->customer_id);
                if ($customer) {
                    $customer->decrement('balance', $due);
                }
            }

            // 3. Restore stock to the exact product/variant sold
            foreach ($sale->items as $item) {
                $product = Product::find($item->product_id);
                if ($product) {
                    $this->inventory->change($product, (float) $item->quantity, [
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

            // Keep the linked website order in sync when a website sale is
            // voided from the management software.
            if ($sale->ecom_order_id) {
                \App\Models\EcomOrder::whereKey($sale->ecom_order_id)->update([
                    'status'              => 'cancelled',
                    'stock_reserved'      => false,
                    'cancelled_at'        => now(),
                    'cancellation_reason' => $request->cancellation_reason,
                ]);
            }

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

    public function heldSales()
    {
        $sales = Sale::where('is_held', true)->with('items.product')->get();
        return response()->json($sales);
    }

    public function holdSale(Request $request)
    {
        $request->validate([
            'items' => 'required|array',
            'hold_reference' => 'nullable|string',
        ]);
        $sale = Sale::create([
            'invoice_number' => \App\Services\CodeGenerator::next('sales', 'invoice_number', 'HLD'),
            'sale_date' => now()->toDateString(),
            'subtotal' => 0,
            'total' => 0,
            'paid_amount' => 0,
            'payment_method' => 'Cash',
            'payment_status' => 'Due',
            'is_held' => true,
            'hold_reference' => $request->hold_reference ?? 'Held',
        ]);
        return response()->json(['success' => true, 'sale_id' => $sale->id]);
    }
}
