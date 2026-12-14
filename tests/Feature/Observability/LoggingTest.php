<?php

namespace Tests\Feature\Observability;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class LoggingTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_creation_logs_info_without_sensitive_customer_fields(): void
    {
        Log::spy();

        $user = User::factory()->create(['email' => 'private-customer@example.com']);
        $product = Product::factory()->create(['price' => 90.00, 'stock' => 5]);

        $this->actingAs($user)->postJson('/api/orders', [
            'name' => 'Secret Customer Name',
            'email' => 'private-customer@example.com',
            'phone' => '+905559998877',
            'address' => '99 Secret Street Apt 4',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated();

        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                $serialized = json_encode($context);

                return $message === 'order.created'
                    && isset($context['order_id'], $context['user_id'], $context['total'])
                    && ! str_contains((string) $serialized, 'private-customer@example.com')
                    && ! str_contains((string) $serialized, '99 Secret Street Apt 4')
                    && ! str_contains((string) $serialized, '+905559998877');
            });
    }

    public function test_unauthorized_api_and_insufficient_stock_log_warnings(): void
    {
        Log::spy();

        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 1]);

        $this->getJson('/api/orders')->assertStatus(401);

        $this->actingAs($user)->postJson('/api/orders', [
            'name' => 'Buyer',
            'email' => 'buyer@example.com',
            'address' => '10 Way',
            'items' => [['product_id' => $product->id, 'quantity' => 5]],
        ])->assertStatus(422);

        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message): bool => $message === 'api.auth.missing')
            ->once();

        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message): bool => $message === 'api.orders.insufficient_stock')
            ->once();
    }
}
