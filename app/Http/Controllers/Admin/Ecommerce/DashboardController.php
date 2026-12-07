<?php

namespace App\Http\Controllers\Admin\Ecommerce;

use App\Http\Controllers\Controller;
use App\Models\EcomOrder;
use App\Models\EcomProduct;
use App\Models\EcomReview;
use App\Models\EcomSubscriber;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:sales.view');
    }

    public function index()
    {
        $stats = [
            'published' => EcomProduct::where('is_published', true)->count(),
            'unpublished' => EcomProduct::where('is_published', false)->count(),
            'pending_orders' => EcomOrder::where('status', 'pending')->count(),
            'total_orders' => EcomOrder::count(),
            'revenue' => EcomOrder::whereNotIn('status', ['cancelled', 'returned'])->sum('total'),
            'reviews_pending' => EcomReview::where('is_approved', false)->count(),
            'subscribers' => EcomSubscriber::count(),
        ];

        $recentOrders = EcomOrder::with('items')->latest()->take(8)->get();

        $topProducts = EcomProduct::published()
            ->with('product')
            ->addSelect(['sold_count' => DB::table('sale_items')
                ->selectRaw('COALESCE(SUM(sale_items.quantity),0)')
                ->whereColumn('sale_items.product_id', 'ecom_products.product_id')])
            ->orderByDesc('sold_count')
            ->take(5)
            ->get();

        $lowStock = Product::where('quantity', '<=', 5)->orderBy('quantity')->take(6)->get();

        return view('admin.ecommerce.dashboard', compact('stats', 'recentOrders', 'topProducts', 'lowStock'));
    }
}
