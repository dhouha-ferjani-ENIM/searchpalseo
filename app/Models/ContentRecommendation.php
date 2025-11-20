<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentRecommendation extends Model
{
    use HasFactory;

    protected $fillable = [
        'keyword_analysis_id',
        'type',
        'title',
        'description',
        'current_pattern',
        'suggested_action',
        'examples',
        'priority',
        'impact_score',
        'reasoning',
        'supporting_data',
        'based_on_pages',
        'is_implemented',
        'implemented_at',
        'implementation_notes',
    ];

    protected $casts = [
        'examples' => 'array',
        'supporting_data' => 'array',
        'is_implemented' => 'boolean',
        'implemented_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the keyword analysis this recommendation belongs to
     */
    public function keywordAnalysis(): BelongsTo
    {
        return $this->belongsTo(KeywordAnalysis::class);
    }

    /**
     * Scope to filter by recommendation type
     */
    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope to filter high priority recommendations
     */
    public function scopeHighPriority($query)
    {
        return $query->where('priority', 'high');
    }

    /**
     * Scope to filter implemented recommendations
     */
    public function scopeImplemented($query)
    {
        return $query->where('is_implemented', true);
    }

    /**
     * Scope to filter pending recommendations
     */
    public function scopePending($query)
    {
        return $query->where('is_implemented', false);
    }

    /**
     * Check if recommendation is high impact
     */
    public function getIsHighImpactAttribute(): bool
    {
        return $this->impact_score >= 8.0;
    }
}
