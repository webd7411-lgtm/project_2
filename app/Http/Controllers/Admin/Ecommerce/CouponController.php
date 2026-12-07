<?php

namespace App\Http\Controllers\Admin\Ecommerce;

use App\Http\Controllers\Controller;
use App\Models\EcomCoupon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:sales.view')->only(['index']);
        $this->middleware('permission:sales.edit')->only(['store', 'update', 'destroy', 'toggle']);
    }

    public function index()
    {
        $coupons = EcomCoupon::latest()->paginate(20);

        return view('admin.ecommerce.coupons', compact('coupons'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['code'] = strtoupper($data['code']);
        EcomCoupon::create($data + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Coupon created.');
    }

    public function update(Request $request, EcomCoupon $coupon)
    {
        $data = $this->validated($request, $coupon);
        $data['code'] = strtoupper($data['code']);
        $coupon->update($data + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Coupon updated.');
    }

    public function toggle(EcomCoupon $coupon)
    {
        $coupon->update(['is_active' => !$coupon->is_active]);

        return back()->with('success', 'Coupon status updated.');
    }

    public function destroy(EcomCoupon $coupon)
    {
        $coupon->delete();

        return back()->with('success', 'Coupon deleted.');
    }

    protected function validated(Request $request, ?EcomCoupon $coupon = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:60', Rule::unique('ecom_coupons', 'code')->ignore($coupon?->id)],
            'name' => 'nullable|string|max:120',
            'type' => 'required|in:percent,fixed',
            'value' => 'required|numeric|min:0',
            'min_order' => 'nullable|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'usage_limit' => 'nullable|integer|min:1',
        ]);
    }
}
