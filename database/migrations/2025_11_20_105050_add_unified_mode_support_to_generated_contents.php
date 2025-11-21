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
        Schema::table('generated_contents', function (Blueprint $table) {
            // Add mode column after status (generate vs optimize)
            $table->string('mode', 20)->default('generate')->after('status');

            // Add source tracking columns
            $table->string('source_type', 20)->nullable()->after('mode');
            $table->text('source_value')->nullable()->after('source_type');

            // Add original content storage (for optimize mode)
            $table->text('original_content')->nullable()->after('content');

            // Add AI metadata (clusters, gaps, recommendations)
            $table->json('ai_metadata')->nullable()->after('tokens_used');

            // Add indexes for performance
            $table->index('mode');
            $table->index('source_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('generated_contents', function (Blueprint $table) {
            // Drop indexes first
            $table->dropIndex(['mode']);
            $table->dropIndex(['source_type']);

            // Drop columns
            $table->dropColumn([
                'mode',
                'source_type',
                'source_value',
                'original_content',
                'ai_metadata'
            ]);
        });
    }
};
