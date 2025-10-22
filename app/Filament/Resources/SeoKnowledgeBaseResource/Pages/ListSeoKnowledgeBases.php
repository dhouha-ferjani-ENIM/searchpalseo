<?php

namespace App\Filament\Resources\SeoKnowledgeBaseResource\Pages;

use App\Filament\Resources\SeoKnowledgeBaseResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSeoKnowledgeBases extends ListRecords
{
    protected static string $resource = SeoKnowledgeBaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
