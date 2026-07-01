<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Customer::query();
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%");
            });
        }
        return response()->json($query->orderBy('name')->paginate(20));
    }

    public function show(Customer $customer): JsonResponse
    {
        $customer->load('payments');
        $customer->total_purchases = $customer->sales()->where('is_held', false)->sum('total');
        return response()->json($customer);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'    => 'required|string|max:150',
            'phone'   => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'balance' => 'nullable|numeric',
        ]);
        $customer = Customer::create($data);
        AuditLog::record('Customer Created', "ID: {$customer->id}, Name: {$customer->name}");
        return response()->json($customer, 201);
    }

    public function update(Request $request, Customer $customer): JsonResponse
    {
        $data = $request->validate([
            'name'    => 'required|string|max:150',
            'phone'   => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'balance' => 'nullable|numeric',
        ]);
        $customer->update($data);
        AuditLog::record('Customer Updated', "ID: {$customer->id}, Name: {$customer->name}");
        return response()->json($customer);
    }

    public function destroy(Customer $customer): JsonResponse
    {
        AuditLog::record('Customer Deleted', "ID: {$customer->id}, Name: {$customer->name}");
        $customer->delete();
        return response()->json(['message' => 'Deleted']);
    }

    public function sales(Customer $customer): JsonResponse
    {
        $sales = $customer->sales()->where('is_held', false)->with('items.product')->orderByDesc('sale_date')->get();
        return response()->json($sales);
    }

    public function addPayment(Request $request, Customer $customer): JsonResponse
    {
        $data = $request->validate([
            'amount'         => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:Cash,Card,Bank',
            'payment_date'   => 'required|date',
            'notes'          => 'nullable|string',
        ]);
        $payment = $customer->payments()->create([
            ...$data,
            'paymentable_type' => Customer::class,
            'paymentable_id'   => $customer->id,
        ]);
        // Reduce customer balance
        $customer->decrement('balance', $data['amount']);
        AuditLog::record('Customer Payment', "Customer: {$customer->name}, Amount: {$data['amount']}");
        return response()->json($payment, 201);
    }
}
