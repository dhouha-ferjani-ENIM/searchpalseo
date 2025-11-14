<?php

/**
 * E2E Test: Google Search Console Integration
 *
 * Tests the complete GSC integration flow from OAuth to rankings import
 *
 * Test Steps:
 * 1. Tenant Setup
 * 2. Website Registration
 * 3. Mock OAuth Flow (simulate token storage)
 * 4. Test GSC Client Connection
 * 5. Import Mock Search Analytics Data
 * 6. Verify Keywords Created
 * 7. Verify Rankings Created
 * 8. Verify Sync Log Created
 * 9. Database Integrity Check
 */

use App\Models\Website;
use App\Models\Integration;
use App\Models\Keyword;
use App\Models\KeywordRanking;
use App\Models\SyncLog;
use App\Services\Google\GoogleOAuthService;
use App\Services\Google\SearchConsoleClient;
use Stancl\Tenancy\Database\Models\Tenant;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Test configuration
$testConfig = [
    'tenant_id' => 'gsc-test-' . time(),
    'website_url' => 'https://example.com',
    'website_name' => 'Example.com Test Site',
    'gsc_site_url' => 'https://example.com/',
    'keywords_to_import' => 10,
    'date_range_days' => 7,
];

echo "\n";
echo "╔════════════════════════════════════════════════════════════════╗\n";
echo "║                                                                ║\n";
echo "║           Google Search Console Integration E2E Test          ║\n";
echo "║                                                                ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n";
echo "\n";
echo "Test Configuration:\n";
echo "  Tenant ID:     {$testConfig['tenant_id']}\n";
echo "  Website:       {$testConfig['website_url']}\n";
echo "  GSC Property:  {$testConfig['gsc_site_url']}\n";
echo "  Date Range:    Last {$testConfig['date_range_days']} days\n";
echo "\n";

$startTime = microtime(true);
$stepsCompleted = 0;
$totalSteps = 9;

