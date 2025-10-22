# OpenAI Integration Guide for SearchPal

## Overview

OpenAI GPT-4 Turbo will power SearchPal's AI-driven SEO analysis, content recommendations, and optimization suggestions. This guide covers implementation, prompt engineering, cost optimization, and best practices.

---

## Setup & Configuration

### Installation

```bash
composer require openai-php/laravel
```

### Environment Configuration

**.env:**
```env
OPENAI_API_KEY=sk-...
OPENAI_ORGANIZATION=org-...  # Optional
OPENAI_MODEL=gpt-4-turbo-preview
OPENAI_MAX_TOKENS=4000
```

**config/openai.php:**
```php
<?php

return [
    'api_key' => env('OPENAI_API_KEY'),
    'organization' => env('OPENAI_ORGANIZATION'),
    'request_timeout' => 60,

    'models' => [
        'primary' => env('OPENAI_MODEL', 'gpt-4-turbo-preview'),
        'fast' => 'gpt-3.5-turbo',
        'analysis' => 'gpt-4-turbo-preview',
    ],

    'limits' => [
        'max_tokens' => env('OPENAI_MAX_TOKENS', 4000),
        'temperature' => 0.7,
    ],
];
```

---

## Core Service Implementation

### Base OpenAI Service

**app/Services/OpenAI/Client.php:**
```php
<?php

namespace App\Services\OpenAI;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use OpenAI\Laravel\Facades\OpenAI as OpenAIFacade;

class Client
{
    protected string $model;
    protected int $maxTokens;
    protected float $temperature;

    public function __construct()
    {
        $this->model = config('openai.models.primary');
        $this->maxTokens = config('openai.limits.max_tokens');
        $this->temperature = config('openai.limits.temperature');
    }

    /**
     * Create a chat completion
     */
    public function chat(array $messages, ?string $model = null, array $options = []): array
    {
        $model = $model ?? $this->model;

        $startTime = microtime(true);

        try {
            $response = OpenAIFacade::chat()->create([
                'model' => $model,
                'messages' => $messages,
                'max_tokens' => $options['max_tokens'] ?? $this->maxTokens,
                'temperature' => $options['temperature'] ?? $this->temperature,
                'top_p' => $options['top_p'] ?? 1,
                'frequency_penalty' => $options['frequency_penalty'] ?? 0,
                'presence_penalty' => $options['presence_penalty'] ?? 0,
            ]);

            $duration = (microtime(true) - $startTime) * 1000;

            $this->logUsage([
                'model' => $model,
                'prompt_tokens' => $response->usage->promptTokens,
                'completion_tokens' => $response->usage->completionTokens,
                'total_tokens' => $response->usage->totalTokens,
                'duration_ms' => $duration,
                'cost' => $this->calculateCost($model, $response->usage),
            ]);

            return [
                'content' => $response->choices[0]->message->content,
                'finish_reason' => $response->choices[0]->finishReason,
                'usage' => [
                    'prompt_tokens' => $response->usage->promptTokens,
                    'completion_tokens' => $response->usage->completionTokens,
                    'total_tokens' => $response->usage->totalTokens,
                ],
            ];
        } catch (\Exception $e) {
            Log::error('OpenAI API Error', [
                'error' => $e->getMessage(),
                'model' => $model,
            ]);

            throw $e;
        }
    }

    /**
     * Create a streaming chat completion
     */
    public function streamChat(array $messages, callable $callback, ?string $model = null): void
    {
        $model = $model ?? $this->model;

        $stream = OpenAIFacade::chat()->createStreamed([
            'model' => $model,
            'messages' => $messages,
            'max_tokens' => $this->maxTokens,
            'temperature' => $this->temperature,
        ]);

        foreach ($stream as $response) {
            $content = $response->choices[0]->delta->content ?? '';
            if (!empty($content)) {
                $callback($content);
            }
        }
    }

    /**
     * Calculate cost for API call
     */
    protected function calculateCost(string $model, $usage): float
    {
        // Pricing as of January 2025 (verify current pricing)
        $pricing = [
            'gpt-4-turbo-preview' => [
                'input' => 0.01 / 1000,   // $0.01 per 1K tokens
                'output' => 0.03 / 1000,  // $0.03 per 1K tokens
            ],
            'gpt-4' => [
                'input' => 0.03 / 1000,
                'output' => 0.06 / 1000,
            ],
            'gpt-3.5-turbo' => [
                'input' => 0.0005 / 1000,
                'output' => 0.0015 / 1000,
            ],
        ];

        $rates = $pricing[$model] ?? $pricing['gpt-4-turbo-preview'];

        return ($usage->promptTokens * $rates['input']) +
               ($usage->completionTokens * $rates['output']);
    }

    /**
     * Log API usage
     */
    protected function logUsage(array $data): void
    {
        \App\Models\ApiUsageLog::logUsage('openai', $data['model'], $data['cost'], $data);
    }
}
```

