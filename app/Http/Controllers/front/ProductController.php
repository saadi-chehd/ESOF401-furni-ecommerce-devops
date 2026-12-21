<?php

namespace App\Http\Controllers\front;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $sort = (string) $request->query('sort', 'featured');
        $onlySale = $request->boolean('sale');
        $categoryId = $request->integer('category') ?: null;

        $category = null;
        $categoryIds = [];

        if ($categoryId) {
            $category = Category::with('children')->find($categoryId);
            if ($category) {
                $categoryIds = array_merge(
                    [$category->id],
                    $category->children->pluck('id')->all()
                );
            }
        }

        $products = $this->productService->listStorefrontProducts([
            'category_ids' => $categoryIds,
            'search' => $search !== '' ? $search : null,
            'sale' => $onlySale,
            'sort' => $sort,
        ], 12);

        $categories = Category::where(function ($query): void {
            $query->whereNull('parent_id')
                ->orWhere('parent_id', 0);
        })
            ->where('status', true)
            ->withCount('products')
            ->orderBy('id')
            ->get();

        return view('front.products', compact(
            'products',
            'categories',
            'category',
            'search',
            'sort',
            'onlySale'
        ));
    }

    public function show(Product $product): View
    {
        $product = $this->productService->findProduct($product);
        $relatedProducts = $this->productService->relatedProducts($product, 4);

        return view('front.product', compact('product', 'relatedProducts'));
    }
}
