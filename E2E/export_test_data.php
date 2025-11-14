<?php

/**
 * Export Test Data to JSON
 *
 * Exports data from the test run to JSON files for analysis
 */

use App\Models\Website;
use App\Models\Page;
use App\Models\PageContent;
use App\Models\SeoIssue;
use Stancl\Tenancy\Database\Models\Tenant;

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Get tenant and output directory from command line
$tenantId = $argv[1] ?? 'matt-test';
$outputDir = $argv[2] ?? __DIR__ . '/history_of_tests/ma.tt_2025-11-14_134800';

echo "Exporting test data...\n";
echo "Tenant: {$tenantId}\n";
echo "Output: {$outputDir}\n\n";

try {
    // Initialize tenant
    $tenant = Tenant::find($tenantId);
    if (!$tenant) {
        throw new Exception("Tenant not found: {$tenantId}");
    }

    tenancy()->initialize($tenant);

    // Get the test website (last created)
    $website = Website::orderBy('id', 'desc')->first();

    if (!$website) {
        throw new Exception("No website found in tenant database");
    }

    echo "Website: {$website->name} ({$website->url})\n\n";

    // ═══════════════════════════════════════════════════════════════
    // Export 1: Pages Saved
    // ═══════════════════════════════════════════════════════════════
    echo "Exporting pages...\n";
    $pages = Page::where('website_id', $website->id)
        ->with('content')
        ->get()
        ->map(function ($page) {
            return [
                'id' => $page->id,
                'url' => $page->url,
                'title' => $page->title,
                'meta_description' => $page->meta_description,
                'h1' => $page->h1,
                'word_count' => $page->word_count,
                'language' => $page->language,
                'page_type' => $page->page_type,
                'status_code' => $page->status_code,
                'seo_score' => $page->seo_score,
                'last_crawled_at' => $page->last_crawled_at?->toIso8601String(),
                'last_modified_at' => $page->last_modified_at?->toIso8601String(),
                'content_length' => $page->content ? strlen($page->content->raw_html) : 0,
                'has_content' => (bool) $page->content,
            ];
        });

    file_put_contents(
        $outputDir . '/pages_saved.json',
        json_encode($pages, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
    );
    echo "  → Exported {$pages->count()} pages\n";

    // ═══════════════════════════════════════════════════════════════
    // Export 2: SEO Issues
    // ═══════════════════════════════════════════════════════════════
    echo "Exporting SEO issues...\n";
    $issues = SeoIssue::where('website_id', $website->id)
        ->get()
        ->map(function ($issue) {
            return [
                'id' => $issue->id,
                'issue_type' => $issue->issue_type,
                'severity' => $issue->severity,
                'title' => $issue->title,
                'description' => $issue->description,
                'recommendation' => $issue->recommendation,
                'page_url' => $issue->page_url,
                'status' => $issue->status,
                'category' => $issue->category,
                'detected_at' => $issue->created_at?->toIso8601String(),
            ];
        });

    file_put_contents(
        $outputDir . '/seo_issues.json',
        json_encode($issues, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
    );
    echo "  → Exported {$issues->count()} issues\n";

    // ═══════════════════════════════════════════════════════════════
    // Export 3: Issues Summary
    // ═══════════════════════════════════════════════════════════════
    echo "Generating issues summary...\n";
    $issuesBySeverity = $issues->groupBy('severity')->map->count();
    $issuesByType = $issues->groupBy('issue_type')->map->count();

    $issuesSummary = [
        'total' => $issues->count(),
        'by_severity' => $issuesBySeverity->toArray(),
        'by_type' => $issuesByType->toArray(),
        'top_issues' => $issues->take(10)->toArray(),
    ];

    file_put_contents(
        $outputDir . '/issues_summary.json',
        json_encode($issuesSummary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
    );
    echo "  → Generated issues summary\n";

    // ═══════════════════════════════════════════════════════════════
    // Export 4: Database Snapshot
    // ═══════════════════════════════════════════════════════════════
    echo "Creating database snapshot...\n";
    $snapshot = [
        'test_metadata' => [
            'tenant_id' => $tenantId,
            'test_date' => now()->toIso8601String(),
            'website_tested' => $website->url,
        ],
        'statistics' => [
            'websites' => Website::count(),
            'pages' => Page::count(),
            'page_content' => PageContent::count(),
            'seo_issues' => SeoIssue::count(),
        ],
        'website' => [
            'id' => $website->id,
            'name' => $website->name,
            'url' => $website->url,
            'type' => $website->type,
            'seo_health_score' => $website->seo_health_score,
            'total_pages' => $website->total_pages,
            'total_issues' => $website->total_issues,
            'business_context' => $website->business_context,
            'target_audience' => $website->target_audience,
            'seo_goals' => $website->seo_goals,
        ],
        'sample_page' => Page::with('content')->first()?->toArray(),
    ];

    file_put_contents(
        $outputDir . '/database_snapshot.json',
        json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
    );
    echo "  → Created database snapshot\n";

    // ═══════════════════════════════════════════════════════════════
    // Export 5: Test Configuration
    // ═══════════════════════════════════════════════════════════════
    echo "Exporting test configuration...\n";
    $config = [
        'test_id' => basename($outputDir),
        'tenant_id' => $tenantId,
        'website_url' => $website->url,
        'website_name' => $website->name,
        'test_timestamp' => now()->toIso8601String(),
        'environment' => config('app.env'),
        'debug_mode' => config('app.debug'),
        'database' => config('database.default'),
        'posts_fetched' => $pages->count(),
        'issues_found' => $issues->count(),
        'test_duration' => '7.16s',
        'api_endpoint' => rtrim($website->url, '/') . '/wp-json/wp/v2',
    ];

    file_put_contents(
        $outputDir . '/test_config.json',
        json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
    );
    echo "  → Exported test configuration\n";

    // ═══════════════════════════════════════════════════════════════
    // Summary
    // ═══════════════════════════════════════════════════════════════
    echo "\n";
    echo "╔════════════════════════════════════════════════════════════════╗\n";
    echo "║                                                                ║\n";
    echo "║                  ✓ EXPORT COMPLETE                             ║\n";
    echo "║                                                                ║\n";
    echo "╚════════════════════════════════════════════════════════════════╝\n";
    echo "\n";
    echo "Files created:\n";
    echo "  • pages_saved.json ({$pages->count()} records)\n";
    echo "  • seo_issues.json ({$issues->count()} records)\n";
    echo "  • issues_summary.json\n";
    echo "  • database_snapshot.json\n";
    echo "  • test_config.json\n";
    echo "\n";
    echo "Location: {$outputDir}\n";
    echo "\n";

} catch (Exception $e) {
    echo "\n";
    echo "ERROR: {$e->getMessage()}\n";
    echo "FILE: {$e->getFile()}:{$e->getLine()}\n";
    exit(1);
}
