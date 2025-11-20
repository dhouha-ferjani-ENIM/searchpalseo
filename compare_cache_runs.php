<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== CACHE PERFORMANCE COMPARISON ===\n\n";

// Get the two most recent jobs
$jobs = \App\Models\TIJob::orderBy('created_at', 'desc')->take(2)->get()->reverse();

if ($jobs->count() < 2) {
    echo "❌ Need at least 2 jobs to compare\n";
    exit(1);
}

$run1 = $jobs[0];
$run2 = $jobs[1];

echo "RUN 1 (Without Cache):\n";
echo "  Job ID: {$run1->id}\n";
echo "  Created: {$run1->created_at}\n";
echo "  Actual Cost: $" . number_format($run1->actual_cost, 4) . "\n";
echo "  DataForSEO Credits: {$run1->dataforseo_credits_used}\n";
echo "  Status: {$run1->status}\n\n";

echo "RUN 2 (With Cache):\n";
echo "  Job ID: {$run2->id}\n";
echo "  Created: {$run2->created_at}\n";
echo "  Actual Cost: $" . number_format($run2->actual_cost, 4) . "\n";
echo "  DataForSEO Credits: {$run2->dataforseo_credits_used}\n";
echo "  Status: {$run2->status}\n\n";

// Calculate savings
$cost_diff = $run1->actual_cost - $run2->actual_cost;
$credits_diff = $run1->dataforseo_credits_used - $run2->dataforseo_credits_used;
$cost_savings_pct = ($cost_diff / $run1->actual_cost) * 100;

// Calculate timing if available
$time1 = $run1->updated_at->diffInSeconds($run1->created_at);
$time2 = $run2->updated_at->diffInSeconds($run2->created_at);
$time_diff = $time1 - $time2;
$time_savings_pct = ($time_diff / $time1) * 100;

echo "SAVINGS:\n";
echo "  Cost:    $" . number_format(abs($cost_diff), 4) . " (" . number_format($cost_savings_pct, 1) . "%)\n";
echo "  Credits: " . abs($credits_diff) . " (" . number_format(($credits_diff / $run1->dataforseo_credits_used) * 100, 1) . "%)\n";
echo "  Time:    " . abs($time_diff) . "s (" . number_format($time_savings_pct, 1) . "%)\n\n";

if ($cost_diff > 0) {
    echo "✅ CACHE IS WORKING - Saved $" . number_format($cost_diff, 4) . "!\n";
} elseif ($cost_diff == 0) {
    echo "⚠️  Both runs have identical cost\n";
    echo "    This suggests DataForSEO API returned different data on each call\n";
    echo "    OR cache keys differ due to parameters\n";
} else {
    echo "❌ Second run cost MORE than first run\n";
}

echo "\n";
