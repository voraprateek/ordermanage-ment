<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_place_order_and_stock_is_reduced(): void
    {
        Queue::fake();

        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $product = Product::factory()->create([
            'status' => 'active',
            'price' => 100,
            'stock_quantity' => 10,
        ]);

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson('/api/v1/orders', [
                'products' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 2,
                    ],
                ],
            ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 8,
        ]);

        $this->assertDatabaseHas('orders', [
            'user_id' => $customer->id,
            'total_amount' => '200.00',
        ]);
    }

    public function test_order_fails_when_stock_is_insufficient(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $product = Product::factory()->create([
            'status' => 'active',
            'stock_quantity' => 2,
        ]);

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson('/api/v1/orders', [
                'products' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 5,
                    ],
                ],
            ]);

        $response->assertStatus(422);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 2,
        ]);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $customer1 = User::factory()->create([
            'role' => 'customer',
        ]);

        $customer2 = User::factory()->create([
            'role' => 'customer',
        ]);

        $order = Order::query()->create([
            'user_id' => $customer1->id,
            'total_amount' => 500,
            'status' => OrderStatus::PENDING,
        ]);

        $response = $this->actingAs($customer2, 'sanctum')
            ->getJson("/api/v1/orders/{$order->id}");

        $response->assertStatus(403);
    }

    public function test_webhook_rejects_invalid_signature(): void
    {
        config([
            'services.payment.webhook_secret' => 'test_secret',
        ]);

        $response = $this->call(
            'POST',
            '/api/webhooks/payment',
            [],
            [],
            [],
            [
                'HTTP_X_SIGNATURE' => 'invalid_signature',
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
            ],
            json_encode([
                'order_id' => 1,
                'transaction_id' => 'TXN_TEST_123',
            ])
        );

        $response->assertStatus(401);
    }

    public function test_duplicate_webhook_does_not_process_payment_twice(): void
    {
        config([
            'services.payment.webhook_secret' => 'test_secret',
        ]);

        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $order = Order::query()->create([
            'user_id' => $customer->id,
            'total_amount' => 500,
            'status' => OrderStatus::PENDING,
        ]);

        $payload = json_encode([
            'order_id' => $order->id,
            'transaction_id' => 'TXN_TEST_123',
        ]);

        $signature = hash_hmac(
            'sha256',
            $payload,
            'test_secret'
        );

        $server = [
            'HTTP_X_SIGNATURE' => $signature,
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ];

        // First webhook request.
        $firstResponse = $this->call(
            'POST',
            '/api/webhooks/payment',
            [],
            [],
            [],
            $server,
            $payload
        );

        $firstResponse->assertStatus(200);

        // Same webhook request again.
        $secondResponse = $this->call(
            'POST',
            '/api/webhooks/payment',
            [],
            [],
            [],
            $server,
            $payload
        );

        $secondResponse->assertStatus(200);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'paid',
            'transaction_id' => 'TXN_TEST_123',
        ]);
    }
}