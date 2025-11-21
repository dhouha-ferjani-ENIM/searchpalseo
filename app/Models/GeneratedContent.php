<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeneratedContent extends Model
{
    protected $fillable = [
        'ti_job_id',
        'page_brief_id',
        'slug',
        'title',
        'meta_title',
        'meta_description',
        'primary_keyword',
        'content',
        'original_content',
        'word_count',
        'tokens_used',
        'generation_time',
        'status',
        'mode',
        'source_type',
        'source_value',
        'ai_metadata',
        'error_message',
    ];

    protected $casts = [
        'word_count' => 'integer',
        'tokens_used' => 'integer',
        'generation_time' => 'decimal:2',
        'ai_metadata' => 'array',
    ];

    /**
     * Default attribute values
     */
    protected $attributes = [
        'status' => 'PENDING',
        'mode' => 'generate',
        'word_count' => 0,
        'tokens_used' => 0,
        'generation_time' => 0,
    ];

    /**
     * Boot method for model events
     */
    protected static function booted(): void
    {
        static::creating(function (GeneratedContent $content) {
            // Auto-generate title if empty (will be updated during AI generation)
            if (empty($content->title)) {
                $content->title = 'Pending: ' . ($content->primary_keyword ?: 'Untitled');
            }

            // Auto-generate primary_keyword if empty (from title)
            if (empty($content->primary_keyword)) {
                $content->primary_keyword = $content->title ?: 'content';
            }

            // Auto-generate slug if empty
            if (empty($content->slug)) {
                // Generate from title, or keyword, or use default
                $base = $content->title ?: $content->primary_keyword ?: 'content';
                $slug = \Illuminate\Support\Str::slug($base);

                // Add timestamp to ensure uniqueness
                $content->slug = $slug . '-' . time();
            }
        });
    }

    /**
     * Get the page brief that this content was generated from
     */
    public function pageBrief(): BelongsTo
    {
        return $this->belongsTo(TIPageBrief::class, 'page_brief_id', 'id');
    }

    /**
     * Get the TI job this content belongs to
     */
    public function tiJob(): BelongsTo
    {
        return $this->belongsTo(TIJob::class, 'ti_job_id', 'id');
    }

    /**
     * Check if content was generated (GREENFIELD mode)
     */
    public function isGenerated(): bool
    {
        return $this->mode === 'generate';
    }

    /**
     * Check if content was optimized (BROWNFIELD mode)
     */
    public function isOptimized(): bool
    {
        return $this->mode === 'optimize';
    }

    /**
     * Get content gaps from AI metadata
     */
    public function getGaps(): ?array
    {
        if (!$this->ai_metadata) {
            return null;
        }

        return $this->ai_metadata['clusters_missing'] ?? null;
    }

    /**
     * Get optimization recommendations from AI metadata
     */
    public function getRecommendations(): ?array
    {
        if (!$this->ai_metadata) {
            return null;
        }

        return $this->ai_metadata['recommendations'] ?? null;
    }

    /**
     * Get content coverage percentage
     */
    public function getCoverage(): ?float
    {
        if (!$this->ai_metadata) {
            return null;
        }

        return $this->ai_metadata['coverage_percentage'] ?? null;
    }

    /**
     * Check if content has optimization data
     */
    public function hasOptimizationData(): bool
    {
        return $this->isOptimized() && !empty($this->ai_metadata);
    }

    /**
     * Get clusters present in content
     */
    public function getClustersPresent(): ?array
    {
        if (!$this->ai_metadata) {
            return null;
        }

        return $this->ai_metadata['clusters_present'] ?? null;
    }
}
