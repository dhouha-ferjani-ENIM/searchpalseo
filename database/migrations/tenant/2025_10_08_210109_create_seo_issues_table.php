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
        Schema::create('seo_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained()->cascadeOnDelete();
            $table->string('page_url', 1000)->nullable();

            // Issue classification
            $table->enum('severity', ['critical', 'warning', 'info']);
            $table->string('category', 50); // meta, content, technical, schema, links, performance
            $table->string('issue_type', 100); // missing_title, broken_link, etc.

            // Details
            $table->string('title', 255);
            $table->text('description');
            $table->text('recommendation');

            // Technical details
            $table->string('element_selector', 500)->nullable();
            $table->json('context')->nullable();

            // Resolution
            $table->enum('status', ['open', 'in_progress', 'resolved', 'ignored'])->default('open');
            $table->timestamp('resolved_at')->nullable();

            $table->timestamps();

            // Indexes
            $table->index('website_id');
            $table->index('severity');
            $table->index('category');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seo_issues');
    }
};
