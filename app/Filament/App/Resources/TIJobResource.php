<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\TIJobResource\Pages;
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

                Infolists\Components\Section::make('Clusters & Topics')
                    ->schema([
                        Infolists\Components\TextEntry::make('clusters_data')
                            ->label('Topic Clusters')
                            ->formatStateUsing(function ($state, $record) {
                                try {
                                    $artifacts = $record->artifacts;
                                    if (!$artifacts || !isset($artifacts['clustersJsonUrl'])) {
                                        return 'No cluster data available';
                                    }

                                    // Fetch clusters data from MinIO
                                    $minioUrl = str_replace('http://ti-minio:9000', 'http://localhost:9000', $artifacts['clustersJsonUrl']);
                                    $response = \Illuminate\Support\Facades\Http::timeout(10)->get($minioUrl);

                                    if (!$response->successful()) {
                                        return 'Unable to load cluster data';
                                    }

                                    $clusters = $response->json();

                                    if (empty($clusters)) {
                                        return 'No clusters generated';
                                    }

                                    // Format clusters as markdown table
                                    $output = "| Cluster | Size | Representative Query | Queries |\n";
                                    $output .= "|---------|------|----------------------|---------|\n";

                                    foreach ($clusters as $cluster) {
                                        $id = $cluster['cluster_id'] ?? '?';
                                        $size = $cluster['size'] ?? 0;
                                        $rep = $cluster['representative_query'] ?? 'N/A';
                                        $queries = isset($cluster['queries']) ? implode(', ', array_slice($cluster['queries'], 0, 5)) : '';
                                        if (count($cluster['queries'] ?? []) > 5) {
                                            $queries .= '...';
                                        }

                                        $output .= "| **Cluster {$id}** | {$size} | {$rep} | {$queries} |\n";
                                    }

                                    return $output;
                                } catch (\Exception $e) {
                                    return 'Error loading cluster data: ' . $e->getMessage();
                                }
                            })
                            ->markdown()
                            ->columnSpanFull(),
                    ])
                    ->collapsed()
                    ->visible(fn (TIJob $record) => $record->status === 'COMPLETE'),

                Infolists\Components\Section::make('Download Artifacts')
                    ->schema([
                        Infolists\Components\TextEntry::make('artifacts')
                            ->label('Available Files')
                            ->formatStateUsing(function ($state, $record) {
                                // Use record->artifacts directly since $state might be null
                                $artifacts = $record->artifacts;

                                if (!$artifacts) return 'No artifacts yet';

                                $files = [];

                                if (isset($artifacts['iaJsonUrl'])) {
                                    $url = route('ti.artifacts.download', ['jobId' => $record->id, 'filename' => 'ia.json']);
                                    $files[] = "📊 [Information Architecture (JSON)]($url)";
                                }
                                if (isset($artifacts['pagespecsJsonlUrl'])) {
                                    $url = route('ti.artifacts.download', ['jobId' => $record->id, 'filename' => 'pagespecs.jsonl']);
                                    $files[] = "📄 [Page Specifications (JSONL)]($url)";
                                }
                                if (isset($artifacts['clustersJsonUrl'])) {
                                    $url = route('ti.artifacts.download', ['jobId' => $record->id, 'filename' => 'clusters.json']);
                                    $files[] = "🔍 [Clusters (JSON)]($url)";
                                }
                                if (isset($artifacts['internallinksCsvUrl'])) {
                                    $url = route('ti.artifacts.download', ['jobId' => $record->id, 'filename' => 'internallinks.csv']);
                                    $files[] = "🔗 [Internal Links (CSV)]($url)";
                                }
                                if (isset($artifacts['redirectsCsvUrl'])) {
                                    $url = route('ti.artifacts.download', ['jobId' => $record->id, 'filename' => 'redirects.csv']);
                                    $files[] = "↪️ [Redirects (CSV)]($url)";
                                }

                                if (empty($files)) {
                                    return 'No downloadable artifacts available';
                                }

                                return implode("\n\n", $files);
                            })
                            ->markdown(),
                    ])
                    ->collapsed()
                    ->visible(fn (TIJob $record) => $record->status === 'COMPLETE'),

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
            //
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
