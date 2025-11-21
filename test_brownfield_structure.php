<?php

/**
 * BROWNFIELD STRUCTURE VALIDATION TEST
 * Tests code structure without requiring TI Service or API keys
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=============================================================\n";
echo "BROWNFIELD CODE STRUCTURE VALIDATION\n";
echo "=============================================================\n\n";

$results = [];

// ===========================================================================
// TEST 1: BrownFieldAnalyzer Class Structure
// ===========================================================================
echo "TEST 1: BrownFieldAnalyzer Class Structure\n";
echo "-----------------------------------------------------------\n";

try {
    $analyzer = new App\Services\Analysis\BrownFieldAnalyzer();
    echo "✓ Class instantiates\n";

    // Check methods exist
    $methods = get_class_methods($analyzer);
    $requiredMethods = ['analyze', 'pollForResults', 'getTIServiceUrl', 'setPollConfig'];

    foreach ($requiredMethods as $method) {
        if (!in_array($method, $methods)) {
            throw new Exception("Missing method: {$method}");
        }
        echo "✓ Method exists: {$method}()\n";
    }

    // Check configuration
    $url = $analyzer->getTIServiceUrl();
    echo "✓ TI Service URL: {$url}\n";

    // Test poll config
    $analyzer->setPollConfig(10, 3);
    echo "✓ Poll configuration works\n";

    $results['TEST 1'] = 'PASS';
    echo "\n✅ TEST 1: PASS\n\n";

} catch (Exception $e) {
    $results['TEST 1'] = 'FAIL';
    echo "\n❌ TEST 1: FAIL - " . $e->getMessage() . "\n\n";
}

// ===========================================================================
// TEST 2: AI Services - Method Existence
// ===========================================================================
echo "TEST 2: AI Services Structure\n";
echo "-----------------------------------------------------------\n";

try {
    echo "Testing ClaudeService...\n";

    // Use reflection to check methods without instantiating (avoids API key requirement)
    $reflection = new ReflectionClass(App\Services\ClaudeService::class);

    if (!$reflection->hasMethod('optimizeContent')) {
        throw new Exception("ClaudeService missing optimizeContent()");
    }
    echo "✓ optimizeContent() method exists\n";

    if (!$reflection->hasMethod('buildOptimizationPrompt')) {
        throw new Exception("ClaudeService missing buildOptimizationPrompt()");
    }
    echo "✓ buildOptimizationPrompt() method exists\n";

    // Verify buildOptimizationPrompt is protected (good encapsulation)
    $buildMethod = $reflection->getMethod('buildOptimizationPrompt');
    if (!$buildMethod->isProtected()) {
        echo "  ⚠ buildOptimizationPrompt() should be protected\n";
    } else {
        echo "✓ buildOptimizationPrompt() is protected\n";
    }

    echo "\nTesting OpenAIService...\n";
    $reflection2 = new ReflectionClass(App\Services\OpenAIService::class);

    if (!$reflection2->hasMethod('optimizeContent')) {
        throw new Exception("OpenAIService missing optimizeContent()");
    }
    echo "✓ optimizeContent() method exists\n";

    if (!$reflection2->hasMethod('buildOptimizationPrompt')) {
        throw new Exception("OpenAIService missing buildOptimizationPrompt()");
    }
    echo "✓ buildOptimizationPrompt() method exists\n";

    // Verify buildOptimizationPrompt is protected
    $buildMethod2 = $reflection2->getMethod('buildOptimizationPrompt');
    if (!$buildMethod2->isProtected()) {
        echo "  ⚠ buildOptimizationPrompt() should be protected\n";
    } else {
        echo "✓ buildOptimizationPrompt() is protected\n";
    }

    $results['TEST 2'] = 'PASS';
    echo "\n✅ TEST 2: PASS\n\n";

} catch (Exception $e) {
    $results['TEST 2'] = 'FAIL';
    echo "\n❌ TEST 2: FAIL - " . $e->getMessage() . "\n\n";
}

// ===========================================================================
// TEST 3: ContentProcessingJob Structure
// ===========================================================================
echo "TEST 3: ContentProcessingJob Structure\n";
echo "-----------------------------------------------------------\n";

try {
    // Test factory methods exist
    if (!method_exists(App\Jobs\ContentProcessingJob::class, 'forGeneration')) {
        throw new Exception("Missing forGeneration() factory method");
    }
    echo "✓ forGeneration() factory method exists\n";

    if (!method_exists(App\Jobs\ContentProcessingJob::class, 'forOptimization')) {
        throw new Exception("Missing forOptimization() factory method");
    }
    echo "✓ forOptimization() factory method exists\n";

    // Test GREENFIELD job creation
    $greenJob = App\Jobs\ContentProcessingJob::forGeneration('test-job-1', 1);
    echo "✓ GREENFIELD job created\n";

    // Test BROWNFIELD job creation
    $brownJob = App\Jobs\ContentProcessingJob::forOptimization(
        'test-job-2',
        'https://example.com/test',
        'test keyword'
    );
    echo "✓ BROWNFIELD job created\n";

    // Verify internal structure using reflection
    $reflection = new ReflectionClass($brownJob);

    $modeProperty = $reflection->getProperty('mode');
    $modeProperty->setAccessible(true);
    $mode = $modeProperty->getValue($brownJob);

    if ($mode !== 'optimize') {
        throw new Exception("Expected mode 'optimize', got '{$mode}'");
    }
    echo "✓ BROWNFIELD job mode = 'optimize'\n";

    $dataProperty = $reflection->getProperty('data');
    $dataProperty->setAccessible(true);
    $data = $dataProperty->getValue($brownJob);

    if (!isset($data['ti_job_id']) || !isset($data['url']) || !isset($data['keyword'])) {
        throw new Exception("BROWNFIELD job missing required data fields");
    }
    echo "✓ BROWNFIELD job data structure correct\n";

    // Verify GREENFIELD structure
    $modeGreen = $modeProperty->getValue($greenJob);
    if ($modeGreen !== 'generate') {
        throw new Exception("Expected GREENFIELD mode 'generate', got '{$modeGreen}'");
    }
    echo "✓ GREENFIELD job mode = 'generate'\n";

    $results['TEST 3'] = 'PASS';
    echo "\n✅ TEST 3: PASS\n\n";

} catch (Exception $e) {
    $results['TEST 3'] = 'FAIL';
    echo "\n❌ TEST 3: FAIL - " . $e->getMessage() . "\n\n";
}

// ===========================================================================
// TEST 4: Database Schema & Model
// ===========================================================================
echo "TEST 4: Database Schema & GeneratedContent Model\n";
echo "-----------------------------------------------------------\n";

try {
    // Try to initialize tenant, skip test if no tenant exists
    try {
        if (function_exists('tenant') && tenant('id')) {
            tenancy()->initialize(tenant('id'));
        }
    } catch (Exception $e) {
        // No tenant context available, skip this test
        throw new Exception("Skipped - No tenant context (normal in CLI)");
    }

    // Check columns exist
    $columns = Schema::getColumnListing('generated_contents');
    $requiredColumns = ['mode', 'source_type', 'source_value', 'original_content', 'ai_metadata'];

    foreach ($requiredColumns as $column) {
        if (!in_array($column, $columns)) {
            throw new Exception("Missing column: {$column}");
        }
        echo "✓ Column exists: {$column}\n";
    }

    // Test model methods
    $testContent = App\Models\GeneratedContent::create([
        'ti_job_id' => 'test-' . uniqid(),
        'slug' => 'test-' . uniqid(),
        'title' => 'Test',
        'primary_keyword' => 'test',
        'mode' => 'optimize',
        'source_type' => 'url',
        'source_value' => 'https://test.com',
        'original_content' => '<h1>Original</h1>',
        'content' => '<h1>Optimized</h1>',
        'status' => 'COMPLETE',
        'ai_metadata' => [
            'coverage_percentage' => 80.0,
            'clusters_present' => [1, 2],
            'clusters_missing' => [3],
            'recommendations' => ['rec1']
        ]
    ]);

    echo "✓ Test record created (ID: {$testContent->id})\n";

    // Test helper methods
    $methods = [
        'isOptimized' => true,
        'isGenerated' => false,
        'hasOptimizationData' => true,
    ];

    foreach ($methods as $method => $expected) {
        $result = $testContent->$method();
        if ($result !== $expected) {
            throw new Exception("{$method}() returned " . var_export($result, true) . ", expected " . var_export($expected, true));
        }
        echo "✓ {$method}() = " . var_export($expected, true) . "\n";
    }

    // Test data getters
    if ($testContent->getCoverage() !== 80.0) {
        throw new Exception("getCoverage() failed");
    }
    echo "✓ getCoverage() = 80.0\n";

    if (count($testContent->getClustersPresent()) !== 2) {
        throw new Exception("getClustersPresent() failed");
    }
    echo "✓ getClustersPresent() count = 2\n";

    if (count($testContent->getGaps()) !== 1) {
        throw new Exception("getGaps() failed");
    }
    echo "✓ getGaps() count = 1\n";

    if (count($testContent->getRecommendations()) !== 1) {
        throw new Exception("getRecommendations() failed");
    }
    echo "✓ getRecommendations() count = 1\n";

    // Clean up
    $testContent->delete();
    echo "✓ Test record deleted\n";

    $results['TEST 4'] = 'PASS';
    echo "\n✅ TEST 4: PASS\n\n";

} catch (Exception $e) {
    $results['TEST 4'] = 'FAIL';
    echo "\n❌ TEST 4: FAIL - " . $e->getMessage() . "\n\n";
}

// ===========================================================================
// TEST 5: File Existence Check
// ===========================================================================
echo "TEST 5: File Existence\n";
echo "-----------------------------------------------------------\n";

try {
    $files = [
        'app/Services/Analysis/BrownFieldAnalyzer.php',
        'app/Services/ClaudeService.php',
        'app/Services/OpenAIService.php',
        'app/Jobs/ContentProcessingJob.php',
        'app/Models/GeneratedContent.php',
        'database/migrations/2025_11_20_105050_add_unified_mode_support_to_generated_contents.php',
    ];

    foreach ($files as $file) {
        $path = __DIR__ . '/' . $file;
        if (!file_exists($path)) {
            throw new Exception("File not found: {$file}");
        }
        echo "✓ {$file}\n";
    }

    $results['TEST 5'] = 'PASS';
    echo "\n✅ TEST 5: PASS\n\n";

} catch (Exception $e) {
    $results['TEST 5'] = 'FAIL';
    echo "\n❌ TEST 5: FAIL - " . $e->getMessage() . "\n\n";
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
    echo "\n🎉 ALL STRUCTURE TESTS PASSED!\n";
    echo "\nNOTE: External service tests (TI Service, API calls) were skipped.\n";
    echo "These require running services and API keys in production.\n";
    exit(0);
} else {
    echo "\n⚠️  SOME TESTS FAILED\n";
    exit(1);
}
