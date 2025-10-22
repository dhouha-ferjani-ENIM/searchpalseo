# DataForSEO API Integration Guide for SearchPal

## Overview

DataForSEO will be the primary data source for SEO intelligence in SearchPal. This guide provides comprehensive integration details, API endpoints, usage strategies, and implementation examples.

---

## DataForSEO Account Setup

### Required Steps

1. **Create Account:** https://dataforseo.com
2. **Get API Credentials:**
   - Login → Account → API Access
   - Copy Login (email)
   - Copy Password (API key)
3. **Set Up Billing:**
   - Add payment method
   - Consider prepaid balance for better rates
4. **Review Pricing:**
   - Most endpoints: $0.2 - $10 per request
   - Check latest pricing: https://dataforseo.com/pricing

### Environment Configuration

**.env:**
```env
DATAFORSEO_LOGIN=your-email@example.com
DATAFORSEO_PASSWORD=your-api-key
DATAFORSEO_SANDBOX=false  # Set to true for testing
```

**config/services.php:**
```php
'dataforseo' => [
    'login' => env('DATAFORSEO_LOGIN'),
    'password' => env('DATAFORSEO_PASSWORD'),
    'base_url' => env('DATAFORSEO_SANDBOX', false)
        ? 'https://sandbox.dataforseo.com'
        : 'https://api.dataforseo.com',
    'version' => 'v3',
],
```

---

## API Client Implementation

### Base API Client

**app/Services/DataForSEO/Client.php:**
```php
<?php

namespace App\Services\DataForSEO;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Client
{
    protected string $baseUrl;
    protected string $login;
    protected string $password;

    public function __construct()
    {
        $this->baseUrl = config('services.dataforseo.base_url');
        $this->login = config('services.dataforseo.login');
        $this->password = config('services.dataforseo.password');
    }

    protected function client(): PendingRequest
    {
        return Http::withBasicAuth($this->login, $this->password)
            ->timeout(60)
            ->retry(3, 1000)
            ->withHeaders([
                'Content-Type' => 'application/json',
            ]);
    }

    public function post(string $endpoint, array $data = []): array
    {
        $url = "{$this->baseUrl}/{$endpoint}";

        Log::info('DataForSEO API Request', [
            'endpoint' => $endpoint,
            'data' => $data,
        ]);

        $response = $this->client()->post($url, $data);

        $this->handleErrors($response);

        $result = $response->json();

        Log::info('DataForSEO API Response', [
            'endpoint' => $endpoint,
            'status' => $result['status_code'] ?? null,
            'cost' => $result['cost'] ?? null,
        ]);

        return $result;
    }

    public function get(string $endpoint): array
    {
        $url = "{$this->baseUrl}/{$endpoint}";
        $response = $this->client()->get($url);

        $this->handleErrors($response);

        return $response->json();
    }

    protected function handleErrors(Response $response): void
    {
        if ($response->failed()) {
            $error = $response->json();

            Log::error('DataForSEO API Error', [
                'status' => $response->status(),
                'error' => $error,
            ]);

            throw new \Exception(
                $error['status_message'] ?? 'DataForSEO API request failed',
                $response->status()
            );
        }
    }

    public function checkBalance(): float
    {
        $response = $this->get('v3/appendix/user_data');

        return $response['tasks'][0]['result']['money']['balance'] ?? 0.0;
    }
}
```

---

## Core API Services

### 1. Keywords Research Service

