<?php

namespace App\Filament\App\Resources\SeoIssueResource\Pages;

use App\Filament\App\Resources\SeoIssueResource;
use Filament\Actions;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class ViewSeoIssue extends ViewRecord
{
    protected static string $resource = SeoIssueResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('mark_in_progress')
                ->label('Mark as In Progress')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->action(fn () => $this->record->update(['status' => 'in_progress']))
                ->visible(fn () => $this->record->status === 'open'),

            Actions\Action::make('mark_resolved')
                ->label('Mark as Resolved')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->action(fn () => $this->record->update(['status' => 'resolved']))
                ->visible(fn () => in_array($this->record->status, ['open', 'in_progress'])),

            Actions\Action::make('mark_ignored')
                ->label('Mark as Ignored')
                ->icon('heroicon-o-x-circle')
                ->color('gray')
                ->action(fn () => $this->record->update(['status' => 'ignored']))
                ->visible(fn () => $this->record->status !== 'ignored')
                ->requiresConfirmation(),

            Actions\EditAction::make(),
        ];
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Issue Overview')
                    ->schema([
                        Infolists\Components\TextEntry::make('website.name')
                            ->label('Website'),

                        Infolists\Components\TextEntry::make('severity')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'low' => 'success',
                                'medium' => 'warning',
                                'high' => 'danger',
                                default => 'gray',
                            })
                            ->formatStateUsing(fn (string $state): string => ucfirst($state)),

                        Infolists\Components\TextEntry::make('type')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => str_replace('_', ' ', ucwords($state, '_'))),

                        Infolists\Components\TextEntry::make('status')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'open' => 'warning',
                                'in_progress' => 'info',
                                'resolved' => 'success',
                                'ignored' => 'gray',
                                default => 'gray',
                            })
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'in_progress' => 'In Progress',
                                default => ucfirst($state),
                            }),

                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Detected At')
                            ->dateTime()
                            ->since(),

                        Infolists\Components\TextEntry::make('updated_at')
                            ->label('Last Updated')
                            ->dateTime()
                            ->since(),
                    ])->columns(2),

                Infolists\Components\Section::make('Issue Details')
                    ->schema([
                        Infolists\Components\TextEntry::make('title')
                            ->label('Title')
                            ->columnSpanFull(),

                        Infolists\Components\TextEntry::make('description')
                            ->label('Description')
                            ->markdown()
                            ->columnSpanFull(),

                        Infolists\Components\TextEntry::make('affected_url')
                            ->label('Affected URL')
                            ->url(fn ($record) => $record->affected_url)
                            ->openUrlInNewTab()
                            ->columnSpanFull(),
                    ]),

                Infolists\Components\Section::make('Additional Information')
                    ->schema([
                        Infolists\Components\KeyValueEntry::make('metadata')
                            ->label('Metadata')
                            ->columnSpanFull(),
                    ])
                    ->visible(fn ($record) => !empty($record->metadata))
                    ->collapsible(),
            ]);
    }
}
