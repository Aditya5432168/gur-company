<?php

use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\StripeWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/products', [ProductController::class, 'index']);
Route::post('/checkout/orders', [CheckoutController::class, 'store'])->middleware('throttle:10,1');
Route::get('/checkout/orders/{orderNumber}', [CheckoutController::class, 'show']);
Route::get('/checkout/stripe-sessions/{sessionId}', [CheckoutController::class, 'showStripeSession']);
Route::post('/stripe/webhook', StripeWebhookController::class);

