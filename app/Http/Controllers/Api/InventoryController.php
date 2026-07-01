<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\StockAdjustment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function stock(Request $request): JsonResponse
    {
        $query = Product::with(['category', 'brand']);
        if ($request->filled('low_stock')) {
            $query->whereColumn('quantity', '<=', 'min_stock_alert');
        }
        return response()->json($query->orderBy('name')->paginate(30));
    }

    public function adjust(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id'      => 'required|exists:products,id',
            'type'            => 'required|in:Adjustment,Damaged',
            'quantity_change' => 'required|integer',
            'reason'          => 'nullable|string',
        ]);

        $product = Product::findOrFail($data['product_id']);
        $newQty  = $product->quantity + $data['quantity_change'];

        if ($newQty < 0) {
            return response()->json(['message' => 'Stock cannot go below zero'], 422);
        }

        $product->update(['quantity' => $newQty]);
        StockAdjustment::create($data);

        AuditLog::record('Stock Adjusted', "Product: {$product->name}, Change: {$data['quantity_change']}");
        return response()->json(['message' => 'Stock adjusted', 'new_quantity' => $newQty]);
    }

    public function history(Request $request): JsonResponse
    {
        $query = StockAdjustment::with('product')->orderByDesc('created_at');
        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        return response()->json($query->paginate(30));
    }
}
