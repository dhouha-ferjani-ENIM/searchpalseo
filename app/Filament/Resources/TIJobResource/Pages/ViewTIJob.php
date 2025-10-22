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
        ];
    }
}
