<?php

namespace Tests\Feature\Observability;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MetricsEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_metrics_endpoint_exposes_prometheus_format_and_bounded_labels(): void
    {
        $user = User::factory()->create(['email' => 'sensitive-user@example.com']);
        $product = Product::factory()->create(['price' => 75.00, 'stock' => 10]);

        $this->getJson('/api/products')->assertOk();
        $this->getJson("/api/products/{$product->id}")->assertOk();
        $this->getJson('/api/orders')->assertStatus(401);
        $this->getJson('/api/products/999999')->assertStatus(404);
        $this->actingAs($user)->postJson('/api/orders', [
            'name' => 'Metric Buyer',
            'email' => $user->email,
            'address' => '100 Telemetry Rd',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated();

        $metricsResponse = $this->get('/metrics');

        $metricsResponse->assertOk();
        $this->assertStringContainsString(
            'text/plain; version=0.0.4',
            (string) $metricsResponse->headers->get('Content-Type')
        );

        $body = $metricsResponse->getContent();

        $this->assertStringContainsString('# TYPE http_requests_total counter', $body);
        $this->assertStringContainsString('# TYPE http_request_errors_total counter', $body);
        $this->assertStringContainsString('# TYPE http_request_duration_seconds histogram', $body);
        $this->assertStringContainsString('# TYPE app_orders_created_total counter', $body);
        $this->assertStringContainsString('http_requests_total{method="GET",route="/api/products",status="200",status_class="2xx"} 1', $body);
        $this->assertStringContainsString('http_requests_total{method="GET",route="/api/products/{product}",status="200",status_class="2xx"} 1', $body);
        $this->assertStringContainsString('http_request_errors_total{method="GET",route="/api/orders",status="401",error_type="client_error"} 1', $body);
        $this->assertStringContainsString('http_request_errors_total{method="GET",route="/api/products/{product}",status="404",error_type="client_error"} 1', $body);
        $this->assertStringContainsString('app_orders_created_total 1', $body);

        // Verify high-cardinality user data and raw numeric IDs never appear in metrics.
        $this->assertStringNotContainsString('sensitive-user@example.com', $body);
        $this->assertStringNotContainsString('/api/products/999999', $body);
        $this->assertStringNotContainsString('route="/metrics"', $body);
    }
}
