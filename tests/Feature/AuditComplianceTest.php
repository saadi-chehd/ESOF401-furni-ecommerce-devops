<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Mockery;
use Monolog\Formatter\JsonFormatter;
use Monolog\Level;
use Monolog\LogRecord;
use RuntimeException;
use Tests\TestCase;

class AuditComplianceTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['description' => 'Administrator']);
        $admin->roles()->attach($adminRole->id);

        return $admin;
    }

    public function test_admin_user_update_validates_fields_and_syncs_roles(): void
    {
        $admin = $this->createAdmin();
        $existing = User::factory()->create(['email' => 'taken@example.com']);
        $target = User::factory()->create(['name' => 'Original Name', 'email' => 'target@example.com']);
        $customerRole = Role::firstOrCreate(['name' => 'user'], ['description' => 'Customer']);

        // Reject empty name, duplicate email, and nonexistent role
        $this->actingAs($admin)
            ->put(route('admin.users.update', $target), [
                'name' => '',
                'email' => $existing->email,
                'roles' => [999999],
            ])
            ->assertSessionHasErrors(['name', 'email', 'roles.0']);

        $this->assertSame('Original Name', $target->fresh()->name);
        $this->assertSame('target@example.com', $target->fresh()->email);

        // Accept valid update (keeping own email allowed by ignore rule)
        $this->actingAs($admin)
            ->put(route('admin.users.update', $target), [
                'name' => 'Updated Name',
                'email' => 'target@example.com',
                'roles' => [$customerRole->id],
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertSame('Updated Name', $target->fresh()->name);
        $this->assertTrue($target->fresh()->hasRole('user'));
    }

    public function test_admin_cannot_delete_own_account_but_can_delete_other_user(): void
    {
        Log::spy();

        $admin = $this->createAdmin();
        $other = User::factory()->create();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message): bool => $message === 'admin.user.self_delete_blocked')
            ->once();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $other))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $other->id]);
    }

    public function test_cart_add_and_update_reject_quantity_exceeding_available_stock(): void
    {
        Log::spy();

        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 3, 'price' => 120.00, 'status' => true]);

        // Add exceeding stock
        $this->actingAs($user)
            ->from('/products')
            ->post(route('cart.add', $product->id), ['quantity' => 5])
            ->assertRedirect('/products')
            ->assertSessionHasErrors(['quantity']);

        $this->assertSame(0, Cart::where('user_id', $user->id)->count());

        // Add valid quantity
        $this->actingAs($user)
            ->post(route('cart.add', $product->id), ['quantity' => 2])
            ->assertRedirect(route('cart.index'));

        $cart = Cart::where('user_id', $user->id)->firstOrFail();

        // Adding 2 more would total 4 > stock 3
        $this->actingAs($user)
            ->from(route('cart.index'))
            ->post(route('cart.add', $product->id), ['quantity' => 2])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasErrors(['quantity']);

        $this->assertSame(2, (int) $cart->fresh()->quantity);

        // Updating cart above stock rejected
        $this->actingAs($user)
            ->from(route('cart.index'))
            ->post(route('cart.update', $cart), ['quantity' => 4])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasErrors(['quantity']);

        $this->assertSame(2, (int) $cart->fresh()->quantity);

        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message): bool => $message === 'cart.insufficient_stock')
            ->times(3);
    }

    public function test_checkout_and_cart_reflect_live_effective_discounted_price_matching_order_total(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'title' => 'Linen Armchair',
            'price' => 500.00,
            'discount' => 0,
            'stock' => 10,
            'status' => true,
        ]);

        // Added before discount change -> cached cart price is 500.00
        Cart::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 500.00,
        ]);

        // Apply 20% discount -> live effective price is 400.00 (total 800.00)
        $product->update(['discount' => 20]);

        $this->actingAs($user)
            ->get('/cart')
            ->assertOk()
            ->assertSee('400.00')
            ->assertSee('800.00');

        $this->actingAs($user)
            ->get('/checkout')
            ->assertOk()
            ->assertSee('800.00');

        $this->actingAs($user)
            ->post('/place-order', [
                'name' => $user->name,
                'email' => $user->email,
                'address' => '100 Studio Lane',
            ])
            ->assertRedirect('/');

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->assertEquals(800.00, (float) $order->total);
    }

    public function test_health_failure_logs_error_and_records_503_metric(): void
    {
        Log::spy();

        DB::shouldReceive('select')
            ->once()
            ->with('SELECT 1')
            ->andThrow(new RuntimeException('Database down'));

        $this->getJson('/health')->assertStatus(503);

        Log::shouldHaveReceived('error')
            ->withArgs(fn (string $message): bool => $message === 'health.check_failed')
            ->once();

        $metrics = $this->get('/metrics')->assertOk()->getContent();
        $this->assertStringContainsString(
            'http_request_errors_total{method="GET",route="/health",status="503",error_type="server_error"} 1',
            $metrics
        );
    }

    public function test_order_api_failure_logs_error_and_records_500_metric(): void
    {
        Log::spy();

        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5]);

        $mockOrderService = Mockery::mock(OrderService::class);
        $mockOrderService->shouldReceive('createOrderForUser')
            ->once()
            ->andThrow(new RuntimeException('Unexpected storage error'));
        $this->app->instance(OrderService::class, $mockOrderService);

        $this->actingAs($user)->postJson('/api/orders', [
            'name' => 'Buyer',
            'email' => $user->email,
            'address' => '10 Error Way',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(500);

        Log::shouldHaveReceived('error')
            ->withArgs(fn (string $message): bool => $message === 'api.orders.failed')
            ->once();

        $metrics = $this->get('/metrics')->assertOk()->getContent();
        $this->assertStringContainsString(
            'http_request_errors_total{method="POST",route="/api/orders",status="500",error_type="server_error"} 1',
            $metrics
        );
    }

    public function test_logging_channels_are_configured_for_json_output(): void
    {
        $this->assertSame(JsonFormatter::class, config('logging.channels.single.formatter'));
        $this->assertSame(JsonFormatter::class, config('logging.channels.daily.formatter'));
        $this->assertSame(JsonFormatter::class, config('logging.channels.stderr.formatter'));

        $formatter = new JsonFormatter;
        $record = new LogRecord(
            datetime: new \DateTimeImmutable,
            channel: 'production',
            level: Level::Info,
            message: 'order.created',
            context: ['order_id' => 7, 'source' => 'api'],
        );

        $decoded = json_decode($formatter->format($record), true);
        $this->assertIsArray($decoded);
        $this->assertSame('order.created', $decoded['message']);
        $this->assertSame('INFO', $decoded['level_name']);
        $this->assertSame(7, $decoded['context']['order_id']);
        $this->assertArrayHasKey('datetime', $decoded);
    }
}
