<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\GeneratedContent;
use App\Jobs\ContentProcessingJob;

echo "=== BROWN FIELD ACCEPTANCE TEST ===\n";
echo "URL: https://www.wikipedia.org\n";
echo "Keyword: encyclopedia\n";
echo "Start Time: " . date('Y-m-d H:i:s') . "\n\n";

$startTime = microtime(true);
$tiJobId = 'acceptance-test-bf-' . time();

// Step 1: Create GeneratedContent record
echo "Step 1: Creating GeneratedContent record...\n";
$record = GeneratedContent::create([
    'tenant_id' => 'tenant2uzbphdkr2ov1kz',
    'ti_job_id' => $tiJobId,
    'mode' => 'optimize',
    'source_type' => 'url',
    'source_value' => 'https://www.wikipedia.org',
    'primary_keyword' => 'encyclopedia',
    'status' => 'PENDING',
    'ai_metadata' => [
        'target_keyword' => 'encyclopedia',
        'locale' => 'en-US',
    ],
]);

echo "Record created with ID: {$record->id}\n";
echo "TI Job ID: {$tiJobId}\n\n";

// Save TI Job ID to file
$tiJobIdFile = 'acceptance_tests/client_demo_2025-11-21/brown_field/wikipedia_org/ti_job_id.txt';
file_put_contents($tiJobIdFile, $tiJobId);
echo "Saved TI Job ID to: {$tiJobIdFile}\n\n";

// Step 2: Dispatch job
echo "Step 2: Dispatching ContentProcessingJob for optimization...\n";
$job = ContentProcessingJob::forOptimization($tiJobId, 'https://www.wikipedia.org', 'encyclopedia');
dispatch($job);
echo "Job dispatched to queue\n\n";

// Step 3: Initialize status timeline
$statusTimeline = [
    [
        'timestamp' => date('Y-m-d H:i:s'),
        'status' => 'PENDING',
        'event' => 'Job dispatched to queue',
    ]
];

echo "Step 3: Processing job...\n";
echo "Running queue worker...\n";

// Process the queue
exec('php artisan queue:work --once --stop-when-empty 2>&1', $output, $returnCode);

// Refresh record
$record->refresh();

$statusTimeline[] = [
    'timestamp' => date('Y-m-d H:i:s'),
    'status' => $record->status,
    'event' => 'Queue worker completed',
];

echo "Queue worker output:\n";
echo implode("\n", $output) . "\n\n";

// Step 4: Check final status
echo "Step 4: Checking final status...\n";
$record->refresh();

echo "Final Status: {$record->status}\n";
echo "Updated At: {$record->updated_at}\n\n";

$statusTimeline[] = [
    'timestamp' => date('Y-m-d H:i:s'),
    'status' => $record->status,
    'event' => 'Final status check',
];

// Step 5: Collect metrics and errors
$endTime = microtime(true);
$executionTime = round($endTime - $startTime, 2);

$errorLog = [];
if ($record->status === 'FAILED') {
    echo "FAILURE DETECTED\n";

    // Get error details from logs
    $logFile = storage_path('logs/laravel.log');
    if (file_exists($logFile)) {
        $logs = file_get_contents($logFile);
        $recentLogs = array_slice(explode("\n", $logs), -200);

        foreach ($recentLogs as $line) {
            if (strpos($line, $tiJobId) !== false ||
                strpos($line, 'ContentProcessingJob') !== false ||
                strpos($line, 'ERROR') !== false ||
                strpos($line, 'TI Service') !== false) {
                $errorLog[] = $line;
            }
        }
    }

    if ($record->ai_metadata && isset($record->ai_metadata['error'])) {
        $errorLog[] = "\n=== ERROR FROM AI METADATA ===";
        $errorLog[] = json_encode($record->ai_metadata['error'], JSON_PRETTY_PRINT);
    }
}

// Save status timeline
$statusTimelineFile = 'acceptance_tests/client_demo_2025-11-21/brown_field/wikipedia_org/status_timeline.json';
file_put_contents($statusTimelineFile, json_encode($statusTimeline, JSON_PRETTY_PRINT));
echo "Saved status timeline to: {$statusTimelineFile}\n";

// Save error log
$errorLogFile = 'acceptance_tests/client_demo_2025-11-21/brown_field/wikipedia_org/error_log.txt';
$errorContent = "=== BROWN FIELD ACCEPTANCE TEST ERROR LOG ===\n";
$errorContent .= "Record ID: {$record->id}\n";
$errorContent .= "TI Job ID: {$tiJobId}\n";
$errorContent .= "URL: https://www.wikipedia.org\n";
$errorContent .= "Keyword: encyclopedia\n";
$errorContent .= "Final Status: {$record->status}\n";
$errorContent .= "Execution Time: {$executionTime} seconds\n";
$errorContent .= "Created At: {$record->created_at}\n";
$errorContent .= "Updated At: {$record->updated_at}\n\n";

if (!empty($errorLog)) {
    $errorContent .= "=== ERROR DETAILS ===\n";
    $errorContent .= implode("\n", $errorLog) . "\n";
} else {
    $errorContent .= "No specific errors logged (check TI Service)\n";
}

file_put_contents($errorLogFile, $errorContent);
echo "Saved error log to: {$errorLogFile}\n\n";

// Step 6: Print final metrics
echo "=== FINAL METRICS ===\n";
echo "Record ID: {$record->id}\n";
echo "TI Job ID: {$tiJobId}\n";
echo "URL: https://www.wikipedia.org\n";
echo "Keyword: encyclopedia\n";
echo "Status: {$record->status}\n";
echo "Execution Time: {$executionTime} seconds\n";
echo "Created At: {$record->created_at}\n";
echo "Updated At: {$record->updated_at}\n";

if ($record->optimized_content) {
    $charCount = strlen($record->optimized_content);
    $wordCount = str_word_count(strip_tags($record->optimized_content));
    echo "Optimized Content Length: {$charCount} characters\n";
    echo "Word Count: {$wordCount} words\n";
} else {
    echo "Optimized Content: NULL (job failed)\n";
}

echo "\n=== TEST COMPLETE ===\n";
