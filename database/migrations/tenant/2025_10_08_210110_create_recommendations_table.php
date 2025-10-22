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
        Schema::create('recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seo_issue_id')->nullable()->constrained()->nullOnDelete();

            // Recommendation details
            $table->string('type', 50); // quick_win, strategic, technical
            $table->string('category', 50); // content, technical, seo, ux
            $table->string('title', 255);
            $table->text('description');
            $table->text('rationale')->nullable(); // Why this matters
            $table->text('implementation_guide')->nullable(); // How to implement

            // Priority & effort
            $table->enum('priority', ['high', 'medium', 'low'])->default('medium');
            $table->enum('effort', ['low', 'medium', 'high'])->nullable();
            $table->integer('estimated_impact_score')->default(0); // 0-100

            // AI-generated flag
            $table->boolean('ai_generated')->default(false);

            // Status tracking
            $table->enum('status', ['pending', 'accepted', 'in_progress', 'completed', 'rejected'])->default('pending');

            $table->timestamps();

            // Indexes
            $table->index('website_id');
            $table->index('type');
            $table->index('priority');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recommendations');
    }
};
