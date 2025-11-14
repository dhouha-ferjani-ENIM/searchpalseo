<?php

namespace App\Filament\Resources;

use App\Filament\Resources\IntegrationResource\Pages;
use App\Filament\Resources\IntegrationResource\RelationManagers;
use App\Models\Integration;
use App\Services\Google\GoogleOAuthService;
use App\Services\Google\SearchConsoleClient;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class IntegrationResource extends Resource
{
    protected static ?string $model = Integration::class;

    protected static ?string $navigationIcon = 'heroicon-o-puzzle-piece';

    protected static ?string $navigationLabel = 'Integrations';

    protected static ?string $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        // Integrations are managed via OAuth flow, not manual forms
        return $form
            ->schema([
                Forms\Components\Placeholder::make('info')
                    ->content('Integrations are connected via OAuth flow. Use the "Connect" action to add new integrations.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('website.name')
                    ->label('Website')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\BadgeColumn::make('service')
                    ->label('Service')
                    ->colors([
                        'primary' => 'gsc',
                        'success' => 'ga4',
                        'warning' => 'dataforseo',
                    ])
                    ->icons([
                        'heroicon-o-chart-bar' => 'gsc',
                        'heroicon-o-chart-pie' => 'ga4',
                        'heroicon-o-magnifying-glass' => 'dataforseo',
                    ])
                    ->formatStateUsing(fn (string $state): string => match($state) {
                        'gsc' => 'Search Console',
                        'ga4' => 'Analytics 4',
                        'dataforseo' => 'DataForSEO',
                        default => $state,
                    }),

                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'success' => 'active',
                        'warning' => 'pending',
                        'danger' => 'error',
                        'secondary' => 'inactive',
                    ])
                    ->icons([
                        'heroicon-o-check-circle' => 'active',
                        'heroicon-o-clock' => 'pending',
                        'heroicon-o-x-circle' => 'error',
                        'heroicon-o-pause' => 'inactive',
                    ]),

                Tables\Columns\TextColumn::make('site_url')
                    ->label('Property URL')
                    ->searchable()
                    ->limit(50)
                    ->tooltip(fn (Integration $record): ?string => $record->site_url),

                Tables\Columns\TextColumn::make('last_sync_at')
                    ->label('Last Sync')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Never')
                    ->since(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Connected')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: false),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('service')
                    ->options([
                        'gsc' => 'Search Console',
                        'ga4' => 'Analytics 4',
                        'dataforseo' => 'DataForSEO',
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'pending' => 'Pending',
                        'error' => 'Error',
                        'inactive' => 'Inactive',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('test_connection')
                    ->label('Test')
                    ->icon('heroicon-o-signal')
                    ->color('info')
                    ->visible(fn (Integration $record) => $record->service === 'gsc' && $record->isActive())
                    ->action(function (Integration $record) {
                        try {
                            $oauthService = app(GoogleOAuthService::class);
                            $gscClient = new SearchConsoleClient($record, $oauthService);

                            $result = $gscClient->testConnection();

                            if ($result) {
                                Notification::make()
                                    ->success()
                                    ->title('Connection Successful')
                                    ->body('Successfully connected to Google Search Console.')
                                    ->send();
                            } else {
                                Notification::make()
                                    ->danger()
                                    ->title('Connection Failed')
                                    ->body('Unable to connect to Google Search Console.')
                                    ->send();
                            }
                        } catch (\Exception $e) {
                            Notification::make()
                                ->danger()
                                ->title('Connection Error')
                                ->body($e->getMessage())
                                ->send();
                        }
                    }),

                Tables\Actions\Action::make('sync_now')
                    ->label('Sync')
                    ->icon('heroicon-o-arrow-path')
                    ->color('success')
                    ->visible(fn (Integration $record) => $record->service === 'gsc' && $record->isActive())
                    ->requiresConfirmation()
                    ->modalHeading('Import Search Analytics?')
                    ->modalDescription('This will import the last 7 days of search analytics data from Google Search Console.')
                    ->action(function (Integration $record) {
                        try {
                            $oauthService = app(GoogleOAuthService::class);
                            $gscClient = new SearchConsoleClient($record, $oauthService);

                            $startDate = now()->subDays(7);
                            $endDate = now()->subDay();

                            $result = $gscClient->importAndSave($startDate, $endDate);

                            Notification::make()
                                ->success()
                                ->title('Import Successful')
                                ->body("Imported {$result['keywords_count']} keywords and {$result['rankings_count']} rankings.")
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->danger()
                                ->title('Import Failed')
                                ->body($e->getMessage())
                                ->send();
                        }
                    }),

                Tables\Actions\Action::make('disconnect')
                    ->label('Disconnect')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Disconnect Integration?')
                    ->modalDescription('This will remove the integration and revoke access. Historical data will be preserved.')
                    ->action(function (Integration $record) {
                        try {
                            // Revoke OAuth token if possible
                            if ($record->service === 'gsc') {
                                $oauthService = app(GoogleOAuthService::class);
                                $accessToken = $record->credentials['access_token'] ?? null;
                                if ($accessToken) {
                                    $oauthService->revokeToken($accessToken);
                                }
                            }

                            $record->delete();

                            Notification::make()
                                ->success()
                                ->title('Integration Disconnected')
                                ->body('The integration has been removed.')
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->danger()
                                ->title('Error')
                                ->body($e->getMessage())
                                ->send();
                        }
                    }),

                Tables\Actions\ViewAction::make()
                    ->label('Details'),
            ])
            ->bulkActions([
                // No bulk actions for integrations
            ])
            ->emptyStateHeading('No Integrations Connected')
            ->emptyStateDescription('Connect to Google Search Console, Google Analytics 4, or DataForSEO to start importing data.')
            ->emptyStateIcon('heroicon-o-puzzle-piece')
            ->emptyStateActions([
                Tables\Actions\Action::make('connect_gsc')
                    ->label('Connect Google Search Console')
                    ->icon('heroicon-o-chart-bar')
                    ->color('primary')
                    ->url(fn (): string => '#') // TODO: Implement OAuth flow page
                    ->disabled()
                    ->tooltip('OAuth flow page coming soon'),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\SyncLogsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListIntegrations::route('/'),
            'view' => Pages\ViewIntegration::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        // Integrations are created via OAuth flow, not manual creation
        return false;
    }
}