---

## SEO Analysis Services

### 1. Content Analyzer Service

**app/Services/OpenAI/ContentAnalyzer.php:**
```php
<?php

namespace App\Services\OpenAI;

use App\Models\Page;
use Illuminate\Support\Facades\Cache;

class ContentAnalyzer
{
    public function __construct(protected Client $client)
    {
    }

    /**
     * Analyze page content for SEO
     */
    public function analyzePage(Page $page): array
    {
        $cacheKey = "content-analysis:{$page->id}:" . md5($page->content_hash);

        return Cache::remember($cacheKey, 86400, function () use ($page) {
            $messages = [
                [
                    'role' => 'system',
                    'content' => $this->getSystemPrompt(),
                ],
                [
                    'role' => 'user',
                    'content' => $this->getUserPrompt($page),
                ],
            ];

            $response = $this->client->chat($messages, null, [
                'temperature' => 0.3, // Lower temperature for more consistent analysis
            ]);

            return $this->parseAnalysisResponse($response['content']);
        });
    }

    /**
     * Generate content improvement suggestions
     */
    public function suggestImprovements(Page $page, array $keywords = []): array
    {
        $messages = [
            [
                'role' => 'system',
                'content' => 'You are an expert SEO content strategist. Provide specific, actionable recommendations to improve content quality and search engine rankings.',
            ],
            [
                'role' => 'user',
                'content' => $this->getImprovementPrompt($page, $keywords),
            ],
        ];

        $response = $this->client->chat($messages);

        return $this->parseImprovementResponse($response['content']);
    }

    /**
     * Analyze content gaps compared to competitors
     */
    public function analyzeContentGaps(Page $page, array $competitorContent): array
    {
        $messages = [
            [
                'role' => 'system',
                'content' => 'You are an SEO analyst specializing in competitive content analysis. Identify gaps and opportunities.',
            ],
            [
                'role' => 'user',
                'content' => $this->getContentGapPrompt($page, $competitorContent),
            ],
        ];

        $response = $this->client->chat($messages);

        return $this->parseContentGapResponse($response['content']);
    }

    /**
     * System prompt for content analysis
     */
    protected function getSystemPrompt(): string
    {
        return <<<PROMPT
You are an expert SEO content analyst. Analyze web page content and provide detailed SEO recommendations.

Your analysis should cover:
1. Content quality and relevance
2. Keyword usage and optimization
3. Readability and user engagement
4. Structure and formatting
5. SEO best practices compliance

Provide your analysis in JSON format with the following structure:
{
  "overall_score": 0-100,
  "content_quality": {
    "score": 0-100,
    "issues": [],
    "strengths": []
  },
  "keyword_optimization": {
    "score": 0-100,
    "primary_keywords_found": [],
    "keyword_density": {},
    "recommendations": []
  },
  "readability": {
    "score": 0-100,
    "grade_level": "",
    "avg_sentence_length": 0,
    "issues": []
  },
  "structure": {
    "score": 0-100,
    "heading_structure": "",
    "issues": [],
    "recommendations": []
  },
  "recommendations": []
}
PROMPT;
    }

    /**
     * User prompt with page content
     */
    protected function getUserPrompt(Page $page): string
    {
        $content = $page->pageContent;

        return <<<PROMPT
Analyze this web page for SEO:

URL: {$page->url}
Title: {$page->title}
Meta Description: {$page->meta_description}
H1: {$page->h1}
Word Count: {$page->word_count}

Headings:
{$this->formatHeadings($content->headings)}

Content:
{$this->truncateContent($content->extracted_text, 3000)}

Provide a comprehensive SEO analysis following the JSON structure.
PROMPT;
    }

    /**
     * Improvement suggestions prompt
     */
    protected function getImprovementPrompt(Page $page, array $keywords): string
    {
        $keywordList = implode(', ', $keywords);

        return <<<PROMPT
Provide specific content improvement suggestions for this page:

URL: {$page->url}
Current Title: {$page->title}
Current Meta Description: {$page->meta_description}
Target Keywords: {$keywordList}
Current Word Count: {$page->word_count}

Current Content Summary:
{$this->truncateContent($page->pageContent->extracted_text, 1000)}

Provide actionable recommendations in JSON format:
{
  "title_suggestions": [],
  "meta_description_suggestions": [],
  "content_additions": [],
  "heading_improvements": [],
  "keyword_placement": [],
  "internal_linking_opportunities": []
}
PROMPT;
    }

    /**
     * Content gap analysis prompt
     */
    protected function getContentGapPrompt(Page $page, array $competitorContent): string
    {
        $competitors = collect($competitorContent)->map(function ($content, $url) {
            return "URL: {$url}\nTitle: {$content['title']}\nTopics Covered: " . implode(', ', $content['topics']);
        })->join("\n\n");

        return <<<PROMPT
Analyze content gaps for this page compared to competitors:

Your Page:
URL: {$page->url}
Title: {$page->title}
Word Count: {$page->word_count}

Top Ranking Competitors:
{$competitors}

Identify content gaps and opportunities in JSON format:
{
  "missing_topics": [],
  "underserved_topics": [],
  "opportunities": [],
  "suggested_additions": []
}
PROMPT;
    }

    /**
     * Parse analysis response
     */
    protected function parseAnalysisResponse(string $response): array
    {
        // Remove markdown code blocks if present
        $response = preg_replace('/```json\s*|\s*```/', '', $response);

        try {
            return json_decode($response, true);
        } catch (\Exception $e) {
            Log::error('Failed to parse OpenAI analysis response', [
                'response' => $response,
                'error' => $e->getMessage(),
            ]);

            return [
                'overall_score' => 0,
                'error' => 'Failed to parse response',
            ];
        }
    }

    /**
     * Parse improvement suggestions
     */
    protected function parseImprovementResponse(string $response): array
    {
        $response = preg_replace('/```json\s*|\s*```/', '', $response);
        return json_decode($response, true) ?? [];
    }

    /**
     * Parse content gap analysis
     */
    protected function parseContentGapResponse(string $response): array
    {
        $response = preg_replace('/```json\s*|\s*```/', '', $response);
        return json_decode($response, true) ?? [];
    }

    /**
     * Format headings for prompt
     */
    protected function formatHeadings(?array $headings): string
    {
        if (!$headings) {
            return 'No headings found';
        }

        $formatted = [];
        foreach ($headings as $level => $texts) {
            foreach ($texts as $text) {
                $formatted[] = str_repeat('#', (int) substr($level, 1)) . " {$text}";
            }
        }

        return implode("\n", $formatted);
    }

    /**
     * Truncate content to fit token limits
     */
    protected function truncateContent(?string $content, int $maxChars): string
    {
        if (!$content) {
            return '';
        }

        if (mb_strlen($content) <= $maxChars) {
            return $content;
        }

        return mb_substr($content, 0, $maxChars) . '...';
    }
}
```

