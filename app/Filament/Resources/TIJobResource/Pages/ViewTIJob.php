<?php

namespace App\Filament\Resources\TIJobResource\Pages;

use App\Filament\Resources\TIJobResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewTIJob extends ViewRecord
{
    protected static string $resource = TIJobResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('refresh')
                ->icon('heroicon-o-arrow-path')
                ->action(fn () => $this->refreshFormData(['status', 'summary', 'artifacts', 'actual_cost'])),

            Actions\Action::make('download_ia')
                ->label('Download IA')
                ->icon('heroicon-o-arrow-down-tray')
                ->visible(fn () => !empty($this->record->artifacts['iaJsonUrl'] ?? null))
                ->url(fn () => $this->record->artifacts['iaJsonUrl'] ?? '#')
                ->openUrlInNewTab()
                ->color('success'),

            Actions\Action::make('download_pagespecs')
                ->label('Download Page Specs')
                ->icon('heroicon-o-arrow-down-tray')
                ->visible(fn () => !empty($this->record->artifacts['pagespecsJsonlUrl'] ?? null))
                ->url(fn () => $this->record->artifacts['pagespecsJsonlUrl'] ?? '#')
                ->openUrlInNewTab()
                ->color('success'),
        ];
    }
}
