<?php

/**
 * INTEGRATION TEST SUITE FOR BROWNFIELD MODE
 *
 * This script runs 5 integration tests to verify the complete Brown Field implementation
 */

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Support\Facades\Http;

// Bootstrap Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=============================================================\n";
echo "BROWNFIELD INTEGRATION TEST SUITE\n";
echo "=============================================================\n\n";

$results = [];

// ===========================================================================
// TEST 1: TI Service Standalone - Test BROWNFIELD endpoint directly
// ===========================================================================
echo "TEST 1: TI Service Standalone (BROWNFIELD endpoint)\n";
echo "-----------------------------------------------------------\n";

try {
    $tiServiceUrl = config('services.ti.base_url');

    if (empty($tiServiceUrl)) {
        throw new Exception('TI Service URL not configured');
    }

    echo "TI Service URL: {$tiServiceUrl}\n";

    // Create BROWNFIELD job
    $payload = [
        'mode' => 'BROWNFIELD',
        'seed' => [
            'text' => 'natural cosmetics',
            'locale' => 'en-US',
            'geo' => 'United States'
        ],
        'target_url' => 'https://example.com/natural-cosmetics',
        'options' => [
            'sources' => ['paa', 'related', 'autocomplete'],
            'paaDepth' => 1
        ],
        'metadata' => [
            'source' => 'integration_test'
        ]
    ];

    echo "Creating BROWNFIELD job...\n";
    $response = Http::timeout(30)->post($tiServiceUrl . '/v1/jobs', $payload);

    if (!$response->successful()) {
        throw new Exception("TI Service error: " . $response->status() . " - " . $response->body());
    }

    $data = $response->json();
    $jobId = $data['jobId'] ?? null;

    if (!$jobId) {
        throw new Exception("No jobId in response");
    }

    echo "✓ Job created: {$jobId}\n";
    echo "✓ Status: {$data['status']}\n";

    // Poll for completion (simplified - just check status endpoint works)
    echo "Checking job status endpoint...\n";
    $statusResponse = Http::timeout(10)->get($tiServiceUrl . '/v1/jobs/' . $jobId);

    if (!$statusResponse->successful()) {
        throw new Exception("Status check failed: " . $statusResponse->status());
    }

    $statusData = $statusResponse->json();
    echo "✓ Status endpoint working\n";
    echo "✓ Current status: {$statusData['status']}\n";

    $results['TEST 1'] = 'PASS';
    echo "\n✅ TEST 1: PASS\n\n";

} catch (Exception $e) {
    $results['TEST 1'] = 'FAIL';
    echo "\n❌ TEST 1: FAIL\n";
    echo "Error: " . $e->getMessage() . "\n\n";
}

// ===========================================================================
// TEST 2: BrownFieldAnalyzer - Test Laravel service wrapper
// ===========================================================================
echo "TEST 2: BrownFieldAnalyzer Service\n";
echo "-----------------------------------------------------------\n";

try {
    $analyzer = new App\Services\Analysis\BrownFieldAnalyzer();

    echo "Testing BrownFieldAnalyzer instantiation...\n";
    echo "✓ Service instantiated\n";

    $tiUrl = $analyzer->getTIServiceUrl();
    echo "✓ TI Service URL configured: {$tiUrl}\n";

    // Test poll config
    $analyzer->setPollConfig(5, 2);
    echo "✓ Poll configuration method works\n";

    $results['TEST 2'] = 'PASS';
    echo "\n✅ TEST 2: PASS\n\n";

} catch (Exception $e) {
    $results['TEST 2'] = 'FAIL';
    echo "\n❌ TEST 2: FAIL\n";
    echo "Error: " . $e->getMessage() . "\n\n";
}

// ===========================================================================
// TEST 3: AI Service - Test optimizeContent methods
// ===========================================================================
echo "TEST 3: AI Service optimizeContent()\n";
echo "-----------------------------------------------------------\n";