**app/Services/DataForSEO/KeywordsService.php:**
```php
<?php

namespace App\Services\DataForSEO;

use App\Models\Keyword;
use App\Models\Website;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class KeywordsService
{
    public function __construct(protected Client $client)
    {
    }

    /**
     * Get keyword suggestions for a seed keyword
     */
    public function getSuggestions(string $keyword, string $language = 'en', string $location = 'United States'): Collection
    {
        $cacheKey = "keywords:suggestions:{$keyword}:{$language}:{$location}";

        return Cache::remember($cacheKey, 86400, function () use ($keyword, $language, $location) {
            $response = $this->client->post('v3/dataforseo_labs/google/keyword_suggestions/live', [[
                'keyword' => $keyword,
                'language_code' => $language,
                'location_name' => $location,
                'include_seed_keyword' => true,
                'limit' => 100,
            ]]);

            return collect($response['tasks'][0]['result'] ?? [])
                ->map(fn ($item) => [
                    'keyword' => $item['keyword'],
                    'search_volume' => $item['keyword_info']['search_volume'] ?? 0,
                    'cpc' => $item['keyword_info']['cpc'] ?? 0,
                    'competition' => $item['keyword_info']['competition'] ?? 0,
                    'difficulty' => $item['keyword_properties']['keyword_difficulty'] ?? null,
                ]);
        });
    }

    /**
     * Get keyword metrics for specific keywords
     */
    public function getKeywordMetrics(array $keywords, string $language = 'en', string $location = 'United States'): Collection
    {
        $response = $this->client->post('v3/keywords_data/google_ads/search_volume/live', [[
            'keywords' => $keywords,
            'language_code' => $language,
            'location_name' => $location,
        ]]);

        return collect($response['tasks'][0]['result'] ?? [])
            ->map(fn ($item) => [
                'keyword' => $item['keyword'],
                'search_volume' => $item['search_volume'] ?? 0,
                'cpc' => $item['cpc'] ?? 0,
                'competition' => $item['competition'] ?? 0,
                'monthly_searches' => $item['monthly_searches'] ?? [],
            ]);
    }

    /**
     * Find keyword opportunities for a website
     */
    public function findOpportunities(Website $website, int $limit = 50): Collection
    {
        // Get competitor keywords that the website doesn't rank for
        $response = $this->client->post('v3/dataforseo_labs/google/relevant_pages/live', [[
            'target' => $website->url,
            'location_name' => 'United States',
            'language_code' => 'en',
            'limit' => $limit,
            'filters' => [
                ['avg_position', '>', 10], // Not in top 10
            ],
        ]]);

        return collect($response['tasks'][0]['result'][0]['items'] ?? [])
            ->map(fn ($item) => [
                'keyword' => $item['keyword_data']['keyword'] ?? null,
                'search_volume' => $item['keyword_data']['keyword_info']['search_volume'] ?? 0,
                'current_position' => $item['avg_position'] ?? null,
                'opportunity_score' => $this->calculateOpportunityScore($item),
            ])
            ->sortByDesc('opportunity_score');
    }

    /**
     * Get keyword rankings for a website
     */
    public function getRankings(string $domain, array $keywords, string $language = 'en', string $location = 'United States'): Collection
    {
        $response = $this->client->post('v3/dataforseo_labs/google/bulk_keyword_difficulty/live', [[
            'keywords' => $keywords,
            'language_code' => $language,
            'location_name' => $location,
        ]]);

        return collect($response['tasks'][0]['result'] ?? []);
    }

    protected function calculateOpportunityScore(array $item): float
    {
        $searchVolume = $item['keyword_data']['keyword_info']['search_volume'] ?? 0;
        $position = $item['avg_position'] ?? 100;
        $difficulty = $item['keyword_data']['keyword_properties']['keyword_difficulty'] ?? 50;

        // Higher score = better opportunity
        // Formula: (search_volume / 100) * (100 - difficulty) * (100 - position) / 1000
        return ($searchVolume / 100) * (100 - $difficulty) * (100 - $position) / 1000;
    }
}
```

### 2. SERP Analysis Service

