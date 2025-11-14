<?php

namespace App\Filament\Widgets;

use App\Models\Keyword;
use App\Models\KeywordRanking;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class RankingsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        // Get total keywords tracked
        $totalKeywords = Keyword::count();

        // Get total clicks in last 30 days
        $totalClicks = KeywordRanking::where('checked_at', '>=', now()->subDays(30))
            ->sum('clicks');

        // Get total impressions in last 30 days
        $totalImpressions = KeywordRanking::where('checked_at', '>=', now()->subDays(30))
            ->sum('impressions');

        // Calculate average CTR in last 30 days
        $avgCTR = KeywordRanking::where('checked_at', '>=', now()->subDays(30))
            ->avg('ctr') ?? 0;

        // Get average position in last 30 days
        $avgPosition = KeywordRanking::where('checked_at', '>=', now()->subDays(30))
            ->avg('position') ?? 0;

        // Get top 10 rankings count
        $top10Count = Keyword::whereHas('rankings', function ($query) {
            $query->where('checked_at', '>=', now()->subDays(30))
                ->where('position', '<=', 10);
        })->count();

        return [
            Stat::make('Total Keywords', number_format($totalKeywords))
                ->description('Keywords being tracked')
                ->descriptionIcon('heroicon-o-key')
                ->color('primary'),

            Stat::make('Total Clicks (30d)', number_format($totalClicks))
                ->description('Clicks from search results')
                ->descriptionIcon('heroicon-o-cursor-arrow-ripple')
                ->color('success')
                ->chart($this->getClicksChart()),

            Stat::make('Impressions (30d)', number_format($totalImpressions))
                ->description('Times shown in search')
                ->descriptionIcon('heroicon-o-eye')
                ->color('info')
                ->chart($this->getImpressionsChart()),

            Stat::make('Average CTR (30d)', number_format($avgCTR * 100, 2) . '%')
                ->description('Click-through rate')
                ->descriptionIcon('heroicon-o-chart-bar')
                ->color('warning'),

            Stat::make('Average Position (30d)', $avgPosition > 0 ? number_format($avgPosition, 1) : 'N/A')
                ->description('Avg ranking position')
                ->descriptionIcon('heroicon-o-trophy')
                ->color($avgPosition <= 10 ? 'success' : 'danger'),

            Stat::make('Top 10 Rankings', number_format($top10Count))
                ->description('Keywords in top 10')
                ->descriptionIcon('heroicon-o-star')
                ->color('success'),
        ];
    }

    protected function getClicksChart(): array
    {
        // Get clicks for last 7 days
        $data = KeywordRanking::select(
            DB::raw('DATE(checked_at) as date'),
            DB::raw('SUM(clicks) as total_clicks')
        )
            ->where('checked_at', '>=', now()->subDays(7))
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('total_clicks')
            ->toArray();

        return $data ?: [0, 0, 0, 0, 0, 0, 0];
    }

    protected function getImpressionsChart(): array
    {
        // Get impressions for last 7 days
        $data = KeywordRanking::select(
            DB::raw('DATE(checked_at) as date'),
            DB::raw('SUM(impressions) as total_impressions')
        )
            ->where('checked_at', '>=', now()->subDays(7))
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('total_impressions')
            ->toArray();

        return $data ?: [0, 0, 0, 0, 0, 0, 0];
    }
}
