<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_on_delivery_creates_an_order_using_database_prices(): void
    {
        $product = Product::create([
            'name' => 'Organic Jaggery',
            'price' => '49.90',
            'image' => 'image/org-1.jpg',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/checkout/orders', $this->checkoutPayload($product));

        $response->assertCreated()
            ->assertJsonPath('payment_method', 'cod')
            ->assertJsonPath('payment_status', 'pending')
            ->assertJsonPath('status', 'confirmed')
            ->assertJsonPath('subtotal', '99.80');

        $this->assertDatabaseHas('orders', [
            'order_number' => $response->json('order_number'),
            'subtotal' => '99.80',
            'payment_method' => 'cod',
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'unit_price' => '49.90',
            'quantity' => 2,
            'line_total' => '99.80',
        ]);
    }

    public function test_checkout_rejects_inactive_products(): void
    {
        $product = Product::create([
            'name' => 'Hidden Jaggery',
            'price' => '49.90',
            'image' => 'image/org-1.jpg',
            'is_active' => false,
        ]);

        $this->postJson('/api/checkout/orders', $this->checkoutPayload($product))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_stripe_checkout_requires_a_server_secret(): void
    {
        $product = Product::create([
            'name' => 'Organic Jaggery',
            'price' => '49.90',
            'image' => 'image/org-1.jpg',
            'is_active' => true,
        ]);

        config(['services.stripe.secret' => null]);

        $this->postJson('/api/checkout/orders', $this->checkoutPayload($product, 'stripe'))
            ->assertStatus(503)
            ->assertJsonPath('message', 'Stripe is not configured. Add STRIPE_SECRET to backend/.env or choose Cash on Delivery.');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_valid_stripe_webhook_marks_the_order_paid(): void
    {
        $order = Order::create([
            'order_number' => 'GC-TESTORDER123',
            'customer_name' => 'Test Customer',
            'email' => 'customer@example.com',
            'phone' => '+91 9876543210',
            'address' => '1 Example Road',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'postal_code' => '560001',
            'payment_method' => 'stripe',
            'payment_status' => 'pending',
            'status' => 'awaiting_payment',
            'subtotal' => '49.90',
            'stripe_checkout_session_id' => 'cs_test_checkout_123',
        ]);

        $payload = json_encode([
            'id' => 'evt_checkout_paid_123',
            'object' => 'event',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_checkout_123',
                    'object' => 'checkout.session',
                    'payment_status' => 'paid',
                ],
            ],
        ], JSON_THROW_ON_ERROR);
        $timestamp = time();
        $webhookSecret = 'whsec_checkout_test';
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, $webhookSecret);
        config(['services.stripe.webhook_secret' => $webhookSecret]);

        $this->call('POST', '/api/stripe/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        ], $payload)->assertOk();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);
    }

    private function checkoutPayload(Product $product, string $paymentMethod = 'cod'): array
    {
        return [
            'customer_name' => 'Test Customer',
            'email' => 'customer@example.com',
            'phone' => '+91 9876543210',
            'address' => '1 Example Road',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'postal_code' => '560001',
            'payment_method' => $paymentMethod,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ];
    }
}
