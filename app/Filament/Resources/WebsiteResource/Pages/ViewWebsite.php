<?php

namespace App\Filament\Resources\WebsiteResource\Pages;

use App\Filament\Resources\WebsiteResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewWebsite extends ViewRecord
{
    protected static string $resource = WebsiteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\Action::make('audit')
                ->label('Run Audit')
                ->icon('heroicon-o-magnifying-glass')
                ->action(function () {
                    \App\Jobs\AuditWebsiteJob::dispatch($this->record);

                    \Filament\Notifications\Notification::make()
                        ->title('Audit Started')
                        ->body('SEO audit is running in the background.')
                        ->success()
                        ->send();
                })
                ->requiresConfirmation()
                ->confirmationTitle('Run SEO Audit?')
                ->confirmationDescription('This will analyze all pages and generate SEO recommendations.')
                ->color('primary'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Resources\WebsiteResource\Widgets\SeoScoreWidget::class,
        ];
    }
}
