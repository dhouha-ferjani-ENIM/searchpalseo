<?php

namespace App\Filament\Widgets;

use App\Models\Website;
use App\Models\SeoIssue;
use App\Services\SeoScoreCalculator;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SeoScoreOverviewWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $calculator = app(SeoScoreCalculator::class);
        $websites = Website::all();

        if ($websites->count() === 0) {
            $avgScore = 0;
        } else {
            $totalScore = $websites->sum(function($website) use ($calculator) {
                return $calculator->calculateScore($website)['total'];
            });
            $avgScore = round($totalScore / $websites->count());
        }

        $websiteCount = $websites->count();
        $totalIssues = SeoIssue::where('status', 'open')->count();
        $criticalIssues = SeoIssue::where('status', 'open')
            ->where('severity', 'critical')
            ->count();

        return [
            Stat::make('Websites Monitored', $websiteCount)
                ->description('Active websites')
                ->descriptionIcon('heroicon-m-globe-alt')
                ->color('success'),

            Stat::make('Average SEO Score', $avgScore . '/100')
                ->description($this->getScoreDescription($avgScore))
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color($this->getScoreColor($avgScore))
                ->chart([65, 70, 68, 75, 72, 75, $avgScore]),

            Stat::make('Open Issues', $totalIssues)
                ->description($criticalIssues . ' critical')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($criticalIssues > 0 ? 'danger' : 'warning'),
        ];
    }

    protected function getScoreDescription(int $score): string
    {
        return match(true) {
            $score >= 90 => 'Excellent',
            $score >= 80 => 'Very Good',
            $score >= 70 => 'Good',
            $score >= 60 => 'Fair',
            default => 'Needs Work',
        };
    }

    protected function getScoreColor(int $score): string
    {
        return match(true) {
            $score >= 80 => 'success',
            $score >= 60 => 'warning',
            default => 'danger',
        };
    }
}