### 2. Meta Tag Optimizer Service

**app/Services/OpenAI/MetaTagOptimizer.php:**
```php
<?php

namespace App\Services\OpenAI;

use App\Models\Page;

class MetaTagOptimizer
{
    public function __construct(protected Client $client)
    {
    }

    /**
     * Generate optimized title tags
     */
    public function generateTitleSuggestions(Page $page, array $keywords = [], int $count = 5): array
    {
        $messages = [
            [
                'role' => 'system',
                'content' => 'You are an expert SEO copywriter specializing in title tag optimization. Create compelling, keyword-optimized titles that are 50-60 characters long.',
            ],
            [
                'role' => 'user',
                'content' => $this->getTitlePrompt($page, $keywords, $count),
            ],
        ];

        $response = $this->client->chat($messages, null, [
            'temperature' => 0.8, // Higher temperature for creative variations
        ]);

        return $this->parseSuggestions($response['content']);
    }

    /**
     * Generate optimized meta descriptions
     */
    public function generateDescriptionSuggestions(Page $page, array $keywords = [], int $count = 5): array
    {
        $messages = [
            [
                'role' => 'system',
                'content' => 'You are an expert SEO copywriter specializing in meta description optimization. Create compelling descriptions that are 150-160 characters long and include target keywords naturally.',
            ],
            [
                'role' => 'user',
                'content' => $this->getDescriptionPrompt($page, $keywords, $count),
            ],
        ];

        $response = $this->client->chat($messages, null, [
            'temperature' => 0.8,
        ]);

        return $this->parseSuggestions($response['content']);
    }

    /**
     * Optimize existing meta tags
     */
    public function optimizeMetaTags(Page $page, array $keywords = []): array
    {
        $messages = [
            [
                'role' => 'system',
                'content' => 'You are an SEO expert. Analyze and improve meta tags for better search engine visibility and click-through rates.',
            ],
            [
                'role' => 'user',
                'content' => $this->getOptimizationPrompt($page, $keywords),
            ],
        ];

        $response = $this->client->chat($messages);

        return $this->parseOptimizationResponse($response['content']);
    }

    protected function getTitlePrompt(Page $page, array $keywords, int $count): string
    {
        $keywordList = implode(', ', $keywords);

        return <<<PROMPT
Generate {$count} optimized title tag variations for this page:

Current Title: {$page->title}
URL: {$page->url}
Target Keywords: {$keywordList}
Content Summary: {$this->getContentSummary($page)}

Requirements:
- 50-60 characters long
- Include primary keyword near the beginning
- Compelling and click-worthy
- Unique and descriptive

Provide suggestions in JSON format:
{
  "suggestions": [
    {
      "title": "...",
      "character_count": 0,
      "keywords_included": [],
      "reasoning": "..."
    }
  ]
}
PROMPT;
    }

    protected function getDescriptionPrompt(Page $page, array $keywords, int $count): string
    {
        $keywordList = implode(', ', $keywords);

        return <<<PROMPT
Generate {$count} optimized meta description variations for this page:

Current Description: {$page->meta_description}
URL: {$page->url}
Target Keywords: {$keywordList}
Content Summary: {$this->getContentSummary($page)}

Requirements:
- 150-160 characters long
- Include target keywords naturally
- Compelling call-to-action
- Unique value proposition

Provide suggestions in JSON format:
{
  "suggestions": [
    {
      "description": "...",
      "character_count": 0,
      "keywords_included": [],
      "has_cta": true/false,
      "reasoning": "..."
    }
  ]
}
PROMPT;
    }

    protected function getOptimizationPrompt(Page $page, array $keywords): string
    {
        $keywordList = implode(', ', $keywords);

        return <<<PROMPT
Analyze and optimize these meta tags:

Current Title: {$page->title}
Current Meta Description: {$page->meta_description}
URL: {$page->url}
Target Keywords: {$keywordList}

Provide optimization recommendations in JSON format:
{
  "title": {
    "current": "...",
    "issues": [],
    "optimized": "...",
    "improvements": []
  },
  "description": {
    "current": "...",
    "issues": [],
    "optimized": "...",
    "improvements": []
  },
  "overall_recommendations": []
}
PROMPT;
    }

    protected function getContentSummary(Page $page): string
    {
        $content = $page->pageContent?->extracted_text;
        if (!$content) {
            return 'No content available';
        }

        return mb_substr($content, 0, 500) . '...';
    }

    protected function parseSuggestions(string $response): array
    {
        $response = preg_replace('/```json\s*|\s*```/', '', $response);
        $parsed = json_decode($response, true);

        return $parsed['suggestions'] ?? [];
    }

    protected function parseOptimizationResponse(string $response): array
    {
        $response = preg_replace('/```json\s*|\s*```/', '', $response);
        return json_decode($response, true) ?? [];
    }
}
```

