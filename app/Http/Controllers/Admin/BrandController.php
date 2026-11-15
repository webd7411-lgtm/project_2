<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:brands.view')->only(['index', 'show']);
        $this->middleware('permission:brands.create')->only(['create', 'store']);
        $this->middleware('permission:brands.edit')->only(['edit', 'update']);
        $this->middleware('permission:brands.delete')->only(['destroy']);
    }
    public function index()
    {
        $brands = Brand::withCount('products')->latest()->get();
        return view('brands.index', compact('brands'));
    }

    public function create()
    {
        return view('brands.create');
    }

    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255|unique:brands']);
        Brand::create($request->all());
        return redirect()->route('admin.brands.index')->with('success', 'Brand created successfully.');
    }

    public function show(Brand $brand)
    {
        $brand->load('products');
        return view('brands.show', compact('brand'));
    }

    public function edit(Brand $brand)
    {
        return view('brands.edit', compact('brand'));
    }

    public function update(Request $request, Brand $brand)
    {
        $request->validate(['name' => 'required|string|max:255|unique:brands,name,'.$brand->id]);
        $brand->update($request->all());
        return redirect()->route('admin.brands.index')->with('success', 'Brand updated successfully.');
    }

    public function destroy(Brand $brand)
    {
        $productsCount = $brand->products()->count();
        if ($productsCount > 0) {
            return redirect()->route('admin.brands.index')
                ->with('error', "Brand '{$brand->name}' delete nahi ho sakta kyunke is se {$productsCount} products connect hain.");
        }
        $brand->delete();
        return redirect()->route('admin.brands.index')->with('success', "Brand '{$brand->name}' kamiyabi se delete ho gaya.");
    }
}
