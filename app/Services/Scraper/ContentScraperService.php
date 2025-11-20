<?php

namespace App\Services\Scraper;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;

class ContentScraperService
{
    protected int $timeout = 15;
    protected int $maxRedirects = 3;

    /**
     * Scrape a URL and extract content
     *
     * @param string $url URL to scrape
     * @return array
     */
    public function scrape(string $url): array
    {
        $startTime = microtime(true);

        try {
            // Make HTTP request
            $response = Http::timeout($this->timeout)
                ->withOptions([
                    'verify' => false, // Accept invalid SSL certificates
                    'allow_redirects' => [
                        'max' => $this->maxRedirects,
                        'track_redirects' => true,
                    ],
                ])
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    'Accept-Language' => 'en-US,en;q=0.9',
                ])
                ->get($url);

            $statusCode = $response->status();
            $finalUrl = $response->effectiveUri() ? $response->effectiveUri()->__toString() : $url;
            $html = $response->body();

            // Check for non-success status codes
            if ($statusCode >= 400) {
                return [
                    'success' => false,
                    'url' => $finalUrl,
                    'status_code' => $statusCode,
                    'data' => null,
                    'error' => "HTTP error: {$statusCode}",
                    'scraped_at' => now()->toIso8601String(),
                    'duration_ms' => round((microtime(true) - $startTime) * 1000),
                ];
            }

            // Extract content using Symfony DomCrawler
            $data = $this->extractContent($html, $url);

            return [
                'success' => true,
                'url' => $finalUrl,
                'status_code' => $statusCode,
                'data' => $data,
                'error' => null,
                'scraped_at' => now()->toIso8601String(),
                'duration_ms' => round((microtime(true) - $startTime) * 1000),
            ];

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            // Timeout or connection error
            return [
                'success' => false,
                'url' => $url,
                'status_code' => null,
                'data' => null,
                'error' => 'Connection timeout or refused: ' . $e->getMessage(),
                'scraped_at' => now()->toIso8601String(),
                'duration_ms' => round((microtime(true) - $startTime) * 1000),
            ];

        } catch (\Exception $e) {
            // Any other error
            Log::error('Scraper error', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'url' => $url,
                'status_code' => null,
                'data' => null,
                'error' => 'Scraping failed: ' . $e->getMessage(),
                'scraped_at' => now()->toIso8601String(),
                'duration_ms' => round((microtime(true) - $startTime) * 1000),
            ];
        }
    }

    /**
     * Extract content from HTML using DomCrawler
     *
     * @param string $html HTML content
     * @param string $url Original URL for context
     * @return array
     */
    protected function extractContent(string $html, string $url): array
    {
        $crawler = new Crawler($html);

        return [
            'title' => $this->extractTitle($crawler),
            'meta_description' => $this->extractMetaDescription($crawler),
            'canonical_url' => $this->extractCanonical($crawler, $url),
            'h1' => $this->extractH1($crawler),
            'h2_tags' => $this->extractHeadings($crawler, 'h2'),
            'h3_tags' => $this->extractHeadings($crawler, 'h3'),
            'h2_count' => count($this->extractHeadings($crawler, 'h2')),
            'h3_count' => count($this->extractHeadings($crawler, 'h3')),
            'word_count' => $this->calculateWordCount($crawler),
            'is_https' => str_starts_with(strtolower($url), 'https://'),
            'has_faq_schema' => $this->hasSchema($crawler, 'FAQPage'),
            'has_howto_schema' => $this->hasSchema($crawler, 'HowTo'),
        ];
    }

    /**
     * Extract page title
     */
    protected function extractTitle(Crawler $crawler): ?string
    {
        try {
            $title = $crawler->filter('title')->first();
            return $title->count() > 0 ? trim($title->text()) : null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Extract meta description
     */
    protected function extractMetaDescription(Crawler $crawler): ?string
    {
        try {
            $meta = $crawler->filter('meta[name="description"]')->first();
            return $meta->count() > 0 ? trim($meta->attr('content')) : null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Extract canonical URL
     */
    protected function extractCanonical(Crawler $crawler, string $fallbackUrl): ?string
    {
        try {
            $canonical = $crawler->filter('link[rel="canonical"]')->first();
            return $canonical->count() > 0 ? $canonical->attr('href') : null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Extract first H1 tag
     */
    protected function extractH1(Crawler $crawler): ?string
    {
        try {
            $h1 = $crawler->filter('h1')->first();
            return $h1->count() > 0 ? trim($h1->text()) : null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Extract all headings of a specific level
     */
    protected function extractHeadings(Crawler $crawler, string $tag): array
    {
        try {
            $headings = [];
            $crawler->filter($tag)->each(function (Crawler $node) use (&$headings) {
                $text = trim($node->text());
                if (!empty($text)) {
                    $headings[] = $text;
                }
            });
            return $headings;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Calculate word count from body text
     * Excludes script, style, and other non-content tags
     */
    protected function calculateWordCount(Crawler $crawler): int
    {
        try {
            // Get body text, excluding scripts and styles
            $body = $crawler->filter('body')->first();

            if ($body->count() === 0) {
                return 0;
            }

            // Remove script and style tags
            $html = $body->html();
            $html = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $html);
            $html = preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', '', $html);

            // Strip all HTML tags
            $text = strip_tags($html);

            // Remove extra whitespace
            $text = preg_replace('/\s+/', ' ', $text);
            $text = trim($text);

            // Count words
            if (empty($text)) {
                return 0;
            }

            return str_word_count($text);

        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Check if page has specific schema.org type
     */
    protected function hasSchema(Crawler $crawler, string $schemaType): bool
    {
        try {
            // Check for JSON-LD
            $jsonLd = $crawler->filter('script[type="application/ld+json"]');

            foreach ($jsonLd as $script) {
                $json = json_decode($script->textContent, true);
                if (isset($json['@type']) && $json['@type'] === $schemaType) {
                    return true;
                }

                // Check array of schema types
                if (is_array($json)) {
                    foreach ($json as $item) {
                        if (isset($item['@type']) && $item['@type'] === $schemaType) {
                            return true;
                        }
                    }
                }
            }

            return false;

        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Extract images with alt text
     */
    public function extractImages(Crawler $crawler): array
    {
        try {
            $images = [];
            $crawler->filter('img')->each(function (Crawler $node) use (&$images) {
                $images[] = [
                    'src' => $node->attr('src'),
                    'alt' => $node->attr('alt'),
                ];
            });
            return $images;
        } catch (\Exception $e) {
            return [];
        }
    }
}
