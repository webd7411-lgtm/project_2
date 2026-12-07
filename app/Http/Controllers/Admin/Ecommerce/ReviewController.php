<?php

namespace App\Http\Controllers\Admin\Ecommerce;

use App\Http\Controllers\Controller;
use App\Models\EcomReview;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:products.view')->only(['index']);
        $this->middleware('permission:products.edit')->only(['approve', 'destroy']);
    }

    public function index(Request $request)
    {
        $query = EcomReview::with('product')->latest();
        if ($request->input('status') === 'pending') {
            $query->where('is_approved', false);
        } elseif ($request->input('status') === 'approved') {
            $query->where('is_approved', true);
        }
        $reviews = $query->paginate(20)->withQueryString();
        $pending = EcomReview::where('is_approved', false)->count();

        return view('admin.ecommerce.reviews', compact('reviews', 'pending'));
    }

    public function approve(EcomReview $review)
    {
        $review->update(['is_approved' => !$review->is_approved]);

        return back()->with('success', 'Review status updated.');
    }

    public function destroy(EcomReview $review)
    {
        $review->delete();

        return back()->with('success', 'Review deleted.');
    }
}
