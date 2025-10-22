<?php

namespace App\Filament\App\Resources\TIJobResource\Pages;

use App\Filament\App\Resources\TIJobResource;
use App\Services\TopicalIntelligence\JobOrchestrator;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Filament\Notifications\Notification;

class ViewTIJob extends ViewRecord
{
    protected static string $resource = TIJobResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('refresh')
                ->icon('heroicon-o-arrow-path')
                ->action(fn () => $this->refreshFormData(['status', 'summary', 'artifacts', 'actual_cost'])),

            Actions\Action::make('retry')
                ->icon('heroicon-o-arrow-path-rounded-square')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Retry TI Job')
                ->modalDescription('This will resubmit the job with the same configuration. A new job will be created and queued.')
                ->modalSubmitActionLabel('Retry Job')
                ->visible(fn ($record) => in_array($record->status, ['FAILED', 'QUEUED']))
                ->action(function ($record) {
                    try {
                        $orchestrator = app(JobOrchestrator::class);
                        $newJob = $orchestrator->retryJob($record->id);

                        Notification::make()
                            ->title('Job Retried Successfully')
                            ->body("New job {$newJob->id} has been created and queued.")
                            ->success()
                            ->send();

                        // Redirect to new job
                        return redirect()->to(TIJobResource::getUrl('view', ['record' => $newJob->id]));
                    } catch (\Exception $e) {
                        Notification::make()
                            ->title('Retry Failed')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }
}
