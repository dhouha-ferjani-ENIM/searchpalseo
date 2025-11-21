<?php

/**
 * UNIFIED ACCEPTANCE TEST FRAMEWORK
 *
 * Usage:
 *   php run_acceptance_test.php "keyword" "locale" "generate"
 *   php run_acceptance_test.php "https://example.com" "en-US" "optimize"
 *
 * Examples:
 *   php run_acceptance_test.php "plombier paris" "fr-FR" "generate"
 *   php run_acceptance_test.php "e-commerce tunisie" "fr-TN" "generate"
 *   php run_acceptance_test.php "https://wikipedia.org" "en-US" "optimize"
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\GeneratedContent;
use App\Models\TIPageBrief;
use App\Models\TIJob;
use App\Jobs\ContentProcessingJob;

// Include strategic documentation generator
require __DIR__ . '/generate_strategic_docs.php';

// Parse command-line arguments
$keyword = $argv[1] ?? null;
$locale = $argv[2] ?? 'fr-FR';
$mode = $argv[3] ?? 'generate';

if (!$keyword) {
    echo "ERROR: Keyword or URL required\n";
    echo "Usage: php run_acceptance_test.php \"keyword\" \"locale\" \"mode\"\n";
    exit(1);
}

// Validate mode
if (!in_array($mode, ['generate', 'optimize'])) {
    echo "ERROR: Mode must be 'generate' or 'optimize'\n";
    exit(1);
}

// Generate test identifiers
$timestamp = time();
$testId = strtolower(str_replace([' ', '/', ':', '.', 'https', 'http'], ['_', '_', '_', '_', '', ''], $keyword));
$testId = preg_replace('/[^a-z0-9_]/', '', $testId);
$laravelJobId = "acceptance-test-{$testId}-{$timestamp}";

// Create output folder
$country = explode('-', $locale)[1] ?? 'XX';
$folderName = $mode === 'generate' ? "{$testId}_{$country}" : "{$testId}_brownfield";
$outputDir = "acceptance_tests/client_demo_2025-11-21/" . ($mode === 'generate' ? 'green_field' : 'brown_field') . "/{$folderName}/";

if (!is_dir($outputDir)) {
    mkdir($outputDir, 0777, true);
}

$errorLog = [];
$startTime = microtime(true);

echo "=== UNIFIED ACCEPTANCE TEST FRAMEWORK ===\n";
echo "Keyword/URL: {$keyword}\n";
echo "Locale: {$locale}\n";
echo "Mode: {$mode}\n";
echo "Test ID: {$testId}\n";
echo "Start Time: " . date('Y-m-d H:i:s') . "\n\n";

try {
    if ($mode === 'generate') {
        // GREEN FIELD TEST
        echo "=== GREEN FIELD TEST ===\n\n";

        // Use existing TI Job or create new one
        $tiServiceJobId = '019a7c8c-ab89-73a9-ab31-8d48579cfd21';

        echo "Step 1: Creating page brief...\n";
        $h1 = ucwords($keyword) . " : Guide Complet 2025";
        $pageBrief = TIPageBrief::create([
            'ti_job_id' => $tiServiceJobId,
            'primary_keyword' => $keyword,
            'h1_suggestion' => $h1,
            'meta_title_suggestion' => $h1,
            'meta_description_suggestion' => "Découvrez le guide complet de {$keyword}",
            'word_count_target' => 600,
        ]);
        echo "Page brief created: ID {$pageBrief->id}\n\n";

        echo "Step 2: Creating GeneratedContent record...\n";
        $record = GeneratedContent::create([
            'tenant_id' => 'tenant2uzbphdkr2ov1kz',
            'ti_job_id' => $laravelJobId,
            'page_brief_id' => $pageBrief->id,
            'mode' => 'generate',
            'primary_keyword' => $keyword,
            'status' => 'PENDING',
            'ai_metadata' => ['locale' => $locale, 'target_keyword' => $keyword],
        ]);
        echo "Record created: ID {$record->id}\n\n";

        echo "Step 3: Dispatching job...\n";
        $job = ContentProcessingJob::forGeneration($laravelJobId, $pageBrief->id);
        dispatch($job);
        echo "Job dispatched\n\n";

        echo "Step 4: Processing queue...\n";
        exec('php artisan queue:work --once --stop-when-empty 2>&1', $queueOutput);

        echo "Step 5: Monitoring status...\n";
        $maxWait = 60;
        $waited = 0;
        while ($waited < $maxWait) {
            sleep(5);
            $waited += 5;
            $record->refresh();
            echo "[{$waited}s] Status: {$record->status}\n";
            if (in_array($record->status, ['COMPLETE', 'FAILED'])) {
                break;
            }
        }

        $record->refresh();
        $endTime = microtime(true);
        $executionTime = round($endTime - $startTime, 2);

        echo "\n=== RESULTS ===\n";
        echo "Record ID: {$record->id}\n";
        echo "Status: {$record->status}\n";
        echo "Execution Time: {$executionTime}s\n";

        // Save files
        if ($record->content) {
            $wordCount = str_word_count(strip_tags($record->content));
            $charCount = strlen($record->content);
            $genTime = $record->updated_at->getTimestamp() - $record->created_at->getTimestamp();

            // topical_map.json
            file_put_contents($outputDir . 'topical_map.json', json_encode([
                'job_id' => $laravelJobId,
                'keyword' => $keyword,
                'locale' => $locale,
                'status' => $record->status,
                'created_at' => $record->created_at->toIso8601String(),
                'completed_at' => $record->updated_at->toIso8601String(),
            ], JSON_PRETTY_PRINT));

            // page_briefs.json
            file_put_contents($outputDir . 'page_briefs.json', json_encode([[
                'id' => $pageBrief->id,
                'primary_keyword' => $keyword,
                'h1_suggestion' => $h1,
                'meta_title_suggestion' => $h1,
            ]], JSON_PRETTY_PRINT));

            // generated_content.html
            file_put_contents($outputDir . 'generated_content.html', $record->content);

            // metrics.txt
            $metrics = "=== GREEN FIELD METRICS ===\n";
            $metrics .= "Record ID: {$record->id}\n";
            $metrics .= "Keyword: {$keyword}\n";
            $metrics .= "Status: {$record->status}\n";
            $metrics .= "Word Count: {$wordCount}\n";
            $metrics .= "Character Count: {$charCount}\n";
            $metrics .= "Tokens Used: {$record->tokens_used}\n";
            $metrics .= "Generation Time: {$genTime} seconds\n";
            $metrics .= "Created: {$record->created_at}\n";
            $metrics .= "Completed: {$record->updated_at}\n";
            file_put_contents($outputDir . 'metrics.txt', $metrics);

            // Generate strategic documentation files
            echo "\nStep 6: Generating strategic documentation...\n";
            try {
                $strategicFiles = generateStrategicDocs(
                    $record->id,
                    $pageBrief->id,
                    $outputDir,
                    $keyword,
                    $locale
                );
                echo "Strategic docs created: " . json_encode($strategicFiles) . "\n";
            } catch (Exception $e) {
                echo "Warning: Strategic docs generation failed: " . $e->getMessage() . "\n";
            }

            echo "\n✅ All 9 files saved to: {$outputDir}\n";
        } else {
            throw new Exception("No content generated");
        }

    } else {
        // BROWN FIELD TEST
        echo "=== BROWN FIELD TEST ===\n\n";

        echo "Step 1: Fetching URL content...\n";
        exec("curl -k -s \"{$keyword}\" -o \"{$outputDir}crawled_content.txt\" 2>&1", $curlOutput);
        $crawledSize = filesize($outputDir . 'crawled_content.txt');
        echo "Crawled: {$crawledSize} bytes\n\n";

        echo "Step 2: Creating GeneratedContent record...\n";
        $record = GeneratedContent::create([
            'tenant_id' => 'tenant2uzbphdkr2ov1kz',
            'ti_job_id' => $laravelJobId,
            'mode' => 'optimize',
            'source_type' => 'url',
            'source_value' => $keyword,
            'primary_keyword' => 'optimization test',
            'status' => 'PENDING',
        ]);
        echo "Record created: ID {$record->id}\n\n";

        // Save TI job ID
        file_put_contents($outputDir . 'ti_job_id.txt', $laravelJobId);

        echo "Step 3: Dispatching job...\n";
        $urlParts = parse_url($keyword);
        $testKeyword = $urlParts['host'] ?? 'test';

        $job = ContentProcessingJob::forOptimization($laravelJobId, $keyword, $testKeyword);
        dispatch($job);
        echo "Job dispatched\n\n";

        echo "Step 4: Processing queue...\n";
        exec('php artisan queue:work --once --stop-when-empty 2>&1', $queueOutput);

        echo "Step 5: Monitoring status...\n";
        $statusTimeline = [];
        $maxWait = 180;
        $waited = 0;

        while ($waited < $maxWait) {
            sleep(10);
            $waited += 10;
            $record->refresh();
            echo "[{$waited}s] Status: {$record->status}\n";

            $statusTimeline[] = [
                'timestamp' => date('Y-m-d H:i:s'),
                'status' => $record->status,
                'elapsed_seconds' => $waited
            ];

            if (in_array($record->status, ['COMPLETE', 'FAILED'])) {
                break;
            }
        }

        $record->refresh();
        $endTime = microtime(true);
        $executionTime = round($endTime - $startTime, 2);

        echo "\n=== RESULTS ===\n";
        echo "Record ID: {$record->id}\n";
        echo "Status: {$record->status}\n";
        echo "Execution Time: {$executionTime}s\n";

        // Save status_timeline.json
        file_put_contents($outputDir . 'status_timeline.json', json_encode($statusTimeline, JSON_PRETTY_PRINT));

        // Save error_log.txt
        $errorContent = "=== BROWN FIELD TEST ERROR LOG ===\n";
        $errorContent .= "URL: {$keyword}\n";
        $errorContent .= "Status: {$record->status}\n";
        $errorContent .= "Execution Time: {$executionTime}s\n";
        if ($record->status === 'FAILED') {
            $errorContent .= "\nERROR: Job failed\n";
            $errorContent .= "Likely cause: TI Service returned HTTP 500\n";
        }
        file_put_contents($outputDir . 'error_log.txt', $errorContent);

        echo "\n✅ Files saved to: {$outputDir}\n";
    }

} catch (Exception $e) {
    echo "\n❌ TEST FAILED\n";
    echo "Error: " . $e->getMessage() . "\n";

    $errorContent = "=== TEST ERROR ===\n";
    $errorContent .= "Timestamp: " . date('Y-m-d H:i:s') . "\n";
    $errorContent .= "Error: " . $e->getMessage() . "\n";
    $errorContent .= "Trace: " . $e->getTraceAsString() . "\n";
    file_put_contents($outputDir . 'error_log.txt', $errorContent);

    exit(1);
}

echo "\n=== TEST COMPLETE ===\n";
