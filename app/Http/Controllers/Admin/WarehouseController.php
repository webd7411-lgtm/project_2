<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use App\Models\WarehouseStock;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:warehouses.view')->only(['index', 'show', 'stock']);
        $this->middleware('permission:warehouses.create')->only(['create', 'store']);
        $this->middleware('permission:warehouses.edit')->only(['edit', 'update']);
        $this->middleware('permission:warehouses.delete')->only(['destroy']);
    }
    public function index()
    {
        $warehouses = Warehouse::withCount('products')->orderBy('name')->get();
        return view('admin.warehouses.index', compact('warehouses'));
    }

    public function create()
    {
        return view('admin.warehouses.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'status' => 'nullable|boolean',
        ]);

        $data = $request->all();
        $data['status'] = $request->has('status') ? (bool)$request->status : true;

        Warehouse::create($data);

        return redirect()->route('admin.warehouses.index')->with('success', 'Warehouse created successfully.');
    }

    public function edit(Warehouse $warehouse)
    {
        return view('admin.warehouses.edit', compact('warehouse'));
    }

    public function update(Request $request, Warehouse $warehouse)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'status' => 'nullable|boolean',
        ]);

        $data = $request->all();
        $data['status'] = $request->has('status') ? (bool)$request->status : true;

        $warehouse->update($data);

        return redirect()->route('admin.warehouses.index')->with('success', 'Warehouse updated successfully.');
    }

    public function destroy(Warehouse $warehouse)
    {
        $hasSales = $warehouse->sales()->exists();
        $hasPurchases = $warehouse->purchases()->exists();
        $hasStock = $warehouse->stock()->where('quantity', '>', 0)->exists();
        $hasTransfers = class_exists(\App\Models\StockTransfer::class) && \App\Models\StockTransfer::where('from_warehouse_id', $warehouse->id)->orWhere('to_warehouse_id', $warehouse->id)->exists();
        $hasAdjustments = class_exists(\App\Models\StockAdjustment::class) && \App\Models\StockAdjustment::where('warehouse_id', $warehouse->id)->exists();

        if ($hasSales || $hasPurchases || $hasStock || $hasTransfers || $hasAdjustments) {
            $reasons = [];
            if ($hasStock) $reasons[] = 'Mojooda product stock mojood hai';
            if ($hasSales) $reasons[] = 'Sales invoices connect hain';
            if ($hasPurchases) $reasons[] = 'Purchases bills connect hain';
            if ($hasTransfers) $reasons[] = 'Stock transfer history mojood hai';
            if ($hasAdjustments) $reasons[] = 'Stock adjustment history mojood hai';

            return redirect()->route('admin.warehouses.index')
                ->with('error', "Warehouse '{$warehouse->name}' delete nahi ho sakta kyunke is se ledger / stock records connect hain: " . implode(', ', $reasons) . ".");
        }

        // Remove any unused zero-stock records for this warehouse
        $warehouse->stock()->delete();
        $warehouse->delete();

        return redirect()->route('admin.warehouses.index')->with('success', "Warehouse '{$warehouse->name}' kamiyabi se delete ho gaya.");
    }

    public function stock(Request $request)
    {
        $warehouses = Warehouse::where('status', true)->orderBy('name')->get();
        $selectedWarehouse = null;

        if ($request->filled('warehouse_id')) {
            $selectedWarehouse = Warehouse::find($request->warehouse_id);
        }
        if (!$selectedWarehouse && $warehouses->count() > 0) {
            $selectedWarehouse = $warehouses->first();
        }

        $query = Product::with(['category', 'brand', 'warehouseStock.warehouse']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('barcode', 'like', "%{$s}%")
                  ->orWhere('fabric', 'like', "%{$s}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->brand_id);
        }

        $allProducts = $query->get();

        $warehouseId = $selectedWarehouse ? $selectedWarehouse->id : null;

        $warehouseProducts = $allProducts->map(function ($product) use ($warehouseId) {
            $stock = $warehouseId ? (float) $product->stockInWarehouse($warehouseId) : (float) $product->quantity;
            $product->current_warehouse_stock = $stock;
            $product->warehouse_valuation = $stock * $product->lastPurchaseCostPerUnit();
            return $product;
        });

        // Status filter
        if ($request->filled('status')) {
            if ($request->status === 'out') {
                $warehouseProducts = $warehouseProducts->filter(fn($p) => $p->current_warehouse_stock <= 0);
            } elseif ($request->status === 'low') {
                $warehouseProducts = $warehouseProducts->filter(fn($p) => $p->current_warehouse_stock > 0 && $p->current_warehouse_stock <= $p->min_stock_alert);
            } elseif ($request->status === 'in') {
                $warehouseProducts = $warehouseProducts->filter(fn($p) => $p->current_warehouse_stock > $p->min_stock_alert);
            }
        }

        // Summary KPIs for this warehouse
        $totalProducts = $warehouseProducts->count();
        $totalUnits = $warehouseProducts->sum('current_warehouse_stock');
        $totalCostValuation = $warehouseProducts->sum('warehouse_valuation');
        $lowStockCount = $warehouseProducts->filter(fn($p) => $p->current_warehouse_stock > 0 && $p->current_warehouse_stock <= $p->min_stock_alert)->count();
        $outOfStockCount = $warehouseProducts->filter(fn($p) => $p->current_warehouse_stock <= 0)->count();

        $categories = Category::orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();

        return view('admin.warehouses.stock', compact(
            'warehouses', 'selectedWarehouse', 'warehouseProducts',
            'totalProducts', 'totalUnits', 'totalCostValuation',
            'lowStockCount', 'outOfStockCount', 'categories', 'brands'
        ));
    }
}
