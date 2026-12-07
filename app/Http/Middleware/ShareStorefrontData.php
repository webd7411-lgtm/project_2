<?php

namespace App\Http\Middleware;

use App\Services\CartService;
use App\Services\StorefrontService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ShareStorefrontData
{
    public function handle(Request $request, Closure $next): Response
    {
        $store = app(StorefrontService::class);
        $cart = app(CartService::class);

        View::share('store', $store);
        View::share('siteName', $store->siteName());
        View::share('siteTagline', $store->tagline());
        View::share('navCategories', $store->navCategories());
        View::share('cartSummary', $cart->summary());

        return $next($request);
    }
}
