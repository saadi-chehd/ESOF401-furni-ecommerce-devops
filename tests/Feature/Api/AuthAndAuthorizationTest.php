<?php

namespace Tests\Feature\Api;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_requests_to_orders_api_return_401(): void
    {
        $this->getJson('/api/orders')->assertStatus(401);
        $this->postJson('/api/orders', [])->assertStatus(401);
    }

    public function test_orders_api_supports_http_basic_authentication_and_rejects_bad_password(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 45.00, 'stock' => 10]);

        $badAuthHeader = 'Basic '.base64_encode("{$user->email}:wrong-password");
        $this->withHeaders(['Authorization' => $badAuthHeader])
            ->getJson('/api/orders')
            ->assertStatus(401);

        $goodAuthHeader = 'Basic '.base64_encode("{$user->email}:password");
        $this->withHeaders(['Authorization' => $goodAuthHeader])
            ->postJson('/api/orders', [
                'name' => 'Basic User',
                'email' => $user->email,
                'address' => '789 Pine St',
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ])
            ->assertCreated();

        $this->withHeaders(['Authorization' => $goodAuthHeader])
            ->getJson('/api/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $order = Order::create([
            'user_id' => $owner->id,
            'name' => 'Owner',
            'email' => 'owner@example.com',
            'address' => '100 Main',
            'subtotal' => 50,
            'shipping_price' => 0,
            'total' => 50,
            'status' => 'New',
        ]);

        $this->actingAs($otherCustomer)
            ->getJson("/api/orders/{$order->id}")
            ->assertStatus(403);

        $this->actingAs($owner)
            ->getJson("/api/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $order->id);
    }

    public function test_admin_routes_enforce_admin_role(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['description' => 'Administrator']);
        $admin->roles()->attach($adminRole->id);

        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs($customer)->get('/admin')->assertStatus(403);
        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    public function test_user_cannot_update_or_remove_another_users_cart_item(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $product = Product::factory()->create(['price' => 30.00]);

        $cart = Cart::create([
            'user_id' => $owner->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 30.00,
        ]);

        $this->actingAs($intruder)
            ->post("/cart/update/{$cart->id}", ['quantity' => 5])
            ->assertStatus(403);

        $this->actingAs($intruder)
            ->delete("/cart/remove/{$cart->id}")
            ->assertStatus(403);

        $this->assertSame(1, $cart->fresh()->quantity);
    }
}
