<?php

namespace App\Filament\App\Resources\GeneratedContentResource\Pages;

use App\Filament\App\Resources\GeneratedContentResource;
use App\Models\GeneratedContent;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;

class ListGeneratedContents extends ListRecords
{
    protected static string $resource = GeneratedContentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All Content')
                ->badge(GeneratedContent::count())
                ->badgeColor('primary'),

            'generated' => Tab::make('Generated')
                ->icon('heroicon-o-sparkles')
                ->modifyQueryUsing(fn ($query) => $query->where('mode', 'generate'))
                ->badge(GeneratedContent::where('mode', 'generate')->count())
                ->badgeColor('primary'),

            'optimized' => Tab::make('Optimized')
                ->icon('heroicon-o-arrow-trending-up')
                ->modifyQueryUsing(fn ($query) => $query->where('mode', 'optimize'))
                ->badge(GeneratedContent::where('mode', 'optimize')->count())
                ->badgeColor('warning'),

            'complete' => Tab::make('Complete')
                ->icon('heroicon-o-check-circle')
                ->modifyQueryUsing(fn ($query) => $query->where('status', 'COMPLETE'))
                ->badge(GeneratedContent::where('status', 'COMPLETE')->count())
                ->badgeColor('success'),

            'failed' => Tab::make('Failed')
                ->icon('heroicon-o-x-circle')
                ->modifyQueryUsing(fn ($query) => $query->where('status', 'FAILED'))
                ->badge(GeneratedContent::where('status', 'FAILED')->count())
                ->badgeColor('danger'),
        ];
    }
}
