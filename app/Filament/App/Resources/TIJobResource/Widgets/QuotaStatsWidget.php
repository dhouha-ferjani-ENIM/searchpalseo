<?php

namespace App\Filament\App\Resources\TIJobResource\Widgets;

use App\Models\TenantMonthlyQuota;
use App\Services\TopicalIntelligence\JobOrchestrator;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class QuotaStatsWidget extends BaseWidget
{
    protected static ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $orchestrator = app(JobOrchestrator::class);
        $stats = $orchestrator->getStatistics();

        $quota = $stats['quota'];
        $usagePercent = number_format($quota['percentage'], 1);

        // Determine color based on usage
        $costColor = match(true) {
            $quota['percentage'] >= 100 => 'danger',
            $quota['percentage'] >= 80 => 'warning',
            default => 'success',
        };

        $jobsColor = match(true) {
            $quota['jobs_count'] >= $quota['jobs_limit'] => 'danger',
            $quota['jobs_count'] >= ($quota['jobs_limit'] * 0.8) => 'warning',
            default => 'success',
        };

        return [
            Stat::make('Monthly Budget', '$' . number_format($quota['spent'], 2) . ' / $' . number_format($quota['limit'], 2))
                ->description($usagePercent . '% used this month')
                ->descriptionIcon($quota['percentage'] >= 80 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-currency-dollar')
                ->color($costColor)
                ->chart($this->getSpendingChart($quota['spent'], $quota['limit']))
                ->extraAttributes([
                    'class' => 'cursor-pointer',
                ]),

            Stat::make('Jobs This Month', $quota['jobs_count'] . ' / ' . $quota['jobs_limit'])
                ->description($stats['jobs']['complete'] . ' completed, ' . $stats['jobs']['failed'] . ' failed')
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color($jobsColor),

            Stat::make('Running Jobs', $stats['jobs']['running'])
                ->description($stats['jobs']['queued'] . ' queued')
                ->descriptionIcon('heroicon-m-arrow-path')
                ->color('info'),
        ];
    }

    protected function getSpendingChart(float $spent, float $limit): array
    {
        // Create a simple chart showing spending progression
        // For now, just return an upward trend
        $percentage = min(100, ($spent / $limit) * 100);

        return [
            0,
            $percentage * 0.2,
            $percentage * 0.4,
            $percentage * 0.6,
            $percentage * 0.8,
            $percentage,
        ];
    }
}
