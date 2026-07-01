<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Purchase;
use App\Models\Expense;
use App\Models\Product;
use App\Models\ProductReturn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function sales(Request $request)
    {
        $query = Sale::with('customer');
        if ($request->filled('from')) $query->whereDate('sale_date', '>=', $request->from);
        if ($request->filled('to')) $query->whereDate('sale_date', '<=', $request->to);

        $sales = $query->latest()->get();
        $totalSales = $sales->sum('total');
        $totalPaid = $sales->sum('paid_amount');
        $totalDue = $totalSales - $totalPaid;
        $totalDiscount = $sales->sum('discount');

        return view('reports.sales', compact('sales', 'totalSales', 'totalPaid', 'totalDue', 'totalDiscount'));
    }

    public function profit(Request $request)
    {
        $query = SaleItem::select('sale_items.*')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id');

        if ($request->filled('from')) $query->whereDate('sales.sale_date', '>=', $request->from);
        if ($request->filled('to')) $query->whereDate('sales.sale_date', '<=', $request->to);

        $items = $query->get();
        $totalRevenue = 0;
        $totalCost = 0;
        $totalProfit = 0;

        foreach ($items as $item) {
            $revenue = $item->total;
            $cost = $item->quantity * ($item->product->purchase_price ?? 0);
            $totalRevenue += $revenue;
            $totalCost += $cost;
            $totalProfit += ($revenue - $cost);
        }

        $totalExpenses = Expense::when($request->filled('from'), fn($q) => $q->whereDate('expense_date', '>=', $request->from))
            ->when($request->filled('to'), fn($q) => $q->whereDate('expense_date', '<=', $request->to))
            ->sum('amount');

        $netProfit = $totalProfit - $totalExpenses;

        return view('reports.profit', compact('totalRevenue', 'totalCost', 'totalProfit', 'totalExpenses', 'netProfit'));
    }

    public function stock()
    {
        $products = Product::with(['category', 'brand'])->get();
        $totalProducts = $products->count();
        $totalStock = $products->sum('quantity');
        $totalValue = $products->sum(fn($p) => $p->quantity * $p->purchase_price);
        $lowStockItems = $products->filter(fn($p) => $p->quantity <= $p->min_stock_alert);

        return view('reports.stock', compact('products', 'totalProducts', 'totalStock', 'totalValue', 'lowStockItems'));
    }

    public function expenses(Request $request)
    {
        $query = Expense::query();
        if ($request->filled('from')) $query->whereDate('expense_date', '>=', $request->from);
        if ($request->filled('to')) $query->whereDate('expense_date', '<=', $request->to);
        if ($request->filled('category')) $query->where('category', $request->category);

        $expenses = $query->latest()->get();
        $totalExpenses = $expenses->sum('amount');
        $categoryTotals = $expenses->groupBy('category')->map(fn($items) => $items->sum('amount'));
        $categories = Expense::distinct('category')->pluck('category');

        return view('reports.expenses', compact('expenses', 'totalExpenses', 'categoryTotals', 'categories'));
    }
}
