<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->longText('content')->nullable()->after('title');
            $table->text('excerpt')->nullable()->after('content');
            $table->string('footer_group', 64)->nullable()->index()->after('type');
            $table->boolean('show_in_footer')->default(false)->index()->after('footer_group');
            $table->boolean('is_system')->default(false)->after('show_in_footer');
            $table->unsignedInteger('sort_order')->default(0)->after('is_system');
            $table->timestamp('published_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->dropIndex(['footer_group']);
            $table->dropIndex(['show_in_footer']);
            $table->dropColumn([
                'content',
                'excerpt',
                'footer_group',
                'show_in_footer',
                'is_system',
                'sort_order',
                'published_at',
            ]);
        });
    }
};

