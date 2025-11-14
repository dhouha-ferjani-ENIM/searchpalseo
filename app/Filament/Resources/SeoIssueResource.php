<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SeoIssueResource\Pages;
use App\Filament\Resources\SeoIssueResource\RelationManagers;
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

    protected static ?string $navigationGroup = 'SEO Tools';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('website_id')
                    ->relationship('website', 'name')
                    ->required(),
                Forms\Components\TextInput::make('page_url')
                    ->url(),
                Forms\Components\Select::make('severity')
                    ->options([
                        'critical' => 'Critical',
                        'warning' => 'Warning',
                        'info' => 'Info',
                    ])
                    ->required(),
                Forms\Components\TextInput::make('title')
                    ->required(),
                Forms\Components\Textarea::make('description')
                    ->required()
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('recommendation')
                    ->columnSpanFull(),
                Forms\Components\Select::make('status')
                    ->options([
                        'open' => 'Open',
                        'fixed' => 'Fixed',
                        'ignored' => 'Ignored',
                    ])
                    ->required()
                    ->default('open'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('website.name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('severity')
                    ->colors([
                        'danger' => 'critical',
                        'warning' => 'warning',
                        'info' => 'info',
                    ]),

                Tables\Columns\TextColumn::make('issue_type')
                    ->label('Type')
                    ->searchable()
                    ->formatStateUsing(fn (string $state): string => str_replace('_', ' ', ucwords($state, '_'))),

                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->limit(50)
                    ->tooltip(fn ($record) => $record->title),

                Tables\Columns\TextColumn::make('page_url')
                    ->label('Page URL')
                    ->searchable()
                    ->limit(40)
                    ->url(fn ($record) => $record->page_url, shouldOpenInNewTab: true),

                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'warning' => 'open',
                        'success' => 'fixed',
                        'gray' => 'ignored',
                    ]),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('severity')
                    ->options([
                        'critical' => 'Critical',
                        'warning' => 'Warning',
                        'info' => 'Info',
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'open' => 'Open',
                        'fixed' => 'Fixed',
                        'ignored' => 'Ignored',
                    ])
                    ->default('open'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('mark_fixed')
                    ->label('Mark Fixed')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->action(fn (SeoIssue $record) => $record->update(['status' => 'fixed']))
                    ->requiresConfirmation()
                    ->visible(fn (SeoIssue $record) => $record->status === 'open'),

                Tables\Actions\Action::make('ignore')
                    ->label('Ignore')
                    ->icon('heroicon-o-x-mark')
                    ->color('gray')
                    ->action(fn (SeoIssue $record) => $record->update(['status' => 'ignored']))
                    ->requiresConfirmation()
                    ->visible(fn (SeoIssue $record) => $record->status === 'open'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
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
            'create' => Pages\CreateSeoIssue::route('/create'),
            'edit' => Pages\EditSeoIssue::route('/{record}/edit'),
        ];
    }
}
