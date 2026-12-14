<?php

namespace Tests\Feature\Api;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_order_and_decrement_stock(): void
    {
        $user = User::factory()->create();
        $productA = Product::factory()->create(['price' => 100.00, 'discount' => 0, 'stock' => 10]);
        $productB = Product::factory()->create(['price' => 200.00, 'discount' => 10, 'stock' => 5]);

        $response = $this->actingAs($user)->postJson('/api/orders', [
            'name' => 'Lina Saadi',
            'email' => 'lina@example.com',
            'phone' => '+905551112233',
            'address' => '123 Campus Ave',
            'city' => 'Istanbul',
            'country' => 'Turkey',
            'zip_code' => '34000',
            'items' => [
                ['product_id' => $productA->id, 'quantity' => 2],
                ['product_id' => $productB->id, 'quantity' => 1],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.status', 'New')
            ->assertJsonCount(2, 'data.items');

        // 2 * 100 + 1 * 180 (10% discount) = 380
        $this->assertEquals(380.00, (float) $response->json('data.total'));
        $this->assertSame(8, $productA->fresh()->stock);
        $this->assertSame(4, $productB->fresh()->stock);

        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'status' => 'New',
        ]);
    }

    public function test_invalid_order_requests_fail_validation_with_422(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5]);

        $missingFields = $this->actingAs($user)->postJson('/api/orders', [
            'items' => [],
        ]);

        $missingFields->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'address', 'items']);

        $invalidItem = $this->actingAs($user)->postJson('/api/orders', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'address' => '123 Main St',
            'items' => [
                ['product_id' => 999999, 'quantity' => 0],
            ],
        ]);

        $invalidItem->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.product_id', 'items.0.quantity']);

        $insufficientStock = $this->actingAs($user)->postJson('/api/orders', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'address' => '123 Main St',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 20],
            ],
        ]);

        $insufficientStock->assertStatus(422)
            ->assertJsonValidationErrors(['items']);

        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_customers_list_only_own_orders_while_admins_list_all_orders(): void
    {
        $customerA = User::factory()->create();
        $customerB = User::factory()->create();
        $admin = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['description' => 'Administrator']);
        $admin->roles()->attach($adminRole->id);

        $product = Product::factory()->create(['price' => 50, 'stock' => 20]);

        $this->actingAs($customerA)->postJson('/api/orders', [
            'name' => 'Customer A',
            'email' => 'a@example.com',
            'address' => 'Street A',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated();

        $this->actingAs($customerB)->postJson('/api/orders', [
            'name' => 'Customer B',
            'email' => 'b@example.com',
            'address' => 'Street B',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertCreated();

        $customerAResponse = $this->actingAs($customerA)->getJson('/api/orders');
        $customerAResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user_id', $customerA->id);

        $adminResponse = $this->actingAs($admin)->getJson('/api/orders');
        $adminResponse->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_web_checkout_reuses_order_service_and_clears_cart(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 120.00, 'stock' => 6]);

        Cart::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 120.00,
        ]);

        $response = $this->actingAs($user)->post('/place-order', [
            'name' => $user->name,
            'email' => $user->email,
            'address' => '456 Oak Road',
        ]);

        $response->assertRedirect('/');
        $this->assertSame(0, Cart::where('user_id', $user->id)->count());
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertSame(1, Order::where('user_id', $user->id)->count());
    }
}
