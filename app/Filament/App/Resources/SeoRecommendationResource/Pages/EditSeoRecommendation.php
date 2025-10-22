<?php

namespace App\Filament\App\Resources\SeoRecommendationResource\Pages;

use App\Filament\App\Resources\SeoRecommendationResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSeoRecommendation extends EditRecord
{
    protected static string $resource = SeoRecommendationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
