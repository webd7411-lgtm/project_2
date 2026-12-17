<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Customer;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $today      = Carbon::today();
        $monthStart = Carbon::now()->startOfMonth();

        // Today's Sales
        $todaySales = Sale::whereDate('sale_date', $today)
            ->where('is_held', false)
            ->sum('total');

        // Today's Paid
        $todayPaid = Sale::whereDate('sale_date', $today)
            ->where('is_held', false)
            ->sum('paid_amount');

        // Monthly Sales
        $monthlySales = Sale::whereBetween('sale_date', [$monthStart, $today])
            ->where('is_held', false)
            ->sum('total');

        // Total Products
        $totalProducts = Product::count();

        // Low Stock Items
        $lowStock = Product::whereColumn('quantity', '<=', 'min_stock_alert')->count();

        // Total Customers
        $totalCustomers = Customer::count();

        // Today's Profit (Revenue - Cost Of Goods Sold)
        $todayRows = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->whereDate('sales.sale_date', $today)
            ->where('sales.is_held', false)
            ->select('sale_items.total', 'sale_items.quantity', 'sale_items.variant_id', 'sale_items.product_id')
            ->get();

        $todayRevenue = 0.0;
        $todayCogs = 0.0;
        foreach ($todayRows as $row) {
            $todayRevenue += (float) $row->total;
            $unitCost = Product::lastPurchaseCostFor((int) $row->product_id, $row->variant_id ? (int) $row->variant_id : null);
            $todayCogs += ((float) $row->quantity) * $unitCost;
        }

        $todayProfit = $todayRevenue - $todayCogs;

        // Recent Sales (last 10)
        $recentSales = Sale::with('customer')
            ->where('is_held', false)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get(['id', 'invoice_number', 'customer_id', 'total', 'payment_status', 'sale_date']);

        // Best Selling Products (top 5 by qty sold this month)
        $bestSelling = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->whereBetween('sales.sale_date', [$monthStart, $today])
            ->where('sales.is_held', false)
            ->groupBy('sale_items.product_id', 'products.name')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->select('products.name', DB::raw('SUM(sale_items.quantity) as total_qty'), DB::raw('SUM(sale_items.total) as total_revenue'))
            ->get();

        // Daily Sales for last 7 days (chart)
        $dailySales = Sale::where('is_held', false)
            ->whereBetween('sale_date', [Carbon::now()->subDays(6), $today])
            ->groupBy('sale_date')
            ->orderBy('sale_date')
            ->select('sale_date', DB::raw('SUM(total) as total'))
            ->get();

        // Monthly Sales for last 12 months (chart)
        $monthlySalesChart = Sale::where('is_held', false)
            ->where('sale_date', '>=', Carbon::now()->subMonths(11)->startOfMonth())
            ->groupBy(DB::raw('DATE_FORMAT(sale_date, "%Y-%m")'))
            ->orderBy(DB::raw('DATE_FORMAT(sale_date, "%Y-%m")'))
            ->select(DB::raw('DATE_FORMAT(sale_date, "%Y-%m") as month'), DB::raw('SUM(total) as total'))
            ->get();

        return response()->json([
            'today_sales'         => $todaySales,
            'today_paid'          => $todayPaid,
            'monthly_sales'       => $monthlySales,
            'total_products'      => $totalProducts,
            'low_stock'           => $lowStock,
            'total_customers'     => $totalCustomers,
            'today_profit'        => $todayProfit,
            'recent_sales'        => $recentSales,
            'best_selling'        => $bestSelling,
            'daily_sales_chart'   => $dailySales,
            'monthly_sales_chart' => $monthlySalesChart,
        ]);
    }
}
