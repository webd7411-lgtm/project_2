<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use App\Models\Product;
use App\Models\WarehouseStock;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
        $request->validate([
            'from_warehouse' => 'required|exists:warehouses,id',
            'to_warehouse' => 'required|exists:warehouses,id|different:from_warehouse',
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|numeric|min:0.01',
        ]);

        DB::transaction(function () use ($request) {
            $fromStock = WarehouseStock::where('warehouse_id', $request->from_warehouse)
                ->where('product_id', $request->product_id)
                ->first();

            if (!$fromStock || $fromStock->quantity < $request->quantity) {
                throw new \Exception('Insufficient stock in source warehouse.');
            }

            // Deduct from source
            $fromStock->decrement('quantity', $request->quantity);

            // Add to destination
            WarehouseStock::updateOrCreate(
                ['warehouse_id' => $request->to_warehouse, 'product_id' => $request->product_id],
                ['quantity' => DB::raw('quantity + ' . $request->quantity)]
            );

            $from = Warehouse::find($request->from_warehouse);
            $to = Warehouse::find($request->to_warehouse);

            StockAdjustment::create([
                'product_id' => $request->product_id,
                'warehouse_id' => $request->from_warehouse,
                'type' => 'Transfer',
                'quantity_change' => -$request->quantity,
                'reason' => "Transferred to {$to->name}",
            ]);

            StockAdjustment::create([
                'product_id' => $request->product_id,
                'warehouse_id' => $request->to_warehouse,
                'type' => 'Transfer',
                'quantity_change' => $request->quantity,
                'reason' => "Received from {$from->name}",
            ]);
        });

        return redirect()->route('admin.stock-transfers.index')->with('success', 'Stock transferred successfully.');
    }
}
