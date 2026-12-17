<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Warehouse;
use App\Models\StockAdjustment;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    protected InventoryService $inventory;

    public function __construct(InventoryService $inventory)
    {
        $this->inventory = $inventory;

        $this->middleware('permission:products.view')->only(['index', 'show', 'stockHistory']);
        $this->middleware('permission:products.create')->only(['create', 'store']);
        $this->middleware('permission:products.edit')->only(['edit', 'update']);
        $this->middleware('permission:products.delete')->only(['destroy']);
    }

    public function index()
    {
        $products = Product::with(['category', 'brand', 'variants'])->latest()->get();
        return view('products.index', compact('products'));
    }

    public function create()
    {
        $categories = Category::all();
        $brands = Brand::all();
        $warehouses = Warehouse::where('status', true)->get();
        $defaultWarehouse = Warehouse::getShopWarehouse();
        $barcode = \App\Services\CodeGenerator::next('products', 'barcode', 'ACP');
        return view('products.create', compact('categories', 'brands', 'warehouses', 'defaultWarehouse', 'barcode'));
    }

    public function store(Request $request)
    {
        $request->validate($this->rules());

        $type = $request->input('product_type', 'normal');

        $data = $request->except(['image', 'warehouse_id', 'pieces_per_set', 'variants']);
        $data['product_type'] = $type;
        $data['quantity'] = 0; // stock is recorded through the inventory service below
        $data['unit'] = $data['unit'] ?: 'pc';

        $this->applyTypeDefaults($data, $request, $type);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }
        if (empty($data['barcode'])) {
            $data['barcode'] = \App\Services\CodeGenerator::next('products', 'barcode', 'ACP');
        }

        DB::transaction(function () use ($request, $data, $type) {
            $product = Product::create($data);

            $warehouseId = $request->warehouse_id ?: (Warehouse::getShopWarehouse()?->id ?? 1);

            if ($type === 'volume') {
                $this->createVariants($product, $request->input('variants', []), $warehouseId);
                $this->inventory->syncVariantProduct($product);
            } else {
                $initQty = (float) ($request->quantity ?? 0);
                if ($initQty > 0 && $warehouseId) {
                    $wName = Warehouse::find($warehouseId)?->name ?? 'Shop';
                    $this->inventory->change($product, $initQty, [
                        'warehouse_id' => $warehouseId,
                        'type' => 'Initial Stock',
                        'reference_number' => null,
                        'unit' => $product->unit ?: 'pc',
                        'reason' => "Initial Stock recorded in {$wName}",
                    ]);
                }
            }
        });

        return redirect()->route('admin.products.index')->with('success', 'Product created successfully.');
    }

    public function show(Product $product)
    {
        $product->load([
            'category',
            'brand',
            'variants',
            'stockAdjustments' => fn ($q) => $q->with(['warehouse', 'variant'])->latest()->take(30),
        ]);
        return view('products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $categories = Category::all();
        $brands = Brand::all();
        $warehouses = Warehouse::where('status', true)->get();
        $product->load('warehouseStock.warehouse', 'variants');
        return view('products.edit', compact('product', 'categories', 'brands', 'warehouses'));
    }

    public function update(Request $request, Product $product)
    {
        $request->validate($this->rules($product));

        $type = $request->input('product_type', 'normal');
        $data = $request->except('image', 'variants', 'pieces_per_set');
        $data['product_type'] = $type;

        $this->applyTypeDefaults($data, $request, $type);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }

        DB::transaction(function () use ($request, $product, $data, $type) {
            $oldQty = (float) $product->quantity;

            // Stock never goes through a raw column update: it is moved through
            // the inventory service so the ledger stays correct.
            $requestedQty = array_key_exists('quantity', $data) ? (float) $data['quantity'] : null;
            unset($data['quantity']);

            $product->update($data);

            if ($type === 'volume') {
                $this->syncVariants($product, $request->input('variants', []));
                $this->inventory->syncVariantProduct($product);
            } else {
                $newQty = $requestedQty ?? $oldQty;
                if ($newQty != $oldQty) {
                    $shop = Warehouse::getShopWarehouse();
                    $this->inventory->change($product, $newQty - $oldQty, [
                        'warehouse_id' => $shop?->id,
                        'type' => 'Correction',
                        'unit' => $product->unit ?: 'pc',
                        'reason' => 'Stock adjusted from Product Edit (' . ($newQty - $oldQty > 0 ? '+' : '') . ($newQty - $oldQty) . ')',
                    ]);
                }
            }
        });

        return redirect()->route('admin.products.index')->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        if ($this->productIsInUse($product)) {
            return back()->with('error', 'Yeh product delete nahi ho sakta: is ka stock mojood hai ya yeh kisi sale / purchase / return / GRN me use ho chuka hai. Sirf wohi product delete karein jo kabhi use nahi hua.');
        }

        $product->delete();
        return redirect()->route('admin.products.index')->with('success', 'Product deleted successfully.');
    }

    /**
     * Product delete sirf tab allowed hai jab us ka koi transaction record na ho
     * aur stock bhi 0 ho. Warna sale/purchase history cascade delete ho jati hai.
     */
    protected function productIsInUse(Product $product): bool
    {
        if (abs((float) $product->quantity) > 0.00001) {
            return true;
        }

        if ($product->warehouseStock()->where('quantity', '!=', 0)->exists()) {
            return true;
        }

        foreach (['sale_items', 'purchase_items', 'product_returns', 'stock_adjustments', 'goods_receipt_items'] as $table) {
            if (\Illuminate\Support\Facades\Schema::hasTable($table)
                && \Illuminate\Support\Facades\DB::table($table)->where('product_id', $product->id)->exists()) {
                return true;
            }
        }

        return false;
    }

    public function stockHistory(Product $product)
    {
        $adjustments = $product->stockAdjustments()
            ->with(['warehouse', 'variant'])
            ->latest()
            ->take(50)
            ->get();

        $warehouseStock = $product->warehouseStock()->with(['warehouse', 'variant'])->get();

        $historyList = $adjustments->map(fn ($adj) => [
            'date' => $adj->created_at ? $adj->created_at->format('d M Y, h:i A') : '-',
            'type' => $adj->type,
            'variant' => $adj->variant->name ?? null,
            'quantity_change' => (float) $adj->quantity_change,
            'unit' => $adj->unit ?: ($product->unit ?: 'pc'),
            'previous_stock' => $adj->previous_stock !== null ? (float) $adj->previous_stock : null,
            'new_stock' => $adj->new_stock !== null ? (float) $adj->new_stock : null,
            'reference_number' => $adj->reference_number,
            'warehouse' => $adj->warehouse->name ?? 'Main Shop',
            'reason' => $adj->reason ?? '-',
        ])->values();

        return response()->json([
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'barcode' => $product->barcode,
                'product_type' => $product->product_type,
                'type_label' => $product->type_label,
                'category' => $product->category->name ?? 'General',
                'brand' => $product->brand->name ?? '-',
                'quantity' => (float) $product->quantity,
                'stock_display' => $product->stockDisplay(),
                'set_size' => $product->set_size,
                'min_stock_alert' => (float) $product->min_stock_alert,
                'unit' => $product->unit ?? 'pc',
                'purchase_price' => (float) $product->purchase_price,
                'last_purchase_cost' => $product->lastPurchaseCostPerUnit(),
                'selling_price' => (float) $product->selling_price,
                'show_url' => route('admin.products.show', $product),
            ],
            'variants' => $product->variants->map(fn ($v) => [
                'name' => $v->name,
                'sku' => $v->sku,
                'quantity' => (float) $v->quantity,
                'purchase_price' => (float) $v->purchase_price,
                'selling_price' => (float) $v->selling_price,
            ]),
            'warehouse_stock' => $warehouseStock->map(fn ($ws) => [
                'warehouse' => $ws->warehouse->name ?? 'Default',
                'variant' => $ws->variant->name ?? null,
                'quantity' => (float) $ws->quantity,
            ]),
            'adjustments' => $historyList,
        ]);
    }

    protected function rules(?Product $product = null): array
    {
        return [
            'name' => 'required|string|max:255',
            'product_type' => 'required|in:normal,set,volume',
            'barcode' => 'nullable|string|unique:products,barcode' . ($product ? ',' . $product->id : ''),
            'category_id' => 'nullable|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'size' => 'nullable|string|max:50',
            'color' => 'nullable|string|max:50',
            'fabric' => 'nullable|string|max:100',
            'unit' => 'nullable|string|max:20',
            'sub_unit' => 'nullable|string|max:20',
            'conversion_factor' => 'nullable|numeric|min:0.01',
            'pieces_per_set' => 'nullable|numeric|min:0.01',
            'purchase_price' => 'required|numeric|min:0',
            'sub_unit_purchase_price' => 'nullable|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'sub_unit_price' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'quantity' => 'nullable|numeric|min:0',
            'min_stock_alert' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'variants' => 'nullable|array',
            'variants.*.id' => 'nullable|integer',
            'variants.*.name' => 'nullable|string|max:100',
            'variants.*.sku' => 'nullable|string|max:100',
            'variants.*.barcode' => 'nullable|string|max:100',
            'variants.*.purchase_price' => 'nullable|numeric|min:0',
            'variants.*.selling_price' => 'nullable|numeric|min:0',
            'variants.*.quantity' => 'nullable|numeric|min:0',
            'variants.*.min_stock_alert' => 'nullable|numeric|min:0',
        ];
    }

    protected function applyTypeDefaults(array &$data, Request $request, string $type): void
    {
        $data['unit'] = $data['unit'] ?: 'pc';

        if ($type === 'set') {
            $factor = (float) ($request->pieces_per_set ?: ($request->conversion_factor ?: 1));
            $data['conversion_factor'] = $factor > 0 ? $factor : 1;
            $data['sub_unit'] = $request->sub_unit ?: 'Set';
            if (empty($data['sub_unit_price'])) {
                $data['sub_unit_price'] = (float) $data['selling_price'] * $data['conversion_factor'];
            }
            if (empty($data['sub_unit_purchase_price'])) {
                $data['sub_unit_purchase_price'] = (float) $data['purchase_price'] * $data['conversion_factor'];
            }
            return;
        }

        if ($type === 'volume') {
            $data['sub_unit'] = null;
            $data['sub_unit_price'] = null;
            $data['sub_unit_purchase_price'] = null;
            $data['conversion_factor'] = 1;
            return;
        }

        // Normal product: keep the existing optional multi-unit packaging behaviour.
        if (!empty($data['sub_unit'])) {
            $data['conversion_factor'] = !empty($data['conversion_factor']) ? (float) $data['conversion_factor'] : 1.00;
            if (empty($data['sub_unit_price'])) {
                $data['sub_unit_price'] = (float) $data['selling_price'] * $data['conversion_factor'];
            }
            if (empty($data['sub_unit_purchase_price'])) {
                $data['sub_unit_purchase_price'] = (float) $data['purchase_price'] * $data['conversion_factor'];
            }
        } else {
            $data['sub_unit'] = null;
            $data['sub_unit_price'] = null;
            $data['sub_unit_purchase_price'] = null;
            $data['conversion_factor'] = 1.00;
        }
    }

    protected function createVariants(Product $product, array $variants, ?int $warehouseId): void
    {
        foreach ($variants as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $variant = $product->variants()->create([
                'name' => $name,
                'sku' => $row['sku'] ?? null,
                'barcode' => $row['barcode'] ?? null,
                'purchase_price' => (float) ($row['purchase_price'] ?? $product->purchase_price),
                'selling_price' => (float) ($row['selling_price'] ?? $product->selling_price),
                'quantity' => 0,
                'min_stock_alert' => (float) ($row['min_stock_alert'] ?? 0),
                'is_active' => true,
            ]);

            $qty = (float) ($row['quantity'] ?? 0);
            if ($qty > 0) {
                $this->inventory->change($product, $qty, [
                    'warehouse_id' => $warehouseId,
                    'variant_id' => $variant->id,
                    'type' => 'Initial Stock',
                    'unit' => $product->unit ?: 'pc',
                    'reason' => "Initial stock for {$name}",
                ]);
            }
        }
    }

    protected function syncVariants(Product $product, array $variants): void
    {
        $warehouseId = Warehouse::getShopWarehouse()?->id;
        $keptIds = [];

        foreach ($variants as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $variant = !empty($row['id'])
                ? $product->variants()->find((int) $row['id'])
                : null;

            if (!$variant) {
                $variant = $product->variants()->create([
                    'name' => $name,
                    'quantity' => 0,
                    'is_active' => true,
                ]);
            }

            $variant->fill([
                'name' => $name,
                'sku' => $row['sku'] ?? null,
                'barcode' => $row['barcode'] ?? null,
                'purchase_price' => (float) ($row['purchase_price'] ?? $variant->purchase_price),
                'selling_price' => (float) ($row['selling_price'] ?? $variant->selling_price),
                'min_stock_alert' => (float) ($row['min_stock_alert'] ?? $variant->min_stock_alert),
            ])->save();

            $keptIds[] = $variant->id;

            // Optional stock correction while editing (only when a value was entered).
            if (isset($row['quantity']) && $row['quantity'] !== '' && $row['quantity'] !== null) {
                $target = (float) $row['quantity'];
                if (abs($target - (float) $variant->quantity) > 0.00001) {
                    $this->inventory->setTo($product, $target, [
                        'warehouse_id' => $warehouseId,
                        'variant_id' => $variant->id,
                        'type' => 'Correction',
                        'unit' => $product->unit ?: 'pc',
                        'reason' => "Stock corrected for {$name} from Product Edit",
                    ]);
                }
            }
        }

        $removed = $product->variants()->whereNotIn('id', $keptIds)->get();
        foreach ($removed as $variant) {
            // Keep historical ledger rows but detach the variant so history survives.
            StockAdjustment::where('variant_id', $variant->id)->update(['variant_id' => null]);
            $variant->delete();
        }
    }
}
