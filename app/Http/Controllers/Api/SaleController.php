<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockAdjustment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SaleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Sale::with('customer')->where('is_held', false);
        if ($request->filled('from'))    $query->whereDate('sale_date', '>=', $request->from);
        if ($request->filled('to'))      $query->whereDate('sale_date', '<=', $request->to);
        if ($request->filled('status'))  $query->where('payment_status', $request->status);
        if ($request->filled('customer_id')) $query->where('customer_id', $request->customer_id);
        return response()->json($query->orderByDesc('sale_date')->paginate(20));
    }

    public function show(Sale $sale): JsonResponse
    {
        return response()->json($sale->load(['customer', 'items.product']));
    }

    public function heldSales(): JsonResponse
    {
        return response()->json(Sale::where('is_held', true)->with('customer')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer_id'    => 'nullable|exists:customers,id',
            'sale_date'      => 'required|date',
            'discount'       => 'nullable|numeric|min:0',
            'tax'            => 'nullable|numeric|min:0',
            'paid_amount'    => 'required|numeric|min:0',
            'payment_method' => 'required|in:Cash,Card,Bank,Mixed',
            'is_held'        => 'nullable|boolean',
            'hold_reference' => 'nullable|string',
            'items'          => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.price'      => 'required|numeric|min:0',
            'items.*.discount'   => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($data, &$sale) {
            $subtotal = collect($data['items'])->sum(fn($i) => ($i['price'] - ($i['discount'] ?? 0)) * $i['quantity']);
            $discount  = $data['discount'] ?? 0;
            $tax       = $data['tax'] ?? 0;
            $total     = $subtotal - $discount + $tax;
            $paid      = $data['paid_amount'];
            $status    = $paid >= $total ? 'Paid' : ($paid > 0 ? 'Partial' : 'Due');

            $sale = Sale::create([
                'invoice_number' => \App\Services\CodeGenerator::next('sales', 'invoice_number', 'INV'),
                'customer_id'    => $data['customer_id'] ?? null,
                'sale_date'      => $data['sale_date'],
                'subtotal'       => $subtotal,
                'discount'       => $discount,
                'tax'            => $tax,
                'total'          => $total,
                'paid_amount'    => $paid,
                'payment_method' => $data['payment_method'],
                'payment_status' => $status,
                'is_held'        => $data['is_held'] ?? false,
                'hold_reference' => $data['hold_reference'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                SaleItem::create([
                    'sale_id'    => $sale->id,
                    'product_id' => $item['product_id'],
                    'quantity'   => $item['quantity'],
                    'price'      => $item['price'],
                    'discount'   => $item['discount'] ?? 0,
                    'total'      => ($item['price'] - ($item['discount'] ?? 0)) * $item['quantity'],
                ]);

                if (!($data['is_held'] ?? false)) {
                    // Deduct stock for confirmed sales only
                    Product::find($item['product_id'])->decrement('quantity', $item['quantity']);
                    StockAdjustment::create([
                        'product_id'      => $item['product_id'],
                        'type'            => 'Sale',
                        'quantity_change' => -$item['quantity'],
                        'reason'          => "Sale {$sale->invoice_number}",
                    ]);
                }
            }

            // Update customer balance if due
            if ($data['customer_id'] && $status !== 'Paid' && !($data['is_held'] ?? false)) {
                $due = $total - $paid;
                Customer::find($data['customer_id'])->increment('balance', $due);
            }
        });

        AuditLog::record('Sale Created', "Invoice: {$sale->invoice_number}");
        return response()->json($sale->load(['customer', 'items.product']), 201);
    }

    public function destroy(Sale $sale): JsonResponse
    {
        DB::transaction(function () use ($sale) {
            if (!$sale->is_held) {
                foreach ($sale->items as $item) {
                    Product::find($item->product_id)->increment('quantity', $item->quantity);
                }
            }
            $sale->delete();
        });
        AuditLog::record('Sale Deleted', "ID: {$sale->id}");
        return response()->json(['message' => 'Deleted']);
    }
}
