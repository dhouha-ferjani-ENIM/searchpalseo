<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitorPage extends Model
{
    use HasFactory;

    protected $fillable = [
        'keyword_analysis_id',
        'url',
        'serp_position',
        'domain',
        'serp_title',
        'serp_description',
        'scrape_status',
        'http_status_code',
        'scrape_error',
        'scraped_at',
        'title',
        'meta_description',
        'canonical_url',
        'h1',
        'h2_headings',
        'h3_headings',
        'h2_count',
        'h3_count',
        'word_count',
        'keyword_mentions',
        'keyword_density',
        'excerpt',
        'images',
        'image_count',
        'internal_links_count',
        'external_links_count',
        'schema_types',
        'has_faq',
        'has_howto',
        'is_https',
        'content_length',
        'scrape_duration',
    ];

    protected $casts = [
        'h2_headings' => 'array',
        'h3_headings' => 'array',
        'images' => 'array',
        'schema_types' => 'array',
        'scraped_at' => 'datetime',
        'keyword_density' => 'decimal:2',
        'has_faq' => 'boolean',
        'has_howto' => 'boolean',
        'is_https' => 'boolean',
    ];

    /**
     * Get the keyword analysis this page belongs to
     */
    public function keywordAnalysis(): BelongsTo
    {
        return $this->belongsTo(KeywordAnalysis::class);
    }

    /**
     * Scope to filter successful scrapes
     */
    public function scopeSuccessful($query)
    {
        return $query->where('scrape_status', 'success');
    }

    /**
     * Scope to filter failed scrapes
     */
    public function scopeFailed($query)
    {
        return $query->where('scrape_status', 'failed');
    }

    /**
     * Check if scrape was successful
     */
    public function getIsSuccessfulAttribute(): bool
    {
        return $this->scrape_status === 'success';
    }

    /**
     * Get domain from URL if not set
     */
    public function getDomainAttribute($value): ?string
    {
        if ($value) {
            return $value;
        }

        if ($this->url) {
            $parsed = parse_url($this->url);
            return $parsed['host'] ?? null;
        }

        return null;
    }
}
