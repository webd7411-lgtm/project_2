<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductReturn;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Purchase;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReturnController extends Controller
{
    public function salesReturn()
    {
        $sales = Sale::with(['customer', 'items.product'])->latest()->get();
        $returns = ProductReturn::where('type', 'Sale')->with('product')->latest()->get();
        return view('returns.sales', compact('sales', 'returns'));
    }

    public function purchaseReturn()
    {
        $purchases = Purchase::with(['supplier', 'items.product'])->latest()->get();
        $returns = ProductReturn::where('type', 'Purchase')->with('product')->latest()->get();
        return view('returns.purchases', compact('purchases', 'returns'));
    }

    public function storeSalesReturn(Request $request)
    {
        $request->validate([
            'sale_id' => 'required|exists:sales,id',
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'refund_amount' => 'required|numeric|min:0',
            'reason' => 'nullable|string',
        ]);

        DB::transaction(function () use ($request) {
            ProductReturn::create([
                'type' => 'Sale',
                'reference_id' => $request->sale_id,
                'product_id' => $request->product_id,
                'quantity' => $request->quantity,
                'refund_amount' => $request->refund_amount,
                'return_date' => now()->toDateString(),
                'reason' => $request->reason,
            ]);

            $product = Product::findOrFail($request->product_id);
            $product->increment('quantity', $request->quantity);

            StockAdjustment::create([
                'product_id' => $request->product_id,
                'type' => 'Return',
                'quantity_change' => $request->quantity,
                'reason' => 'Sales Return - ' . ($request->reason ?? ''),
            ]);
        });

        return redirect()->route('admin.returns.sales')->with('success', 'Sales return processed successfully.');
    }

    public function storePurchaseReturn(Request $request)
    {
        $request->validate([
            'purchase_id' => 'required|exists:purchases,id',
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'refund_amount' => 'required|numeric|min:0',
            'reason' => 'nullable|string',
        ]);

        DB::transaction(function () use ($request) {
            ProductReturn::create([
                'type' => 'Purchase',
                'reference_id' => $request->purchase_id,
                'product_id' => $request->product_id,
                'quantity' => $request->quantity,
                'refund_amount' => $request->refund_amount,
                'return_date' => now()->toDateString(),
                'reason' => $request->reason,
            ]);

            $product = Product::findOrFail($request->product_id);
            $product->decrement('quantity', $request->quantity);

            StockAdjustment::create([
                'product_id' => $request->product_id,
                'type' => 'Return',
                'quantity_change' => -$request->quantity,
                'reason' => 'Purchase Return - ' . ($request->reason ?? ''),
            ]);
        });

        return redirect()->route('admin.returns.purchases')->with('success', 'Purchase return processed successfully.');
    }
}
