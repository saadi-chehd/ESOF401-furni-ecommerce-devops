<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly ProductService $productService
    ) {}

    public function index(): View
    {
        $categories = Category::where(function ($query): void {
            $query->whereNull('parent_id')
                ->orWhere('parent_id', 0);
        })
            ->where('status', true)
            ->with('children')
            ->withCount('products')
            ->orderBy('id')
            ->get();

        $activeProducts = Product::with('category')
            ->where('status', true)
            ->orderBy('id')
            ->get();

        $bestSellers = $activeProducts->take(4)->values();

        $newArrivals = $activeProducts->count() >= 8
            ? $activeProducts->sortByDesc('id')->reject(fn (Product $p) => $bestSellers->contains('id', $p->id))->take(4)->values()
            : $activeProducts->sortByDesc('id')->take(4)->values();

        $curatedCategories = ['Lighting', 'Storage', 'Decor', 'Tables'];
        $curatedPool = $activeProducts
            ->reject(fn (Product $p) => $bestSellers->contains('id', $p->id) || $newArrivals->contains('id', $p->id))
            ->filter(fn (Product $p) => in_array($p->category?->title, $curatedCategories, true))
            ->values();

        if ($curatedPool->count() < 4) {
            $usedIds = $curatedPool->pluck('id')->all();
            $fallback = $activeProducts->whereNotIn('id', $usedIds)->sortByDesc('price')->take(4 - $curatedPool->count());
            $curatedPool = $curatedPool->concat($fallback)->values();
        }

        $curatedCollection = $curatedPool->take(4)->values();
        $deals = $activeProducts->sortByDesc('id')->take(8)->values();

        $title = 'Furni — Modern Scandinavian Furniture & Objects';
        $message = 'Quiet forms, enduring natural materials, and furniture designed to be lived with.';

        return view('front.home', compact(
            'title',
            'message',
            'categories',
            'bestSellers',
            'newArrivals',
            'curatedCollection',
            'deals'
        ));
    }

    public function category(Request $request, Category $category): View
    {
        $categoryIds = array_merge(
            [$category->id],
            $category->children()->pluck('id')->all()
        );

        $search = trim((string) $request->query('search', ''));
        $sort = (string) $request->query('sort', 'featured');
        $onlySale = $request->boolean('sale');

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

    public function subscribeNewsletter(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        Log::info('newsletter.subscribed', [
            'domain' => substr(strrchr($validated['email'], '@') ?: '', 1),
        ]);

        $base = rtrim(explode('#', url()->previous())[0], '/');

        return redirect($base.'/#newsletter')
            ->with('newsletter_success', 'Thank you for joining the Furni journal. We will write sparingly with new collections and studio notes.');
    }
}
