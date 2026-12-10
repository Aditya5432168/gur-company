<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function index(): JsonResponse
    {
        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'name', 'description', 'price', 'image']);

        return response()->json($products);
    }

    public function show(int $productId): JsonResponse
    {
        $product = Product::query()
            ->where('is_active', true)
            ->findOrFail($productId, ['id', 'name', 'description', 'price', 'image']);

        return response()->json($product);
    }
}
