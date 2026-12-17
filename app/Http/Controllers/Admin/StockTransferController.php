<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\WarehouseStock;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockTransferController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:stock_transfers.view')->only(['index']);
        $this->middleware('permission:stock_transfers.create')->only(['create', 'store']);
    }
    public function index()
    {
        $transfers = StockAdjustment::where('type', 'Transfer')
            ->with(['product', 'variant', 'warehouse'])
            ->latest()
            ->paginate(50);
        $warehouses = Warehouse::where('status', true)->get();
        $products = Product::with('variants')->where('quantity', '>', 0)->orderBy('name')->get();
        return view('admin.stock-transfers.index', compact('transfers', 'warehouses', 'products'));
    }

    public function create()
    {
        $warehouses = Warehouse::where('status', true)->get();
        $products = Product::with('variants')->orderBy('name')->get();
        return view('admin.stock-transfers.create', compact('warehouses', 'products'));
    }

    public function store(Request $request)
    {
        // Ek transfer me ek se zyada products (aur unke variants) bheje ja sakte hain.
        $validated = $request->validate([
            'from_warehouse'   => 'required|exists:warehouses,id',
            'to_warehouse'     => 'required|exists:warehouses,id|different:from_warehouse',
            'product_id'       => 'required|array|min:1',
            'product_id.*'     => 'required|exists:products,id',
            'variant_id'       => 'nullable|array',
            'variant_id.*'     => 'nullable|exists:product_variants,id',
            'quantity'         => 'required|array|min:1',
            'quantity.*'       => 'required|numeric|min:0.01',
        ]);

        // Duplicate (product_id, variant_id) rows ki quantity combine kar dete hain.
        $items = [];
        foreach ($validated['product_id'] as $i => $productId) {
            if (!isset($validated['quantity'][$i])) {
                throw ValidationException::withMessages([
                    'quantity' => 'Har selected product ke liye transfer quantity enter karein.',
                ]);
            }
            $productId = (int) $productId;
            $rawVariantId = $validated['variant_id'][$i] ?? null;
            $variantId = ($rawVariantId !== null && $rawVariantId !== '') ? (int) $rawVariantId : null;
            $key = $productId . ':' . ($variantId ?? 0);

            if (!isset($items[$key])) {
                $items[$key] = [
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                    'quantity'   => 0.0,
                ];
            }
            $items[$key]['quantity'] += (float) $validated['quantity'][$i];
        }

        try {
            DB::transaction(function () use ($items, $validated) {
                $from = Warehouse::findOrFail($validated['from_warehouse']);
                $to = Warehouse::findOrFail($validated['to_warehouse']);

                foreach ($items as $item) {
                    $productId = $item['product_id'];
                    $variantId = $item['variant_id'];
                    $quantity = (float) $item['quantity'];

                    $product = Product::with('variants')->findOrFail($productId);
                    $variant = null;

                    if ($product->has_variants || $product->variants->isNotEmpty()) {
                        if (!$variantId) {
                            throw new \Exception("Product '{$product->name}' aik volume/variant product hai — please iska variant select karein.");
                        }
                        $variant = ProductVariant::where('id', $variantId)
                            ->where('product_id', $productId)
                            ->first();
                        if (!$variant) {
                            throw new \Exception("Selected variant product '{$product->name}' se match nahi karta.");
                        }
                    } elseif ($variantId) {
                        $variant = ProductVariant::where('id', $variantId)
                            ->where('product_id', $productId)
                            ->first();
                        if (!$variant) {
                            throw new \Exception("Selected variant product '{$product->name}' se match nahi karta.");
                        }
                    }

                    $stockVariantId = $variant ? $variant->id : 0;
                    $label = $product->name . ($variant ? " ({$variant->name})" : '');

                    $fromStock = WarehouseStock::where('warehouse_id', $from->id)
                        ->where('product_id', $productId)
                        ->where('variant_id', $stockVariantId)
                        ->lockForUpdate()
                        ->first();

                    if (!$fromStock || (float) $fromStock->quantity < $quantity) {
                        $avail = $fromStock ? (float) $fromStock->quantity : 0;
                        throw new \Exception("Insufficient stock in {$from->name} for {$label}. Available: {$avail}, required: {$quantity}.");
                    }

                    $prevFrom = (float) $fromStock->quantity;
                    // Deduct from source (exact variant row)
                    $fromStock->decrement('quantity', $quantity);

                    // Add to destination (exact variant row)
                    $toStock = WarehouseStock::firstOrCreate(
                        [
                            'warehouse_id' => $to->id,
                            'product_id'   => $productId,
                            'variant_id'   => $stockVariantId,
                        ],
                        ['quantity' => 0]
                    );
                    $prevTo = (float) $toStock->quantity;
                    $toStock->increment('quantity', $quantity);

                    // Har product/variant ke liye out/in entries create karein
                    StockAdjustment::create([
                        'product_id'      => $productId,
                        'variant_id'      => $variant ? $variant->id : null,
                        'warehouse_id'    => $from->id,
                        'type'            => 'Transfer',
                        'quantity_change' => -$quantity,
                        'unit'            => $product->unit ?? 'pc',
                        'previous_stock'  => $prevFrom,
                        'new_stock'       => $prevFrom - $quantity,
                        'reason'          => "Transferred to {$to->name}",
                    ]);

                    StockAdjustment::create([
                        'product_id'      => $productId,
                        'variant_id'      => $variant ? $variant->id : null,
                        'warehouse_id'    => $to->id,
                        'type'            => 'Transfer',
                        'quantity_change' => $quantity,
                        'unit'            => $product->unit ?? 'pc',
                        'previous_stock'  => $prevTo,
                        'new_stock'       => $prevTo + $quantity,
                        'reason'          => "Received from {$from->name}",
                    ]);
                }
            });
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.stock-transfers.index')
            ->with('success', count($items) . ' item(s) transferred successfully.');
    }
}
