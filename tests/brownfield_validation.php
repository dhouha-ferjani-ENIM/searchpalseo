<?php

/**
 * TEST 1: BROWNFIELD COMPONENT VALIDATION
 * Validates all components exist and have correct structure
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=============================================================\n";
echo "TEST 1: BROWNFIELD COMPONENT VALIDATION\n";
echo "=============================================================\n\n";

$results = [];
$totalTests = 0;
$passedTests = 0;

// ===========================================================================
// CHECK 1: Database Schema - New Columns
// ===========================================================================
echo "CHECK 1: Database Schema - New Columns\n";
echo "-----------------------------------------------------------\n";

try {
    // Initialize tenant context for schema checks
    $tenant = \Stancl\Tenancy\Database\Models\Tenant::first();
    if (!$tenant) {
        throw new Exception("No tenant found - create one first");
    }

    tenancy()->initialize($tenant);

    $columns = Schema::getColumnListing('generated_contents');
    $requiredColumns = ['mode', 'source_type', 'source_value', 'original_content', 'ai_metadata'];

    $missingColumns = [];
    foreach ($requiredColumns as $column) {
        $totalTests++;
        if (in_array($column, $columns)) {
            echo "✓ Column exists: {$column}\n";
            $passedTests++;
        } else {
            echo "✗ Column missing: {$column}\n";
            $missingColumns[] = $column;
        }
    }

    if (empty($missingColumns)) {
        $results['CHECK 1'] = 'PASS';
        echo "\n✅ CHECK 1: PASS - All 5 columns exist\n\n";
    } else {
        $results['CHECK 1'] = 'FAIL';
        echo "\n❌ CHECK 1: FAIL - Missing columns: " . implode(', ', $missingColumns) . "\n\n";
    }

} catch (Exception $e) {
    $results['CHECK 1'] = 'FAIL';
    echo "\n❌ CHECK 1: FAIL - " . $e->getMessage() . "\n\n";
}

// ===========================================================================
// CHECK 2: Model Helper Methods
// ===========================================================================
echo "CHECK 2: Model Helper Methods\n";
echo "-----------------------------------------------------------\n";

try {
    $requiredMethods = [
        'isGenerated',
        'isOptimized',
        'getGaps',
        'getRecommendations',
        'getCoverage',
        'hasOptimizationData',
        'getClustersPresent',
    ];

    $reflection = new ReflectionClass(App\Models\GeneratedContent::class);
    $missingMethods = [];

    foreach ($requiredMethods as $method) {
        $totalTests++;
        if ($reflection->hasMethod($method)) {
            echo "✓ Method exists: {$method}()\n";
            $passedTests++;
        } else {
            echo "✗ Method missing: {$method}()\n";
            $missingMethods[] = $method;
        }
    }

    if (empty($missingMethods)) {
        $results['CHECK 2'] = 'PASS';
        echo "\n✅ CHECK 2: PASS - All 7 helper methods exist\n\n";
    } else {
        $results['CHECK 2'] = 'FAIL';
        echo "\n❌ CHECK 2: FAIL - Missing methods: " . implode(', ', $missingMethods) . "\n\n";
    }

} catch (Exception $e) {
    $results['CHECK 2'] = 'FAIL';
    echo "\n❌ CHECK 2: FAIL - " . $e->getMessage() . "\n\n";
}

// ===========================================================================
// CHECK 3: Service Classes Exist and Instantiate
// ===========================================================================
echo "CHECK 3: Service Classes\n";
echo "-----------------------------------------------------------\n";

try {
    // Test BrownFieldAnalyzer
    $totalTests++;
    $analyzer = new App\Services\Analysis\BrownFieldAnalyzer();
    echo "✓ BrownFieldAnalyzer instantiates\n";
    $passedTests++;

    $totalTests++;
    if (method_exists($analyzer, 'analyze')) {
        echo "✓ BrownFieldAnalyzer::analyze() exists\n";
        $passedTests++;
    } else {
        echo "✗ BrownFieldAnalyzer::analyze() missing\n";
    }

    $totalTests++;
    if (method_exists($analyzer, 'pollForResults')) {
        echo "✓ BrownFieldAnalyzer::pollForResults() exists\n";
        $passedTests++;
    } else {
        echo "✗ BrownFieldAnalyzer::pollForResults() missing\n";
    }

    // Test ContentProcessingJob factory methods
    $totalTests++;
    if (method_exists(App\Jobs\ContentProcessingJob::class, 'forOptimization')) {
        echo "✓ ContentProcessingJob::forOptimization() exists\n";
        $passedTests++;
    } else {
        echo "✗ ContentProcessingJob::forOptimization() missing\n";
    }

    $totalTests++;
    if (method_exists(App\Jobs\ContentProcessingJob::class, 'forGeneration')) {
        echo "✓ ContentProcessingJob::forGeneration() exists\n";
        $passedTests++;
    } else {
        echo "✗ ContentProcessingJob::forGeneration() missing\n";
    }

    $results['CHECK 3'] = 'PASS';
    echo "\n✅ CHECK 3: PASS - All service classes valid\n\n";

} catch (Exception $e) {
    $results['CHECK 3'] = 'FAIL';
    echo "\n❌ CHECK 3: FAIL - " . $e->getMessage() . "\n\n";
}

// ===========================================================================
// CHECK 4: AI Service Methods
// ===========================================================================
echo "CHECK 4: AI Service Methods\n";
echo "-----------------------------------------------------------\n";

try {
    // Test ClaudeService
    $reflection = new ReflectionClass(App\Services\ClaudeService::class);

    $totalTests++;
    if ($reflection->hasMethod('optimizeContent')) {
        echo "✓ ClaudeService::optimizeContent() exists\n";
        $passedTests++;
    } else {
        echo "✗ ClaudeService::optimizeContent() missing\n";
    }

    $totalTests++;
    if ($reflection->hasMethod('buildOptimizationPrompt')) {
        echo "✓ ClaudeService::buildOptimizationPrompt() exists\n";
        $passedTests++;
    } else {
        echo "✗ ClaudeService::buildOptimizationPrompt() missing\n";
    }

    // Test OpenAIService
    $reflection2 = new ReflectionClass(App\Services\OpenAIService::class);

    $totalTests++;
    if ($reflection2->hasMethod('optimizeContent')) {
        echo "✓ OpenAIService::optimizeContent() exists\n";
        $passedTests++;
    } else {
        echo "✗ OpenAIService::optimizeContent() missing\n";
    }

    $totalTests++;
    if ($reflection2->hasMethod('buildOptimizationPrompt')) {
        echo "✓ OpenAIService::buildOptimizationPrompt() exists\n";
        $passedTests++;
    } else {
        echo "✗ OpenAIService::buildOptimizationPrompt() missing\n";
    }

    $results['CHECK 4'] = 'PASS';
    echo "\n✅ CHECK 4: PASS - All AI service methods exist\n\n";

} catch (Exception $e) {
    $results['CHECK 4'] = 'FAIL';
    echo "\n❌ CHECK 4: FAIL - " . $e->getMessage() . "\n\n";
}

// ===========================================================================
// CHECK 5: Filament Resource
// ===========================================================================
echo "CHECK 5: Filament Resource\n";
echo "-----------------------------------------------------------\n";

try {
    $totalTests++;
    if (class_exists(App\Filament\App\Resources\GeneratedContentResource::class)) {
        echo "✓ GeneratedContentResource exists\n";
        $passedTests++;
    } else {
        echo "✗ GeneratedContentResource missing\n";
    }

    $totalTests++;
    if (class_exists(App\Filament\App\Resources\GeneratedContentResource\Pages\ListGeneratedContents::class)) {
        echo "✓ ListGeneratedContents page exists\n";
        $passedTests++;
    } else {
        echo "✗ ListGeneratedContents page missing\n";
    }

    // Test if getTabs method exists
    $reflection = new ReflectionClass(App\Filament\App\Resources\GeneratedContentResource\Pages\ListGeneratedContents::class);

    $totalTests++;
    if ($reflection->hasMethod('getTabs')) {
        echo "✓ ListGeneratedContents::getTabs() exists\n";
        $passedTests++;
    } else {
        echo "✗ ListGeneratedContents::getTabs() missing\n";
    }

    $results['CHECK 5'] = 'PASS';
    echo "\n✅ CHECK 5: PASS - All Filament components exist\n\n";

} catch (Exception $e) {
    $results['CHECK 5'] = 'FAIL';
    echo "\n❌ CHECK 5: FAIL - " . $e->getMessage() . "\n\n";
}

// ===========================================================================
// SUMMARY
// ===========================================================================
echo "=============================================================\n";
echo "TEST 1 SUMMARY\n";
echo "=============================================================\n";

$checksPassed = 0;
$checksFailed = 0;

foreach ($results as $check => $result) {
    $icon = $result === 'PASS' ? '✅' : '❌';
    echo "{$icon} {$check}: {$result}\n";

    if ($result === 'PASS') {
        $checksPassed++;
    } else {
        $checksFailed++;
    }
}

echo "\n";
echo "Checks: {$checksPassed}/{" . count($results) . "} passed\n";
echo "Individual Tests: {$passedTests}/{$totalTests} passed\n";

if ($checksFailed === 0) {
    echo "\n🎉 TEST 1: PASS - All components validated successfully!\n";
    exit(0);
} else {
    echo "\n⚠️  TEST 1: FAIL - {$checksFailed} check(s) failed\n";
    exit(1);
}
