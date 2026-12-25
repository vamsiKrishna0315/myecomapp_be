<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blogger_orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('blogger_id')->constrained('bloggers')->cascadeOnDelete();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->string('blogger_code', 64);
            $table->decimal('order_subtotal', 10, 2)->default(0.00);
            $table->decimal('order_total', 10, 2)->default(0.00);
            $table->string('free_gift_item_name')->nullable();
            $table->decimal('commission_amount', 10, 2)->default(0.00);
            $table->json('commission_breakdown')->nullable();
            $table->string('status', 32)->default('pending')->index(); // pending, earned, cancelled
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blogger_orders');
    }
};

