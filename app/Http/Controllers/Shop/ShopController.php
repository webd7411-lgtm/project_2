<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\EcomCategory;
use App\Models\EcomProduct;
use App\Models\ProductVariant;
use App\Services\StorefrontService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShopController extends Controller
{
    public function __construct(protected StorefrontService $store)
    {
    }

    public function index(Request $request)
    {
        return $this->listing($request, null, null);
    }

    public function category(Request $request, string $slug)
    {
        $ecomCategory = EcomCategory::where('slug', $slug)->where('is_visible', true)->firstOrFail();

        return $this->listing($request, (int) $ecomCategory->category_id, $ecomCategory);
    }

    public function collection(Request $request, string $type)
    {
        return $this->listing($request, null, null, $type);
    }

    public function search(Request $request)
    {
        return $this->listing($request, null, null, 'search');
    }

    protected function listing(Request $request, ?int $categoryId = null, ?EcomCategory $activeCategory = null, ?string $collection = null)
    {
        $query = EcomProduct::query()
            ->published()
            ->join('products', 'products.id', '=', 'ecom_products.product_id')
            ->leftJoin('brands', 'brands.id', '=', 'products.brand_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->select('ecom_products.*')
            ->with(['product.category', 'product.brand', 'product.variants']);

        if ($categoryId) {
            $query->where('products.category_id', $categoryId);
        }

        $type = $request->string('type')->toString();
        if ($type === 'set' || $type === 'volume' || $type === 'normal') {
            $query->where('products.product_type', $type);
        }

        if ($request->filled('brand')) {
            $query->where('products.brand_id', (int) $request->input('brand'));
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($q) use ($term) {
                $like = '%' . $term . '%';
                $q->where('products.name', 'like', $like)
                    ->orWhere('products.description', 'like', $like)
                    ->orWhere('products.barcode', 'like', $like)
                    ->orWhere('brands.name', 'like', $like)
                    ->orWhere('categories.name', 'like', $like)
                    ->orWhereHas('product.variants', fn ($v) => $v->where('name', 'like', $like)->orWhere('sku', 'like', $like));
            });
        }

        if ($request->filled('min_price')) {
            $query->whereRaw('COALESCE(ecom_products.sale_price, ecom_products.website_price, products.selling_price) >= ?', [(float) $request->input('min_price')]);
        }
        if ($request->filled('max_price')) {
            $query->whereRaw('COALESCE(ecom_products.sale_price, ecom_products.website_price, products.selling_price) <= ?', [(float) $request->input('max_price')]);
        }

        if ($request->input('availability') === 'in_stock') {
            $query->where(function ($q) {
                $q->where('products.quantity', '>', 0)
                    ->orWhereHas('product.variants', fn ($v) => $v->where('quantity', '>', 0)->where('is_active', true));
            });
        } elseif ($request->input('availability') === 'out_of_stock') {
            $query->where('products.quantity', '<=', 0)
                ->whereDoesntHave('product.variants', fn ($v) => $v->where('quantity', '>', 0)->where('is_active', true));
        }

        if ($request->filled('volume')) {
            $volume = trim((string) $request->input('volume'));
            $query->whereHas('product.variants', fn ($v) => $v->where('name', 'like', '%' . $volume . '%'));
        }

        switch ($collection) {
            case 'new':
                $query->where('ecom_products.is_new_arrival', true);
                break;
            case 'featured':
                $query->where('ecom_products.is_featured', true);
                break;
            case 'best':
                $query->where('ecom_products.is_best_seller', true);
                break;
            case 'trending':
                $query->where('ecom_products.is_trending', true);
                break;
            case 'volume':
                $query->where('products.product_type', 'volume');
                break;
            case 'set':
                $query->where('products.product_type', 'set');
                break;
            case 'sale':
                $query->where(function ($q) {
                    $q->whereNotNull('ecom_products.sale_price')
                        ->orWhere('products.discount', '>', 0);
                });
                break;
        }

        $sort = $request->input('sort', 'newest');
        match ($sort) {
            'price_asc' => $query->orderByRaw('COALESCE(ecom_products.sale_price, ecom_products.website_price, products.selling_price) ASC'),
            'price_desc' => $query->orderByRaw('COALESCE(ecom_products.sale_price, ecom_products.website_price, products.selling_price) DESC'),
            'best_selling' => $query->orderByRaw('(SELECT COALESCE(SUM(sale_items.quantity), 0) FROM sale_items WHERE sale_items.product_id = products.id) DESC'),
            'name' => $query->orderBy('products.name'),
            default => $query->orderByDesc('ecom_products.created_at')->orderByDesc('ecom_products.id'),
        };

        $products = $query->paginate(12)->withQueryString();

        $brandIds = EcomProduct::published()->join('products', 'products.id', '=', 'ecom_products.product_id')
            ->whereNotNull('products.brand_id')->distinct()->pluck('products.brand_id');
        $brands = Brand::whereIn('id', $brandIds)->orderBy('name')->get();

        $volumes = ProductVariant::where('is_active', true)
            ->whereHas('product.ecomProduct', fn ($q) => $q->where('is_published', true))
            ->distinct()->orderBy('name')->pluck('name');

        $priceRange = DB::table('products')
            ->join('ecom_products', 'ecom_products.product_id', '=', 'products.id')
            ->where('ecom_products.is_published', true)
            ->selectRaw('MIN(COALESCE(ecom_products.sale_price, ecom_products.website_price, products.selling_price)) as min_price, MAX(COALESCE(ecom_products.sale_price, ecom_products.website_price, products.selling_price)) as max_price')
            ->first();

        $title = $activeCategory?->category?->name
            ?? match ($collection) {
                'new' => 'New Arrivals',
                'featured' => 'Featured',
                'best' => 'Best Sellers',
                'trending' => 'Trending',
                'volume' => 'Volume Collections',
                'set' => 'The Set Edit',
                'sale' => 'Sale',
                'search' => 'Search Results',
                default => 'The Collection',
            };

        return view('shop.listing', compact(
            'products', 'brands', 'volumes', 'priceRange', 'title', 'activeCategory', 'collection'
        ) + ['categories' => $this->store->navCategories()]);
    }

    public function product(string $slug)
    {
        $ecom = EcomProduct::published()
            ->with(['product.category', 'product.brand', 'product.variants', 'product.warehouseStock'])
            ->where('slug', $slug)
            ->firstOrFail();

        $product = $ecom->product;

        $related = EcomProduct::published()
            ->with(['product.category', 'product.brand', 'product.variants'])
            ->where('id', '!=', $ecom->id)
            ->when($product->category_id, fn ($q) => $q->whereHas('product', fn ($p) => $p->where('category_id', $product->category_id)))
            ->latest()
            ->take(4)
            ->get();

        if ($related->count() < 4) {
            $fill = EcomProduct::published()
                ->with(['product.category', 'product.brand', 'product.variants'])
                ->where('id', '!=', $ecom->id)
                ->whereNotIn('id', $related->pluck('id'))
                ->latest()->take(4 - $related->count())->get();
            $related = $related->merge($fill);
        }

        $recent = session()->get('ecom_recently_viewed', []);
        $recent = array_values(array_diff($recent, [$ecom->id]));
        array_unshift($recent, $ecom->id);
        session()->put('ecom_recently_viewed', array_slice($recent, 0, 8));

        $recentlyViewed = EcomProduct::published()
            ->with(['product.category', 'product.brand', 'product.variants'])
            ->whereIn('id', array_slice($recent, 1))
            ->get();

        $reviews = \App\Models\EcomReview::where('product_id', $product->id)
            ->where('is_approved', true)->latest()->take(12)->get();

        $rating = $reviews->count() ? round($reviews->avg('rating'), 1) : null;

        return view('shop.product', compact('ecom', 'product', 'related', 'recentlyViewed', 'reviews', 'rating'));
    }
}
