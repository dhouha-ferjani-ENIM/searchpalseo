<?php

namespace App\Filament\Resources\TIJobResource\Pages;

use App\Filament\Resources\TIJobResource;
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
