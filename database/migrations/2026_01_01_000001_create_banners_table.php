<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Chạy migration bổ sung bảng banners cho slider quảng cáo.
     */
    public function up(): void
    {
        if (! Schema::hasTable('banners')) {
            Schema::create('banners', function (Blueprint $table): void {
                $table->id();
                $table->string('title', 200);
                $table->string('subtitle', 300)->nullable();
                $table->string('image_url', 255);
                $table->string('link_url', 255)->nullable();
                $table->string('position', 30)->default('hero_slider');
                $table->string('badge_text', 60)->nullable();
                $table->string('bg_color', 20)->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->dateTime('start_at')->nullable();
                $table->dateTime('end_at')->nullable();
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at')->useCurrent();
                $table->index(['position', 'is_active', 'sort_order'], 'idx_banners_pos_active_sort');
            });
        }
    }

    /**
     * Hoàn tác migration bảng banners.
     */
    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};
