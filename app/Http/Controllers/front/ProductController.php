<?php

namespace App\Http\Controllers\front;

use App\Http\Controllers\Controller;
use App\Models\Product;

class ProductController extends Controller
{
    public function index(){
        $products = Product::all();
        return view('front.products', compact('products'));
    }
    public function show(Product $product)
    {
        return view('front.product', compact('product'));
    }
}
