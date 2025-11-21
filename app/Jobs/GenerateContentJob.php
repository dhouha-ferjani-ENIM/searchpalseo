<?php

namespace App\Jobs;

use App\Models\GeneratedContent;
use App\Models\TIPageBrief;
use App\Services\ClaudeService;
use App\Services\AIServiceFactory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GenerateContentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 180; // 3 minutes timeout
    public $tries = 2; // Retry once if fails

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $tiJobId,
        public int $pageBriefId
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info('GenerateContentJob started', [
            'ti_job_id' => $this->tiJobId,
            'page_brief_id' => $this->pageBriefId
        ]);

        try {
            // Load page brief
            $pageBrief = TIPageBrief::findOrFail($this->pageBriefId);

            // Generate slug from primary keyword
            $slug = Str::slug($pageBrief->primary_keyword);

            // Check if already generated
            $existing = GeneratedContent::where('ti_job_id', $this->tiJobId)
                ->where('slug', $slug)
                ->first();

            if ($existing) {
                Log::info('Content already exists, skipping', ['slug' => $slug]);
                return;
            }

            // Create pending record
            $content = GeneratedContent::create([
                'ti_job_id' => $this->tiJobId,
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
            ]);

            // Get AI service based on configuration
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

            Log::info('Content generated successfully', [
                'id' => $content->id,
                'slug' => $slug,
                'word_count' => $result['word_count'],
                'generation_time' => $generationTime
            ]);

        } catch (\Exception $e) {
            Log::error('GenerateContentJob failed', [
                'ti_job_id' => $this->tiJobId,
                'page_brief_id' => $this->pageBriefId,
                'error' => $e->getMessage()
            ]);

            // Update status to failed if record exists
            if (isset($content)) {
                $content->update([
                    'status' => 'FAILED',
                    'error_message' => $e->getMessage()
                ]);
            }

            throw $e;
        }
    }
}
