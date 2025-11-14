<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KeywordRanking extends Model
{
    const UPDATED_AT = null; // Only created_at, no updated_at

    protected $fillable = [
        'keyword_id',
        'position',
        'url',
        'clicks',
        'impressions',
        'ctr',
        'search_engine',
        'location',
        'device',
        'checked_at',
    ];

    protected $casts = [
        'position' => 'decimal:2',
        'clicks' => 'integer',
        'impressions' => 'integer',
        'ctr' => 'decimal:4',
        'checked_at' => 'date',
        'created_at' => 'datetime',
    ];

    /**
     * Get the keyword that owns this ranking
     */
    public function keyword(): BelongsTo
    {
        return $this->belongsTo(Keyword::class);
    }

    /**
     * Check if ranking is in first page (top 10)
     */
    public function isFirstPage(): bool
    {
        return $this->position <= 10;
    }

    /**
     * Check if ranking is in top 3
     */
    public function isTopThree(): bool
    {
        return $this->position <= 3;
    }

    /**
     * Get position change compared to previous ranking
     */
    public function getPositionChange(): ?float
    {
        $previousRanking = KeywordRanking::where('keyword_id', $this->keyword_id)
            ->where('checked_at', '<', $this->checked_at)
            ->where('device', $this->device)
            ->orderBy('checked_at', 'desc')
            ->first();

        if (!$previousRanking) {
            return null;
        }

        // Negative means improvement (lower position number)
        return $previousRanking->position - $this->position;
    }
}
