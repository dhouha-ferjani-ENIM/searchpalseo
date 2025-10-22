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
        Schema::create('tenant_monthly_quotas', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->string('month', 7); // Format: YYYY-MM
            $table->decimal('total_spent', 10, 4)->default(0);
            $table->decimal('limit', 10, 4)->default(10.00); // $10 default limit
            $table->integer('jobs_count')->default(0);
            $table->integer('jobs_limit')->default(100);
            $table->enum('status', ['active', 'warning', 'exceeded', 'paused'])->default('active');
            $table->json('breakdown')->nullable(); // Service-wise breakdown
            $table->timestamp('warning_sent_at')->nullable();
            $table->timestamp('exceeded_at')->nullable();
            $table->timestamps();

            // Foreign keys
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();

            // Indexes
            $table->unique(['tenant_id', 'month']);
            $table->index('status');
            $table->index('month');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenant_monthly_quotas');
    }
};
