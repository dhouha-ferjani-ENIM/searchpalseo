<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\GeneratedContentResource\Pages;
use App\Models\GeneratedContent;
use App\Models\TIJob;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

class GeneratedContentResource extends Resource
{
    protected static ?string $model = GeneratedContent::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = 'Generated Content';

    protected static ?string $navigationGroup = 'Content';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Content Details')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('meta_title')
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('meta_description')
                            ->rows(3)
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('primary_keyword')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\Select::make('ti_job_id')
                            ->label('TI Job (Optional)')
                            ->relationship('tiJob', 'seed_text')
                            ->searchable()
                            ->nullable()
                            ->helperText('Select the TI job this content is related to'),

                        Forms\Components\Select::make('page_brief_id')
                            ->label('Page Brief (Optional)')
                            ->relationship('pageBrief', 'h1_suggestion')
                            ->searchable()
                            ->nullable()
                            ->helperText('Select the page brief this content was generated from'),

                        Forms\Components\Hidden::make('status')
                            ->default('PENDING'),

                        Forms\Components\TextInput::make('word_count')
                            ->numeric()
                            ->default(0)
                            ->helperText('Auto-calculated if left at 0'),

                        Forms\Components\TextInput::make('tokens_used')
                            ->numeric()
                            ->default(0)
                            ->helperText('For tracking API usage'),