**app/Services/DataForSEO/SerpService.php:**
```php
<?php

namespace App\Services\DataForSEO;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class SerpService
{
    public function __construct(protected Client $client)
    {
    }

    /**
     * Get SERP results for a keyword
     */
    public function search(string $keyword, string $language = 'en', string $location = 'United States', int $depth = 100): Collection
    {
        $cacheKey = "serp:search:{$keyword}:{$language}:{$location}";

        return Cache::remember($cacheKey, 3600, function () use ($keyword, $language, $location, $depth) {
            $response = $this->client->post('v3/serp/google/organic/live/advanced', [[
                'keyword' => $keyword,
                'language_code' => $language,
                'location_name' => $location,
                'depth' => $depth,
                'device' => 'desktop',
                'os' => 'windows',
            ]]);

            return collect($response['tasks'][0]['result'][0]['items'] ?? [])
                ->map(fn ($item) => [
                    'type' => $item['type'] ?? 'organic',
                    'rank' => $item['rank_group'] ?? null,
                    'domain' => $item['domain'] ?? null,
                    'url' => $item['url'] ?? null,
                    'title' => $item['title'] ?? null,
                    'description' => $item['description'] ?? null,
                    'breadcrumb' => $item['breadcrumb'] ?? null,
                ]);
        });
    }

    /**
     * Get featured snippets for a keyword
     */
    public function getFeaturedSnippets(string $keyword, string $language = 'en'): ?array
    {
        $results = $this->search($keyword, $language);

        $featuredSnippet = $results->firstWhere('type', 'featured_snippet');

        return $featuredSnippet ? [
            'type' => $featuredSnippet['type'],
            'domain' => $featuredSnippet['domain'],
            'title' => $featuredSnippet['title'],
            'description' => $featuredSnippet['description'],
        ] : null;
    }

    /**
     * Analyze SERP competitors
     */
    public function analyzeCompetitors(string $keyword, string $targetDomain, int $topN = 10): array
    {
        $results = $this->search($keyword);

        $competitors = $results
            ->where('type', 'organic')
            ->where('domain', '!=', $targetDomain)
            ->take($topN)
            ->values();

        $targetRank = $results
            ->where('domain', $targetDomain)
            ->first()['rank'] ?? null;

        return [
            'target_rank' => $targetRank,
            'competitors' => $competitors->toArray(),
            'total_results' => $results->count(),
            'serp_features' => $results->pluck('type')->unique()->values()->toArray(),
        ];
    }

    /**
     * Track rankings over time
     */
    public function trackRankings(string $keyword, array $domains, string $language = 'en'): array
    {
        $results = $this->search($keyword, $language);

        $rankings = [];

        foreach ($domains as $domain) {
            $result = $results->firstWhere('domain', $domain);

            $rankings[$domain] = [
                'position' => $result['rank'] ?? null,
                'url' => $result['url'] ?? null,
                'checked_at' => now(),
            ];
        }

        return $rankings;
    }
}
```

### 3. On-Page SEO Analysis Service

