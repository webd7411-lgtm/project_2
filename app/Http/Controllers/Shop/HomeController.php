<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\EcomBanner;
use App\Models\EcomGallery;
use App\Models\EcomProduct;
use App\Models\EcomSection;
use App\Models\EcomTestimonial;
use App\Services\StorefrontService;

class HomeController extends Controller
{
    public function __construct(protected StorefrontService $store)
    {
    }

    public function index()
    {
        $sections = EcomSection::where('is_active', true)->orderBy('sort_order')->get()->keyBy('key');
        $limit = function (string $key, int $default) use ($sections) {
            $section = $sections->get($key);

            return (int) ($section->limit_count ?? $default);
        };

        $base = EcomProduct::query()
            ->published()
            ->with(['product.category', 'product.brand', 'product.variants']);

        $newArrivals = (clone $base)->where('is_new_arrival', true)->latest()->take($limit('new_arrivals', 8))->get();
        if ($newArrivals->isEmpty()) {
            $newArrivals = (clone $base)->latest()->take($limit('new_arrivals', 8))->get();
        }

        $featured = (clone $base)->where('is_featured', true)->ordered()->take($limit('featured_collections', 4))->get();
        if ($featured->isEmpty()) {
            $featured = (clone $base)->ordered()->take($limit('featured_collections', 4))->get();
        }

        $bestSellers = (clone $base)->where('is_best_seller', true)->ordered()->take($limit('best_sellers', 8))->get();
        if ($bestSellers->isEmpty()) {
            $bestSellers = (clone $base)->latest()->take($limit('best_sellers', 8))->get();
        }

        $trending = (clone $base)->where('is_trending', true)->ordered()->take($limit('trending', 8))->get();
        if ($trending->isEmpty()) {
            $trending = (clone $base)->latest()->take($limit('trending', 8))->get();
        }

        $volumeProducts = (clone $base)
            ->whereHas('product', fn ($q) => $q->where('product_type', 'volume'))
            ->latest()
            ->take($limit('volume_collections', 8))
            ->get();

        $setProducts = (clone $base)
            ->whereHas('product', fn ($q) => $q->where('product_type', 'set'))
            ->latest()
            ->take($limit('set_collections', 8))
            ->get();

        $heroBanners = EcomBanner::active()->where('type', 'hero')->where('position', 'home')->take(5)->get();
        $promoBanners = EcomBanner::active()->where('type', 'promo')->take($limit('promo', 2))->get();
        $editorialBanners = EcomBanner::active()->where('type', 'editorial')->take(3)->get();

        $testimonials = EcomTestimonial::where('is_active', true)->orderBy('sort_order')->take($limit('testimonials', 6))->get();
        $gallery = EcomGallery::where('is_active', true)->orderBy('sort_order')->take($limit('gallery', 6))->get();

        $categories = $this->store->navCategories();

        return view('shop.home', compact(
            'sections', 'newArrivals', 'featured', 'bestSellers', 'trending',
            'volumeProducts', 'setProducts', 'heroBanners', 'promoBanners',
            'editorialBanners', 'testimonials', 'gallery', 'categories'
        ));
    }

    public function about()
    {
        return view('shop.pages.about', [
            'title' => 'Our Story',
        ]);
    }

    public function contact()
    {
        return view('shop.pages.contact', [
            'title' => 'Contact',
        ]);
    }

    public function contactSend(\Illuminate\Http\Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:180',
            'message' => 'required|string|max:2000',
        ]);

        try {
            \Illuminate\Support\Facades\Mail::raw(
                "Contact form message\n\nFrom: {$data['name']} <{$data['email']}>\n\n{$data['message']}",
                fn ($m) => $m->to($this->store->get('ecom_contact_email', $this->store->get('shop_email')))
                    ->subject('Website contact message')
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::info('Contact mail skipped: ' . $e->getMessage());
        }

        return back()->with('success', 'Thank you — your message has been received.');
    }
}
