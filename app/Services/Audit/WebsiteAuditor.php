<?php

namespace App\Services\Audit;

use App\Models\SeoIssue;
use App\Models\Website;
use App\Services\Platform\PlatformClientFactory;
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

        // Use PlatformClientFactory to get mock posts
        return $this->auditWithPlatformAPI($website);
    }

    /**
     * Audit using platform API (uses MockPlatformClient for MVP)
     */
    protected function auditWithPlatformAPI(Website $website): array
    {
        Log::info('WebsiteAuditor: Using platform API', [
            'website_id' => $website->id,
            'platform' => $website->type,
        ]);

        try {
            $client = PlatformClientFactory::make($website);

            // Fetch posts (will be mock data)
            $posts = $client->getPosts(limit: 50);
            $this->totalPages = count($posts);

            Log::info('Platform content fetched', [
                'posts' => count($posts),
                'total' => $this->totalPages,
            ]);

            // Analyze each piece of content
            foreach ($posts as $post) {
                $this->analyzePost($website, $post);
                $this->pagesAudited++;
            }

            return $this->getAuditResults();
        } catch (\Exception $e) {
            Log::error('Platform audit failed', [
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Analyze a single post for SEO issues
     */
    protected function analyzePost(Website $website, $post): void
    {
        // Check 1: Title length
        $titleLength = strlen($post->title);
        if ($titleLength < 30 || $titleLength > 60) {
            SeoIssue::create([
                'website_id' => $website->id,
                'issue_type' => 'title_length',
                'severity' => $titleLength < 30 ? 'warning' : 'info',
                'title' => "Title length issue: {$post->title}",
                'description' => "Ideal title length is 30-60 characters. Current: {$titleLength} characters. " .
                               ($titleLength < 30 ? "Title is too short and may not be descriptive enough." : "Title is too long and may be truncated in search results."),
                'recommendation' => $titleLength < 30
                    ? "Expand the title to include more descriptive keywords while staying under 60 characters."
                    : "Shorten the title to 30-60 characters, keeping the most important keywords at the beginning.",
                'page_url' => $post->url,
                'status' => 'open',
                'category' => 'meta',
            ]);
        }

        // Check 2: Meta description
        if (empty($post->meta_description)) {
            SeoIssue::create([
                'website_id' => $website->id,
                'issue_type' => 'missing_meta_description',
                'severity' => 'critical',
                'title' => "Missing meta description",
                'description' => "This page doesn't have a meta description. Meta descriptions help search engines understand your content and improve click-through rates. Add a compelling 150-160 character description.",
                'recommendation' => "Write a compelling meta description that summarizes the page content in 120-160 characters. Include your target keywords naturally and create a clear call-to-action to improve click-through rates.",
                'page_url' => $post->url,
                'status' => 'open',
                'category' => 'meta',
            ]);
        } elseif (strlen($post->meta_description) < 120 || strlen($post->meta_description) > 160) {
            $metaLength = strlen($post->meta_description);
            SeoIssue::create([
                'website_id' => $website->id,
                'issue_type' => 'meta_description_length',
                'severity' => 'warning',
                'title' => "Meta description length issue",
                'description' => "Meta description should be 120-160 characters. Current: {$metaLength} characters. " .
                               ($metaLength < 120 ? "Too short - not utilizing full preview space." : "Too long - will be truncated in search results."),
                'recommendation' => $metaLength < 120
                    ? "Expand the meta description to 120-160 characters by adding more details about what readers will learn from this page."
                    : "Trim the meta description to 160 characters or less. Focus on the most important information and include keywords near the beginning.",
                'page_url' => $post->url,
                'status' => 'open',
                'category' => 'meta',
            ]);
        }

        // Check 3: Image alt text
        if (!empty($post->featured_image) && empty($post->featured_image_alt)) {
            SeoIssue::create([
                'website_id' => $website->id,
                'issue_type' => 'missing_image_alt',
                'severity' => 'warning',
                'title' => "Featured image missing alt text",
                'description' => "The featured image doesn't have alt text. Alt text improves accessibility and helps search engines understand your images. Add descriptive alt text that explains what's in the image.",
                'recommendation' => "Add descriptive alt text to your featured image. Describe what's in the image in 10-15 words, incorporating relevant keywords naturally. Good alt text helps both screen readers and search engines.",
                'page_url' => $post->url,
                'status' => 'open',
                'category' => 'technical',
            ]);
        }

        // Check 4: Content length
        $contentLength = strlen($post->content);
        if ($contentLength < 300) {
            SeoIssue::create([
                'website_id' => $website->id,
                'issue_type' => 'thin_content',
                'severity' => 'critical',
                'title' => "Thin content detected",
                'description' => "This page has only {$contentLength} characters of content. Search engines prefer comprehensive content (at least 300 words). Consider expanding this content with more valuable information.",
                'recommendation' => "Expand this content to at least 300 words (ideally 500-1000+ for competitive topics). Add more details, examples, explanations, and actionable information that provides value to readers.",
                'page_url' => $post->url,
                'status' => 'open',
                'category' => 'content',
            ]);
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