**app/Services/DataForSEO/OnPageService.php:**
```php
<?php

namespace App\Services\DataForSEO;

use App\Models\Page;
use App\Models\Website;
use Illuminate\Support\Collection;

class OnPageService
{
    public function __construct(protected Client $client)
    {
    }

    /**
     * Create a crawl task for a website
     */
    public function createCrawlTask(Website $website): string
    {
        $response = $this->client->post('v3/on_page/task_post', [[
            'target' => $website->url,
            'max_crawl_pages' => $this->getMaxPagesForPlan($website->tenant->plan),
            'load_resources' => true,
            'enable_javascript' => true,
            'custom_js' => null,
            'browser_screen_width' => 1920,
            'browser_screen_height' => 1080,
            'accept_language' => $website->default_language,
        ]]);

        $taskId = $response['tasks'][0]['id'] ?? null;

        if (!$taskId) {
            throw new \Exception('Failed to create crawl task');
        }

        return $taskId;
    }

    /**
     * Get crawl task status
     */
    public function getTaskStatus(string $taskId): array
    {
        $response = $this->client->get("v3/on_page/summary/{$taskId}");

        return $response['tasks'][0]['result'][0] ?? [];
    }

    /**
     * Get crawled pages
     */
    public function getPages(string $taskId): Collection
    {
        $response = $this->client->post("v3/on_page/pages", [[
            'id' => $taskId,
            'limit' => 1000,
        ]]);

        return collect($response['tasks'][0]['result'][0]['items'] ?? [])
            ->map(fn ($item) => [
                'url' => $item['url'] ?? null,
                'status_code' => $item['status_code'] ?? null,
                'title' => $item['meta']['title'] ?? null,
                'description' => $item['meta']['description'] ?? null,
                'h1' => $item['meta']['htags']['h1'][0] ?? null,
                'word_count' => $item['meta']['content']['plain_text_word_count'] ?? 0,
                'images_count' => $item['meta']['images_count'] ?? 0,
                'internal_links_count' => $item['meta']['internal_links_count'] ?? 0,
                'external_links_count' => $item['meta']['external_links_count'] ?? 0,
                'page_timing' => $item['page_timing'] ?? null,
                'on_page_score' => $item['onpage_score'] ?? 0,
                'checks' => $item['checks'] ?? [],
            ]);
    }

    /**
     * Get page-specific SEO issues
     */
    public function getPageIssues(string $taskId, string $pageUrl): array
    {
        $response = $this->client->post("v3/on_page/pages", [[
            'id' => $taskId,
            'filters' => [
                ['url', '=', $pageUrl],
            ],
        ]]);

        $page = $response['tasks'][0]['result'][0]['items'][0] ?? null;

        if (!$page) {
            return [];
        }

        $checks = $page['checks'] ?? [];
        $issues = [];

        // Meta issues
        if (!($checks['no_title'] ?? true)) {
            $issues[] = [
                'severity' => 'critical',
                'category' => 'meta',
                'type' => 'missing_title',
                'message' => 'Page is missing a title tag',
            ];
        }

        if (!($checks['no_description'] ?? true)) {
            $issues[] = [
                'severity' => 'critical',
                'category' => 'meta',
                'type' => 'missing_description',
                'message' => 'Page is missing a meta description',
            ];
        }

        if (!($checks['title_too_long'] ?? true)) {
            $issues[] = [
                'severity' => 'warning',
                'category' => 'meta',
                'type' => 'title_too_long',
                'message' => 'Title tag exceeds recommended length',
            ];
        }

        // Heading issues
        if (!($checks['no_h1_tag'] ?? true)) {
            $issues[] = [
                'severity' => 'critical',
                'category' => 'content',
                'type' => 'missing_h1',
                'message' => 'Page is missing an H1 tag',
            ];
        }

        // Content issues
        if (!($checks['low_content_rate'] ?? true)) {
            $issues[] = [
                'severity' => 'warning',
                'category' => 'content',
                'type' => 'thin_content',
                'message' => 'Page has low content-to-code ratio',
            ];
        }

        // Image issues
        if (!($checks['has_html_images'] ?? true)) {
            $imagesMissingAlt = $page['meta']['images_without_alt'] ?? 0;
            if ($imagesMissingAlt > 0) {
                $issues[] = [
                    'severity' => 'warning',
                    'category' => 'technical',
                    'type' => 'missing_alt_text',
                    'message' => "{$imagesMissingAlt} images are missing alt text",
                ];
            }
        }

        return $issues;
    }

    /**
     * Get website-wide SEO summary
     */
    public function getSummary(string $taskId): array
    {
        $response = $this->client->get("v3/on_page/summary/{$taskId}");

        $result = $response['tasks'][0]['result'][0] ?? [];

        return [
            'crawl_status' => $result['crawl_status'] ?? null,
            'pages_crawled' => $result['pages_in_sitemap'] ?? 0,
            'total_checks' => [
                'errors' => $result['checks']['errors'] ?? 0,
                'warnings' => $result['checks']['warnings'] ?? 0,
                'notices' => $result['checks']['notices'] ?? 0,
            ],
            'performance' => [
                'avg_response_time' => $result['page_metrics']['avg_time_to_interactive'] ?? null,
                'avg_size' => $result['page_metrics']['avg_size'] ?? null,
            ],
        ];
    }

    protected function getMaxPagesForPlan(string $plan): int
    {
        return match ($plan) {
            'starter' => 500,
            'professional' => 2000,
            'agency' => 10000,
            'enterprise' => 50000,
            default => 100,
        };
    }
}
```