### 3. Content Suggestion Service

**app/Services/OpenAI/ContentSuggestionService.php:**
```php
<?php

namespace App\Services\OpenAI;

use App\Models\Website;
use Illuminate\Support\Collection;

class ContentSuggestionService
{
    public function __construct(protected Client $client)
    {
    }

    /**
     * Generate new content ideas based on website niche
     */
    public function generateContentIdeas(Website $website, array $targetKeywords = [], int $count = 10): Collection
    {
        $messages = [
            [
                'role' => 'system',
                'content' => 'You are a content strategist and SEO expert. Generate data-driven content ideas that will rank well in search engines.',
            ],
            [
                'role' => 'user',
                'content' => $this->getContentIdeasPrompt($website, $targetKeywords, $count),
            ],
        ];

        $response = $this->client->chat($messages, null, [
            'temperature' => 0.9, // Higher creativity for ideation
        ]);

        return $this->parseContentIdeas($response['content']);
    }

    /**
     * Create content brief for a topic
     */
    public function createContentBrief(string $topic, array $keywords, array $competitorUrls = []): array
    {
        $messages = [
            [
                'role' => 'system',
                'content' => 'You are an SEO content strategist. Create comprehensive content briefs that will help writers create top-ranking content.',
            ],
            [
                'role' => 'user',
                'content' => $this->getContentBriefPrompt($topic, $keywords, $competitorUrls),
            ],
        ];

        $response = $this->client->chat($messages, config('openai.models.primary'), [
            'max_tokens' => 2000,
        ]);

        return $this->parseContentBrief($response['content']);
    }

    /**
     * Generate topic clusters
     */
    public function generateTopicClusters(string $pillarTopic, int $subtopicCount = 5): array
    {
        $messages = [
            [
                'role' => 'system',
                'content' => 'You are an SEO content strategist specializing in topic cluster strategies. Create comprehensive topic clusters for content marketing.',
            ],
            [
                'role' => 'user',
                'content' => $this->getTopicClusterPrompt($pillarTopic, $subtopicCount),
            ],
        ];

        $response = $this->client->chat($messages);

        return $this->parseTopicClusters($response['content']);
    }

    protected function getContentIdeasPrompt(Website $website, array $keywords, int $count): string
    {
        $keywordList = implode(', ', $keywords);
        $websiteType = $website->type === 'ecommerce' ? 'e-commerce' : 'content';

        return <<<PROMPT
Generate {$count} SEO-optimized content ideas for this website:

Website: {$website->url}
Type: {$websiteType}
Niche/Industry: {$this->detectNiche($website)}
Target Keywords: {$keywordList}

For each idea, provide:
1. Content title
2. Target keyword(s)
3. Content type (blog post, guide, comparison, etc.)
4. Estimated search volume/opportunity
5. Brief outline (3-5 main points)
6. Suggested word count

Return in JSON format:
{
  "ideas": [
    {
      "title": "...",
      "target_keywords": [],
      "content_type": "...",
      "opportunity_score": 0-100,
      "outline": [],
      "suggested_word_count": 0,
      "reasoning": "..."
    }
  ]
}
PROMPT;
    }

    protected function getContentBriefPrompt(string $topic, array $keywords, array $competitorUrls): string
    {
        $keywordList = implode(', ', $keywords);
        $competitors = implode("\n", $competitorUrls);

        return <<<PROMPT
Create a comprehensive content brief for this topic:

Topic: {$topic}
Target Keywords: {$keywordList}
Competitor URLs to analyze:
{$competitors}

Include:
1. Recommended title and meta description
2. Target word count
3. Content outline (headings structure)
4. Key points to cover
5. Keywords to include and where
6. Internal linking opportunities
7. Content format recommendations
8. User intent analysis

Return in JSON format with detailed brief structure.
PROMPT;
    }

    protected function getTopicClusterPrompt(string $pillarTopic, int $subtopicCount): string
    {
        return <<<PROMPT
Create a topic cluster strategy for:

Pillar Topic: {$pillarTopic}
Number of Cluster Topics: {$subtopicCount}

Provide:
1. Pillar page title and focus
2. {$subtopicCount} cluster topic ideas
3. How each cluster relates to the pillar
4. Internal linking strategy
5. Content hierarchy

Return in JSON format:
{
  "pillar": {
    "title": "...",
    "focus_keywords": [],
    "overview": "..."
  },
  "clusters": [
    {
      "title": "...",
      "focus_keywords": [],
      "relation_to_pillar": "...",
      "priority": "high/medium/low"
    }
  ],
  "linking_strategy": "..."
}
PROMPT;
    }

    protected function detectNiche(Website $website): string
    {
        // This could be enhanced with actual analysis
        // For now, use website name or default
        return $website->name;
    }

    protected function parseContentIdeas(string $response): Collection
    {
        $response = preg_replace('/```json\s*|\s*```/', '', $response);
        $parsed = json_decode($response, true);

        return collect($parsed['ideas'] ?? []);
    }

    protected function parseContentBrief(string $response): array
    {
        $response = preg_replace('/```json\s*|\s*```/', '', $response);
        return json_decode($response, true) ?? [];
    }

    protected function parseTopicClusters(string $response): array
    {
        $response = preg_replace('/```json\s*|\s*```/', '', $response);
        return json_decode($response, true) ?? [];
    }
}
```

