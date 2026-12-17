<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user_wishlists')) {
            Schema::create('user_wishlists', static function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('variant_id')->nullable();
                $table->dateTime('created_at')->useCurrent();

                $table->unique(['user_id', 'product_id'], 'uq_user_wishlists_user_product');
                $table->index(['user_id', 'created_at'], 'idx_user_wishlists_user_created');
                $table->foreign('user_id', 'fk_user_wishlists_user')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('product_id', 'fk_user_wishlists_product')->references('id')->on('products')->onDelete('cascade');
                $table->foreign('variant_id', 'fk_user_wishlists_variant')->references('id')->on('product_variants');
            });
        }

        if (! Schema::hasTable('product_view_logs')) {
            Schema::create('product_view_logs', static function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('session_key', 128)->nullable();
                $table->dateTime('viewed_at')->useCurrent();

                $table->index(['user_id', 'viewed_at'], 'idx_product_view_logs_user_time');
                $table->index(['session_key', 'viewed_at'], 'idx_product_view_logs_session_time');
                $table->index(['product_id', 'viewed_at'], 'idx_product_view_logs_product_time');
                $table->foreign('product_id', 'fk_product_view_logs_product')->references('id')->on('products')->onDelete('cascade');
                $table->foreign('user_id', 'fk_product_view_logs_user')->references('id')->on('users')->onDelete('cascade');
            });
        }

        if (! Schema::hasTable('product_view_counters')) {
            Schema::create('product_view_counters', static function (Blueprint $table): void {
                $table->unsignedBigInteger('product_id')->primary();
                $table->unsignedBigInteger('view_count')->default(0);
                $table->dateTime('updated_at')->useCurrent();

                $table->index(['view_count'], 'idx_product_view_counters_count');
                $table->foreign('product_id', 'fk_product_view_counters_product')->references('id')->on('products')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_view_counters');
        Schema::dropIfExists('product_view_logs');
        Schema::dropIfExists('user_wishlists');
    }
};
