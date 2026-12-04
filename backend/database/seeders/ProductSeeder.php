<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'name' => 'Organic Tattva',
                'description' => 'Pure, carefully sourced jaggery for everyday cooking.',
                'price' => 199,
                'image' => 'image/org-1.jpg',
                'is_active' => true,
            ],
            [
                'name' => 'House Of Veda',
                'description' => 'Traditional sweetness made with simple ingredients.',
                'price' => 249,
                'image' => 'image/org-2.jpg',
                'is_active' => true,
            ],
            [
                'name' => 'Organic India',
                'description' => 'An organic pantry favourite for your kitchen.',
                'price' => 299,
                'image' => 'image/org-3.jpg',
                'is_active' => true,
            ],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(
                ['name' => $product['name']],
                $product,
            );
        }
    }
}
