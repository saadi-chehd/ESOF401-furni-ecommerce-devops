<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ProductService
{
    /**
     * Return paginated products with optional category, status, and search filters.
     *
     * @param  array{category_id?: int|string|null, search?: string|null, status?: bool|string|null}  $filters
     */
    public function listProducts(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $boundedPerPage = max(1, min(50, $perPage));

        $query = Product::with('category')->latest('id');

        if (! empty($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']);
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', filter_var($filters['status'], FILTER_VALIDATE_BOOLEAN));
        }

        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $query->where(function ($subQuery) use ($term): void {
                $subQuery->where('title', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhere('keywords', 'like', "%{$term}%");
            });
        }

        return $query->paginate($boundedPerPage);
    }

    /**
     * Return all products for storefront listing views.
     *
     * @return Collection<int, Product>
     */
    public function listAllProducts(): Collection
    {
        return Product::with('category')->latest('id')->get();
    }

    /**
     * Return paginated active products for storefront catalogue and category pages.
     *
     * @param  array{category_ids?: list<int>, search?: string|null, sale?: bool|null, sort?: string|null}  $filters
     */
    public function listStorefrontProducts(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $query = Product::with('category')->where('status', true);

        if (! empty($filters['category_ids'])) {
            $query->whereIn('category_id', $filters['category_ids']);
        }

        if (! empty($filters['sale'])) {
            $query->where('discount', '>', 0);
        }

        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $query->where(function ($subQuery) use ($term): void {
                $subQuery->where('title', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhere('keywords', 'like', "%{$term}%");
            });
        }

        match ($filters['sort'] ?? 'featured') {
            'newest' => $query->latest('id'),
            'price_asc' => $query->orderBy('price', 'asc')->orderBy('id'),
            'price_desc' => $query->orderBy('price', 'desc')->orderBy('id'),
            default => $query->orderBy('id'),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Return related active products, preferring the same category.
     *
     * @return Collection<int, Product>
     */
    public function relatedProducts(Product $product, int $limit = 4): Collection
    {
        $sameCategory = Product::with('category')
            ->where('status', true)
            ->where('id', '!=', $product->id)
            ->where('category_id', $product->category_id)
            ->orderBy('id')
            ->limit($limit)
            ->get();

        if ($sameCategory->count() >= $limit) {
            return $sameCategory;
        }

        $excludeIds = $sameCategory->pluck('id')->push($product->id)->all();

        $extras = Product::with('category')
            ->where('status', true)
            ->whereNotIn('id', $excludeIds)
            ->orderBy('id')
            ->limit($limit - $sameCategory->count())
            ->get();

        return $sameCategory->concat($extras);
    }

    /**
     * Load product relationships for detail responses.
     */
    public function findProduct(Product $product): Product
    {
        return $product->load('category');
    }
}
