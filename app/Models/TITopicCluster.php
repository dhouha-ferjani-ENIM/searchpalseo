<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TITopicCluster extends Model
{
    protected $table = 'ti_topic_clusters';

    protected $fillable = [
        'ti_job_id',
        'cluster_id',
        'cluster_name',
        'cluster_description',
        'queries',
        'query_count',
        'intent_type',
        'avg_search_volume',
        'avg_keyword_difficulty',
        'content_type',
        'recommended_word_count',
        'related_entities',
        'metadata',
    ];

    protected $casts = [
        'queries' => 'array',
        'query_count' => 'integer',
        'avg_search_volume' => 'integer',
        'avg_keyword_difficulty' => 'decimal:2',
        'recommended_word_count' => 'integer',
        'related_entities' => 'array',
        'metadata' => 'array',
    ];

    public function tiJob(): BelongsTo
    {
        return $this->belongsTo(TIJob::class, 'ti_job_id');
    }

    public function pageBriefs(): HasMany
    {
        return $this->hasMany(TIPageBrief::class, 'ti_topic_cluster_id');
    }

    /**
     * Check if this is a pillar content cluster
     */
    public function isPillar(): bool
    {
        return $this->content_type === 'pillar';
    }

    /**
     * Get the primary query (first one)
     */
    public function getPrimaryQuery(): ?string
    {
        return $this->queries[0] ?? null;
    }

    /**
     * Get total search volume estimate
     */
    public function getTotalSearchVolume(): int
    {
        return $this->avg_search_volume * $this->query_count;
    }

    /**
     * Scope to filter by content type
     */
    public function scopeContentType($query, string $type)
    {
        return $query->where('content_type', $type);
    }

    /**
     * Scope to filter by intent type
     */
    public function scopeIntentType($query, string $type)
    {
        return $query->where('intent_type', $type);
    }

    /**
     * Scope to get pillar content
     */
    public function scopePillar($query)
    {
        return $query->where('content_type', 'pillar');
    }

    /**
     * Scope to order by search volume
     */
    public function scopeHighestVolume($query)
    {
        return $query->orderByDesc('avg_search_volume');
    }
}
