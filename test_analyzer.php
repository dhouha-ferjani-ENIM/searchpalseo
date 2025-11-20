<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\Analysis\CompetitorAnalyzer;
use App\Services\DataForSEO\DataForSEOClient;
use App\Services\Scraper\ContentScraperService;

$tenant = Stancl\Tenancy\Database\Models\Tenant::first();

if (!$tenant) {
    echo "ERROR: No tenant found\n";
    exit(1);
}

$tenant->run(function() {
    echo "=== COMPETITOR ANALYZER TEST ===\n\n";

    $analyzer = new CompetitorAnalyzer(
        new DataForSEOClient(),
        new ContentScraperService()
    );

    $keyword = 'best laptop 2024';
    $location = 'United States';
    $languageCode = 'en';

    echo "Analyzing: '{$keyword}' ({$location}, {$languageCode})\n";
    echo "This will:\n";
    echo "  1. Fetch top 10 SERP results from DataForSEO\n";
    echo "  2. Scrape each URL for content analysis\n";
    echo "  3. Calculate aggregate metrics\n";
    echo "  4. Store everything in database\n\n";
    echo "Please wait (this may take 30-60 seconds)...\n\n";

    $startTime = microtime(true);

    try {
        $analysis = $analyzer->analyze($keyword, $location, $languageCode);

        $duration = round(microtime(true) - $startTime, 2);

        echo "=== ANALYSIS COMPLETE ===\n\n";
        echo "✅ Analysis ID: {$analysis->id}\n";
        echo "Status: {$analysis->status}\n";
        echo "Duration: {$duration} seconds\n\n";

        echo "=== SCRAPING RESULTS ===\n";
        echo "Total URLs scraped: {$analysis->total_results_scraped}\n";
        echo "Successful: {$analysis->successful_scrapes}\n";
        echo "Failed: {$analysis->failed_scrapes}\n";
        echo "Success rate: " . round(($analysis->successful_scrapes / max($analysis->total_results_scraped, 1)) * 100, 1) . "%\n\n";

        if ($analysis->status === 'failed') {
            echo "❌ ANALYSIS FAILED\n";
            echo "Error: {$analysis->error_message}\n\n";
        } else {
            echo "=== AGGREGATE METRICS ===\n";
            echo "Average word count: {$analysis->avg_word_count}\n";
            echo "Word count range: {$analysis->min_word_count} - {$analysis->max_word_count}\n";
            echo "Average H2 count: {$analysis->avg_h2_count}\n";
            echo "Average H3 count: {$analysis->avg_h3_count}\n\n";

            echo "=== COST BREAKDOWN ===\n";
            echo "DataForSEO: \${$analysis->dataforseo_cost}\n";
            echo "Scraping: \${$analysis->scraping_cost}\n";
            echo "AI: \${$analysis->ai_cost}\n";
            echo "Total: \${$analysis->total_cost}\n\n";

            echo "=== TOP 5 COMPETITORS ===\n";
            $topPages = $analysis->competitorPages()
                ->orderBy('serp_position')
                ->limit(5)
                ->get();

            foreach ($topPages as $page) {
                echo "\n{$page->serp_position}. {$page->domain}\n";
                echo "   URL: {$page->url}\n";
                echo "   Status: {$page->scrape_status}";

                if ($page->scrape_status === 'success') {
                    echo " ({$page->http_status_code})\n";
                    echo "   Title: {$page->title}\n";
                    echo "   H1: {$page->h1}\n";
                    echo "   Word count: {$page->word_count}\n";
                    echo "   H2 count: {$page->h2_count}\n";
                    echo "   H3 count: {$page->h3_count}\n";
                    echo "   HTTPS: " . ($page->is_https ? 'YES' : 'NO') . "\n";
                    echo "   Has FAQ schema: " . ($page->has_faq ? 'YES' : 'NO') . "\n";
                    echo "   Duration: {$page->scrape_duration}ms\n";

                    if (!empty($page->h2_headings)) {
                        echo "   H2 headings (" . count($page->h2_headings) . "): \n";
                        foreach (array_slice($page->h2_headings, 0, 3) as $h2) {
                            echo "     - {$h2}\n";
                        }
                        if (count($page->h2_headings) > 3) {
                            echo "     ... and " . (count($page->h2_headings) - 3) . " more\n";
                        }
                    }
                } else {
                    echo "\n   Error: {$page->scrape_error}\n";
                }
            }
        }

        echo "\n=== ANALYSIS TIME BREAKDOWN ===\n";
        echo "Started: {$analysis->started_at->format('Y-m-d H:i:s')}\n";
        echo "Completed: {$analysis->completed_at->format('Y-m-d H:i:s')}\n";
        echo "Total duration: {$analysis->duration} seconds\n\n";

        echo "✅ TEST COMPLETE\n";

    } catch (Exception $e) {
        echo "❌ ERROR: {$e->getMessage()}\n";
        echo "Stack trace:\n{$e->getTraceAsString()}\n";
    }
});
