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
        Schema::create('keyword_analyses', function (Blueprint $table) {
            $table->id();
            $table->string('keyword');
            $table->string('target_location')->default('United States'); // e.g., "United States"
            $table->string('language_code')->default('en'); // e.g., "en"
            $table->string('location_code')->nullable(); // DataForSEO location code

            // SERP Metadata
            $table->integer('total_results_scraped')->default(0);
            $table->integer('successful_scrapes')->default(0);
            $table->integer('failed_scrapes')->default(0);

            // Analysis Status
            $table->enum('status', ['pending', 'scraping', 'analyzing', 'completed', 'failed'])->default('pending');
            $table->text('error_message')->nullable();

            // Analysis Results (JSON)
            $table->json('patterns')->nullable(); // AI-detected patterns
            $table->json('recommendations')->nullable(); // Final recommendations

            // Aggregated Metrics
            $table->integer('avg_word_count')->nullable();
            $table->integer('min_word_count')->nullable();
            $table->integer('max_word_count')->nullable();
            $table->integer('avg_h2_count')->nullable();
            $table->integer('avg_h3_count')->nullable();
            $table->decimal('avg_keyword_density', 5, 2)->nullable();

            // Processing Times
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            // Cost Tracking
            $table->decimal('dataforseo_cost', 10, 4)->default(0);
            $table->decimal('scraping_cost', 10, 4)->default(0);
            $table->decimal('ai_cost', 10, 4)->default(0);
            $table->decimal('total_cost', 10, 4)->default(0);

            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('keyword');
            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('keyword_analyses');
    }
};
