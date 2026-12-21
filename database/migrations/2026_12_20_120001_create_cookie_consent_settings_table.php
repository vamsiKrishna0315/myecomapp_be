<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cookie_consent_settings', function (Blueprint $table): void {
            $table->id();
            $table->boolean('is_enabled')->default(true);
            $table->string('version', 32)->default('1.0');
            $table->string('banner_position', 32)->default('bottom');
            $table->unsignedInteger('consent_expiry_days')->default(180);
            $table->string('banner_title')->default('We value your privacy');
            $table->text('banner_message');
            $table->string('accept_all_label', 64)->default('Accept All');
            $table->string('reject_all_label', 64)->default('Reject Non-Essential');
            $table->string('customize_label', 64)->default('Manage Preferences');
            $table->string('privacy_policy_slug')->nullable()->default('privacy-policy');
            $table->string('cookie_policy_slug')->nullable()->default('cookie-policy');
            $table->json('categories')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cookie_consent_settings');
    }
};

