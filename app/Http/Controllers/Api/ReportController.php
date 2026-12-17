<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function sales(Request $request): JsonResponse
    {
        $from   = $request->input('from', Carbon::today()->toDateString());
        $to     = $request->input('to', Carbon::today()->toDateString());
        $period = $request->input('period', 'daily');

        $groupFormat = match ($period) {
            'weekly'  => '%Y-%u',
            'monthly' => '%Y-%m',
            'yearly'  => '%Y',
            default   => '%Y-%m-%d',
        };

        $data = Sale::where('is_held', false)
            ->whereBetween('sale_date', [$from, $to])
            ->groupBy(DB::raw("DATE_FORMAT(sale_date, '{$groupFormat}')"))
            ->orderBy(DB::raw("DATE_FORMAT(sale_date, '{$groupFormat}')"))
            ->select(
                DB::raw("DATE_FORMAT(sale_date, '{$groupFormat}') as period"),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(total) as total'),
                DB::raw('SUM(paid_amount) as paid'),
            )
            ->get();

        return response()->json($data);
    }

    public function profit(Request $request): JsonResponse
    {
        $from = $request->input('from', Carbon::today()->startOfMonth()->toDateString());
        $to   = $request->input('to', Carbon::today()->toDateString());

        $saleRows = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.is_held', false)
            ->whereBetween('sales.sale_date', [$from, $to])
            ->select('sale_items.total', 'sale_items.quantity', 'sale_items.variant_id', 'sale_items.product_id')
            ->get();

        $revenue = 0.0;
        $cogs = 0.0;
        foreach ($saleRows as $row) {
            $revenue += (float) $row->total;
            $unitCost = Product::lastPurchaseCostFor((int) $row->product_id, $row->variant_id ? (int) $row->variant_id : null);
            $cogs += ((float) $row->quantity) * $unitCost;
        }

        $expenses    = Expense::whereBetween('expense_date', [$from, $to])->sum('amount');
        $grossProfit = $revenue - $cogs;
        $netProfit   = $grossProfit - $expenses;

        return response()->json([
            'from' => $from, 'to' => $to,
            'revenue' => $revenue,
            'cogs' => $cogs,
            'gross_profit' => $grossProfit,
            'expenses' => $expenses,
            'net_profit' => $netProfit,
        ]);
    }

    public function stock(): JsonResponse
    {
        $products = Product::with(['category', 'brand'])
            ->select('id', 'name', 'barcode', 'category_id', 'brand_id', 'quantity', 'min_stock_alert', 'purchase_price', 'selling_price')
            ->orderBy('name')->get();
        return response()->json([
            'products'          => $products,
            'total_stock_value' => $products->sum(fn($p) => (float)$p->quantity * $p->lastPurchaseCostPerUnit()),
        ]);
    }

    public function expenses(Request $request): JsonResponse
    {
        $from = $request->input('from', Carbon::today()->startOfMonth()->toDateString());
        $to   = $request->input('to', Carbon::today()->toDateString());
        $expenses = Expense::whereBetween('expense_date', [$from, $to])->orderByDesc('expense_date')->get();
        $byCategory = Expense::whereBetween('expense_date', [$from, $to])
            ->groupBy('category')
            ->select('category', DB::raw('SUM(amount) as total'))
            ->orderByDesc('total')->get();
        return response()->json(['expenses' => $expenses, 'by_category' => $byCategory, 'total' => $expenses->sum('amount')]);
    }
}
