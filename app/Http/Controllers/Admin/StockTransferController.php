<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use App\Models\Product;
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
            ->with(['product', 'warehouse'])
            ->latest()
            ->paginate(50);
        $warehouses = Warehouse::where('status', true)->get();
        $products = Product::where('quantity', '>', 0)->orderBy('name')->get();
        return view('admin.stock-transfers.index', compact('transfers', 'warehouses', 'products'));
    }

    public function create()
    {
        $warehouses = Warehouse::where('status', true)->get();
        $products = Product::orderBy('name')->get();
        return view('admin.stock-transfers.create', compact('warehouses', 'products'));
    }

    public function store(Request $request)
    {
        // Ek transfer me ek se zyada products (har product ki apni quantity ke saath) bheje ja sakte hain.
        $validated = $request->validate([
            'from_warehouse'   => 'required|exists:warehouses,id',
            'to_warehouse'     => 'required|exists:warehouses,id|different:from_warehouse',
            'product_id'       => 'required|array|min:1',
            'product_id.*'     => 'required|exists:products,id',
            'quantity'         => 'required|array|min:1',
            'quantity.*'       => 'required|numeric|min:0.01',
        ]);

        // Agar kisi product ko do dafa select kiya gaya ho to uski quantity combine kar dete hain.
        $items = [];
        foreach ($validated['product_id'] as $i => $productId) {
            if (!isset($validated['quantity'][$i])) {
                throw ValidationException::withMessages([
                    'quantity' => 'Har selected product ke liye transfer quantity enter karein.',
                ]);
            }
            $productId = (int) $productId;
            $items[$productId] = ($items[$productId] ?? 0) + (float) $validated['quantity'][$i];
        }

        try {
            DB::transaction(function () use ($items, $validated) {
                $from = Warehouse::findOrFail($validated['from_warehouse']);
                $to = Warehouse::findOrFail($validated['to_warehouse']);

                foreach ($items as $productId => $quantity) {
                    $fromStock = WarehouseStock::where('warehouse_id', $from->id)
                        ->where('product_id', $productId)
                        ->first();

                    $productName = $fromStock && $fromStock->product ? $fromStock->product->name : 'selected product';
                    if (!$fromStock || (float) $fromStock->quantity < $quantity) {
                        throw new \Exception("Insufficient stock in source warehouse for {$productName}.");
                    }

                    // Deduct from source
                    $fromStock->decrement('quantity', $quantity);

                    // Add to destination
                    WarehouseStock::updateOrCreate(
                        ['warehouse_id' => $to->id, 'product_id' => $productId],
                        ['quantity' => DB::raw('quantity + ' . (float) $quantity)]
                    );

                    // Har product ke liye out/in entries create karein
                    StockAdjustment::create([
                        'product_id' => $productId,
                        'warehouse_id' => $from->id,
                        'type' => 'Transfer',
                        'quantity_change' => -$quantity,
                        'reason' => "Transferred to {$to->name}",
                    ]);

                    StockAdjustment::create([
                        'product_id' => $productId,
                        'warehouse_id' => $to->id,
                        'type' => 'Transfer',
                        'quantity_change' => $quantity,
                        'reason' => "Received from {$from->name}",
                    ]);
                }
            });
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.stock-transfers.index')
            ->with('success', count($items) . ' product(s) transferred successfully.');
    }
}
