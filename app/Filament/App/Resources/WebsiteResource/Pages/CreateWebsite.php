<?php

namespace App\Filament\App\Resources\WebsiteResource\Pages;

use App\Filament\App\Resources\WebsiteResource;
use App\Jobs\AuditWebsiteJob;
use App\Services\Platform\PlatformConnectionValidator;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateWebsite extends CreateRecord
{
    protected static string $resource = WebsiteResource::class;

    /**
     * Mutate form data before creating the record
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Auto-generate slug if not set
        if (empty($data['slug']) && !empty($data['name'])) {
            $data['slug'] = \Illuminate\Support\Str::slug($data['name']);
        }

        return $data;
    }

    /**
     * After creating the website, validate connection and trigger audit
     */
    protected function afterCreate(): void
    {
        $website = $this->record;

        // Validate platform connection
        $validator = new PlatformConnectionValidator();
        $result = $validator->validate($website);

        if ($result['success']) {
            $website->update([
                'connection_verified' => true,
                'last_connection_check' => now(),
                'connection_error' => null,
            ]);

            if (!($result['skipped'] ?? false)) {
                Notification::make()
                    ->success()
                    ->title('Connection Verified')
                    ->body($result['message'])
                    ->send();
            }

            // Trigger website audit
            AuditWebsiteJob::dispatch($website);

            Notification::make()
                ->info()
                ->title('Audit Started')
                ->body('Your website audit has been queued and will start shortly.')
                ->send();
        } else {
            $website->update([
                'connection_verified' => false,
                'last_connection_check' => now(),
                'connection_error' => $result['message'],
            ]);

            Notification::make()
                ->warning()
                ->title('Connection Failed')
                ->body($result['message'])
                ->persistent()
                ->send();
        }
    }
}
