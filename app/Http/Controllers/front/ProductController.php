<?php

namespace App\Http\Controllers\front;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductService;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService
    ) {}

    public function index()
    {
        $products = $this->productService->listAllProducts();

        return view('front.products', compact('products'));
    }

    public function show(Product $product)
    {
        $product = $this->productService->findProduct($product);

        return view('front.product', compact('product'));
    }
}
