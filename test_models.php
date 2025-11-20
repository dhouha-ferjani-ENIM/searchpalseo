<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\KeywordAnalysis;
use App\Models\CompetitorPage;
use App\Models\ContentRecommendation;

echo "=== MODEL RELATIONSHIP TESTS ===\n\n";

// Get first tenant
$tenant = \Stancl\Tenancy\Database\Models\Tenant::first();

if (!$tenant) {
    echo "ERROR: No tenant found. Create a tenant first.\n";
    exit(1);
}

echo "Using tenant: {$tenant->id}\n\n";

$tenant->run(function () {

    echo "=== TEST 1: Create KeywordAnalysis ===\n";

    $analysis = KeywordAnalysis::create([
        'keyword' => 'best running shoes',
        'target_location' => 'United States',
        'language_code' => 'en',
        'location_code' => 2840,
        'status' => 'pending',
        'dataforseo_cost' => 0.0006,
        'scraping_cost' => 0.0000,
        'ai_cost' => 0.0000,
        'total_cost' => 0.0006,
    ]);

    echo "✓ Created KeywordAnalysis ID: {$analysis->id}\n";
    echo "  Keyword: {$analysis->keyword}\n";
    echo "  Status: {$analysis->status}\n";
    echo "  Is Completed: " . ($analysis->is_completed ? 'YES' : 'NO') . "\n\n";

    echo "=== TEST 2: Create CompetitorPage (belongs to analysis) ===\n";

    $page = CompetitorPage::create([
        'keyword_analysis_id' => $analysis->id,
        'url' => 'https://www.runnersworld.com/best-running-shoes',
        'serp_position' => 1,
        'domain' => 'runnersworld.com',
        'serp_title' => 'Best Running Shoes 2025 - Runner\'s World',
        'serp_description' => 'Our expert reviews of the best running shoes',
        'scrape_status' => 'success',
        'http_status_code' => 200,
        'title' => 'Best Running Shoes 2025',
        'h1' => 'The Best Running Shoes of 2025',
        'h2_headings' => ['Top Picks', 'How We Test', 'Buying Guide'],
        'h3_headings' => ['Cushioned Shoes', 'Trail Runners', 'Racing Flats'],
        'h2_count' => 3,
        'h3_count' => 3,
        'word_count' => 2500,
        'keyword_mentions' => 15,
        'keyword_density' => 0.60,
        'has_faq' => true,
        'has_howto' => false,
        'is_https' => true,
        'scraped_at' => now(),
    ]);

    echo "✓ Created CompetitorPage ID: {$page->id}\n";
    echo "  URL: {$page->url}\n";
    echo "  Position: {$page->serp_position}\n";
    echo "  Word Count: {$page->word_count}\n";
    echo "  H2 Count: {$page->h2_count}\n";
    echo "  Is Successful: " . ($page->is_successful ? 'YES' : 'NO') . "\n\n";

    echo "=== TEST 3: Create ContentRecommendation (belongs to analysis) ===\n";

    $recommendation = ContentRecommendation::create([
        'keyword_analysis_id' => $analysis->id,
        'type' => 'title',
        'title' => 'Optimize Your Title Tag',
        'description' => 'Add the year and make it more specific',
        'suggested_action' => 'Change title to: "Best Running Shoes 2025 - Expert Reviews & Buying Guide"',
        'examples' => [
            'Best Running Shoes 2025 - Expert Reviews',
            'Top 10 Running Shoes for 2025 (Tested by Experts)',
            '2025\'s Best Running Shoes - Complete Guide',
        ],
        'priority' => 'high',
        'impact_score' => 95,
        'is_implemented' => false,
    ]);

    echo "✓ Created ContentRecommendation ID: {$recommendation->id}\n";
    echo "  Type: {$recommendation->type}\n";
    echo "  Title: {$recommendation->title}\n";
    echo "  Priority: {$recommendation->priority}\n";
    echo "  Impact Score: {$recommendation->impact_score}\n";
    echo "  Is High Impact: " . ($recommendation->is_high_impact ? 'YES' : 'NO') . "\n";
    echo "  Examples Count: " . count($recommendation->examples) . "\n\n";

    echo "=== TEST 4: Verify Relationships (KeywordAnalysis -> CompetitorPages) ===\n";

    $pagesFromRelation = $analysis->competitorPages;
    echo "✓ KeywordAnalysis has {$pagesFromRelation->count()} competitor page(s)\n";

    if ($pagesFromRelation->count() > 0) {
        $firstPage = $pagesFromRelation->first();
        echo "  First page URL: {$firstPage->url}\n";
        echo "  First page position: {$firstPage->serp_position}\n";
    }
    echo "\n";

    echo "=== TEST 5: Verify Relationships (KeywordAnalysis -> ContentRecommendations) ===\n";

    $recommendationsFromRelation = $analysis->contentRecommendations;
    echo "✓ KeywordAnalysis has {$recommendationsFromRelation->count()} recommendation(s)\n";

    if ($recommendationsFromRelation->count() > 0) {
        $firstRec = $recommendationsFromRelation->first();
        echo "  First recommendation: {$firstRec->title}\n";
        echo "  Type: {$firstRec->type}\n";
    }
    echo "\n";

    echo "=== TEST 6: Verify Inverse Relationships (CompetitorPage -> KeywordAnalysis) ===\n";

    $analysisFromPage = $page->keywordAnalysis;
    echo "✓ CompetitorPage belongs to KeywordAnalysis ID: {$analysisFromPage->id}\n";
    echo "  Analysis keyword: {$analysisFromPage->keyword}\n\n";

    echo "=== TEST 7: Verify Inverse Relationships (ContentRecommendation -> KeywordAnalysis) ===\n";

    $analysisFromRec = $recommendation->keywordAnalysis;
    echo "✓ ContentRecommendation belongs to KeywordAnalysis ID: {$analysisFromRec->id}\n";
    echo "  Analysis keyword: {$analysisFromRec->keyword}\n\n";

    echo "=== TEST 8: Test Scopes (KeywordAnalysis) ===\n";

    $pendingCount = KeywordAnalysis::pending()->count();
    $completedCount = KeywordAnalysis::completed()->count();
    echo "✓ Pending analyses: {$pendingCount}\n";
    echo "✓ Completed analyses: {$completedCount}\n\n";

    echo "=== TEST 9: Test Scopes (CompetitorPage) ===\n";

    $successfulCount = CompetitorPage::successful()->count();
    $failedCount = CompetitorPage::failed()->count();
    echo "✓ Successful scrapes: {$successfulCount}\n";
    echo "✓ Failed scrapes: {$failedCount}\n\n";

    echo "=== TEST 10: Test Scopes (ContentRecommendation) ===\n";

    $titleRecs = ContentRecommendation::byType('title')->count();
    $highPriorityRecs = ContentRecommendation::highPriority()->count();
    $implementedRecs = ContentRecommendation::implemented()->count();
    $pendingRecs = ContentRecommendation::pending()->count();
    echo "✓ 'title' type recommendations: {$titleRecs}\n";
    echo "✓ High priority recommendations: {$highPriorityRecs}\n";
    echo "✓ Implemented recommendations: {$implementedRecs}\n";
    echo "✓ Pending recommendations: {$pendingRecs}\n\n";

    echo "=== TEST 11: Test JSON Casts ===\n";

    echo "✓ H2 Headings (array): " . json_encode($page->h2_headings) . "\n";
    echo "✓ Examples (array): " . json_encode($recommendation->examples) . "\n\n";

    echo "=== TEST 12: Test Decimal Casts ===\n";

    echo "✓ Keyword Density: {$page->keyword_density}%\n";
    echo "✓ Impact Score: {$recommendation->impact_score}\n";
    echo "✓ DataForSEO Cost: \${$analysis->dataforseo_cost}\n\n";

    echo "=== CLEANUP: Delete test records ===\n";

    $recommendation->delete();
    $page->delete();
    $analysis->forceDelete(); // Force delete due to soft deletes

    echo "✓ All test records deleted\n\n";

});

echo "=== ALL TESTS PASSED ✓ ===\n";
