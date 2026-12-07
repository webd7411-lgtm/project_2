<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\EcomOrder;
use App\Services\CartService;
use App\Services\EcomOrderService;
use App\Services\StorefrontService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckoutController extends Controller
{
    public function __construct(
        protected CartService $cart,
        protected StorefrontService $store,
        protected EcomOrderService $orders
    ) {
    }

    public function index()
    {
        if ($this->cart->isEmpty()) {
            return redirect()->route('shop.cart')->with('error', 'Your bag is empty.');
        }

        $summary = $this->cart->summary();
        $customer = Auth::guard('ecom')->user();
        $defaultAddress = $customer?->defaultAddress;
        $paymentMethods = $this->store->paymentMethods();
        $cities = $this->store->cities();

        return view('shop.checkout', compact('summary', 'customer', 'defaultAddress', 'paymentMethods', 'cities'));
    }

    public function store(Request $request)
    {
        if ($this->cart->isEmpty()) {
            return redirect()->route('shop.cart')->with('error', 'Your bag is empty.');
        }

        $methods = array_keys($this->store->paymentMethods());
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:30',
            'email' => 'nullable|email|max:180',
            'city' => 'required|string|max:80',
            'address' => 'required|string|max:1000',
            'notes' => 'nullable|string|max:1000',
            'payment_method' => 'required|string|in:' . implode(',', $methods),
        ]);

        $summary = $this->cart->summary($data['city']);
        if (empty($summary['items'])) {
            return redirect()->route('shop.cart')->with('error', 'Your bag is empty.');
        }

        $customer = Auth::guard('ecom')->user();

        try {
            $order = $this->orders->place($data, $summary['items'], $summary, $customer);
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('error', 'We could not place your order. Please try again.');
        }

        $this->cart->clear();
        session()->put('ecom_last_order', $order->order_number);
        $this->orders->notify($order);

        return redirect()->route('shop.order.confirmation', $order->order_number)
            ->with('success', 'Your order has been placed.');
    }

    public function confirmation(string $number)
    {
        $order = EcomOrder::with('items')->where('order_number', $number)->firstOrFail();

        $allowed = session('ecom_last_order') === $order->order_number;
        $account = Auth::guard('ecom')->user();
        if (!$allowed && $account && (int) $order->ecom_customer_id === (int) $account->id) {
            $allowed = true;
        }

        abort_unless($allowed, 403);

        return view('shop.confirmation', compact('order'));
    }

    public function trackForm()
    {
        $order = null;
        if ($number = session('ecom_tracked_order')) {
            $order = EcomOrder::with('items')->where('order_number', $number)->first();
        }

        return view('shop.track', compact('order'));
    }

    public function track(Request $request)
    {
        $data = $request->validate([
            'order_number' => 'required|string|max:60',
            'phone' => 'required|string|max:30',
        ]);

        $order = EcomOrder::with('items')
            ->where('order_number', trim($data['order_number']))
            ->where('phone', trim($data['phone']))
            ->first();

        if (!$order) {
            return back()->withInput()->with('error', 'No order found for those details. Please check and try again.');
        }

        session()->put('ecom_tracked_order', $order->order_number);

        return view('shop.track', compact('order'));
    }
}
