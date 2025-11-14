<?php

namespace App\Filament\Resources\WebsiteResource\Widgets;

use App\Models\Website;
use App\Services\SeoScoreCalculator;
use Filament\Widgets\Widget;
use Illuminate\Contracts\View\View;

class SeoScoreWidget extends Widget
{
    protected static string $view = 'filament.resources.website-resource.widgets.seo-score';

    public Website $record;

    protected int | string | array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $calculator = app(SeoScoreCalculator::class);
        $scoreData = $calculator->calculateScore($this->record);

        return [
            'score' => $scoreData,
            'website' => $this->record,
        ];
    }
}
