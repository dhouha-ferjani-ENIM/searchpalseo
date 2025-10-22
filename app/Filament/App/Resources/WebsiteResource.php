<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\WebsiteResource\Pages;
use App\Filament\App\Resources\WebsiteResource\RelationManagers;
use App\Jobs\AuditWebsiteJob;
use App\Models\Website;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class WebsiteResource extends Resource
{
    protected static ?string $model = Website::class;

    protected static ?string $navigationIcon = 'heroicon-o-globe-alt';

    protected static ?string $navigationGroup = 'SEO Management';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Basic Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Forms\Get $get, Forms\Set $set, ?string $state) {
                                if (!$get('slug') && $state) {
                                    $set('slug', \Illuminate\Support\Str::slug($state));
                                }
                            }),

                        Forms\Components\TextInput::make('url')
                            ->required()
                            ->url()
                            ->maxLength(500)
                            ->placeholder('https://example.com'),

                        Forms\Components\Select::make('type')
                            ->label('Platform Type')
                            ->options([
                                'wordpress' => 'WordPress',
                                'woocommerce' => 'WooCommerce',
                                'shopify' => 'Shopify',
                            ])
                            ->required()
                            ->live()
                            ->helperText('Select the platform your website is built on'),

                        Forms\Components\Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'paused' => 'Paused',
                                'archived' => 'Archived',
                            ])
                            ->default('active')
                            ->required(),

                        Forms\Components\Hidden::make('slug'),
                    ])->columns(2),

                Forms\Components\Section::make('Platform Connection')
                    ->schema([
                        // WordPress/WooCommerce REST API
                        Forms\Components\TextInput::make('wp_rest_url')
                            ->label('WordPress REST API URL')
                            ->url()
                            ->placeholder('https://example.com/wp-json/wp/v2')
                            ->helperText('Usually {your-site}/wp-json/wp/v2')
                            ->visible(fn (Forms\Get $get) => in_array($get('type'), ['wordpress', 'woocommerce'])),

                        Forms\Components\TextInput::make('wp_username')
                            ->label('WordPress Username')
                            ->helperText('Application password user (not regular password)')
                            ->visible(fn (Forms\Get $get) => in_array($get('type'), ['wordpress', 'woocommerce'])),

                        Forms\Components\TextInput::make('wp_app_password')
                            ->label('WordPress Application Password')
                            ->password()
                            ->revealable()
                            ->helperText('Generate in WordPress: Users → Your Profile → Application Passwords')
                            ->visible(fn (Forms\Get $get) => in_array($get('type'), ['wordpress', 'woocommerce'])),

                        // WooCommerce API
                        Forms\Components\TextInput::make('wc_consumer_key')
                            ->label('WooCommerce Consumer Key')
                            ->password()
                            ->revealable()
                            ->helperText('Generate in WooCommerce → Settings → Advanced → REST API')
                            ->visible(fn (Forms\Get $get) => $get('type') === 'woocommerce'),

                        Forms\Components\TextInput::make('wc_consumer_secret')
                            ->label('WooCommerce Consumer Secret')
                            ->password()
                            ->revealable()
                            ->visible(fn (Forms\Get $get) => $get('type') === 'woocommerce'),

                        // Shopify OAuth
                        Forms\Components\TextInput::make('shopify_store_url')
                            ->label('Shopify Store URL')
                            ->url()
                            ->placeholder('https://your-store.myshopify.com')
                            ->visible(fn (Forms\Get $get) => $get('type') === 'shopify'),

                        Forms\Components\TextInput::make('shopify_access_token')
                            ->label('Shopify Admin API Access Token')
                            ->password()
                            ->revealable()
                            ->helperText('Generate in Shopify Admin → Apps → Develop apps')
                            ->visible(fn (Forms\Get $get) => $get('type') === 'shopify'),
                    ])
                    ->columns(2)
                    ->collapsible()
                    ->description('Connect to your platform to enable automatic SEO analysis'),

                Forms\Components\Section::make('Business Context (RAG)')
                    ->schema([
                        Forms\Components\Textarea::make('business_context')
                            ->label('Business Description')
                            ->rows(3)
                            ->placeholder('Describe your business, products/services, industry, and what makes you unique...')
                            ->helperText('Help our AI understand your business better for personalized recommendations')
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('brand_voice')
                            ->label('Brand Voice & Tone')
                            ->rows(2)
                            ->placeholder('e.g., Professional yet friendly, Technical and authoritative, Casual and fun...')
                            ->helperText('How should your content sound? This helps AI generate content in your style'),

                        Forms\Components\Textarea::make('target_audience')
                            ->label('Target Audience')
                            ->rows(2)
                            ->placeholder('e.g., B2B SaaS companies, Fashion-conscious millennials, Small business owners...')
                            ->helperText('Who are you trying to reach? Demographics, interests, pain points'),

                        Forms\Components\Textarea::make('seo_goals')
                            ->label('SEO Goals & Priorities')
                            ->rows(2)
                            ->placeholder('e.g., Increase organic traffic by 50%, Rank for "best CRM software", Improve conversion rate...')
                            ->helperText('What are your specific SEO objectives?')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->description('Provide context about your business to get AI-powered recommendations tailored to your goals'),

                Forms\Components\Section::make('SEO Settings')
                    ->schema([
                        Forms\Components\TextInput::make('sitemap_url')
                            ->url()
                            ->maxLength(500),

                        Forms\Components\TextInput::make('robots_txt_url')
                            ->url()
                            ->maxLength(500),
                    ])->columns(2)->collapsible(),

                Forms\Components\Section::make('Crawl Settings')
                    ->schema([
                        Forms\Components\Toggle::make('crawl_enabled')
                            ->default(true),

                        Forms\Components\Select::make('crawl_frequency')
                            ->options([
                                'hourly' => 'Hourly',
                                'daily' => 'Daily',
                                'weekly' => 'Weekly',
                                'monthly' => 'Monthly',
                            ])
                            ->default('daily'),

                        Forms\Components\TextInput::make('max_pages_to_crawl')
                            ->numeric()
                            ->default(500),
                    ])->columns(3)->collapsible(),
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
                    ->limit(40),

                Tables\Columns\BadgeColumn::make('type')
                    ->label('Platform')
                    ->colors([
                        'info' => 'wordpress',
                        'success' => 'woocommerce',
                        'warning' => 'shopify',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'wordpress' => 'WordPress',
                        'woocommerce' => 'WooCommerce',
                        'shopify' => 'Shopify',
                        default => $state,
                    }),

                Tables\Columns\IconColumn::make('connection_verified')
                    ->label('Connected')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),

                Tables\Columns\BadgeColumn::make('audit_status')
                    ->label('Audit')
                    ->colors([
                        'gray' => 'pending',
                        'info' => 'running',
                        'success' => 'completed',
                        'danger' => 'failed',
                    ])
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),

                Tables\Columns\TextColumn::make('seo_health_score')
                    ->label('SEO Score')
                    ->sortable()
                    ->badge()
                    ->color(fn ($state) => match (true) {
                        $state >= 80 => 'success',
                        $state >= 60 => 'warning',
                        default => 'danger',
                    })
                    ->formatStateUsing(fn ($state) => $state ? $state . '%' : 'N/A'),

                Tables\Columns\TextColumn::make('total_pages_audited')
                    ->label('Pages')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => number_format($state ?? 0)),

                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'success' => 'active',
                        'warning' => 'paused',
                        'danger' => 'archived',
                    ]),

                Tables\Columns\TextColumn::make('last_audit_completed_at')
                    ->label('Last Audit')
                    ->dateTime()
                    ->sortable()
                    ->since(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\Action::make('run_audit')
                    ->label('Run Audit')
                    ->icon('heroicon-o-magnifying-glass')
                    ->color('info')
                    ->action(function (Website $record) {
                        AuditWebsiteJob::dispatch($record);

                        Notification::make()
                            ->success()
                            ->title('Audit Queued')
                            ->body('The audit has been queued and will start shortly.')
                            ->send();
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Run SEO Audit')
                    ->modalDescription('This will crawl and analyze your website for SEO issues. The process may take a few minutes.'),

                Tables\Actions\Action::make('generate_recommendations')
                    ->label('AI Recommendations')
                    ->icon('heroicon-o-light-bulb')
                    ->color('warning')
                    ->action(function (Website $record) {
                        $service = app(\App\Services\AI\SeoRecommendationService::class);
                        $result = $service->generateRecommendations($record);

                        if ($result['success']) {
                            Notification::make()
                                ->success()
                                ->title('Recommendations Generated')
                                ->body("Generated {$result['count']} AI-powered recommendations for your website.")
                                ->send();
                        } else {
                            Notification::make()
                                ->danger()
                                ->title('Generation Failed')
                                ->body($result['error'] ?? 'Failed to generate recommendations. Please try again.')
                                ->send();
                        }
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Generate AI Recommendations')
                    ->modalDescription('Our AI will analyze your website, SEO issues, and business context to generate personalized SEO recommendations. This may take a moment.'),

                Tables\Actions\EditAction::make(),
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
            RelationManagers\SeoIssuesRelationManager::class,
            RelationManagers\SeoRecommendationsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWebsites::route('/'),
            'create' => Pages\CreateWebsite::route('/create'),
            'edit' => Pages\EditWebsite::route('/{record}/edit'),
        ];
    }
}
