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
        Schema::create('ti_jobs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('website_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('tenant_users')->nullOnDelete();

            // Job configuration
            $table->enum('mode', ['GREENFIELD', 'BROWNFIELD']);
            $table->string('seed_text')->nullable();
            $table->string('locale', 10)->default('en-US');
            $table->string('geo', 10)->nullable();
            $table->string('domain')->nullable();
            $table->json('options')->nullable();

            // Status tracking
            $table->enum('status', ['QUEUED', 'RUNNING', 'COMPLETE', 'FAILED'])->default('QUEUED');
            $table->text('error')->nullable();

            // Results
            $table->json('summary')->nullable();
            $table->json('artifacts')->nullable();

            // Cost tracking
            $table->decimal('estimated_cost', 10, 4)->default(0);
            $table->decimal('actual_cost', 10, 4)->default(0);
            $table->integer('tokens_used')->default(0);
            $table->integer('dataforseo_credits_used')->default(0);

            // Timestamps
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('website_id');
            $table->index('user_id');
            $table->index('mode');
            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ti_jobs');
    }
};