### 4. Backlinks Analysis Service

**app/Services/DataForSEO/BacklinksService.php:**
```php
<?php

namespace App\Services\DataForSEO;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class BacklinksService
{
    public function __construct(protected Client $client)
    {
    }

    /**
     * Get backlink summary for a domain
     */
    public function getSummary(string $target): array
    {
        $cacheKey = "backlinks:summary:{$target}";

        return Cache::remember($cacheKey, 86400, function () use ($target) {
            $response = $this->client->post('v3/backlinks/summary/live', [[
                'target' => $target,
                'internal_list_limit' => 10,
                'include_subdomains' => true,
            ]]);

            $result = $response['tasks'][0]['result'][0]['items'][0] ?? [];

            return [
                'backlinks' => $result['backlinks'] ?? 0,
                'referring_domains' => $result['referring_domains'] ?? 0,
                'referring_ips' => $result['referring_ips'] ?? 0,
                'rank' => $result['rank'] ?? 0,
                'domain_trust' => $result['domain_trust'] ?? 0,
                'first_seen' => $result['first_seen'] ?? null,
                'lost_date' => $result['lost_date'] ?? null,
            ];
        });
    }

    /**
     * Get backlinks for a target
     */
    public function getBacklinks(string $target, int $limit = 100, array $filters = []): Collection
    {
        $response = $this->client->post('v3/backlinks/backlinks/live', [[
            'target' => $target,
            'limit' => $limit,
            'filters' => $filters,
            'order_by' => ['rank,desc'],
        ]]);

        return collect($response['tasks'][0]['result'][0]['items'] ?? [])
            ->map(fn ($item) => [
                'url_from' => $item['url_from'] ?? null,
                'url_to' => $item['url_to'] ?? null,
                'domain_from' => $item['domain_from'] ?? null,
                'page_from_rank' => $item['page_from_rank'] ?? 0,
                'anchor' => $item['anchor'] ?? null,
                'dofollow' => $item['dofollow'] ?? false,
                'first_seen' => $item['first_seen'] ?? null,
            ]);
    }

    /**
     * Get referring domains
     */
    public function getReferringDomains(string $target, int $limit = 100): Collection
    {
        $response = $this->client->post('v3/backlinks/referring_domains/live', [[
            'target' => $target,
            'limit' => $limit,
            'order_by' => ['rank,desc'],
        ]]);

        return collect($response['tasks'][0]['result'][0]['items'] ?? [])
            ->map(fn ($item) => [
                'domain' => $item['domain_from'] ?? null,
                'backlinks' => $item['backlinks'] ?? 0,
                'rank' => $item['rank'] ?? 0,
                'first_seen' => $item['first_seen'] ?? null,
            ]);
    }

    /**
     * Get lost backlinks
     */
    public function getLostBacklinks(string $target, int $limit = 50): Collection
    {
        $filters = [
            ['is_lost', '=', true],
        ];

        return $this->getBacklinks($target, $limit, $filters);
    }

    /**
     * Analyze competitor backlinks
     */
    public function analyzeCompetitors(string $targetDomain, array $competitorDomains): array
    {
        $targetBacklinks = $this->getSummary($targetDomain);

        $competitors = [];
        foreach ($competitorDomains as $domain) {
            $competitors[$domain] = $this->getSummary($domain);
        }

        return [
            'target' => $targetBacklinks,
            'competitors' => $competitors,
            'gap_analysis' => $this->calculateBacklinkGap($targetBacklinks, $competitors),
        ];
    }

    protected function calculateBacklinkGap(array $target, array $competitors): array
    {
        $avgCompetitorBacklinks = collect($competitors)->avg('backlinks');
        $avgCompetitorDomains = collect($competitors)->avg('referring_domains');

        return [
            'backlinks_gap' => $avgCompetitorBacklinks - $target['backlinks'],
            'domains_gap' => $avgCompetitorDomains - $target['referring_domains'],
            'opportunities' => $avgCompetitorBacklinks > $target['backlinks'],
        ];
    }
}
```

