<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class CheckoutController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s()]{8,24}$/'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['required', 'string', 'max:120'],
            'postal_code' => ['required', 'string', 'max:20'],
            'payment_method' => ['required', 'in:stripe,cod'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        if ($data['payment_method'] === 'stripe' && blank(config('services.stripe.secret'))) {
            return response()->json([
                'message' => 'Stripe is not configured. Add STRIPE_SECRET to backend/.env or choose Cash on Delivery.',
            ], 503);
        }

        $requestedItems = collect($data['items'])->keyBy(
            fn (array $item): int => (int) $item['product_id'],
        );
        $products = Product::query()
            ->whereIn('id', $requestedItems->keys())
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        if ($products->count() !== $requestedItems->count()) {
            throw ValidationException::withMessages([
                'items' => 'One or more products are unavailable. Refresh your cart and try again.',
            ]);
        }

        $orderLines = $this->makeOrderLines($requestedItems, $products);
        $subtotalPaise = $orderLines->sum(
            fn (array $line): int => $line['stripe_unit_amount'] * $line['quantity'],
        );
        $order = DB::transaction(function () use ($data, $orderLines, $subtotalPaise): Order {
            $order = Order::create([
                'order_number' => 'GC-'.Str::upper(Str::random(12)),
                'customer_name' => $data['customer_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'address' => $data['address'],
                'city' => $data['city'],
                'state' => $data['state'],
                'postal_code' => $data['postal_code'],
                'payment_method' => $data['payment_method'],
                'payment_status' => 'pending',
                'status' => $data['payment_method'] === 'cod' ? 'confirmed' : 'awaiting_payment',
                'subtotal' => $this->formatPaise($subtotalPaise),
            ]);

            $order->items()->createMany(
                $orderLines->map(fn (array $line): array => [
                    'product_id' => $line['product_id'],
                    'product_name' => $line['product_name'],
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'line_total' => $line['line_total'],
                ])->all(),
            );

            return $order;
        });

        if ($data['payment_method'] === 'cod') {
            return response()->json($this->publicOrder($order), 201);
        }

        try {
            $stripe = new StripeClient(config('services.stripe.secret'));
            $session = $stripe->checkout->sessions->create([
                'mode' => 'payment',
                'customer_email' => $order->email,
                'line_items' => $orderLines->map(fn (array $line): array => [
                    'price_data' => [
                        'currency' => 'inr',
                        'product_data' => ['name' => $line['product_name']],
                        'unit_amount' => $line['stripe_unit_amount'],
                    ],
                    'quantity' => $line['quantity'],
                ])->all(),
                'metadata' => ['order_number' => $order->order_number],
                'success_url' => rtrim(config('storefront.url'), '/').'/order-confirmation.html?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => rtrim(config('storefront.url'), '/').'/checkout.html?payment=cancelled',
            ]);

            $order->update(['stripe_checkout_session_id' => $session->id]);

            return response()->json([
                'order_number' => $order->order_number,
                'checkout_url' => $session->url,
            ], 201);
        } catch (ApiErrorException $error) {
            Log::warning('Stripe Checkout session creation failed.', [
                'order_number' => $order->order_number,
                'message' => $error->getMessage(),
            ]);

            $order->update([
                'payment_status' => 'failed',
                'status' => 'payment_failed',
            ]);

            return response()->json([
                'message' => 'Stripe could not start the payment. Check your Stripe configuration or choose Cash on Delivery.',
            ], 502);
        }
    }

    public function show(string $orderNumber): JsonResponse
    {
        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();

        return response()->json($this->publicOrder($order));
    }

    public function showStripeSession(string $sessionId): JsonResponse
    {
        $order = Order::query()
            ->where('stripe_checkout_session_id', $sessionId)
            ->firstOrFail();

        return response()->json($this->publicOrder($order));
    }

    /**
     * @param  Collection<int, array{product_id: int, quantity: int}>  $requestedItems
     * @param  Collection<int, Product>  $products
     * @return Collection<int, array{product_id: int, product_name: string, unit_price: string, line_total: string, quantity: int, stripe_unit_amount: int}>
     */
    private function makeOrderLines(Collection $requestedItems, Collection $products): Collection
    {
        return $requestedItems->map(function (array $requested) use ($products): array {
            $product = $products->get((int) $requested['product_id']);
            $unitAmount = (int) round((float) $product->price * 100);
            $quantity = (int) $requested['quantity'];

            return [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'unit_price' => $this->formatPaise($unitAmount),
                'line_total' => $this->formatPaise($unitAmount * $quantity),
                'quantity' => $quantity,
                'stripe_unit_amount' => $unitAmount,
            ];
        });
    }

    private function formatPaise(int $amount): string
    {
        return sprintf('%d.%02d', intdiv($amount, 100), $amount % 100);
    }

    /**
     * @return array{order_number: string, status: string, payment_method: string, payment_status: string, subtotal: string}
     */
    private function publicOrder(Order $order): array
    {
        return [
            'order_number' => $order->order_number,
            'status' => $order->status,
            'payment_method' => $order->payment_method,
            'payment_status' => $order->payment_status,
            'subtotal' => $order->subtotal,
        ];
    }
}
