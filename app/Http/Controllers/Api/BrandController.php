<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Brand::withCount('products')->orderBy('name')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => 'required|string|unique:brands,name|max:100']);
        $brand = Brand::create($data);
        AuditLog::record('Brand Created', "Name: {$brand->name}");
        return response()->json($brand, 201);
    }

    public function update(Request $request, Brand $brand): JsonResponse
    {
        $data = $request->validate(['name' => "required|string|unique:brands,name,{$brand->id}|max:100"]);
        $brand->update($data);
        AuditLog::record('Brand Updated', "ID: {$brand->id}, Name: {$brand->name}");
        return response()->json($brand);
    }

    public function destroy(Brand $brand): JsonResponse
    {
        AuditLog::record('Brand Deleted', "ID: {$brand->id}, Name: {$brand->name}");
        $brand->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
