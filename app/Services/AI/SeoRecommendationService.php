<?php

namespace App\Services\AI;

use App\Contracts\AI\AIProvider;
use App\Models\SeoKnowledgeBase;
use App\Models\SeoRecommendation;
use App\Models\SeoIssue;
use App\Models\Website;
use Illuminate\Support\Facades\Log;

class SeoRecommendationService
{
    protected AIProvider $aiProvider;

    public function __construct(AIProvider $aiProvider)
    {
        $this->aiProvider = $aiProvider;
    }

    /**
     * Generate AI-powered SEO recommendations for a website
     */
    public function generateRecommendations(Website $website): array
    {
        // Get active knowledge base entries
        $knowledgeBase = SeoKnowledgeBase::active()
            ->orderBy('priority', 'desc')
            ->orderBy('order', 'asc')
            ->get();

        // Get SEO issues for the website
        $issues = SeoIssue::where('website_id', $website->id)
            ->whereIn('status', ['open', 'in_progress'])
            ->get();

        // Build the context for AI
        $context = $this->buildContext($website, $knowledgeBase, $issues);

        // Generate recommendations using AI
        $messages = [
            [
                'role' => 'system',
                'content' => $this->getSystemPrompt()
            ],
            [
                'role' => 'user',
                'content' => $context
            ]
        ];

        try {
            $response = $this->aiProvider->complete($messages, [
                'temperature' => 0.7,
                'max_tokens' => 4000,
            ]);

            // Parse and store recommendations
            $recommendations = $this->parseRecommendations($response, $website, $knowledgeBase);

            return [
                'success' => true,
                'count' => count($recommendations),
                'recommendations' => $recommendations,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to generate SEO recommendations', [
                'website_id' => $website->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Build the context for AI recommendation generation
     */
    protected function buildContext(Website $website, $knowledgeBase, $issues): string
    {
        $context = "# SEO Analysis and Recommendation Request\n\n";

        // Website Information
        $context .= "## Website Information\n";
        $context .= "- URL: {$website->url}\n";
        $context .= "- Type: {$website->type}\n";
        $context .= "- Current SEO Score: {$website->seo_health_score}%\n";
        $context .= "- Total Pages Audited: {$website->total_pages_audited}\n\n";

        // RAG Context - Business Information
        if ($website->business_context || $website->brand_voice || $website->target_audience || $website->seo_goals) {
            $context .= "## Business Context (Use this to personalize recommendations)\n";

            if ($website->business_context) {
                $context .= "**Business Description:**\n{$website->business_context}\n\n";
            }

            if ($website->brand_voice) {
                $context .= "**Brand Voice & Tone:**\n{$website->brand_voice}\n\n";
            }

            if ($website->target_audience) {
                $context .= "**Target Audience:**\n{$website->target_audience}\n\n";
            }

            if ($website->seo_goals) {
                $context .= "**SEO Goals:**\n{$website->seo_goals}\n\n";
            }
        }

        // SEO Issues
        if ($issues->count() > 0) {
            $context .= "## Current SEO Issues\n";
            foreach ($issues->groupBy('type') as $type => $issueGroup) {
                $context .= "- **{$type}**: {$issueGroup->count()} issues\n";
            }
            $context .= "\nTop Issues:\n";
            foreach ($issues->take(10) as $issue) {
                $context .= "- [{$issue->severity}] {$issue->title}\n";
            }
            $context .= "\n";
        }

        // Knowledge Base Guidelines
        $context .= "## SEO Best Practices & Guidelines (from Knowledge Base)\n\n";
        foreach ($knowledgeBase->groupBy('category') as $category => $entries) {
            $context .= "### " . ucfirst($category) . " SEO\n";
            foreach ($entries as $entry) {
                $context .= "**{$entry->title}** (Priority: {$entry->priority})\n";
                $context .= "{$entry->description}\n";
                // Strip HTML tags from content for cleaner context
                $cleanContent = strip_tags($entry->content);
                $context .= substr($cleanContent, 0, 300) . "...\n\n";
            }
        }

        $context .= "\n## Task\n";
        $context .= "Based on the above information:\n";
        $context .= "1. Analyze the current SEO issues\n";
        $context .= "2. Consider the business context and goals\n";
        $context .= "3. Apply the SEO best practices from the knowledge base\n";
        $context .= "4. Generate 5-10 actionable, prioritized SEO recommendations\n\n";
        $context .= "For each recommendation, provide:\n";
        $context .= "- Category (technical, semantic, architectural, or offsite)\n";
        $context .= "- Subcategory (specific area like page_speed, content_quality, etc.)\n";
        $context .= "- Priority (critical, high, medium, or low)\n";
        $context .= "- Title (brief, actionable title)\n";
        $context .= "- Description (detailed explanation)\n";
        $context .= "- Action Steps (specific numbered steps to implement)\n";
        $context .= "- Expected Impact (what improvement to expect)\n";
        $context .= "- Estimated Effort (low, medium, or high)\n\n";
        $context .= "Format each recommendation as a JSON object in an array.";

        return $context;
    }

    /**
     * Get the system prompt for AI
     */
    protected function getSystemPrompt(): string
    {
        return "You are an expert SEO consultant with deep knowledge of technical SEO, semantic SEO, architectural SEO, and off-site SEO.

Your role is to analyze websites and provide actionable, prioritized SEO recommendations that are:
- Specific and tailored to the business context
- Based on current SEO best practices and guidelines
- Aligned with the website's goals and target audience
- Optimized for both search engines and LLMs (Large Language Models)
- Practical and implementable

You understand the RAG priority system:
- Critical (Red): Issues that severely impact SEO and must be fixed immediately
- High/Medium (Amber): Important improvements that should be addressed soon
- Low (Green): Nice-to-have optimizations for incremental gains

Always provide recommendations in valid JSON format as an array of objects. Each object must have: category, subcategory, priority, title, description, action_steps (array), expected_impact, and estimated_effort.";
    }

    /**
     * Parse AI response and store recommendations
     */
    protected function parseRecommendations(string $response, Website $website, $knowledgeBase): array
    {
        // Extract JSON from response (AI might wrap it in markdown code blocks)
        $json = $this->extractJson($response);

        if (!$json) {
            throw new \Exception('Failed to parse AI response as JSON');
        }

        $recommendationsData = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('Invalid JSON in AI response: ' . json_last_error_msg());
        }

        $recommendations = [];

        foreach ($recommendationsData as $data) {
            // Determine which knowledge base entries were likely used
            $kbSources = $this->determineKnowledgeBaseSources(
                $data['category'] ?? 'technical',
                $data['subcategory'] ?? null,
                $knowledgeBase
            );

            $recommendation = SeoRecommendation::create([
                'website_id' => $website->id,
                'seo_issue_id' => null, // Could be linked later if we match issues
                'category' => $data['category'] ?? 'technical',
                'subcategory' => $data['subcategory'] ?? null,
                'priority' => $data['priority'] ?? 'medium',
                'title' => $data['title'] ?? 'SEO Recommendation',
                'description' => $data['description'] ?? '',
                'action_steps' => $data['action_steps'] ?? [],
                'expected_impact' => $data['expected_impact'] ?? null,
                'estimated_effort' => $data['estimated_effort'] ?? 'medium',
                'knowledge_base_sources' => $kbSources,
                'rag_context_used' => !empty($website->business_context) ||
                                     !empty($website->brand_voice) ||
                                     !empty($website->target_audience) ||
                                     !empty($website->seo_goals),
                'status' => 'pending',
            ]);

            $recommendations[] = $recommendation;
        }

        return $recommendations;
    }

    /**
     * Extract JSON from AI response (handles markdown code blocks)
     */
    protected function extractJson(string $response): ?string
    {
        // Try to find JSON in markdown code blocks
        if (preg_match('/```(?:json)?\s*(\[.*?\])\s*```/s', $response, $matches)) {
            return $matches[1];
        }

        // Try to find raw JSON array
        if (preg_match('/(\[.*\])/s', $response, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Determine which knowledge base entries were likely used
     */
    protected function determineKnowledgeBaseSources(string $category, ?string $subcategory, $knowledgeBase): array
    {
        $sources = $knowledgeBase
            ->where('category', $category)
            ->when($subcategory, function ($collection) use ($subcategory) {
                return $collection->where('subcategory', $subcategory);
            })
            ->pluck('id')
            ->toArray();

        return $sources;
    }
}
