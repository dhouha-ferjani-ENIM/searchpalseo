<?php

namespace App\Services\Google;

use App\Models\Integration;
use App\Models\Keyword;
use App\Models\KeywordRanking;
use App\Models\SyncLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

class SearchConsoleClient
{
    protected Integration $integration;
    protected GoogleOAuthService $oauthService;
    protected string $apiBaseUrl = 'https://searchconsole.googleapis.com/webmasters/v3';

    public function __construct(Integration $integration, GoogleOAuthService $oauthService)
    {
        $this->integration = $integration;
        $this->oauthService = $oauthService;
    }

    /**
     * Test connection to Search Console API
     */
    public function testConnection(): bool
    {
        try {
            $accessToken = $this->oauthService->getValidAccessToken($this->integration);

            $response = Http::withToken($accessToken)
                ->get($this->apiBaseUrl . '/sites');

            return $response->successful();

        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Get list of available GSC properties for the authenticated user
     */
    public function getAvailableProperties(): array
    {
        $accessToken = $this->oauthService->getValidAccessToken($this->integration);

        $response = Http::withToken($accessToken)
            ->get($this->apiBaseUrl . '/sites');

        if ($response->failed()) {
            throw new \Exception('Failed to fetch GSC properties: ' . $response->body());
        }

        $data = $response->json();

        return $data['siteEntry'] ?? [];
    }

    /**
     * Import search analytics data for date range
     */
    public function importSearchAnalytics(Carbon $startDate, Carbon $endDate, int $limit = 25000): array
    {
        $accessToken = $this->oauthService->getValidAccessToken($this->integration);

        $allRows = [];
        $startRow = 0;
        $rowLimit = min($limit, 25000); // GSC API max is 25K per request

        // Fetch data with pagination if needed
        while (true) {
            $requestBody = [
                'startDate' => $startDate->format('Y-m-d'),
                'endDate' => $endDate->format('Y-m-d'),
                'dimensions' => ['query', 'page', 'country', 'device'],
                'rowLimit' => $rowLimit,
                'startRow' => $startRow,
            ];

            $siteUrl = urlencode($this->integration->site_url);
            $response = Http::withToken($accessToken)
                ->post($this->apiBaseUrl . "/sites/{$siteUrl}/searchAnalytics/query", $requestBody);

            if ($response->failed()) {
                $error = $response->json();
                $errorCode = $error['error']['code'] ?? 'unknown';
                $errorMessage = $error['error']['message'] ?? 'Unknown error';

                if ($errorCode == 429) {
                    throw new \Exception('Rate limit exceeded - please try again later');
                }

                throw new \Exception("Search Console API error: {$errorMessage} (Code: {$errorCode})");
            }

            $data = $response->json();
            $rows = $data['rows'] ?? [];

            if (empty($rows)) {
                break; // No more data
            }

            $allRows = array_merge($allRows, $rows);

            // Check if we've reached the limit or got less than requested (last page)
            if (count($allRows) >= $limit || count($rows) < $rowLimit) {
                break;
            }

            $startRow += $rowLimit;
        }

        return ['rows' => array_slice($allRows, 0, $limit)];
    }

    /**
     * Transform GSC response to keywords and rankings structure
     */
    public function transformToKeywordsAndRankings(array $gscData, Carbon $checkedAt): array
    {
        $rows = $gscData['rows'] ?? [];

        $keywordsMap = [];
        $rankings = [];

        foreach ($rows as $row) {
            $keys = $row['keys'];
            $keyword = $keys[0] ?? '';
            $pageUrl = $keys[1] ?? '';
            $country = $keys[2] ?? 'USA';
            $device = $keys[3] ?? 'desktop';

            $clicks = $row['clicks'] ?? 0;
            $impressions = $row['impressions'] ?? 0;
            $ctr = $row['ctr'] ?? 0;
            $position = $row['position'] ?? 0;

            // Aggregate keyword data (sum impressions across devices/pages)
            if (!isset($keywordsMap[$keyword])) {
                $keywordsMap[$keyword] = [
                    'keyword' => $keyword,
                    'website_id' => $this->integration->website_id,
                    'language' => 'en', // TODO: Detect from country code
                    'search_volume' => 0,
                ];
            }

            $keywordsMap[$keyword]['search_volume'] += $impressions;

            // Create ranking record
            $rankings[] = [
                'keyword' => $keyword, // Temporary, will be replaced with keyword_id
                'position' => $position,
                'url' => $pageUrl,
                'clicks' => $clicks,
                'impressions' => $impressions,
                'ctr' => $ctr,
                'search_engine' => 'google',
                'location' => $country,
                'device' => strtolower($device),
                'checked_at' => $checkedAt->format('Y-m-d'),
            ];
        }

        return [
            'keywords' => array_values($keywordsMap),
            'rankings' => $rankings,
        ];
    }

    /**
     * Save keywords and rankings to database
     */
    public function saveKeywordsAndRankings(array $keywords, array $rankings, Carbon $checkedAt): int
    {
        $recordsProcessed = 0;

        // Create or update keywords
        $keywordIdMap = [];
        foreach ($keywords as $keywordData) {
            $keyword = Keyword::updateOrCreate(
                [
                    'website_id' => $keywordData['website_id'],
                    'keyword' => $keywordData['keyword'],
                ],
                [
                    'language' => $keywordData['language'],
                    'search_volume' => $keywordData['search_volume'],
                ]
            );

            $keywordIdMap[$keywordData['keyword']] = $keyword->id;
            $recordsProcessed++;
        }

        // Create ranking records
        foreach ($rankings as $rankingData) {
            $keywordId = $keywordIdMap[$rankingData['keyword']] ?? null;

            if (!$keywordId) {
                continue; // Skip if keyword not found
            }

            KeywordRanking::create([
                'keyword_id' => $keywordId,
                'position' => $rankingData['position'],
                'url' => $rankingData['url'],
                'clicks' => $rankingData['clicks'],
                'impressions' => $rankingData['impressions'],
                'ctr' => $rankingData['ctr'],
                'search_engine' => $rankingData['search_engine'],
                'location' => $rankingData['location'],
                'device' => $rankingData['device'],
                'checked_at' => $rankingData['checked_at'],
            ]);

            $recordsProcessed++;
        }

        return $recordsProcessed;
    }

    /**
     * Import and save search analytics (complete flow)
     */
    public function importAndSave(Carbon $startDate, Carbon $endDate): array
    {
        $syncLog = SyncLog::create([
            'integration_id' => $this->integration->id,
            'type' => 'import',
            'status' => 'success',
            'records_processed' => 0,
            'started_at' => now(),
        ]);

        try {
            // Fetch data from GSC API
            $gscData = $this->importSearchAnalytics($startDate, $endDate);

            // Transform to keywords and rankings
            $transformed = $this->transformToKeywordsAndRankings($gscData, $endDate);

            // Save to database
            $recordsProcessed = $this->saveKeywordsAndRankings(
                $transformed['keywords'],
                $transformed['rankings'],
                $endDate
            );

            // Update sync log
            $syncLog->update([
                'status' => 'success',
                'records_processed' => $recordsProcessed,
                'completed_at' => now(),
            ]);

            // Update integration last_sync_at
            $this->integration->update(['last_sync_at' => now()]);

            // Mark integration as active if pending
            if ($this->integration->status === 'pending') {
                $this->integration->markAsActive();
            }

            return [
                'success' => true,
                'keywords_count' => count($transformed['keywords']),
                'rankings_count' => count($transformed['rankings']),
                'records_processed' => $recordsProcessed,
            ];

        } catch (\Exception $e) {
            $syncLog->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);

            $this->integration->markAsError();

            throw $e;
        }
    }
}
