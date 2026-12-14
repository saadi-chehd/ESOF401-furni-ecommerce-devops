<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'user_id' => User::factory(),
            'title' => fake()->words(3, true),
            'keywords' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'detail' => fake()->paragraph(),
            'image' => null,
            'price' => fake()->randomFloat(2, 25, 950),
            'stock' => 25,
            'minstock' => 5,
            'discount' => 0,
            'status' => true,
        ];
    }
}
