<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Product;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\Sale;
use App\Models\Expense;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $data = [
            'totalCategories' => Category::count(),
            'totalBrands' => Brand::count(),
            'totalProducts' => Product::count(),
            'totalCustomers' => Customer::count(),
            'totalSuppliers' => Supplier::count(),
            'totalSales' => Sale::count(),
            'todaySales' => Sale::whereDate('sale_date', today())->sum('total'),
            'monthlySales' => Sale::whereMonth('sale_date', now()->month)->whereYear('sale_date', now()->year)->sum('total'),
            'totalRevenue' => Sale::sum('total'),
            'totalPurchases' => Purchase::sum('total_cost'),
            'totalExpenses' => Expense::sum('amount'),
            'lowStockProducts' => Product::where('quantity', '<=', DB::raw('min_stock_alert'))->count(),
            'lowStockItems' => Product::where('quantity', '<=', DB::raw('min_stock_alert'))->take(5)->get(),
            'recentSales' => Sale::with('customer')->latest()->take(5)->get(),
            'recentPurchases' => Purchase::with('supplier')->latest()->take(5)->get(),
        ];
        return view('dashboard.index', $data);
    }
}
