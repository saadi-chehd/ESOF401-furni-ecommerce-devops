<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['category_id', 'search', 'status']);
        $perPage = (int) $request->integer('per_page', 15);

        $products = $this->productService->listProducts($filters, $perPage);

        Log::info('api.products.listed', [
            'count' => $products->count(),
            'page' => $products->currentPage(),
            'has_search' => ! empty($filters['search']),
            'has_category_filter' => ! empty($filters['category_id']),
        ]);

        return response()->json([
            'data' => $products->items(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
                'last_page' => $products->lastPage(),
            ],
        ]);
    }

    public function show(Product $product): JsonResponse
    {
        $product = $this->productService->findProduct($product);

        Log::info('api.products.viewed', [
            'product_id' => $product->id,
        ]);

        return response()->json([
            'data' => $product,
        ]);
    }
}
