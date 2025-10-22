<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\SeoIssueResource\Pages;
use App\Filament\App\Resources\SeoIssueResource\RelationManagers;
use App\Models\SeoIssue;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SeoIssueResource extends Resource
{
    protected static ?string $model = SeoIssue::class;

    protected static ?string $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static ?string $navigationLabel = 'SEO Issues';

    protected static ?string $navigationGroup = 'SEO Management';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('status', 'open')->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        $openIssues = static::getModel()::where('status', 'open')->count();

        return match (true) {
            $openIssues > 50 => 'danger',
            $openIssues > 20 => 'warning',
            default => 'success',
        };
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Issue Details')
                    ->schema([
                        Forms\Components\Select::make('website_id')
                            ->relationship('website', 'name')
                            ->required()
                            ->searchable(),

                        Forms\Components\TextInput::make('title')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\Select::make('type')
                            ->options([
                                'missing_title' => 'Missing Title',
                                'title_too_short' => 'Title Too Short',
                                'title_too_long' => 'Title Too Long',
                                'missing_meta_description' => 'Missing Meta Description',
                                'meta_description_too_short' => 'Meta Description Too Short',
                                'meta_description_too_long' => 'Meta Description Too Long',
                                'missing_h1' => 'Missing H1',
                                'multiple_h1' => 'Multiple H1',
                                'images_missing_alt' => 'Images Missing Alt',
                                'content_too_short' => 'Content Too Short',
                                'missing_featured_image' => 'Missing Featured Image',
                                'http_error' => 'HTTP Error',
                            ])
                            ->required(),

                        Forms\Components\Select::make('severity')
                            ->options([
                                'low' => 'Low',
                                'medium' => 'Medium',
                                'high' => 'High',
                            ])
                            ->required()
                            ->default('medium'),

                        Forms\Components\Select::make('status')
                            ->options([
                                'open' => 'Open',
                                'in_progress' => 'In Progress',
                                'resolved' => 'Resolved',
                                'ignored' => 'Ignored',
                            ])
                            ->required()
                            ->default('open'),
                    ])->columns(2),

                Forms\Components\Section::make('Description')
                    ->schema([
                        Forms\Components\Textarea::make('description')
                            ->rows(3)
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('affected_url')
                            ->label('Affected URL')
                            ->url()
                            ->maxLength(500)
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Additional Information')
                    ->schema([
                        Forms\Components\KeyValue::make('metadata')
                            ->label('Metadata')
                            ->columnSpanFull(),
                    ])
                    ->collapsible()
                    ->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\BadgeColumn::make('severity')
                    ->colors([
                        'success' => 'low',
                        'warning' => 'medium',
                        'danger' => 'high',
                    ])
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),

                Tables\Columns\TextColumn::make('website.name')
                    ->label('Website')
                    ->searchable()
                    ->sortable()
                    ->limit(30),

                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->limit(50)
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();
                        return strlen($state) > 50 ? $state : null;
                    }),

                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => str_replace('_', ' ', ucwords($state, '_'))),

                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'gray' => 'ignored',
                        'warning' => 'open',
                        'info' => 'in_progress',
                        'success' => 'resolved',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'in_progress' => 'In Progress',
                        default => ucfirst($state),
                    }),

                Tables\Columns\TextColumn::make('affected_url')
                    ->label('URL')
                    ->limit(40)
                    ->url(fn (SeoIssue $record): string => $record->affected_url ?? '')
                    ->openUrlInNewTab()
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();
                        return strlen($state) > 40 ? $state : null;
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Detected')
                    ->dateTime()
                    ->sortable()
                    ->since()
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('severity')
                    ->options([
                        'low' => 'Low',
                        'medium' => 'Medium',
                        'high' => 'High',
                    ])
                    ->multiple(),

                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'open' => 'Open',
                        'in_progress' => 'In Progress',
                        'resolved' => 'Resolved',
                        'ignored' => 'Ignored',
                    ])
                    ->multiple()
                    ->default(['open', 'in_progress']),

                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'missing_title' => 'Missing Title',
                        'title_too_short' => 'Title Too Short',
                        'title_too_long' => 'Title Too Long',
                        'missing_meta_description' => 'Missing Meta Description',
                        'meta_description_too_short' => 'Meta Description Too Short',
                        'meta_description_too_long' => 'Meta Description Too Long',
                        'missing_h1' => 'Missing H1',
                        'multiple_h1' => 'Multiple H1',
                        'images_missing_alt' => 'Images Missing Alt',
                        'content_too_short' => 'Content Too Short',
                        'missing_featured_image' => 'Missing Featured Image',
                        'http_error' => 'HTTP Error',
                    ])
                    ->multiple(),

                Tables\Filters\SelectFilter::make('website_id')
                    ->relationship('website', 'name')
                    ->label('Website')
                    ->searchable()
                    ->multiple(),
            ])
            ->actions([
                Tables\Actions\Action::make('mark_in_progress')
                    ->label('In Progress')
                    ->icon('heroicon-o-arrow-path')
                    ->color('info')
                    ->action(fn (SeoIssue $record) => $record->update(['status' => 'in_progress']))
                    ->visible(fn (SeoIssue $record) => $record->status === 'open')
                    ->requiresConfirmation(false),

                Tables\Actions\Action::make('mark_resolved')
                    ->label('Resolve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->action(fn (SeoIssue $record) => $record->update(['status' => 'resolved']))
                    ->visible(fn (SeoIssue $record) => in_array($record->status, ['open', 'in_progress']))
                    ->requiresConfirmation(false),

                Tables\Actions\Action::make('mark_ignored')
                    ->label('Ignore')
                    ->icon('heroicon-o-x-circle')
                    ->color('gray')
                    ->action(fn (SeoIssue $record) => $record->update(['status' => 'ignored']))
                    ->visible(fn (SeoIssue $record) => $record->status !== 'ignored')
                    ->requiresConfirmation(),

                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('mark_in_progress')
                        ->label('Mark as In Progress')
                        ->icon('heroicon-o-arrow-path')
                        ->color('info')
                        ->action(fn ($records) => $records->each->update(['status' => 'in_progress'])),

                    Tables\Actions\BulkAction::make('mark_resolved')
                        ->label('Mark as Resolved')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['status' => 'resolved'])),

                    Tables\Actions\BulkAction::make('mark_ignored')
                        ->label('Mark as Ignored')
                        ->icon('heroicon-o-x-circle')
                        ->color('gray')
                        ->action(fn ($records) => $records->each->update(['status' => 'ignored']))
                        ->requiresConfirmation(),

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
            'index' => Pages\ListSeoIssues::route('/'),
            'view' => Pages\ViewSeoIssue::route('/{record}'),
            'edit' => Pages\EditSeoIssue::route('/{record}/edit'),
        ];
    }
}
