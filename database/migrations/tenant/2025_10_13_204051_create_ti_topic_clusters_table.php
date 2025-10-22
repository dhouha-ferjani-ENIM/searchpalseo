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
        Schema::create('ti_topic_clusters', function (Blueprint $table) {
            $table->id();
            $table->uuid('ti_job_id');
            $table->integer('cluster_id');
            $table->string('cluster_name');
            $table->text('cluster_description')->nullable();

            // Topic details
            $table->json('queries'); // Array of queries in this cluster
            $table->integer('query_count')->default(0);
            $table->enum('intent_type', ['informational', 'commercial', 'transactional', 'navigational', 'mixed'])->nullable();
            $table->integer('avg_search_volume')->default(0);
            $table->decimal('avg_keyword_difficulty', 5, 2)->default(0);

            // Content recommendations
            $table->enum('content_type', ['pillar', 'cluster', 'supporting'])->default('supporting');
            $table->integer('recommended_word_count')->nullable();
            $table->json('related_entities')->nullable();

            // Embedding storage (JSON for SQLite, will be vector type for PostgreSQL in production)
            $table->text('embedding')->nullable(); // Store as JSON string for SQLite

            // Metadata
            $table->json('metadata')->nullable();
            $table->timestamps();

            // Foreign keys
            $table->foreign('ti_job_id')->references('id')->on('ti_jobs')->cascadeOnDelete();

            // Indexes
            $table->index('ti_job_id');
            $table->index('cluster_id');
            $table->index('intent_type');
            $table->index('content_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ti_topic_clusters');
    }
};
