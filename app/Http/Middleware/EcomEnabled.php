<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EcomEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!config('ecom.enabled', true)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'The storefront is currently disabled.'], 404);
            }

            if (Auth::check() && str_starts_with($request->path(), 'admin/ecommerce')) {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->to('/software');
        }

        return $next($request);
    }
}
