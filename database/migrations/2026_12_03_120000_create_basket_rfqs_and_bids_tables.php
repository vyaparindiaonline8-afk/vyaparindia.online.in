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
        if (!Schema::hasTable('basket_rfqs')) {
            Schema::create('basket_rfqs', function (Blueprint $table) {
                $table->id();
                $table->string('rfq_number')->unique();
                $table->unsignedBigInteger('buyer_user_id')->nullable()->index();
                $table->string('customer_name');
                $table->string('customer_phone', 25);
                $table->text('customer_address')->nullable();
                $table->string('city', 100)->nullable()->index();
                $table->string('pincode', 15)->nullable()->index();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->string('order_mode', 30)->default('nearest_express'); // nearest_express | reverse_bid
                $table->json('items');
                $table->decimal('reference_total', 12, 2)->default(0);
                $table->unsignedBigInteger('assigned_seller_id')->nullable()->index();
                $table->unsignedBigInteger('winning_bid_id')->nullable();
                $table->unsignedBigInteger('converted_order_id')->nullable();
                $table->string('status', 30)->default('open'); // open | bidding | accepted | dispatched | delivered | cancelled
                $table->timestamp('bidding_ends_at')->nullable();
                $table->timestamp('accepted_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('basket_bids')) {
            Schema::create('basket_bids', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('basket_rfq_id')->index();
                $table->unsignedBigInteger('seller_id')->index();
                $table->string('seller_store_name')->nullable();
                $table->decimal('distance_km', 8, 2)->nullable();
                $table->json('itemized_prices')->nullable();
                $table->decimal('base_total', 12, 2)->default(0);
                $table->decimal('extra_discount', 12, 2)->default(0);
                $table->decimal('delivery_charge', 10, 2)->default(0);
                $table->decimal('final_bid_amount', 12, 2)->default(0);
                $table->integer('delivery_eta_minutes')->default(45);
                $table->text('seller_note')->nullable();
                $table->string('status', 20)->default('pending'); // pending | won | rejected
                $table->timestamps();

                $table->foreign('basket_rfq_id')->references('id')->on('basket_rfqs')->onDelete('cascade');
                $table->foreign('seller_id')->references('id')->on('users')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('basket_bids');
        Schema::dropIfExists('basket_rfqs');
    }
};