                        Forms\Components\TextInput::make('generation_time')
                            ->numeric()
                            ->step(0.01)
                            ->default(0)
                            ->suffix('seconds')
                            ->helperText('Time taken to generate content'),
                    ]),

                Forms\Components\Section::make('Article Content')
                    ->schema([
                        Forms\Components\Textarea::make('content')
                            ->label('HTML Content')
                            ->rows(20)
                            ->columnSpanFull()
                            ->helperText('Paste raw HTML content here. It will be stored as-is without encoding.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable()
                    ->sortable()
                    ->limit(30)
                    ->tooltip(fn (GeneratedContent $record) => $record->slug),

                Tables\Columns\TextColumn::make('title')
                    ->label('Title')
                    ->searchable()
                    ->limit(40)
                    ->weight('medium')
                    ->tooltip(fn (GeneratedContent $record) => $record->title),

                Tables\Columns\TextColumn::make('primary_keyword')
                    ->label('Primary Keyword')
                    ->searchable()
                    ->limit(25)
                    ->toggleable(),

                Tables\Columns\TextColumn::make('tiJob.seed_text')
                    ->label('TI Job')
                    ->searchable()
                    ->limit(20)
                    ->tooltip(fn (GeneratedContent $record) => $record->tiJob?->seed_text)
                    ->toggleable(),

                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'secondary' => 'PENDING',
                        'warning' => 'GENERATING',
                        'success' => 'COMPLETE',
                        'danger' => 'FAILED',
                    ])
                    ->icons([
                        'heroicon-o-clock' => 'PENDING',
                        'heroicon-o-arrow-path' => 'GENERATING',
                        'heroicon-o-check-circle' => 'COMPLETE',
                        'heroicon-o-x-circle' => 'FAILED',
                    ]),

                Tables\Columns\TextColumn::make('word_count')
                    ->label('Words')
                    ->sortable()
                    ->alignCenter()
                    ->formatStateUsing(fn ($state) => number_format($state)),

                Tables\Columns\TextColumn::make('tokens_used')
                    ->label('Tokens')
                    ->sortable()
                    ->alignCenter()
                    ->formatStateUsing(fn ($state) => number_format($state))
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('generation_time')
                    ->label('Gen Time')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => $state ? "{$state}s" : '—')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Generated')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'PENDING' => 'Pending',
                        'GENERATING' => 'Generating',
                        'COMPLETE' => 'Complete',
                        'FAILED' => 'Failed',
                    ]),

                Tables\Filters\SelectFilter::make('ti_job_id')
                    ->label('TI Job')
                    ->options(fn () => TIJob::pluck('seed_text', 'id')->toArray())
                    ->searchable(),

                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('created_from')
                            ->label('Generated From'),
                        Forms\Components\DatePicker::make('created_until')
                            ->label('Generated Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),

                Tables\Actions\Action::make('preview')
                    ->label('Preview')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->modalHeading(fn (GeneratedContent $record) => $record->title)
                    ->modalContent(fn (GeneratedContent $record) => view('filament.modals.content-preview', [
                        'content' => $record,
                    ]))
                    ->modalWidth('7xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),

                Tables\Actions\Action::make('export_html')
                    ->label('HTML')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(function (GeneratedContent $record) {
                        $filename = $record->slug . '.html';
                        $html = static::buildHtmlDocument($record);

                        // Store temporarily and return download
                        $path = 'exports/' . $filename;
                        Storage::disk('local')->put($path, $html);

                        Notification::make()
                            ->title('HTML Export Ready')
                            ->body("File: {$filename}")
                            ->success()
                            ->send();

                        return response()->download(storage_path('app/' . $path), $filename)->deleteFileAfterSend();
                    }),

                Tables\Actions\Action::make('export_markdown')
                    ->label('Markdown')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('warning')
                    ->action(function (GeneratedContent $record) {
                        $filename = $record->slug . '.md';
                        $markdown = static::convertToMarkdown($record);

                        // Store temporarily and return download
                        $path = 'exports/' . $filename;
                        Storage::disk('local')->put($path, $markdown);

                        Notification::make()
                            ->title('Markdown Export Ready')
                            ->body("File: {$filename}")
                            ->success()
                            ->send();

                        return response()->download(storage_path('app/' . $path), $filename)->deleteFileAfterSend();
                    }),

                Tables\Actions\Action::make('publish_wordpress')
                    ->label('Publish to WP')
                    ->icon('heroicon-o-globe-alt')
                    ->color('primary')
                    ->form([
                        Forms\Components\Select::make('website_id')
                            ->label('Select Website')
                            ->options(fn () => \App\Models\Website::where('wp_rest_url', '!=', null)
                                ->pluck('name', 'id')
                                ->toArray())
                            ->required()
                            ->searchable()
                            ->helperText('Only websites with WordPress configured are shown'),

                        Forms\Components\Select::make('status')
                            ->label('Publish Status')
                            ->options([
                                'draft' => 'Draft',
                                'publish' => 'Publish',
                                'pending' => 'Pending Review',
                                'private' => 'Private',
                            ])
                            ->default('draft')
                            ->required(),

                        Forms\Components\Textarea::make('categories')
                            ->label('Categories (comma-separated IDs)')
                            ->helperText('Example: 1,2,5'),

                        Forms\Components\Textarea::make('tags')
                            ->label('Tags (comma-separated IDs)')
                            ->helperText('Example: 10,15,20'),
                    ])
                    ->action(function (GeneratedContent $record, array $data) {
                        $website = \App\Models\Website::findOrFail($data['website_id']);
                        $publisher = new \App\Services\WordPressPublisher();

                        // Parse categories and tags
                        $options = [
                            'status' => $data['status'],
                        ];

                        if (!empty($data['categories'])) {
                            $options['categories'] = array_map('intval', explode(',', $data['categories']));
                        }

                        if (!empty($data['tags'])) {
                            $options['tags'] = array_map('intval', explode(',', $data['tags']));
                        }

                        try {
                            $wpPost = $publisher->publish($record, $website, $options);

                            Notification::make()
                                ->title('Published to WordPress')
                                ->body("Post ID: {$wpPost['id']}")
                                ->success()
                                ->actions([
                                    \Filament\Notifications\Actions\Action::make('view')
                                        ->label('View Post')
                                        ->url($wpPost['link'] ?? '#', shouldOpenInNewTab: true),
                                ])
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Publishing Failed')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),

                    Tables\Actions\BulkAction::make('export_bulk')
                        ->label('Export Selected')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(function ($records) {
                            $zip = new \ZipArchive();
                            $filename = 'generated-content-' . date('Y-m-d-His') . '.zip';
                            $zipPath = storage_path('app/exports/' . $filename);

                            // Create exports directory if needed
                            if (!file_exists(dirname($zipPath))) {
                                mkdir(dirname($zipPath), 0755, true);
                            }

                            if ($zip->open($zipPath, \ZipArchive::CREATE) === TRUE) {
                                foreach ($records as $record) {
                                    $html = static::buildHtmlDocument($record);
                                    $zip->addFromString($record->slug . '.html', $html);
                                }
                                $zip->close();

                                Notification::make()
                                    ->title('Bulk Export Complete')
                                    ->body("Exported " . $records->count() . " articles")
                                    ->success()
                                    ->send();

                                return response()->download($zipPath, $filename)->deleteFileAfterSend();
                            }
                        }),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Content Overview')
                    ->schema([
                        Infolists\Components\Grid::make(3)
                            ->schema([
                                Infolists\Components\TextEntry::make('slug')
                                    ->label('Slug')
                                    ->copyable(),

                                Infolists\Components\TextEntry::make('status')
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'PENDING' => 'secondary',
                                        'GENERATING' => 'warning',
                                        'COMPLETE' => 'success',
                                        'FAILED' => 'danger',
                                    }),

                                Infolists\Components\TextEntry::make('primary_keyword')
                                    ->label('Primary Keyword'),
                            ]),

                        Infolists\Components\TextEntry::make('title')
                            ->label('Title')
                            ->columnSpanFull(),

                        Infolists\Components\TextEntry::make('meta_title')
                            ->label('Meta Title')
                            ->columnSpanFull(),

                        Infolists\Components\TextEntry::make('meta_description')
                            ->label('Meta Description')
                            ->columnSpanFull(),
                    ]),

                Infolists\Components\Section::make('Performance Metrics')
                    ->schema([
                        Infolists\Components\Grid::make(4)
                            ->schema([
                                Infolists\Components\TextEntry::make('word_count')
                                    ->label('Word Count')
                                    ->formatStateUsing(fn ($state) => number_format($state)),

                                Infolists\Components\TextEntry::make('tokens_used')
                                    ->label('Tokens Used')
                                    ->formatStateUsing(fn ($state) => number_format($state)),

                                Infolists\Components\TextEntry::make('generation_time')
                                    ->label('Generation Time')
                                    ->formatStateUsing(fn ($state) => $state ? "{$state}s" : '—'),

                                Infolists\Components\TextEntry::make('cost_estimate')
                                    ->label('Est. Cost')
                                    ->formatStateUsing(fn (GeneratedContent $record) =>
                                        '$' . number_format(($record->tokens_used / 1000) * 0.015, 4)
                                    ),
                            ]),
                    ]),

                Infolists\Components\Section::make('Related Job')
                    ->schema([
                        Infolists\Components\TextEntry::make('tiJob.seed_text')
                            ->label('TI Job Keyword'),

                        Infolists\Components\TextEntry::make('tiJob.status')
                            ->label('Job Status')
                            ->badge(),

                        Infolists\Components\TextEntry::make('pageBrief.h1_suggestion')
                            ->label('Original H1 Suggestion')
                            ->visible(fn (GeneratedContent $record) => $record->pageBrief !== null),
                    ]),

                Infolists\Components\Section::make('Article Content')
                    ->description('Preview of the generated HTML content')
                    ->schema([
                        Infolists\Components\ViewEntry::make('content')
                            ->label('')
                            ->view('filament.infolists.html-content-view')
                            ->columnSpanFull(),
                    ])
                    ->collapsible()
                    ->collapsed(false),

                Infolists\Components\Section::make('Error Details')
                    ->schema([
                        Infolists\Components\TextEntry::make('error_message')
                            ->label('Error Message')
                            ->color('danger')
                            ->columnSpanFull(),
                    ])
                    ->visible(fn (GeneratedContent $record) => $record->status === 'FAILED'),
            ]);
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
        // Use league/html-to-markdown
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

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGeneratedContents::route('/'),
            'create' => Pages\CreateGeneratedContent::route('/create'),
            'view' => Pages\ViewGeneratedContent::route('/{record}'),
            'edit' => Pages\EditGeneratedContent::route('/{record}/edit'),
        ];
    }
}
