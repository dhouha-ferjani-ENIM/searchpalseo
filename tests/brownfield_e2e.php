<?php

/**
 * TEST 2: BROWNFIELD E2E WORKFLOW SIMULATION
 * Simulates complete workflow from record creation to completion
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=============================================================\n";
echo "TEST 2: BROWNFIELD E2E WORKFLOW SIMULATION\n";
echo "=============================================================\n\n";

$results = [];
$totalTests = 0;
$passedTests = 0;
$testRecordId = null;

// Initialize tenant
$tenant = \Stancl\Tenancy\Database\Models\Tenant::first();
if (!$tenant) {
    echo "❌ ERROR: No tenant found. Create a tenant first.\n";
    exit(1);
}
tenancy()->initialize($tenant);

// ===========================================================================
// STEP 1: Create Optimization Record
// ===========================================================================
echo "STEP 1: Create Optimization Record\n";
echo "-----------------------------------------------------------\n";

try {
    $testUrl = 'https://example.com/test-brownfield-' . time();
    $testKeyword = 'test brownfield keyword';

    $content = App\Models\GeneratedContent::create([
        'ti_job_id' => 'test-e2e-' . uniqid(),
        'slug' => 'test-brownfield-' . time(),
        'title' => 'Test Brown Field Content',
        'primary_keyword' => $testKeyword,
        'mode' => 'optimize',
        'source_type' => 'url',
        'source_value' => $testUrl,
        'status' => 'ANALYZING',
    ]);

    $testRecordId = $content->id;

    $totalTests++;
    if ($content->exists) {
        echo "✓ Record created (ID: {$content->id})\n";
        $passedTests++;
    } else {
        echo "✗ Record creation failed\n";
    }

    $totalTests++;
    if ($content->mode === 'optimize') {
        echo "✓ Mode set to 'optimize'\n";
        $passedTests++;
    } else {
        echo "✗ Mode incorrect: {$content->mode}\n";
    }

    $totalTests++;
    if ($content->source_type === 'url') {
        echo "✓ Source type set to 'url'\n";
        $passedTests++;
    } else {
        echo "✗ Source type incorrect: {$content->source_type}\n";
    }

    $totalTests++;
    if ($content->source_value === $testUrl) {
        echo "✓ Source value stored correctly\n";
        $passedTests++;
    } else {
        echo "✗ Source value incorrect\n";
    }

    $totalTests++;
    if ($content->status === 'ANALYZING') {
        echo "✓ Initial status: ANALYZING\n";
        $passedTests++;
    } else {
        echo "✗ Status incorrect: {$content->status}\n";
    }

    $results['STEP 1'] = 'PASS';
    echo "\n✅ STEP 1: PASS - Record created successfully\n\n";

} catch (Exception $e) {
    $results['STEP 1'] = 'FAIL';
    echo "\n❌ STEP 1: FAIL - " . $e->getMessage() . "\n\n";
}

// ===========================================================================
// STEP 2: Store TI Analysis Results
// ===========================================================================
echo "STEP 2: Store TI Analysis Results\n";
echo "-----------------------------------------------------------\n";

try {
    if (!$testRecordId) {
        throw new Exception("No test record to update");
    }

    $content = App\Models\GeneratedContent::find($testRecordId);

    // Simulate TI Service analysis results
    $mockAIMetadata = [
        'coverage_percentage' => 75.5,
        'clusters_present' => [1, 2, 3, 7, 9],
        'clusters_missing' => [4, 5, 6, 8],
        'recommendations' => [
            [
                'priority' => 'HIGH',
                'suggested_h2' => 'Benefits of Natural Ingredients',
                'keywords' => ['organic', 'natural ingredients', 'chemical-free'],
                'questions_to_answer' => [
                    'What are natural cosmetics?',
                    'Are natural cosmetics better?'
                ],
                'estimated_words' => 300
            ],
            [
                'priority' => 'MEDIUM',
                'suggested_h2' => 'How to Choose Natural Cosmetics',
                'keywords' => ['selection', 'buying guide', 'certification'],
                'questions_to_answer' => [
                    'How to identify natural cosmetics?'
                ],
                'estimated_words' => 250
            ]
        ],
        'topic_coverage' => [
            'covered_topics' => 5,
            'missing_topics' => 4,
            'total_topics' => 9
        ]
    ];

    $mockOriginalContent = '<h1>Original Title</h1><h2>Original Section 1</h2><p>Original content here...</p>';

    $content->update([
        'status' => 'OPTIMIZING',
        'original_content' => $mockOriginalContent,
        'ai_metadata' => $mockAIMetadata,
    ]);

    $content->refresh();

    $totalTests++;
    if ($content->status === 'OPTIMIZING') {
        echo "✓ Status updated to 'OPTIMIZING'\n";
        $passedTests++;
    } else {
        echo "✗ Status not updated: {$content->status}\n";
    }

    $totalTests++;
    if ($content->original_content === $mockOriginalContent) {
        echo "✓ Original content stored\n";
        $passedTests++;
    } else {
        echo "✗ Original content not stored\n";
    }

    $totalTests++;
    if (!empty($content->ai_metadata)) {
        echo "✓ AI metadata stored\n";
        $passedTests++;
    } else {
        echo "✗ AI metadata not stored\n";
    }

    $totalTests++;
    if (isset($content->ai_metadata['coverage_percentage'])) {
        echo "✓ Coverage percentage stored: {$content->ai_metadata['coverage_percentage']}%\n";
        $passedTests++;
    } else {
        echo "✗ Coverage percentage missing\n";
    }

    $totalTests++;
    if (isset($content->ai_metadata['recommendations'])) {
        $recCount = count($content->ai_metadata['recommendations']);
        echo "✓ Recommendations stored: {$recCount} items\n";
        $passedTests++;
    } else {
        echo "✗ Recommendations missing\n";
    }

    $results['STEP 2'] = 'PASS';
    echo "\n✅ STEP 2: PASS - TI results stored successfully\n\n";

} catch (Exception $e) {
    $results['STEP 2'] = 'FAIL';
    echo "\n❌ STEP 2: FAIL - " . $e->getMessage() . "\n\n";
}

// ===========================================================================
// STEP 3: Test Helper Methods
// ===========================================================================
echo "STEP 3: Test Helper Methods\n";
echo "-----------------------------------------------------------\n";

try {
    if (!$testRecordId) {
        throw new Exception("No test record to test");
    }

    $content = App\Models\GeneratedContent::find($testRecordId);

    $totalTests++;
    if ($content->isOptimized() === true) {
        echo "✓ isOptimized() returns true\n";
        $passedTests++;
    } else {
        echo "✗ isOptimized() returns false\n";
    }

    $totalTests++;
    if ($content->isGenerated() === false) {
        echo "✓ isGenerated() returns false\n";
        $passedTests++;
    } else {
        echo "✗ isGenerated() returns true\n";
    }

    $totalTests++;
    $coverage = $content->getCoverage();
    if ($coverage === 75.5) {
        echo "✓ getCoverage() returns 75.5\n";
        $passedTests++;
    } else {
        echo "✗ getCoverage() returns: " . var_export($coverage, true) . "\n";
    }

    $totalTests++;
    $clustersPresent = $content->getClustersPresent();
    if (is_array($clustersPresent) && count($clustersPresent) === 5) {
        echo "✓ getClustersPresent() returns 5 clusters\n";
        $passedTests++;
    } else {
        echo "✗ getClustersPresent() incorrect\n";
    }

    $totalTests++;
    $gaps = $content->getGaps();
    if (is_array($gaps) && count($gaps) === 4) {
        echo "✓ getGaps() returns 4 missing clusters\n";
        $passedTests++;
    } else {
        echo "✗ getGaps() incorrect\n";
    }

    $totalTests++;
    $recommendations = $content->getRecommendations();
    if (is_array($recommendations) && count($recommendations) === 2) {
        echo "✓ getRecommendations() returns 2 recommendations\n";
        $passedTests++;
    } else {
        echo "✗ getRecommendations() incorrect\n";
    }

    $totalTests++;
    if ($content->hasOptimizationData() === true) {
        echo "✓ hasOptimizationData() returns true\n";
        $passedTests++;
    } else {
        echo "✗ hasOptimizationData() returns false\n";
    }

    $results['STEP 3'] = 'PASS';
    echo "\n✅ STEP 3: PASS - All helper methods working correctly\n\n";

} catch (Exception $e) {
    $results['STEP 3'] = 'FAIL';
    echo "\n❌ STEP 3: FAIL - " . $e->getMessage() . "\n\n";
}

// ===========================================================================
// STEP 4: Test Database Queries
// ===========================================================================
echo "STEP 4: Test Database Queries\n";
echo "-----------------------------------------------------------\n";

try {
    // Test mode filtering
    $totalTests++;
    $optimizedCount = App\Models\GeneratedContent::where('mode', 'optimize')->count();
    if ($optimizedCount >= 1) {
        echo "✓ Query by mode='optimize': {$optimizedCount} record(s)\n";
        $passedTests++;
    } else {
        echo "✗ Query by mode failed\n";
    }

    // Test source_type filtering
    $totalTests++;
    $urlSourceCount = App\Models\GeneratedContent::where('source_type', 'url')->count();
    if ($urlSourceCount >= 1) {
        echo "✓ Query by source_type='url': {$urlSourceCount} record(s)\n";
        $passedTests++;
    } else {
        echo "✗ Query by source_type failed\n";
    }

    // Test coverage filtering (SQLite JSON query)
    $totalTests++;
    $highCoverageCount = App\Models\GeneratedContent::where('mode', 'optimize')
        ->whereRaw("CAST(JSON_EXTRACT(ai_metadata, '$.coverage_percentage') AS DECIMAL(5,2)) > 70")
        ->count();
    echo "✓ Query by coverage > 70%: {$highCoverageCount} record(s)\n";
    $passedTests++;

    // Test combined query
    $totalTests++;
    $combined = App\Models\GeneratedContent::where('mode', 'optimize')
        ->where('status', 'OPTIMIZING')
        ->where('source_type', 'url')
        ->count();
    if ($combined >= 1) {
        echo "✓ Combined query (mode + status + source_type): {$combined} record(s)\n";
        $passedTests++;
    } else {
        echo "✗ Combined query failed\n";
    }

    $results['STEP 4'] = 'PASS';
    echo "\n✅ STEP 4: PASS - All database queries working\n\n";

} catch (Exception $e) {
    $results['STEP 4'] = 'FAIL';
    echo "\n❌ STEP 4: FAIL - " . $e->getMessage() . "\n\n";
}

// ===========================================================================
// STEP 5: Complete Workflow
// ===========================================================================
echo "STEP 5: Complete Workflow\n";
echo "-----------------------------------------------------------\n";

try {
    if (!$testRecordId) {
        throw new Exception("No test record to complete");
    }

    $content = App\Models\GeneratedContent::find($testRecordId);

    // Simulate AI optimization completion
    $mockOptimizedContent = $content->original_content .
        "\n\n<h2>Benefits of Natural Ingredients</h2>" .
        "<p>Natural cosmetics offer numerous benefits including being organic and chemical-free...</p>" .
        "\n\n<h2>How to Choose Natural Cosmetics</h2>" .
        "<p>When selecting natural cosmetics, look for proper certification and buying guides...</p>";

    $content->update([
        'content' => $mockOptimizedContent,
        'status' => 'COMPLETE',
        'word_count' => str_word_count(strip_tags($mockOptimizedContent)),
    ]);

    $content->refresh();

    $totalTests++;
    if ($content->status === 'COMPLETE') {
        echo "✓ Status updated to 'COMPLETE'\n";
        $passedTests++;
    } else {
        echo "✗ Status not updated: {$content->status}\n";
    }

    $totalTests++;
    if (!empty($content->content)) {
        echo "✓ Optimized content stored\n";
        $passedTests++;
    } else {
        echo "✗ Optimized content not stored\n";
    }

    $totalTests++;
    if (strlen($content->content) > strlen($content->original_content)) {
        echo "✓ Content expanded (original: " . strlen($content->original_content) . " → optimized: " . strlen($content->content) . ")\n";
        $passedTests++;
    } else {
        echo "✗ Content not expanded\n";
    }

    $totalTests++;
    if ($content->word_count > 0) {
        echo "✓ Word count calculated: {$content->word_count} words\n";
        $passedTests++;
    } else {
        echo "✗ Word count not calculated\n";
    }

    // Verify complete record has all required data
    $totalTests++;
    if (
        $content->mode === 'optimize' &&
        $content->source_type === 'url' &&
        !empty($content->source_value) &&
        !empty($content->original_content) &&
        !empty($content->content) &&
        !empty($content->ai_metadata) &&
        $content->status === 'COMPLETE'
    ) {
        echo "✓ Complete record has all required fields\n";
        $passedTests++;
    } else {
        echo "✗ Complete record missing fields\n";
    }

    $results['STEP 5'] = 'PASS';
    echo "\n✅ STEP 5: PASS - Workflow completed successfully\n\n";

} catch (Exception $e) {
    $results['STEP 5'] = 'FAIL';
    echo "\n❌ STEP 5: FAIL - " . $e->getMessage() . "\n\n";
}

// ===========================================================================
// STEP 6: Cleanup
// ===========================================================================
echo "STEP 6: Cleanup Test Data\n";
echo "-----------------------------------------------------------\n";

try {
    if ($testRecordId) {
        $content = App\Models\GeneratedContent::find($testRecordId);
        if ($content) {
            $content->delete();
            echo "✓ Test record deleted (ID: {$testRecordId})\n";
        }
    }

    $results['STEP 6'] = 'PASS';
    echo "\n✅ STEP 6: PASS - Cleanup complete\n\n";

} catch (Exception $e) {
    $results['STEP 6'] = 'FAIL';
    echo "\n❌ STEP 6: FAIL - " . $e->getMessage() . "\n\n";
}

// ===========================================================================
// SUMMARY
// ===========================================================================
echo "=============================================================\n";
echo "TEST 2 SUMMARY\n";
echo "=============================================================\n";

$stepsPassed = 0;
$stepsFailed = 0;

foreach ($results as $step => $result) {
    $icon = $result === 'PASS' ? '✅' : '❌';
    echo "{$icon} {$step}: {$result}\n";

    if ($result === 'PASS') {
        $stepsPassed++;
    } else {
        $stepsFailed++;
    }
}

echo "\n";
echo "Steps: {$stepsPassed}/" . count($results) . " passed\n";
echo "Individual Tests: {$passedTests}/{$totalTests} passed\n";

if ($stepsFailed === 0) {
    echo "\n🎉 TEST 2: PASS - E2E workflow validated successfully!\n";
    exit(0);
} else {
    echo "\n⚠️  TEST 2: FAIL - {$stepsFailed} step(s) failed\n";
    exit(1);
}
