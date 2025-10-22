<?php

namespace App\Services\TopicalIntelligence;

use App\Models\TIJob;
use App\Models\TenantMonthlyQuota;
use App\Models\Website;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Exception;

class JobOrchestrator
{
    protected TIClient $client;

    public function __construct(TIClient $client)
    {
        $this->client = $client;
    }

    /**
     * Create and launch a new TI job
     *
     * @param string $mode GREENFIELD or BROWNFIELD
     * @param array $config Job configuration
     * @param int|null $websiteId Optional website association
     * @param int|null $userId User who created the job
     * @return TIJob
     * @throws Exception
     */
    public function createJob(
        string $mode,
        array $config,
        ?int $websiteId = null,
        ?int $userId = null
    ): TIJob {
        // Validate mode
        if (!in_array($mode, ['GREENFIELD', 'BROWNFIELD'])) {
            throw new Exception("Invalid mode: {$mode}");
        }

        // Validate website for BROWNFIELD mode
        if ($mode === 'BROWNFIELD' && !$websiteId) {
            throw new Exception("Website is required for BROWNFIELD mode");
        }

        $website = $websiteId ? Website::findOrFail($websiteId) : null;

        DB::beginTransaction();

        try {
            // Estimate cost
            $estimatedCost = $this->client->estimateJobCost($mode, $config['options'] ?? []);

            // Check quota
            $tenantId = tenant('id');
            if ($tenantId) {
                $quota = TenantMonthlyQuota::getOrCreateForTenant($tenantId);

                if ($quota->hasExceeded()) {
                    throw new Exception("Monthly quota exceeded");
                }

                // Check if estimated cost would exceed remaining budget
                if ($quota->getRemainingBudget() < $estimatedCost) {
                    throw new Exception(
                        "Insufficient budget. Estimated cost: $" . $estimatedCost .
                        ", Remaining: $" . $quota->getRemainingBudget()
                    );
                }
            }

            // Create job record
            $job = TIJob::create([
                'website_id' => $websiteId,
                'user_id' => $userId,
                'mode' => $mode,
                'seed_text' => $config['seed']['text'] ?? null,
                'locale' => $config['seed']['locale'] ?? 'en-US',
                'geo' => $config['seed']['geo'] ?? null,
                'domain' => $website?->url ?? $config['domain'] ?? null,
                'options' => $config['options'] ?? [],
                'status' => 'QUEUED',
                'estimated_cost' => $estimatedCost,
                'queued_at' => now(),
            ]);

            // Prepare payload for TI microservice
            $payload = [
                'jobId' => $job->id,  // Send Laravel job ID to TI service
                'mode' => $mode,
                'seed' => [
                    'text' => $config['seed']['text'] ?? null,
                    'locale' => $config['seed']['locale'] ?? 'en-US',
                    'geo' => $config['seed']['geo'] ?? null,
                ],
                'domain' => $website?->url ?? $config['domain'] ?? null,
                'options' => array_merge([
                    'sources' => ['paa', 'related', 'autocomplete', 'wiki', 'kg'],
                    'paaDepth' => 2,
                    'cluster' => [
                        'algo' => 'hdbscan',
                        'minClusterSize' => 6,
                    ],
                ], $config['options'] ?? []),
                'callbackUrl' => route('webhooks.ti'),
                'metadata' => [
                    'tenant_id' => $tenantId,
                    'user_id' => $userId,
                    'website_id' => $websiteId,
                ],
            ];

            // Send to TI microservice
            $response = $this->client->createJob($payload);

            // Update job with microservice job ID
            if ($job->id !== $response['jobId']) {
                Log::warning('TI Job ID mismatch', [
                    'local_id' => $job->id,
                    'remote_id' => $response['jobId'],
                ]);
            }

            DB::commit();

            Log::info('TI Job orchestrated successfully', [
                'job_id' => $job->id,
                'mode' => $mode,
                'estimated_cost' => $estimatedCost,
            ]);

            return $job->fresh();
        } catch (Exception $e) {
            DB::rollBack();

            Log::error('Failed to orchestrate TI job', [
                'mode' => $mode,
                'error' => $e->getMessage(),
                'config' => $config,
            ]);

            throw $e;
        }
    }

