<?php

namespace App\Services\AI;

use App\Models\KeywordAnalysis;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use OpenAI\Client as OpenAIClient;
use Exception;

class ContentRecommendationGenerator
{
    protected OpenAIClient $openai;
    protected string $model = 'gpt-4o-mini';

    // OpenAI pricing (as of 2024)
    const INPUT_COST_PER_1K = 0.00015;  // $0.15 per 1M tokens
    const OUTPUT_COST_PER_1K = 0.0006;  // $0.60 per 1M tokens

    public function __construct(OpenAIClient $openai)
    {
        $this->openai = $openai;
    }

    /**
     * Generate recommendations for a keyword analysis
     *
     * @param KeywordAnalysis $analysis
     * @return void
     * @throws Exception
     */
    public function generate(KeywordAnalysis $analysis): void
    {
        // Get all successful competitor pages
        $competitors = $analysis->competitorPages()
            ->where('scrape_status', 'success')
            ->orderBy('serp_position')
            ->get();

        if ($competitors->isEmpty()) {
            throw new Exception('No successful competitor pages to analyze');
        }

        Log::info('Generating AI recommendations', [
            'keyword' => $analysis->keyword,
            'competitors_count' => $competitors->count(),
        ]);

        // Build prompt for OpenAI with competitor data
        $prompt = $this->buildAnalysisPrompt($competitors, $analysis->keyword);

        // Call OpenAI API
        $response = $this->openai->chat()->create([
            'model' => $this->model,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => $this->getSystemPrompt()
                ],
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ],
            'temperature' => 0.7,
            'response_format' => ['type' => 'json_object'],
        ]);

        $aiResponse = $response->choices[0]->message->content;

        Log::info('OpenAI response received', [
            'length' => strlen($aiResponse),
            'usage' => $response->usage->toArray(),
        ]);

        // Parse recommendations from response
        $recommendations = $this->parseRecommendations($aiResponse, $competitors->count());

        // Store in database
        foreach ($recommendations as $rec) {
            $analysis->contentRecommendations()->create($rec);
        }

        // Calculate and update AI cost
        $aiCost = $this->calculateCost($response);

        $analysis->update([
            'ai_cost' => $aiCost,
            'total_cost' => $analysis->dataforseo_cost + $analysis->scraping_cost + $aiCost,
        ]);

        Log::info('AI recommendations generated', [
            'count' => count($recommendations),
            'ai_cost' => $aiCost,
        ]);
    }

    /**
     * Get the system prompt for the AI
     *
     * @return string
     */
    protected function getSystemPrompt(): string
    {
        return <<<'SYSTEM'
You are an SEO analysis engine used by a Laravel backend service.
You analyze competitor page data and produce extremely specific and actionable SEO recommendations.

Rules:
- Output must ALWAYS be VALID JSON.
- No markdown.
- No explanations outside the JSON.
- Never hallucinate competitor information.
- If data is missing, write: "I don't know."
- Use only the data provided in the user message.
- Base all insights strictly on patterns and measurable structure.
- Be extremely concise but actionable.

Output JSON structure (required):

{
  "title": {
    "recommended": "string",
    "reasoning": "string",
    "examples": ["string1", "string2", "string3"]
  },
  "meta_description": {
    "recommended": "string",
    "reasoning": "string"
  },
  "h1": {
    "recommended": "string",
    "reasoning": "string"
  },
  "h2_structure": {
    "recommended": ["H2 heading 1", "H2 heading 2"],
    "reasoning": "string"
  },
  "word_count": {
    "target": 0,
    "reasoning": "string"
  },
  "content_tips": {
    "recommendations": ["tip1", "tip2", "tip3"],
    "reasoning": "string"
  }
}
SYSTEM;
    }

    /**
     * Build AI prompt with competitor data
     *
     * @param Collection $competitors
     * @param string $keyword
     * @return string
     */
    protected function buildAnalysisPrompt(Collection $competitors, string $keyword): string
    {
        $competitorData = [];
        $allH2s = [];
        $allH3s = [];

        foreach ($competitors->take(10) as $index => $comp) {
            $competitorData[] = sprintf(
                "%d. Title: %s\n   H1: %s\n   Word count: %d\n   H2 count: %d\n   H3 count: %d\n   URL: %s",
                $index + 1,
                $comp->title ?? 'N/A',
                $comp->h1 ?? 'N/A',
                $comp->word_count ?? 0,
                $comp->h2_count ?? 0,
                $comp->h3_count ?? 0,
                $comp->url
            );

            // Collect H2 and H3 headings
            if (!empty($comp->h2_headings)) {
                $allH2s = array_merge($allH2s, $comp->h2_headings);
            }
            if (!empty($comp->h3_headings)) {
                $allH3s = array_merge($allH3s, $comp->h3_headings);
            }
        }

        $avgWordCount = round($competitors->avg('word_count'));
        $avgH2Count = round($competitors->avg('h2_count'), 1);
        $avgH3Count = round($competitors->avg('h3_count'), 1);

        // Get most common H2 patterns
        $h2Patterns = array_slice(array_count_values($allH2s), 0, 5);
        $h2PatternsList = array_keys($h2Patterns);

        return <<<PROMPT
Analyze these top-ranking pages for the keyword: "{$keyword}"

=== COMPETITOR DATA ===

{$this->formatCompetitorList($competitorData)}

=== AGGREGATE METRICS ===

- Average word count: {$avgWordCount}
- Average H2 count: {$avgH2Count}
- Average H3 count: {$avgH3Count}

=== COMMON H2 PATTERNS ===

{$this->formatList($h2PatternsList)}

=== YOUR TASK ===

Provide specific SEO recommendations for someone trying to rank for "{$keyword}". Analyze the patterns in successful content and give actionable advice.

Respond with ONLY valid JSON (no markdown, no code blocks) in this EXACT format:

{
  "title": {
    "recommended": "Exact title tag text to use (50-60 characters)",
    "reasoning": "Why this title will perform well based on competitor analysis",
    "examples": ["Top 3 competitor titles that inspired this"]
  },
  "meta_description": {
    "recommended": "Exact meta description text (150-160 characters)",
    "reasoning": "Why this description is compelling"
  },
  "h1": {
    "recommended": "Exact H1 heading text",
    "reasoning": "Why this H1 will engage readers and match search intent"
  },
  "h2_structure": {
    "recommended": ["H2 heading 1", "H2 heading 2", "H2 heading 3", "H2 heading 4", "H2 heading 5"],
    "reasoning": "Why these H2s cover the topic comprehensively"
  },
  "word_count": {
    "target": 2000,
    "reasoning": "Why this word count range is optimal"
  },
  "content_tips": {
    "recommendations": ["Tip 1: Specific advice", "Tip 2: Another tip", "Tip 3: More advice"],
    "reasoning": "What makes successful content stand out"
  }
}

Important: Return ONLY the JSON object. No explanations, no markdown, no code blocks.
PROMPT;
    }

    /**
     * Parse AI response into structured recommendations
     *
     * @param string $aiResponse
     * @param int $basedOnPages
     * @return array
     */
    protected function parseRecommendations(string $aiResponse, int $basedOnPages): array
    {
        try {
            $data = json_decode($aiResponse, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Invalid JSON response from AI: ' . json_last_error_msg());
            }

            $recommendations = [];

            // Title recommendation
            if (isset($data['title'])) {
                $recommendations[] = [
                    'type' => 'title',
                    'title' => 'Optimize Your Title Tag',
                    'description' => 'Based on analysis of top-ranking competitors',
                    'suggested_action' => $data['title']['recommended'] ?? '',
                    'examples' => $data['title']['examples'] ?? [],
                    'priority' => 'high',
                    'impact_score' => 95,
                    'reasoning' => $data['title']['reasoning'] ?? '',
                    'based_on_pages' => $basedOnPages,
                ];
            }

            // Meta description recommendation
            if (isset($data['meta_description'])) {
                $recommendations[] = [
                    'type' => 'meta_description',
                    'title' => 'Craft Compelling Meta Description',
                    'description' => 'Improve click-through rate from search results',
                    'suggested_action' => $data['meta_description']['recommended'] ?? '',
                    'priority' => 'high',
                    'impact_score' => 85,
                    'reasoning' => $data['meta_description']['reasoning'] ?? '',
                    'based_on_pages' => $basedOnPages,
                ];
            }

            // H1 recommendation
            if (isset($data['h1'])) {
                $recommendations[] = [
                    'type' => 'h1',
                    'title' => 'Optimize Your H1 Heading',
                    'description' => 'Primary heading that hooks readers',
                    'suggested_action' => $data['h1']['recommended'] ?? '',
                    'priority' => 'high',
                    'impact_score' => 90,
                    'reasoning' => $data['h1']['reasoning'] ?? '',
                    'based_on_pages' => $basedOnPages,
                ];
            }

            // H2 structure recommendation
            if (isset($data['h2_structure'])) {
                $recommendations[] = [
                    'type' => 'h2_structure',
                    'title' => 'Structure Your Content with These H2 Headings',
                    'description' => 'Comprehensive topic coverage based on competitor analysis',
                    'suggested_action' => 'Use these H2 headings to structure your article',
                    'examples' => $data['h2_structure']['recommended'] ?? [],
                    'priority' => 'high',
                    'impact_score' => 88,
                    'reasoning' => $data['h2_structure']['reasoning'] ?? '',
                    'based_on_pages' => $basedOnPages,
                ];
            }

            // Word count recommendation
            if (isset($data['word_count'])) {
                $target = $data['word_count']['target'] ?? 2000;
                $min = $target - 500;
                $max = $target + 500;

                $recommendations[] = [
                    'type' => 'word_count',
                    'title' => 'Target Word Count Range',
                    'description' => "Aim for {$min}-{$max} words (sweet spot: {$target})",
                    'suggested_action' => "Write approximately {$target} words of quality content",
                    'priority' => 'medium',
                    'impact_score' => 75,
                    'reasoning' => $data['word_count']['reasoning'] ?? '',
                    'supporting_data' => [
                        'target' => $target,
                        'min' => $min,
                        'max' => $max,
                    ],
                    'based_on_pages' => $basedOnPages,
                ];
            }

            // Content tips recommendation
            if (isset($data['content_tips'])) {
                $recommendations[] = [
                    'type' => 'content_structure',
                    'title' => 'Content Best Practices',
                    'description' => 'What makes top-ranking content stand out',
                    'suggested_action' => 'Apply these proven content strategies',
                    'examples' => $data['content_tips']['recommendations'] ?? [],
                    'priority' => 'medium',
                    'impact_score' => 70,
                    'reasoning' => $data['content_tips']['reasoning'] ?? '',
                    'based_on_pages' => $basedOnPages,
                ];
            }

            return $recommendations;

        } catch (Exception $e) {
            Log::error('Failed to parse AI recommendations', [
                'error' => $e->getMessage(),
                'response' => $aiResponse,
            ]);

            throw new Exception('Failed to parse AI recommendations: ' . $e->getMessage());
        }
    }

    /**
     * Calculate cost of OpenAI API call
     *
     * @param object $response
     * @return float
     */
    protected function calculateCost(object $response): float
    {
        $inputTokens = $response->usage->promptTokens ?? 0;
        $outputTokens = $response->usage->completionTokens ?? 0;

        $inputCost = ($inputTokens / 1000) * self::INPUT_COST_PER_1K;
        $outputCost = ($outputTokens / 1000) * self::OUTPUT_COST_PER_1K;

        return round($inputCost + $outputCost, 4);
    }

    /**
     * Format competitor list for prompt
     */
    protected function formatCompetitorList(array $items): string
    {
        return implode("\n\n", $items);
    }

    /**
     * Format simple list for prompt
     */
    protected function formatList(array $items): string
    {
        if (empty($items)) {
            return 'N/A';
        }

        return implode("\n", array_map(fn($item) => "- {$item}", $items));
    }
}
