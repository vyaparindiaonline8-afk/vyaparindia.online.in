<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Update SellerPage safely checking existing columns
        if (Schema::hasTable('seller_pages')) {
            $pageUpdates = ['page_title' => 'Ganesh Traders'];
            if (Schema::hasColumn('seller_pages', 'dealership_text')) {
                $pageUpdates['dealership_text'] = 'Authorized Plasto Tanks & Plumbing Solutions Distributor';
            }
            if (Schema::hasColumn('seller_pages', 'tagline')) {
                $pageUpdates['tagline'] = 'Plasto Tanks, UPVC, CPVC & SWR Plumbing Solutions at Factory Rates';
            }
            DB::table('seller_pages')
                ->where('slug', 'ganesh-tradersh')
                ->update($pageUpdates);
        }

        // 2. Update Users & SellerProfiles safely
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'business_name')) {
            DB::table('users')
                ->where('email', 'ankush.bani@gmail.com')
                ->update(['business_name' => 'Ganesh Traders']);
        }

        if (Schema::hasTable('seller_profiles')) {
            $profUpdates = [];
            if (Schema::hasColumn('seller_profiles', 'company_name')) {
                $profUpdates['company_name'] = 'Ganesh Traders';
            }
            if (Schema::hasColumn('seller_profiles', 'business_name')) {
                $profUpdates['business_name'] = 'Ganesh Traders';
            }
            if (!empty($profUpdates)) {
                DB::table('seller_profiles')
                    ->where('user_id', 8)
                    ->update($profUpdates);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
    }
};
