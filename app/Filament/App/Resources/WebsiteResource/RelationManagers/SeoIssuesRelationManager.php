<?php

namespace App\Filament\App\Resources\WebsiteResource\RelationManagers;

use App\Models\SeoIssue;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SeoIssuesRelationManager extends RelationManager
{
    protected static string $relationship = 'seoIssues';

    protected static ?string $title = 'SEO Issues';

    protected static ?string $icon = 'heroicon-o-exclamation-triangle';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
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
                    ->required(),
                Forms\Components\Select::make('status')
                    ->options([
                        'open' => 'Open',
                        'in_progress' => 'In Progress',
                        'resolved' => 'Resolved',
                        'ignored' => 'Ignored',
                    ])
                    ->required()
                    ->default('open'),
                Forms\Components\Textarea::make('description')
                    ->rows(3),
                Forms\Components\TextInput::make('affected_url')
                    ->label('Affected URL')
                    ->url(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                Tables\Columns\BadgeColumn::make('severity')
                    ->colors([
                        'success' => 'low',
                        'warning' => 'medium',
                        'danger' => 'high',
                    ])
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),

                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->limit(50),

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

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Detected')
                    ->since()
                    ->sortable(),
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
            ])
            ->headerActions([
                // Removed create action - issues should be created by audit
            ])
            ->actions([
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
                    ->visible(fn (SeoIssue $record) => $record->status !== 'ignored'),

                Tables\Actions\ViewAction::make()
                    ->url(fn (SeoIssue $record): string => route('filament.app.resources.seo-issues.view', $record)),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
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
}
