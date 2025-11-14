<?php

namespace App\Filament\Resources\KeywordResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class RankingsRelationManager extends RelationManager
{
    protected static string $relationship = 'rankings';

    protected static ?string $title = 'Ranking History';

    protected static ?string $recordTitleAttribute = 'checked_at';

    public function form(Form $form): Form
    {
        // Rankings are imported from GSC, read-only
        return $form
            ->schema([
                Forms\Components\Placeholder::make('info')
                    ->content('Rankings are automatically imported from Google Search Console and cannot be edited.'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('checked_at')
            ->columns([
                Tables\Columns\TextColumn::make('checked_at')
                    ->label('Date')
                    ->date()
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('position')
                    ->label('Position')
                    ->numeric()
                    ->sortable()
                    ->formatStateUsing(fn ($state) => number_format($state, 1))
                    ->color(fn ($state) => match(true) {
                        $state <= 3 => 'success',
                        $state <= 10 => 'warning',
                        $state > 10 => 'danger',
                        default => 'secondary',
                    })
                    ->badge(),

                Tables\Columns\TextColumn::make('device')
                    ->badge()
                    ->colors([
                        'primary' => 'desktop',
                        'success' => 'mobile',
                        'info' => 'tablet',
                    ])
                    ->icons([
                        'heroicon-o-computer-desktop' => 'desktop',
                        'heroicon-o-device-phone-mobile' => 'mobile',
                        'heroicon-o-device-tablet' => 'tablet',
                    ])
                    ->sortable(),

                Tables\Columns\TextColumn::make('clicks')
                    ->numeric()
                    ->sortable()
                    ->formatStateUsing(fn ($state) => number_format($state)),

                Tables\Columns\TextColumn::make('impressions')
                    ->numeric()
                    ->sortable()
                    ->formatStateUsing(fn ($state) => number_format($state)),

                Tables\Columns\TextColumn::make('ctr')
                    ->label('CTR')
                    ->formatStateUsing(fn ($state) => number_format($state * 100, 2) . '%')
                    ->sortable(),

                Tables\Columns\TextColumn::make('url')
                    ->label('URL')
                    ->limit(50)
                    ->tooltip(fn ($record) => $record->url)
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('location')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('search_engine')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('device')
                    ->options([
                        'desktop' => 'Desktop',
                        'mobile' => 'Mobile',
                        'tablet' => 'Tablet',
                    ]),

                Tables\Filters\Filter::make('top_10')
                    ->label('Top 10 Only')
                    ->query(fn (Builder $query) => $query->where('position', '<=', 10)),

                Tables\Filters\Filter::make('top_3')
                    ->label('Top 3 Only')
                    ->query(fn (Builder $query) => $query->where('position', '<=', 3)),

                Tables\Filters\Filter::make('last_7_days')
                    ->label('Last 7 Days')
                    ->query(fn (Builder $query) => $query->where('checked_at', '>=', now()->subDays(7))),

                Tables\Filters\Filter::make('last_30_days')
                    ->label('Last 30 Days')
                    ->query(fn (Builder $query) => $query->where('checked_at', '>=', now()->subDays(30))),
            ])
            ->headerActions([
                // No create action - rankings are imported automatically
            ])
            ->actions([
                // No edit/delete actions - rankings are immutable
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([
                // No bulk actions
            ])
            ->defaultSort('checked_at', 'desc')
            ->emptyStateHeading('No Ranking History')
            ->emptyStateDescription('Ranking history will appear here after importing data from Google Search Console.')
            ->emptyStateIcon('heroicon-o-chart-bar');
    }

    public function canCreate(): bool
    {
        // Rankings are imported automatically from GSC
        return false;
    }
}
