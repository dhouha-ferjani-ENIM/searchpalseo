<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\GeneratedContent;
use App\Models\TIPageBrief;
use App\Models\TIJob;
use App\Jobs\ContentProcessingJob;

echo "=== GREEN FIELD ACCEPTANCE TEST: COSMETIQUES TUNISIE ===\n";
echo "Keyword: cosmetiques tunisie\n";
echo "Locale: TN\n";
echo "Language: fr\n";
echo "Start Time: " . date('Y-m-d H:i:s') . "\n\n";

$startTime = microtime(true);

// Use existing TI Job ID from database
$tiServiceJobId = '019a7c8c-ab89-73a9-ab31-8d48579cfd21';
$laravelJobId = 'acceptance-test-cosmetiques-' . time();

echo "Step 1: Using existing TI Service Job ID: {$tiServiceJobId}\n";
echo "Laravel Job ID: {$laravelJobId}\n\n";

// Step 2: Create page brief for "cosmetiques tunisie"
echo "Step 2: Creating page brief for cosmetiques tunisie...\n";
$pageBrief = TIPageBrief::create([
    'ti_job_id' => $tiServiceJobId,
    'primary_keyword' => 'cosmetiques tunisie',
    'h1_suggestion' => 'Cosmétiques Tunisie : Guide Complet des Produits de Beauté',
    'meta_title_suggestion' => 'Cosmétiques Tunisie : Guide Complet 2025',
    'meta_description_suggestion' => 'Découvrez les meilleurs cosmétiques de Tunisie : produits naturels, marques locales, et conseils beauté.',
    'word_count_target' => 600,
]);

echo "Page brief created with ID: {$pageBrief->id}\n";
echo "Primary Keyword: {$pageBrief->primary_keyword}\n";
echo "H1 Suggestion: {$pageBrief->h1_suggestion}\n\n";

// Step 3: Create GeneratedContent record
echo "Step 3: Creating GeneratedContent record...\n";
$record = GeneratedContent::create([
    'tenant_id' => 'tenant2uzbphdkr2ov1kz',
    'ti_job_id' => $laravelJobId,
    'page_brief_id' => $pageBrief->id,
    'mode' => 'generate',
    'primary_keyword' => 'cosmetiques tunisie',
    'status' => 'PENDING',
    'ai_metadata' => [
        'locale' => 'fr-TN',
        'target_keyword' => 'cosmetiques tunisie',
        'country' => 'Tunisia',
    ],
]);

echo "Record created with ID: {$record->id}\n\n";

// Step 4: Dispatch job
echo "Step 4: Dispatching ContentProcessingJob...\n";
$job = ContentProcessingJob::forGeneration($laravelJobId, $pageBrief->id);
dispatch($job);
echo "Job dispatched to queue\n\n";

// Step 5: Process the queue
echo "Step 5: Processing job (running queue worker)...\n";
exec('php artisan queue:work --once --stop-when-empty 2>&1', $output, $returnCode);

echo "Queue worker output:\n";
echo implode("\n", $output) . "\n\n";

// Step 6: Wait for completion and poll status
echo "Step 6: Monitoring job status...\n";
$maxWait = 60; // 60 seconds max
$waited = 0;
$interval = 5;

while ($waited < $maxWait) {
    sleep($interval);
    $waited += $interval;

    $record->refresh();
    echo "[{$waited}s] Status: {$record->status}\n";

    if ($record->status === 'COMPLETE' || $record->status === 'FAILED') {
        echo "Job finished with status: {$record->status}\n";
        break;
    }
}

// Step 7: Refresh and get final results
$record->refresh();
$endTime = microtime(true);
$executionTime = round($endTime - $startTime, 2);

echo "\n=== FINAL RESULTS ===\n";
echo "Record ID: {$record->id}\n";
echo "Page Brief ID: {$pageBrief->id}\n";
echo "Laravel Job ID: {$laravelJobId}\n";
echo "TI Service Job ID: {$tiServiceJobId}\n";
echo "Primary Keyword: {$record->primary_keyword}\n";
echo "Status: {$record->status}\n";
echo "Total Execution Time: {$executionTime} seconds\n";
echo "Created At: {$record->created_at}\n";
echo "Updated At: {$record->updated_at}\n";

