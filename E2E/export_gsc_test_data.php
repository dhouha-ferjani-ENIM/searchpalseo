<?php

/**
 * Export GSC Test Data to JSON
 *
 * Exports keywords and rankings data from GSC integration test
 */

use App\Models\Website;
use App\Models\Integration;
use App\Models\Keyword;
use App\Models\KeywordRanking;
use App\Models\SyncLog;
use Stancl\Tenancy\Database\Models\Tenant;

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Get tenant and output directory from command line
$tenantId = $argv[1] ?? 'gsc-test';
$outputDir = $argv[2] ?? __DIR__ . '/history_of_tests/gsc_integration';

echo "Exporting GSC test data...\n";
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
    // Export 1: Keywords
    // ═══════════════════════════════════════════════════════════════
    echo "Exporting keywords...\n";
    $keywords = Keyword::where('website_id', $website->id)
        ->with('rankings')
        ->get()
        ->map(function ($keyword) {
            return [
                'id' => $keyword->id,
                'keyword' => $keyword->keyword,
                'language' => $keyword->language,
                'search_volume' => $keyword->search_volume,
                'avg_position_30d' => $keyword->getAveragePosition(30),
                'total_clicks_30d' => $keyword->getTotalClicks(30),
                'rankings_count' => $keyword->rankings->count(),
                'created_at' => $keyword->created_at?->toIso8601String(),
            ];
        });

    file_put_contents(
        $outputDir . '/keywords.json',
        json_encode($keywords, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
    );
    echo "  → Exported {$keywords->count()} keywords\n";

    // ═══════════════════════════════════════════════════════════════
    // Export 2: Rankings
    // ═══════════════════════════════════════════════════════════════
    echo "Exporting rankings...\n";
    $rankings = KeywordRanking::whereHas('keyword', function ($query) use ($website) {
        $query->where('website_id', $website->id);
    })
        ->with('keyword')
        ->get()
        ->map(function ($ranking) {
            return [
                'id' => $ranking->id,
                'keyword' => $ranking->keyword->keyword,
                'keyword_id' => $ranking->keyword_id,
                'position' => (float) $ranking->position,
                'url' => $ranking->url,
                'clicks' => $ranking->clicks,
                'impressions' => $ranking->impressions,
                'ctr' => (float) $ranking->ctr,
                'device' => $ranking->device,
                'location' => $ranking->location,
                'checked_at' => $ranking->checked_at->format('Y-m-d'),
                'is_first_page' => $ranking->isFirstPage(),
                'is_top_three' => $ranking->isTopThree(),
            ];
        });

    file_put_contents(
        $outputDir . '/rankings.json',
        json_encode($rankings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
    );
    echo "  → Exported {$rankings->count()} rankings\n";

    // ═══════════════════════════════════════════════════════════════
    // Export 3: Rankings Summary by Device
    // ═══════════════════════════════════════════════════════════════
    echo "Generating rankings summary...\n";
    $rankingsByDevice = KeywordRanking::whereHas('keyword', function ($query) use ($website) {
        $query->where('website_id', $website->id);
    })
        ->selectRaw('device, COUNT(*) as count, AVG(position) as avg_position, SUM(clicks) as total_clicks, SUM(impressions) as total_impressions')
        ->groupBy('device')
        ->get()
        ->mapWithKeys(function ($item) {
            return [$item->device => [
                'count' => $item->count,
                'avg_position' => round($item->avg_position, 2),
                'total_clicks' => $item->total_clicks,
                'total_impressions' => $item->total_impressions,
                'avg_ctr' => round(($item->total_clicks / max($item->total_impressions, 1)) * 100, 2) . '%',
            ]];
        });

    $summary = [
        'total_keywords' => $keywords->count(),
        'total_rankings' => $rankings->count(),
        'by_device' => $rankingsByDevice,
        'top_keywords' => Keyword::where('website_id', $website->id)
            ->orderBy('search_volume', 'desc')
            ->take(5)
            ->get(['keyword', 'search_volume'])
            ->toArray(),
    ];

    file_put_contents(
        $outputDir . '/rankings_summary.json',
        json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
    );
    echo "  → Generated rankings summary\n";

    // ═══════════════════════════════════════════════════════════════
    // Export 4: Integration Details
    // ═══════════════════════════════════════════════════════════════
    echo "Exporting integration details...\n";
    $integration = Integration::where('website_id', $website->id)->first();
    $syncLogs = SyncLog::where('integration_id', $integration->id)->get();

    $integrationData = [
        'id' => $integration->id,
        'service' => $integration->service,
        'status' => $integration->status,
        'site_url' => $integration->site_url,
        'last_sync_at' => $integration->last_sync_at?->toIso8601String(),
        'created_at' => $integration->created_at?->toIso8601String(),
        'sync_logs' => $syncLogs->map(function ($log) {
            return [
                'id' => $log->id,
                'type' => $log->type,
                'status' => $log->status,
                'records_processed' => $log->records_processed,
                'started_at' => $log->started_at->toIso8601String(),
                'completed_at' => $log->completed_at?->toIso8601String(),
                'duration_seconds' => $log->duration,
                'error_message' => $log->error_message,
            ];
        })->toArray(),
    ];

    file_put_contents(
        $outputDir . '/integration.json',
        json_encode($integrationData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
    );
    echo "  → Exported integration details\n";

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
    echo "GSC-specific files created:\n";
    echo "  • keywords.json ({$keywords->count()} records)\n";
    echo "  • rankings.json ({$rankings->count()} records)\n";
    echo "  • rankings_summary.json\n";
    echo "  • integration.json\n";
    echo "\n";
    echo "Location: {$outputDir}\n";
    echo "\n";

} catch (Exception $e) {
    echo "\n";
    echo "ERROR: {$e->getMessage()}\n";
    echo "FILE: {$e->getFile()}:{$e->getLine()}\n";
    exit(1);
}
