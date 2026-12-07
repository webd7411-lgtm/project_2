<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\EcomProduct;
use App\Models\EcomReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    public function store(Request $request, string $slug)
    {
        $ecom = EcomProduct::published()->where('slug', $slug)->firstOrFail();
        $customer = Auth::guard('ecom')->user();

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'nullable|email|max:180',
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'nullable|string|max:160',
            'comment' => 'required|string|min:5|max:2000',
        ]);

        EcomReview::create([
            'product_id' => $ecom->product_id,
            'ecom_customer_id' => $customer?->id,
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'rating' => (int) $data['rating'],
            'title' => $data['title'] ?? null,
            'comment' => $data['comment'],
            'is_approved' => false,
        ]);

        return back()->with('success', 'Thank you — your review will appear after approval.');
    }
}
