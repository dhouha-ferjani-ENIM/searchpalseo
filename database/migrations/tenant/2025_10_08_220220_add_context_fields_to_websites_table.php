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
        Schema::table('websites', function (Blueprint $table) {
            // RAG Context - Business/brand context for AI recommendations
            $table->text('business_context')->nullable()->after('status');
            $table->text('brand_voice')->nullable()->after('business_context');
            $table->text('target_audience')->nullable()->after('brand_voice');
            $table->text('seo_goals')->nullable()->after('target_audience');

            // Platform connection status
            $table->boolean('connection_verified')->default(false)->after('seo_goals');
            $table->timestamp('last_connection_check')->nullable()->after('connection_verified');
            $table->text('connection_error')->nullable()->after('last_connection_check');

            // Audit status tracking
            $table->string('audit_status')->default('pending')->after('connection_error'); // pending, running, completed, failed
            $table->timestamp('last_audit_started_at')->nullable()->after('audit_status');
            $table->timestamp('last_audit_completed_at')->nullable()->after('last_audit_started_at');
            $table->integer('total_pages_audited')->default(0)->after('last_audit_completed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->dropColumn([
                'business_context',
                'brand_voice',
                'target_audience',
                'seo_goals',
                'connection_verified',
                'last_connection_check',
                'connection_error',
                'audit_status',
                'last_audit_started_at',
                'last_audit_completed_at',
                'total_pages_audited',
            ]);
        });
    }
};
