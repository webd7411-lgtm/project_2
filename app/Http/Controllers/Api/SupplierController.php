<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Supplier::query();
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%");
            });
        }
        return response()->json($query->orderBy('name')->paginate(20));
    }

    public function show(Supplier $supplier): JsonResponse
    {
        $supplier->load('payments', 'purchases');
        return response()->json($supplier);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'    => 'required|string|max:150',
            'phone'   => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'balance' => 'nullable|numeric',
        ]);
        $supplier = Supplier::create($data);
        AuditLog::record('Supplier Created', "ID: {$supplier->id}, Name: {$supplier->name}");
        return response()->json($supplier, 201);
    }

    public function update(Request $request, Supplier $supplier): JsonResponse
    {
        $data = $request->validate([
            'name'    => 'required|string|max:150',
            'phone'   => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'balance' => 'nullable|numeric',
        ]);
        $supplier->update($data);
        AuditLog::record('Supplier Updated', "ID: {$supplier->id}, Name: {$supplier->name}");
        return response()->json($supplier);
    }

    public function destroy(Supplier $supplier): JsonResponse
    {
        AuditLog::record('Supplier Deleted', "ID: {$supplier->id}, Name: {$supplier->name}");
        $supplier->delete();
        return response()->json(['message' => 'Deleted']);
    }

    public function addPayment(Request $request, Supplier $supplier): JsonResponse
    {
        $data = $request->validate([
            'amount'         => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:Cash,Card,Bank',
            'payment_date'   => 'required|date',
            'notes'          => 'nullable|string',
        ]);
        $supplier->payments()->create([
            ...$data,
            'paymentable_type' => Supplier::class,
            'paymentable_id'   => $supplier->id,
        ]);
        $supplier->decrement('balance', $data['amount']);
        AuditLog::record('Supplier Payment', "Supplier: {$supplier->name}, Amount: {$data['amount']}");
        return response()->json(['message' => 'Payment recorded'], 201);
    }
}
