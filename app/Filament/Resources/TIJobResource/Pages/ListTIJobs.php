<?php

namespace App\Filament\Resources\TIJobResource\Pages;

use App\Filament\Resources\TIJobResource;
use App\Models\TenantMonthlyQuota;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTIJobs extends ListRecords
{
    protected static string $resource = TIJobResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('New TI Job')
                ->icon('heroicon-o-plus-circle'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            TIJobResource\Widgets\QuotaStatsWidget::class,
        ];
    }
}
