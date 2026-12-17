<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductReturn;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Customer;
use App\Models\Supplier;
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
        $sales = Sale::where('is_cancelled', false)->where('is_held', false)->with(['customer', 'items.product'])->latest()->get();
        $returns = ProductReturn::where('type', 'Sale')->with(['product', 'variant', 'account'])->latest()->get();
        $accounts = Account::where('is_active', true)->get();
        if ($accounts->isEmpty()) {
            $accounts = Account::all();
        }
        return view('returns.sales', compact('sales', 'returns', 'accounts'));
    }

    public function purchaseReturn()
    {
        $purchases = Purchase::where('is_cancelled', false)->with(['supplier', 'items.product'])->latest()->get();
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
            'settlement'    => 'nullable|in:auto,cash,due',
            'quantity'      => 'required|numeric|min:0.01',
            'refund_amount' => 'required|numeric|min:0',
            'return_date'   => 'nullable|date',
            'reason'        => 'nullable|string',
        ]);

        $returnDate = $request->input('return_date') ?: now()->toDateString();

        DB::transaction(function () use ($request, $returnDate) {
            [$product, $variant, $qty] = $this->resolveReturnLine($request);
            $sale = Sale::findOrFail($request->sale_id);

            if ($sale->is_cancelled) {
                throw new \RuntimeException('Cancelled / Voided sale par return process nahi ho sakta.');
            }

            // Refund bill ki asal rate se nikalo, client ke diye amount par
            // bharosa nahi (zyada refund se account/stock dono corrupt hote the).
            $line = SaleItem::where('sale_id', $sale->id)
                ->where('product_id', $product->id)
                ->where('variant_id', $variant?->id)
                ->orderBy('id')
                ->first();
            $lineUnitPrice = ($line && (float) $line->quantity > 0)
                ? ((float) $line->total / (float) $line->quantity)
                : (float) ($product->selling_price ?? 0);
            $maxRefund = round($qty * $lineUnitPrice, 2);
            $refund = $request->filled('refund_amount')
                ? min((float) $request->refund_amount, $maxRefund)
                : $maxRefund;

            // Business rule: Never double-refund! Split cleanly between due adjustment and cash refund
            // so total financial effect ALWAYS equals $refund (never $refund * 2).
            $settlement = $request->input('settlement', 'auto');
            $customer = $sale->customer_id ? Customer::find($sale->customer_id) : null;
            $dueAdjust = 0.0;
            $cashRefund = 0.0;

            if ($refund > 0) {
                if ($settlement === 'due') {
                    if (!$customer) {
                        throw new \RuntimeException('Udhaar (Ledger) adjustment ke liye sale par customer hona zaroori hai.');
                    }
                    $dueAdjust = $refund;
                } elseif ($settlement === 'cash') {
                    $cashRefund = $refund;
                } else {
                    // Auto: first offset unpaid due on this bill (up to customer's current due balance),
                    // and refund only the remaining paid portion in cash.
                    $billDue = max(0.0, round((float) $sale->total - (float) $sale->paid_amount, 2));
                    if ($customer && $billDue > 0 && (float) $customer->balance > 0) {
                        $dueAdjust = round(min($refund, $billDue, (float) $customer->balance), 2);
                    }
                    $cashRefund = round(max(0.0, $refund - $dueAdjust), 2);
                }
            }

            $account = null;
            if ($cashRefund > 0) {
                $account = Account::find($request->account_id) ?? Account::where('is_active', true)->first();
            }

            ProductReturn::create([
                'type'          => 'Sale',
                'reference_id'  => $request->sale_id,
                'customer_id'   => $sale->customer_id,
                'warehouse_id'  => $sale->warehouse_id,
                'product_id'    => $product->id,
                'variant_id'    => $variant?->id,
                'account_id'    => $account ? $account->id : null,
                'quantity'      => $qty,
                'refund_amount' => $refund,
                'return_date'   => $returnDate,
                'reason'        => $request->reason,
            ]);

            $this->inventory->change($product, $qty, [
                'warehouse_id' => $sale->warehouse_id,
                'variant_id' => $variant?->id,
                'type' => 'Sale Return',
                'reference_number' => 'RET-SALE-' . $request->sale_id,
                'unit' => $product->unit ?: 'pc',
                'allow_negative' => true,
                'reason' => 'Sales Return - ' . ($request->reason ?? ''),
            ]);

            // Adjust customer udhaar balance ONLY by $dueAdjust
            if ($customer && $dueAdjust > 0) {
                $customer->decrement('balance', $dueAdjust);
            }

            // Deduct cash refund from account ONLY by $cashRefund
            if ($cashRefund > 0 && $account) {
                $account->debit($cashRefund);

                FinanceTransaction::create([
                    'voucher_number'   => FinanceTransaction::generateVoucherNumber('payment_out'),
                    'type'             => 'payment_out',
                    'category'         => 'customer_return',
                    'account_id'       => $account->id,
                    'customer_id'      => $sale->customer_id,
                    'sale_id'          => $sale->id,
                    'amount'           => $cashRefund,
                    'payment_method'   => $account->name,
                    'payment_date'     => $returnDate,
                    'reference_number' => 'RET-SALE-' . $request->sale_id,
                    'notes'            => 'Sales Return Refund for Invoice #' . $sale->invoice_number,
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
            'settlement'    => 'nullable|in:auto,cash,due',
            'quantity'      => 'required|numeric|min:0.01',
            'refund_amount' => 'required|numeric|min:0',
            'return_date'   => 'nullable|date',
            'reason'        => 'nullable|string',
        ]);

        $returnDate = $request->input('return_date') ?: now()->toDateString();

        DB::transaction(function () use ($request, $returnDate) {
            [$product, $variant, $qty] = $this->resolveReturnLine($request);
            $purchase = Purchase::findOrFail($request->purchase_id);

            if ($purchase->is_cancelled) {
                throw new \RuntimeException('Cancelled / Voided purchase par return process nahi ho sakta.');
            }

            // Refund bill ki cost se nikalo; client amount cap ho.
            $line = PurchaseItem::where('purchase_id', $purchase->id)
                ->where('product_id', $product->id)
                ->where('variant_id', $variant?->id)
                ->orderBy('id')
                ->first();
            $lineUnitCost = ($line && (float) $line->quantity > 0)
                ? (((float) $line->cost_price * (float) ($line->unit_quantity ?: $line->quantity)) / (float) $line->quantity)
                : (float) ($product->purchase_price ?? 0);
            $maxRefund = round($qty * $lineUnitCost, 2);
            $refund = $request->filled('refund_amount')
                ? min((float) $request->refund_amount, $maxRefund)
                : $maxRefund;

            // Business rule: Never double-credit! Split cleanly between supplier payable reduction and cash refund.
            $settlement = $request->input('settlement', 'auto');
            $supplier = $purchase->supplier_id ? Supplier::find($purchase->supplier_id) : null;
            $dueAdjust = 0.0;
            $cashRefund = 0.0;

            if ($refund > 0) {
                if ($settlement === 'due') {
                    if (!$supplier) {
                        throw new \RuntimeException('Supplier ledger adjustment ke liye purchase par supplier hona zaroori hai.');
                    }
                    $dueAdjust = $refund;
                } elseif ($settlement === 'cash') {
                    $cashRefund = $refund;
                } else {
                    $billDue = max(0.0, round((float) $purchase->total_cost - (float) $purchase->paid_amount, 2));
                    if ($supplier && $billDue > 0 && (float) $supplier->balance > 0) {
                        $dueAdjust = round(min($refund, $billDue, (float) $supplier->balance), 2);
                    }
                    $cashRefund = round(max(0.0, $refund - $dueAdjust), 2);
                }
            }

            $account = null;
            if ($cashRefund > 0) {
                $account = Account::find($request->account_id) ?? Account::where('is_active', true)->first();
            }

            ProductReturn::create([
                'type'          => 'Purchase',
                'reference_id'  => $request->purchase_id,
                'supplier_id'   => $purchase->supplier_id,
                'warehouse_id'  => $purchase->warehouse_id,
                'product_id'    => $product->id,
                'variant_id'    => $variant?->id,
                'account_id'    => $account ? $account->id : null,
                'quantity'      => $qty,
                'refund_amount' => $refund,
                'return_date'   => $returnDate,
                'reason'        => $request->reason,
            ]);

            $this->inventory->change($product, -$qty, [
                'warehouse_id' => $purchase->warehouse_id,
                'variant_id' => $variant?->id,
                'type' => 'Purchase Return',
                'reference_number' => 'RET-PUR-' . $request->purchase_id,
                'unit' => $product->unit ?: 'pc',
                'reason' => 'Purchase Return - ' . ($request->reason ?? ''),
            ]);

            // Reduce supplier payable ONLY by $dueAdjust
            if ($supplier && $dueAdjust > 0) {
                $supplier->decrement('balance', $dueAdjust);
            }

            // Credit cash account ONLY by $cashRefund
            if ($cashRefund > 0 && $account) {
                $account->credit($cashRefund);

                FinanceTransaction::create([
                    'voucher_number'   => FinanceTransaction::generateVoucherNumber('payment_in'),
                    'type'             => 'payment_in',
                    'category'         => 'supplier_return',
                    'account_id'       => $account->id,
                    'supplier_id'      => $purchase->supplier_id,
                    'purchase_id'      => $purchase->id,
                    'amount'           => $cashRefund,
                    'payment_method'   => $account->name,
                    'payment_date'     => $returnDate,
                    'reference_number' => 'RET-PUR-' . $request->purchase_id,
                    'notes'            => 'Purchase Return Refund for Bill #' . $purchase->purchase_number,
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
