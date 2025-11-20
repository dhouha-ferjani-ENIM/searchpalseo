<?php

/**
 * TI Job End-to-End Test
 *
 * Tests the complete Topical Intelligence pipeline:
 * 1. Create a GREENFIELD TI job
 * 2. Monitor job progress
 * 3. Verify completion and results
 * 4. Check artifacts in storage
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Website;
use App\Models\TIJob;
use App\Services\TopicalIntelligence\JobOrchestrator;
use App\Services\TopicalIntelligence\TIClient;

// Colors for output
function green($text) { return "\033[32m{$text}\033[0m"; }
function red($text) { return "\033[31m{$text}\033[0m"; }
function yellow($text) { return "\033[33m{$text}\033[0m"; }
function blue($text) { return "\033[34m{$text}\033[0m"; }
function bold($text) { return "\033[1m{$text}\033[0m"; }

echo bold("╔════════════════════════════════════════════════════════════╗") . PHP_EOL;
echo bold("║         TI JOB END-TO-END TEST - PRIORITY 1               ║") . PHP_EOL;
echo bold("╚════════════════════════════════════════════════════════════╝") . PHP_EOL;
echo PHP_EOL;

// Initialize tenancy
$tenant = \Stancl\Tenancy\Database\Models\Tenant::first();
if (!$tenant) {
    echo red("❌ ERROR: No tenant found!") . PHP_EOL;
    exit(1);
}

tenancy()->initialize($tenant);
echo green("✓ Tenant initialized: {$tenant->id}") . PHP_EOL;
echo PHP_EOL;

// Step 1: Check TI Service availability
echo bold("📡 STEP 1: Checking TI Service Health") . PHP_EOL;
echo "─────────────────────────────────────────" . PHP_EOL;

$client = app(TIClient::class);

if (!$client->isAvailable()) {
    echo red("❌ TI Service is NOT available at " . config('services.ti.base_url')) . PHP_EOL;
    echo yellow("   Make sure ti-service is running on port 8000") . PHP_EOL;
    exit(1);
}

echo green("✓ TI Service is healthy") . PHP_EOL;

$version = $client->getVersion();
if ($version) {
    echo "  Version: {$version['version']}" . PHP_EOL;
    echo "  Embedding Model: {$version['embedding_model']}" . PHP_EOL;
}
echo PHP_EOL;

// Step 2: Select a website (optional for GREENFIELD)
echo bold("🌐 STEP 2: Selecting Website") . PHP_EOL;
echo "─────────────────────────────────────────" . PHP_EOL;

$website = Website::where('connection_verified', true)->first();
if ($website) {
    echo green("✓ Using website: {$website->name}") . PHP_EOL;
    echo "  URL: {$website->url}" . PHP_EOL;
    echo "  Type: {$website->type}" . PHP_EOL;
} else {
    echo yellow("⚠ No verified website found, proceeding without website association") . PHP_EOL;
}
echo PHP_EOL;

// Step 3: Create TI Job
echo bold("🚀 STEP 3: Creating TI Job") . PHP_EOL;
echo "─────────────────────────────────────────" . PHP_EOL;

$orchestrator = app(JobOrchestrator::class);

try {
    // Use a simple, fast seed keyword for testing
    $seedKeyword = 'natural cosmetics';
    echo "Seed keyword: " . blue($seedKeyword) . PHP_EOL;
    echo "Mode: GREENFIELD" . PHP_EOL;
    echo "Creating job..." . PHP_EOL;

    $job = $orchestrator->createGreenfieldJob(
        seedKeyword: $seedKeyword,
        locale: 'en-US',
        geo: null,
        options: [
            'sources' => ['paa', 'related', 'autocomplete'],
            'paaDepth' => 1,  // Keep it shallow for faster testing
            'cluster' => [
                'algo' => 'hdbscan',
                'minClusterSize' => 5,
            ],
        ],
        userId: null
    );

    echo green("✓ Job created successfully!") . PHP_EOL;
    echo "  Job ID: " . bold($job->id) . PHP_EOL;
    echo "  Status: {$job->status}" . PHP_EOL;
    echo "  Estimated Cost: $" . number_format($job->estimated_cost, 4) . PHP_EOL;
    echo "  Queued At: {$job->queued_at->format('Y-m-d H:i:s')}" . PHP_EOL;

} catch (Exception $e) {
    echo red("❌ Failed to create job: " . $e->getMessage()) . PHP_EOL;
    exit(1);
}
echo PHP_EOL;

// Step 4: Monitor job progress
echo bold("⏳ STEP 4: Monitoring Job Progress") . PHP_EOL;
echo "─────────────────────────────────────────" . PHP_EOL;
echo "Polling every 5 seconds (max 5 minutes)..." . PHP_EOL;
echo PHP_EOL;

$maxAttempts = 60; // 5 minutes with 5-second intervals
$attempt = 0;
$startTime = microtime(true);

while ($attempt < $maxAttempts) {
    $attempt++;
    $job->refresh();

    $elapsed = round(microtime(true) - $startTime, 1);
    echo "[{$elapsed}s] Status: " . yellow($job->status);

    if ($job->isComplete()) {
        echo " " . green("✓ COMPLETE") . PHP_EOL;
        break;
    } elseif ($job->isFailed()) {
        echo " " . red("✗ FAILED") . PHP_EOL;
        echo red("Error: " . ($job->error ?? 'Unknown error')) . PHP_EOL;
        exit(1);
    } elseif ($job->isRunning()) {
        echo " (processing...)" . PHP_EOL;
    } else {
        echo " (queued...)" . PHP_EOL;
    }

    sleep(5);
}

if (!$job->isComplete()) {
    echo red("❌ Job did not complete within 5 minutes") . PHP_EOL;
    echo yellow("   Current status: {$job->status}") . PHP_EOL;
    exit(1);
}

$totalDuration = round(microtime(true) - $startTime, 2);
echo PHP_EOL;
echo green("✓ Job completed in {$totalDuration} seconds") . PHP_EOL;
echo PHP_EOL;

// Step 5: Verify Results
echo bold("📊 STEP 5: Verifying Results") . PHP_EOL;
echo "─────────────────────────────────────────" . PHP_EOL;

$summary = $job->summary ?? [];
$artifacts = $job->artifacts ?? [];

echo "Summary:" . PHP_EOL;
echo "  • Clusters: " . green($summary['clusters'] ?? 0) . PHP_EOL;
echo "  • New Pages: " . green($summary['pagesNew'] ?? 0) . PHP_EOL;
echo "  • Pages to Rewrite: " . yellow($summary['pagesRewrite'] ?? 0) . PHP_EOL;
echo "  • Cannibalized Queries: " . ($summary['cannibalizedQueries'] ?? 0) . PHP_EOL;
echo PHP_EOL;

echo "Costs:" . PHP_EOL;
echo "  • Estimated: $" . number_format($job->estimated_cost, 4) . PHP_EOL;
echo "  • Actual: $" . number_format($job->actual_cost, 4) . PHP_EOL;
echo "  • DataForSEO Credits: " . ($job->dataforseo_credits_used ?? 0) . PHP_EOL;
echo PHP_EOL;

echo "Timing:" . PHP_EOL;
echo "  • Queued: {$job->queued_at->format('H:i:s')}" . PHP_EOL;
echo "  • Started: " . ($job->started_at ? $job->started_at->format('H:i:s') : 'N/A') . PHP_EOL;
echo "  • Completed: " . ($job->completed_at ? $job->completed_at->format('H:i:s') : 'N/A') . PHP_EOL;
echo "  • Duration: " . green($job->duration_human ?? 'N/A') . PHP_EOL;
echo PHP_EOL;

if (!empty($artifacts)) {
    echo "Artifacts:" . PHP_EOL;
    foreach ($artifacts as $key => $value) {
        echo "  • {$key}: " . (is_string($value) ? substr($value, 0, 60) . '...' : json_encode($value)) . PHP_EOL;
    }
    echo PHP_EOL;
}

// Step 6: Check database records
echo bold("💾 STEP 6: Checking Database Records") . PHP_EOL;
echo "─────────────────────────────────────────" . PHP_EOL;

$clustersCount = $job->topicClusters()->count();
$pageBriefsCount = $job->pageBriefs()->count();

echo "Database Records:" . PHP_EOL;
echo "  • Topic Clusters: " . green($clustersCount) . PHP_EOL;
echo "  • Page Briefs: " . green($pageBriefsCount) . PHP_EOL;
echo PHP_EOL;

if ($clustersCount > 0) {
    echo "Sample Topic Clusters:" . PHP_EOL;
    $sampleClusters = $job->topicClusters()->take(3)->get();
    foreach ($sampleClusters as $cluster) {
        echo "  📁 {$cluster->cluster_name}" . PHP_EOL;
        echo "     Queries: {$cluster->query_count}, Intent: {$cluster->intent_type}, Type: {$cluster->content_type}" . PHP_EOL;
    }
    echo PHP_EOL;
}

if ($pageBriefsCount > 0) {
    echo "Sample Page Briefs:" . PHP_EOL;
    $sampleBriefs = $job->pageBriefs()->take(3)->get();
    foreach ($sampleBriefs as $brief) {
        echo "  📄 {$brief->title}" . PHP_EOL;
        echo "     Slug: /{$brief->slug}, Priority: {$brief->priority}" . PHP_EOL;
    }
    echo PHP_EOL;
}

// Final Summary
echo bold("╔════════════════════════════════════════════════════════════╗") . PHP_EOL;
echo bold("║                    TEST RESULTS                            ║") . PHP_EOL;
echo bold("╚════════════════════════════════════════════════════════════╝") . PHP_EOL;
echo PHP_EOL;

$allChecks = [
    'TI Service Available' => $client->isAvailable(),
    'Job Created' => $job !== null,
    'Job Completed' => $job->isComplete(),
    'Has Summary' => !empty($summary),
    'Has Artifacts' => !empty($artifacts),
    'Clusters Persisted' => $clustersCount > 0,
    'Page Briefs Persisted' => $pageBriefsCount > 0,
    'Cost Calculated' => $job->actual_cost > 0,
];

$passedChecks = 0;
$totalChecks = count($allChecks);

foreach ($allChecks as $check => $passed) {
    $status = $passed ? green('✓ PASS') : red('✗ FAIL');
    echo "  {$status} - {$check}" . PHP_EOL;
    if ($passed) $passedChecks++;
}

echo PHP_EOL;
echo bold("Final Score: {$passedChecks}/{$totalChecks}") . PHP_EOL;
echo PHP_EOL;

if ($passedChecks === $totalChecks) {
    echo green("🎉 ALL TESTS PASSED! TI Pipeline is fully operational.") . PHP_EOL;
    echo green("   The end-to-end Topical Intelligence feature works correctly.") . PHP_EOL;
    exit(0);
} else {
    echo red("❌ SOME TESTS FAILED") . PHP_EOL;
    echo yellow("   Review the failed checks above and fix the issues.") . PHP_EOL;
    exit(1);
}
