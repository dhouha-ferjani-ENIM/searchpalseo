<?php

namespace App\Filament\App\Resources\TIJobResource\Pages;

use App\Filament\App\Resources\TIJobResource;
use App\Services\TopicalIntelligence\JobOrchestrator;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;

class CreateTIJob extends CreateRecord
{
    protected static string $resource = TIJobResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Add the current user ID
        $data['user_id'] = auth()->id();

        return $data;
    }

    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        try {
            $orchestrator = app(JobOrchestrator::class);

            // Extract configuration
            $mode = $data['mode'];
            $websiteId = $data['website_id'] ?? null;
            $userId = $data['user_id'];

            $config = [
                'seed' => [
                    'text' => $data['seed_text'],
                    'locale' => $data['locale'] ?? 'en-US',
                    'geo' => $data['geo'] ?? null,
                ],
                'options' => $data['options'] ?? [],
            ];

            // Create job via orchestrator
            $job = $orchestrator->createJob($mode, $config, $websiteId, $userId);

            Notification::make()
                ->title('Job Created Successfully')
                ->body("Job {$job->id} has been queued and will start processing shortly.")
                ->success()
                ->send();

            return $job;
        } catch (\Exception $e) {
            Notification::make()
                ->title('Job Creation Failed')
                ->body($e->getMessage())
                ->danger()
                ->send();

            throw $e;
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