---

## Background Jobs

### Analyze Page Content Job

**app/Jobs/AnalyzePageContent.php:**
```php
<?php

namespace App\Jobs;

use App\Models\Page;
use App\Services\OpenAI\ContentAnalyzer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class AnalyzePageContent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 120;
    public int $tries = 3;

    public function __construct(
        public Page $page,
    ) {
    }

    public function handle(ContentAnalyzer $analyzer): void
    {
        // Analyze page content
        $analysis = $analyzer->analyzePage($this->page);

        // Update page SEO score
        $this->page->update([
            'seo_score' => $analysis['overall_score'] ?? 0,
        ]);

        // Create or update audit issues based on analysis
        $this->createIssuesFromAnalysis($analysis);

        // Generate improvement suggestions
        $keywords = $this->page->website->keywords()
            ->pluck('keyword')
            ->toArray();

        if (!empty($keywords)) {
            $improvements = $analyzer->suggestImprovements($this->page, $keywords);
            $this->createActionItemsFromSuggestions($improvements);
        }
    }

    protected function createIssuesFromAnalysis(array $analysis): void
    {
        // Create audit record
        $audit = $this->page->website->audits()->create([
            'page_id' => $this->page->id,
            'type' => 'content',
            'status' => 'completed',
            'score' => $analysis['overall_score'] ?? 0,
            'completed_at' => now(),
            'audit_data' => $analysis,
        ]);

        // Create issues from recommendations
        foreach ($analysis['recommendations'] ?? [] as $recommendation) {
            $audit->issues()->create([
                'page_id' => $this->page->id,
                'severity' => $this->determineSeverity($recommendation),
                'category' => 'content',
                'issue_type' => $recommendation['type'] ?? 'general',
                'title' => $recommendation['title'] ?? 'Content Issue',
                'description' => $recommendation['description'] ?? '',
                'recommendation' => $recommendation['fix'] ?? '',
            ]);
        }
    }

    protected function createActionItemsFromSuggestions(array $improvements): void
    {
        foreach ($improvements['content_additions'] ?? [] as $addition) {
            $this->page->website->actionItems()->create([
                'page_id' => $this->page->id,
                'title' => "Add content: {$addition['topic']}",
                'description' => $addition['details'] ?? '',
                'category' => 'content',
                'priority' => 'medium',
            ]);
        }
    }

    protected function determineSeverity(array $recommendation): string
    {
        $score = $recommendation['impact_score'] ?? 50;

        return match (true) {
            $score >= 80 => 'critical',
            $score >= 50 => 'warning',
            default => 'info',
        };
    }
}
```

