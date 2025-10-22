<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TIPageBrief extends Model
{
    use SoftDeletes;

    protected $table = 'ti_page_briefs';

    protected $fillable = [
        'ti_job_id',
        'ti_topic_cluster_id',
        'target_url',
        'target_slug',
        'primary_keyword',
        'secondary_keywords',
        'page_type',
        'h1_suggestion',
        'h2_suggestions',
        'h3_suggestions',
        'outline',
        'meta_title_suggestion',
        'meta_description_suggestion',
        'estimated_word_count',
        'min_word_count',
        'max_word_count',
        'content_angle',
        'must_cover_topics',
        'entities_to_include',
        'semantic_keywords',
        'questions_to_answer',
        'internal_links_needed',
        'recommended_internal_links',
        'schema_type',
        'schema_suggestions',
        'competitor_urls',
        'avg_competitor_word_count',
        'target_keyword_difficulty',
        'status',
        'notes',
        'metadata',
    ];

    protected $casts = [
        'secondary_keywords' => 'array',
        'h2_suggestions' => 'array',
        'h3_suggestions' => 'array',
        'outline' => 'array',
        'must_cover_topics' => 'array',
        'entities_to_include' => 'array',
        'semantic_keywords' => 'array',
        'questions_to_answer' => 'array',
        'internal_links_needed' => 'array',
        'recommended_internal_links' => 'integer',
        'schema_suggestions' => 'array',
        'competitor_urls' => 'array',
        'estimated_word_count' => 'integer',
        'min_word_count' => 'integer',
        'max_word_count' => 'integer',
        'avg_competitor_word_count' => 'integer',
        'target_keyword_difficulty' => 'decimal:2',
        'metadata' => 'array',
    ];

    public function tiJob(): BelongsTo
    {
        return $this->belongsTo(TIJob::class, 'ti_job_id');
    }

    public function topicCluster(): BelongsTo
    {
        return $this->belongsTo(TITopicCluster::class, 'ti_topic_cluster_id');
    }

    /**
     * Check if this is a new page
     */
    public function isNew(): bool
    {
        return $this->page_type === 'NEW';
    }

    /**
     * Check if this needs a rewrite
     */
    public function needsRewrite(): bool
    {
        return $this->page_type === 'REWRITE';
    }

    /**
     * Check if brief is ready to use
     */
    public function isReady(): bool
    {
        return $this->status === 'READY';
    }

    /**
     * Get formatted outline as text
     */
    public function getOutlineText(): string
    {
        if (!$this->outline) {
            return '';
        }

        $text = '';
        foreach ($this->outline as $section) {
            $level = $section['level'] ?? 2;
            $heading = $section['heading'] ?? '';
            $prefix = str_repeat('#', $level);
            $text .= "{$prefix} {$heading}\n";
        }

        return $text;
    }

    /**
     * Export brief as markdown
     */
    public function toMarkdown(): string
    {
        $md = "# {$this->h1_suggestion}\n\n";
        $md .= "**Primary Keyword:** {$this->primary_keyword}\n";
        $md .= "**Target Word Count:** {$this->estimated_word_count} words\n";
        $md .= "**Page Type:** {$this->page_type}\n\n";

        if ($this->content_angle) {
            $md .= "## Content Angle\n{$this->content_angle}\n\n";
        }

        $md .= "## Outline\n\n";
        foreach ($this->h2_suggestions ?? [] as $h2) {
            $md .= "### {$h2}\n\n";
        }

        if ($this->questions_to_answer) {
            $md .= "## Questions to Answer\n";
            foreach ($this->questions_to_answer as $question) {
                $md .= "- {$question}\n";
            }
            $md .= "\n";
        }

        if ($this->entities_to_include) {
            $md .= "## Entities to Include\n";
            $md .= implode(', ', $this->entities_to_include) . "\n\n";
        }

        if ($this->semantic_keywords) {
            $md .= "## Semantic Keywords\n";
            $md .= implode(', ', $this->semantic_keywords) . "\n\n";
        }

        return $md;
    }

    /**
     * Scope to filter by page type
     */
    public function scopePageType($query, string $type)
    {
        return $query->where('page_type', $type);
    }

    /**
     * Scope to filter by status
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to get new pages only
     */
    public function scopeNewPages($query)
    {
        return $query->where('page_type', 'NEW');
    }

    /**
     * Scope to get rewrites only
     */
    public function scopeRewrites($query)
    {
        return $query->where('page_type', 'REWRITE');
    }
}
