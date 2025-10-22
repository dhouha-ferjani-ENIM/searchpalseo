<?php

namespace App\Jobs;

use App\Models\Website;
use App\Services\Audit\WebsiteAuditor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class AuditWebsiteJob implements ShouldQueue
{
    use Queueable;

    /**
     * The number of seconds the job can run before timing out.
     */
    public $timeout = 600; // 10 minutes

    /**
     * The number of times the job may be attempted.
     */
    public $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Website $website
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info('Starting website audit', [
            'website_id' => $this->website->id,
            'website_name' => $this->website->name,
        ]);

        // Update audit status to running
        $this->website->update([
            'audit_status' => 'running',
            'last_audit_started_at' => now(),
        ]);

        try {
            $auditor = new WebsiteAuditor();
            $result = $auditor->audit($this->website);

            // Update website with audit results
            $this->website->update([
                'audit_status' => 'completed',
                'last_audit_completed_at' => now(),
                'total_pages_audited' => $result['pages_audited'] ?? 0,
                'seo_health_score' => $result['seo_health_score'] ?? 0,
                'total_issues' => $result['total_issues'] ?? 0,
                'total_pages' => $result['total_pages'] ?? 0,
            ]);

            Log::info('Website audit completed successfully', [
                'website_id' => $this->website->id,
                'pages_audited' => $result['pages_audited'] ?? 0,
                'seo_health_score' => $result['seo_health_score'] ?? 0,
            ]);
        } catch (\Exception $e) {
            Log::error('Website audit failed', [
                'website_id' => $this->website->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $this->website->update([
                'audit_status' => 'failed',
            ]);

            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Website audit job failed permanently', [
            'website_id' => $this->website->id,
            'exception' => $exception->getMessage(),
        ]);

        $this->website->update([
            'audit_status' => 'failed',
        ]);
    }
}
