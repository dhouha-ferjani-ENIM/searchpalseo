<?php

namespace App\Filament\App\Resources\TIJobResource\Pages;

use App\Filament\App\Resources\TIJobResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTIJob extends EditRecord
{
    protected static string $resource = TIJobResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