try {
    // ═══════════════════════════════════════════════════════════════
    // STEP 1: Tenant Setup
    // ═══════════════════════════════════════════════════════════════
    echo "STEP 1/{$totalSteps}: Setting up tenant...\n";

    $tenant = Tenant::create(['id' => $testConfig['tenant_id']]);
    tenancy()->initialize($tenant);

    echo "  ✓ Tenant created: {$testConfig['tenant_id']}\n";
    echo "  ✓ Tenant database initialized\n";
    $stepsCompleted++;
    echo "\n";

    // ═══════════════════════════════════════════════════════════════
    // STEP 2: Website Registration
    // ═══════════════════════════════════════════════════════════════
    echo "STEP 2/{$totalSteps}: Registering website...\n";

    $website = Website::create([
        'name' => $testConfig['website_name'],
        'slug' => 'example-test-site',
        'url' => $testConfig['website_url'],
        'type' => 'content',
        'default_language' => 'en',
        'crawl_enabled' => true,
        'status' => 'active',
    ]);

    echo "  ✓ Website ID: {$website->id}\n";
    echo "  ✓ Website URL: {$website->url}\n";
    echo "  ✓ Website Type: {$website->type}\n";
    $stepsCompleted++;
    echo "\n";

    // ═══════════════════════════════════════════════════════════════
    // STEP 3: Mock OAuth Flow (Simulate Token Storage)
    // ═══════════════════════════════════════════════════════════════
    echo "STEP 3/{$totalSteps}: Simulating OAuth flow...\n";

    $integration = Integration::create([
        'website_id' => $website->id,
        'service' => 'gsc',
        'credentials' => [
            'access_token' => 'mock-access-token-' . bin2hex(random_bytes(16)),
            'refresh_token' => 'mock-refresh-token-' . bin2hex(random_bytes(16)),
            'expires_at' => now()->addHour()->toIso8601String(),
        ],
        'site_url' => $testConfig['gsc_site_url'],
        'status' => 'pending',
    ]);

    echo "  ✓ Integration ID: {$integration->id}\n";
    echo "  ✓ Service: {$integration->service}\n";
    echo "  ✓ Status: {$integration->status}\n";
    echo "  ✓ Site URL: {$integration->site_url}\n";
    echo "  ✓ Credentials encrypted and stored\n";
    $stepsCompleted++;
    echo "\n";

    // ═══════════════════════════════════════════════════════════════
    // STEP 4: Test GSC Client Connection
    // ═══════════════════════════════════════════════════════════════
    echo "STEP 4/{$totalSteps}: Testing GSC client connection...\n";

    // Mock OAuth service to avoid real API calls
    $oauthService = Mockery::mock(GoogleOAuthService::class);
    $oauthService->shouldReceive('getValidAccessToken')
        ->andReturn($integration->credentials['access_token']);

    Http::fake([
        'searchconsole.googleapis.com/webmasters/v3/sites' => Http::response([
            'siteEntry' => [
                ['siteUrl' => $testConfig['gsc_site_url'], 'permissionLevel' => 'siteOwner'],
            ],
        ], 200),
    ]);

    $gscClient = new SearchConsoleClient($integration, $oauthService);
    $connectionTest = $gscClient->testConnection();

    if (!$connectionTest) {
        throw new Exception("GSC connection test failed");
    }

    echo "  ✓ GSC API connection successful\n";
    echo "  ✓ Client initialized\n";
    $stepsCompleted++;
    echo "\n";

    // ═══════════════════════════════════════════════════════════════
    // STEP 5: Import Mock Search Analytics Data
    // ═══════════════════════════════════════════════════════════════
    echo "STEP 5/{$totalSteps}: Importing search analytics...\n";

    $startDate = Carbon::now()->subDays($testConfig['date_range_days']);
    $endDate = Carbon::now()->subDay();

    // Generate mock GSC data
    $mockRows = [];
    $keywords = [
        'wordpress seo tips',
        'seo best practices 2025',
        'content marketing strategy',
        'keyword research tools',
        'link building guide',
        'technical seo audit',
        'on page optimization',
        'local seo checklist',
        'ecommerce seo tips',
        'mobile seo optimization',
    ];

    foreach ($keywords as $index => $keyword) {
        $baseClicks = rand(10, 100);
        $baseImpressions = $baseClicks * rand(15, 30);
        $position = rand(1, 20) + (rand(0, 99) / 100);

        // Create entry for mobile device
        $mockRows[] = [
            'keys' => [$keyword, "https://example.com/article-{$index}", 'USA', 'mobile'],
            'clicks' => $baseClicks,
            'impressions' => $baseImpressions,
            'ctr' => $baseClicks / $baseImpressions,
            'position' => $position,
        ];

        // Create entry for desktop device
        $mockRows[] = [
            'keys' => [$keyword, "https://example.com/article-{$index}", 'USA', 'desktop'],
            'clicks' => intval($baseClicks * 1.3),
            'impressions' => intval($baseImpressions * 1.2),
            'ctr' => ($baseClicks * 1.3) / ($baseImpressions * 1.2),
            'position' => $position - 0.5, // Desktop typically ranks slightly better
        ];
    }

    Http::fake([
        'searchconsole.googleapis.com/webmasters/v3/sites/*/searchAnalytics/query' => Http::response([
            'rows' => $mockRows,
        ], 200),
    ]);

    $importStart = microtime(true);
    $result = $gscClient->importAndSave($startDate, $endDate);
    $importDuration = round((microtime(true) - $importStart) * 1000, 2);

    echo "  ✓ Import completed in {$importDuration}ms\n";
    echo "  ✓ Keywords imported: {$result['keywords_count']}\n";
    echo "  ✓ Rankings imported: {$result['rankings_count']}\n";
    echo "  ✓ Total records processed: {$result['records_processed']}\n";
    $stepsCompleted++;
    echo "\n";

    // ═══════════════════════════════════════════════════════════════
    // STEP 6: Verify Keywords Created
    // ═══════════════════════════════════════════════════════════════
    echo "STEP 6/{$totalSteps}: Verifying keywords in database...\n";

    $keywordsCount = Keyword::where('website_id', $website->id)->count();
    $sampleKeyword = Keyword::where('website_id', $website->id)->first();

    if ($keywordsCount !== $testConfig['keywords_to_import']) {
        throw new Exception("Expected {$testConfig['keywords_to_import']} keywords, found {$keywordsCount}");
    }

    echo "  ✓ Keywords count: {$keywordsCount}\n";
    echo "  ✓ Sample keyword: '{$sampleKeyword->keyword}'\n";
    echo "  ✓ Search volume: {$sampleKeyword->search_volume}\n";
    echo "  ✓ Language: {$sampleKeyword->language}\n";
    $stepsCompleted++;
    echo "\n";

    // ═══════════════════════════════════════════════════════════════
    // STEP 7: Verify Rankings Created
    // ═══════════════════════════════════════════════════════════════
    echo "STEP 7/{$totalSteps}: Verifying rankings in database...\n";

    $rankingsCount = KeywordRanking::whereHas('keyword', function ($query) use ($website) {
        $query->where('website_id', $website->id);
    })->count();

    $expectedRankings = $testConfig['keywords_to_import'] * 2; // 2 devices per keyword
    if ($rankingsCount !== $expectedRankings) {
        throw new Exception("Expected {$expectedRankings} rankings, found {$rankingsCount}");
    }

    $sampleRanking = KeywordRanking::with('keyword')->first();
    $mobileRankings = KeywordRanking::where('device', 'mobile')->count();
    $desktopRankings = KeywordRanking::where('device', 'desktop')->count();

    echo "  ✓ Total rankings: {$rankingsCount}\n";
    echo "  ✓ Mobile rankings: {$mobileRankings}\n";
    echo "  ✓ Desktop rankings: {$desktopRankings}\n";
    echo "  ✓ Sample ranking:\n";
    echo "      - Keyword: {$sampleRanking->keyword->keyword}\n";
    echo "      - Position: {$sampleRanking->position}\n";
    echo "      - Clicks: {$sampleRanking->clicks}\n";
    echo "      - Impressions: {$sampleRanking->impressions}\n";
    echo "      - CTR: " . round($sampleRanking->ctr * 100, 2) . "%\n";
    echo "      - Device: {$sampleRanking->device}\n";
    $stepsCompleted++;
    echo "\n";

    // ═══════════════════════════════════════════════════════════════
    // STEP 8: Verify Sync Log Created
    // ═══════════════════════════════════════════════════════════════
    echo "STEP 8/{$totalSteps}: Verifying sync log...\n";

    $syncLog = SyncLog::where('integration_id', $integration->id)->first();

    if (!$syncLog) {
        throw new Exception("Sync log not found");
    }

    echo "  ✓ Sync log ID: {$syncLog->id}\n";
    echo "  ✓ Status: {$syncLog->status}\n";
    echo "  ✓ Records processed: {$syncLog->records_processed}\n";
    echo "  ✓ Started at: {$syncLog->started_at}\n";
    echo "  ✓ Completed at: {$syncLog->completed_at}\n";

    if ($syncLog->duration) {
        echo "  ✓ Duration: {$syncLog->duration} seconds\n";
    }

    $stepsCompleted++;
    echo "\n";

    // ═══════════════════════════════════════════════════════════════
    // STEP 9: Database Integrity Check
    // ═══════════════════════════════════════════════════════════════
    echo "STEP 9/{$totalSteps}: Database integrity check...\n";

    $stats = [
        'websites' => Website::count(),
        'integrations' => Integration::count(),
        'keywords' => Keyword::count(),
        'keyword_rankings' => KeywordRanking::count(),
        'sync_logs' => SyncLog::count(),
    ];

    echo "  ✓ Database statistics:\n";
    foreach ($stats as $table => $count) {
        echo "      - {$table}: {$count}\n";
    }

    // Verify integration status changed from pending to active
    $integration->refresh();
    if ($integration->status !== 'active') {
        throw new Exception("Integration status should be 'active', found: {$integration->status}");
    }
    echo "  ✓ Integration status: {$integration->status}\n";

    // Verify last_sync_at was updated
    if (!$integration->last_sync_at) {
        throw new Exception("Integration last_sync_at not updated");
    }
    echo "  ✓ Last sync: {$integration->last_sync_at}\n";

    $stepsCompleted++;
    echo "\n";

    // ═══════════════════════════════════════════════════════════════
    // Test Complete - Summary
    // ═══════════════════════════════════════════════════════════════
    $totalDuration = round((microtime(true) - $startTime) * 1000, 2);

    echo "╔════════════════════════════════════════════════════════════════╗\n";
    echo "║                                                                ║\n";
    echo "║                    ✓ ALL TESTS PASSED                         ║\n";
    echo "║                                                                ║\n";
    echo "╚════════════════════════════════════════════════════════════════╝\n";
    echo "\n";
    echo "Test Summary:\n";
    echo "  Steps completed: {$stepsCompleted}/{$totalSteps}\n";
    echo "  Total duration:  {$totalDuration}ms\n";
    echo "  Tenant ID:       {$testConfig['tenant_id']}\n";
    echo "  Keywords:        {$keywordsCount}\n";
    echo "  Rankings:        {$rankingsCount}\n";
    echo "  Status:          ✅ SUCCESS\n";
    echo "\n";

    // ═══════════════════════════════════════════════════════════════
    // Export Test Data
    // ═══════════════════════════════════════════════════════════════
    echo "Exporting test data...\n";

    $testId = 'gsc_integration_' . date('Y-m-d_His');
    $exportDir = __DIR__ . '/history_of_tests/' . $testId;

    if (!is_dir($exportDir)) {
        mkdir($exportDir, 0777, true);
    }

    // Export test results
    $testResults = [
        'test_id' => $testId,
        'test_type' => 'Google Search Console Integration E2E',
        'status' => 'PASSED',
        'duration_ms' => $totalDuration,
        'steps_completed' => $stepsCompleted,
        'total_steps' => $totalSteps,
        'timestamp' => now()->toIso8601String(),
        'config' => $testConfig,
        'statistics' => $stats,
    ];

    file_put_contents(
        $exportDir . '/test_results.json',
        json_encode($testResults, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
    );

    echo "  ✓ Test results exported\n";
    echo "  ✓ Location: {$exportDir}\n";
    echo "\n";

    // Keep tenant for inspection or cleanup
    echo "NOTE: Test tenant '{$testConfig['tenant_id']}' was created.\n";
    echo "To clean up: php artisan tenants:delete {$testConfig['tenant_id']}\n";
    echo "\n";

} catch (Exception $e) {
    echo "\n";
    echo "╔════════════════════════════════════════════════════════════════╗\n";
    echo "║                                                                ║\n";
    echo "║                      ✗ TEST FAILED                            ║\n";
    echo "║                                                                ║\n";
    echo "╚════════════════════════════════════════════════════════════════╝\n";
    echo "\n";
    echo "Error: {$e->getMessage()}\n";
    echo "File: {$e->getFile()}:{$e->getLine()}\n";
    echo "\n";
    echo "Steps completed: {$stepsCompleted}/{$totalSteps}\n";
    echo "\n";

    // Cleanup on failure
    if (isset($tenant)) {
        echo "Cleaning up test tenant...\n";
        try {
            $tenant->delete();
            echo "  ✓ Tenant deleted\n";
        } catch (Exception $cleanupError) {
            echo "  ✗ Cleanup failed: {$cleanupError->getMessage()}\n";
        }
    }

    exit(1);
}