try {
    // Test both AI services
    $services = [
        'Claude' => new App\Services\ClaudeService(),
        'OpenAI' => new App\Services\OpenAIService(),
    ];

    foreach ($services as $name => $service) {
        echo "Testing {$name}Service...\n";

        // Check method exists
        if (!method_exists($service, 'optimizeContent')) {
            throw new Exception("{$name}Service missing optimizeContent() method");
        }
        echo "✓ optimizeContent() method exists\n";

        if (!method_exists($service, 'buildOptimizationPrompt')) {
            throw new Exception("{$name}Service missing buildOptimizationPrompt() method");
        }
        echo "✓ buildOptimizationPrompt() method exists\n";

        // Test prompt building (using reflection to call protected method)
        $reflection = new ReflectionClass($service);
        $method = $reflection->getMethod('buildOptimizationPrompt');
        $method->setAccessible(true);

        $testRequest = [
            'original_content' => '<h1>Test</h1><p>Original content here.</p>',
            'keyword' => 'test keyword',
            'recommendations' => [
                [
                    'priority' => 'HIGH',
                    'suggested_h2' => 'Test H2',
                    'action' => 'Add section about X',
                    'keywords' => ['keyword1', 'keyword2'],
                    'questions_to_answer' => ['What is X?'],
                    'estimated_words' => 200
                ]
            ]
        ];

        $prompt = $method->invoke($service, $testRequest);

        if (empty($prompt)) {
            throw new Exception("Generated prompt is empty");
        }

        if (!str_contains($prompt, 'ORIGINAL CONTENT')) {
            throw new Exception("Prompt missing original content section");
        }

        if (!str_contains($prompt, 'MISSING TOPICS')) {
            throw new Exception("Prompt missing recommendations section");
        }

        echo "✓ Prompt building works correctly\n";
        echo "✓ Prompt length: " . strlen($prompt) . " characters\n\n";
    }

    $results['TEST 3'] = 'PASS';
    echo "✅ TEST 3: PASS\n\n";

} catch (Exception $e) {
    $results['TEST 3'] = 'FAIL';
    echo "❌ TEST 3: FAIL\n";
    echo "Error: " . $e->getMessage() . "\n\n";
}

// ===========================================================================
// TEST 4: Complete Job Flow - Test ContentProcessingJob
// ===========================================================================
echo "TEST 4: ContentProcessingJob Flow\n";
echo "-----------------------------------------------------------\n";

try {
    // Test GREENFIELD factory method
    echo "Testing GREENFIELD factory method...\n";
    $greenJob = App\Jobs\ContentProcessingJob::forGeneration('test-job-123', 1);
    echo "✓ forGeneration() creates job\n";

    // Test BROWNFIELD factory method
    echo "Testing BROWNFIELD factory method...\n";
    $brownJob = App\Jobs\ContentProcessingJob::forOptimization(
        'test-job-456',
        'https://example.com/test',
        'test keyword'
    );
    echo "✓ forOptimization() creates job\n";

    // Verify job properties (using reflection)
    $reflection = new ReflectionClass($brownJob);
    $modeProperty = $reflection->getProperty('mode');
    $modeProperty->setAccessible(true);
    $mode = $modeProperty->getValue($brownJob);

    if ($mode !== 'optimize') {
        throw new Exception("Expected mode 'optimize', got '{$mode}'");
    }
    echo "✓ Job mode set correctly\n";

    $dataProperty = $reflection->getProperty('data');
    $dataProperty->setAccessible(true);
    $data = $dataProperty->getValue($brownJob);

    if (!isset($data['url']) || !isset($data['keyword'])) {
        throw new Exception("Job data missing required fields");
    }
    echo "✓ Job data structured correctly\n";

    $results['TEST 4'] = 'PASS';
    echo "\n✅ TEST 4: PASS\n\n";

} catch (Exception $e) {
    $results['TEST 4'] = 'FAIL';
    echo "\n❌ TEST 4: FAIL\n";
    echo "Error: " . $e->getMessage() . "\n\n";
}

