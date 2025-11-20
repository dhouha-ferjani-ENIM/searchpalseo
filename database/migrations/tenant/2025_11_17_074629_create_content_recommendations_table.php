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
        Schema::create('content_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('keyword_analysis_id')->constrained()->cascadeOnDelete();

            // Recommendation Type
            $table->enum('type', [
                'title',
                'meta_description',
                'h1',
                'h2_structure',
                'h3_structure',
                'word_count',
                'keyword_usage',
                'content_structure',
                'schema_markup',
                'other'
            ]);

            // Recommendation Details
            $table->string('title', 500); // Short title like "Optimize H1 Tag"
            $table->text('description'); // Detailed recommendation
            $table->text('current_pattern')->nullable(); // What competitors are doing
            $table->text('suggested_action'); // What user should do
            $table->json('examples')->nullable(); // Examples from competitors

            // Priority & Impact
            $table->enum('priority', ['high', 'medium', 'low'])->default('medium');
            $table->integer('impact_score')->default(0); // 1-100
            $table->text('reasoning')->nullable(); // Why this matters

            // Metrics
            $table->json('supporting_data')->nullable(); // Data backing the recommendation
            $table->integer('based_on_pages')->default(0); // How many competitor pages support this

            // Implementation
            $table->boolean('is_implemented')->default(false);
            $table->timestamp('implemented_at')->nullable();
            $table->text('implementation_notes')->nullable();

            $table->timestamps();

            // Indexes
            $table->index('keyword_analysis_id');
            $table->index('type');
            $table->index('priority');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('content_recommendations');
    }
};
