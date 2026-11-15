<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class BarcodeController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:barcode.generate')->only(['generate']);
        $this->middleware('permission:barcode.search')->only(['search', 'searchProduct']);
    }
    public function generate()
    {
        $products = Product::all();
        return view('barcode.generate', compact('products'));
    }

    public function search()
    {
        return view('barcode.search');
    }

    public function searchProduct(Request $request)
    {
        $request->validate(['barcode' => 'required|string']);
        $product = Product::where('barcode', $request->barcode)->with(['category', 'brand'])->first();

        if (!$product) {
            return response()->json(['found' => false, 'message' => 'Product not found']);
        }

        return response()->json(['found' => true, 'product' => $product]);
    }
}
