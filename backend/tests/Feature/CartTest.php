<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_are_added_to_a_persistent_cart_using_database_details(): void
    {
        $product = Product::create([
            'name' => 'Organic Jaggery',
            'price' => '49.90',
            'image' => 'image/org-1.jpg',
            'is_active' => true,
        ]);
        $token = '69df4be8-2a7c-4c33-9ef6-51015f1a0198';

        $this->withHeader('X-Cart-Token', $token)
            ->postJson('/api/cart/items', ['product_id' => $product->id])
            ->assertCreated()
            ->assertJsonPath('items.0.id', $product->id)
            ->assertJsonPath('items.0.price', '49.90')
            ->assertJsonPath('items.0.quantity', 1);

        $this->withHeader('X-Cart-Token', $token)
            ->postJson('/api/cart/items', ['product_id' => $product->id])
            ->assertCreated()
            ->assertJsonPath('items.0.quantity', 2);

        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
    }

    public function test_cart_items_can_be_updated_removed_and_cleared(): void
    {
        $product = Product::create([
            'name' => 'Organic Jaggery',
            'price' => '49.90',
            'image' => 'image/org-1.jpg',
            'is_active' => true,
        ]);
        $token = '69df4be8-2a7c-4c33-9ef6-51015f1a0198';
        $headers = ['X-Cart-Token' => $token];

        $this->withHeaders($headers)->postJson('/api/cart/items', ['product_id' => $product->id]);
        $this->withHeaders($headers)
            ->postJson("/api/cart/items/{$product->id}/quantity", ['quantity' => 3])
            ->assertOk()
            ->assertJsonPath('items.0.quantity', 3);

        $this->withHeaders($headers)
            ->postJson("/api/cart/items/{$product->id}/remove")
            ->assertOk()
            ->assertJsonCount(0, 'items');

        $this->withHeaders($headers)->postJson('/api/cart/items', ['product_id' => $product->id]);
        $this->withHeaders($headers)
            ->postJson('/api/cart/clear')
            ->assertOk()
            ->assertJsonCount(0, 'items');
    }

    public function test_cart_add_accepts_a_selected_quantity_and_enforces_the_limit(): void
    {
        $product = Product::create([
            'name' => 'Organic Jaggery',
            'price' => '49.90',
            'image' => 'image/org-1.jpg',
            'is_active' => true,
        ]);
        $headers = ['X-Cart-Token' => '69df4be8-2a7c-4c33-9ef6-51015f1a0198'];

        $this->withHeaders($headers)
            ->postJson('/api/cart/items', [
                'product_id' => $product->id,
                'quantity' => 4,
            ])
            ->assertCreated()
            ->assertJsonPath('items.0.quantity', 4);

        $this->withHeaders($headers)
            ->postJson('/api/cart/items', [
                'product_id' => $product->id,
                'quantity' => 96,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');
    }

    public function test_cart_rejects_products_that_are_inactive(): void
    {
        $product = Product::create([
            'name' => 'Hidden Jaggery',
            'price' => '49.90',
            'image' => 'image/org-1.jpg',
            'is_active' => false,
        ]);

        $this->withHeader('X-Cart-Token', '69df4be8-2a7c-4c33-9ef6-51015f1a0198')
            ->postJson('/api/cart/items', ['product_id' => $product->id])
            ->assertNotFound();
    }
}
