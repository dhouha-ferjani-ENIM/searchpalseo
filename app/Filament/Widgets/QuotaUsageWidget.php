<?php

namespace App\Filament\Widgets;

use App\Models\TenantMonthlyQuota;
use Filament\Widgets\Widget;

class QuotaUsageWidget extends Widget
{
    protected static string $view = 'filament.widgets.quota-usage';

    protected static ?int $sort = 3;

    protected function getViewData(): array
    {
        $currentMonth = now()->format('Y-m');
        $quota = TenantMonthlyQuota::where('tenant_id', tenant()->id)
            ->where('month', $currentMonth)
            ->first();

        if (!$quota) {
            $quota = TenantMonthlyQuota::create([
                'tenant_id' => tenant()->id,
                'month' => $currentMonth,
                'total_spent' => 0,
                'limit' => 100.00, // Default $100 limit
                'jobs_count' => 0,
                'jobs_limit' => 50, // Default 50 jobs
                'status' => 'active',
            ]);
        }

        $spendPercentage = $quota->limit > 0 ? ($quota->total_spent / $quota->limit) * 100 : 0;
        $jobsPercentage = $quota->jobs_limit > 0 ? ($quota->jobs_count / $quota->jobs_limit) * 100 : 0;
        $daysRemaining = now()->endOfMonth()->diffInDays(now());

        return [
            'quota' => $quota,
            'spendPercentage' => round($spendPercentage, 1),
            'jobsPercentage' => round($jobsPercentage, 1),
            'daysRemaining' => $daysRemaining,
            'spendColor' => $spendPercentage >= 90 ? 'red' : ($spendPercentage >= 70 ? 'yellow' : 'green'),
            'jobsColor' => $jobsPercentage >= 90 ? 'red' : ($jobsPercentage >= 70 ? 'yellow' : 'green'),
        ];
    }
}
