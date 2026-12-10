<?php

use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Middleware\AuthenticateApiToken;
use App\Http\Controllers\Api\StripeWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{productId}', [ProductController::class, 'show']);
Route::post('/auth/register', [AccountController::class, 'register'])->middleware('throttle:5,1');
Route::post('/auth/login', [AccountController::class, 'login'])->middleware('throttle:5,1');
Route::middleware(AuthenticateApiToken::class)->group(function (): void {
    Route::get('/auth/me', [AccountController::class, 'me']);
    Route::post('/auth/logout', [AccountController::class, 'logout']);
});
Route::get('/cart', [CartController::class, 'show'])->middleware('throttle:60,1');
Route::post('/cart/items', [CartController::class, 'add'])->middleware('throttle:60,1');
Route::post('/cart/items/{productId}/quantity', [CartController::class, 'changeQuantity'])->middleware('throttle:60,1');
Route::post('/cart/items/{productId}/remove', [CartController::class, 'remove'])->middleware('throttle:60,1');
Route::post('/cart/clear', [CartController::class, 'clear'])->middleware('throttle:60,1');
Route::post('/checkout/orders', [CheckoutController::class, 'store'])->middleware('throttle:10,1');
Route::get('/checkout/orders/{orderNumber}', [CheckoutController::class, 'show']);
Route::get('/checkout/stripe-sessions/{sessionId}', [CheckoutController::class, 'showStripeSession']);
Route::post('/stripe/webhook', StripeWebhookController::class);

