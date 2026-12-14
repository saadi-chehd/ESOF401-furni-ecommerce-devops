<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_lists_products_with_pagination_and_filters(): void
    {
        $livingRoom = Category::factory()->create(['title' => 'Living Room']);
        $bedroom = Category::factory()->create(['title' => 'Bedroom']);

        Product::factory()->create([
            'category_id' => $livingRoom->id,
            'title' => 'Nordic Oak Chair',
            'price' => 199.99,
            'stock' => 10,
        ]);

        Product::factory()->create([
            'category_id' => $bedroom->id,
            'title' => 'Birch Bed Frame',
            'price' => 499.00,
            'stock' => 5,
        ]);

        $response = $this->getJson('/api/products');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);

        $filtered = $this->getJson('/api/products?category_id='.$livingRoom->id.'&search=Nordic');

        $filtered->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Nordic Oak Chair');
    }

    public function test_api_returns_product_details(): void
    {
        $category = Category::factory()->create(['title' => 'Dining']);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'title' => 'Walnut Dining Table',
            'price' => 650.00,
            'stock' => 8,
        ]);

        $response = $this->getJson("/api/products/{$product->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.title', 'Walnut Dining Table')
            ->assertJsonPath('data.category.title', 'Dining');
    }

    public function test_api_returns_404_when_product_does_not_exist(): void
    {
        $response = $this->getJson('/api/products/999999');

        $response->assertStatus(404)
            ->assertJsonPath('message', 'Resource not found.');
    }

    public function test_storefront_product_listing_and_detail_pages_still_work(): void
    {
        $product = Product::factory()->create(['title' => 'Storefront Sofa']);

        $this->get('/products')->assertOk()->assertSee('Storefront Sofa');
        $this->get("/product/{$product->id}")->assertOk()->assertSee('Storefront Sofa');
    }
}
