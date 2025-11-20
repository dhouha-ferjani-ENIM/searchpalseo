<?php

namespace App\Filament\App\Resources\GeneratedContentResource\Pages;

use App\Filament\App\Resources\GeneratedContentResource;
use App\Models\GeneratedContent;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

class ViewGeneratedContent extends ViewRecord
{
    protected static string $resource = GeneratedContentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),

            Actions\Action::make('preview')
                ->label('Preview HTML')
                ->icon('heroicon-o-eye')
                ->color('info')
                ->modalHeading(fn () => $this->record->title)
                ->modalContent(fn () => view('filament.modals.content-preview', [
                    'content' => $this->record,
                ]))
                ->modalWidth('7xl')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close'),

            Actions\Action::make('export_html')
                ->label('Export HTML')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function () {
                    $filename = $this->record->slug . '.html';
                    $html = static::buildHtmlDocument($this->record);

                    $path = 'exports/' . $filename;
                    Storage::disk('local')->put($path, $html);

                    Notification::make()
                        ->title('HTML Export Ready')
                        ->body("File: {$filename}")
                        ->success()
                        ->send();

                    return response()->download(Storage::disk('local')->path($path), $filename)->deleteFileAfterSend();
                }),

            Actions\Action::make('export_markdown')
                ->label('Export Markdown')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('warning')
                ->action(function () {
                    $filename = $this->record->slug . '.md';
                    $markdown = static::convertToMarkdown($this->record);

                    $path = 'exports/' . $filename;
                    Storage::disk('local')->put($path, $markdown);

                    Notification::make()
                        ->title('Markdown Export Ready')
                        ->body("File: {$filename}")
                        ->success()
                        ->send();

                    return response()->download(Storage::disk('local')->path($path), $filename)->deleteFileAfterSend();
                }),
        ];
    }

    protected static function buildHtmlDocument(GeneratedContent $record): string
    {
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$record->meta_title}</title>
    <meta name="description" content="{$record->meta_description}">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            line-height: 1.6;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            color: #333;
        }
        h1 { color: #1a202c; font-size: 2.5rem; margin-bottom: 1rem; }
        h2 { color: #2d3748; font-size: 2rem; margin-top: 2rem; }
        h3 { color: #4a5568; font-size: 1.5rem; margin-top: 1.5rem; }
        p { margin-bottom: 1rem; }
        ul, ol { margin-bottom: 1rem; padding-left: 2rem; }
        code { background: #f7fafc; padding: 0.2rem 0.4rem; border-radius: 3px; }
        pre { background: #f7fafc; padding: 1rem; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    {$record->content}
</body>
</html>
HTML;
    }

    protected static function convertToMarkdown(GeneratedContent $record): string
    {
        $converter = new \League\HTMLToMarkdown\HtmlConverter();
        $markdown = $converter->convert($record->content);

        return <<<MD
---
title: {$record->title}
slug: {$record->slug}
meta_title: {$record->meta_title}
meta_description: {$record->meta_description}
primary_keyword: {$record->primary_keyword}
word_count: {$record->word_count}
---

{$markdown}
MD;
    }
}
