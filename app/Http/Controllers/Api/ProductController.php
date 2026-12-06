<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['category', 'brand']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('barcode', 'like', "%{$s}%");
            });
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->brand_id);
        }
        if ($request->filled('low_stock') && $request->low_stock) {
            $query->whereColumn('quantity', '<=', 'min_stock_alert');
        }

        return response()->json($query->orderBy('name')->paginate(20));
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json($product->load(['category', 'brand']));
    }

    public function findByBarcode(Request $request): JsonResponse
    {
        $product = Product::with(['category', 'brand'])
            ->where('barcode', $request->barcode)
            ->first();

        if (!$product) {
            return response()->json(['message' => 'Product not found'], 404);
        }
        return response()->json($product);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'            => 'required|string|max:255',
            'barcode'         => 'nullable|string|unique:products,barcode',
            'category_id'     => 'nullable|exists:categories,id',
            'brand_id'        => 'nullable|exists:brands,id',
            'size'            => 'nullable|string|max:50',
            'color'           => 'nullable|string|max:50',
            'fabric'          => 'nullable|string|max:100',
            'purchase_price'  => 'required|numeric|min:0',
            'selling_price'   => 'required|numeric|min:0',
            'discount'        => 'nullable|numeric|min:0',
            'quantity'        => 'required|integer|min:0',
            'min_stock_alert' => 'nullable|integer|min:0',
            'description'     => 'nullable|string',
        ]);

        // Auto-generate barcode if empty
        if (empty($data['barcode'])) {
            $data['barcode'] = \App\Services\CodeGenerator::next('products', 'barcode', 'ACP');
        }

        $product = Product::create($data);

        // Handle image upload
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('products', 'public');
            $product->update(['image_path' => $path]);
        }

        AuditLog::record('Product Created', "ID: {$product->id}, Name: {$product->name}");
        return response()->json($product->load(['category', 'brand']), 201);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'name'            => 'required|string|max:255',
            'barcode'         => "nullable|string|unique:products,barcode,{$product->id}",
            'category_id'     => 'nullable|exists:categories,id',
            'brand_id'        => 'nullable|exists:brands,id',
            'size'            => 'nullable|string|max:50',
            'color'           => 'nullable|string|max:50',
            'fabric'          => 'nullable|string|max:100',
            'purchase_price'  => 'required|numeric|min:0',
            'selling_price'   => 'required|numeric|min:0',
            'discount'        => 'nullable|numeric|min:0',
            'quantity'        => 'required|integer|min:0',
            'min_stock_alert' => 'nullable|integer|min:0',
            'description'     => 'nullable|string',
        ]);

        $product->update($data);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('products', 'public');
            $product->update(['image_path' => $path]);
        }

        AuditLog::record('Product Updated', "ID: {$product->id}, Name: {$product->name}");
        return response()->json($product->load(['category', 'brand']));
    }

    public function destroy(Product $product): JsonResponse
    {
        AuditLog::record('Product Deleted', "ID: {$product->id}, Name: {$product->name}");
        $product->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
