<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Models\Tenant;

class TenantMonthlyQuota extends Model
{
    protected $fillable = [
        'tenant_id',
        'month',
        'total_spent',
        'limit',
        'jobs_count',
        'jobs_limit',
        'status',
        'breakdown',
        'warning_sent_at',
        'exceeded_at',
    ];

    protected $casts = [
        'total_spent' => 'decimal:4',
        'limit' => 'decimal:4',
        'jobs_count' => 'integer',
        'jobs_limit' => 'integer',
        'breakdown' => 'array',
        'warning_sent_at' => 'datetime',
        'exceeded_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Check if tenant has exceeded their monthly limit
     */
    public function hasExceeded(): bool
    {
        return $this->total_spent >= $this->limit;
    }

    /**
     * Check if tenant is approaching their limit (80% threshold)
     */
    public function isNearLimit(): bool
    {
        return $this->total_spent >= ($this->limit * 0.8);
    }

    /**
     * Get remaining budget
     */
    public function getRemainingBudget(): float
    {
        return max(0, $this->limit - $this->total_spent);
    }

    /**
     * Get usage percentage
     */
    public function getUsagePercentage(): float
    {
        if ($this->limit == 0) {
            return 0;
        }
        return min(100, ($this->total_spent / $this->limit) * 100);
    }

    /**
     * Increment the spent amount and job count
     */
    public function incrementUsage(float $cost, string $service): void
    {
        $this->increment('total_spent', $cost);
        $this->increment('jobs_count');

        // Update breakdown
        $breakdown = $this->breakdown ?? [];
        $breakdown[$service] = ($breakdown[$service] ?? 0) + $cost;
        $this->breakdown = $breakdown;
        $this->save();

        // Update status
        if ($this->hasExceeded() && $this->status !== 'exceeded') {
            $this->status = 'exceeded';
            $this->exceeded_at = now();
            $this->save();
        } elseif ($this->isNearLimit() && $this->status === 'active') {
            $this->status = 'warning';
            $this->save();
        }
    }

    /**
     * Get or create quota for current month
     */
    public static function getOrCreateForTenant(string $tenantId, ?string $month = null): self
    {
        $month = $month ?? now()->format('Y-m');

        return static::firstOrCreate(
            ['tenant_id' => $tenantId, 'month' => $month],
            [
                'limit' => 10.00,
                'jobs_limit' => 100,
                'status' => 'active',
            ]
        );
    }
}
