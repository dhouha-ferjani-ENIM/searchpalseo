<?php

namespace App\Filament\App\Resources\WebsiteResource\RelationManagers;

use App\Models\SeoRecommendation;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SeoRecommendationsRelationManager extends RelationManager
{
    protected static string $relationship = 'seoRecommendations';

    protected static ?string $title = 'AI Recommendations';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                Tables\Columns\BadgeColumn::make('priority')
                    ->colors([
                        'danger' => 'critical',
                        'warning' => fn ($state) => in_array($state, ['high', 'medium']),
                        'success' => 'low',
                    ])
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),

                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->limit(40),

                Tables\Columns\BadgeColumn::make('category')
                    ->colors([
                        'info' => 'technical',
                        'success' => 'semantic',
                        'warning' => 'architectural',
                        'danger' => 'offsite',
                    ])
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),

                Tables\Columns\BadgeColumn::make('estimated_effort')
                    ->label('Effort')
                    ->colors([
                        'success' => 'low',
                        'warning' => 'medium',
                        'danger' => 'high',
                    ])
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),

                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'warning' => 'pending',
                        'info' => 'in_progress',
                        'success' => 'completed',
                        'gray' => 'dismissed',
                    ])
                    ->formatStateUsing(fn (string $state): string => ucfirst(str_replace('_', ' ', $state))),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Generated')
                    ->since(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'in_progress' => 'In Progress',
                        'completed' => 'Completed',
                        'dismissed' => 'Dismissed',
                    ])
                    ->multiple()
                    ->default(['pending', 'in_progress']),

                Tables\Filters\SelectFilter::make('priority')
                    ->options([
                        'critical' => 'Critical',
                        'high' => 'High',
                        'medium' => 'Medium',
                        'low' => 'Low',
                    ])
                    ->multiple(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('generate')
                    ->label('Generate Recommendations')
                    ->icon('heroicon-o-light-bulb')
                    ->color('warning')
                    ->action(function (RelationManager $livewire) {
                        $service = app(\App\Services\AI\SeoRecommendationService::class);
                        $result = $service->generateRecommendations($livewire->ownerRecord);

                        if ($result['success']) {
                            \Filament\Notifications\Notification::make()
                                ->success()
                                ->title('Recommendations Generated')
                                ->body("Generated {$result['count']} AI-powered recommendations.")
                                ->send();
                        } else {
                            \Filament\Notifications\Notification::make()
                                ->danger()
                                ->title('Generation Failed')
                                ->body($result['error'] ?? 'Failed to generate recommendations.')
                                ->send();
                        }
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Generate AI Recommendations')
                    ->modalDescription('Our AI will analyze your website to generate personalized SEO recommendations.'),
            ])
            ->actions([
                Tables\Actions\Action::make('mark_in_progress')
                    ->label('In Progress')
                    ->icon('heroicon-o-play')
                    ->color('info')
                    ->action(fn (SeoRecommendation $record) => $record->update(['status' => 'in_progress']))
                    ->visible(fn (SeoRecommendation $record) => $record->status === 'pending'),

                Tables\Actions\Action::make('complete')
                    ->label('Complete')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->action(fn (SeoRecommendation $record) => $record->update(['status' => 'completed']))
                    ->visible(fn (SeoRecommendation $record) => in_array($record->status, ['pending', 'in_progress'])),

                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('mark_in_progress')
                        ->label('Mark as In Progress')
                        ->icon('heroicon-o-play')
                        ->color('info')
                        ->action(fn ($records) => $records->each->update(['status' => 'in_progress'])),

                    Tables\Actions\BulkAction::make('complete')
                        ->label('Mark as Completed')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['status' => 'completed'])),

                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
