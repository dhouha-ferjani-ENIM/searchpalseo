<?php

namespace App\Services\Analysis;

use App\Models\KeywordAnalysis;
use App\Models\CompetitorPage;
use App\Services\DataForSEO\DataForSEOClient;
use App\Services\Scraper\ContentScraperService;
use App\Services\AI\ContentRecommendationGenerator;
use Illuminate\Support\Facades\DB;
use Exception;

class CompetitorAnalyzer
{
    protected DataForSEOClient $dataForSEO;
    protected ContentScraperService $scraper;
    protected ?ContentRecommendationGenerator $aiGenerator;

    // Cost constants
    const DATAFORSEO_COST_PER_REQUEST = 0.0006;
    const SCRAPING_COST_PER_PAGE = 0.001;
    const MINIMUM_SUCCESSFUL_SCRAPES = 3;

    public function __construct(
        DataForSEOClient $dataForSEO,
        ContentScraperService $scraper,
        ?ContentRecommendationGenerator $aiGenerator = null
    ) {
        $this->dataForSEO = $dataForSEO;
        $this->scraper = $scraper;
        $this->aiGenerator = $aiGenerator;
    }

    /**
     * Analyze competitor content for a keyword
     *
     * @param string $keyword The target keyword
     * @param string $location Location name (e.g., "United States")
     * @param string $languageCode Language code (e.g., "en")
     * @return KeywordAnalysis
     */
    public function analyze(
        string $keyword,
        string $location = 'United States',
        string $languageCode = 'en'
    ): KeywordAnalysis {
        // Step 1: Create KeywordAnalysis record
        $analysis = $this->createAnalysisRecord($keyword, $location, $languageCode);

        try {
            // Step 2: Fetch SERP results from DataForSEO
            $serpResults = $this->fetchSerpResults($keyword, $location, $languageCode);

            if (empty($serpResults)) {
                return $this->markAsFailed($analysis, 'No SERP results returned from DataForSEO');
            }

            // Step 3: Scrape each URL and store as CompetitorPage
            $this->scrapeAndStorePages($analysis, $serpResults);

            // Step 4: Check if we have enough data
            $successfulScrapes = $analysis->competitorPages()->where('scrape_status', 'success')->count();

            if ($successfulScrapes < self::MINIMUM_SUCCESSFUL_SCRAPES) {
                return $this->markAsFailed(
                    $analysis,
                    "Only {$successfulScrapes} pages scraped successfully (minimum: " . self::MINIMUM_SUCCESSFUL_SCRAPES . ")"
                );
            }

            // Step 5: Calculate aggregate metrics
            $metrics = $this->calculateMetrics($analysis);

            // Step 6: Generate AI recommendations (if AI generator is available)
            if ($this->aiGenerator !== null) {
                try {
                    $this->aiGenerator->generate($analysis);
                } catch (Exception $e) {
                    // Log error but don't fail the analysis
                    \Illuminate\Support\Facades\Log::warning('AI recommendation generation failed', [
                        'analysis_id' => $analysis->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // Step 7: Update analysis record with metrics and mark complete
            return $this->markAsCompleted($analysis, $metrics);

        } catch (Exception $e) {
            return $this->markAsFailed($analysis, $e->getMessage());
        }
    }

    /**
     * Create initial KeywordAnalysis record
     */
    protected function createAnalysisRecord(
        string $keyword,
        string $location,
        string $languageCode
    ): KeywordAnalysis {
        return KeywordAnalysis::create([
            'keyword' => $keyword,
            'target_location' => $location,
            'language_code' => $languageCode,
            'status' => 'pending',
            'started_at' => now(),
            'dataforseo_cost' => self::DATAFORSEO_COST_PER_REQUEST,
            'scraping_cost' => 0,
            'ai_cost' => 0,
            'total_cost' => self::DATAFORSEO_COST_PER_REQUEST,
        ]);
    }

    /**
     * Fetch SERP results from DataForSEO
     */
    protected function fetchSerpResults(
        string $keyword,
        string $location,
        string $languageCode
    ): array {
        try {
            return $this->dataForSEO->getSerpResults($keyword, $location, $languageCode, 10);
        } catch (Exception $e) {
            throw new Exception("DataForSEO API error: " . $e->getMessage());
        }
    }

    /**
     * Scrape each URL and store as CompetitorPage
     */
    protected function scrapeAndStorePages(KeywordAnalysis $analysis, array $serpResults): void
    {
        $totalResults = count($serpResults);
        $successfulScrapes = 0;
        $failedScrapes = 0;

        foreach ($serpResults as $result) {
            $url = $result['url'] ?? null;

            if (!$url) {
                $failedScrapes++;
                continue;
            }

            // Scrape the URL
            $scraped = $this->scraper->scrape($url);

            // Prepare competitor page data
            $pageData = [
                'keyword_analysis_id' => $analysis->id,
                'url' => $url,
                'serp_position' => $result['position'] ?? null,
                'domain' => $result['domain'] ?? null,
                'serp_title' => $result['title'] ?? null,
                'serp_description' => $result['description'] ?? null,
            ];

            if ($scraped['success']) {
                // Successful scrape - add extracted data
                $pageData = array_merge($pageData, [
                    'scrape_status' => 'success',
                    'http_status_code' => $scraped['status_code'],
                    'scraped_at' => now(),
                    'title' => $scraped['data']['title'] ?? null,
                    'meta_description' => $scraped['data']['meta_description'] ?? null,
                    'canonical_url' => $scraped['data']['canonical_url'] ?? null,
                    'h1' => $scraped['data']['h1'] ?? null,
                    'h2_headings' => $scraped['data']['h2_tags'] ?? [],
                    'h3_headings' => $scraped['data']['h3_tags'] ?? [],
                    'h2_count' => $scraped['data']['h2_count'] ?? 0,
                    'h3_count' => $scraped['data']['h3_count'] ?? 0,
                    'word_count' => $scraped['data']['word_count'] ?? 0,
                    'has_faq' => $scraped['data']['has_faq_schema'] ?? false,
                    'has_howto' => $scraped['data']['has_howto_schema'] ?? false,
                    'is_https' => $scraped['data']['is_https'] ?? false,
                    'scrape_duration' => $scraped['duration_ms'] ?? null,
                ]);
                $successfulScrapes++;
            } else {
                // Failed scrape - store error
                $pageData = array_merge($pageData, [
                    'scrape_status' => 'failed',
                    'http_status_code' => $scraped['status_code'] ?? null,
                    'scrape_error' => $scraped['error'] ?? 'Unknown error',
                ]);
                $failedScrapes++;
            }

            // Create CompetitorPage record
            CompetitorPage::create($pageData);
        }

        // Update analysis with scraping counts
        $analysis->update([
            'total_results_scraped' => $totalResults,
            'successful_scrapes' => $successfulScrapes,
            'failed_scrapes' => $failedScrapes,
            'scraping_cost' => $totalResults * self::SCRAPING_COST_PER_PAGE,
            'total_cost' => $analysis->dataforseo_cost + ($totalResults * self::SCRAPING_COST_PER_PAGE),
        ]);
    }

    /**
     * Calculate aggregate metrics from successful scrapes
     */
    protected function calculateMetrics(KeywordAnalysis $analysis): array
    {
        $successfulPages = $analysis->competitorPages()
            ->where('scrape_status', 'success')
            ->get();

        if ($successfulPages->isEmpty()) {
            return [
                'avg_word_count' => 0,
                'min_word_count' => 0,
                'max_word_count' => 0,
                'avg_h2_count' => 0,
                'avg_h3_count' => 0,
            ];
        }

        $wordCounts = $successfulPages->pluck('word_count')->filter();
        $h2Counts = $successfulPages->pluck('h2_count')->filter();
        $h3Counts = $successfulPages->pluck('h3_count')->filter();

        return [
            'avg_word_count' => $wordCounts->isNotEmpty() ? round($wordCounts->average()) : 0,
            'min_word_count' => $wordCounts->isNotEmpty() ? $wordCounts->min() : 0,
            'max_word_count' => $wordCounts->isNotEmpty() ? $wordCounts->max() : 0,
            'avg_h2_count' => $h2Counts->isNotEmpty() ? round($h2Counts->average(), 1) : 0,
            'avg_h3_count' => $h3Counts->isNotEmpty() ? round($h3Counts->average(), 1) : 0,
        ];
    }

    /**
     * Mark analysis as completed with metrics
     */
    protected function markAsCompleted(KeywordAnalysis $analysis, array $metrics): KeywordAnalysis
    {
        $analysis->update(array_merge($metrics, [
            'status' => 'completed',
            'completed_at' => now(),
        ]));

        return $analysis->fresh();
    }

    /**
     * Mark analysis as failed with error message
     */
    protected function markAsFailed(KeywordAnalysis $analysis, string $errorMessage): KeywordAnalysis
    {
        $analysis->update([
            'status' => 'failed',
            'error_message' => $errorMessage,
            'completed_at' => now(),
        ]);

        return $analysis->fresh();
    }

    /**
     * Get location code from location name
     */
    protected function getLocationCode(string $locationName, string $languageCode): int
    {
        return $this->dataForSEO->getLocationCode($locationName, $languageCode);
    }
}
