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
     * Load product relationships for detail responses.
     */
    public function findProduct(Product $product): Product
    {
        return $product->load('category');
    }
}