---

## Integration Jobs

### 1. Sync Keywords Job

**app/Jobs/SyncKeywordsFromDataForSEO.php:**
```php
<?php

namespace App\Jobs;

use App\Models\Website;
use App\Services\DataForSEO\KeywordsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SyncKeywordsFromDataForSEO implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Website $website,
        public array $seedKeywords = [],
    ) {
    }

    public function handle(KeywordsService $service): void
    {
        foreach ($this->seedKeywords as $keyword) {
            $suggestions = $service->getSuggestions(
                $keyword,
                $this->website->default_language
            );

            foreach ($suggestions as $suggestion) {
                $this->website->keywords()->updateOrCreate(
                    [
                        'keyword' => $suggestion['keyword'],
                        'language' => $this->website->default_language,
                    ],
                    [
                        'search_volume' => $suggestion['search_volume'],
                        'difficulty' => $suggestion['difficulty'],
                        'cpc' => $suggestion['cpc'],
                        'opportunity_score' => $this->calculateOpportunityScore($suggestion),
                    ]
                );
            }
        }
    }

    protected function calculateOpportunityScore(array $keyword): float
    {
        $volume = $keyword['search_volume'];
        $difficulty = $keyword['difficulty'] ?? 50;

        return ($volume / 100) * (100 - $difficulty);
    }
}
```

### 2. Track Rankings Job

**app/Jobs/TrackRankingsJob.php:**
```php
<?php

namespace App\Jobs;

use App\Models\Keyword;
use App\Models\Website;
use App\Services\DataForSEO\SerpService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class TrackRankingsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Website $website,
    ) {
    }

    public function handle(SerpService $service): void
    {
        $keywords = $this->website->keywords()
            ->where('track_ranking', true)
            ->get();

        foreach ($keywords as $keyword) {
            $rankings = $service->trackRankings(
                $keyword->keyword,
                [$this->website->url],
                $this->website->default_language
            );

            $position = $rankings[$this->website->url]['position'] ?? null;

            $keyword->rankings()->create([
                'position' => $position,
                'url' => $rankings[$this->website->url]['url'] ?? null,
                'search_engine' => 'google',
                'location' => 'United States',
                'device' => 'desktop',
                'checked_at' => now(),
            ]);
        }
    }
}
```

---

## Cost Management

### API Usage Tracking

**app/Models/ApiUsageLog.php:**
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiUsageLog extends Model
{
    protected $fillable = [
        'tenant_id',
        'service',
        'endpoint',
        'cost',
        'request_data',
        'response_data',
        'status',
    ];

    protected $casts = [
        'cost' => 'decimal:4',
        'request_data' => 'array',
        'response_data' => 'array',
    ];

    public static function logUsage(string $service, string $endpoint, float $cost, array $requestData = []): void
    {
        static::create([
            'tenant_id' => tenant()?->id,
            'service' => $service,
            'endpoint' => $endpoint,
            'cost' => $cost,
            'request_data' => $requestData,
            'status' => 'completed',
        ]);
    }
}
```

### Budget Alerts

**app/Services/BudgetMonitor.php:**
```php
<?php

namespace App\Services;

use App\Models\ApiUsageLog;
use App\Models\Tenant;
use App\Notifications\BudgetLimitReached;

class BudgetMonitor
{
    public function checkBudget(Tenant $tenant): array
    {
        $monthlyLimit = $tenant->settings['api_budget_limit'] ?? 100; // USD

        $currentSpend = ApiUsageLog::where('tenant_id', $tenant->id)
            ->whereMonth('created_at', now()->month)
            ->sum('cost');

        $percentage = ($currentSpend / $monthlyLimit) * 100;

        if ($percentage >= 90 && $percentage < 100) {
            $tenant->owner->notify(new BudgetLimitReached($currentSpend, $monthlyLimit, 90));
        }

        if ($percentage >= 100) {
            $tenant->owner->notify(new BudgetLimitReached($currentSpend, $monthlyLimit, 100));
            $this->pauseApiCalls($tenant);
        }

        return [
            'current_spend' => $currentSpend,
            'monthly_limit' => $monthlyLimit,
            'percentage' => $percentage,
            'paused' => $percentage >= 100,
        ];
    }

