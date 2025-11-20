<?php

namespace App\Filament\App\Resources\GeneratedContentResource\Pages;

use App\Filament\App\Resources\GeneratedContentResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditGeneratedContent extends EditRecord
{
    protected static string $resource = GeneratedContentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
