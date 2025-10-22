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
        Schema::create('ti_page_briefs', function (Blueprint $table) {
            $table->id();
            $table->uuid('ti_job_id');
            $table->foreignId('ti_topic_cluster_id')->nullable()->constrained()->nullOnDelete();

            // Page identification
            $table->string('target_url')->nullable();
            $table->string('target_slug')->nullable();
            $table->string('primary_keyword');
            $table->json('secondary_keywords')->nullable();
            $table->enum('page_type', ['NEW', 'REWRITE', 'UPDATE'])->default('NEW');

            // Content structure
            $table->string('h1_suggestion')->nullable();
            $table->json('h2_suggestions')->nullable(); // Array of H2 headings
            $table->json('h3_suggestions')->nullable(); // Nested under H2s
            $table->json('outline')->nullable(); // Full structured outline

            // SEO metadata
            $table->string('meta_title_suggestion')->nullable();
            $table->text('meta_description_suggestion')->nullable();

            // Content guidelines
            $table->integer('estimated_word_count')->nullable();
            $table->integer('min_word_count')->nullable();
            $table->integer('max_word_count')->nullable();
            $table->text('content_angle')->nullable();
            $table->json('must_cover_topics')->nullable();

            // Entity & semantic recommendations
            $table->json('entities_to_include')->nullable(); // Named entities
            $table->json('semantic_keywords')->nullable(); // LSI keywords
            $table->json('questions_to_answer')->nullable(); // PAA questions

            // Internal linking
            $table->json('internal_links_needed')->nullable(); // URLs to link to
            $table->integer('recommended_internal_links')->default(0);

            // Schema markup
            $table->string('schema_type')->nullable(); // Article, Product, FAQ, etc
            $table->json('schema_suggestions')->nullable();

            // Competitive analysis
            $table->json('competitor_urls')->nullable();
            $table->integer('avg_competitor_word_count')->nullable();
            $table->decimal('target_keyword_difficulty', 5, 2)->nullable();

            // Status
            $table->enum('status', ['DRAFT', 'READY', 'IN_PROGRESS', 'PUBLISHED'])->default('READY');
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Foreign keys
            $table->foreign('ti_job_id')->references('id')->on('ti_jobs')->cascadeOnDelete();

            // Indexes
            $table->index('ti_job_id');
            $table->index('ti_topic_cluster_id');
            $table->index('page_type');
            $table->index('status');
            $table->index('primary_keyword');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ti_page_briefs');
    }
};
