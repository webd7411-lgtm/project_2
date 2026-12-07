<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EcomAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::guard('ecom')->check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Please sign in to continue.'], 401);
            }

            return redirect()->guest(route('shop.account.login'));
        }

        return $next($request);
    }
}
