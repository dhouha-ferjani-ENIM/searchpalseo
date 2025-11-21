<?php

namespace App\Jobs;

use App\Models\GeneratedContent;
use App\Models\TIPageBrief;
use App\Services\AIServiceFactory;
use App\Services\Analysis\BrownFieldAnalyzer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ContentProcessingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 180; // 3 minutes timeout
    public $tries = 2; // Retry once if fails

    protected string $mode;
    protected array $data;

    /**
     * Create a new job instance
     * Note: Constructor must be public for Laravel queue serialization
     * Use static factory methods (forGeneration, forOptimization) for better API
     */
    public function __construct(string $mode, array $data)
    {
        $this->mode = $mode;
        $this->data = $data;
    }

    /**
     * Create job for GREENFIELD content generation
     */
    public static function forGeneration(string $tiJobId, int $pageBriefId): self
    {
        return new self('generate', [
            'ti_job_id' => $tiJobId,
            'page_brief_id' => $pageBriefId,
        ]);
    }

    /**
     * Create job for BROWNFIELD content optimization
     */
    public static function forOptimization(string $tiJobId, string $url, string $keyword): self
    {
        return new self('optimize', [
            'ti_job_id' => $tiJobId,
            'url' => $url,
            'keyword' => $keyword,
        ]);
    }

    /**
     * Execute the job
     */
    public function handle(): void
    {
        Log::info('ContentProcessingJob started', [
            'mode' => $this->mode,
            'data' => $this->data
        ]);

        try {
            if ($this->mode === 'generate') {
                $this->handleGeneration();
            } elseif ($this->mode === 'optimize') {
                $this->handleOptimization();
            } else {
                throw new \Exception("Invalid mode: {$this->mode}");
            }
        } catch (\Exception $e) {
            Log::error('ContentProcessingJob failed', [
                'mode' => $this->mode,
                'data' => $this->data,
                'error' => $e->getMessage()
            ]);

            throw $e;
        }
    }

    /**
     * Handle GREENFIELD content generation
     */
    protected function handleGeneration(): void
    {
        $tiJobId = $this->data['ti_job_id'];
        $pageBriefId = $this->data['page_brief_id'];

        Log::info('Processing GREENFIELD generation', [
            'ti_job_id' => $tiJobId,
            'page_brief_id' => $pageBriefId
        ]);

        // Load page brief
        $pageBrief = TIPageBrief::findOrFail($pageBriefId);

        // Generate slug from primary keyword
        $slug = Str::slug($pageBrief->primary_keyword);

        // Find or create the content record
        // (UI may have already created it, or webhook creates it here)
        $content = GeneratedContent::where('ti_job_id', $tiJobId)->first();

        if ($content && $content->status === 'COMPLETE') {
            Log::info('Content already generated, skipping', ['slug' => $slug]);
            return;
        }

        if (!$content) {
            // Create new record (webhook flow)
            $content = GeneratedContent::create([
                'ti_job_id' => $tiJobId,
                'page_brief_id' => $pageBrief->id,
                'slug' => $slug,
                'title' => $pageBrief->h1_suggestion,
                'meta_title' => $pageBrief->meta_title_suggestion,
                'meta_description' => $pageBrief->meta_description_suggestion,
                'primary_keyword' => $pageBrief->primary_keyword,
                'content' => null,
                'word_count' => 0,
                'tokens_used' => 0,
                'generation_time' => 0,
                'status' => 'GENERATING',
                'mode' => 'generate',
                'source_type' => 'page_brief',
                'source_value' => (string) $pageBriefId,
            ]);
        } else {
            // Update existing record (UI flow)
            $content->update(['status' => 'GENERATING']);
        }

        try {
            // Get AI service
            $aiService = AIServiceFactory::make();

            // Generate content
            $startTime = microtime(true);
            $result = $aiService->generateArticle($pageBrief->toArray());
            $generationTime = round(microtime(true) - $startTime, 2);

            // Update with generated content
            $content->update([
                'content' => $result['content'],
                'word_count' => $result['word_count'],
                'tokens_used' => $result['tokens_used'],
                'generation_time' => $generationTime,
                'status' => 'COMPLETE',
            ]);

            Log::info('GREENFIELD content generated successfully', [
                'id' => $content->id,
                'slug' => $slug,
                'word_count' => $result['word_count'],
                'generation_time' => $generationTime
            ]);

        } catch (\Exception $e) {
            $content->update([
                'status' => 'FAILED',
                'error_message' => $e->getMessage()
            ]);

            throw $e;
        }
    }

    /**
     * Handle BROWNFIELD content optimization
     */
    protected function handleOptimization(): void
    {
        $tiJobId = $this->data['ti_job_id'];
        $url = $this->data['url'];
        $keyword = $this->data['keyword'];

        Log::info('Processing BROWNFIELD optimization', [
            'ti_job_id' => $tiJobId,
            'url' => $url,
            'keyword' => $keyword
        ]);

        // Generate slug from URL
        $slug = Str::slug($keyword . '-optimized');

        // Find or create the content record
        // (UI may have already created it, or webhook creates it here)
        $content = GeneratedContent::where('ti_job_id', $tiJobId)->first();

        if ($content && $content->status === 'COMPLETE') {
            Log::info('Optimization already complete, skipping', ['url' => $url]);
            return;
        }

        if (!$content) {
            // Create new record (webhook flow)
            $content = GeneratedContent::create([
                'ti_job_id' => $tiJobId,
                'page_brief_id' => null,
                'slug' => $slug,
                'title' => null,
                'meta_title' => null,
                'meta_description' => null,
                'primary_keyword' => $keyword,
                'content' => null,
                'original_content' => null,
                'word_count' => 0,
                'tokens_used' => 0,
                'generation_time' => 0,
                'status' => 'ANALYZING',
                'mode' => 'optimize',
                'source_type' => 'url',
                'source_value' => $url,
            ]);
        } else {
            // Update existing record (UI flow)
            $content->update(['status' => 'ANALYZING']);
        }

        try {
            // Step 1: Run Brown Field Analysis
            Log::info('Step 1: Running Brown Field analysis');
            $analyzer = new BrownFieldAnalyzer();
            $analysisResult = $analyzer->analyze($url, $keyword);

            // Extract data from analysis
            $originalContent = $analysisResult['original_content']['title'] ?? '';
            $recommendations = $analysisResult['recommendations'] ?? [];
            $userAnalysis = $analysisResult['user_analysis'] ?? [];
            $clusters = $analysisResult['clusters'] ?? [];

            // Build original content HTML from scraped data
            $originalHTML = $this->buildOriginalContentHTML($analysisResult['original_content']);

            // Update status
            $content->update([
                'status' => 'OPTIMIZING',
                'original_content' => $originalHTML,
            ]);

            // Step 2: Optimize with AI
            Log::info('Step 2: Optimizing content with AI', [
                'recommendations_count' => count($recommendations)
            ]);

            $aiService = AIServiceFactory::make();

            $startTime = microtime(true);
            $result = $aiService->optimizeContent([
                'original_content' => $originalHTML,
                'keyword' => $keyword,
                'recommendations' => $recommendations,
            ]);
            $generationTime = round(microtime(true) - $startTime, 2);

            // Update with optimized content
            $content->update([
                'content' => $result['content'],
                'word_count' => $result['word_count'],
                'tokens_used' => $result['tokens_used'],
                'generation_time' => $generationTime,
                'status' => 'COMPLETE',
                'ai_metadata' => [
                    'coverage_percentage' => $userAnalysis['coverage_percentage'] ?? 0,
                    'clusters_present' => $userAnalysis['clusters_present'] ?? [],
                    'clusters_missing' => $userAnalysis['clusters_missing'] ?? [],
                    'recommendations' => $recommendations,
                    'topic_coverage' => $userAnalysis['topic_coverage'] ?? [],
                    'analysis_summary' => $analysisResult['summary'] ?? [],
                ],
            ]);

            Log::info('BROWNFIELD content optimized successfully', [
                'id' => $content->id,
                'url' => $url,
                'word_count' => $result['word_count'],
                'coverage' => $userAnalysis['coverage_percentage'] ?? 0,
                'generation_time' => $generationTime
            ]);

        } catch (\Exception $e) {
            $content->update([
                'status' => 'FAILED',
                'error_message' => $e->getMessage()
            ]);

            throw $e;
        }
    }

    /**
     * Build HTML from scraped content data
     */
    protected function buildOriginalContentHTML(array $originalContent): string
    {
        $html = '';

        if (!empty($originalContent['title'])) {
            $html .= '<h1>' . htmlspecialchars($originalContent['title']) . '</h1>' . "\n";
        }

        if (!empty($originalContent['h1'])) {
            $html .= '<h1>' . htmlspecialchars($originalContent['h1']) . '</h1>' . "\n";
        }

        if (!empty($originalContent['h2s'])) {
            foreach ($originalContent['h2s'] as $h2) {
                $html .= '<h2>' . htmlspecialchars($h2) . '</h2>' . "\n";
            }
        }

        if (!empty($originalContent['h3s'])) {
            foreach ($originalContent['h3s'] as $h3) {
                $html .= '<h3>' . htmlspecialchars($h3) . '</h3>' . "\n";
            }
        }

        return $html;
    }
}
