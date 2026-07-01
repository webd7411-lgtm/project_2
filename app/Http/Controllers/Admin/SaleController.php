<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Product;
use App\Models\Customer;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    public function index()
    {
        $sales = Sale::with(['customer', 'items.product'])->latest()->get();
        return view('sales.index', compact('sales'));
    }

    public function pos()
    {
        $products = Product::where('quantity', '>', 0)->get();
        $customers = Customer::all();
        return view('sales.pos', compact('products', 'customers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'sale_date' => 'required|date',
            'subtotal' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'total' => 'required|numeric|min:0',
            'paid_amount' => 'required|numeric|min:0',
            'payment_method' => 'required|string|in:Cash,Card,Bank,Mixed',
            'payment_status' => 'required|string|in:Paid,Partial,Due',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.total' => 'required|numeric|min:0',
        ]);

        $invoiceNumber = 'INV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
        $saleId = null;

        DB::transaction(function () use ($request, $invoiceNumber, &$saleId) {
            $sale = Sale::create([
                'invoice_number' => $invoiceNumber,
                'customer_id' => $request->customer_id,
                'sale_date' => $request->sale_date,
                'subtotal' => $request->subtotal,
                'discount' => $request->discount ?? 0,
                'tax' => $request->tax ?? 0,
                'total' => $request->total,
                'paid_amount' => $request->paid_amount,
                'payment_method' => $request->payment_method,
                'payment_status' => $request->payment_status,
                'is_held' => false,
            ]);

            foreach ($request->items as $item) {
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'discount' => $item['discount'] ?? 0,
                    'total' => $item['total'],
                ]);

                $product = Product::findOrFail($item['product_id']);
                if ($product->quantity < $item['quantity']) {
                    throw new \Exception("Insufficient stock for product: {$product->name}");
                }
                $product->decrement('quantity', $item['quantity']);

                StockAdjustment::create([
                    'product_id' => $item['product_id'],
                    'type' => 'Sale',
                    'quantity_change' => -$item['quantity'],
                    'reason' => 'Sale #' . $invoiceNumber,
                ]);
            }

            if ($request->customer_id && $request->payment_status != 'Paid') {
                $customer = Customer::find($request->customer_id);
                $customer->increment('balance', $request->total - $request->paid_amount);
            }

            $saleId = $sale->id;
        });

        return response()->json([
            'success' => true,
            'message' => 'Sale completed successfully.',
            'sale_id' => $saleId,
            'invoice_number' => $invoiceNumber,
        ]);
    }

    public function show(Sale $sale)
    {
        $sale->load(['customer', 'items.product']);
        return view('sales.show', compact('sale'));
    }

    public function invoice(Sale $sale)
    {
        $sale->load(['customer', 'items.product']);
        return view('sales.invoice', compact('sale'));
    }

    public function destroy(Sale $sale)
    {
        DB::transaction(function () use ($sale) {
            foreach ($sale->items as $item) {
                $product = Product::find($item->product_id);
                if ($product) {
                    $product->increment('quantity', $item->quantity);
                }
            }
            $sale->items()->delete();
            $sale->delete();
        });
        return redirect()->route('admin.sales.index')->with('success', 'Sale deleted and stock restored.');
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
            'invoice_number' => 'HLD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5)),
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
