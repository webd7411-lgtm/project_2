<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Models\StockAdjustment;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockAdjustmentController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:stock_adjustments.view')->only(['index']);
        $this->middleware('permission:stock_adjustments.create')->only(['create', 'store']);
    }
    public function index(Request $request)
    {
        $query = StockAdjustment::with(['product.category', 'warehouse']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->whereHas('product', function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('barcode', 'like', "%{$s}%");
            });
        }

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->to);
        }

        $adjustments = $query->latest()->paginate(25);

        // Summary metrics
        $totalAdjustments = StockAdjustment::count();
        $totalPositiveChange = StockAdjustment::where('quantity_change', '>', 0)->sum('quantity_change');
        $totalNegativeChange = abs(StockAdjustment::where('quantity_change', '<', 0)->sum('quantity_change'));
        $netChange = StockAdjustment::sum('quantity_change');

        $warehouses = Warehouse::where('status', true)->orderBy('name')->get();
        $products = Product::orderBy('name')->get(['id', 'name', 'barcode', 'quantity', 'unit']);
        $distinctTypes = StockAdjustment::distinct('type')->pluck('type');

        return view('admin.stock-adjustments.index', compact(
            'adjustments', 'warehouses', 'products', 'distinctTypes',
            'totalAdjustments', 'totalPositiveChange', 'totalNegativeChange', 'netChange'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'action_type' => 'required|in:add,subtract,set',
            'quantity' => 'required|numeric|min:0.01',
            'adjustment_type' => 'required|string|max:50',
            'reason' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($request) {
            $product = Product::findOrFail($request->product_id);
            $qty = (float) $request->quantity;
            $qtyChange = 0;

            if ($request->action_type === 'add') {
                $qtyChange = $qty;
                $product->increment('quantity', $qty);

                if ($request->warehouse_id) {
                    WarehouseStock::updateOrCreate(
                        ['warehouse_id' => $request->warehouse_id, 'product_id' => $product->id],
                        ['quantity' => DB::raw('quantity + ' . $qty)]
                    );
                }
            } elseif ($request->action_type === 'subtract') {
                $qtyChange = -$qty;
                $product->decrement('quantity', $qty);

                if ($request->warehouse_id) {
                    WarehouseStock::updateOrCreate(
                        ['warehouse_id' => $request->warehouse_id, 'product_id' => $product->id],
                        ['quantity' => DB::raw('quantity - ' . $qty)]
                    );
                }
            } elseif ($request->action_type === 'set') {
                $currentStock = $request->warehouse_id
                    ? (float) $product->stockInWarehouse($request->warehouse_id)
                    : (float) $product->quantity;

                $qtyChange = $qty - $currentStock;
                $product->quantity = (float) $product->quantity + $qtyChange;
                $product->save();

                if ($request->warehouse_id) {
                    WarehouseStock::updateOrCreate(
                        ['warehouse_id' => $request->warehouse_id, 'product_id' => $product->id],
                        ['quantity' => $qty]
                    );
                }
            }

            StockAdjustment::create([
                'product_id' => $product->id,
                'warehouse_id' => $request->warehouse_id,
                'type' => $request->adjustment_type,
                'quantity_change' => $qtyChange,
                'reason' => $request->reason ?: 'Stock Adjustment',
            ]);

            AuditLog::record(
                'Stock Adjustment',
                "Product: {$product->name}, Type: {$request->adjustment_type}, Change: {$qtyChange}, Reason: " . ($request->reason ?? 'None')
            );
        });

        return redirect()->route('admin.stock-adjustments.index')->with('success', 'Stock adjustment recorded successfully.');
    }
}
