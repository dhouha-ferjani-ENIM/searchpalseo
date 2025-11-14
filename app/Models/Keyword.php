<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Keyword extends Model
{
    protected $fillable = [
        'website_id',
        'keyword',
        'language',
        'search_volume',
        'difficulty',
        'cpc',
        'opportunity_score',
        'target_page_id',
    ];

    protected $casts = [
        'search_volume' => 'integer',
        'difficulty' => 'integer',
        'cpc' => 'decimal:2',
        'opportunity_score' => 'integer',
    ];

    /**
     * Get the website that owns this keyword
     */
    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    /**
     * Get the target page for this keyword
     */
    public function targetPage(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'target_page_id');
    }

    /**
     * Get all ranking records for this keyword
     */
    public function rankings(): HasMany
    {
        return $this->hasMany(KeywordRanking::class);
    }

    /**
     * Get the latest ranking for this keyword
     */
    public function latestRanking()
    {
        return $this->rankings()->latest('checked_at')->first();
    }

    /**
     * Get average position over date range
     */
    public function getAveragePosition(int $days = 30): float
    {
        return $this->rankings()
            ->where('checked_at', '>=', now()->subDays($days))
            ->avg('position') ?? 0;
    }

    /**
     * Get total clicks over date range
     */
    public function getTotalClicks(int $days = 30): int
    {
        return $this->rankings()
            ->where('checked_at', '>=', now()->subDays($days))
            ->sum('clicks') ?? 0;
    }
}
