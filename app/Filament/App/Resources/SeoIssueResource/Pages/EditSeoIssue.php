<?php

namespace App\Filament\App\Resources\SeoIssueResource\Pages;

use App\Filament\App\Resources\SeoIssueResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSeoIssue extends EditRecord
{
    protected static string $resource = SeoIssueResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
