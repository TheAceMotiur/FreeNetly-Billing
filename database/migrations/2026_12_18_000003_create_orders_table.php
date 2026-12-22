<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->string('billing_cycle');
            $table->string('customer_name');
            $table->string('customer_email')->index();
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('USD');
            $table->string('status')->default('pending')->index();
            $table->string('payment_method')->default('manual');
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->string('polar_checkout_id')->nullable();
            $table->string('polar_order_id')->nullable()->index();
            $table->string('polar_subscription_id')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
