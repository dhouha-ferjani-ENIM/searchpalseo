<?php

namespace App\Services\Audit;

use App\Models\SeoIssue;
use App\Models\Website;
use App\Services\Platform\WordPressClient;
use App\Services\Platform\WooCommerceClient;
use App\Services\Platform\ShopifyClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;

class WebsiteAuditor
{
    protected int $pagesAudited = 0;
    protected int $totalPages = 0;
    protected array $issuesFound = [];

    /**
     * Audit a website for SEO issues
     */
    public function audit(Website $website): array
    {
        Log::info('WebsiteAuditor: Starting audit', ['website_id' => $website->id]);

        // Choose audit method based on platform and credentials
        if ($website->connection_verified) {
            return $this->auditWithPlatformAPI($website);
        } else {
            return $this->auditWithCrawler($website);
        }
    }

    /**
     * Audit using platform API (WordPress, WooCommerce, Shopify)
     */
    protected function auditWithPlatformAPI(Website $website): array
    {
        Log::info('WebsiteAuditor: Using platform API', [
            'website_id' => $website->id,
            'platform' => $website->type,
        ]);

        return match ($website->type) {
            'wordpress' => $this->auditWordPress($website),
            'woocommerce' => $this->auditWooCommerce($website),
            'shopify' => $this->auditShopify($website),
            default => $this->auditWithCrawler($website),
        };
    }

    /**
     * Audit WordPress site using REST API
     */
    protected function auditWordPress(Website $website): array
    {
        try {
            $client = new WordPressClient($website);

            // Fetch all posts and pages
            $posts = $client->getAllPosts();
            $pages = $client->getAllPages();

            $allContent = array_merge($posts, $pages);
            $this->totalPages = count($allContent);

            Log::info('WordPress content fetched', [
                'posts' => count($posts),
                'pages' => count($pages),
                'total' => $this->totalPages,
            ]);

            // Analyze each piece of content
            foreach ($allContent as $content) {
                $this->analyzeWordPressContent($website, $content);
                $this->pagesAudited++;
            }

            return $this->getAuditResults();
        } catch (\Exception $e) {
            Log::error('WordPress audit failed, falling back to crawler', [
                'error' => $e->getMessage(),
            ]);

            return $this->auditWithCrawler($website);
        }
    }

    /**
     * Audit WooCommerce site
     */
    protected function auditWooCommerce(Website $website): array
    {
        try {
            // First audit WordPress content
            $wpResult = $this->auditWordPress($website);

            // Then audit WooCommerce products
            $wcClient = new WooCommerceClient($website);
            $products = $wcClient->getAllProducts();

            Log::info('WooCommerce products fetched', ['count' => count($products)]);

            foreach ($products as $product) {
                $this->analyzeWooCommerceProduct($website, $product);
                $this->pagesAudited++;
            }

            $this->totalPages += count($products);

            return $this->getAuditResults();
        } catch (\Exception $e) {
            Log::error('WooCommerce audit failed, falling back to crawler', [
                'error' => $e->getMessage(),
            ]);

            return $this->auditWithCrawler($website);
        }
    }

    /**
     * Audit Shopify store
     */
    protected function auditShopify(Website $website): array
    {
        try {
            $client = new ShopifyClient($website);

            // Fetch products and pages
            $products = $client->getAllProducts();
            $pages = $client->getAllPages();

            $allContent = array_merge($products, $pages);
            $this->totalPages = count($allContent);

            Log::info('Shopify content fetched', [
                'products' => count($products),
                'pages' => count($pages),
                'total' => $this->totalPages,
            ]);

            foreach ($allContent as $content) {
                $this->analyzeShopifyContent($website, $content);
                $this->pagesAudited++;
            }

            return $this->getAuditResults();
        } catch (\Exception $e) {
            Log::error('Shopify audit failed, falling back to crawler', [
                'error' => $e->getMessage(),
            ]);

            return $this->auditWithCrawler($website);
        }
    }

    /**
     * Audit using basic web crawler (fallback when no API credentials)
     */
    protected function auditWithCrawler(Website $website): array
    {
        Log::info('WebsiteAuditor: Using web crawler (fallback)', [
            'website_id' => $website->id,
        ]);

        $sitemap = $this->fetchSitemap($website);
        $urls = $this->extractUrlsFromSitemap($sitemap);

        // Limit to max_pages_to_crawl
        $maxPages = $website->max_pages_to_crawl ?? 100;
        $urlsToAudit = array_slice($urls, 0, $maxPages);

        $this->totalPages = count($urlsToAudit);

        foreach ($urlsToAudit as $url) {
            $this->auditUrl($website, $url);
            $this->pagesAudited++;

            // Be nice to the server
            usleep(500000); // 0.5 second delay
        }

        return $this->getAuditResults();
    }

