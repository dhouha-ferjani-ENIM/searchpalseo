<?php

namespace App\Filament\Widgets;

use App\Models\Keyword;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class TopKeywordsTableWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'Top Performing Keywords (Last 30 Days)';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Keyword::query()
                    ->select('keywords.*')
                    ->selectRaw('
                        (SELECT SUM(clicks)
                         FROM keyword_rankings
                         WHERE keyword_rankings.keyword_id = keywords.id
                         AND keyword_rankings.checked_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                        ) as total_clicks_30d
                    ')
                    ->selectRaw('
                        (SELECT SUM(impressions)
                         FROM keyword_rankings
                         WHERE keyword_rankings.keyword_id = keywords.id
                         AND keyword_rankings.checked_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                        ) as total_impressions_30d
                    ')
                    ->selectRaw('
                        (SELECT AVG(position)
                         FROM keyword_rankings
                         WHERE keyword_rankings.keyword_id = keywords.id
                         AND keyword_rankings.checked_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                        ) as avg_position_30d
                    ')
                    ->having('total_clicks_30d', '>', 0)
                    ->orderByDesc('total_clicks_30d')
                    ->limit(10)
            )
            ->columns([
                Tables\Columns\TextColumn::make('keyword')
                    ->label('Keyword')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->copyable()
                    ->limit(40),

                Tables\Columns\TextColumn::make('total_clicks_30d')
                    ->label('Clicks')
                    ->numeric()
                    ->sortable()
                    ->formatStateUsing(fn ($state) => number_format($state))
                    ->color('success')
                    ->icon('heroicon-o-cursor-arrow-ripple'),

                Tables\Columns\TextColumn::make('total_impressions_30d')
                    ->label('Impressions')
                    ->numeric()
                    ->sortable()
                    ->formatStateUsing(fn ($state) => number_format($state))
                    ->color('info')
                    ->icon('heroicon-o-eye'),

                Tables\Columns\TextColumn::make('avg_position_30d')
                    ->label('Avg Position')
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

                Tables\Columns\TextColumn::make('search_volume')
                    ->label('Volume')
                    ->numeric()
                    ->sortable()
                    ->formatStateUsing(fn ($state) => number_format($state))
                    ->toggleable(),

                Tables\Columns\TextColumn::make('website.name')
                    ->label('Website')
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('Details')
                    ->icon('heroicon-o-eye')
                    ->url(fn (Keyword $record): string => route('filament.admin.resources.keywords.view', ['record' => $record]))
                    ->openUrlInNewTab(),
            ])
            ->paginated(false)
            ->defaultSort('total_clicks_30d', 'desc');
    }
}
