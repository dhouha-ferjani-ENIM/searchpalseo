<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAIService
{
    protected ?string $apiKey;
    protected string $model;
    protected int $maxTokens;
    protected float $temperature;
    protected string $apiUrl = 'https://api.openai.com/v1/chat/completions';

    public function __construct()
    {
        $this->apiKey = config('services.openai.api_key');
        $this->model = config('services.openai.model', 'gpt-4-turbo-preview');
        $this->maxTokens = config('services.openai.max_tokens', 4096);
        $this->temperature = config('services.openai.temperature', 0.7);

        if (empty($this->apiKey)) {
            throw new \Exception('OpenAI API key not configured');
        }
    }

    /**
     * Generate article from page brief
     *
     * @param array $pageBrief Page specification with keywords, title, etc.
     * @return array ['content' => string, 'word_count' => int, 'tokens_used' => int]
     */
    public function generateArticle(array $pageBrief): array
    {
        $prompt = $this->buildPrompt($pageBrief);

        Log::info('Calling OpenAI API', [
            'model' => $this->model,
            'primary_keyword' => $pageBrief['primary_keyword'] ?? 'unknown'
        ]);

        $response = Http::withOptions([
            'verify' => false, // Disable SSL verification for Windows development
        ])
        ->withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type' => 'application/json',
        ])
        ->timeout(120)
        ->post($this->apiUrl, [
            'model' => $this->model,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You are an expert SEO content writer who creates comprehensive, high-quality articles optimized for search engines while maintaining natural readability.'
                ],
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ],
            'max_tokens' => $this->maxTokens,
            'temperature' => $this->temperature,
        ]);

        if (!$response->successful()) {
            Log::error('OpenAI API error', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            throw new \Exception('OpenAI API request failed: ' . $response->body());
        }

        $data = $response->json();

        $content = $data['choices'][0]['message']['content'] ?? '';
        $tokensUsed = $data['usage']['completion_tokens'] ?? 0;
        $wordCount = str_word_count(strip_tags($content));

        Log::info('OpenAI API response received', [
            'word_count' => $wordCount,
            'tokens_used' => $tokensUsed,
            'total_tokens' => $data['usage']['total_tokens'] ?? 0
        ]);

        return [
            'content' => $content,
            'word_count' => $wordCount,
            'tokens_used' => $tokensUsed,
        ];
    }

    /**
     * Build prompt from page brief (same as ClaudeService for consistency)
     */
    protected function buildPrompt(array $pageBrief): string
    {
        $primaryKeyword = $pageBrief['primary_keyword'] ?? 'the topic';
        $secondaryKeywords = $pageBrief['secondary_keywords'] ?? [];
        $h1 = $pageBrief['h1_suggestion'] ?? $primaryKeyword;
        $h2s = $pageBrief['h2_suggestions'] ?? [];
        $metaTitle = $pageBrief['meta_title_suggestion'] ?? $h1;
        $metaDescription = $pageBrief['meta_description_suggestion'] ?? '';
        $minWords = $pageBrief['min_word_count'] ?? 800;
        $maxWords = $pageBrief['max_word_count'] ?? 2000;
        $targetWords = $pageBrief['estimated_word_count'] ?? 1500;
        $questionsToAnswer = $pageBrief['questions_to_answer'] ?? [];
        $semanticKeywords = $pageBrief['semantic_keywords'] ?? [];
        $contentAngle = $pageBrief['content_angle'] ?? 'Comprehensive guide';

        $prompt = "Write a comprehensive, high-quality article based on the following specifications:\n\n";

        $prompt .= "PRIMARY KEYWORD: {$primaryKeyword}\n\n";

        if (!empty($secondaryKeywords)) {
            $prompt .= "SECONDARY KEYWORDS:\n";
            foreach (array_slice($secondaryKeywords, 0, 10) as $kw) {
                $prompt .= "- {$kw}\n";
            }
            $prompt .= "\n";
        }

        $prompt .= "TITLE (H1): {$h1}\n\n";

        if (!empty($h2s)) {
            $prompt .= "REQUIRED H2 SECTIONS:\n";
            foreach ($h2s as $h2) {
                $prompt .= "- {$h2}\n";
            }
            $prompt .= "\n";
        }

        if (!empty($questionsToAnswer)) {
            $prompt .= "QUESTIONS TO ANSWER:\n";
            foreach ($questionsToAnswer as $question) {
                $prompt .= "- {$question}\n";
            }
            $prompt .= "\n";
        }

        $prompt .= "TARGET WORD COUNT: {$targetWords} words (minimum {$minWords}, maximum {$maxWords})\n\n";
        $prompt .= "CONTENT ANGLE: {$contentAngle}\n\n";

        if (!empty($semanticKeywords)) {
            $keywordList = implode(', ', array_slice($semanticKeywords, 0, 15));
            $prompt .= "SEMANTIC KEYWORDS TO INCLUDE: {$keywordList}\n\n";
        }

        $prompt .= "REQUIREMENTS:\n";
        $prompt .= "1. Write in HTML format with proper semantic tags (h1, h2, h3, p, ul, ol, strong, em)\n";
        $prompt .= "2. Start with the H1 title\n";
        $prompt .= "3. Include all specified H2 sections\n";
        $prompt .= "4. Answer all questions naturally within the content\n";
        $prompt .= "5. Use the primary keyword naturally 3-5 times\n";
        $prompt .= "6. Use secondary keywords naturally throughout\n";
        $prompt .= "7. Include semantic keywords naturally\n";
        $prompt .= "8. Write in a clear, engaging, professional tone\n";
        $prompt .= "9. Use short paragraphs (3-4 sentences max)\n";
        $prompt .= "10. Include bullet points or numbered lists where appropriate\n";
        $prompt .= "11. Make it actionable and valuable to readers\n";
        $prompt .= "12. Ensure content flows naturally and reads well\n\n";

        $prompt .= "META INFORMATION (for reference only, not to include in article):\n";
        $prompt .= "Meta Title: {$metaTitle}\n";
        $prompt .= "Meta Description: {$metaDescription}\n\n";

        $prompt .= "Now write the complete article in HTML format:";

        return $prompt;
    }

    /**
     * Optimize existing content with gap recommendations
     *
     * @param array $request ['original_content' => string, 'keyword' => string, 'recommendations' => array]
     * @return array ['content' => string, 'word_count' => int, 'tokens_used' => int]
     */
    public function optimizeContent(array $request): array
    {
        $prompt = $this->buildOptimizationPrompt($request);

        Log::info('Calling OpenAI API for content optimization', [
            'model' => $this->model,
            'keyword' => $request['keyword'] ?? 'unknown',
            'recommendations_count' => count($request['recommendations'] ?? [])
        ]);

        $response = Http::withOptions([
            'verify' => false, // Disable SSL verification for Windows development
        ])
        ->withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type' => 'application/json',
        ])
        ->timeout(120)
        ->post($this->apiUrl, [
            'model' => $this->model,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You are an expert SEO content optimizer who enhances existing content by adding missing topics while preserving all original material. You maintain the writing style and ensure smooth integration of new sections.'
                ],
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ],
            'max_tokens' => $this->maxTokens,
            'temperature' => $this->temperature,
        ]);

        if (!$response->successful()) {
            Log::error('OpenAI API error during optimization', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            throw new \Exception('OpenAI API optimization request failed: ' . $response->body());
        }

        $data = $response->json();

        $content = $data['choices'][0]['message']['content'] ?? '';
        $tokensUsed = $data['usage']['completion_tokens'] ?? 0;
        $wordCount = str_word_count(strip_tags($content));

        Log::info('OpenAI API optimization response received', [
            'word_count' => $wordCount,
            'tokens_used' => $tokensUsed,
            'total_tokens' => $data['usage']['total_tokens'] ?? 0
        ]);

        return [
            'content' => $content,
            'word_count' => $wordCount,
            'tokens_used' => $tokensUsed,
        ];
    }

    /**
     * Build optimization prompt from original content and recommendations
     */
    protected function buildOptimizationPrompt(array $request): string
    {
        $originalContent = $request['original_content'] ?? '';
        $keyword = $request['keyword'] ?? 'the topic';
        $recommendations = $request['recommendations'] ?? [];

        $prompt = "Optimize existing content by adding missing topics while preserving ALL original content.\n\n";

        $prompt .= "PRIMARY KEYWORD: {$keyword}\n\n";

        $prompt .= "ORIGINAL CONTENT (HTML):\n";
        $prompt .= "======================\n";
        $prompt .= $originalContent . "\n";
        $prompt .= "======================\n\n";

        if (!empty($recommendations)) {
            $prompt .= "MISSING TOPICS TO ADD:\n";
            $prompt .= "Based on gap analysis, the following topics are missing and should be added:\n\n";

            foreach ($recommendations as $index => $rec) {
                $priority = $rec['priority'] ?? 'MEDIUM';
                $suggestedH2 = $rec['suggested_h2'] ?? '';
                $action = $rec['action'] ?? '';
                $keywords = $rec['keywords'] ?? [];
                $questions = $rec['questions_to_answer'] ?? [];
                $estimatedWords = $rec['estimated_words'] ?? 200;

                $prompt .= ($index + 1) . ". [{$priority} PRIORITY] {$suggestedH2}\n";
                $prompt .= "   Action: {$action}\n";

                if (!empty($keywords)) {
                    $keywordList = implode(', ', array_slice($keywords, 0, 8));
                    $prompt .= "   Keywords to include: {$keywordList}\n";
                }

                if (!empty($questions)) {
                    $prompt .= "   Questions to answer:\n";
                    foreach (array_slice($questions, 0, 3) as $q) {
                        $prompt .= "      - {$q}\n";
                    }
                }

                $prompt .= "   Estimated words: ~{$estimatedWords}\n\n";
            }
        }

        $prompt .= "OPTIMIZATION REQUIREMENTS:\n";
        $prompt .= "1. PRESERVE ALL ORIGINAL CONTENT - Do not remove or modify any existing text\n";
        $prompt .= "2. Add new H2 sections for each missing topic using the suggested H2 headings\n";
        $prompt .= "3. Insert new sections in logical places within the content structure\n";
        $prompt .= "4. Use proper HTML formatting (h2, h3, p, ul, ol, strong, em)\n";
        $prompt .= "5. Naturally incorporate the suggested keywords in new sections\n";
        $prompt .= "6. Answer the questions provided for each topic\n";
        $prompt .= "7. Match the writing style and tone of the original content\n";
        $prompt .= "8. Ensure smooth transitions between original and new content\n";
        $prompt .= "9. Keep new sections focused and concise (use estimated word counts as guidelines)\n";
        $prompt .= "10. Return the COMPLETE HTML document with original content + new sections\n\n";

        $prompt .= "Now optimize the content by adding the missing topics while preserving all original content. Return the complete HTML:";

        return $prompt;
    }

    /**
     * Estimate cost for generation
     */
    public function estimateCost(int $wordCount): float
    {
        // GPT-4 Turbo: ~$10 per million input tokens, ~$30 per million output tokens
        // Rough estimate: 1 word ≈ 1.3 tokens
        $outputTokens = $wordCount * 1.3;
        $inputTokens = 1000; // Approximate prompt size

        $inputCost = ($inputTokens / 1_000_000) * 10;
        $outputCost = ($outputTokens / 1_000_000) * 30;

        return round($inputCost + $outputCost, 4);
    }
}
