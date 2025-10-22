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
        Schema::create('ti_cost_metrics', function (Blueprint $table) {
            $table->id();
            $table->uuid('ti_job_id');
            $table->foreignId('user_id')->nullable()->constrained('tenant_users')->nullOnDelete();

            // Service identification
            $table->string('service_name', 50); // dataforseo, openai, storage, compute
            $table->string('sub_service', 100)->nullable(); // serp, paa, embedding, s3_upload
            $table->string('operation', 100)->nullable(); // get_serp, generate_embedding, etc

            // Usage metrics
            $table->integer('units_consumed')->default(0); // API calls, tokens, MB, etc
            $table->string('unit_type', 20)->nullable(); // calls, tokens, mb, minutes
            $table->decimal('cost_per_unit', 10, 6)->default(0);
            $table->decimal('total_cost', 10, 4)->default(0);

            // Request details
            $table->json('request_params')->nullable();
            $table->json('response_summary')->nullable();
            $table->enum('status', ['success', 'failed', 'partial'])->default('success');
            $table->text('error_message')->nullable();

            // Timing
            $table->integer('duration_ms')->nullable();
            $table->timestamp('executed_at')->useCurrent();

            $table->timestamps();

            // Foreign keys
            $table->foreign('ti_job_id')->references('id')->on('ti_jobs')->cascadeOnDelete();

            // Indexes
            $table->index('ti_job_id');
            $table->index('user_id');
            $table->index('service_name');
            $table->index('sub_service');
            $table->index('executed_at');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ti_cost_metrics');
    }
};
