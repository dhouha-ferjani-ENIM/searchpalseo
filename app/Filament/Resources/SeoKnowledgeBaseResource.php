<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SeoKnowledgeBaseResource\Pages;
use App\Filament\Resources\SeoKnowledgeBaseResource\RelationManagers;
use App\Models\SeoKnowledgeBase;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SeoKnowledgeBaseResource extends Resource
{
    protected static ?string $model = SeoKnowledgeBase::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationLabel = 'SEO Knowledge Base';

    protected static ?string $navigationGroup = 'System Configuration';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Basic Information')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull()
                            ->placeholder('e.g., Page Load Speed Optimization'),

                        Forms\Components\Select::make('category')
                            ->label('Category')
                            ->options([
                                'technical' => 'Technical SEO',
                                'semantic' => 'Semantic SEO',
                                'architectural' => 'Architectural SEO',
                                'offsite' => 'Off-site SEO',
                            ])
                            ->required()
                            ->live()
                            ->helperText('Main category of this SEO guideline'),

                        Forms\Components\Select::make('subcategory')
                            ->label('Subcategory')
                            ->options(function (Forms\Get $get) {
                                return match ($get('category')) {
                                    'technical' => [
                                        'page_speed' => 'Page Speed',
                                        'mobile_friendly' => 'Mobile Friendliness',
                                        'structured_data' => 'Structured Data',
                                        'security' => 'Security (HTTPS)',
                                        'crawlability' => 'Crawlability',
                                        'indexability' => 'Indexability',
                                    ],
                                    'semantic' => [
                                        'content_quality' => 'Content Quality',
                                        'keywords' => 'Keyword Usage',
                                        'meta_tags' => 'Meta Tags',
                                        'headings' => 'Heading Structure',
                                        'images' => 'Image Optimization',
                                    ],
                                    'architectural' => [
                                        'site_structure' => 'Site Structure',
                                        'internal_linking' => 'Internal Linking',
                                        'url_structure' => 'URL Structure',
                                        'navigation' => 'Navigation',
                                    ],
                                    'offsite' => [
                                        'backlinks' => 'Backlinks',
                                        'social_signals' => 'Social Signals',
                                        'brand_mentions' => 'Brand Mentions',
                                        'local_seo' => 'Local SEO',
                                    ],
                                    default => [],
                                };
                            })
                            ->helperText('Specific area within the category'),

                        Forms\Components\Select::make('priority')
                            ->options([
                                'critical' => 'Critical (Red)',
                                'high' => 'High (Amber)',
                                'medium' => 'Medium (Amber)',
                                'low' => 'Low (Green)',
                            ])
                            ->required()
                            ->default('medium')
                            ->helperText('How important is this guideline?'),

                        Forms\Components\TextInput::make('order')
                            ->numeric()
                            ->default(0)
                            ->helperText('Display order (lower numbers appear first)'),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->helperText('Only active guidelines will be used by AI'),
                    ])->columns(2),

                Forms\Components\Section::make('Content')
                    ->schema([
                        Forms\Components\Textarea::make('description')
                            ->label('Brief Description')
                            ->rows(2)
                            ->placeholder('A short summary of this guideline...')
                            ->columnSpanFull(),

                        Forms\Components\RichEditor::make('content')
                            ->label('Guideline Content')
                            ->required()
                            ->columnSpanFull()
                            ->placeholder('Detailed SEO best practice content that AI will use to generate recommendations...')
                            ->helperText('This content will be used by AI to generate context-aware recommendations. Be specific and actionable.'),
                    ]),

                Forms\Components\Section::make('Additional Context (Optional)')
                    ->schema([
                        Forms\Components\KeyValue::make('metadata')
                            ->label('Metadata')
                            ->helperText('Add examples, references, tools, or any additional context')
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
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),

                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->limit(50),

                Tables\Columns\BadgeColumn::make('category')
                    ->colors([
                        'info' => 'technical',
                        'success' => 'semantic',
                        'warning' => 'architectural',
                        'danger' => 'offsite',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'technical' => 'Technical',
                        'semantic' => 'Semantic',
                        'architectural' => 'Architectural',
                        'offsite' => 'Off-site',
                        default => $state,
                    }),

                Tables\Columns\BadgeColumn::make('subcategory')
                    ->color('gray')
                    ->formatStateUsing(fn (?string $state): string => $state ? str_replace('_', ' ', ucwords($state, '_')) : '-'),

                Tables\Columns\BadgeColumn::make('priority')
                    ->colors([
                        'danger' => 'critical',
                        'warning' => fn ($state) => in_array($state, ['high', 'medium']),
                        'success' => 'low',
                    ])
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),

                Tables\Columns\TextColumn::make('order')
                    ->label('Order')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('order', 'asc')
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->options([
                        'technical' => 'Technical',
                        'semantic' => 'Semantic',
                        'architectural' => 'Architectural',
                        'offsite' => 'Off-site',
                    ])
                    ->multiple(),

                Tables\Filters\SelectFilter::make('priority')
                    ->options([
                        'critical' => 'Critical',
                        'high' => 'High',
                        'medium' => 'Medium',
                        'low' => 'Low',
                    ])
                    ->multiple(),

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->trueLabel('Active only')
                    ->falseLabel('Inactive only')
                    ->native(false),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('activate')
                        ->label('Activate')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['is_active' => true])),

                    Tables\Actions\BulkAction::make('deactivate')
                        ->label('Deactivate')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->action(fn ($records) => $records->each->update(['is_active' => false])),

                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->reorderable('order');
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
            'index' => Pages\ListSeoKnowledgeBases::route('/'),
            'create' => Pages\CreateSeoKnowledgeBase::route('/create'),
            'edit' => Pages\EditSeoKnowledgeBase::route('/{record}/edit'),
        ];
    }
}