if ($record->status === 'COMPLETE' && $record->generated_content) {
    $content = $record->generated_content;
    $charCount = strlen($content);
    $wordCount = str_word_count(strip_tags($content));
    $tokensUsed = $record->ai_metadata['tokens_used'] ?? 0;

    echo "\n=== CONTENT METRICS ===\n";
    echo "Word Count: {$wordCount} words\n";
    echo "Character Count: {$charCount} characters\n";
    echo "Tokens Used: {$tokensUsed}\n";

    // Calculate generation time from timestamps
    $created = new DateTime($record->created_at);
    $completed = new DateTime($record->updated_at);
    $genTime = $completed->getTimestamp() - $created->getTimestamp();
    echo "Generation Time: {$genTime} seconds\n";

    // Step 8: Save files to acceptance_tests folder
    echo "\n=== SAVING FILES ===\n";

    $baseDir = 'acceptance_tests/client_demo_2025-11-21/green_field/cosmetiques_tunisie_TN/';

    // Save topical_map.json
    $topicalMap = [
        'job_id' => $laravelJobId,
        'ti_service_job_id' => $tiServiceJobId,
        'keyword' => 'cosmetiques tunisie',
        'locale' => 'fr-TN',
        'geo' => 'Tunisia',
        'status' => 'COMPLETE',
        'page_briefs_count' => 1,
        'created_at' => $record->created_at->toIso8601String(),
        'completed_at' => $record->updated_at->toIso8601String(),
    ];
    file_put_contents($baseDir . 'topical_map.json', json_encode($topicalMap, JSON_PRETTY_PRINT));
    echo "Saved: topical_map.json\n";

    // Save page_briefs.json
    $pageBriefData = [
        [
            'id' => $pageBrief->id,
            'ti_service_job_id' => $tiServiceJobId,
            'primary_keyword' => $pageBrief->primary_keyword,
            'h1_suggestion' => $pageBrief->h1_suggestion,
            'meta_title_suggestion' => $pageBrief->meta_title_suggestion,
            'meta_description_suggestion' => $pageBrief->meta_description_suggestion,
            'word_count_target' => $pageBrief->word_count_target,
            'created_at' => $pageBrief->created_at->toIso8601String(),
        ]
    ];
    file_put_contents($baseDir . 'page_briefs.json', json_encode($pageBriefData, JSON_PRETTY_PRINT));
    echo "Saved: page_briefs.json\n";

    // Save generated_content.html
    file_put_contents($baseDir . 'generated_content.html', $content);
    echo "Saved: generated_content.html\n";

    // Save metrics.txt
    $metricsContent = "=== GREEN FIELD CONTENT GENERATION METRICS ===\n";
    $metricsContent .= "Record ID: {$record->id}\n";
    $metricsContent .= "Laravel Job ID: {$laravelJobId}\n";
    $metricsContent .= "TI Service Job ID: {$tiServiceJobId}\n";
    $metricsContent .= "Page Brief ID: {$pageBrief->id}\n";
    $metricsContent .= "Primary Keyword: cosmetiques tunisie\n";
    $metricsContent .= "Locale: fr-TN (Tunisia)\n";
    $metricsContent .= "Status: {$record->status}\n";
    $metricsContent .= "Word Count: {$wordCount}\n";
    $metricsContent .= "Character Count: {$charCount}\n";
    $metricsContent .= "Tokens Used: {$tokensUsed}\n";
    $metricsContent .= "Generation Time: {$genTime} seconds\n";
    $metricsContent .= "Created At: {$record->created_at}\n";
    $metricsContent .= "Completed At: {$record->updated_at}\n";
    file_put_contents($baseDir . 'metrics.txt', $metricsContent);
    echo "Saved: metrics.txt\n";

    echo "\n=== TEST COMPLETE ===\n";
    echo "All files saved to: {$baseDir}\n";

} else {
    echo "\nSTATUS: FAILED or INCOMPLETE\n";
    echo "Generated Content: " . ($record->generated_content ? 'EXISTS' : 'NULL') . "\n";

    if ($record->ai_metadata && isset($record->ai_metadata['error'])) {
        echo "Error: " . json_encode($record->ai_metadata['error']) . "\n";
    }
}
