<?php

namespace App\Services\Crawler;

use App\Models\Website;
use App\Models\Page;
use App\Models\PageContent;
use App\Services\Scraper\ContentScraperService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;

class PageCrawler
{
    protected ContentScraperService $scraper;

    public function __construct(ContentScraperService $scraper)
    {
        $this->scraper = $scraper;
    }

    /**
     * Crawl a website and store all pages
     *
     * @param Website $website
     * @param int|null $maxPages Maximum pages to crawl (null = unlimited)
     * @return array Statistics about the crawl
     */
    public function crawlWebsite(Website $website, ?int $maxPages = null): array
    {
        $maxPages = $maxPages ?? $website->max_pages_to_crawl ?? 100;

        Log::info('PageCrawler: Starting website crawl', [
            'website_id' => $website->id,
            'max_pages' => $maxPages,
        ]);

        // Get URLs from sitemap
        $urls = $this->getUrlsFromSitemap($website);

        if (empty($urls)) {
            Log::warning('No URLs found in sitemap, falling back to homepage', [
                'website_id' => $website->id,
            ]);
            $urls = [$website->url];
        }

        // Limit URLs
        $urlsToCrawl = array_slice($urls, 0, $maxPages);

        $stats = [
            'total_urls' => count($urls),
            'crawled' => 0,
            'success' => 0,
            'failed' => 0,
            'updated' => 0,
            'created' => 0,
            'errors' => [],
        ];

        foreach ($urlsToCrawl as $url) {
            try {
                $result = $this->crawlAndStorePage($website, $url);

                $stats['crawled']++;

                if ($result['success']) {
                    $stats['success']++;
                    $stats[$result['action']]++; // 'created' or 'updated'
                } else {
                    $stats['failed']++;
                    $stats['errors'][] = [
                        'url' => $url,
                        'error' => $result['error'],
                    ];
                }

                // Rate limiting: 0.5 second delay between requests
                usleep(500000);

            } catch (\Exception $e) {
                Log::error('PageCrawler: Error crawling URL', [
                    'url' => $url,
                    'error' => $e->getMessage(),
                ]);

                $stats['failed']++;
                $stats['errors'][] = [
                    'url' => $url,
                    'error' => $e->getMessage(),
                ];
            }
        }

        // Update website stats
        $website->update([
            'last_crawled_at' => now(),
            'total_pages' => $website->pages()->count(),
        ]);

        Log::info('PageCrawler: Crawl completed', $stats);

        return $stats;
    }

    /**
     * Crawl a single URL and store in database
     *
     * @param Website $website
     * @param string $url
     * @return array Result with success status and action taken
     */
    public function crawlAndStorePage(Website $website, string $url): array
    {
        // Scrape the URL
        $scrapeResult = $this->scraper->scrape($url);

        if (!$scrapeResult['success']) {
            return [
                'success' => false,
                'error' => $scrapeResult['error'],
                'action' => null,
            ];
        }

        $data = $scrapeResult['data'];
        $statusCode = $scrapeResult['status_code'];

        // Determine page type
        $pageType = $this->determinePageType($url, $data);

        // Generate content hash for change detection
        $contentHash = md5($data['title'] . $data['h1'] . $data['word_count']);

        // Check if page already exists
        $existingPage = Page::where('website_id', $website->id)
            ->where('url', $url)
            ->first();

        $action = 'created';

        if ($existingPage) {
            // Update existing page
            $existingPage->update([
                'title' => $data['title'],
                'meta_description' => $data['meta_description'],
                'h1' => $data['h1'],
                'word_count' => $data['word_count'],
                'language' => $website->default_language ?? 'en',
                'page_type' => $pageType,
                'last_crawled_at' => now(),
                'status_code' => $statusCode,
                'content_hash' => $contentHash,
            ]);

            $page = $existingPage;
            $action = 'updated';

        } else {
            // Create new page
            $page = Page::create([
                'website_id' => $website->id,
                'url' => $url,
                'title' => $data['title'],
                'meta_description' => $data['meta_description'],
                'h1' => $data['h1'],
                'word_count' => $data['word_count'],
                'language' => $website->default_language ?? 'en',
                'page_type' => $pageType,
                'last_crawled_at' => now(),
                'status_code' => $statusCode,
                'content_hash' => $contentHash,
            ]);
        }

        // Store or update page content
        $this->storePageContent($page, $data, $scrapeResult);

        return [
            'success' => true,
            'error' => null,
            'action' => $action,
            'page_id' => $page->id,
        ];
    }

