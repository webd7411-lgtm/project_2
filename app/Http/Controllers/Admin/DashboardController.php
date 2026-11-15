<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Product;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Purchase;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\ProductReturn;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:dashboard.view')->only(['index']);
    }
    public function index(Request $request)
    {
        $today = Carbon::today();
        $startOfMonth = Carbon::now()->startOfMonth();
        $startOfWeek = Carbon::now()->startOfWeek();

        // -------------------------------------------------------------
        // 1. RECOVERIES & DUES
        // -------------------------------------------------------------
        // Customer Dues (Market Receivables)
        $totalCustomerDues = Customer::where('balance', '>', 0)->sum('balance');
        $customersWithDuesCount = Customer::where('balance', '>', 0)->count();

        // Customer Recoveries (Payments collected)
        $todayRecoveries = Payment::where('paymentable_type', Customer::class)
            ->whereDate('payment_date', $today)
            ->sum('amount');

        $monthlyRecoveries = Payment::where('paymentable_type', Customer::class)
            ->whereBetween('payment_date', [$startOfMonth, Carbon::now()])
            ->sum('amount');

        $totalRecoveries = Payment::where('paymentable_type', Customer::class)->sum('amount');

        // Supplier Payables (What we owe suppliers)
        $totalSupplierDues = Supplier::where('balance', '>', 0)->sum('balance');
        $suppliersWithDuesCount = Supplier::where('balance', '>', 0)->count();

        // Supplier Payments Made
        $todaySupplierPaid = Payment::where('paymentable_type', Supplier::class)
            ->whereDate('payment_date', $today)
            ->sum('amount');

        $monthlySupplierPaid = Payment::where('paymentable_type', Supplier::class)
            ->whereBetween('payment_date', [$startOfMonth, Carbon::now()])
            ->sum('amount');

        $totalSupplierPaid = Payment::where('paymentable_type', Supplier::class)->sum('amount');

        // Unpaid Invoices Due / Purchase Bills Due
        $unpaidSalesDue = Sale::where('is_held', false)
            ->where('is_cancelled', false)
            ->where('payment_status', '!=', 'Paid')
            ->sum(DB::raw('total - paid_amount'));

        $unpaidPurchasesDue = Purchase::where('is_cancelled', false)
            ->where('payment_status', '!=', 'Paid')
            ->sum(DB::raw('total_cost - paid_amount'));

        // -------------------------------------------------------------
        // 2. SALES & CASH INFLOW
        // -------------------------------------------------------------
        $todaySales = Sale::where('is_held', false)->where('is_cancelled', false)->whereDate('sale_date', $today)->sum('total');
        $todaySalesCount = Sale::where('is_held', false)->where('is_cancelled', false)->whereDate('sale_date', $today)->count();
        $todaySalesPaid = Sale::where('is_held', false)->where('is_cancelled', false)->whereDate('sale_date', $today)->sum('paid_amount');
        $yesterdaySales = Sale::where('is_held', false)->where('is_cancelled', false)->whereDate('sale_date', Carbon::yesterday())->sum('total');

        $weeklySales = Sale::where('is_held', false)->where('is_cancelled', false)->whereBetween('sale_date', [$startOfWeek, Carbon::now()])->sum('total');
        $monthlySales = Sale::where('is_held', false)->where('is_cancelled', false)->whereBetween('sale_date', [$startOfMonth, Carbon::now()])->sum('total');
        $monthlySalesCount = Sale::where('is_held', false)->where('is_cancelled', false)->whereBetween('sale_date', [$startOfMonth, Carbon::now()])->count();

        $totalRevenue = Sale::where('is_held', false)->where('is_cancelled', false)->sum('total');
        $totalSalesCount = Sale::where('is_held', false)->where('is_cancelled', false)->count();

        // Net Cash Inflow Today: Cash from counter sales + Customer recovery payments
        $todayTotalCashIn = $todaySalesPaid + $todayRecoveries;

        // Sales status counts
        $paidSalesCount = Sale::where('is_held', false)->where('is_cancelled', false)->where('payment_status', 'Paid')->count();
        $partialSalesCount = Sale::where('is_held', false)->where('is_cancelled', false)->where('payment_status', 'Partial')->count();
        $dueSalesCount = Sale::where('is_held', false)->where('is_cancelled', false)->where('payment_status', 'Due')->count();

        // -------------------------------------------------------------
        // 3. PURCHASES & INVENTORY
        // -------------------------------------------------------------
        $todayPurchases = Purchase::where('is_cancelled', false)->whereDate('purchase_date', $today)->sum('total_cost');
        $monthlyPurchases = Purchase::where('is_cancelled', false)->whereBetween('purchase_date', [$startOfMonth, Carbon::now()])->sum('total_cost');
        $totalPurchases = Purchase::where('is_cancelled', false)->sum('total_cost');

        $totalProducts = Product::count();
        $totalStockQty = Product::sum('quantity');
        $inventoryCostValue = (float) (Product::select(DB::raw('SUM(quantity * purchase_price) as val'))->value('val') ?? 0);
        $inventoryRetailValue = (float) (Product::select(DB::raw('SUM(quantity * selling_price) as val'))->value('val') ?? 0);
        $inventoryPotentialProfit = max(0, $inventoryRetailValue - $inventoryCostValue);

        $lowStockProducts = Product::where('quantity', '>', 0)
            ->where('quantity', '<=', DB::raw('min_stock_alert'))
            ->count();
        $outOfStockProducts = Product::where('quantity', '<=', 0)->count();

        // -------------------------------------------------------------
        // 4. EXPENSES & PROFIT
        // -------------------------------------------------------------
        $todayExpenses = Expense::whereDate('expense_date', $today)->sum('amount');
        $monthlyExpenses = Expense::whereBetween('expense_date', [$startOfMonth, Carbon::now()])->sum('amount');
        $totalExpenses = Expense::sum('amount');

        // Net Cash Outflow & Daily Flow
        $todayTotalCashOut = $todayExpenses + $todaySupplierPaid;
        $todayNetCashFlow = $todayTotalCashIn - $todayTotalCashOut;

        // Monthly Gross & Net Profit estimation
        $monthlyGrossProfit = (float) (DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->whereBetween('sales.sale_date', [$startOfMonth, Carbon::now()])
            ->where('sales.is_held', false)
            ->where('sales.is_cancelled', false)
            ->select(DB::raw('SUM(sale_items.total - (sale_items.quantity * products.purchase_price)) as profit'))
            ->value('profit') ?? 0);

        $monthlyNetProfit = $monthlyGrossProfit - $monthlyExpenses;

        // Returns
        $totalSalesReturns = ProductReturn::where('type', 'Sale')->sum('refund_amount');
        $totalPurchaseReturns = ProductReturn::where('type', 'Purchase')->sum('refund_amount');

        // -------------------------------------------------------------
        // 5. CHART DATA (Last 14 Days Trends)
        // -------------------------------------------------------------
        $chartDates = [];
        $chartSales = [];
        $chartPurchases = [];
        $chartRecoveries = [];

        for ($i = 13; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $dateString = $date->format('Y-m-d');
            $dateLabel = $date->format('d M');

            $chartDates[] = $dateLabel;

            $daySale = Sale::where('is_held', false)->whereDate('sale_date', $dateString)->sum('total');
            $chartSales[] = (float) $daySale;

            $dayPurchase = Purchase::whereDate('purchase_date', $dateString)->sum('total_cost');
            $chartPurchases[] = (float) $dayPurchase;

            $dayRecovery = Payment::where('paymentable_type', Customer::class)->whereDate('payment_date', $dateString)->sum('amount');
            $chartRecoveries[] = (float) $dayRecovery;
        }

        // Payment method breakdown for Sales
        $rawPaymentMethods = Sale::where('is_held', false)
            ->select('payment_method', DB::raw('SUM(total) as total'))
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method')
            ->toArray();

        $paymentMethods = [
            'Cash' => (float) ($rawPaymentMethods['Cash'] ?? 0),
            'Card' => (float) ($rawPaymentMethods['Card'] ?? 0),
            'Bank' => (float) ($rawPaymentMethods['Bank'] ?? 0),
            'Mixed' => (float) ($rawPaymentMethods['Mixed'] ?? 0),
        ];

        // Expense by Category
        $expenseCategories = Expense::select('category', DB::raw('SUM(amount) as total'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->take(5)
            ->pluck('total', 'category')
            ->toArray();

        // -------------------------------------------------------------
        // 6. ACTIONABLE LISTS & TABLES
        // -------------------------------------------------------------
        // Top Customers with Highest Dues
        $topDueCustomers = Customer::where('balance', '>', 0)
            ->withCount('sales')
            ->with(['payments' => fn($q) => $q->latest()->take(1)])
            ->orderByDesc('balance')
            ->take(8)
            ->get();

        // Recent Customer Recoveries
        $recentRecoveries = Payment::where('paymentable_type', Customer::class)
            ->with('paymentable')
            ->latest('payment_date')
            ->latest('id')
            ->take(8)
            ->get();

        // Top Selling Products (Fast Moving Items)
        $topSellingProducts = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('sales.is_held', false)
            ->groupBy('sale_items.product_id', 'products.name', 'categories.name', 'products.quantity', 'products.selling_price')
            ->orderByDesc('total_sold')
            ->limit(6)
            ->select(
                'products.name',
                'categories.name as category_name',
                'products.quantity as stock',
                'products.selling_price',
                DB::raw('SUM(sale_items.quantity) as total_sold'),
                DB::raw('SUM(sale_items.total) as total_revenue')
            )
            ->get();

        // Critical Stock Items (Out of stock + Low stock)
        $alertProducts = Product::with(['category', 'brand'])
            ->where('quantity', '<=', DB::raw('min_stock_alert'))
            ->orderBy('quantity', 'asc')
            ->take(8)
            ->get();

        // Recent Sales
        $recentSales = Sale::with('customer')->where('is_held', false)->latest()->take(8)->get();

        // Recent Purchases
        $recentPurchases = Purchase::with('supplier')->latest()->take(6)->get();

        // Recent Expenses
        $recentExpenses = Expense::latest('expense_date')->take(6)->get();

        // General Counts
        $totalCustomers = Customer::count();
        $totalSuppliers = Supplier::count();
        $totalCategories = Category::count();
        $totalBrands = Brand::count();
        $totalWarehouses = Warehouse::count();

        // All customers list with dues for quick recovery modal select
        $allDueCustomers = Customer::where('balance', '>', 0)->orderBy('name')->get(['id', 'name', 'phone', 'balance']);

        return view('dashboard.index', compact(
            'totalCustomerDues', 'customersWithDuesCount', 'totalSupplierDues', 'suppliersWithDuesCount',
            'todayRecoveries', 'monthlyRecoveries', 'totalRecoveries',
            'todaySupplierPaid', 'monthlySupplierPaid', 'totalSupplierPaid',
            'unpaidSalesDue', 'unpaidPurchasesDue',
            'todaySales', 'todaySalesCount', 'todaySalesPaid', 'yesterdaySales',
            'weeklySales', 'monthlySales', 'monthlySalesCount', 'totalRevenue', 'totalSalesCount',
            'todayTotalCashIn', 'todayTotalCashOut', 'todayNetCashFlow',
            'paidSalesCount', 'partialSalesCount', 'dueSalesCount',
            'todayPurchases', 'monthlyPurchases', 'totalPurchases',
            'totalProducts', 'totalStockQty', 'inventoryCostValue', 'inventoryRetailValue', 'inventoryPotentialProfit',
            'lowStockProducts', 'outOfStockProducts',
            'todayExpenses', 'monthlyExpenses', 'totalExpenses',
            'monthlyGrossProfit', 'monthlyNetProfit',
            'totalSalesReturns', 'totalPurchaseReturns',
            'chartDates', 'chartSales', 'chartPurchases', 'chartRecoveries',
            'paymentMethods', 'expenseCategories',
            'topDueCustomers', 'recentRecoveries', 'topSellingProducts', 'alertProducts',
            'recentSales', 'recentPurchases', 'recentExpenses',
            'totalCustomers', 'totalSuppliers', 'totalCategories', 'totalBrands', 'totalWarehouses',
            'allDueCustomers'
        ));
    }
}
