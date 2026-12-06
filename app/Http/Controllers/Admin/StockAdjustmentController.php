<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Models\StockAdjustment;
use App\Models\AuditLog;
use App\Models\ProductVariant;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockAdjustmentController extends Controller
{
    protected InventoryService $inventory;

    public function __construct(InventoryService $inventory)
    {
        $this->inventory = $inventory;

        $this->middleware('permission:stock_adjustments.view')->only(['index']);
        $this->middleware('permission:stock_adjustments.create')->only(['create', 'store']);
    }
    public function index(Request $request)
    {
        $query = StockAdjustment::with(['product.category', 'warehouse', 'variant']);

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
        $products = Product::with('activeVariants')->orderBy('name')->get(['id', 'name', 'barcode', 'quantity', 'unit', 'product_type', 'conversion_factor', 'sub_unit']);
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
            'variant_id' => 'nullable|exists:product_variants,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'action_type' => 'required|in:add,subtract,set',
            'quantity' => 'required|numeric|min:0.01',
            'adjustment_type' => 'required|string|max:50',
            'reason' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($request) {
            $product = Product::findOrFail($request->product_id);
            $qty = (float) $request->quantity;
            $variantId = null;

            if ($product->isVolume()) {
                $variantId = ProductVariant::where('product_id', $product->id)->find($request->variant_id)?->id;
                if (!$variantId) {
                    throw new \RuntimeException("Please select a volume for {$product->name}.");
                }
            }

            $options = [
                'warehouse_id' => $request->warehouse_id,
                'variant_id' => $variantId,
                'type' => $request->adjustment_type,
                'unit' => $product->unit ?: 'pc',
                // "set" may legitimately move stock below zero when correcting mistakes
                'allow_negative' => $request->action_type === 'set',
                'reason' => $request->reason ?: 'Stock Adjustment',
            ];

            if ($request->action_type === 'set') {
                $adjustment = $this->inventory->setTo($product, $qty, $options);
            } else {
                $adjustment = $this->inventory->change($product, $request->action_type === 'add' ? $qty : -$qty, $options);
            }

            AuditLog::record(
                'Stock Adjustment',
                "Product: {$product->name}" . ($variantId ? ' (variant #' . $variantId . ')' : '') . ", Type: {$request->adjustment_type}, Change: {$adjustment->quantity_change}, Reason: " . ($request->reason ?? 'None')
            );
        });

        return redirect()->route('admin.stock-adjustments.index')->with('success', 'Stock adjustment recorded successfully.');
    }
}