    /**
     * Store page content in page_content table
     *
     * @param Page $page
     * @param array $data Extracted data from scraper
     * @param array $scrapeResult Full scrape result
     */
    protected function storePageContent(Page $page, array $data, array $scrapeResult): void
    {
        // Extract headings structure
        $headings = [
            'h1' => $data['h1'] ? [$data['h1']] : [],
            'h2' => $data['h2_tags'] ?? [],
            'h3' => $data['h3_tags'] ?? [],
        ];

        // Extract images (need to call extractImages separately)
        $images = [];

        // Delete existing content
        PageContent::where('page_id', $page->id)->delete();

        // Create new content record
        PageContent::create([
            'page_id' => $page->id,
            'raw_html' => null, // We don't store raw HTML from scraper currently
            'extracted_text' => null, // Could extract from body text
            'headings' => $headings,
            'images' => $images,
            'links' => [],
            'schema_markup' => [
                'has_faq' => $data['has_faq_schema'] ?? false,
                'has_howto' => $data['has_howto_schema'] ?? false,
            ],
            'created_at' => now(),
        ]);
    }

    /**
     * Determine page type from URL and content
     *
     * @param string $url
     * @param array $data
     * @return string
     */
    protected function determinePageType(string $url, array $data): string
    {
        $path = parse_url($url, PHP_URL_PATH);

        // Homepage detection
        if ($path === '/' || $path === '' || $path === '/index.html') {
            return 'homepage';
        }

        // Product page detection
        if (str_contains($url, '/product/') || str_contains($url, '/shop/')) {
            return 'product';
        }

        // Category page detection
        if (str_contains($url, '/category/') || str_contains($url, '/collection/')) {
            return 'category';
        }

        // Blog post detection
        if (str_contains($url, '/blog/') || str_contains($url, '/post/') || str_contains($url, '/article/')) {
            return 'blog';
        }

        // Default
        return 'other';
    }

    /**
     * Get URLs from website sitemap
     *
     * @param Website $website
     * @return array
     */
    protected function getUrlsFromSitemap(Website $website): array
    {
        $sitemapUrl = $website->sitemap_url ?? rtrim($website->url, '/') . '/sitemap.xml';

        try {
            $response = Http::timeout(10)
                ->withOptions(['verify' => false])
                ->get($sitemapUrl);

            if (!$response->successful()) {
                Log::warning('Failed to fetch sitemap', [
                    'url' => $sitemapUrl,
                    'status' => $response->status(),
                ]);
                return [];
            }

            return $this->parseSitemap($response->body());

        } catch (\Exception $e) {
            Log::warning('Error fetching sitemap', [
                'url' => $sitemapUrl,
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * Parse sitemap XML and extract URLs
     *
     * @param string $xml
     * @return array
     */
    protected function parseSitemap(string $xml): array
    {
        try {
            $parsed = simplexml_load_string($xml);

            if (!$parsed) {
                return [];
            }

            $urls = [];

            // Handle standard sitemap
            if (isset($parsed->url)) {
                foreach ($parsed->url as $urlElement) {
                    $urls[] = (string) $urlElement->loc;
                }
            }

            // Handle sitemap index (sitemaps containing other sitemaps)
            if (isset($parsed->sitemap)) {
                foreach ($parsed->sitemap as $sitemapElement) {
                    $subSitemapUrl = (string) $sitemapElement->loc;

                    // Fetch and parse sub-sitemap
                    try {
                        $response = Http::timeout(10)
                            ->withOptions(['verify' => false])
                            ->get($subSitemapUrl);

                        if ($response->successful()) {
                            $subUrls = $this->parseSitemap($response->body());
                            $urls = array_merge($urls, $subUrls);
                        }
                    } catch (\Exception $e) {
                        Log::warning('Failed to fetch sub-sitemap', [
                            'url' => $subSitemapUrl,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }

            return $urls;

        } catch (\Exception $e) {
            Log::warning('Failed to parse sitemap XML', [
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }
}
