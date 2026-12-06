<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockAdjustment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PurchaseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Purchase::with('supplier')->orderByDesc('purchase_date');
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }
        return response()->json($query->paginate(20));
    }

    public function show(Purchase $purchase): JsonResponse
    {
        return response()->json($purchase->load(['supplier', 'items.product']));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'supplier_id'    => 'required|exists:suppliers,id',
            'purchase_date'  => 'required|date',
            'paid_amount'    => 'nullable|numeric|min:0',
            'items'          => 'required|array|min:1',
            'items.*.product_id'  => 'required|exists:products,id',
            'items.*.quantity'    => 'required|integer|min:1',
            'items.*.cost_price'  => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($data, &$purchase) {
            $totalCost = collect($data['items'])->sum(fn($i) => $i['quantity'] * $i['cost_price']);
            $paidAmount = $data['paid_amount'] ?? 0;
            $status = $paidAmount >= $totalCost ? 'Paid' : ($paidAmount > 0 ? 'Partial' : 'Due');

            $purchase = Purchase::create([
                'purchase_number' => \App\Services\CodeGenerator::next('purchases', 'purchase_number', 'PUR'),
                'supplier_id'     => $data['supplier_id'],
                'purchase_date'   => $data['purchase_date'],
                'total_cost'      => $totalCost,
                'paid_amount'     => $paidAmount,
                'payment_status'  => $status,
            ]);

            foreach ($data['items'] as $item) {
                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id'  => $item['product_id'],
                    'quantity'    => $item['quantity'],
                    'cost_price'  => $item['cost_price'],
                ]);
                // Increase stock
                Product::find($item['product_id'])->increment('quantity', $item['quantity']);
                StockAdjustment::create([
                    'product_id'      => $item['product_id'],
                    'type'            => 'Purchase',
                    'quantity_change' => $item['quantity'],
                    'reason'          => "Purchase {$purchase->purchase_number}",
                ]);
            }

            // Update supplier balance if not fully paid
            $due = $totalCost - $paidAmount;
            if ($due > 0) {
                $purchase->supplier->increment('balance', $due);
            }
        });

        AuditLog::record('Purchase Created', "Purchase#: {$purchase->purchase_number}");
        return response()->json($purchase->load(['supplier', 'items.product']), 201);
    }

    public function destroy(Purchase $purchase): JsonResponse
    {
        // Reverse stock changes
        DB::transaction(function () use ($purchase) {
            foreach ($purchase->items as $item) {
                Product::find($item->product_id)->decrement('quantity', $item->quantity);
                StockAdjustment::create([
                    'product_id'      => $item->product_id,
                    'type'            => 'Purchase Return',
                    'quantity_change' => -$item->quantity,
                    'reason'          => "Purchase {$purchase->purchase_number} deleted",
                ]);
            }
            $purchase->delete();
        });
        AuditLog::record('Purchase Deleted', "ID: {$purchase->id}");
        return response()->json(['message' => 'Deleted']);
    }
}
