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
        Schema::create('websites', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->string('slug', 255);
            $table->string('url', 500);
            $table->enum('type', ['content', 'ecommerce']);
            $table->string('sitemap_url', 500)->nullable();
            $table->string('robots_txt_url', 500)->nullable();

            // Integrations
            $table->string('gsc_property_id', 255)->nullable();
            $table->string('ga4_property_id', 255)->nullable();
            $table->string('dataforseo_task_id', 255)->nullable();

            // Language settings
            $table->string('default_language', 10)->default('en');
            $table->json('target_languages')->nullable();

            // Crawl settings
            $table->string('crawl_frequency', 20)->default('daily');
            $table->boolean('crawl_enabled')->default(true);
            $table->integer('max_pages_to_crawl')->default(500);
            $table->timestamp('last_crawled_at')->nullable();
            $table->timestamp('next_crawl_at')->nullable();

            // Metrics
            $table->integer('seo_health_score')->default(0);
            $table->integer('total_pages')->default(0);
            $table->integer('total_issues')->default(0);

            // Status
            $table->enum('status', ['active', 'paused', 'archived'])->default('active');

            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('slug');
            $table->index('url');
            $table->index('type');
            $table->index('status');
            $table->index('last_crawled_at');
            $table->index('seo_health_score');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('websites');
    }
};
