<?php

namespace Tests\Feature;

use App\Models\Integration;
use App\Models\Keyword;
use App\Models\KeywordRanking;
use App\Models\SyncLog;
use App\Models\Website;
use App\Services\Google\GoogleOAuthService;
use App\Services\Google\SearchConsoleClient;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SearchConsoleClientTest extends TestCase
{
    use RefreshDatabase;

    protected SearchConsoleClient $client;
    protected Integration $integration;
    protected Website $website;
    protected GoogleOAuthService $oauthService;

    protected function setUp(): void
    {
        parent::setUp();

        // Create website mock
        $this->website = Website::factory()->make(['id' => 1]);

        // Create integration mock with valid credentials
        $this->integration = \Mockery::mock(Integration::class)->makePartial();
        $this->integration->id = 1;
        $this->integration->website_id = 1;
        $this->integration->service = 'gsc';
        $this->integration->site_url = 'https://example.com/';
        $this->integration->status = 'active';
        $this->integration->credentials = [
            'access_token' => 'valid-access-token',
            'refresh_token' => 'valid-refresh-token',
            'expires_at' => now()->addHour()->toIso8601String(),
        ];

        // Mock website relationship
        $this->integration->shouldReceive('website')->andReturn($this->website);

        $this->oauthService = \Mockery::mock(GoogleOAuthService::class);
        $this->client = new SearchConsoleClient($this->integration, $this->oauthService);
    }

    /** @test */
    public function it_can_test_connection_with_valid_credentials()
    {
        $this->oauthService->shouldReceive('getValidAccessToken')
            ->once()
            ->with($this->integration)
            ->andReturn('valid-access-token');

        Http::fake([
            'searchconsole.googleapis.com/webmasters/v3/sites*' => Http::response([
                'siteEntry' => [
                    ['siteUrl' => 'https://example.com/', 'permissionLevel' => 'siteOwner'],
                ],
            ], 200),
        ]);

        $result = $this->client->testConnection();

        $this->assertTrue($result);
    }

    /** @test */
    public function it_returns_false_on_invalid_credentials()
    {
        $this->oauthService->shouldReceive('getValidAccessToken')
            ->once()
            ->with($this->integration)
            ->andReturn('invalid-access-token');

        Http::fake([
            'searchconsole.googleapis.com/*' => Http::response([
                'error' => ['code' => 401, 'message' => 'Invalid credentials'],
            ], 401),
        ]);

        $result = $this->client->testConnection();

        $this->assertFalse($result);
    }

    /** @test */
    public function it_fetches_available_gsc_properties()
    {
        $this->oauthService->shouldReceive('getValidAccessToken')
            ->once()
            ->andReturn('valid-access-token');

        Http::fake([
            'searchconsole.googleapis.com/webmasters/v3/sites*' => Http::response([
                'siteEntry' => [
                    ['siteUrl' => 'https://example.com/', 'permissionLevel' => 'siteOwner'],
                    ['siteUrl' => 'sc-domain:example.com', 'permissionLevel' => 'siteOwner'],
                    ['siteUrl' => 'https://blog.example.com/', 'permissionLevel' => 'siteFullUser'],
                ],
            ], 200),
        ]);

        $properties = $this->client->getAvailableProperties();

        $this->assertIsArray($properties);
        $this->assertCount(3, $properties);
        $this->assertEquals('https://example.com/', $properties[0]['siteUrl']);
        $this->assertEquals('siteOwner', $properties[0]['permissionLevel']);
    }

    /** @test */
    public function it_imports_search_analytics_for_date_range()
    {
        $startDate = Carbon::parse('2025-11-01');
        $endDate = Carbon::parse('2025-11-07');

        $this->oauthService->shouldReceive('getValidAccessToken')
            ->once()
            ->andReturn('valid-access-token');

        Http::fake([
            'searchconsole.googleapis.com/webmasters/v3/sites/*/searchAnalytics/query' => Http::response([
                'rows' => [
                    [
                        'keys' => ['wordpress seo', 'https://example.com/seo-guide', 'USA', 'mobile'],
                        'clicks' => 45,
                        'impressions' => 890,
                        'ctr' => 0.0506,
                        'position' => 8.3,
                    ],
                    [
                        'keys' => ['seo tips', 'https://example.com/tips', 'USA', 'desktop'],
                        'clicks' => 123,
                        'impressions' => 2340,
                        'ctr' => 0.0526,
                        'position' => 4.1,
                    ],
                ],
            ], 200),
        ]);

        $result = $this->client->importSearchAnalytics($startDate, $endDate);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('rows', $result);
        $this->assertCount(2, $result['rows']);
        $this->assertEquals('wordpress seo', $result['rows'][0]['keys'][0]);
        $this->assertEquals(45, $result['rows'][0]['clicks']);
    }

    /** @test */
    public function it_handles_empty_search_analytics_data()
    {
        $startDate = Carbon::parse('2025-11-01');
        $endDate = Carbon::parse('2025-11-07');

        $this->oauthService->shouldReceive('getValidAccessToken')
            ->once()
            ->andReturn('valid-access-token');

        Http::fake([
            'searchconsole.googleapis.com/*' => Http::response([
                'rows' => [],
            ], 200),
        ]);

        $result = $this->client->importSearchAnalytics($startDate, $endDate);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('rows', $result);
        $this->assertEmpty($result['rows']);
    }

    /** @test */
    public function it_transforms_gsc_response_to_keywords_and_rankings()
    {
        $gscData = [
            'rows' => [
                [
                    'keys' => ['wordpress seo', 'https://example.com/seo-guide', 'USA', 'mobile'],
                    'clicks' => 45,
                    'impressions' => 890,
                    'ctr' => 0.0506,
                    'position' => 8.3,
                ],
                [
                    'keys' => ['wordpress seo', 'https://example.com/seo-guide', 'USA', 'desktop'],
                    'clicks' => 67,
                    'impressions' => 1200,
                    'ctr' => 0.0558,
                    'position' => 7.8,
                ],
            ],
        ];

        $transformed = $this->client->transformToKeywordsAndRankings($gscData, Carbon::parse('2025-11-07'));

        $this->assertIsArray($transformed);
        $this->assertArrayHasKey('keywords', $transformed);
        $this->assertArrayHasKey('rankings', $transformed);

        // Should have 1 unique keyword
        $this->assertCount(1, $transformed['keywords']);
        $this->assertEquals('wordpress seo', $transformed['keywords'][0]['keyword']);
        $this->assertEquals(2090, $transformed['keywords'][0]['search_volume']); // 890 + 1200 impressions

        // Should have 2 rankings (different devices)
        $this->assertCount(2, $transformed['rankings']);
        $this->assertEquals('mobile', $transformed['rankings'][0]['device']);
        $this->assertEquals('desktop', $transformed['rankings'][1]['device']);
    }

    /** @test */
    public function it_creates_keywords_and_rankings_in_database()
    {
        // This test will be covered in E2E tests with real tenant database
        $this->markTestSkipped('Requires tenant database - will be tested in E2E');

        // NOTE: When testing in E2E, verify:
        // 1. Keywords created/updated with correct search volume
        // 2. KeywordRankings created with correct data
        // 3. Duplicate keywords handled (updateOrCreate)
        // 4. Multiple devices create separate ranking records
    }

    /** @test */
    public function it_handles_pagination_for_large_datasets()
    {
        $startDate = Carbon::parse('2025-11-01');
        $endDate = Carbon::parse('2025-11-07');

        $this->oauthService->shouldReceive('getValidAccessToken')
            ->once() // Token is fetched once and reused for all pages
            ->andReturn('valid-access-token');

        // Mock first page with 25K rows (max)
        $firstPageRows = array_fill(0, 25000, [
            'keys' => ['keyword', 'url', 'USA', 'mobile'],
            'clicks' => 1,
            'impressions' => 10,
            'ctr' => 0.1,
            'position' => 10.0,
        ]);

        // Mock second page with remaining rows
        $secondPageRows = array_fill(0, 100, [
            'keys' => ['keyword2', 'url', 'USA', 'mobile'],
            'clicks' => 1,
            'impressions' => 10,
            'ctr' => 0.1,
            'position' => 10.0,
        ]);

        Http::fake([
            'searchconsole.googleapis.com/webmasters/v3/sites/*/searchAnalytics/query' => Http::sequence()
                ->push(['rows' => $firstPageRows], 200)
                ->push(['rows' => $secondPageRows], 200),
        ]);

        $result = $this->client->importSearchAnalytics($startDate, $endDate, 25100);

        $this->assertArrayHasKey('rows', $result);
        // Should have fetched from both pages
        $this->assertGreaterThan(25000, count($result['rows']));
    }

    /** @test */
    public function it_respects_25k_row_limit_per_request()
    {
        $startDate = Carbon::parse('2025-11-01');
        $endDate = Carbon::parse('2025-11-07');

        $this->oauthService->shouldReceive('getValidAccessToken')
            ->once()
            ->andReturn('valid-access-token');

        Http::fake([
            'searchconsole.googleapis.com/*' => Http::response(['rows' => []], 200),
        ]);

        $this->client->importSearchAnalytics($startDate, $endDate, 10000);

        // Verify request includes rowLimit parameter
        Http::assertSent(function ($request) {
            $body = json_decode($request->body(), true);
            return isset($body['rowLimit']) && $body['rowLimit'] <= 25000;
        });
    }

    /** @test */
    public function it_handles_api_rate_limiting()
    {
        $startDate = Carbon::parse('2025-11-01');
        $endDate = Carbon::parse('2025-11-07');

        $this->oauthService->shouldReceive('getValidAccessToken')
            ->once()
            ->andReturn('valid-access-token');

        Http::fake([
            'searchconsole.googleapis.com/*' => Http::response([
                'error' => ['code' => 429, 'message' => 'Rate limit exceeded'],
            ], 429),
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Rate limit exceeded');

        $this->client->importSearchAnalytics($startDate, $endDate);
    }

    /** @test */
    public function it_logs_sync_progress()
    {
        // This test will be covered in E2E tests
        $this->markTestSkipped('Requires tenant database - will be tested in E2E');

        // NOTE: When testing in E2E, verify:
        // 1. SyncLog created with started_at timestamp
        // 2. Records_processed updated during import
        // 3. Completed_at set when finished
        // 4. Status set to 'success' or 'failed'
        // 5. Error_message populated on failures
    }

    /** @test */
    public function it_handles_api_errors_gracefully()
    {
        $startDate = Carbon::parse('2025-11-01');
        $endDate = Carbon::parse('2025-11-07');

        $this->oauthService->shouldReceive('getValidAccessToken')
            ->once()
            ->andReturn('valid-access-token');

        Http::fake([
            'searchconsole.googleapis.com/*' => Http::response([
                'error' => [
                    'code' => 403,
                    'message' => 'User does not have sufficient permissions',
                    'status' => 'PERMISSION_DENIED',
                ],
            ], 403),
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Search Console API error');

        $this->client->importSearchAnalytics($startDate, $endDate);
    }
}
