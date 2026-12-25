<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blogger_payouts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('blogger_id')->constrained('bloggers')->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('paid_by', 64)->default('cash');
            $table->string('reference')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blogger_payouts');
    }
};

