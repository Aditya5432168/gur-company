<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = config('services.stripe.webhook_secret');

        if (blank($secret)) {
            return response()->json(['message' => 'Stripe webhook is not configured.'], 503);
        }

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                $request->header('Stripe-Signature', ''),
                $secret,
            );
        } catch (UnexpectedValueException|SignatureVerificationException $error) {
            Log::warning('Stripe webhook signature or payload was invalid.', [
                'message' => $error->getMessage(),
            ]);

            return response()->json(['message' => 'Invalid Stripe webhook.'], 400);
        }

        if (! in_array($event->type, [
            'checkout.session.completed',
            'checkout.session.async_payment_succeeded',
            'checkout.session.async_payment_failed',
            'checkout.session.expired',
        ], true)) {
            return response()->json(['received' => true]);
        }

        $sessionId = $event->data->object->id ?? null;
        $order = is_string($sessionId)
            ? Order::query()->where('stripe_checkout_session_id', $sessionId)->first()
            : null;

        if (! $order) {
            Log::warning('Stripe webhook did not match a local order.', [
                'event_id' => $event->id,
                'session_id' => $sessionId,
            ]);

            return response()->json(['received' => true]);
        }

        if (in_array($event->type, [
            'checkout.session.completed',
            'checkout.session.async_payment_succeeded',
        ], true) && ($event->data->object->payment_status ?? null) === 'paid') {
            $order->update([
                'payment_status' => 'paid',
                'status' => 'confirmed',
            ]);
        } elseif (in_array($event->type, [
            'checkout.session.async_payment_failed',
            'checkout.session.expired',
        ], true)) {
            $order->update([
                'payment_status' => 'failed',
                'status' => 'payment_failed',
            ]);
        }

        return response()->json(['received' => true]);
    }
}
