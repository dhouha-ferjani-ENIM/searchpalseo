<?php

namespace App\Filament\Resources;

use App\Filament\Resources\KeywordResource\Pages;
use App\Filament\Resources\KeywordResource\RelationManagers;
use App\Models\Keyword;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class KeywordResource extends Resource
{
    protected static ?string $model = Keyword::class;

    protected static ?string $navigationIcon = 'heroicon-o-key';

    protected static ?string $navigationLabel = 'Keywords';

    protected static ?string $navigationGroup = 'SEO Data';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('website_id')
                    ->relationship('website', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),

                Forms\Components\TextInput::make('keyword')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),

                Forms\Components\TextInput::make('language')
                    ->default('en')
                    ->maxLength(10),

                Forms\Components\TextInput::make('search_volume')
                    ->label('Search Volume (Impressions)')
                    ->numeric()
                    ->default(0)
                    ->helperText('Total impressions from Google Search Console'),

                Forms\Components\TextInput::make('difficulty')
                    ->label('Keyword Difficulty')
                    ->numeric()
                    ->helperText('From DataForSEO (optional)'),

                Forms\Components\TextInput::make('cpc')
                    ->label('Cost Per Click')
                    ->numeric()
                    ->prefix('$')
                    ->helperText('From DataForSEO (optional)'),

                Forms\Components\TextInput::make('opportunity_score')
                    ->label('Opportunity Score')
                    ->numeric()
                    ->helperText('Calculated score based on volume, difficulty, and current ranking'),

                Forms\Components\Select::make('target_page_id')
                    ->relationship('targetPage', 'title')
                    ->searchable()
                    ->preload()
                    ->helperText('The page you want to rank for this keyword'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('keyword')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('medium'),

                Tables\Columns\TextColumn::make('search_volume')
                    ->label('Volume')
                    ->numeric()
                    ->sortable()
                    ->formatStateUsing(fn ($state) => number_format($state)),

                Tables\Columns\TextColumn::make('latestRanking.position')
                    ->label('Position')
                    ->numeric()
                    ->sortable()
                    ->formatStateUsing(fn ($state) => $state ? number_format($state, 1) : 'N/A')
                    ->color(fn ($state) => match(true) {
                        $state <= 3 => 'success',
                        $state <= 10 => 'warning',
                        $state > 10 => 'danger',
                        default => 'secondary',
                    })
                    ->badge(),

                Tables\Columns\TextColumn::make('avg_position_30d')
                    ->label('Avg Position (30d)')
                    ->state(fn (Keyword $record) => $record->getAveragePosition(30))
                    ->formatStateUsing(fn ($state) => $state > 0 ? number_format($state, 1) : 'N/A'),

                Tables\Columns\TextColumn::make('total_clicks_30d')
                    ->label('Clicks (30d)')
                    ->state(fn (Keyword $record) => $record->getTotalClicks(30))
                    ->formatStateUsing(fn ($state) => number_format($state)),

                Tables\Columns\TextColumn::make('website.name')
                    ->label('Website')
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('language')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('difficulty')
                    ->label('KD')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('cpc')
                    ->label('CPC')
                    ->money('USD')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('opportunity_score')
                    ->label('Score')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('targetPage.title')
                    ->label('Target Page')
                    ->limit(30)
                    ->tooltip(fn ($record) => $record->targetPage?->title)
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('First Seen')
                    ->dateTime()
                    ->sortable()
                    ->since()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('website_id')
                    ->relationship('website', 'name')
                    ->label('Website')
                    ->searchable()
                    ->preload(),

                Tables\Filters\SelectFilter::make('language')
                    ->options([
                        'en' => 'English',
                        'es' => 'Spanish',
                        'fr' => 'French',
                        'de' => 'German',
                        'it' => 'Italian',
                    ]),

                Tables\Filters\Filter::make('top_10')
                    ->label('Top 10 Rankings')
                    ->query(fn (Builder $query) => $query->whereHas('rankings', fn ($q) => $q->where('position', '<=', 10))),

                Tables\Filters\Filter::make('top_3')
                    ->label('Top 3 Rankings')
                    ->query(fn (Builder $query) => $query->whereHas('rankings', fn ($q) => $q->where('position', '<=', 3))),

                Tables\Filters\Filter::make('high_volume')
                    ->label('High Volume (>1000)')
                    ->query(fn (Builder $query) => $query->where('search_volume', '>', 1000)),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('search_volume', 'desc')
            ->emptyStateHeading('No Keywords Found')
            ->emptyStateDescription('Keywords will appear here after importing data from Google Search Console.')
            ->emptyStateIcon('heroicon-o-key');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\RankingsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListKeywords::route('/'),
            'view' => Pages\ViewKeyword::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        // Keywords are imported from GSC, not manually created
        return false;
    }
}
