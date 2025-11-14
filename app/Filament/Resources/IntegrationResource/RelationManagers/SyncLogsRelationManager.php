<?php

namespace App\Filament\Resources\IntegrationResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SyncLogsRelationManager extends RelationManager
{
    protected static string $relationship = 'syncLogs';

    protected static ?string $title = 'Sync History';

    protected static ?string $recordTitleAttribute = 'type';

    public function form(Form $form): Form
    {
        // Sync logs are read-only
        return $form
            ->schema([
                Forms\Components\Placeholder::make('info')
                    ->content('Sync logs are automatically created and cannot be edited.'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('type')
            ->columns([
                Tables\Columns\BadgeColumn::make('type')
                    ->label('Type')
                    ->colors([
                        'primary' => 'import',
                        'secondary' => 'export',
                    ])
                    ->icons([
                        'heroicon-o-arrow-down-circle' => 'import',
                        'heroicon-o-arrow-up-circle' => 'export',
                    ]),

                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'success' => 'success',
                        'danger' => 'failed',
                        'warning' => 'partial',
                    ])
                    ->icons([
                        'heroicon-o-check-circle' => 'success',
                        'heroicon-o-x-circle' => 'failed',
                        'heroicon-o-exclamation-circle' => 'partial',
                    ]),

                Tables\Columns\TextColumn::make('records_processed')
                    ->label('Records')
                    ->numeric()
                    ->sortable(),

                Tables\Columns\TextColumn::make('duration')
                    ->label('Duration')
                    ->suffix('s')
                    ->placeholder('N/A')
                    ->sortable(),

                Tables\Columns\TextColumn::make('started_at')
                    ->label('Started')
                    ->dateTime()
                    ->sortable()
                    ->since(),

                Tables\Columns\TextColumn::make('completed_at')
                    ->label('Completed')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('In progress'),

                Tables\Columns\TextColumn::make('error_message')
                    ->label('Error')
                    ->limit(50)
                    ->tooltip(fn ($record) => $record->error_message)
                    ->placeholder('None')
                    ->color('danger'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'success' => 'Success',
                        'failed' => 'Failed',
                        'partial' => 'Partial',
                    ]),

                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'import' => 'Import',
                        'export' => 'Export',
                    ]),
            ])
            ->headerActions([
                // No create action - logs are auto-created
            ])
            ->actions([
                // No edit/delete actions - logs are immutable
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([
                // No bulk actions
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No Sync History')
            ->emptyStateDescription('Sync logs will appear here after the first import.')
            ->emptyStateIcon('heroicon-o-archive-box');
    }

    public function canCreate(): bool
    {
        // Sync logs are created automatically
        return false;
    }
}
