<?php

namespace App\Http\Controllers\Admin\Ecommerce;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\EcomCategory;
use App\Models\EcomProduct;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CatalogController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:products.view')->only(['products', 'categories']);
        $this->middleware('permission:products.edit')->only(['updateProduct', 'togglePublish', 'bulk', 'sync', 'updateCategory']);
    }

    public function products(Request $request)
    {
        $this->syncMissing();

        $query = Product::query()->with(['category', 'brand', 'ecomProduct', 'variants']);

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('barcode', 'like', "%{$term}%");
            });
        }

        $status = $request->input('status');
        if ($status === 'published') {
            $query->whereHas('ecomProduct', fn ($q) => $q->where('is_published', true));
        } elseif ($status === 'unpublished') {
            $query->where(function ($q) {
                $q->whereDoesntHave('ecomProduct')
                    ->orWhereHas('ecomProduct', fn ($e) => $e->where('is_published', false));
            });
        } elseif ($status === 'featured') {
            $query->whereHas('ecomProduct', fn ($q) => $q->where('is_featured', true));
        }

        if ($request->filled('type')) {
            $query->where('product_type', $request->input('type'));
        }

        $products = $query->latest()->paginate(20)->withQueryString();

        $stats = [
            'total' => Product::count(),
            'published' => EcomProduct::where('is_published', true)->count(),
            'featured' => EcomProduct::where('is_featured', true)->count(),
            'unpublished' => Product::whereDoesntHave('ecomProduct')->count() + EcomProduct::where('is_published', false)->count(),
        ];

        return view('admin.ecommerce.products', compact('products', 'stats'));
    }

    public function updateProduct(Request $request, Product $product)
    {
        $ecom = EcomProduct::firstOrCreate(
            ['product_id' => $product->id],
            ['slug' => EcomProduct::uniqueSlug($product->name), 'is_published' => false]
        );

        $data = $request->validate([
            'slug' => 'nullable|string|max:180|alpha_dash|unique:ecom_products,slug,' . $ecom->id,
            'website_price' => 'nullable|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0',
            'website_description' => 'nullable|string',
            'seo_title' => 'nullable|string|max:200',
            'seo_description' => 'nullable|string|max:300',
            'sort_order' => 'nullable|integer|min:0',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'remove_images.*' => 'nullable|string',
        ]);

        $images = $ecom->images ?: [];

        if ($request->filled('remove_images')) {
            $remove = (array) $request->input('remove_images');
            $images = array_values(array_filter($images, fn ($img) => !in_array($img, $remove, true)));
        }

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $images[] = $file->store('ecommerce/products', 'public');
            }
        }

        $slug = $request->filled('slug') ? Str::slug($request->input('slug')) : $ecom->slug;

        $ecom->fill([
            'slug' => $slug ?: EcomProduct::uniqueSlug($product->name),
            'website_price' => $request->input('website_price') !== null && $request->input('website_price') !== '' ? $request->input('website_price') : null,
            'sale_price' => $request->input('sale_price') !== null && $request->input('sale_price') !== '' ? $request->input('sale_price') : null,
            'website_description' => $request->input('website_description'),
            'seo_title' => $request->input('seo_title'),
            'seo_description' => $request->input('seo_description'),
            'images' => $images,
            'is_published' => $request->boolean('is_published'),
            'is_featured' => $request->boolean('is_featured'),
            'is_new_arrival' => $request->boolean('is_new_arrival'),
            'is_best_seller' => $request->boolean('is_best_seller'),
            'is_trending' => $request->boolean('is_trending'),
            'allow_piece_sale' => $request->boolean('allow_piece_sale'),
            'sort_order' => (int) ($request->input('sort_order') ?? 0),
        ])->save();

        return back()->with('success', '“' . $product->name . '” updated for the website.');
    }

    public function togglePublish(Product $product)
    {
        $ecom = EcomProduct::syncFromProduct($product);
        $ecom->update(['is_published' => !$ecom->is_published]);

        return back()->with('success', $ecom->is_published ? 'Product published to the website.' : 'Product unpublished from the website.');
    }

    public function bulk(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:products,id',
            'action' => 'required|in:publish,unpublish,feature,unfeature,new,best,trending',
        ]);

        foreach (Product::whereIn('id', $data['ids'])->get() as $product) {
            $ecom = EcomProduct::syncFromProduct($product);
            switch ($data['action']) {
                case 'publish': $ecom->update(['is_published' => true]); break;
                case 'unpublish': $ecom->update(['is_published' => false]); break;
                case 'feature': $ecom->update(['is_featured' => true]); break;
                case 'unfeature': $ecom->update(['is_featured' => false]); break;
                case 'new': $ecom->update(['is_new_arrival' => true]); break;
                case 'best': $ecom->update(['is_best_seller' => true]); break;
                case 'trending': $ecom->update(['is_trending' => true]); break;
            }
        }

        return back()->with('success', count($data['ids']) . ' product(s) updated.');
    }

    public function sync()
    {
        $created = 0;
        foreach (Product::all() as $product) {
            if (!EcomProduct::where('product_id', $product->id)->exists()) {
                EcomProduct::syncFromProduct($product);
                $created++;
            }
        }

        return back()->with('success', "Catalogue synced. {$created} new product(s) added to the website.");
    }

    public function categories()
    {
        $categories = Category::with('ecomCategory')->withCount('products')->orderBy('name')->get();

        foreach ($categories as $category) {
            if (!$category->ecomCategory) {
                EcomCategory::syncFromCategory($category);
            }
        }

        $categories->load('ecomCategory');

        return view('admin.ecommerce.categories', compact('categories'));
    }

    public function updateCategory(Request $request, Category $category)
    {
        $ecom = EcomCategory::firstOrCreate(
            ['category_id' => $category->id],
            ['slug' => EcomCategory::uniqueSlug($category->name)]
        );

        $data = $request->validate([
            'slug' => 'nullable|string|max:180|alpha_dash|unique:ecom_categories,slug,' . $ecom->id,
            'description' => 'nullable|string',
            'sort_order' => 'nullable|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
        ]);

        if ($request->hasFile('image')) {
            if ($ecom->image && Storage::disk('public')->exists($ecom->image)) {
                Storage::disk('public')->delete($ecom->image);
            }
            $data['image'] = $request->file('image')->store('ecommerce/categories', 'public');
        }

        $ecom->update([
            'slug' => $request->filled('slug') ? Str::slug($request->input('slug')) : $ecom->slug,
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'image' => $data['image'] ?? $ecom->image,
            'is_visible' => $request->boolean('is_visible'),
        ]);

        return back()->with('success', 'Category updated for the website.');
    }

    protected function syncMissing(): void
    {
        $missing = Product::whereDoesntHave('ecomProduct')->pluck('id');
        foreach ($missing as $id) {
            $product = Product::find($id);
            if ($product) {
                EcomProduct::syncFromProduct($product);
            }
        }
    }
}
