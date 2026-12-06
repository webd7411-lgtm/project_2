<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductReturn;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Purchase;
use App\Models\StockAdjustment;
use App\Models\Account;
use App\Models\FinanceTransaction;
use App\Models\ProductVariant;
use App\Models\SaleItem;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class ReturnController extends Controller
{
    protected InventoryService $inventory;

    public function __construct(InventoryService $inventory)
    {
        $this->inventory = $inventory;

        $this->middleware('permission:returns.sales_view')->only(['salesReturn']);
        $this->middleware('permission:returns.sales_create')->only(['storeSalesReturn']);
        $this->middleware('permission:returns.purchases_view')->only(['purchaseReturn']);
        $this->middleware('permission:returns.purchases_create')->only(['storePurchaseReturn']);
    }
    public function salesReturn()
    {
        $sales = Sale::with(['customer', 'items.product'])->latest()->get();
        $returns = ProductReturn::where('type', 'Sale')->with(['product', 'variant', 'account'])->latest()->get();
        $accounts = Account::where('is_active', true)->get();
        if ($accounts->isEmpty()) {
            $accounts = Account::all();
        }
        return view('returns.sales', compact('sales', 'returns', 'accounts'));
    }

    public function purchaseReturn()
    {
        $purchases = Purchase::with(['supplier', 'items.product'])->latest()->get();
        $returns = ProductReturn::where('type', 'Purchase')->with(['product', 'variant', 'account'])->latest()->get();
        $accounts = Account::where('is_active', true)->get();
        if ($accounts->isEmpty()) {
            $accounts = Account::all();
        }
        return view('returns.purchases', compact('purchases', 'returns', 'accounts'));
    }

    public function storeSalesReturn(Request $request)
    {
        $request->validate([
            'sale_id'       => 'required|exists:sales,id',
            'product_id'    => 'required|exists:products,id',
            'variant_id'    => 'nullable|exists:product_variants,id',
            'account_id'    => 'nullable|exists:accounts,id',
            'quantity'      => 'required|numeric|min:0.01',
            'refund_amount' => 'required|numeric|min:0',
            'reason'        => 'nullable|string',
        ]);

        DB::transaction(function () use ($request) {
            $refund = (float)$request->refund_amount;
            $account = null;
            if ($refund > 0) {
                $account = Account::find($request->account_id) ?? Account::where('is_active', true)->first();
            }

            [$product, $variant, $qty] = $this->resolveReturnLine($request);

            ProductReturn::create([
                'type'          => 'Sale',
                'reference_id'  => $request->sale_id,
                'product_id'    => $product->id,
                'variant_id'    => $variant?->id,
                'account_id'    => $account ? $account->id : null,
                'quantity'      => $qty,
                'refund_amount' => $refund,
                'return_date'   => now()->toDateString(),
                'reason'        => $request->reason,
            ]);

            $this->inventory->change($product, $qty, [
                'warehouse_id' => Sale::find($request->sale_id)?->warehouse_id,
                'variant_id' => $variant?->id,
                'type' => 'Sale Return',
                'reference_number' => 'RET-SALE-' . $request->sale_id,
                'unit' => $product->unit ?: 'pc',
                'allow_negative' => true,
                'reason' => 'Sales Return - ' . ($request->reason ?? ''),
            ]);

            // Deduct refund money from account & record in finance
            if ($refund > 0 && $account) {
                $account->debit($refund);

                $sale = Sale::find($request->sale_id);
                FinanceTransaction::create([
                    'voucher_number'   => FinanceTransaction::generateVoucherNumber('payment_out'),
                    'type'             => 'payment_out',
                    'category'         => 'customer_payment',
                    'account_id'       => $account->id,
                    'customer_id'      => $sale ? $sale->customer_id : null,
                    'amount'           => $refund,
                    'payment_method'   => $account->name,
                    'payment_date'     => now()->toDateString(),
                    'reference_number' => 'RET-SALE-' . $request->sale_id,
                    'notes'            => 'Sales Return Refund for Invoice #' . ($sale ? $sale->invoice_number : $request->sale_id),
                    'user_id'          => Auth::id(),
                ]);
            }
        });

        return redirect()->route('admin.returns.sales')->with('success', 'Sales return processed and refund recorded successfully.');
    }

    public function storePurchaseReturn(Request $request)
    {
        $request->validate([
            'purchase_id'   => 'required|exists:purchases,id',
            'product_id'    => 'required|exists:products,id',
            'variant_id'    => 'nullable|exists:product_variants,id',
            'account_id'    => 'nullable|exists:accounts,id',
            'quantity'      => 'required|numeric|min:0.01',
            'refund_amount' => 'required|numeric|min:0',
            'reason'        => 'nullable|string',
        ]);

        DB::transaction(function () use ($request) {
            $refund = (float)$request->refund_amount;
            $account = null;
            if ($refund > 0) {
                $account = Account::find($request->account_id) ?? Account::where('is_active', true)->first();
            }

            [$product, $variant, $qty] = $this->resolveReturnLine($request);

            ProductReturn::create([
                'type'          => 'Purchase',
                'reference_id'  => $request->purchase_id,
                'product_id'    => $product->id,
                'variant_id'    => $variant?->id,
                'account_id'    => $account ? $account->id : null,
                'quantity'      => $qty,
                'refund_amount' => $refund,
                'return_date'   => now()->toDateString(),
                'reason'        => $request->reason,
            ]);

            $this->inventory->change($product, -$qty, [
                'warehouse_id' => Purchase::find($request->purchase_id)?->warehouse_id,
                'variant_id' => $variant?->id,
                'type' => 'Purchase Return',
                'reference_number' => 'RET-PUR-' . $request->purchase_id,
                'unit' => $product->unit ?: 'pc',
                'reason' => 'Purchase Return - ' . ($request->reason ?? ''),
            ]);

            // Add received refund money to account & record in finance
            if ($refund > 0 && $account) {
                $account->credit($refund);

                $purchase = Purchase::find($request->purchase_id);
                FinanceTransaction::create([
                    'voucher_number'   => FinanceTransaction::generateVoucherNumber('payment_in'),
                    'type'             => 'payment_in',
                    'category'         => 'supplier_payment',
                    'account_id'       => $account->id,
                    'supplier_id'      => $purchase ? $purchase->supplier_id : null,
                    'amount'           => $refund,
                    'payment_method'   => $account->name,
                    'payment_date'     => now()->toDateString(),
                    'reference_number' => 'RET-PUR-' . $request->purchase_id,
                    'notes'            => 'Purchase Return Refund for Bill #' . ($purchase ? $purchase->purchase_number : $request->purchase_id),
                    'user_id'          => Auth::id(),
                ]);
            }
        });

        return redirect()->route('admin.returns.purchases')->with('success', 'Purchase return processed and refund received successfully.');
    }

    /**
     * Resolve the returned product/volume and validate the quantity for sale returns.
     *
     * @return array{0:Product,1:?ProductVariant,2:float}
     */
    protected function resolveReturnLine(Request $request): array
    {
        $product = Product::findOrFail($request->product_id);
        $qty = (float) $request->quantity;
        $variant = null;

        if ($product->isVolume()) {
            $variant = ProductVariant::where('product_id', $product->id)->find($request->variant_id);
            if (!$variant) {
                throw new \RuntimeException("Please select a volume for {$product->name}.");
            }
        }

        if ($request->filled('purchase_id')) {
            $received = (float) \App\Models\PurchaseItem::where('purchase_id', $request->purchase_id)
                ->where('product_id', $product->id)
                ->where('variant_id', $variant?->id)
                ->sum('received_quantity');

            $alreadyReturned = (float) ProductReturn::where('type', 'Purchase')
                ->where('reference_id', $request->purchase_id)
                ->where('product_id', $product->id)
                ->where('variant_id', $variant?->id)
                ->sum('quantity');

            if ($qty > ($received - $alreadyReturned) + 0.00001) {
                throw new \RuntimeException('Purchase return quantity received quantity se zyada hai (' . $product->name . ').');
            }
        }

        if ($request->filled('sale_id')) {
            $sold = (float) SaleItem::where('sale_id', $request->sale_id)
                ->where('product_id', $product->id)
                ->where('variant_id', $variant?->id)
                ->sum('quantity');

            $alreadyReturned = (float) ProductReturn::where('type', 'Sale')
                ->where('reference_id', $request->sale_id)
                ->where('product_id', $product->id)
                ->where('variant_id', $variant?->id)
                ->sum('quantity');

            if ($qty > ($sold - $alreadyReturned) + 0.00001) {
                throw new \RuntimeException('Return quantity exceeds the sold quantity for ' . $product->name . '.');
            }
        }

        return [$product, $variant, $qty];
    }
}
