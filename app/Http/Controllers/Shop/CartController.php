<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(protected CartService $cart)
    {
    }

    public function index()
    {
        return view('shop.cart', [
            'summary' => $this->cart->summary(),
        ]);
    }

    public function summary()
    {
        return $this->json($this->cart->summary());
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'variant_id' => 'nullable|integer|exists:product_variants,id',
            'mode' => 'nullable|in:normal,set,piece,volume',
            'quantity' => 'required|numeric|min:0.01|max:999',
        ]);

        try {
            $summary = $this->cart->add(
                (int) $data['product_id'],
                !empty($data['variant_id']) ? (int) $data['variant_id'] : null,
                $data['mode'] ?? 'normal',
                (float) $data['quantity']
            );
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return $this->json($summary, 'Added to your bag.');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'key' => 'required|string',
            'quantity' => 'required|numeric|min:0|max:999',
        ]);

        $summary = $this->cart->update($data['key'], (float) $data['quantity']);

        return $this->json($summary, 'Bag updated.');
    }

    public function remove(Request $request)
    {
        $data = $request->validate(['key' => 'required|string']);
        $summary = $this->cart->remove($data['key']);

        return $this->json($summary, 'Item removed.');
    }

    public function clear()
    {
        $this->cart->clear();

        return $this->json($this->cart->summary(), 'Bag cleared.');
    }

    public function applyCoupon(Request $request)
    {
        $data = $request->validate(['code' => 'required|string|max:60']);

        try {
            $summary = $this->cart->applyCoupon($data['code']);
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return $this->json($summary, 'Coupon applied.');
    }

    public function removeCoupon()
    {
        return $this->json($this->cart->removeCoupon(), 'Coupon removed.');
    }

    protected function json(array $summary, ?string $message = null)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'summary' => [
                'count' => $summary['count'],
                'count_label' => $summary['count_label'],
                'subtotal' => $summary['subtotal'],
                'subtotal_label' => $summary['subtotal_label'],
                'discount' => $summary['discount'],
                'discount_label' => $summary['discount_label'],
                'shipping' => $summary['shipping'],
                'shipping_label' => $summary['shipping_label'],
                'total' => $summary['total'],
                'total_label' => $summary['total_label'],
                'coupon' => $summary['coupon'],
            ],
            'drawer_html' => view('shop.partials.cart-drawer-body', ['summary' => $summary])->render(),
        ]);
    }
}
