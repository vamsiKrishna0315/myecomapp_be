<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blogger_settings', function (Blueprint $table): void {
            $table->id();
            $table->boolean('is_enabled')->default(true);
            $table->string('free_gift_item_name')->nullable();
            $table->decimal('free_gift_min_order_amount', 10, 2)->default(1000.00);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blogger_settings');
    }
};

