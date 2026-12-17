<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\FinanceTransaction;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\ProductVariant;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\CodeGenerator;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReturnExchangeController extends Controller
{
    protected InventoryService $inventory;

    public function __construct(InventoryService $inventory)
    {
        $this->inventory = $inventory;

        $this->middleware('permission:returns.sales_view')->only(['newSalesReturn', 'salesExchange']);
        $this->middleware('permission:returns.sales_create')->only(['storeNewSalesReturn', 'storeSalesExchange']);
        $this->middleware('permission:returns.purchases_view')->only(['newPurchaseReturn', 'purchaseExchange']);
        $this->middleware('permission:returns.purchases_create')->only(['storeNewPurchaseReturn', 'storePurchaseExchange']);
    }

    /* ------------------------------------------------------------------ */
    /* NEW SALE RETURN — without a bill                                    */
    /* ------------------------------------------------------------------ */

    public function newSalesReturn()
    {
        return view('returns.sales-new', array_merge($this->formData(), [
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(),
        ]));
    }

    public function storeNewSalesReturn(Request $request)
    {
        $request->validate(array_merge([
            'customer_id'  => 'nullable|exists:customers,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'return_date'  => 'required|date',
            'account_id'   => 'nullable|exists:accounts,id',
            'settlement'   => 'required|in:cash,due',
            'reason'       => 'nullable|string|max:500',
            'items'        => 'required|array|min:1',
        ], $this->lineRules('items')));

        $number = CodeGenerator::next('returns', 'return_number', 'RSN');

        DB::transaction(function () use ($request, $number) {
            $warehouseId = $this->resolveWarehouseId($request);
            $account = $this->resolveAccount($request);
            $total = 0.0;

            foreach ($request->items as $line) {
                [$product, $variant, $unit, $qty, $baseQty] = $this->resolveLineData($line);
                $amount = (float) $line['amount'];
                $total += $amount;

                $this->inventory->change($product, $baseQty, [
                    'warehouse_id'     => $warehouseId,
                    'variant_id'       => $variant?->id,
                    'type'             => 'Sale Return (New)',
                    'reference_number' => $number,
                    'unit'             => $unit,
                    'reason'           => 'New sale return (without bill) - ' . ($request->reason ?? ''),
                ]);

                ProductReturn::create([
                    'type'             => 'Sale',
                    'reference_id'     => 0,
                    'return_number'    => $number,
                    'kind'             => 'new',
                    'direction'        => 'in',
                    'customer_id'      => $request->customer_id ?: null,
                    'warehouse_id'     => $warehouseId,
                    'product_id'       => $product->id,
                    'variant_id'       => $variant?->id,
                    'quantity'         => $qty,
                    'unit'             => $unit,
                    'base_quantity'    => $baseQty,
                    'refund_amount'    => $amount,
                    'account_id'       => $request->settlement === 'cash' ? ($account?->id) : null,
                    'return_date'      => $request->return_date,
                    'reason'           => $request->reason,
                    'reference_number' => $number,
                ]);
            }

            $this->settleSaleDifference(
                $request->settlement,
                $account,
                -$total,
                $number,
                'New sale return refund',
                $request->customer_id ? (int) $request->customer_id : null,
                'customer_return',
                $request->return_date
            );

            AuditLog::record('New Sale Return', "Return {$number} without bill, refund {$total}");
        });

        return redirect()->route('admin.returns.sales')->with('success', 'New sale return saved successfully.');
    }

    /* ------------------------------------------------------------------ */
    /* NEW PURCHASE RETURN — without a bill                                */
    /* ------------------------------------------------------------------ */

    public function newPurchaseReturn()
    {
        return view('returns.purchases-new', array_merge($this->formData(), [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
        ]));
    }

    public function storeNewPurchaseReturn(Request $request)
    {
        $request->validate(array_merge([
            'supplier_id'  => 'nullable|exists:suppliers,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'return_date'  => 'required|date',
            'account_id'   => 'nullable|exists:accounts,id',
            'settlement'   => 'required|in:cash,due',
            'reason'       => 'nullable|string|max:500',
            'items'        => 'required|array|min:1',
        ], $this->lineRules('items')));

        $number = CodeGenerator::next('returns', 'return_number', 'RPN');

        DB::transaction(function () use ($request, $number) {
            $warehouseId = $this->resolveWarehouseId($request);
            $account = $this->resolveAccount($request);
            $total = 0.0;

            foreach ($request->items as $line) {
                [$product, $variant, $unit, $qty, $baseQty] = $this->resolveLineData($line);
                $amount = (float) $line['amount'];
                $total += $amount;

                $this->inventory->change($product, -$baseQty, [
                    'warehouse_id'     => $warehouseId,
                    'variant_id'       => $variant?->id,
                    'type'             => 'Purchase Return (New)',
                    'reference_number' => $number,
                    'unit'             => $unit,
                    'reason'           => 'New purchase return (without bill) - ' . ($request->reason ?? ''),
                ]);

                ProductReturn::create([
                    'type'             => 'Purchase',
                    'reference_id'     => 0,
                    'return_number'    => $number,
                    'kind'             => 'new',
                    'direction'        => 'out',
                    'supplier_id'      => $request->supplier_id ?: null,
                    'warehouse_id'     => $warehouseId,
                    'product_id'       => $product->id,
                    'variant_id'       => $variant?->id,
                    'quantity'         => $qty,
                    'unit'             => $unit,
                    'base_quantity'    => $baseQty,
                    'refund_amount'    => $amount,
                    'account_id'       => $request->settlement === 'cash' ? ($account?->id) : null,
                    'return_date'      => $request->return_date,
                    'reason'           => $request->reason,
                    'reference_number' => $number,
                ]);
            }

            $this->settlePurchaseDifference(
                $request->settlement,
                $account,
                -$total,
                $number,
                'New purchase return refund received',
                $request->supplier_id ? (int) $request->supplier_id : null,
                'supplier_return',
                $request->return_date
            );

            AuditLog::record('New Purchase Return', "Return {$number} without bill, value {$total}");
        });

        return redirect()->route('admin.returns.purchases')->with('success', 'New purchase return saved successfully.');
    }

    /* ------------------------------------------------------------------ */
    /* SALE EXCHANGE                                                       */
    /* ------------------------------------------------------------------ */

    public function salesExchange()
    {
        return view('returns.sales-exchange', array_merge($this->formData(), [
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(),
            'sales'     => Sale::where('is_cancelled', false)->where('is_held', false)->with('customer')->latest()->take(200)->get(),
        ]));
    }

    public function storeSalesExchange(Request $request)
    {
        $request->validate(array_merge([
            'sale_id'      => 'nullable|exists:sales,id',
            'customer_id'  => 'nullable|exists:customers,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'exchange_date'=> 'required|date',
            'account_id'   => 'nullable|exists:accounts,id',
            'settlement'   => 'required|in:cash,due',
            'reason'       => 'nullable|string|max:500',
            'return_items' => 'required|array|min:1',
            'given_items'  => 'required|array|min:1',
        ], $this->lineRules('return_items'), $this->lineRules('given_items')));

        $number = CodeGenerator::next('returns', 'return_number', 'EXS');

        DB::transaction(function () use ($request, $number) {
            $sale = $request->sale_id ? Sale::findOrFail($request->sale_id) : null;
            if ($sale && $sale->is_cancelled) {
                throw new RuntimeException('Cancelled / Voided sale par exchange process nahi ho sakta.');
            }
            $customerId = $sale?->customer_id ?: ($request->customer_id ?: null);
            $warehouseId = $sale?->warehouse_id ?: $this->resolveWarehouseId($request);
            $account = $this->resolveAccount($request);

            $returnedTotal = 0.0;
            $givenTotal = 0.0;

            foreach ($request->return_items as $line) {
                [$product, $variant, $unit, $qty, $baseQty] = $this->resolveLineData($line);
                if ($sale) {
                    $this->ensureBillLineAvailable($line, 'sale', $sale->id, 'in');
                }
                $amount = (float) $line['amount'];
                $returnedTotal += $amount;

                $this->inventory->change($product, $baseQty, [
                    'warehouse_id'     => $warehouseId,
                    'variant_id'       => $variant?->id,
                    'type'             => 'Sale Exchange In',
                    'reference_number' => $number,
                    'unit'             => $unit,
                    'reason'           => 'Sale exchange - item returned - ' . ($request->reason ?? ''),
                ]);

                ProductReturn::create([
                    'type'             => 'Sale',
                    'reference_id'     => $sale?->id ?? 0,
                    'return_number'    => $number,
                    'exchange_number'  => $number,
                    'kind'             => 'exchange',
                    'direction'        => 'in',
                    'customer_id'      => $customerId,
                    'warehouse_id'     => $warehouseId,
                    'product_id'       => $product->id,
                    'variant_id'       => $variant?->id,
                    'quantity'         => $qty,
                    'unit'             => $unit,
                    'base_quantity'    => $baseQty,
                    'refund_amount'    => $amount,
                    'account_id'       => $request->settlement === 'cash' ? ($account?->id) : null,
                    'return_date'      => $request->exchange_date,
                    'reason'           => 'Exchange returned: ' . ($request->reason ?? ''),
                    'reference_number' => $number,
                ]);
            }

            foreach ($request->given_items as $line) {
                [$product, $variant, $unit, $qty, $baseQty] = $this->resolveLineData($line);
                $amount = (float) $line['amount'];
                $givenTotal += $amount;

                $this->inventory->change($product, -$baseQty, [
                    'warehouse_id'     => $warehouseId,
                    'variant_id'       => $variant?->id,
                    'type'             => 'Sale Exchange Out',
                    'reference_number' => $number,
                    'unit'             => $unit,
                    'reason'           => 'Sale exchange - replacement given - ' . ($request->reason ?? ''),
                ]);

                ProductReturn::create([
                    'type'             => 'Sale',
                    'reference_id'     => $sale?->id ?? 0,
                    'return_number'    => $number,
                    'exchange_number'  => $number,
                    'kind'             => 'exchange',
                    'direction'        => 'out',
                    'customer_id'      => $customerId,
                    'warehouse_id'     => $warehouseId,
                    'product_id'       => $product->id,
                    'variant_id'       => $variant?->id,
                    'quantity'         => $qty,
                    'unit'             => $unit,
                    'base_quantity'    => $baseQty,
                    'refund_amount'    => $amount,
                    'account_id'       => $request->settlement === 'cash' ? ($account?->id) : null,
                    'return_date'      => $request->exchange_date,
                    'reason'           => 'Exchange given: ' . ($request->reason ?? ''),
                    'reference_number' => $number,
                ]);
            }

            // Positive = customer pays the difference, negative = customer receives a refund.
            $difference = $givenTotal - $returnedTotal;
            $this->settleSaleDifference(
                $request->settlement,
                $account,
                $difference,
                $number,
                'Sale exchange difference',
                $customerId,
                'sale_exchange',
                $request->exchange_date
            );

            AuditLog::record('Sale Exchange', "Exchange {$number}, difference {$difference}");
        });

        return redirect()->route('admin.returns.sales')->with('success', 'Sale exchange completed successfully.');
    }

    /* ------------------------------------------------------------------ */
    /* PURCHASE EXCHANGE                                                   */
    /* ------------------------------------------------------------------ */

    public function purchaseExchange()
    {
        return view('returns.purchases-exchange', array_merge($this->formData(), [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'purchases' => Purchase::where('is_cancelled', false)->with('supplier')->latest()->take(200)->get(),
        ]));
    }

    public function storePurchaseExchange(Request $request)
    {
        $request->validate(array_merge([
            'purchase_id'  => 'nullable|exists:purchases,id',
            'supplier_id'  => 'nullable|exists:suppliers,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'exchange_date'=> 'required|date',
            'account_id'   => 'nullable|exists:accounts,id',
            'settlement'   => 'required|in:cash,due',
            'reason'       => 'nullable|string|max:500',
            'return_items' => 'required|array|min:1',
            'given_items'  => 'required|array|min:1',
        ], $this->lineRules('return_items'), $this->lineRules('given_items')));

        $number = CodeGenerator::next('returns', 'return_number', 'EXP');

        DB::transaction(function () use ($request, $number) {
            $purchase = $request->purchase_id ? Purchase::findOrFail($request->purchase_id) : null;
            if ($purchase && $purchase->is_cancelled) {
                throw new RuntimeException('Cancelled / Voided purchase par exchange process nahi ho sakta.');
            }
            $supplierId = $purchase?->supplier_id ?: ($request->supplier_id ?: null);
            $warehouseId = $purchase?->warehouse_id ?: $this->resolveWarehouseId($request);
            $account = $this->resolveAccount($request);

            $returnedTotal = 0.0;
            $givenTotal = 0.0;

            foreach ($request->return_items as $line) {
                [$product, $variant, $unit, $qty, $baseQty] = $this->resolveLineData($line);
                if ($purchase) {
                    $this->ensureBillLineAvailable($line, 'purchase', $purchase->id, 'out');
                }
                $amount = (float) $line['amount'];
                $returnedTotal += $amount;

                $this->inventory->change($product, -$baseQty, [
                    'warehouse_id'     => $warehouseId,
                    'variant_id'       => $variant?->id,
                    'type'             => 'Purchase Exchange Out',
                    'reference_number' => $number,
                    'unit'             => $unit,
                    'reason'           => 'Purchase exchange - item returned to supplier - ' . ($request->reason ?? ''),
                ]);

                ProductReturn::create([
                    'type'             => 'Purchase',
                    'reference_id'     => $purchase?->id ?? 0,
                    'return_number'    => $number,
                    'exchange_number'  => $number,
                    'kind'             => 'exchange',
                    'direction'        => 'out',
                    'supplier_id'      => $supplierId,
                    'warehouse_id'     => $warehouseId,
                    'product_id'       => $product->id,
                    'variant_id'       => $variant?->id,
                    'quantity'         => $qty,
                    'unit'             => $unit,
                    'base_quantity'    => $baseQty,
                    'refund_amount'    => $amount,
                    'account_id'       => $request->settlement === 'cash' ? ($account?->id) : null,
                    'return_date'      => $request->exchange_date,
                    'reason'           => 'Exchange returned: ' . ($request->reason ?? ''),
                    'reference_number' => $number,
                ]);
            }

            foreach ($request->given_items as $line) {
                [$product, $variant, $unit, $qty, $baseQty] = $this->resolveLineData($line);
                $amount = (float) $line['amount'];
                $givenTotal += $amount;

                $this->inventory->change($product, $baseQty, [
                    'warehouse_id'     => $warehouseId,
                    'variant_id'       => $variant?->id,
                    'type'             => 'Purchase Exchange In',
                    'reference_number' => $number,
                    'unit'             => $unit,
                    'reason'           => 'Purchase exchange - replacement received - ' . ($request->reason ?? ''),
                ]);

                ProductReturn::create([
                    'type'             => 'Purchase',
                    'reference_id'     => $purchase?->id ?? 0,
                    'return_number'    => $number,
                    'exchange_number'  => $number,
                    'kind'             => 'exchange',
                    'direction'        => 'in',
                    'supplier_id'      => $supplierId,
                    'warehouse_id'     => $warehouseId,
                    'product_id'       => $product->id,
                    'variant_id'       => $variant?->id,
                    'quantity'         => $qty,
                    'unit'             => $unit,
                    'base_quantity'    => $baseQty,
                    'refund_amount'    => $amount,
                    'account_id'       => $request->settlement === 'cash' ? ($account?->id) : null,
                    'return_date'      => $request->exchange_date,
                    'reason'           => 'Exchange received: ' . ($request->reason ?? ''),
                    'reference_number' => $number,
                ]);
            }

            // Positive = we owe the supplier, negative = supplier owes us.
            $difference = $givenTotal - $returnedTotal;
            $this->settlePurchaseDifference(
                $request->settlement,
                $account,
                $difference,
                $number,
                'Purchase exchange difference',
                $supplierId,
                'purchase_exchange',
                $request->exchange_date
            );

            AuditLog::record('Purchase Exchange', "Exchange {$number}, difference {$difference}");
        });

        return redirect()->route('admin.returns.purchases')->with('success', 'Purchase exchange completed successfully.');
    }

    /* ------------------------------------------------------------------ */
    /* Helpers                                                             */
    /* ------------------------------------------------------------------ */

    protected function formData(): array
    {
        $accounts = Account::where('is_active', true)->get();
        if ($accounts->isEmpty()) {
            $accounts = Account::all();
        }

        $warehouses = Warehouse::where('status', 'active')->get();
        if ($warehouses->isEmpty()) {
            $warehouses = Warehouse::all();
        }

        return [
            'products'   => Product::with('activeVariants')->orderBy('name')->get(),
            'accounts'   => $accounts,
            'warehouses' => $warehouses,
        ];

    }

    protected function lineRules(string $prefix): array
    {
        return [
            $prefix . '.*.product_id' => 'required|exists:products,id',
            $prefix . '.*.variant_id' => 'nullable|exists:product_variants,id',
            $prefix . '.*.unit'       => 'nullable|string|max:50',
            $prefix . '.*.quantity'   => 'required|numeric|min:0.01',
            $prefix . '.*.price'      => 'required|numeric|min:0',
            $prefix . '.*.amount'     => 'required|numeric|min:0',
        ];
    }

    /**
     * @return array{0:Product,1:?ProductVariant,2:string,3:float,4:float}
     */
    protected function resolveLineData(array $line): array
    {
        $product = Product::findOrFail($line['product_id']);
        $unitQty = (float) $line['quantity'];

        if ($product->isVolume()) {
            $variant = ProductVariant::where('product_id', $product->id)->find($line['variant_id'] ?? null);
            if (!$variant) {
                throw new RuntimeException("Please select a volume for {$product->name}.");
            }

            return [$product, $variant, $product->unit ?: 'pc', $unitQty, $unitQty];
        }

        $unit = $line['unit'] ?? ($product->unit ?: 'pc');
        $isSubUnit = !empty($product->sub_unit)
            && strtolower($unit) === strtolower($product->sub_unit)
            && $product->conversion_factor > 0;

        return [$product, null, $unit, $unitQty, $isSubUnit ? $unitQty * (float) $product->conversion_factor : $unitQty];
    }

    protected function resolveWarehouseId(Request $request): ?int
    {
        if ($request->filled('warehouse_id')) {
            return (int) $request->warehouse_id;
        }

        return Warehouse::getShopWarehouse()?->id ?: Warehouse::first()?->id;
    }

    protected function resolveAccount(Request $request): ?Account
    {
        if (!$request->filled('account_id')) {
            return Account::where('is_active', true)->first();
        }

        return Account::find($request->account_id);
    }

    protected function ensureBillLineAvailable(array $line, string $side, int $referenceId, string $direction): void
    {
        [$product, $variant, , , $baseQty] = $this->resolveLineData($line);

        if ($side === 'sale') {
            $available = (float) SaleItem::where('sale_id', $referenceId)
                ->where('product_id', $product->id)
                ->where('variant_id', $variant?->id)
                ->sum('base_quantity');
        } else {
            $available = (float) PurchaseItem::where('purchase_id', $referenceId)
                ->where('product_id', $product->id)
                ->where('variant_id', $variant?->id)
                ->sum('received_quantity');
        }

        $already = (float) ProductReturn::where('type', $side === 'sale' ? 'Sale' : 'Purchase')
            ->where('reference_id', $referenceId)
            ->where('product_id', $product->id)
            ->where('variant_id', $variant?->id)
            ->where(function ($q) use ($direction) {
                $q->where('kind', 'bill')->orWhere('direction', $direction);
            })
            ->sum(DB::raw('CASE WHEN base_quantity > 0 THEN base_quantity ELSE quantity END'));

        if ($baseQty > ($available - $already) + 0.00001) {
            throw new RuntimeException("Exchange quantity exceeds the available quantity for {$product->name}.");
        }
    }

    protected function settleSaleDifference(
        string $settlement,
        ?Account $account,
        float $difference,
        string $reference,
        string $notes,
        ?int $customerId,
        string $category,
        ?string $paymentDate = null
    ): void {
        if (abs($difference) < 0.009) {
            return;
        }

        if ($settlement === 'cash' && $account) {
            if ($difference > 0) {
                $account->credit($difference);
                $this->recordFinance('payment_in', $category, $account, $difference, $reference, $notes, $customerId, null, $paymentDate);
            } else {
                $account->debit(abs($difference));
                $this->recordFinance('payment_out', $category, $account, abs($difference), $reference, $notes, $customerId, null, $paymentDate);
            }

            return;
        }

        if ($customerId) {
            Customer::whereKey($customerId)->increment('balance', $difference);

            return;
        }

        throw new \RuntimeException('Due settlement ke liye customer select karna zaroori hai (warna entry kisi ledger me nahi jayegi).');
    }

    protected function settlePurchaseDifference(
        string $settlement,
        ?Account $account,
        float $difference,
        string $reference,
        string $notes,
        ?int $supplierId,
        string $category,
        ?string $paymentDate = null
    ): void {
        if (abs($difference) < 0.009) {
            return;
        }

        if ($settlement === 'cash' && $account) {
            if ($difference > 0) {
                $account->debit($difference);
                $this->recordFinance('payment_out', $category, $account, $difference, $reference, $notes, null, $supplierId, $paymentDate);
            } else {
                $account->credit(abs($difference));
                $this->recordFinance('payment_in', $category, $account, abs($difference), $reference, $notes, null, $supplierId, $paymentDate);
            }

            return;
        }

        if ($supplierId) {
            Supplier::whereKey($supplierId)->increment('balance', $difference);

            return;
        }

        throw new \RuntimeException('Due settlement ke liye supplier select karna zaroori hai (warna entry kisi ledger me nahi jayegi).');
    }

    protected function recordFinance(
        string $type,
        string $category,
        Account $account,
        float $amount,
        string $reference,
        string $notes,
        ?int $customerId,
        ?int $supplierId,
        ?string $paymentDate = null
    ): void {
        FinanceTransaction::create([
            'voucher_number'   => FinanceTransaction::generateVoucherNumber($type),
            'type'             => $type,
            'category'         => $category,
            'account_id'       => $account->id,
            'customer_id'      => $customerId,
            'supplier_id'      => $supplierId,
            'amount'           => $amount,
            'payment_method'   => $account->name,
            'payment_date'     => $paymentDate ?: now()->toDateString(),
            'reference_number' => $reference,
            'notes'            => $notes,
            'user_id'          => Auth::id(),
        ]);
    }
}
