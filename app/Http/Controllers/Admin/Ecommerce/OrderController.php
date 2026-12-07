<?php

namespace App\Http\Controllers\Admin\Ecommerce;

use App\Http\Controllers\Controller;
use App\Models\EcomOrder;
use App\Services\EcomOrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(protected EcomOrderService $orders)
    {
        $this->middleware('permission:sales.view')->only(['index', 'show', 'invoice']);
        $this->middleware('permission:sales.edit')->only(['updateStatus', 'confirm', 'markPaid', 'cancel']);
    }

    public function index(Request $request)
    {
        $query = EcomOrder::with('items')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->input('payment_status'));
        }
        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($q) use ($term) {
                $q->where('order_number', 'like', "%{$term}%")
                    ->orWhere('customer_name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");
            });
        }

        $orders = $query->paginate(20)->withQueryString();
        $counts = EcomOrder::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.ecommerce.orders.index', compact('orders', 'counts'));
    }

    public function show(EcomOrder $order)
    {
        $order->load(['items.product', 'items.variant', 'sale', 'customer', 'account']);

        return view('admin.ecommerce.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, EcomOrder $order)
    {
        $data = $request->validate([
            'status' => 'required|in:' . implode(',', array_keys(EcomOrder::STATUSES)),
            'reason' => 'nullable|string|max:500',
        ]);

        try {
            $this->orders->updateStatus($order, $data['status'], $data['reason'] ?? null);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if (in_array($data['status'], ['confirmed', 'shipped', 'cancelled', 'returned'], true)) {
            $this->orders->notify($order->fresh(), $data['status']);
        }

        return back()->with('success', 'Order status updated to ' . (EcomOrder::STATUSES[$data['status']] ?? $data['status']) . '.');
    }

    public function confirm(EcomOrder $order)
    {
        try {
            $this->orders->confirm($order);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->orders->notify($order->fresh(), 'confirmed');

        return back()->with('success', 'Order confirmed and stock reserved.');
    }

    public function markPaid(EcomOrder $order)
    {
        $this->orders->markPaid($order);

        return back()->with('success', 'Payment marked as received.');
    }

    public function cancel(Request $request, EcomOrder $order)
    {
        $data = $request->validate(['reason' => 'required|string|min:3|max:500']);

        try {
            $this->orders->updateStatus($order, 'cancelled', $data['reason']);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->orders->notify($order->fresh(), 'cancelled');

        return back()->with('success', 'Order cancelled and stock released.');
    }

    public function invoice(EcomOrder $order)
    {
        $order->load(['items.product', 'items.variant', 'sale', 'customer']);

        return view('admin.ecommerce.orders.invoice', compact('order'));
    }
}
