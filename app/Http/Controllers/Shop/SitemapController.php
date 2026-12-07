<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\EcomCategory;
use App\Models\EcomProduct;

class SitemapController extends Controller
{
    public function index()
    {
        $products = EcomProduct::published()->latest('updated_at')->get(['slug', 'updated_at']);
        $categories = EcomCategory::where('is_visible', true)->get(['slug', 'updated_at']);

        return response()
            ->view('shop.sitemap', compact('products', 'categories'))
            ->header('Content-Type', 'application/xml');
    }

    public function robots()
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /software',
            'Disallow: /cart',
            'Disallow: /checkout',
            'Disallow: /account',
            '',
            'Sitemap: ' . url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain']);
    }
}
