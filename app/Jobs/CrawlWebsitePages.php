<?php

namespace App\Jobs;

use App\Models\Website;
use App\Services\Crawler\PageCrawler;
use App\Services\Scraper\ContentScraperService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class CrawlWebsitePages implements ShouldQueue
{
    use Queueable;

    /**
     * The number of seconds the job can run before timing out.
     */
    public $timeout = 1800; // 30 minutes

    /**
     * The number of times the job may be attempted.
     */
    public $tries = 2;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Website $website,
        public ?int $maxPages = null
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info('Starting website page crawl', [
            'website_id' => $this->website->id,
            'website_name' => $this->website->name,
            'max_pages' => $this->maxPages,
        ]);

        try {
            // Create crawler with scraper service
            $scraper = new ContentScraperService();
            $crawler = new PageCrawler($scraper);

            // Crawl the website
            $stats = $crawler->crawlWebsite($this->website, $this->maxPages);

            // Update website with crawl status
            $this->website->update([
                'last_crawled_at' => now(),
                'next_crawl_at' => now()->addDays(7), // Re-crawl in 7 days
            ]);

            Log::info('Website crawl completed successfully', [
                'website_id' => $this->website->id,
                'stats' => $stats,
            ]);

        } catch (\Exception $e) {
            Log::error('Website crawl failed', [
                'website_id' => $this->website->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Website crawl job failed permanently', [
            'website_id' => $this->website->id,
            'exception' => $exception->getMessage(),
        ]);
    }
}
