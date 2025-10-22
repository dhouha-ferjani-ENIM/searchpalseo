<?php

namespace App\Services\TopicalIntelligence;

use App\Models\TIJob;
use App\Models\TenantMonthlyQuota;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\Response;
use Exception;

class TIClient
{
    protected string $baseUrl;
    protected string $apiKey;
    protected int $timeout;

    public function __construct()
    {
        $this->baseUrl = config('services.ti.base_url');
        $this->apiKey = config('services.ti.api_key');
        $this->timeout = config('services.ti.timeout', 300);
    }

    /**
     * Create a new TI job
     *
     * @param array $payload Job configuration
     * @return array Response with jobId and status
     * @throws Exception
     */
    public function createJob(array $payload): array
    {
        // Check tenant quota before creating job
        $tenantId = tenant('id');
        if ($tenantId) {
            $quota = TenantMonthlyQuota::getOrCreateForTenant($tenantId);

            if ($quota->hasExceeded()) {
                throw new Exception("Monthly quota exceeded. Limit: $" . $quota->limit);
            }

            if ($quota->jobs_count >= $quota->jobs_limit) {
                throw new Exception("Monthly jobs limit exceeded. Limit: {$quota->jobs_limit} jobs");
            }
        }

        $startTime = microtime(true);

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout($this->timeout)
                ->post("{$this->baseUrl}/v1/jobs", $payload);

            $duration = (microtime(true) - $startTime) * 1000; // Convert to milliseconds

            if ($response->failed()) {
                Log::error('TI Job creation failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'payload' => $payload,
                ]);

                throw new Exception("Failed to create TI job: " . $response->body());
            }

            $data = $response->json();

            Log::info('TI Job created successfully', [
                'job_id' => $data['jobId'] ?? null,
                'duration_ms' => $duration,
            ]);

            return $data;
        } catch (Exception $e) {
            Log::error('TI Job creation exception', [
                'message' => $e->getMessage(),
                'payload' => $payload,
            ]);

            throw $e;
        }
    }

    /**
     * Get job status
     *
     * @param string $jobId
     * @return array Job details
     * @throws Exception
     */
    public function getJobStatus(string $jobId): array
    {
        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(30)
                ->get("{$this->baseUrl}/v1/jobs/{$jobId}");

            if ($response->failed()) {
                throw new Exception("Failed to get job status: " . $response->body());
            }

            return $response->json();
        } catch (Exception $e) {
            Log::error('Failed to get TI job status', [
                'job_id' => $jobId,
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Get signed URLs for job artifacts
     *
     * @param string $jobId
     * @return array Artifact URLs
     * @throws Exception
     */
    public function getArtifacts(string $jobId): array
    {
        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(30)
                ->get("{$this->baseUrl}/v1/jobs/{$jobId}/artifacts");

            if ($response->failed()) {
                throw new Exception("Failed to get artifacts: " . $response->body());
            }

            return $response->json();
        } catch (Exception $e) {
            Log::error('Failed to get TI job artifacts', [
                'job_id' => $jobId,
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Download artifact content
     *
     * @param string $url Signed S3 URL
     * @return string Content
     * @throws Exception
     */
    public function downloadArtifact(string $url): string
    {
        try {
            $response = Http::timeout(60)->get($url);

            if ($response->failed()) {
                throw new Exception("Failed to download artifact");
            }

            return $response->body();
        } catch (Exception $e) {
            Log::error('Failed to download artifact', [
                'url' => $url,
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Estimate cost for a job based on configuration
     *
     * @param string $mode GREENFIELD or BROWNFIELD
     * @param array $options Job options
     * @return float Estimated cost in USD
     */
    public function estimateJobCost(string $mode, array $options): float
    {
        $cost = 0.0;

        // Base SERP call
        $cost += 0.0006;

        // PAA calls
        $paaDepth = $options['paaDepth'] ?? 1;
        $estimatedPAACalls = pow(5, $paaDepth); // Rough estimate: 5 questions per level
        $cost += $estimatedPAACalls * 0.0006;

        // Related searches
        if (in_array('related', $options['sources'] ?? [])) {
            $cost += 5 * 0.0006; // Estimate 5 related search calls
        }

        // Autocomplete
        if (in_array('autocomplete', $options['sources'] ?? [])) {
            $cost += 3 * 0.0006; // Estimate 3 autocomplete calls
        }

        // Wikipedia/KG calls (minimal cost)
        $cost += 0.001;

        // OpenAI embeddings (if used) - estimate 500 queries * ~100 tokens each
        // At $0.0001 per 1K tokens = $0.005
        $cost += 0.005;

        // Brownfield adds website crawling costs
        if ($mode === 'BROWNFIELD') {
            $cost += 0.01; // Additional crawling/analysis
        }

        // Add 20% buffer for variations
        $cost *= 1.2;

        return round($cost, 4);
    }

    /**
     * Validate webhook signature
     *
     * @param string $payload Raw request body
     * @param string $signature Signature from header
     * @return bool
     */
    public function validateWebhookSignature(string $payload, string $signature): bool
    {
        $secret = config('services.ti.webhook_secret');
        $calculated = 'sha256=' . hash_hmac('sha256', $payload, $secret);

        return hash_equals($calculated, $signature);
    }

    /**
     * Check if TI service is available
     *
     * @return bool
     */
    public function isAvailable(): bool
    {
        try {
            $response = Http::timeout(5)->get("{$this->baseUrl}/health");
            return $response->successful();
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Get TI service version info
     *
     * @return array|null
     */
    public function getVersion(): ?array
    {
        try {
            $response = Http::timeout(5)->get("{$this->baseUrl}/version");
            return $response->successful() ? $response->json() : null;
        } catch (Exception $e) {
            return null;
        }
    }
}
