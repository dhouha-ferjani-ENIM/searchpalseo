<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Integration extends Model
{
    protected $fillable = [
        'website_id',
        'service',
        'credentials',
        'status',
        'site_url',
        'last_sync_at',
    ];

    protected $casts = [
        'credentials' => 'encrypted:array',
        'last_sync_at' => 'datetime',
    ];

    /**
     * Get the website that owns this integration
     */
    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    /**
     * Get the sync logs for this integration
     */
    public function syncLogs(): HasMany
    {
        return $this->hasMany(SyncLog::class);
    }

    /**
     * Check if the integration is active
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Check if access token is expired
     */
    public function isTokenExpired(): bool
    {
        if (!isset($this->credentials['expires_at'])) {
            return true;
        }

        return now()->isAfter($this->credentials['expires_at']);
    }

    /**
     * Mark integration as active
     */
    public function markAsActive(): void
    {
        $this->update(['status' => 'active']);
    }

    /**
     * Mark integration as error
     */
    public function markAsError(): void
    {
        $this->update(['status' => 'error']);
    }
}
