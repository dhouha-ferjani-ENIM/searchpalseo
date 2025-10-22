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
        Schema::table('websites', function (Blueprint $table) {
            // WordPress/WooCommerce REST API credentials
            $table->string('wp_rest_url', 500)->nullable()->after('url');
            $table->string('wp_username')->nullable()->after('wp_rest_url');
            $table->text('wp_app_password')->nullable()->after('wp_username');

            // WooCommerce API credentials
            $table->text('wc_consumer_key')->nullable()->after('wp_app_password');
            $table->text('wc_consumer_secret')->nullable()->after('wc_consumer_key');

            // Shopify credentials
            $table->string('shopify_store_url', 500)->nullable()->after('wc_consumer_secret');
            $table->text('shopify_access_token')->nullable()->after('shopify_store_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->dropColumn([
                'wp_rest_url',
                'wp_username',
                'wp_app_password',
                'wc_consumer_key',
                'wc_consumer_secret',
                'shopify_store_url',
                'shopify_access_token',
            ]);
        });
    }
};
