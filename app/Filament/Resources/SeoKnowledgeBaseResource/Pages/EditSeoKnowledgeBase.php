<?php

namespace App\Filament\Resources\SeoKnowledgeBaseResource\Pages;

use App\Filament\Resources\SeoKnowledgeBaseResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSeoKnowledgeBase extends EditRecord
{
    protected static string $resource = SeoKnowledgeBaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