---

## Cost Optimization Strategies

### 1. Caching

```php
// Cache analysis results
$cacheKey = "ai-analysis:{$page->id}:" . md5($page->content_hash);
Cache::remember($cacheKey, 86400, fn() => $analyzer->analyzePage($page));
```

### 2. Batch Processing

```php
// Analyze multiple pages in a single prompt
class BatchContentAnalyzer
{
    public function analyzeMultiplePages(Collection $pages): array
    {
        // Combine multiple pages into single API call
        $combined = $pages->map(function ($page) {
            return [
                'url' => $page->url,
                'title' => $page->title,
                'content' => mb_substr($page->pageContent->extracted_text, 0, 500),
            ];
        })->toArray();

        // Single API call for all pages
        return $this->client->chat([
            ['role' => 'system', 'content' => 'Analyze these pages...'],
            ['role' => 'user', 'content' => json_encode($combined)],
        ]);
    }
}
```

### 3. Model Selection

```php
// Use cheaper models for simple tasks
$fastModel = config('openai.models.fast'); // gpt-3.5-turbo

// Use GPT-4 only for complex analysis
$premiumModel = config('openai.models.analysis'); // gpt-4-turbo
```

### 4. Token Limit Management

```php
protected function truncateToTokenLimit(string $text, int $maxTokens = 3000): string
{
    // Rough estimate: 1 token ≈ 4 characters
    $maxChars = $maxTokens * 4;

    return mb_substr($text, 0, $maxChars);
}
```

