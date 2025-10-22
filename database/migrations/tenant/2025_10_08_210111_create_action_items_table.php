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
        Schema::create('action_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recommendation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('seo_issue_id')->nullable()->constrained()->nullOnDelete();

            // Action details
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->enum('type', ['fix_issue', 'implement_recommendation', 'custom']);

            // Assignment
            $table->bigInteger('assigned_to')->unsigned()->nullable(); // User ID from central
            $table->timestamp('due_date')->nullable();

            // Status tracking
            $table->enum('status', ['todo', 'in_progress', 'completed', 'blocked'])->default('todo');
            $table->enum('priority', ['urgent', 'high', 'medium', 'low'])->default('medium');

            // Completion tracking
            $table->timestamp('completed_at')->nullable();
            $table->text('completion_notes')->nullable();

            $table->timestamps();

            // Indexes
            $table->index('website_id');
            $table->index('assigned_to');
            $table->index('status');
            $table->index('priority');
            $table->index('due_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('action_items');
    }
};
