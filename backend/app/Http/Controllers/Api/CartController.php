<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ShoppingCart;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $cart = $this->findCart($request);

        return response()->json([
            'items' => $cart ? $this->cartItems($cart) : [],
        ]);
    }

    public function add(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:99'],
        ]);
        $quantity = (int) ($data['quantity'] ?? 1);
        $cartId = $this->cartId($request);
        $product = Product::query()
            ->whereKey($data['product_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $cart = DB::transaction(function () use ($cartId, $product, $quantity): ShoppingCart {
            $cart = ShoppingCart::query()->firstOrCreate(['id' => $cartId]);
            $item = $cart->items()->where('product_id', $product->id)->lockForUpdate()->first();

            if ($item && $item->quantity + $quantity > 99) {
                throw ValidationException::withMessages([
                    'quantity' => 'A product cannot exceed 99 items in the cart.',
                ]);
            }

            if ($item) {
                $item->increment('quantity', $quantity);
            } else {
                $cart->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                ]);
            }

            return $cart;
        });

        return response()->json(['items' => $this->cartItems($cart)], 201);
    }

    public function changeQuantity(Request $request, int $productId): JsonResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);
        $cart = $this->findCart($request);
        $item = $cart?->items()->where('product_id', $productId)->first();

        if (! $item) {
            throw ValidationException::withMessages([
                'product_id' => 'This product is no longer in the cart.',
            ]);
        }

        $item->update(['quantity' => $data['quantity']]);

        return response()->json(['items' => $this->cartItems($cart)]);
    }

    public function remove(Request $request, int $productId): JsonResponse
    {
        $cart = $this->findCart($request);
        $cart?->items()->where('product_id', $productId)->delete();

        return response()->json(['items' => $cart ? $this->cartItems($cart) : []]);
    }

    public function clear(Request $request): JsonResponse
    {
        $cart = $this->findCart($request);
        $cart?->items()->delete();

        return response()->json(['items' => []]);
    }

    private function findCart(Request $request): ?ShoppingCart
    {
        return ShoppingCart::query()->find($this->cartId($request));
    }

    private function cartId(Request $request): string
    {
        $validator = validator(
            ['cart_id' => $request->header('X-Cart-Token')],
            ['cart_id' => ['required', 'uuid']],
        );

        return $validator->validate()['cart_id'];
    }

    /**
     * @return list<array{id: int, name: string, price: string, image: string, quantity: int}>
     */
    private function cartItems(ShoppingCart $cart): array
    {
        return $cart->items()
            ->whereHas('product', fn ($query) => $query->where('is_active', true))
            ->with('product:id,name,price,image')
            ->get()
            ->map(fn ($item): array => [
                'id' => $item->product->id,
                'name' => $item->product->name,
                'price' => $item->product->price,
                'image' => $item->product->image,
                'quantity' => $item->quantity,
            ])
            ->all();
    }
}
