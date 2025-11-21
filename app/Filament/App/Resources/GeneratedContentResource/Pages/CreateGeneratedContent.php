<?php

namespace App\Filament\App\Resources\GeneratedContentResource\Pages;

use App\Filament\App\Resources\GeneratedContentResource;
use App\Jobs\ContentProcessingJob;
use App\Models\GeneratedContent;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateGeneratedContent extends CreateRecord
{
    protected static string $resource = GeneratedContentResource::class;

    /**
     * Hook called after the record is created
     * Automatically dispatches the processing job based on mode
     */
    protected function afterCreate(): void
    {
        /** @var GeneratedContent $record */
        $record = $this->record;

        // Generate a unique TI job ID if not provided
        if (empty($record->ti_job_id)) {
            $record->ti_job_id = 'manual-' . $record->mode . '-' . time() . '-' . uniqid();
            $record->save();
        }

        // Dispatch appropriate job based on mode
        if ($record->mode === 'optimize') {
            // BROWNFIELD: Optimize existing content
            dispatch(ContentProcessingJob::forOptimization(
                $record->ti_job_id,
                $record->source_value,
                $record->primary_keyword
            ));

            Notification::make()
                ->title('Content Optimization Started')
                ->body("Analyzing '{$record->primary_keyword}' at {$record->source_value}")
                ->success()
                ->send();

        } elseif ($record->mode === 'generate' && $record->page_brief_id) {
            // GREENFIELD: Generate new content from page brief
            dispatch(ContentProcessingJob::forGeneration(
                $record->ti_job_id,
                $record->page_brief_id
            ));

            Notification::make()
                ->title('Content Generation Started')
                ->body("Generating content for '{$record->primary_keyword}'")
                ->success()
                ->send();

        } else {
            // Invalid configuration
            Notification::make()
                ->title('Cannot Process Record')
                ->body('Missing required fields: ' . ($record->mode === 'generate' ? 'Page Brief ID' : 'Target URL'))
                ->warning()
                ->send();
        }
    }
}
