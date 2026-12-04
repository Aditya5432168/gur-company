<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_number', 32)->unique();
            $table->string('customer_name', 120);
            $table->string('email');
            $table->string('phone', 24);
            $table->string('address', 500);
            $table->string('city', 120);
            $table->string('state', 120);
            $table->string('postal_code', 20);
            $table->string('payment_method', 20);
            $table->string('payment_status', 20)->default('pending');
            $table->string('status', 24)->default('awaiting_payment');
            $table->decimal('subtotal', 10, 2);
            $table->string('stripe_checkout_session_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name', 120);
            $table->decimal('unit_price', 10, 2);
            $table->unsignedSmallInteger('quantity');
            $table->decimal('line_total', 10, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
