<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "===========================================\n";
echo "BROWNFIELD End-to-End Test (Simplified)\n";
echo "===========================================\n\n";

// Step 1: Check existing records
echo "[1/6] Checking existing GeneratedContent records...\n";
$existingContent = App\Models\GeneratedContent::where('mode', 'optimize')->latest()->limit(3)->get();
echo "  Found " . $existingContent->count() . " BROWNFIELD records\n";

if ($existingContent->count() > 0) {
    foreach ($existingContent as $content) {
        echo "    - ID: {$content->id}, Job: {$content->ti_job_id}, Status: {$content->status}\n";
    }
}

// Step 2: Create a new BROWNFIELD test
echo "\n[2/6] Creating new BROWNFIELD content optimization request...\n";

$testUrl = 'https://en.wikipedia.org/wiki/Search_engine_optimization';
$testKeyword = 'SEO E2E Test ' . date('Y-m-d H:i:s');
$tiJobId = 'e2e-test-' . uniqid();

$newContent = App\Models\GeneratedContent::create([
    'ti_job_id' => $tiJobId,
    'page_brief_id' => null,
    'slug' => 'test-seo-' . time(),
    'title' => null,
    'meta_title' => null,
    'meta_description' => null,
    'primary_keyword' => $testKeyword,
    'content' => null,
    'original_content' => null,
    'word_count' => 0,
    'tokens_used' => 0,
    'generation_time' => 0,
    'status' => 'PENDING',
    'mode' => 'optimize',
    'source_type' => 'url',
    'source_value' => $testUrl,
]);

echo "  ✓ Created GeneratedContent record:\n";
echo "    - ID: {$newContent->id}\n";
echo "    - TI Job ID: {$tiJobId}\n";
echo "    - URL: {$testUrl}\n";
echo "    - Keyword: {$testKeyword}\n";
echo "    - Status: {$newContent->status}\n";

// Step 3: Queue the job
echo "\n[3/6] Dispatching ContentProcessingJob to queue...\n";
try {
    $job = App\Jobs\ContentProcessingJob::forOptimization($tiJobId, $testUrl, $testKeyword);
    dispatch($job);
    echo "  ✓ Job dispatched successfully\n";
} catch (\Exception $e) {
    echo "  ✗ Failed to dispatch job: {$e->getMessage()}\n";
    exit(1);
}

// Step 4: Wait for queue worker to pick it up
echo "\n[4/6] Waiting for queue worker to process job...\n";
sleep(3);
echo "  ✓ Queue worker should have picked up the job\n";

// Step 5: Monitor job progress
echo "\n[5/6] Monitoring job progress (max 180 seconds)...\n";
$startTime = time();
$maxWait = 180;
$lastStatus = 'PENDING';
$statusHistory = [];

while (time() - $startTime < $maxWait) {
    sleep(5);
    $newContent->refresh();
    $elapsed = time() - $startTime;

    if ($newContent->status !== $lastStatus) {
        $timestamp = date('H:i:s');
        echo "  [{$timestamp}] +{$elapsed}s: {$lastStatus} → {$newContent->status}\n";
        $statusHistory[] = "{$lastStatus} → {$newContent->status} ({$elapsed}s)";
        $lastStatus = $newContent->status;
    }

    if ($newContent->status === 'COMPLETE') {
        echo "  ✓ Job completed successfully after {$elapsed} seconds!\n";
        break;
    }

    if ($newContent->status === 'FAILED') {
        echo "  ✗ Job failed after {$elapsed} seconds\n";
        if ($newContent->error_message) {
            echo "  Error: {$newContent->error_message}\n";
        }
        break;
    }

    // Progress indicator every 30 seconds
    if ($elapsed > 0 && $elapsed % 30 === 0) {
        echo "  [{$timestamp}] Still processing... ({$elapsed}s elapsed, status: {$newContent->status})\n";
    }
}

$totalTime = time() - $startTime;

if (time() - $startTime >= $maxWait) {
    echo "  ⚠ Timeout reached after {$maxWait} seconds\n";
    echo "  Final status: {$newContent->status}\n";
}

// Step 6: Display final results
echo "\n[6/6] Final Results:\n";
echo "===========================================\n";
$newContent->refresh();

echo "Status: {$newContent->status}\n";
echo "Total Time: {$totalTime} seconds\n";
echo "Status History:\n";
foreach ($statusHistory as $history) {
    echo "  - {$history}\n";
}

echo "\nContent Details:\n";
echo "  Word Count: {$newContent->word_count}\n";
echo "  Tokens Used: {$newContent->tokens_used}\n";
echo "  Generation Time: {$newContent->generation_time}s\n";

if ($newContent->content) {
    $contentPreview = substr(strip_tags($newContent->content), 0, 200);
    echo "  Content Preview: " . trim($contentPreview) . "...\n";
} else {
    echo "  Content: (empty)\n";
}

if ($newContent->ai_metadata) {
    $metadata = is_array($newContent->ai_metadata) ? $newContent->ai_metadata : json_decode(json_encode($newContent->ai_metadata), true);
    echo "\nAI Metadata:\n";
    if (isset($metadata['coverage_percentage'])) {
        echo "  Coverage: {$metadata['coverage_percentage']}%\n";
    }
    if (isset($metadata['recommendations']) && is_array($metadata['recommendations'])) {
        echo "  Recommendations: " . count($metadata['recommendations']) . "\n";
        foreach (array_slice($metadata['recommendations'], 0, 2) as $i => $rec) {
            if (is_array($rec) && isset($rec['action'])) {
                echo "    " . ($i+1) . ". {$rec['action']}\n";
            }
        }
    }
    if (isset($metadata['clusters_missing'])) {
        echo "  Missing Clusters: {$metadata['clusters_missing']}\n";
    }
}

// Final verdict
echo "\n===========================================\n";
if ($newContent->status === 'COMPLETE') {
    echo "✓✓✓ END-TO-END TEST PASSED ✓✓✓\n";
    echo "===========================================\n";
    echo "\nThe BROWNFIELD feature is working correctly!\n\n";
    echo "Access the admin panel at:\n";
    echo "  http://localhost:8001/admin\n";
    echo "  http://localhost:8001/app\n\n";
    echo "Record ID: {$newContent->id}\n";
    exit(0);
} else {
    echo "✗✗✗ END-TO-END TEST FAILED ✗✗✗\n";
    echo "===========================================\n";
    echo "Final Status: {$newContent->status}\n";
    if ($newContent->error_message) {
        echo "Error: {$newContent->error_message}\n";
    }
    echo "\nPlease check the logs:\n";
    echo "  - Laravel Queue Worker logs\n";
    echo "  - Celery Worker logs\n";
    echo "  - TI Service logs\n";
    exit(1);
}
