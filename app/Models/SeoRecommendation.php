<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeoRecommendation extends Model
{
    protected $fillable = [
        'website_id',
        'seo_issue_id',
        'category',
        'subcategory',
        'priority',
        'title',
        'description',
        'action_steps',
        'expected_impact',
        'estimated_effort',
        'knowledge_base_sources',
        'rag_context_used',
        'status',
        'metadata',
    ];

    protected $casts = [
        'action_steps' => 'array',
        'knowledge_base_sources' => 'array',
        'metadata' => 'array',
        'rag_context_used' => 'boolean',
    ];

    /**
     * Get the website that owns the recommendation
     */
    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    /**
     * Get the related SEO issue (if any)
     */
    public function seoIssue(): BelongsTo
    {
        return $this->belongsTo(SeoIssue::class);
    }

    /**
     * Scope to get only pending recommendations
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope to get by category
     */
    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Scope to get by priority
     */
    public function scopeByPriority($query, string $priority)
    {
        return $query->where('priority', $priority);
    }

    /**
     * Get priority color for UI
     */
    public function getPriorityColorAttribute(): string
    {
        return match ($this->priority) {
            'critical' => 'danger',
            'high' => 'warning',
            'medium' => 'info',
            'low' => 'success',
            default => 'gray',
        };
    }

    /**
     * Get effort color for UI
     */
    public function getEffortColorAttribute(): string
    {
        return match ($this->estimated_effort) {
            'high' => 'danger',
            'medium' => 'warning',
            'low' => 'success',
            default => 'gray',
        };
    }
}
