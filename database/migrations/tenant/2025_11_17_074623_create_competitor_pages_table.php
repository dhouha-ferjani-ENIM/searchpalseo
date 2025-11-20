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
        Schema::create('competitor_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('keyword_analysis_id')->constrained()->cascadeOnDelete();

            // SERP Data
            $table->string('url', 500);
            $table->integer('serp_position'); // 1-10
            $table->string('domain')->nullable();
            $table->string('serp_title')->nullable();
            $table->text('serp_description')->nullable();

            // Scraping Status
            $table->enum('scrape_status', ['pending', 'success', 'failed', 'blocked'])->default('pending');
            $table->integer('http_status_code')->nullable();
            $table->text('scrape_error')->nullable();
            $table->timestamp('scraped_at')->nullable();

            // Extracted Content
            $table->string('title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('canonical_url', 500)->nullable();
            $table->string('h1')->nullable();
            $table->json('h2_headings')->nullable(); // Array of H2s
            $table->json('h3_headings')->nullable(); // Array of H3s
            $table->integer('h2_count')->default(0);
            $table->integer('h3_count')->default(0);

            // Content Analysis
            $table->integer('word_count')->default(0);
            $table->integer('keyword_mentions')->default(0);
            $table->decimal('keyword_density', 5, 2)->default(0); // Percentage
            $table->text('excerpt')->nullable(); // First 500 chars
            $table->json('images')->nullable(); // Array of image data
            $table->integer('image_count')->default(0);
            $table->integer('internal_links_count')->default(0);
            $table->integer('external_links_count')->default(0);

            // Schema & Technical
            $table->json('schema_types')->nullable(); // Array of detected schema types
            $table->boolean('has_faq')->default(false);
            $table->boolean('has_howto')->default(false);
            $table->boolean('is_https')->default(false);

            // Performance
            $table->integer('content_length')->nullable(); // Bytes
            $table->integer('scrape_duration')->nullable(); // Milliseconds

            $table->timestamps();

            // Indexes
            $table->index('keyword_analysis_id');
            $table->index('serp_position');
            $table->index('scrape_status');
            $table->index('domain');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('competitor_pages');
    }
};
