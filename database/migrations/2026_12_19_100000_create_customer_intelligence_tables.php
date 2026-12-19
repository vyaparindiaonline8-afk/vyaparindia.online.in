<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('visitor_profiles')) {
            Schema::create('visitor_profiles', function (Blueprint $table) {
                $table->id();
                $table->string('visitor_token', 64)->unique();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->json('preferred_categories')->nullable(); // {category_id: score}
                $table->json('preferred_colors')->nullable();     // {color_name: score}
                $table->json('preferred_brands')->nullable();     // {brand_name: score}
                $table->json('visited_shops')->nullable();        // [{seller_page_id, slug, title, count, last_at}]
                $table->json('recent_product_ids')->nullable();   // [product_id, ...]
                $table->json('recent_searches')->nullable();      // [query_string, ...]
                $table->json('wishlist_product_ids')->nullable(); // guest + user quick wishlist cache
                $table->string('last_city', 100)->nullable();
                $table->string('last_pincode', 15)->nullable();
                $table->timestamp('last_seen_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('customer_activity_logs')) {
            Schema::create('customer_activity_logs', function (Blueprint $table) {
                $table->id();
                $table->string('visitor_token', 64)->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('event_type', 40)->index(); // page_view | shop_visit | product_view | wishlist_add | cart_add | search
                $table->unsignedBigInteger('seller_page_id')->nullable()->index();
                $table->unsignedBigInteger('product_id')->nullable()->index();
                $table->unsignedBigInteger('category_id')->nullable()->index();
                $table->string('color', 50)->nullable()->index();
                $table->string('brand', 80)->nullable()->index();
                $table->string('url', 500)->nullable();
                $table->json('meta')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_activity_logs');
        Schema::dropIfExists('visitor_profiles');
    }
};