    protected function pauseApiCalls(Tenant $tenant): void
    {
        $tenant->update([
            'settings->api_paused' => true,
        ]);
    }
}
```

---

## Caching Strategy

### Cache Configuration

**config/cache.php additions:**
```php
'dataforseo' => [
    'keywords' => 86400, // 24 hours
    'serp' => 3600,      // 1 hour
    'backlinks' => 86400, // 24 hours
    'onpage' => 1800,    // 30 minutes
],
```

### Smart Caching Wrapper

**app/Services/DataForSEO/CachedClient.php:**
```php
<?php

namespace App\Services\DataForSEO;

use Illuminate\Support\Facades\Cache;

class CachedClient extends Client
{
    public function getCached(string $cacheKey, int $ttl, callable $callback): mixed
    {
        return Cache::remember($cacheKey, $ttl, $callback);
    }

    public function postCached(string $endpoint, array $data, int $ttl): array
    {
        $cacheKey = $this->generateCacheKey($endpoint, $data);

        return $this->getCached($cacheKey, $ttl, fn () => parent::post($endpoint, $data));
    }

    protected function generateCacheKey(string $endpoint, array $data): string
    {
        return 'dataforseo:' . md5($endpoint . json_encode($data));
    }
}
```

---

## Rate Limiting

**app/Services/DataForSEO/RateLimiter.php:**
```php
<?php

namespace App\Services\DataForSEO;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter as LaravelRateLimiter;

class RateLimiter
{
    protected int $maxRequests = 2000; // per day
    protected int $maxConcurrent = 10;

    public function attempt(string $tenantId, callable $callback): mixed
    {
        $key = "dataforseo:ratelimit:{$tenantId}";

        if (LaravelRateLimiter::tooManyAttempts($key, $this->maxRequests)) {
            throw new \Exception('DataForSEO API rate limit exceeded');
        }

        LaravelRateLimiter::hit($key, 86400); // 24 hours

        return $callback();
    }

    public function remaining(string $tenantId): int
    {
        $key = "dataforseo:ratelimit:{$tenantId}";

        return LaravelRateLimiter::remaining($key, $this->maxRequests);
    }
}
```

---

## Summary

### Recommended API Endpoints Priority

**Phase 1 (MVP):**
1. **On-Page API** - Website crawling and analysis
2. **Keywords Data API** - Basic keyword metrics
3. **SERP API** - Ranking tracking

**Phase 2:**
4. **DataForSEO Labs API** - Keyword suggestions and opportunities
5. **Backlinks API** - Link profile analysis

**Phase 3:**
6. **DataForSEO Trends API** - Historical data
7. **Merchant API** - E-commerce specific data

### Cost Optimization Tips

1. **Aggressive Caching:** Cache API responses for 24 hours minimum
2. **Batch Requests:** Combine multiple keywords in single request
3. **Prioritize Endpoints:** Use cheaper endpoints when possible
4. **Rate Limiting:** Prevent budget overruns
5. **User Limits:** Restrict API-heavy features by plan tier
6. **Scheduled Jobs:** Run expensive operations during off-peak hours

### Integration Checklist

- ✅ Set up DataForSEO account
- ✅ Configure API credentials
- ✅ Implement base client with authentication
- ✅ Create service classes for each API category
- ✅ Build jobs for background processing
- ✅ Implement caching strategy
- ✅ Add cost tracking and budget monitoring
- ✅ Set up rate limiting
- ✅ Create Filament interfaces for viewing data
- ✅ Schedule automated syncs

This implementation will provide SearchPal with comprehensive SEO data while managing costs effectively.
