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
        Schema::create('api_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36)->nullable();
            $table->string('service', 50); // dataforseo, openai, etc.
            $table->string('endpoint', 255);
            $table->decimal('cost', 10, 4)->default(0);
            $table->json('request_data')->nullable();
            $table->json('response_data')->nullable();
            $table->string('status', 50)->default('completed');
            $table->text('error_message')->nullable();
            $table->timestamp('created_at')->useCurrent();

            // Foreign keys
            $table->foreign('tenant_id')->references('id')->on('tenants')->nullOnDelete();

            // Indexes
            $table->index('tenant_id');
            $table->index('service');
            $table->index('created_at');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_usage_logs');
    }
};