---

## Budget Monitoring

**app/Services/OpenAI/BudgetMonitor.php:**
```php
<?php

namespace App\Services\OpenAI;

use App\Models\ApiUsageLog;
use App\Models\Tenant;

class BudgetMonitor
{
    public function checkBudget(Tenant $tenant): array
    {
        $monthlyLimit = $tenant->settings['openai_budget_limit'] ?? 50; // USD

        $currentSpend = ApiUsageLog::where('tenant_id', $tenant->id)
            ->where('service', 'openai')
            ->whereMonth('created_at', now()->month)
            ->sum('cost');

        $percentage = ($currentSpend / $monthlyLimit) * 100;

        return [
            'current_spend' => round($currentSpend, 2),
            'monthly_limit' => $monthlyLimit,
            'percentage' => round($percentage, 1),
            'remaining' => max(0, $monthlyLimit - $currentSpend),
            'paused' => $percentage >= 100,
        ];
    }

    public function canMakeRequest(Tenant $tenant, float $estimatedCost): bool
    {
        $budget = $this->checkBudget($tenant);

        if ($budget['paused']) {
            return false;
        }

        return ($budget['current_spend'] + $estimatedCost) <= $budget['monthly_limit'];
    }
}
```

---

## Summary

### Implementation Checklist

- ✅ Install OpenAI PHP package
- ✅ Configure API credentials
- ✅ Build base client with error handling
- ✅ Implement content analyzer service
- ✅ Create meta tag optimizer
- ✅ Build content suggestion engine
- ✅ Add background job processing
- ✅ Implement caching strategy
- ✅ Set up cost tracking
- ✅ Add budget monitoring
- ✅ Create Filament UI for viewing results

### Cost Estimates (January 2025 pricing)

**GPT-4 Turbo:**
- Input: $0.01 per 1K tokens
- Output: $0.03 per 1K tokens
- Average page analysis: $0.05-0.15

**GPT-3.5 Turbo:**
- Input: $0.0005 per 1K tokens
- Output: $0.0015 per 1K tokens
- Average page analysis: $0.003-0.01

**Recommended Budget by Plan:**
- Starter: $10-20/month (200-400 analyses)
- Professional: $50-100/month (1000-2000 analyses)
- Agency: $200-500/month (5000-10000 analyses)

### Best Practices

1. **Cache aggressively** - Same content = cached result
2. **Batch when possible** - Multiple small requests = higher cost
3. **Use appropriate models** - GPT-3.5 for simple tasks
4. **Set token limits** - Prevent runaway costs
5. **Monitor usage** - Track costs per tenant
6. **Implement fallbacks** - Degrade gracefully if budget exceeded

This implementation provides SearchPal with powerful AI capabilities while managing costs effectively.
