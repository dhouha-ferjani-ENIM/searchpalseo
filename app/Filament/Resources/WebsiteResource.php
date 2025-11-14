<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WebsiteResource\Pages;
use App\Filament\Resources\WebsiteResource\RelationManagers;
use App\Models\Website;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class WebsiteResource extends Resource
{
    protected static ?string $model = Website::class;

    protected static ?string $navigationIcon = 'heroicon-o-globe-alt';

    protected static ?string $navigationGroup = 'SEO Tools';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Basic Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('url')
                            ->url()
                            ->required()
                            ->placeholder('https://example.com'),

                        Forms\Components\Select::make('type')
                            ->label('Type')
                            ->options([
                                'content' => 'Content Website',
                                'ecommerce' => 'E-commerce',
                            ])
                            ->required()
                            ->reactive(),

                        Forms\Components\Toggle::make('status')
                            ->label('Active')
                            ->default(true),
                    ]),

                Forms\Components\Section::make('Platform Credentials')
                    ->description('For MVP, any values work (using mock data)')
                    ->schema([
                        Forms\Components\KeyValue::make('credentials')
                            ->label('Credentials')
                            ->keyLabel('Key')
                            ->valueLabel('Value')
                            ->default([
                                'username' => 'admin',
                                'password' => 'mock_password',
                            ]),
                    ])
                    ->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('url')
                    ->searchable()
                    ->limit(40)
                    ->url(fn ($record) => $record->url, shouldOpenInNewTab: true),

                Tables\Columns\BadgeColumn::make('type')
                    ->label('Type')
                    ->colors([
                        'primary' => 'content',
                        'success' => 'ecommerce',
                    ]),

                Tables\Columns\TextColumn::make('seo_health_score')
                    ->label('SEO Score')
                    ->numeric()
                    ->sortable()
                    ->badge()
                    ->color(fn ($state) => match(true) {
                        $state >= 80 => 'success',
                        $state >= 60 => 'warning',
                        default => 'danger',
                    }),

                Tables\Columns\TextColumn::make('total_issues')
                    ->label('Open Issues')
                    ->numeric()
                    ->sortable(),

                Tables\Columns\IconColumn::make('status')
                    ->label('Active')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle'),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'content' => 'Content Website',
                        'ecommerce' => 'E-commerce',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('audit')
                    ->label('Run Audit')
                    ->icon('heroicon-o-magnifying-glass')
                    ->action(function (Website $record) {
                        \App\Jobs\AuditWebsiteJob::dispatch($record);

                        \Filament\Notifications\Notification::make()
                            ->title('Audit Started')
                            ->body('SEO audit is running in the background.')
                            ->success()
                            ->send();
                    })
                    ->requiresConfirmation()
                    ->color('primary'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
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
            'index' => Pages\ListWebsites::route('/'),
            'create' => Pages\CreateWebsite::route('/create'),
            'view' => Pages\ViewWebsite::route('/{record}'),
            'edit' => Pages\EditWebsite::route('/{record}/edit'),
        ];
    }
}
