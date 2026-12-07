<?php

namespace App\Http\Controllers\Admin\Ecommerce;

use App\Http\Controllers\Controller;
use App\Models\EcomCustomer;
use App\Models\EcomOrder;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:customers.view');
    }

    public function index(Request $request)
    {
        $query = EcomCustomer::withCount('orders')->withSum('orders as spent', 'total')->latest();

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            });
        }

        $customers = $query->paginate(20)->withQueryString();

        $guestOrders = EcomOrder::whereNull('ecom_customer_id')->latest()->take(10)->get();

        return view('admin.ecommerce.customers.index', compact('customers', 'guestOrders'));
    }

    public function show(EcomCustomer $customer)
    {
        $customer->load(['addresses', 'orders.items']);
        $total = $customer->orders->whereNotIn('status', ['cancelled', 'returned'])->sum('total');

        return view('admin.ecommerce.customers.show', compact('customer', 'total'));
    }
}
