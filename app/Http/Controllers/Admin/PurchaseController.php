<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    public function index()
    {
        $purchases = Purchase::with(['supplier', 'items.product'])->latest()->get();
        return view('purchases.index', compact('purchases'));
    }

    public function create()
    {
        $suppliers = Supplier::all();
        $products = Product::all();
        $purchaseNumber = 'PUR-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
        return view('purchases.create', compact('suppliers', 'products', 'purchaseNumber'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'purchase_number' => 'required|string|unique:purchases',
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_date' => 'required|date',
            'total_cost' => 'required|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_status' => 'required|string|in:Paid,Partial,Due',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.cost_price' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request) {
            $purchase = Purchase::create($request->only(['purchase_number', 'supplier_id', 'purchase_date', 'total_cost', 'paid_amount', 'payment_status']));

            foreach ($request->items as $item) {
                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'cost_price' => $item['cost_price'],
                ]);

                $product = Product::findOrFail($item['product_id']);
                $product->increment('quantity', $item['quantity']);

                StockAdjustment::create([
                    'product_id' => $item['product_id'],
                    'type' => 'Purchase',
                    'quantity_change' => $item['quantity'],
                    'reason' => 'Purchase #' . $purchase->purchase_number,
                ]);
            }

            if ($request->paid_amount > 0 && $request->supplier_id) {
                $supplier = Supplier::find($request->supplier_id);
                $supplier->increment('balance', $request->total_cost - $request->paid_amount);
            }
        });

        return redirect()->route('admin.purchases.index')->with('success', 'Purchase created successfully.');
    }

    public function show(Purchase $purchase)
    {
        $purchase->load(['supplier', 'items.product']);
        return view('purchases.show', compact('purchase'));
    }

    public function destroy(Purchase $purchase)
    {
        DB::transaction(function () use ($purchase) {
            foreach ($purchase->items as $item) {
                $product = Product::find($item->product_id);
                if ($product) {
                    $product->decrement('quantity', $item->quantity);
                }
            }
            $purchase->items()->delete();
            $purchase->delete();
        });
        return redirect()->route('admin.purchases.index')->with('success', 'Purchase deleted and stock adjusted.');
    }
}
