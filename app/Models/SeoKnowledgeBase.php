<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeoKnowledgeBase extends Model
{
    protected $table = 'seo_knowledge_base';

    protected $fillable = [
        'title',
        'category',
        'subcategory',
        'content',
        'description',
        'priority',
        'metadata',
        'is_active',
        'order',
    ];

    protected $casts = [
        'metadata' => 'array',
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    /**
     * Scope to get only active knowledge base entries
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get by category
     */
    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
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
}
