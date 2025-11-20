<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== Testing Claude API Integration ===\n\n";

// Check API key
$apiKey = config('services.anthropic.api_key');
if (empty($apiKey)) {
    echo "❌ ANTHROPIC_API_KEY not set in .env\n";
    echo "   Add: ANTHROPIC_API_KEY=sk-ant-your-key-here\n";
    exit(1);
}

echo "✅ API key configured: " . substr($apiKey, 0, 10) . "...\n\n";

// Load a recent page brief from database
echo "Loading page brief from latest TI job...\n";

$latestJob = \App\Models\TIJob::where('status', 'COMPLETE')
    ->orderBy('created_at', 'desc')
    ->first();

if (!$latestJob) {
    echo "❌ No completed TI jobs found\n";
    echo "   Run: php test_topical_map.php first\n";
    exit(1);
}

echo "✅ Found job: {$latestJob->id}\n";

// Get first page brief
$pageBrief = \App\Models\PageBrief::where('ti_job_id', $latestJob->id)
    ->first();

if (!$pageBrief) {
    echo "❌ No page briefs found for this job\n";
    exit(1);
}

echo "✅ Testing with page brief:\n";
echo "   Primary keyword: {$pageBrief->primary_keyword}\n";
echo "   Estimated words: {$pageBrief->estimated_word_count}\n";
echo "   H1: {$pageBrief->h1_suggestion}\n\n";

// Test Claude API
echo "Calling Claude API (this may take 30-60 seconds)...\n";

try {
    $claude = new \App\Services\ClaudeService();

    $start = microtime(true);
    $result = $claude->generateArticle($pageBrief->toArray());
    $time = round(microtime(true) - $start, 2);

    echo "\n✅ SUCCESS!\n\n";
    echo "RESULTS:\n";
    echo "  Word count: {$result['word_count']}\n";
    echo "  Tokens used: {$result['tokens_used']}\n";
    echo "  Generation time: {$time}s\n";

    $estimatedCost = $claude->estimateCost($result['word_count']);
    echo "  Estimated cost: $" . number_format($estimatedCost, 4) . "\n\n";

    // Show first 500 characters
    $preview = strip_tags($result['content']);
    $preview = substr($preview, 0, 500);
    echo "CONTENT PREVIEW (first 500 chars):\n";
    echo str_repeat("-", 60) . "\n";
    echo $preview . "...\n";
    echo str_repeat("-", 60) . "\n\n";

    // Check HTML structure
    $hasH1 = str_contains($result['content'], '<h1>');
    $hasH2 = str_contains($result['content'], '<h2>');
    $hasParagraphs = str_contains($result['content'], '<p>');

    echo "HTML STRUCTURE:\n";
    echo "  Has H1: " . ($hasH1 ? "✅ Yes" : "❌ No") . "\n";
    echo "  Has H2: " . ($hasH2 ? "✅ Yes" : "❌ No") . "\n";
    echo "  Has paragraphs: " . ($hasParagraphs ? "✅ Yes" : "❌ No") . "\n\n";

    echo "✅ Test completed successfully!\n";

} catch (\Exception $e) {
    echo "\n❌ ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