// ===========================================================================
// TEST 5: Database Queries - Test GeneratedContent model methods
// ===========================================================================
echo "TEST 5: Database & Model Integration\n";
echo "-----------------------------------------------------------\n";

try {
    // Initialize tenant context
    tenancy()->initialize(tenant('id'));

    echo "Testing GeneratedContent model...\n";

    // Create test record
    $testContent = App\Models\GeneratedContent::create([
        'ti_job_id' => 'test-' . uniqid(),
        'slug' => 'test-slug-' . uniqid(),
        'title' => 'Test Title',
        'primary_keyword' => 'test keyword',
        'mode' => 'optimize',
        'source_type' => 'url',
        'source_value' => 'https://example.com/test',
        'original_content' => '<h1>Original</h1>',
        'content' => '<h1>Optimized</h1>',
        'status' => 'COMPLETE',
        'ai_metadata' => [
            'coverage_percentage' => 75.5,
            'clusters_present' => [1, 2, 3],
            'clusters_missing' => [4, 5],
            'recommendations' => ['rec1', 'rec2']
        ]
    ]);

    echo "✓ Test record created: ID {$testContent->id}\n";

    // Test helper methods
    if (!$testContent->isOptimized()) {
        throw new Exception("isOptimized() should return true");
    }
    echo "✓ isOptimized() works\n";

    if ($testContent->isGenerated()) {
        throw new Exception("isGenerated() should return false");
    }
    echo "✓ isGenerated() works\n";

    $coverage = $testContent->getCoverage();
    if ($coverage !== 75.5) {
        throw new Exception("getCoverage() returned {$coverage}, expected 75.5");
    }
    echo "✓ getCoverage() works\n";

    $clustersPresent = $testContent->getClustersPresent();
    if (count($clustersPresent) !== 3) {
        throw new Exception("getClustersPresent() count mismatch");
    }
    echo "✓ getClustersPresent() works\n";

    $clustersMissing = $testContent->getGaps();
    if (count($clustersMissing) !== 2) {
        throw new Exception("getGaps() count mismatch");
    }
    echo "✓ getGaps() works\n";

    $recommendations = $testContent->getRecommendations();
    if (count($recommendations) !== 2) {
        throw new Exception("getRecommendations() count mismatch");
    }
    echo "✓ getRecommendations() works\n";

    if (!$testContent->hasOptimizationData()) {
        throw new Exception("hasOptimizationData() should return true");
    }
    echo "✓ hasOptimizationData() works\n";

    // Clean up
    $testContent->delete();
    echo "✓ Test record deleted\n";

    $results['TEST 5'] = 'PASS';
    echo "\n✅ TEST 5: PASS\n\n";

} catch (Exception $e) {
    $results['TEST 5'] = 'FAIL';
    echo "\n❌ TEST 5: FAIL\n";
    echo "Error: " . $e->getMessage() . "\n\n";
}

// ===========================================================================
// SUMMARY
// ===========================================================================
echo "=============================================================\n";
echo "TEST SUMMARY\n";
echo "=============================================================\n";

$passCount = 0;
$failCount = 0;

foreach ($results as $test => $result) {
    $icon = $result === 'PASS' ? '✅' : '❌';
    echo "{$icon} {$test}: {$result}\n";

    if ($result === 'PASS') {
        $passCount++;
    } else {
        $failCount++;
    }
}

echo "\n";
echo "Total: " . count($results) . " tests\n";
echo "Passed: {$passCount}\n";
echo "Failed: {$failCount}\n";

if ($failCount === 0) {
    echo "\n🎉 ALL TESTS PASSED!\n";
    exit(0);
} else {
    echo "\n⚠️  SOME TESTS FAILED\n";
    exit(1);
}
