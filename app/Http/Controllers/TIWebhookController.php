<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateContentJob;
use App\Models\TIJob;
use App\Models\TenantMonthlyQuota;
use App\Services\TopicalIntelligence\TIClient;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class TIWebhookController extends Controller
{
    protected TIClient $client;

    public function __construct(TIClient $client)
    {
        $this->client = $client;
    }

    /**
     * Handle incoming webhook from TI microservice
     *
     * @param Request $request
     * @return Response
     */
    public function handle(Request $request): Response
    {
        // Get raw payload for signature verification
        $payload = $request->getContent();
        $signature = $request->header('X-TI-Signature');

        // Verify webhook signature
        if (!$signature || !$this->client->validateWebhookSignature($payload, $signature)) {
            Log::warning('Invalid TI webhook signature', [
                'signature' => $signature,
                'ip' => $request->ip(),
            ]);

            return response()->noContent(401);
        }

        // Parse JSON payload
        $data = $request->json()->all();

        // Validate required fields
        if (!isset($data['event'], $data['jobId'])) {
            Log::error('Invalid TI webhook payload', ['data' => $data]);
            return response()->noContent(400);
        }

        try {
            // Find the job
            $job = TIJob::find($data['jobId']);

            if (!$job) {
                Log::error('TI webhook for unknown job', ['job_id' => $data['jobId']]);
                return response()->noContent(404);
            }

            // Handle event
            switch ($data['event']) {
                case 'job.started':
                    $this->handleJobStarted($job, $data);
                    break;

                case 'job.completed':
                    $this->handleJobCompleted($job, $data);
                    break;

                case 'job.failed':
                    $this->handleJobFailed($job, $data);
                    break;

                default:
                    Log::warning('Unknown TI webhook event', [
                        'event' => $data['event'],
                        'job_id' => $job->id,
                    ]);
            }

            return response()->noContent(200);
        } catch (\Exception $e) {
            Log::error('Error processing TI webhook', [
                'job_id' => $data['jobId'] ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->noContent(500);
        }
    }

    /**
     * Handle job.started event
     *
     * @param TIJob $job
     * @param array $data
     * @return void
     */
    protected function handleJobStarted(TIJob $job, array $data): void
    {
        $job->markAsStarted();

        Log::info('TI job started', [
            'job_id' => $job->id,
            'mode' => $job->mode,
        ]);
    }

    /**
     * Handle job.completed event
     *
     * @param TIJob $job
     * @param array $data
     * @return void
     */
    protected function handleJobCompleted(TIJob $job, array $data): void
    {
        DB::transaction(function () use ($job, $data) {
            // Extract actual cost from metadata
            $actualCost = $data['cost'] ?? $job->estimated_cost;

            // Update job with results
            $job->markAsComplete(
                $data['summary'] ?? [],
                $data['artifacts'] ?? [],
                $actualCost
            );

            // Update tokens used if provided
            if (isset($data['tokens_used'])) {
                $job->tokens_used = $data['tokens_used'];
            }

            if (isset($data['dataforseo_credits_used'])) {
                $job->dataforseo_credits_used = $data['dataforseo_credits_used'];
            }

            $job->save();

            // Persist clusters and page briefs to database
            $this->persistJobData($job);

            // Dispatch content generation jobs for each page brief
            $pageBriefs = \App\Models\TIPageBrief::where('ti_job_id', $job->id)->get();

            foreach ($pageBriefs as $pageBrief) {
                GenerateContentJob::dispatch($job->id, $pageBrief->id);
            }

            Log::info('Content generation jobs dispatched', [
                'job_id' => $job->id,
                'page_briefs_count' => $pageBriefs->count(),
            ]);

            // Update tenant monthly quota
            $tenantId = $data['metadata']['tenant_id'] ?? tenant('id');
            if ($tenantId) {
                $quota = TenantMonthlyQuota::getOrCreateForTenant($tenantId);
                $quota->incrementUsage($actualCost, 'topical_intelligence');

                Log::info('Tenant quota updated', [
                    'tenant_id' => $tenantId,
                    'cost' => $actualCost,
                    'new_total' => $quota->total_spent,
                    'status' => $quota->status,
                ]);
            }

            Log::info('TI job completed', [
                'job_id' => $job->id,
                'actual_cost' => $actualCost,
                'summary' => $data['summary'] ?? null,
            ]);
        });
    }

    /**
     * Persist job data (clusters and page briefs) to database
     *
     * @param TIJob $job
     * @return void
     */
    protected function persistJobData(TIJob $job): void
    {
        try {
            // Fetch and persist clusters
            $disk = \Storage::disk('minio');
            $clustersPath = "{$job->id}/clusters.json";

            if ($disk->exists($clustersPath)) {
                $clustersJson = $disk->get($clustersPath);
                $clustersData = json_decode($clustersJson, true);

                foreach ($clustersData['clusters'] ?? [] as $clusterData) {
                    \App\Models\TITopicCluster::updateOrCreate(
                        [
                            'ti_job_id' => $job->id,
                            'cluster_id' => $clusterData['cluster_id'],
                        ],
                        [
                            'cluster_name' => $clusterData['cluster_name'] ?? "Cluster {$clusterData['cluster_id']}",
                            'cluster_description' => $clusterData['description'] ?? null,
                            'queries' => json_encode($clusterData['queries'] ?? []),
                            'query_count' => $clusterData['size'] ?? count($clusterData['queries'] ?? []),
                            'intent_type' => $clusterData['intent_type'] ?? null,
                            'avg_search_volume' => $clusterData['avg_search_volume'] ?? 0,
                            'avg_keyword_difficulty' => $clusterData['avg_keyword_difficulty'] ?? 0,
                            'content_type' => $clusterData['content_type'] ?? 'supporting',
                            'recommended_word_count' => $clusterData['recommended_word_count'] ?? null,
                            'related_entities' => isset($clusterData['related_entities']) ? json_encode($clusterData['related_entities']) : null,
                            'metadata' => isset($clusterData['metadata']) ? json_encode($clusterData['metadata']) : null,
                        ]
                    );
                }

                Log::info('Persisted topic clusters', [
                    'job_id' => $job->id,
                    'clusters_count' => count($clustersData['clusters'] ?? []),
                ]);
            }

            // Fetch and persist page briefs from ia.json
            $iaPath = "{$job->id}/ia.json";

            if ($disk->exists($iaPath)) {
                $iaJson = $disk->get($iaPath);
                $iaData = json_decode($iaJson, true);

                // Page briefs might be in 'pages' or 'page_briefs' key
                $pages = $iaData['pages'] ?? $iaData['page_briefs'] ?? [];

                foreach ($pages as $pageData) {
                    \App\Models\TIPageBrief::updateOrCreate(
                        [
                            'ti_job_id' => $job->id,
                            'slug' => $pageData['slug'] ?? $pageData['url_slug'] ?? null,
                        ],
                        [
                            'ti_topic_cluster_id' => null, // Will need to match by cluster_id if available
                            'title' => $pageData['title'] ?? $pageData['page_title'] ?? null,
                            'meta_description' => $pageData['meta_description'] ?? null,
                            'target_keywords' => isset($pageData['target_keywords']) ? json_encode($pageData['target_keywords']) : null,
                            'content_outline' => isset($pageData['content_outline']) ? json_encode($pageData['content_outline']) : null,
                            'word_count_min' => $pageData['word_count_min'] ?? null,
                            'word_count_max' => $pageData['word_count_max'] ?? null,
                            'internal_links' => isset($pageData['internal_links']) ? json_encode($pageData['internal_links']) : null,
                            'content_type' => $pageData['content_type'] ?? 'article',
                            'priority' => $pageData['priority'] ?? 'medium',
                            'metadata' => isset($pageData['metadata']) ? json_encode($pageData['metadata']) : json_encode($pageData),
                        ]
                    );
                }

                Log::info('Persisted page briefs', [
                    'job_id' => $job->id,
                    'pages_count' => count($pages),
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to persist job data to database', [
                'job_id' => $job->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    /**
     * Handle job.failed event
     *
     * @param TIJob $job
     * @param array $data
     * @return void
     */
    protected function handleJobFailed(TIJob $job, array $data): void
    {
        $error = $data['error'] ?? 'Unknown error';

        $job->markAsFailed($error);

        // Even for failed jobs, update cost if API calls were made
        if (isset($data['cost']) && $data['cost'] > 0) {
            $job->actual_cost = $data['cost'];
            $job->save();

            $tenantId = $data['metadata']['tenant_id'] ?? tenant('id');
            if ($tenantId) {
                $quota = TenantMonthlyQuota::getOrCreateForTenant($tenantId);
                $quota->incrementUsage($data['cost'], 'topical_intelligence');
            }
        }

        Log::error('TI job failed', [
            'job_id' => $job->id,
            'error' => $error,
        ]);
    }
}
