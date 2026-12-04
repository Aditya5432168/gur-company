<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_requires_an_admin_sign_in(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_signed_in_admin_can_add_a_product(): void
    {
        $admin = User::create([
            'name' => 'Store Admin',
            'email' => 'admin@example.com',
            'password' => 'a-strong-password',
        ]);

        $this->actingAs($admin)
            ->post('/admin/products', [
                'name' => 'Classic Jaggery',
                'description' => 'Hand-cut cubes.',
                'price' => '275.00',
                'image' => 'image/org-1.jpg',
                'is_active' => '1',
            ])
            ->assertRedirect('/admin/products')
            ->assertSessionHas('status', 'Product added.');

        $this->assertDatabaseHas('products', [
            'name' => 'Classic Jaggery',
            'price' => '275.00',
            'is_active' => 1,
        ]);
    }

    public function test_admin_can_sign_in_with_the_configured_password(): void
    {
        User::create([
            'name' => 'Store Admin',
            'email' => 'admin@example.com',
            'password' => 'a-strong-password',
        ]);

        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'a-strong-password',
        ])->assertRedirect('/admin');

        $this->assertAuthenticated();
    }

    public function test_admin_can_hide_and_delete_a_product(): void
    {
        $admin = User::create([
            'name' => 'Store Admin',
            'email' => 'admin@example.com',
            'password' => 'a-strong-password',
        ]);

        $product = Product::create([
            'name' => 'Jaggery powder',
            'price' => 199,
            'image' => 'image/org-1.jpg',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put("/admin/products/{$product->id}", [
                'name' => 'Jaggery powder',
                'price' => '199.00',
                'image' => 'image/org-1.jpg',
            ])
            ->assertRedirect('/admin/products');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'is_active' => 0,
        ]);
        $this->getJson('/api/products')->assertExactJson([]);

        $this->delete("/admin/products/{$product->id}")
            ->assertRedirect('/admin/products');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }
}
