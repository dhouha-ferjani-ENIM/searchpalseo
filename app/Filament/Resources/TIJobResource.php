<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TIJobResource\Pages;
use App\Filament\Resources\TIJobResource\RelationManagers;
use App\Models\TIJob;
use App\Models\Website;
use App\Services\TopicalIntelligence\JobOrchestrator;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Support\Enums\FontWeight;

class TIJobResource extends Resource
{
    protected static ?string $model = TIJob::class;

    protected static ?string $navigationIcon = 'heroicon-o-light-bulb';

    protected static ?string $navigationLabel = 'Topical Intelligence';

    protected static ?string $navigationGroup = 'SEO Tools';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'id';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Job Configuration')
                    ->schema([
                        Forms\Components\Select::make('mode')
                            ->required()
                            ->options([
                                'GREENFIELD' => 'Greenfield (Keyword Research)',
                                'BROWNFIELD' => 'Brownfield (Website Audit)',
                            ])
                            ->default('GREENFIELD')
                            ->live()
                            ->helperText('Greenfield: Research a new topic. Brownfield: Audit existing website.'),

                        Forms\Components\Select::make('website_id')
                            ->label('Website')
                            ->options(Website::pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->required(fn (Forms\Get $get) => $get('mode') === 'BROWNFIELD')
                            ->visible(fn (Forms\Get $get) => $get('mode') === 'BROWNFIELD')
                            ->helperText('Required for Brownfield mode'),

                        Forms\Components\TextInput::make('seed_text')
                            ->label('Seed Keyword')
                            ->required()
                            ->maxLength(255)
                            ->helperText('The main keyword or topic to analyze')
                            ->placeholder('e.g., "electric vehicle charging stations"'),

                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\Select::make('locale')
                                    ->required()
                                    ->options([
                                        'en-US' => 'English (US)',
                                        'en-GB' => 'English (UK)',
                                        'fr-FR' => 'French (France)',
                                        'de-DE' => 'German (Germany)',
                                        'es-ES' => 'Spanish (Spain)',
                                        'it-IT' => 'Italian (Italy)',
                                        'pt-BR' => 'Portuguese (Brazil)',
                                        'nl-NL' => 'Dutch (Netherlands)',
                                    ])
                                    ->default('en-US')
                                    ->searchable(),

                                Forms\Components\TextInput::make('geo')
                                    ->label('Geographic Location')
                                    ->maxLength(10)
                                    ->placeholder('e.g., US, FR, GB')
                                    ->helperText('2-letter country code'),
                            ]),
                    ]),

                Forms\Components\Section::make('Advanced Options')
                    ->schema([
                        Forms\Components\CheckboxList::make('options.sources')
                            ->label('Data Sources')
                            ->options([
                                'paa' => 'People Also Ask',
                                'related' => 'Related Searches',
                                'autocomplete' => 'Autocomplete',
                                'wiki' => 'Wikipedia',
                                'kg' => 'Knowledge Graph',
                            ])
                            ->default(['paa', 'related', 'autocomplete', 'wiki', 'kg'])
                            ->columns(3)
                            ->gridDirection('row'),

                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\Select::make('options.paaDepth')
                                    ->label('PAA Depth')
                                    ->options([
                                        1 => 'Level 1 (Fast)',
                                        2 => 'Level 2 (Recommended)',
                                        3 => 'Level 3 (Deep)',
                                    ])
                                    ->default(2)
                                    ->helperText('How many levels deep to explore PAA questions'),

                                Forms\Components\Select::make('options.cluster.minClusterSize')
                                    ->label('Min Cluster Size')
                                    ->options([
                                        3 => '3 queries',
                                        5 => '5 queries',
                                        6 => '6 queries (Default)',
                                        8 => '8 queries',
                                        10 => '10 queries',
                                    ])
                                    ->default(6)
                                    ->helperText('Minimum queries per topic cluster'),
                            ]),
                    ])
                    ->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->limit(8),

                Tables\Columns\BadgeColumn::make('mode')
                    ->colors([
                        'info' => 'GREENFIELD',
                        'success' => 'BROWNFIELD',
                    ]),

                Tables\Columns\TextColumn::make('seed_text')
                    ->label('Keyword')
                    ->searchable()
                    ->limit(30)
                    ->tooltip(fn (TIJob $record) => $record->seed_text),

                Tables\Columns\TextColumn::make('website.name')
                    ->label('Website')
                    ->searchable()
                    ->toggleable()
                    ->limit(20),

                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'secondary' => 'QUEUED',
                        'warning' => 'RUNNING',
                        'success' => 'COMPLETE',
                        'danger' => 'FAILED',
                    ])
                    ->icons([
                        'heroicon-o-clock' => 'QUEUED',
                        'heroicon-o-arrow-path' => 'RUNNING',
                        'heroicon-o-check-circle' => 'COMPLETE',
                        'heroicon-o-x-circle' => 'FAILED',
                    ]),

                Tables\Columns\TextColumn::make('summary.clusters')
                    ->label('Clusters')
                    ->default('—')
                    ->alignCenter()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('summary.pagesNew')
                    ->label('New Pages')
                    ->default('—')
                    ->alignCenter()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('actual_cost')
                    ->label('Cost')
                    ->money('USD')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('duration_human')
                    ->label('Duration')
                    ->default('—')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('mode')
                    ->options([
                        'GREENFIELD' => 'Greenfield',
                        'BROWNFIELD' => 'Brownfield',
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'QUEUED' => 'Queued',
                        'RUNNING' => 'Running',
                        'COMPLETE' => 'Complete',
                        'FAILED' => 'Failed',
                    ]),

                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('retry')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(fn (TIJob $record) => $record->status === 'FAILED')
                    ->requiresConfirmation()
                    ->action(function (TIJob $record) {
                        $orchestrator = app(JobOrchestrator::class);
                        $newJob = $orchestrator->retryJob($record->id);

                        \Filament\Notifications\Notification::make()
                            ->title('Job Retried')
                            ->body("New job created: {$newJob->id}")
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('10s');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Job Overview')
                    ->schema([
                        Infolists\Components\Grid::make(3)
                            ->schema([
                                Infolists\Components\TextEntry::make('id')
                                    ->label('Job ID')
                                    ->copyable(),

                                Infolists\Components\TextEntry::make('mode')
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'GREENFIELD' => 'info',
                                        'BROWNFIELD' => 'success',
                                    }),

                                Infolists\Components\TextEntry::make('status')
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'QUEUED' => 'secondary',
                                        'RUNNING' => 'warning',
                                        'COMPLETE' => 'success',
                                        'FAILED' => 'danger',
                                    }),
                            ]),

                        Infolists\Components\Grid::make(2)
                            ->schema([
                                Infolists\Components\TextEntry::make('seed_text')
                                    ->label('Seed Keyword'),

                                Infolists\Components\TextEntry::make('locale')
                                    ->label('Locale'),
                            ]),

                        Infolists\Components\TextEntry::make('website.name')
                            ->label('Website')
                            ->visible(fn (TIJob $record) => $record->website_id !== null),
                    ]),

                Infolists\Components\Section::make('Results Summary')
                    ->schema([
                        Infolists\Components\Grid::make(4)
                            ->schema([
                                Infolists\Components\TextEntry::make('summary.clusters')
                                    ->label('Topic Clusters')
                                    ->default('—'),

                                Infolists\Components\TextEntry::make('summary.pagesNew')
                                    ->label('New Pages')
                                    ->default('—'),

                                Infolists\Components\TextEntry::make('summary.pagesRewrite')
                                    ->label('Pages to Rewrite')
                                    ->default('—'),

                                Infolists\Components\TextEntry::make('summary.cannibalizedQueries')
                                    ->label('Cannibalized Queries')
                                    ->default('—'),
                            ]),
                    ])
                    ->visible(fn (TIJob $record) => $record->status === 'COMPLETE'),

                Infolists\Components\Section::make('Cost & Performance')
                    ->schema([
                        Infolists\Components\Grid::make(4)
                            ->schema([
                                Infolists\Components\TextEntry::make('estimated_cost')
                                    ->label('Estimated Cost')
                                    ->money('USD'),

                                Infolists\Components\TextEntry::make('actual_cost')
                                    ->label('Actual Cost')
                                    ->money('USD'),

                                Infolists\Components\TextEntry::make('dataforseo_credits_used')
                                    ->label('DataForSEO Credits'),

                                Infolists\Components\TextEntry::make('duration_human')
                                    ->label('Duration')
                                    ->default('—'),
                            ]),
                    ]),

                Infolists\Components\Section::make('Topic Clusters')
                    ->schema([
                        Infolists\Components\ViewEntry::make('clusters_data')
                            ->label('')
                            ->view('filament.infolists.topic-clusters-table')
                            ->columnSpanFull(),
                    ])
                    ->visible(fn (TIJob $record) => $record->status === 'COMPLETE' && $record->artifacts && isset($record->artifacts['clustersJsonUrl']))
                    ->collapsible()
                    ->collapsed(false),

                Infolists\Components\Section::make('Artifacts')
                    ->schema([
                        Infolists\Components\Actions::make([
                            Infolists\Components\Actions\Action::make('download_ia')
                                ->label('📊 Information Architecture (JSON)')
                                ->icon('heroicon-o-arrow-down-tray')
                                ->url(fn (TIJob $record) => route('ti.artifacts.download', [
                                    'jobId' => $record->id,
                                    'filename' => 'ia.json'
                                ]))
                                ->openUrlInNewTab()
                                ->visible(fn (TIJob $record) => isset($record->artifacts['iaJsonUrl']))
                                ->color('primary'),

                            Infolists\Components\Actions\Action::make('download_clusters')
                                ->label('🎯 Topic Clusters (JSON)')
                                ->icon('heroicon-o-arrow-down-tray')
                                ->url(fn (TIJob $record) => route('ti.artifacts.download', [
                                    'jobId' => $record->id,
                                    'filename' => 'clusters.json'
                                ]))
                                ->openUrlInNewTab()
                                ->visible(fn (TIJob $record) => isset($record->artifacts['clustersJsonUrl']))
                                ->color('success'),

                            Infolists\Components\Actions\Action::make('download_pagespecs')
                                ->label('📄 Page Specifications (JSONL)')
                                ->icon('heroicon-o-arrow-down-tray')
                                ->url(fn (TIJob $record) => route('ti.artifacts.download', [
                                    'jobId' => $record->id,
                                    'filename' => 'pagespecs.jsonl'
                                ]))
                                ->openUrlInNewTab()
                                ->visible(fn (TIJob $record) => isset($record->artifacts['pagespecsJsonlUrl']))
                                ->color('warning'),

                            Infolists\Components\Actions\Action::make('download_internallinks')
                                ->label('🔗 Internal Links (CSV)')
                                ->icon('heroicon-o-arrow-down-tray')
                                ->url(fn (TIJob $record) => route('ti.artifacts.download', [
                                    'jobId' => $record->id,
                                    'filename' => 'internallinks.csv'
                                ]))
                                ->openUrlInNewTab()
                                ->visible(fn (TIJob $record) => isset($record->artifacts['internallinksCsvUrl']))
                                ->color('info'),

                            Infolists\Components\Actions\Action::make('download_redirects')
                                ->label('↪️ Redirects (CSV)')
                                ->icon('heroicon-o-arrow-down-tray')
                                ->url(fn (TIJob $record) => route('ti.artifacts.download', [
                                    'jobId' => $record->id,
                                    'filename' => 'redirects.csv'
                                ]))
                                ->openUrlInNewTab()
                                ->visible(fn (TIJob $record) => isset($record->artifacts['redirectsCsvUrl']))
                                ->color('gray'),
                        ])->columnSpanFull(),

                        Infolists\Components\TextEntry::make('artifacts_info')
                            ->label('')
                            ->default('Click any button above to download the artifact file.')
                            ->color('gray')
                            ->columnSpanFull(),
                    ])
                    ->visible(fn (TIJob $record) => $record->status === 'COMPLETE' && $record->artifacts),

                Infolists\Components\Section::make('Error Details')
                    ->schema([
                        Infolists\Components\TextEntry::make('error')
                            ->label('Error Message')
                            ->color('danger'),
                    ])
                    ->visible(fn (TIJob $record) => $record->status === 'FAILED'),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ClustersRelationManager::class,
            RelationManagers\PageBriefsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTIJobs::route('/'),
            'create' => Pages\CreateTIJob::route('/create'),
            'view' => Pages\ViewTIJob::route('/{record}'),
        ];
    }
}