    /**
     * Create a GREENFIELD job for keyword research
     *
     * @param string $seedKeyword The seed keyword
     * @param string $locale Locale (e.g., 'en-US', 'fr-FR')
     * @param string|null $geo Geographic location code
     * @param array $options Additional options
     * @param int|null $userId User ID
     * @return TIJob
     */
    public function createGreenfieldJob(
        string $seedKeyword,
        string $locale = 'en-US',
        ?string $geo = null,
        array $options = [],
        ?int $userId = null
    ): TIJob {
        return $this->createJob(
            'GREENFIELD',
            [
                'seed' => [
                    'text' => $seedKeyword,
                    'locale' => $locale,
                    'geo' => $geo,
                ],
                'options' => $options,
            ],
            null,
            $userId
        );
    }

    /**
     * Create a BROWNFIELD job for existing website audit
     *
     * @param int $websiteId Website to audit
     * @param string|null $seedKeyword Optional seed keyword
     * @param array $options Additional options
     * @param int|null $userId User ID
     * @return TIJob
     */
    public function createBrownfieldJob(
        int $websiteId,
        ?string $seedKeyword = null,
        array $options = [],
        ?int $userId = null
    ): TIJob {
        $website = Website::findOrFail($websiteId);

        return $this->createJob(
            'BROWNFIELD',
            [
                'seed' => [
                    'text' => $seedKeyword ?? $website->name,
                    'locale' => $website->default_language ?? 'en-US',
                    'geo' => null,
                ],
                'domain' => $website->url,
                'options' => $options,
            ],
            $websiteId,
            $userId
        );
    }

    /**
     * Retry a failed job
     *
     * @param string $jobId UUID of the job to retry
     * @return TIJob New job instance
     * @throws Exception
     */
    public function retryJob(string $jobId): TIJob
    {
        $originalJob = TIJob::findOrFail($jobId);

        if (!$originalJob->isFailed()) {
            throw new Exception("Can only retry failed jobs");
        }

        return $this->createJob(
            $originalJob->mode,
            [
                'seed' => [
                    'text' => $originalJob->seed_text,
                    'locale' => $originalJob->locale,
                    'geo' => $originalJob->geo,
                ],
                'domain' => $originalJob->domain,
                'options' => $originalJob->options ?? [],
            ],
            $originalJob->website_id,
            $originalJob->user_id
        );
    }

    /**
     * Get job statistics for current tenant
     *
     * @return array
     */
    public function getStatistics(): array
    {
        $tenantId = tenant('id');
        $currentMonth = now()->format('Y-m');

        $quota = TenantMonthlyQuota::where('tenant_id', $tenantId)
            ->where('month', $currentMonth)
            ->first();

        $jobStats = TIJob::selectRaw('
                status,
                COUNT(*) as count,
                SUM(actual_cost) as total_cost
            ')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        return [
            'quota' => [
                'spent' => $quota?->total_spent ?? 0,
                'limit' => $quota?->limit ?? 10.00,
                'remaining' => $quota?->getRemainingBudget() ?? 10.00,
                'percentage' => $quota?->getUsagePercentage() ?? 0,
                'jobs_count' => $quota?->jobs_count ?? 0,
                'jobs_limit' => $quota?->jobs_limit ?? 100,
                'status' => $quota?->status ?? 'active',
            ],
            'jobs' => [
                'queued' => $jobStats->get('QUEUED')?->count ?? 0,
                'running' => $jobStats->get('RUNNING')?->count ?? 0,
                'complete' => $jobStats->get('COMPLETE')?->count ?? 0,
                'failed' => $jobStats->get('FAILED')?->count ?? 0,
            ],
            'costs' => [
                'complete' => (float) ($jobStats->get('COMPLETE')?->total_cost ?? 0),
                'failed' => (float) ($jobStats->get('FAILED')?->total_cost ?? 0),
            ],
        ];
    }
}
