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
        Schema::create('seo_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seo_issue_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category'); // technical, semantic, architectural, offsite
            $table->string('subcategory')->nullable();
            $table->string('priority')->default('medium'); // critical, high, medium, low (RAG)
            $table->string('title');
            $table->text('description');
            $table->json('action_steps')->nullable(); // Array of actionable steps
            $table->text('expected_impact')->nullable(); // What improvement to expect
            $table->string('estimated_effort')->default('medium'); // low, medium, high
            $table->json('knowledge_base_sources')->nullable(); // IDs of knowledge base entries used
            $table->boolean('rag_context_used')->default(false); // Whether customer RAG was used
            $table->string('status')->default('pending'); // pending, in_progress, completed, dismissed
            $table->json('metadata')->nullable(); // Additional context
            $table->timestamps();

            $table->index(['website_id', 'status']);
            $table->index('category');
            $table->index('priority');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seo_recommendations');
    }
};
