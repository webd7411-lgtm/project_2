<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\EcomSubscriber;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:180']);

        EcomSubscriber::firstOrCreate(['email' => strtolower($data['email'])]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Welcome to the inner circle.']);
        }

        return back()->with('success', 'Welcome to the inner circle.');
    }
}
