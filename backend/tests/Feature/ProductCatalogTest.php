<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_api_returns_only_active_products(): void
    {
        $visible = Product::create([
            'name' => 'Visible jaggery',
            'description' => 'A product for the storefront.',
            'price' => 199,
            'image' => 'image/org-1.jpg',
            'is_active' => true,
        ]);

        Product::create([
            'name' => 'Hidden jaggery',
            'price' => 249,
            'image' => 'image/org-2.jpg',
            'is_active' => false,
        ]);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertExactJson([
                [
                    'id' => $visible->id,
                    'name' => 'Visible jaggery',
                    'description' => 'A product for the storefront.',
                    'price' => '199.00',
                    'image' => 'image/org-1.jpg',
                ],
            ]);
    }

    public function test_product_detail_api_returns_active_product_details(): void
    {
        $product = Product::create([
            'name' => 'Organic Jaggery',
            'description' => 'Pure jaggery for everyday cooking.',
            'price' => '249.00',
            'image' => 'image/org-1.jpg',
            'is_active' => true,
        ]);

        $this->getJson("/api/products/{$product->id}")
            ->assertOk()
            ->assertExactJson([
                'id' => $product->id,
                'name' => 'Organic Jaggery',
                'description' => 'Pure jaggery for everyday cooking.',
                'price' => '249.00',
                'image' => 'image/org-1.jpg',
            ]);
    }

    public function test_product_detail_api_does_not_expose_inactive_products(): void
    {
        $product = Product::create([
            'name' => 'Hidden jaggery',
            'price' => 199,
            'image' => 'image/org-1.jpg',
            'is_active' => false,
        ]);

        $this->getJson("/api/products/{$product->id}")
            ->assertNotFound();
    }
}
