<?php

namespace App\Filament\Widgets;

use App\Models\TIJob;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentTIJobsWidget extends BaseWidget
{
    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 2;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                TIJob::query()->latest()->limit(5)
            )
            ->columns([
                Tables\Columns\TextColumn::make('website.name')
                    ->label('Website')
                    ->searchable(),

                Tables\Columns\BadgeColumn::make('mode')
                    ->colors([
                        'primary' => 'GREENFIELD',
                        'success' => 'BROWNFIELD',
                    ]),

                Tables\Columns\TextColumn::make('seed_text')
                    ->label('Seed')
                    ->limit(40)
                    ->searchable(),

                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'gray' => 'QUEUED',
                        'warning' => 'RUNNING',
                        'success' => 'COMPLETE',
                        'danger' => 'FAILED',
                    ]),

                Tables\Columns\TextColumn::make('total_cost')
                    ->label('Cost')
                    ->money('usd')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->url(fn (TIJob $record): string => route('filament.admin.resources.t-i-jobs.view', $record))
                    ->icon('heroicon-m-eye'),
            ]);
    }
}
