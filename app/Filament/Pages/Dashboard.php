<?php

namespace App\Filament\Pages;

use App\Filament\Widgets;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    public function getWidgets(): array
    {
        return [
            Widgets\SeoScoreOverviewWidget::class,
            Widgets\RecentTIJobsWidget::class,
            Widgets\QuotaUsageWidget::class,
        ];
    }
}
