<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TICostMetric extends Model
{
    protected $table = 'ti_cost_metrics';

    protected $fillable = [
        'ti_job_id',
        'user_id',
        'service_name',
        'sub_service',
        'operation',
        'units_consumed',
        'unit_type',
        'cost_per_unit',
        'total_cost',
        'request_params',
        'response_summary',
        'status',
        'error_message',
        'duration_ms',
        'executed_at',
    ];

    protected $casts = [
        'units_consumed' => 'integer',
        'cost_per_unit' => 'decimal:6',
        'total_cost' => 'decimal:4',
        'request_params' => 'array',
        'response_summary' => 'array',
        'duration_ms' => 'integer',
        'executed_at' => 'datetime',
    ];

    public function tiJob(): BelongsTo
    {
        return $this->belongsTo(TIJob::class, 'ti_job_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if metric is successful
     */
    public function isSuccessful(): bool
    {
        return $this->status === 'success';
    }

    /**
     * Check if metric failed
     */
    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    /**
     * Get duration in seconds
     */
    public function getDurationSeconds(): float
    {
        return $this->duration_ms / 1000;
    }

    /**
     * Create a cost metric record
     */
    public static function logCost(
        string $tiJobId,
        ?int $userId,
        string $serviceName,
        string $subService,
        int $unitsConsumed,
        float $costPerUnit,
        array $requestParams = [],
        string $status = 'success',
        ?int $durationMs = null
    ): self {
        return static::create([
            'ti_job_id' => $tiJobId,
            'user_id' => $userId,
            'service_name' => $serviceName,
            'sub_service' => $subService,
            'units_consumed' => $unitsConsumed,
            'unit_type' => static::getUnitType($serviceName),
            'cost_per_unit' => $costPerUnit,
            'total_cost' => $unitsConsumed * $costPerUnit,
            'request_params' => $requestParams,
            'status' => $status,
            'duration_ms' => $durationMs,
            'executed_at' => now(),
        ]);
    }

    /**
     * Get unit type based on service name
     */
    protected static function getUnitType(string $serviceName): string
    {
        return match ($serviceName) {
            'dataforseo' => 'calls',
            'openai' => 'tokens',
            'storage' => 'mb',
            'compute' => 'minutes',
            default => 'units',
        };
    }

    /**
     * Scope to filter by service
     */
    public function scopeService($query, string $service)
    {
        return $query->where('service_name', $service);
    }

    /**
     * Scope to filter by status
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to get successful metrics
     */
    public function scopeSuccessful($query)
    {
        return $query->where('status', 'success');
    }

    /**
     * Scope to get failed metrics
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    /**
     * Scope to get costs for a date range
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('executed_at', [$startDate, $endDate]);
    }

    /**
     * Get total cost for a job
     */
    public static function getTotalCostForJob(string $jobId): float
    {
        return static::where('ti_job_id', $jobId)
            ->where('status', 'success')
            ->sum('total_cost');
    }

    /**
     * Get breakdown by service for a job
     */
    public static function getServiceBreakdown(string $jobId): array
    {
        return static::where('ti_job_id', $jobId)
            ->where('status', 'success')
            ->selectRaw('service_name, SUM(total_cost) as total, SUM(units_consumed) as units')
            ->groupBy('service_name')
            ->get()
            ->mapWithKeys(fn($item) => [$item->service_name => [
                'cost' => (float) $item->total,
                'units' => $item->units,
            ]])
            ->toArray();
    }
}
