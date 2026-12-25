<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blogger_commission_rates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('unit_label', 64);
            $table->decimal('unit_value', 10, 3)->nullable();
            $table->string('unit_type', 32)->default('kg');
            $table->decimal('item_price', 10, 2)->default(0.00);
            $table->decimal('commission_amount', 10, 2)->default(0.00);
            $table->timestamps();

            $table->unique(['product_id', 'unit_label']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blogger_commission_rates');
    }
};

