<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Initialize tenancy
tenancy()->initialize(\Stancl\Tenancy\Database\Models\Tenant::first());

// Get the job
$job = \App\Models\TIJob::where('id', '019a7ce8-b160-714b-b013-dff2e1711469')->first();

if (!$job) {
    echo "Job not found!" . PHP_EOL;
    exit(1);
}

echo "=== TI JOB E2E TEST RESULTS ===" . PHP_EOL;
echo "" . PHP_EOL;
echo "Job ID: " . $job->id . PHP_EOL;
echo "Status: " . $job->status . PHP_EOL;
echo "Mode: " . $job->mode . PHP_EOL;
echo "Seed Text: " . $job->seed_text . PHP_EOL;
echo "Locale: " . $job->locale . PHP_EOL;
echo "Geo: " . $job->geo . PHP_EOL;
echo "" . PHP_EOL;

echo "=== TIMING ===" . PHP_EOL;
echo "Queued At: " . $job->queued_at . PHP_EOL;
echo "Started At: " . ($job->started_at ?? 'N/A') . PHP_EOL;
echo "Completed At: " . ($job->completed_at ?? 'N/A') . PHP_EOL;
if ($job->completed_at && $job->queued_at) {
    echo "Total Processing Time: " . $job->completed_at->diffInSeconds($job->queued_at) . "s" . PHP_EOL;
}
echo "" . PHP_EOL;

echo "=== DATABASE RESULTS ===" . PHP_EOL;
echo "Topic Clusters (DB): " . $job->topicClusters()->count() . PHP_EOL;
echo "Page Briefs (DB): " . $job->pageBriefs()->count() . PHP_EOL;
echo "" . PHP_EOL;

echo "=== COST ===" . PHP_EOL;
echo "Estimated Cost: $" . ($job->estimated_cost ?? 0) . PHP_EOL;
echo "Actual Cost: $" . ($job->actual_cost ?? 0) . PHP_EOL;
echo "" . PHP_EOL;

if ($job->summary) {
    echo "=== SUMMARY (from artifacts) ===" . PHP_EOL;
    echo "Clusters: " . ($job->summary['clusters'] ?? 0) . PHP_EOL;
    echo "Pages New: " . ($job->summary['pagesNew'] ?? 0) . PHP_EOL;
    echo "Pages Rewrite: " . ($job->summary['pagesRewrite'] ?? 0) . PHP_EOL;
    echo "Cannibalized Queries: " . ($job->summary['cannibalizedQueries'] ?? 0) . PHP_EOL;
    echo "" . PHP_EOL;
}

if ($job->error) {
    echo "=== ERROR ===" . PHP_EOL;
    echo $job->error . PHP_EOL;
    echo "" . PHP_EOL;
}

if ($job->topicClusters()->count() > 0) {
    echo "=== TOP 5 CLUSTERS ===" . PHP_EOL;
    $job->topicClusters()->take(5)->get()->each(function($cluster) {
        echo "- " . $cluster->name . " (Size: " . $cluster->cluster_size . " queries)" . PHP_EOL;
    });
}
