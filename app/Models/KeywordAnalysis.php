<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class KeywordAnalysis extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'keyword',
        'target_location',
        'language_code',
        'location_code',
        'total_results_scraped',
        'successful_scrapes',
        'failed_scrapes',
        'status',
        'error_message',
        'patterns',
        'recommendations',
        'avg_word_count',
        'min_word_count',
        'max_word_count',
        'avg_h2_count',
        'avg_h3_count',
        'avg_keyword_density',
        'started_at',
        'completed_at',
        'dataforseo_cost',
        'scraping_cost',
        'ai_cost',
        'total_cost',
    ];

    protected $casts = [
        'patterns' => 'array',
        'recommendations' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'dataforseo_cost' => 'decimal:4',
        'scraping_cost' => 'decimal:4',
        'ai_cost' => 'decimal:4',
        'total_cost' => 'decimal:4',
        'avg_keyword_density' => 'decimal:2',
    ];

    /**
     * Get all competitor pages for this analysis
     */
    public function competitorPages(): HasMany
    {
        return $this->hasMany(CompetitorPage::class);
    }

    /**
     * Get all content recommendations for this analysis
     */
    public function contentRecommendations(): HasMany
    {
        return $this->hasMany(ContentRecommendation::class);
    }

    /**
     * Get only successfully scraped pages
     */
    public function successfulPages(): HasMany
    {
        return $this->competitorPages()->where('scrape_status', 'success');
    }

    /**
     * Scope to filter completed analyses
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope to filter pending analyses
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Check if analysis is completed
     */
    public function getIsCompletedAttribute(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Get formatted duration
     */
    public function getDurationAttribute(): ?int
    {
        if ($this->started_at && $this->completed_at) {
            return $this->started_at->diffInSeconds($this->completed_at);
        }

        return null;
    }
}