    /**
     * Fetch sitemap XML
     */
    protected function fetchSitemap(Website $website): ?string
    {
        $sitemapUrl = $website->sitemap_url ?? rtrim($website->url, '/') . '/sitemap.xml';

        try {
            $response = Http::timeout(10)->get($sitemapUrl);

            if ($response->successful()) {
                return $response->body();
            }
        } catch (\Exception $e) {
            Log::warning('Failed to fetch sitemap', [
                'url' => $sitemapUrl,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * Extract URLs from sitemap XML
     */
    protected function extractUrlsFromSitemap(?string $sitemap): array
    {
        if (!$sitemap) {
            return [];
        }

        try {
            $xml = simplexml_load_string($sitemap);
            $urls = [];

            if ($xml) {
                foreach ($xml->url as $urlElement) {
                    $urls[] = (string) $urlElement->loc;
                }
            }

            return $urls;
        } catch (\Exception $e) {
            Log::warning('Failed to parse sitemap', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Audit a single URL
     */
    protected function auditUrl(Website $website, string $url): void
    {
        try {
            $response = Http::timeout(10)->get($url);

            if (!$response->successful()) {
                $this->createIssue($website, 'http_error', $url, [
                    'status_code' => $response->status(),
                ]);
                return;
            }

            $html = $response->body();
            $this->analyzePage($website, $url, $html);
        } catch (\Exception $e) {
            Log::warning('Failed to audit URL', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Analyze HTML page for SEO issues
     */
    protected function analyzePage(Website $website, string $url, string $html): void
    {
        $crawler = new Crawler($html);

        // Check title tag
        $title = $crawler->filter('title')->count() > 0
            ? $crawler->filter('title')->text()
            : null;

        if (!$title) {
            $this->createIssue($website, 'missing_title', $url);
        } elseif (strlen($title) < 30) {
            $this->createIssue($website, 'title_too_short', $url, ['title' => $title]);
        } elseif (strlen($title) > 60) {
            $this->createIssue($website, 'title_too_long', $url, ['title' => $title]);
        }

        // Check meta description
        $metaDesc = $crawler->filter('meta[name="description"]')->count() > 0
            ? $crawler->filter('meta[name="description"]')->attr('content')
            : null;

        if (!$metaDesc) {
            $this->createIssue($website, 'missing_meta_description', $url);
        } elseif (strlen($metaDesc) < 120) {
            $this->createIssue($website, 'meta_description_too_short', $url);
        } elseif (strlen($metaDesc) > 160) {
            $this->createIssue($website, 'meta_description_too_long', $url);
        }

        // Check H1 tags
        $h1Count = $crawler->filter('h1')->count();
        if ($h1Count === 0) {
            $this->createIssue($website, 'missing_h1', $url);
        } elseif ($h1Count > 1) {
            $this->createIssue($website, 'multiple_h1', $url, ['count' => $h1Count]);
        }

        // Check images without alt text
        $imagesWithoutAlt = $crawler->filter('img:not([alt])')->count();
        if ($imagesWithoutAlt > 0) {
            $this->createIssue($website, 'images_missing_alt', $url, [
                'count' => $imagesWithoutAlt,
            ]);
        }
    }

    /**
     * Analyze WordPress content
     */
    protected function analyzeWordPressContent(Website $website, array $content): void
    {
        $url = $content['link'] ?? '';
        $title = $content['title']['rendered'] ?? '';
        $excerpt = $content['excerpt']['rendered'] ?? '';

        // Check title
        if (empty($title)) {
            $this->createIssue($website, 'missing_title', $url);
        } elseif (strlen($title) < 30) {
            $this->createIssue($website, 'title_too_short', $url, ['title' => $title]);
        }

        // Check if content is too short
        $contentHtml = $content['content']['rendered'] ?? '';
        $contentText = strip_tags($contentHtml);
        $wordCount = str_word_count($contentText);

        if ($wordCount < 300) {
            $this->createIssue($website, 'content_too_short', $url, [
                'word_count' => $wordCount,
            ]);
        }

        // Check featured image
        if (empty($content['featured_media'])) {
            $this->createIssue($website, 'missing_featured_image', $url);
        }
    }

    /**
     * Analyze WooCommerce product
     */
    protected function analyzeWooCommerceProduct(Website $website, array $product): void
    {
        $url = $product['permalink'] ?? '';
        $name = $product['name'] ?? '';
        $description = $product['description'] ?? '';

        // Check product name/title
        if (empty($name)) {
            $this->createIssue($website, 'missing_product_title', $url);
        }

        // Check product description
        if (empty($description)) {
            $this->createIssue($website, 'missing_product_description', $url);
        } elseif (strlen(strip_tags($description)) < 150) {
            $this->createIssue($website, 'product_description_too_short', $url);
        }

        // Check product images
        if (empty($product['images'])) {
            $this->createIssue($website, 'missing_product_images', $url);
        }
    }

    /**
     * Analyze Shopify content
     */
    protected function analyzeShopifyContent(Website $website, array $content): void
    {
        // Similar to WooCommerce analysis
        $this->analyzeWooCommerceProduct($website, $content);
    }

    /**
     * Create an SEO issue record
     */
    protected function createIssue(Website $website, string $type, string $url, array $metadata = []): void
    {
        $this->issuesFound[] = [
            'type' => $type,
            'url' => $url,
            'metadata' => $metadata,
        ];

        // Create database record
        SeoIssue::create([
            'website_id' => $website->id,
            'type' => $type,
            'severity' => $this->getSeverity($type),
            'title' => $this->getIssueTitle($type),
            'description' => $this->getIssueDescription($type, $metadata),
            'affected_url' => $url,
            'metadata' => $metadata,
            'status' => 'open',
        ]);
    }

    /**
     * Get issue severity based on type
     */
    protected function getSeverity(string $type): string
    {
        return match ($type) {
            'missing_title', 'missing_h1', 'http_error' => 'high',
            'missing_meta_description', 'title_too_short', 'title_too_long' => 'medium',
            default => 'low',
        };
    }

    /**
     * Get human-readable issue title
     */
    protected function getIssueTitle(string $type): string
    {
        return match ($type) {
            'missing_title' => 'Missing Page Title',
            'title_too_short' => 'Page Title Too Short',
            'title_too_long' => 'Page Title Too Long',
            'missing_meta_description' => 'Missing Meta Description',
            'meta_description_too_short' => 'Meta Description Too Short',
            'meta_description_too_long' => 'Meta Description Too Long',
            'missing_h1' => 'Missing H1 Heading',
            'multiple_h1' => 'Multiple H1 Headings',
            'images_missing_alt' => 'Images Missing Alt Text',
            'content_too_short' => 'Content Too Short',
            'missing_featured_image' => 'Missing Featured Image',
            'http_error' => 'HTTP Error',
            default => ucwords(str_replace('_', ' ', $type)),
        };
    }

    /**
     * Get issue description
     */
    protected function getIssueDescription(string $type, array $metadata): string
    {
        return match ($type) {
            'missing_title' => 'This page does not have a title tag, which is crucial for SEO.',
            'title_too_short' => 'Page title is too short. Aim for 30-60 characters.',
            'title_too_long' => 'Page title is too long and may be cut off in search results.',
            'missing_meta_description' => 'This page is missing a meta description.',
            'images_missing_alt' => sprintf('%d images are missing alt text.', $metadata['count'] ?? 0),
            'content_too_short' => sprintf('Content has only %d words. Aim for at least 300 words.', $metadata['word_count'] ?? 0),
            default => 'SEO issue detected on this page.',
        };
    }

    /**
     * Calculate SEO health score based on issues found
     */
    protected function calculateHealthScore(): int
    {
        if ($this->pagesAudited === 0) {
            return 0;
        }

        $issueCount = count($this->issuesFound);
        $issuesPerPage = $issueCount / $this->pagesAudited;

        // Score: 100 - (issues_per_page * 10), minimum 0
        $score = max(0, 100 - ($issuesPerPage * 10));

        return (int) round($score);
    }

    /**
     * Get audit results
     */
    protected function getAuditResults(): array
    {
        return [
            'pages_audited' => $this->pagesAudited,
            'total_pages' => $this->totalPages,
            'total_issues' => count($this->issuesFound),
            'seo_health_score' => $this->calculateHealthScore(),
            'issues' => $this->issuesFound,
        ];
    }
}
