<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\AI\ContentRecommendationGenerator;
use App\Models\KeywordAnalysis;
use OpenAI;

$tenant = Stancl\Tenancy\Database\Models\Tenant::first();

if (!$tenant) {
    echo "❌ No tenant found\n";
    exit(1);
}

$tenant->run(function() {
    echo "=== AI RECOMMENDATION GENERATOR TEST ===\n\n";

    // Get the most recent completed analysis
    $analysis = KeywordAnalysis::where('status', 'completed')
        ->where('successful_scrapes', '>=', 3)
        ->latest()
        ->first();

    if (!$analysis) {
        echo "❌ No completed analysis found. Run test_analyzer.php first.\n";
        exit(1);
    }

    echo "Found analysis:\n";
    echo "  ID: {$analysis->id}\n";
    echo "  Keyword: {$analysis->keyword}\n";
    echo "  Successful competitors: {$analysis->successful_scrapes}\n";
    echo "  Status: {$analysis->status}\n\n";

    // Check if OpenAI API key is configured
    $apiKey = config('services.openai.api_key');
    if (empty($apiKey)) {
        echo "❌ OpenAI API key not configured. Set OPENAI_API_KEY in .env\n";
        exit(1);
    }

    echo "Generating AI recommendations...\n";
    echo "(This may take 10-30 seconds)\n\n";

    $startTime = microtime(true);

    try {
        // Create OpenAI client with custom HTTP client that bypasses SSL verification
        $httpClient = new \GuzzleHttp\Client([
            'verify' => false,
            'timeout' => 60,
        ]);

        $openai = OpenAI::factory()
            ->withApiKey($apiKey)
            ->withHttpClient($httpClient)
            ->make();

        // Create AI generator
        $generator = new ContentRecommendationGenerator($openai);

        // Generate recommendations
        $generator->generate($analysis);

        $duration = round(microtime(true) - $startTime, 2);

        // Refresh analysis to get updated costs
        $analysis = $analysis->fresh();

        echo "✅ Recommendations generated in {$duration} seconds!\n\n";

        echo "=== COST BREAKDOWN ===\n";
        echo "DataForSEO: \${$analysis->dataforseo_cost}\n";
        echo "Scraping: \${$analysis->scraping_cost}\n";
        echo "AI: \${$analysis->ai_cost}\n";
        echo "Total: \${$analysis->total_cost}\n\n";

        // Get recommendations
        $recommendations = $analysis->contentRecommendations;

        echo "=== GENERATED RECOMMENDATIONS ({$recommendations->count()}) ===\n\n";

        foreach ($recommendations as $index => $rec) {
            echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
            echo "RECOMMENDATION #" . ($index + 1) . "\n";
            echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

            echo "Type: {$rec->type}\n";
            echo "Title: {$rec->title}\n";
            echo "Priority: {$rec->priority}\n";
            echo "Impact Score: {$rec->impact_score}/100\n";
            echo "Based on: {$rec->based_on_pages} competitor pages\n\n";

            echo "Description:\n";
            echo "  {$rec->description}\n\n";

            echo "Suggested Action:\n";
            echo "  {$rec->suggested_action}\n\n";

            echo "Reasoning:\n";
            echo "  {$rec->reasoning}\n\n";

            if ($rec->examples && !empty($rec->examples)) {
                echo "Examples:\n";
                foreach ($rec->examples as $exampleIndex => $example) {
                    echo "  " . ($exampleIndex + 1) . ". {$example}\n";
                }
                echo "\n";
            }

            if ($rec->supporting_data && !empty($rec->supporting_data)) {
                echo "Supporting Data:\n";
                foreach ($rec->supporting_data as $key => $value) {
                    echo "  {$key}: {$value}\n";
                }
                echo "\n";
            }
        }

        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

        echo "=== SUMMARY ===\n";
        echo "✅ Total recommendations: {$recommendations->count()}\n";
        echo "✅ High priority: " . $recommendations->where('priority', 'high')->count() . "\n";
        echo "✅ Medium priority: " . $recommendations->where('priority', 'medium')->count() . "\n";
        echo "✅ Average impact score: " . round($recommendations->avg('impact_score'), 1) . "/100\n";
        echo "✅ AI processing cost: \${$analysis->ai_cost}\n";
        echo "✅ Total analysis cost: \${$analysis->total_cost}\n\n";

        echo "✅ TEST COMPLETE - AI recommendations successfully generated!\n";

    } catch (Exception $e) {
        $duration = round(microtime(true) - $startTime, 2);
        echo "\n❌ ERROR after {$duration} seconds:\n";
        echo "{$e->getMessage()}\n\n";
        echo "Stack trace:\n{$e->getTraceAsString()}\n";
        exit(1);
    }
});
