<?php

namespace App\Console\Commands;

use App\Models\TIJob;
use App\Models\TITopicCluster;
use App\Models\TIPageBrief;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class BackfillTIJobData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ti:backfill-job-data {job_id?} {--all}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Backfill topic clusters and page briefs from MinIO JSON files to database';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $jobId = $this->argument('job_id');
        $all = $this->option('all');

        if ($jobId) {
            $job = TIJob::find($jobId);
            if (!$job) {
                $this->error("Job {$jobId} not found");
                return 1;
            }
            $this->backfillJob($job);
        } elseif ($all) {
            $jobs = TIJob::where('status', 'COMPLETE')
                ->whereNotNull('artifacts')
                ->get();

            $this->info("Backfilling {$jobs->count()} completed jobs...");

            $progressBar = $this->output->createProgressBar($jobs->count());
            $progressBar->start();

            foreach ($jobs as $job) {
                $this->backfillJob($job);
                $progressBar->advance();
            }

            $progressBar->finish();
            $this->newLine();
            $this->info('Backfill completed successfully!');
        } else {
            $this->error('Please specify a job_id or use --all flag');
            return 1;
        }

        return 0;
    }

    /**
     * Backfill a single job
     */
    protected function backfillJob(TIJob $job): void
    {
        try {
            $disk = Storage::disk('minio');

            // Backfill clusters
            $clustersPath = "{$job->id}/clusters.json";
            if ($disk->exists($clustersPath)) {
                $clustersJson = $disk->get($clustersPath);
                $clustersData = json_decode($clustersJson, true);

                foreach ($clustersData['clusters'] ?? [] as $clusterData) {
                    TITopicCluster::updateOrCreate(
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

                $this->info("✓ Backfilled {$job->id}: " . count($clustersData['clusters'] ?? []) . " clusters");
            }

            // Backfill page briefs
            $iaPath = "{$job->id}/ia.json";
            if ($disk->exists($iaPath)) {
                $iaJson = $disk->get($iaPath);
                $iaData = json_decode($iaJson, true);

                $pages = $iaData['pages'] ?? $iaData['page_briefs'] ?? [];

                foreach ($pages as $pageData) {
                    TIPageBrief::updateOrCreate(
                        [
                            'ti_job_id' => $job->id,
                            'slug' => $pageData['slug'] ?? $pageData['url_slug'] ?? null,
                        ],
                        [
                            'ti_topic_cluster_id' => null,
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

                if (count($pages) > 0) {
                    $this->info("✓ Backfilled {$job->id}: " . count($pages) . " page briefs");
                }
            }
        } catch (\Exception $e) {
            $this->error("✗ Failed to backfill {$job->id}: " . $e->getMessage());
            Log::error('Backfill failed', [
                'job_id' => $job->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
