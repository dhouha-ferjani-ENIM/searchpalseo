<?php

namespace App\Services\Platform;

use App\Models\Website;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class WordPressClient
{
    protected Website $website;
    protected string $baseUrl;
    protected string $username;
    protected string $appPassword;

    public function __construct(Website $website)
    {
        $this->website = $website;
        $this->baseUrl = rtrim($website->url, '/') . '/wp-json/wp/v2';

        // Support both old and new credential formats
        $credentials = $website->platform_credentials ?? [];
        $this->username = $credentials['username'] ?? $website->wp_username ?? '';
        $this->appPassword = $credentials['app_password'] ?? $website->wp_app_password ?? '';
    }

    /**
     * Test connection to WordPress REST API
     */
    public function testConnection(): bool
    {
        try {
            $http = Http::withBasicAuth($this->username, $this->appPassword)
                ->timeout(10);

            // For development/testing: disable SSL verification if environment variable is set
            if (config('app.env') === 'local' && config('app.debug')) {
                $http = $http->withOptions(['verify' => false]);
            }

            $response = $http->get($this->baseUrl);

            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Fetch posts with pagination support
     */
    public function fetchPosts(int $page = 1, int $perPage = 10): array
    {
        return $this->fetchFromEndpoint('/posts', $page, $perPage);
    }

    /**
     * Fetch WordPress pages
     */
    public function fetchPages(int $page = 1, int $perPage = 10): array
    {
        return $this->fetchFromEndpoint('/pages', $page, $perPage);
    }

    /**
     * Get all posts from WordPress (legacy method)
     */
    public function getAllPosts(): array
    {
        return $this->fetchAllPages('/posts');
    }

    /**
     * Get all pages from WordPress (legacy method)
     */
    public function getAllPages(): array
    {
        return $this->fetchAllPages('/pages');
    }

    /**
     * Fetch posts and transform to Page model data
     */
    public function fetchAsPages(int $page = 1, int $perPage = 10): array
    {
        $posts = $this->fetchPosts($page, $perPage);
        return $this->transformToPageData($posts);
    }

    /**
     * Fetch all content (posts + pages)
     */
    public function fetchAllContent(): array
    {
        $posts = $this->fetchPosts(1, 100);
        $pages = $this->fetchPages(1, 100);

        return array_merge(
            $this->transformToPageData($posts),
            $this->transformToPageData($pages)
        );
    }

    /**
     * Get posts in a format compatible with WebsiteAuditor
     * Returns posts as objects with standard properties
     */
    public function getPosts(int $limit = 50): array
    {
        $perPage = min($limit, 100); // WordPress API max is 100 per page
        $pages = ceil($limit / $perPage);

        $allPosts = [];
        for ($page = 1; $page <= $pages && count($allPosts) < $limit; $page++) {
            $posts = $this->fetchPosts($page, $perPage);
            $allPosts = array_merge($allPosts, $posts);
        }

        // Transform to object format expected by WebsiteAuditor
        return array_map(function ($post) {
            $content = $post['content']['rendered'] ?? '';
            $title = $post['title']['rendered'] ?? '';
            $excerpt = $post['excerpt']['rendered'] ?? '';

            return (object) [
                'id' => $post['id'] ?? 0,
                'title' => $title,
                'url' => $post['link'] ?? '',
                'meta_description' => $excerpt ? strip_tags($excerpt) : '',
                'featured_image' => $post['featured_media'] ?? '',
                'featured_image_alt' => '',
                'content' => $content,
                'published_at' => $post['date'] ?? now()->toDateTimeString(),
            ];
        }, array_slice($allPosts, 0, $limit));
    }

    /**
     * Fetch from a WordPress REST API endpoint
     */
    protected function fetchFromEndpoint(string $endpoint, int $page = 1, int $perPage = 10): array
    {
        $http = Http::withBasicAuth($this->username, $this->appPassword);

        // For development/testing: disable SSL verification if environment variable is set
        if (config('app.env') === 'local' && config('app.debug')) {
            $http = $http->withOptions(['verify' => false]);
        }

        $response = $http->get($this->baseUrl . $endpoint, [
            'page' => $page,
            'per_page' => $perPage,
        ]);

        if ($response->status() === 401) {
            throw new \Exception('Authentication failed: Invalid credentials');
        }

        if (!$response->successful()) {
            throw new \Exception('WordPress API request failed: ' . $response->status());
        }

        return $response->json();
    }

    /**
     * Fetch all items from a paginated endpoint (legacy)
     */
    protected function fetchAllPages(string $endpoint): array
    {
        $allItems = [];
        $page = 1;
        $perPage = 100;

        do {
            $response = Http::withBasicAuth($this->username, $this->appPassword)
                ->get($this->baseUrl . $endpoint, [
                    'page' => $page,
                    'per_page' => $perPage,
                    '_fields' => 'id,title,link,content,excerpt,featured_media,date,modified,status',
                ]);

            if (!$response->successful()) {
                break;
            }

            $items = $response->json();

            if (empty($items)) {
                break;
            }

            $allItems = array_merge($allItems, $items);
            $page++;

            // Check if there are more pages
            $totalPages = $response->header('X-WP-TotalPages');
            if ($page > $totalPages) {
                break;
            }
        } while (true);

        return $allItems;
    }

    /**
     * Transform WordPress posts to Page model data
     */
    protected function transformToPageData(array $posts): array
    {
        return array_map(function ($post) {
            $content = $post['content']['rendered'] ?? '';
            $title = $post['title']['rendered'] ?? '';

            return [
                'website_id' => $this->website->id,
                'url' => $post['link'] ?? '',
                'title' => $title,
                'meta_description' => $this->extractMetaDescription($post),
                'h1' => $this->extractH1($content),
                'word_count' => $this->countWords($content),
                'language' => 'en',
                'page_type' => $this->detectPageType($post),
                'last_crawled_at' => now(),
                'last_modified_at' => $post['modified'] ?? $post['date'] ?? now(),
                'status_code' => 200,
                'content_hash' => md5($content),
                'content' => $content,
            ];
        }, $posts);
    }

    /**
     * Extract H1 from HTML content
     */
    protected function extractH1(string $html): ?string
    {
        if (preg_match('/<h1[^>]*>(.*?)<\/h1>/i', $html, $matches)) {
            return strip_tags($matches[1]);
        }
        return null;
    }

    /**
     * Count words in HTML content
     */
    protected function countWords(string $html): int
    {
        $text = strip_tags($html);
        $text = preg_replace('/\s+/', ' ', $text);
        $words = explode(' ', trim($text));
        return count(array_filter($words));
    }

    /**
     * Extract meta description from excerpt or content
     */
    protected function extractMetaDescription(array $post): ?string
    {
        $excerpt = $post['excerpt']['rendered'] ?? '';
        if ($excerpt) {
            return Str::limit(strip_tags($excerpt), 160);
        }

        $content = $post['content']['rendered'] ?? '';
        return Str::limit(strip_tags($content), 160);
    }

    /**
     * Detect page type from WordPress post data
     */
    protected function detectPageType(array $post): string
    {
        $link = $post['link'] ?? '';

        if (str_contains($link, '/product/')) {
            return 'product';
        }

        if (str_contains($link, '/category/')) {
            return 'category';
        }

        $type = $post['type'] ?? 'post';
        if ($type === 'page') {
            // Check if it's homepage
            if ($link === $this->website->url || $link === $this->website->url . '/') {
                return 'homepage';
            }
            return 'other';
        }

        return 'blog';
    }
}

