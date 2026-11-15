<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:products.view')->only(['index', 'show', 'stockHistory']);
        $this->middleware('permission:products.create')->only(['create', 'store']);
        $this->middleware('permission:products.edit')->only(['edit', 'update']);
        $this->middleware('permission:products.delete')->only(['destroy']);
    }
    public function index()
    {
        $products = Product::with(['category', 'brand'])->latest()->get();
        return view('products.index', compact('products'));
    }

    public function create()
    {
        $categories = Category::all();
        $brands = Brand::all();
        $warehouses = Warehouse::where('status', true)->get();
        $defaultWarehouse = Warehouse::getShopWarehouse();
        $barcode = 'ACP-' . strtoupper(Str::random(8));
        return view('products.create', compact('categories', 'brands', 'warehouses', 'defaultWarehouse', 'barcode'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'barcode' => 'nullable|string|unique:products',
            'category_id' => 'nullable|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'size' => 'nullable|string|max:50',
            'color' => 'nullable|string|max:50',
            'fabric' => 'nullable|string|max:100',
            'unit' => 'nullable|string|max:20',
            'sub_unit' => 'nullable|string|max:20',
            'conversion_factor' => 'nullable|numeric|min:0.01',
            'purchase_price' => 'required|numeric|min:0',
            'sub_unit_purchase_price' => 'nullable|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'sub_unit_price' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'quantity' => 'required|numeric|min:0',
            'min_stock_alert' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $data = $request->except(['image', 'warehouse_id']);
        $data['unit'] = $data['unit'] ?: 'pc';
        $data['conversion_factor'] = !empty($data['sub_unit']) ? ($data['conversion_factor'] ?: 1.00) : 1.00;

        // Auto-calculate sub-unit prices if not specified
        if (!empty($data['sub_unit']) && $data['conversion_factor'] > 0) {
            if (empty($data['sub_unit_price'])) {
                $data['sub_unit_price'] = $data['selling_price'] * $data['conversion_factor'];
            }
            if (empty($data['sub_unit_purchase_price'])) {
                $data['sub_unit_purchase_price'] = $data['purchase_price'] * $data['conversion_factor'];
            }
        }

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }
        if (empty($data['barcode'])) {
            $data['barcode'] = 'ACP-' . strtoupper(Str::random(8));
        }

        $product = Product::create($data);

        // Record Initial Stock in Warehouse (defaults to Shop)
        $warehouseId = $request->warehouse_id ?: (Warehouse::getShopWarehouse()?->id ?? 1);
        $initQty = (float)$product->quantity;
        if ($initQty > 0 && $warehouseId) {
            WarehouseStock::updateOrCreate(
                ['warehouse_id' => $warehouseId, 'product_id' => $product->id],
                ['quantity' => $initQty]
            );

            $wName = Warehouse::find($warehouseId)?->name ?? 'Shop';
            StockAdjustment::create([
                'product_id' => $product->id,
                'warehouse_id' => $warehouseId,
                'type' => 'Initial Stock',
                'quantity_change' => $initQty,
                'reason' => "Initial Stock recorded in {$wName}",
            ]);
        }

        return redirect()->route('admin.products.index')->with('success', 'Product created successfully.');
    }

    public function show(Product $product)
    {
        $product->load(['category', 'brand', 'stockAdjustments' => fn($q) => $q->latest()->take(20)]);
        return view('products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $categories = Category::all();
        $brands = Brand::all();
        $warehouses = Warehouse::where('status', true)->get();
        $product->load('warehouseStock.warehouse');
        return view('products.edit', compact('product', 'categories', 'brands', 'warehouses'));
    }

    public function update(Request $request, Product $product)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'barcode' => 'nullable|string|unique:products,barcode,'.$product->id,
            'category_id' => 'nullable|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'size' => 'nullable|string|max:50',
            'color' => 'nullable|string|max:50',
            'fabric' => 'nullable|string|max:100',
            'unit' => 'nullable|string|max:20',
            'sub_unit' => 'nullable|string|max:20',
            'conversion_factor' => 'nullable|numeric|min:0.01',
            'purchase_price' => 'required|numeric|min:0',
            'sub_unit_purchase_price' => 'nullable|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'sub_unit_price' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'quantity' => 'required|numeric|min:0',
            'min_stock_alert' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $data = $request->except('image');
        $data['unit'] = $data['unit'] ?: 'pc';
        $data['conversion_factor'] = !empty($data['sub_unit']) ? ($data['conversion_factor'] ?: 1.00) : 1.00;

        if (!empty($data['sub_unit']) && $data['conversion_factor'] > 0) {
            if (empty($data['sub_unit_price'])) {
                $data['sub_unit_price'] = $data['selling_price'] * $data['conversion_factor'];
            }
            if (empty($data['sub_unit_purchase_price'])) {
                $data['sub_unit_purchase_price'] = $data['purchase_price'] * $data['conversion_factor'];
            }
        } else {
            $data['sub_unit'] = null;
            $data['sub_unit_price'] = null;
            $data['sub_unit_purchase_price'] = null;
            $data['conversion_factor'] = 1.00;
        }

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }

        $oldQty = (float)$product->quantity;
        $product->update($data);
        $newQty = (float)$product->quantity;

        // If quantity changed, adjust shop warehouse stock accordingly
        if ($newQty != $oldQty) {
            $diff = $newQty - $oldQty;
            $shop = Warehouse::getShopWarehouse();
            if ($shop) {
                $ws = WarehouseStock::firstOrCreate(
                    ['warehouse_id' => $shop->id, 'product_id' => $product->id],
                    ['quantity' => 0]
                );
                $ws->increment('quantity', $diff);

                StockAdjustment::create([
                    'product_id' => $product->id,
                    'warehouse_id' => $shop->id,
                    'type' => 'Correction',
                    'quantity_change' => $diff,
                    'reason' => 'Stock adjusted from Product Edit (' . ($diff > 0 ? '+' : '') . $diff . ')',
                ]);
            }
        }

        return redirect()->route('admin.products.index')->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        $product->delete();
        return redirect()->route('admin.products.index')->with('success', 'Product deleted successfully.');
    }

    public function stockHistory(Product $product)
    {
        $adjustments = $product->stockAdjustments()
            ->with('warehouse')
            ->latest()
            ->take(50)
            ->get();

        $warehouseStock = $product->warehouseStock()->with('warehouse')->get();

        $historyList = [];

        if ($adjustments->count() > 0) {
            foreach ($adjustments as $adj) {
                $historyList[] = [
                    'date' => $adj->created_at->format('d M Y, h:i A'),
                    'type' => $adj->type,
                    'quantity_change' => (float) $adj->quantity_change,
                    'warehouse' => $adj->warehouse->name ?? 'Main Shop',
                    'reason' => $adj->reason ?? '-',
                ];
            }
        } else {
            // Fallback to sale_items and purchase_items if adjustments table is empty
            $recentSales = \App\Models\SaleItem::where('product_id', $product->id)
                ->with(['sale.warehouse'])
                ->latest()
                ->take(20)
                ->get();
            foreach ($recentSales as $si) {
                $historyList[] = [
                    'date' => $si->sale ? \Carbon\Carbon::parse($si->sale->sale_date)->format('d M Y') : $si->created_at->format('d M Y'),
                    'type' => 'Sale',
                    'quantity_change' => -(float) $si->quantity,
                    'warehouse' => $si->sale->warehouse->name ?? 'Main Shop',
                    'reason' => 'Sale Invoice #' . ($si->sale->invoice_number ?? $si->sale_id),
                ];
            }

            $recentPurchases = \App\Models\PurchaseItem::where('product_id', $product->id)
                ->with(['purchase.warehouse'])
                ->latest()
                ->take(20)
                ->get();
            foreach ($recentPurchases as $pi) {
                $historyList[] = [
                    'date' => $pi->purchase ? \Carbon\Carbon::parse($pi->purchase->purchase_date)->format('d M Y') : $pi->created_at->format('d M Y'),
                    'type' => 'Purchase',
                    'quantity_change' => +(float) $pi->quantity,
                    'warehouse' => $pi->purchase->warehouse->name ?? 'Main Shop',
                    'reason' => 'Purchase Bill #' . ($pi->purchase->purchase_number ?? $pi->purchase_id),
                ];
            }

            usort($historyList, fn($a, $b) => strtotime($b['date']) - strtotime($a['date']));
        }

        return response()->json([
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'barcode' => $product->barcode,
                'category' => $product->category->name ?? 'General',
                'brand' => $product->brand->name ?? '-',
                'quantity' => (float) $product->quantity,
                'min_stock_alert' => (float) $product->min_stock_alert,
                'unit' => $product->unit ?? 'pc',
                'purchase_price' => (float) $product->purchase_price,
                'selling_price' => (float) $product->selling_price,
                'show_url' => route('admin.products.show', $product),
            ],
            'warehouse_stock' => $warehouseStock->map(fn($ws) => [
                'warehouse' => $ws->warehouse->name ?? 'Default',
                'quantity' => (float) $ws->quantity,
            ]),
            'adjustments' => $historyList,
        ]);
    }
}
