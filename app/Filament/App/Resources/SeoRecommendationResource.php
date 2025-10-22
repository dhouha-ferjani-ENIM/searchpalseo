<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\SeoRecommendationResource\Pages;
use App\Filament\App\Resources\SeoRecommendationResource\RelationManagers;
use App\Models\SeoRecommendation;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SeoRecommendationResource extends Resource
{
    protected static ?string $model = SeoRecommendation::class;

    protected static ?string $navigationIcon = 'heroicon-o-light-bulb';

    protected static ?string $navigationLabel = 'AI Recommendations';

    protected static ?string $navigationGroup = 'SEO Management';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('status', 'pending')->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        $count = static::getModel()::where('status', 'pending')->count();

        return match (true) {
            $count > 10 => 'warning',
            $count > 0 => 'info',
            default => 'success',
        };
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('website_id')
                    ->relationship('website', 'name')
                    ->required(),
                Forms\Components\Select::make('seo_issue_id')
                    ->relationship('seoIssue', 'title'),
                Forms\Components\TextInput::make('category')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('subcategory')
                    ->maxLength(255),
                Forms\Components\TextInput::make('priority')
                    ->required()
                    ->maxLength(255)
                    ->default('medium'),
                Forms\Components\TextInput::make('title')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Textarea::make('description')
                    ->required()
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('action_steps'),
                Forms\Components\Textarea::make('expected_impact')
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('estimated_effort')
                    ->required()
                    ->maxLength(255)
                    ->default('medium'),
                Forms\Components\TextInput::make('knowledge_base_sources'),
                Forms\Components\Toggle::make('rag_context_used')
                    ->required(),
                Forms\Components\TextInput::make('status')
                    ->required()
                    ->maxLength(255)
                    ->default('pending'),
                Forms\Components\TextInput::make('metadata'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\BadgeColumn::make('priority')
                    ->colors([
                        'danger' => 'critical',
                        'warning' => fn ($state) => in_array($state, ['high', 'medium']),
                        'success' => 'low',
                    ])
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),

                Tables\Columns\TextColumn::make('website.name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->limit(50)
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();
                        return strlen($state) > 50 ? $state : null;
                    }),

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

                Tables\Columns\IconColumn::make('rag_context_used')
                    ->label('Personalized')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Generated')
                    ->dateTime()
                    ->sortable()
                    ->since(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('priority')
                    ->options([
                        'critical' => 'Critical',
                        'high' => 'High',
                        'medium' => 'Medium',
                        'low' => 'Low',
                    ])
                    ->multiple(),

                Tables\Filters\SelectFilter::make('category')
                    ->options([
                        'technical' => 'Technical',
                        'semantic' => 'Semantic',
                        'architectural' => 'Architectural',
                        'offsite' => 'Off-site',
                    ])
                    ->multiple(),

                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'in_progress' => 'In Progress',
                        'completed' => 'Completed',
                        'dismissed' => 'Dismissed',
                    ])
                    ->multiple()
                    ->default(['pending', 'in_progress']),

                Tables\Filters\SelectFilter::make('estimated_effort')
                    ->label('Effort')
                    ->options([
                        'low' => 'Low',
                        'medium' => 'Medium',
                        'high' => 'High',
                    ])
                    ->multiple(),

                Tables\Filters\SelectFilter::make('website_id')
                    ->label('Website')
                    ->relationship('website', 'name')
                    ->searchable()
                    ->multiple(),

                Tables\Filters\TernaryFilter::make('rag_context_used')
                    ->label('Personalized')
                    ->boolean()
                    ->trueLabel('Personalized only')
                    ->falseLabel('Generic only')
                    ->native(false),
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

                Tables\Actions\Action::make('dismiss')
                    ->label('Dismiss')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(fn (SeoRecommendation $record) => $record->update(['status' => 'dismissed']))
                    ->visible(fn (SeoRecommendation $record) => $record->status !== 'dismissed'),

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

                    Tables\Actions\BulkAction::make('dismiss')
                        ->label('Mark as Dismissed')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => 'dismissed'])),

                    Tables\Actions\DeleteBulkAction::make(),
                ]),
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
            'index' => Pages\ListSeoRecommendations::route('/'),
            'create' => Pages\CreateSeoRecommendation::route('/create'),
            'view' => Pages\ViewSeoRecommendation::route('/{record}'),
            'edit' => Pages\EditSeoRecommendation::route('/{record}/edit'),
        ];
    }
}
