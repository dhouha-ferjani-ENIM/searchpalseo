<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class TIJob extends Model
{
    use SoftDeletes, HasUuids;

    protected $table = 'ti_jobs';

    protected $fillable = [
        'website_id',
        'user_id',
        'mode',
        'seed_text',
        'locale',
        'geo',
        'domain',
        'options',
        'status',
        'error',
        'summary',
        'artifacts',
        'estimated_cost',
        'actual_cost',
        'tokens_used',
        'dataforseo_credits_used',
        'queued_at',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'options' => 'array',
        'summary' => 'array',
        'artifacts' => 'array',
        'estimated_cost' => 'decimal:4',
        'actual_cost' => 'decimal:4',
        'tokens_used' => 'integer',
        'dataforseo_credits_used' => 'integer',
        'queued_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function topicClusters(): HasMany
    {
        return $this->hasMany(TITopicCluster::class, 'ti_job_id');
    }

    /**
     * Alias for topicClusters() - used by Filament RelationManager
     */
    public function clusters(): HasMany
    {
        return $this->topicClusters();
    }

    public function pageBriefs(): HasMany
    {
        return $this->hasMany(TIPageBrief::class, 'ti_job_id');
    }

    public function costMetrics(): HasMany
    {
        return $this->hasMany(TICostMetric::class, 'ti_job_id');
    }

    /**
     * Check if job is complete
     */
    public function isComplete(): bool
    {
        return $this->status === 'COMPLETE';
    }

    /**
     * Check if job has failed
     */
    public function isFailed(): bool
    {
        return $this->status === 'FAILED';
    }

    /**
     * Check if job is running
     */
    public function isRunning(): bool
    {
        return $this->status === 'RUNNING';
    }

    /**
     * Mark job as started
     */
    public function markAsStarted(): void
    {
        $this->update([
            'status' => 'RUNNING',
            'started_at' => now(),
        ]);
    }

    /**
     * Mark job as complete
     */
    public function markAsComplete(array $summary, array $artifacts, float $actualCost): void
    {
        $this->update([
            'status' => 'COMPLETE',
            'summary' => $summary,
            'artifacts' => $artifacts,
            'actual_cost' => $actualCost,
            'completed_at' => now(),
        ]);
    }

    /**
     * Mark job as failed
     */
    public function markAsFailed(string $error): void
    {
        $this->update([
            'status' => 'FAILED',
            'error' => $error,
            'completed_at' => now(),
        ]);
    }

    /**
     * Get duration in seconds
     */
    public function getDurationAttribute(): ?int
    {
        if (!$this->started_at || !$this->completed_at) {
            return null;
        }

        // Ensure started_at is before completed_at
        if ($this->started_at->gt($this->completed_at)) {
            return null;
        }

        return $this->completed_at->diffInSeconds($this->started_at);
    }

    /**
     * Get human-readable duration
     */
    public function getDurationHumanAttribute(): ?string
    {
        $duration = $this->duration;

        if ($duration === null || $duration < 0) {
            return '—';
        }

        if ($duration < 60) {
            return "{$duration}s";
        }

        $minutes = floor($duration / 60);
        $seconds = $duration % 60;

        if ($minutes < 60) {
            return $seconds > 0 ? "{$minutes}m {$seconds}s" : "{$minutes}m";
        }

        $hours = floor($minutes / 60);
        $minutes = $minutes % 60;

        return $seconds > 0
            ? "{$hours}h {$minutes}m {$seconds}s"
            : ($minutes > 0 ? "{$hours}h {$minutes}m" : "{$hours}h");
    }

    /**
     * Get total cluster count from summary
     */
    public function getClustersCountAttribute(): int
    {
        return $this->summary['clusters'] ?? 0;
    }

    /**
     * Get new pages count from summary
     */
    public function getPagesNewCountAttribute(): int
    {
        return $this->summary['pagesNew'] ?? 0;
    }

    /**
     * Get rewrite pages count from summary
     */
    public function getPagesRewriteCountAttribute(): int
    {
        return $this->summary['pagesRewrite'] ?? 0;
    }

    /**
     * Scope to filter by status
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to get recent jobs
     */
    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }
}
