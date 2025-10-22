<?php

namespace App\Filament\App\Resources\SeoRecommendationResource\Pages;

use App\Filament\App\Resources\SeoRecommendationResource;
use App\Models\SeoRecommendation;
use Filament\Actions;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class ViewSeoRecommendation extends ViewRecord
{
    protected static string $resource = SeoRecommendationResource::class;

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Overview')
                    ->schema([
                        Infolists\Components\TextEntry::make('website.name')
                            ->label('Website'),

                        Infolists\Components\TextEntry::make('priority')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'critical' => 'danger',
                                'high' => 'warning',
                                'medium' => 'warning',
                                'low' => 'success',
                                default => 'gray',
                            })
                            ->formatStateUsing(fn (string $state): string => ucfirst($state)),

                        Infolists\Components\TextEntry::make('category')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'technical' => 'info',
                                'semantic' => 'success',
                                'architectural' => 'warning',
                                'offsite' => 'danger',
                                default => 'gray',
                            })
                            ->formatStateUsing(fn (string $state): string => ucfirst($state)),

                        Infolists\Components\TextEntry::make('subcategory')
                            ->badge()
                            ->color('gray')
                            ->formatStateUsing(fn (?string $state): string => $state ? ucfirst(str_replace('_', ' ', $state)) : '-'),

                        Infolists\Components\TextEntry::make('status')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'pending' => 'warning',
                                'in_progress' => 'info',
                                'completed' => 'success',
                                'dismissed' => 'gray',
                                default => 'gray',
                            })
                            ->formatStateUsing(fn (string $state): string => ucfirst(str_replace('_', ' ', $state))),

                        Infolists\Components\TextEntry::make('estimated_effort')
                            ->label('Estimated Effort')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'low' => 'success',
                                'medium' => 'warning',
                                'high' => 'danger',
                                default => 'gray',
                            })
                            ->formatStateUsing(fn (string $state): string => ucfirst($state)),

                        Infolists\Components\IconEntry::make('rag_context_used')
                            ->label('Personalized with Business Context')
                            ->boolean()
                            ->trueIcon('heroicon-o-check-circle')
                            ->falseIcon('heroicon-o-x-circle')
                            ->trueColor('success')
                            ->falseColor('gray'),

                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Generated At')
                            ->dateTime()
                            ->since(),

                        Infolists\Components\TextEntry::make('updated_at')
                            ->label('Last Updated')
                            ->dateTime()
                            ->since(),
                    ])->columns(2),

                Infolists\Components\Section::make('Recommendation Details')
                    ->schema([
                        Infolists\Components\TextEntry::make('title')
                            ->label('Title')
                            ->size(Infolists\Components\TextEntry\TextEntrySize::Large)
                            ->weight('bold')
                            ->columnSpanFull(),

                        Infolists\Components\TextEntry::make('description')
                            ->label('Description')
                            ->markdown()
                            ->columnSpanFull(),

                        Infolists\Components\TextEntry::make('expected_impact')
                            ->label('Expected Impact')
                            ->markdown()
                            ->visible(fn ($state): bool => !empty($state))
                            ->columnSpanFull(),
                    ]),

                Infolists\Components\Section::make('Action Steps')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('action_steps')
                            ->label('')
                            ->schema([
                                Infolists\Components\TextEntry::make('step')
                                    ->label('')
                                    ->formatStateUsing(fn (string $state, $record): string => $state)
                                    ->columnSpanFull(),
                            ])
                            ->visible(fn ($state): bool => !empty($state))
                            ->columnSpanFull(),
                    ])
                    ->visible(fn ($record): bool => !empty($record->action_steps))
                    ->collapsible(),

                Infolists\Components\Section::make('Knowledge Base Sources')
                    ->schema([
                        Infolists\Components\TextEntry::make('knowledge_base_sources')
                            ->label('Based on these knowledge base entries')
                            ->listWithLineBreaks()
                            ->bulleted()
                            ->formatStateUsing(function ($state) {
                                if (empty($state)) {
                                    return ['No specific knowledge base entries linked'];
                                }

                                $kbEntries = \App\Models\SeoKnowledgeBase::whereIn('id', $state)->get();
                                return $kbEntries->map(fn ($entry) => $entry->title)->toArray();
                            })
                            ->columnSpanFull(),
                    ])
                    ->collapsible()
                    ->collapsed(),

                Infolists\Components\Section::make('Related Issue')
                    ->schema([
                        Infolists\Components\TextEntry::make('seoIssue.title')
                            ->label('Linked SEO Issue')
                            ->placeholder('No specific issue linked'),
                    ])
                    ->visible(fn ($record): bool => $record->seo_issue_id !== null)
                    ->collapsible()
                    ->collapsed(),

                Infolists\Components\Section::make('Additional Information')
                    ->schema([
                        Infolists\Components\KeyValueEntry::make('metadata')
                            ->label('')
                            ->columnSpanFull(),
                    ])
                    ->visible(fn ($record): bool => !empty($record->metadata))
                    ->collapsible()
                    ->collapsed(),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('mark_in_progress')
                ->label('Mark as In Progress')
                ->icon('heroicon-o-play')
                ->color('info')
                ->action(fn (SeoRecommendation $record) => $record->update(['status' => 'in_progress']))
                ->visible(fn (SeoRecommendation $record) => $record->status === 'pending'),

            Actions\Action::make('complete')
                ->label('Mark as Completed')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->action(fn (SeoRecommendation $record) => $record->update(['status' => 'completed']))
                ->visible(fn (SeoRecommendation $record) => in_array($record->status, ['pending', 'in_progress'])),

            Actions\Action::make('dismiss')
                ->label('Dismiss')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->action(fn (SeoRecommendation $record) => $record->update(['status' => 'dismissed']))
                ->visible(fn (SeoRecommendation $record) => $record->status !== 'dismissed'),

            Actions\EditAction::make(),
        ];
    }
}
