<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Category::withCount('products')->orderBy('name')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => 'required|string|unique:categories,name|max:100']);
        $category = Category::create($data);
        AuditLog::record('Category Created', "Name: {$category->name}");
        return response()->json($category, 201);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $data = $request->validate(['name' => "required|string|unique:categories,name,{$category->id}|max:100"]);
        $category->update($data);
        AuditLog::record('Category Updated', "ID: {$category->id}, Name: {$category->name}");
        return response()->json($category);
    }

    public function destroy(Category $category): JsonResponse
    {
        AuditLog::record('Category Deleted', "ID: {$category->id}, Name: {$category->name}");
        $category->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
