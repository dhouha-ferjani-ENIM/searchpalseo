<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== COMPARING TEST RESULTS ===\n\n";

// Test IDs
$test1 = '019a926a-e98d-7196-b45b-30e000f65767'; // WITHOUT normalization
$test2 = '019a9286-2f5e-7183-a03b-1f040bec522b'; // WITH normalization

// Load clusters from both tests
$data1 = json_decode(file_get_contents("downloaded_artifacts/$test1/clusters.json"), true);
$data2 = json_decode(file_get_contents("downloaded_artifacts/$test2/clusters.json"), true);

$clusters1 = $data1['clusters'];
$clusters2 = $data2['clusters'];

// Extract all queries from each test
$queries1 = [];
foreach ($clusters1 as $cluster) {
    foreach ($cluster['queries'] as $query) {
        $queries1[] = $query;
    }
}
sort($queries1);

$queries2 = [];
foreach ($clusters2 as $cluster) {
    foreach ($cluster['queries'] as $query) {
        $queries2[] = $query;
    }
}
sort($queries2);

echo "TEST 1 (Without Normalization):\n";
echo "  Job ID: $test1\n";
echo "  Total queries: " . count($queries1) . "\n";
echo "  Clusters: " . count($clusters1) . "\n\n";

echo "TEST 2 (With Normalization):\n";
echo "  Job ID: $test2\n";
echo "  Total queries: " . count($queries2) . "\n";
echo "  Clusters: " . count($clusters2) . "\n\n";

// Compare queries
$only_in_test1 = array_diff($queries1, $queries2);
$only_in_test2 = array_diff($queries2, $queries1);
$common = array_intersect($queries1, $queries2);

echo "QUERY COMPARISON:\n";
echo "  Queries in common: " . count($common) . "\n";
echo "  Only in Test 1: " . count($only_in_test1) . "\n";
echo "  Only in Test 2: " . count($only_in_test2) . "\n\n";

if (count($only_in_test1) > 0) {
    echo "Queries ONLY in Test 1 (without normalization):\n";
    foreach ($only_in_test1 as $q) {
        echo "  - $q\n";
    }
    echo "\n";
}

if (count($only_in_test2) > 0) {
    echo "Queries ONLY in Test 2 (with normalization):\n";
    foreach ($only_in_test2 as $q) {
        echo "  - $q\n";
    }
    echo "\n";
}

// Load job data to compare costs
$job1 = \App\Models\TIJob::find($test1);
$job2 = \App\Models\TIJob::find($test2);

echo "COST COMPARISON:\n";
echo "  Test 1 actual cost: $" . number_format($job1->actual_cost, 4) . "\n";
echo "  Test 2 actual cost: $" . number_format($job2->actual_cost, 4) . "\n";
echo "  Difference: $" . number_format(abs($job1->actual_cost - $job2->actual_cost), 4) . "\n\n";

echo "DATAFORSEO CREDITS:\n";
echo "  Test 1 credits: " . $job1->dataforseo_credits_used . "\n";
echo "  Test 2 credits: " . $job2->dataforseo_credits_used . "\n\n";

// Cluster size comparison
echo "CLUSTER SIZES:\n";
echo "  Test 1: ";
foreach ($clusters1 as $c) {
    echo count($c['queries']) . " ";
}
echo "\n";
echo "  Test 2: ";
foreach ($clusters2 as $c) {
    echo count($c['queries']) . " ";
}
echo "\n\n";

echo "CONCLUSION:\n";
$redundancy_removed = count($queries1) - count($queries2);
$redundancy_pct = ($redundancy_removed / count($queries1)) * 100;

if ($redundancy_removed > 0) {
    echo "  ✅ Normalization removed $redundancy_removed duplicate(s) (" . number_format($redundancy_pct, 2) . "% redundancy)\n";
} elseif ($redundancy_removed < 0) {
    echo "  ⚠️  Test 2 collected " . abs($redundancy_removed) . " MORE queries than Test 1\n";
    echo "      This suggests DataForSEO returned different results (API variance)\n";
} else {
    echo "  ℹ️  No duplicates removed by normalization (0% redundancy)\n";
    echo "      The set() deduplication already caught all exact duplicates\n";
}

echo "\n";
