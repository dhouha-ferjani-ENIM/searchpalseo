<?php

namespace App\Services\Analysis;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class BrownFieldAnalyzer
{
    protected string $tiServiceUrl;
    protected string $apiKey;
    protected int $maxPollAttempts = 60; // 60 attempts * 5 seconds = 5 minutes max
    protected int $pollIntervalSeconds = 5;

    public function __construct()
    {
        $this->tiServiceUrl = config('services.ti.base_url');
        $this->apiKey = config('services.ti.api_key');

        if (empty($this->tiServiceUrl)) {
            throw new Exception('TI Service URL not configured. Set TI_BASE_URL in .env');
        }

        if (empty($this->apiKey)) {
            throw new Exception('TI API Key not configured. Set TI_API_KEY in .env');
        }
    }

    /**
     * Analyze existing content for optimization opportunities
     *
     * @param string $url The target URL to analyze
     * @param string $keyword The primary keyword/topic
     * @param string $location Location name (e.g., "France")
     * @param string $locale Locale code (e.g., "fr-FR")
     * @return array Analysis results with gaps and recommendations
     * @throws Exception
     */
    public function analyze(
        string $url,
        string $keyword,
        string $location = 'United States',
        string $locale = 'en-US'
    ): array {
        Log::info('BrownFieldAnalyzer: Starting analysis', [
            'url' => $url,
            'keyword' => $keyword,
            'location' => $location
        ]);

        try {
            // Step 1: Create TI job with BROWNFIELD mode
            $jobId = $this->createTIJob($url, $keyword, $location, $locale);

            Log::info('BrownFieldAnalyzer: TI job created', ['job_id' => $jobId]);

            // Step 2: Poll for job completion
            $result = $this->pollForResults($jobId);

            Log::info('BrownFieldAnalyzer: Analysis completed', [
                'job_id' => $jobId,
                'coverage' => $result['summary']['coverage_percentage'] ?? 'N/A'
            ]);

            return $result;

        } catch (Exception $e) {
            Log::error('BrownFieldAnalyzer: Analysis failed', [
                'url' => $url,
                'keyword' => $keyword,
                'error' => $e->getMessage()
            ]);

            throw new Exception("Brown field analysis failed: " . $e->getMessage());
        }
    }

    /**
     * Create a TI job in BROWNFIELD mode
     *
     * @throws Exception
     */
    protected function createTIJob(
        string $url,
        string $keyword,
        string $location,
        string $locale
    ): string {
        $endpoint = $this->tiServiceUrl . '/v1/jobs';

        // Extract language code from locale (e.g., "fr-FR" -> "fr")
        $localeparts = explode('-', $locale);
        $language = $localeparts[0];

        $payload = [
            'mode' => 'BROWNFIELD',
            'seed' => [
                'text' => $keyword,
                'locale' => $locale,
                'geo' => $location
            ],
            'target_url' => $url,
            'options' => [
                'sources' => ['paa', 'related', 'autocomplete'],
                'paaDepth' => 2
            ],
            'metadata' => [
                'source' => 'laravel',
                'created_at' => now()->toIso8601String()
            ]
        ];

        Log::debug('BrownFieldAnalyzer: Calling TI Service', [
            'endpoint' => $endpoint,
            'payload' => $payload
        ]);

        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                ])
                ->post($endpoint, $payload);

            if (!$response->successful()) {
                throw new Exception(
                    "TI Service returned error: " . $response->status() . " - " . $response->body()
                );
            }

            $data = $response->json();

            if (empty($data['jobId'])) {
                throw new Exception("TI Service response missing jobId");
            }

            return $data['jobId'];

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            throw new Exception("Cannot connect to TI Service at {$endpoint}. Is it running?");
        }
    }

    /**
     * Poll TI Service for job completion
     *
     * @param string $jobId
     * @return array Job results
     * @throws Exception
     */
    public function pollForResults(string $jobId): array
    {
        $endpoint = $this->tiServiceUrl . '/v1/jobs/' . $jobId;
        $attempts = 0;

        Log::info('BrownFieldAnalyzer: Starting to poll for results', [
            'job_id' => $jobId,
            'max_attempts' => $this->maxPollAttempts,
            'interval' => $this->pollIntervalSeconds
        ]);

        while ($attempts < $this->maxPollAttempts) {
            $attempts++;

            try {
                $response = Http::timeout(10)
                    ->withHeaders([
                        'Authorization' => 'Bearer ' . $this->apiKey,
                    ])
                    ->get($endpoint);

                if (!$response->successful()) {
                    throw new Exception("TI Service status check failed: " . $response->status());
                }

                $job = $response->json();
                $status = $job['status'] ?? 'UNKNOWN';

                Log::debug('BrownFieldAnalyzer: Poll attempt', [
                    'attempt' => $attempts,
                    'status' => $status
                ]);

                // Job completed successfully
                if ($status === 'COMPLETE') {
                    return $this->processCompletedJob($job);
                }

                // Job failed
                if ($status === 'FAILED') {
                    $error = $job['error'] ?? 'Unknown error';
                    throw new Exception("TI job failed: {$error}");
                }

                // Job still running - wait and retry
                if ($status === 'RUNNING' || $status === 'QUEUED') {
                    sleep($this->pollIntervalSeconds);
                    continue;
                }

                // Unknown status
                throw new Exception("Unknown job status: {$status}");

            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                throw new Exception("Lost connection to TI Service during polling");
            }
        }

        // Timeout reached
        throw new Exception(
            "TI job timeout: Job did not complete within " .
            ($this->maxPollAttempts * $this->pollIntervalSeconds) . " seconds"
        );
    }

    /**
     * Process completed job and download artifacts
     *
     * @param array $job Job data from TI Service
     * @return array Processed results
     * @throws Exception
     */
    protected function processCompletedJob(array $job): array
    {
        // Extract artifacts
        $artifacts = $job['artifacts'] ?? [];

        if (empty($artifacts['optimizationReportUrl'])) {
            throw new Exception("Job completed but missing optimizationReportUrl");
        }

        // Download optimization report
        $reportUrl = $artifacts['optimizationReportUrl'];

        Log::info('BrownFieldAnalyzer: Downloading optimization report', [
            'url' => $reportUrl
        ]);

        try {
            // Note: reportUrl is a presigned MinIO URL, doesn't need API key
            // But adding it anyway for consistency - it won't hurt
            $response = Http::timeout(30)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                ])
                ->get($reportUrl);

            if (!$response->successful()) {
                throw new Exception("Failed to download optimization report: " . $response->status());
            }

            $report = $response->json();

            // Return structured result
            return [
                'job_id' => $job['jobId'],
                'mode' => 'BROWNFIELD',
                'status' => 'completed',
                'summary' => $job['summary'] ?? [],
                'user_analysis' => $report['user_analysis'] ?? [],
                'recommendations' => $report['recommendations'] ?? [],
                'clusters' => $report['clusters'] ?? [],
                'original_content' => $report['original_content'] ?? [],
                'cost' => $job['cost'] ?? 0,
                'dataforseo_credits_used' => $job['dataforseo_credits_used'] ?? 0,
            ];

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            throw new Exception("Failed to download optimization report from S3/MinIO");
        }
    }

    /**
     * Get TI Service base URL
     */
    public function getTIServiceUrl(): string
    {
        return $this->tiServiceUrl;
    }

    /**
     * Set custom polling configuration
     */
    public function setPollConfig(int $maxAttempts, int $intervalSeconds): self
    {
        $this->maxPollAttempts = $maxAttempts;
        $this->pollIntervalSeconds = $intervalSeconds;
        return $this;
    }
}
