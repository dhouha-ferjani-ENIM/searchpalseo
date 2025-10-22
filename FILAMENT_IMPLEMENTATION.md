# Filament PHP Implementation Guide for SearchPal

## Overview

Filament PHP v3 will be used to rapidly build the admin interface for SearchPal. This guide covers the complete implementation strategy for using Filament with multi-tenancy, custom pages, and advanced features.

---

## Why Filament PHP?

### Benefits for SearchPal

✅ **Rapid Development:** Pre-built CRUD interfaces save 70% development time
✅ **Beautiful UI:** Modern, responsive design out of the box
✅ **Livewire Integration:** Real-time updates without JavaScript
✅ **Multi-tenancy Support:** Built-in tenant awareness
✅ **Extensible:** Easy to customize and extend
✅ **Form Builder:** Complex forms with validation
✅ **Table Builder:** Advanced tables with filters, sorting, search
✅ **Dashboard Widgets:** Real-time metrics and charts
✅ **Actions:** Reusable action buttons
✅ **Notifications:** Toast notifications system

---

## Installation & Setup

### Step 1: Install Filament

```bash
composer require filament/filament:"^3.0"

# Install Filament Panel
php artisan filament:install --panels

# Create admin user
php artisan make:filament-user
```

### Step 2: Configure Filament for Multi-Tenancy

**app/Providers/Filament/AdminPanelProvider.php:**
```php
<?php

namespace App\Providers\Filament;

use App\Filament\Pages;
use App\Filament\Resources;
use App\Filament\Widgets;
use App\Models\Tenant;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->registration() // Optional: allow user registration
            ->passwordReset()
            ->emailVerification()
            ->profile()
            ->colors([
                'primary' => Color::Blue,
                'success' => Color::Green,
                'warning' => Color::Orange,
                'danger' => Color::Red,
            ])
            ->font('Inter')
            ->favicon(asset('images/favicon.png'))

            // Multi-tenancy
            ->tenant(Tenant::class)
            ->tenantProfile(Pages\EditTenantProfile::class)
            ->tenantRegistration(Pages\RegisterTenant::class)

            // Resources (auto-discovery)
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')

            // Pages
            ->pages([
                Pages\Dashboard::class,
                Pages\WebsiteOverview::class,
                Pages\AuditReport::class,
                Pages\ActionItems::class,
                Pages\ContentSuggestions::class,
                Pages\Settings::class,
            ])

            // Widgets
            ->widgets([
                Widgets\SeoHealthScoreWidget::class,
                Widgets\RecentIssuesWidget::class,
                Widgets\TrafficTrendsWidget::class,
                Widgets\RankingChangesWidget::class,
                Widgets\ActionItemsStatsWidget::class,
            ])

            // Navigation groups
            ->navigationGroups([
                NavigationGroup::make('Websites')
                    ->icon('heroicon-o-globe-alt'),
                NavigationGroup::make('SEO Analysis')
                    ->icon('heroicon-o-chart-bar')
                    ->collapsed(),
                NavigationGroup::make('Content')
                    ->icon('heroicon-o-document-text')
                    ->collapsed(),
                NavigationGroup::make('Integrations')
                    ->icon('heroicon-o-puzzle-piece')
                    ->collapsed(),
                NavigationGroup::make('Settings')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->collapsed(),
            ])

            // Middleware
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                InitializeTenancyByDomain::class,
                PreventAccessFromCentralDomains::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])

            // Branding (can be dynamic per tenant)
            ->brandName(fn () => tenant()?->name ?? 'SearchPal')
            ->brandLogo(fn () => tenant()?->branding['logo'] ?? asset('images/logo.svg'))
            ->brandLogoHeight('2rem')
            ->colors(fn () => [
                'primary' => tenant()?->branding['primary_color'] ?? Color::Blue,
            ])

            // Dark mode
            ->darkMode(true)

            // Global search
            ->globalSearch(true)
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])

            // SPA mode for better performance
            ->spa();
    }
}
```

---

## Core Resources

### 1. Website Resource

**app/Filament/Resources/WebsiteResource.php:**
```php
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
use Filament\Infolists;
use Filament\Infolists\Infolist;

class WebsiteResource extends Resource
{
    protected static ?string $model = Website::class;
    protected static ?string $navigationIcon = 'heroicon-o-globe-alt';
    protected static ?string $navigationGroup = 'Websites';
    protected static ?int $navigationSort = 1;
    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Website Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, callable $set) =>
                                $set('slug', Str::slug($state))
                            ),

                        Forms\Components\TextInput::make('url')
                            ->url()
                            ->required()
                            ->prefix('https://')
                            ->maxLength(255)
                            ->helperText('Enter your website URL without https://'),

                        Forms\Components\Select::make('type')
                            ->options([
                                'content' => 'Content Website',
                                'ecommerce' => 'E-commerce',
                            ])
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn ($state, callable $set) =>
                                $state === 'ecommerce'
                                    ? $set('enable_product_schema', true)
                                    : null
                            ),

                        Forms\Components\Select::make('default_language')
                            ->options([
                                'en' => 'English',
                                'de' => 'German',
                                'fr' => 'French',
                                'it' => 'Italian',
                                'es' => 'Spanish',
                                'nl' => 'Dutch',
                                'ar' => 'Arabic',
                            ])
                            ->default('en')
                            ->required(),

                        Forms\Components\Select::make('target_languages')
                            ->options([
                                'en' => 'English',
                                'de' => 'German',
                                'fr' => 'French',
                                'it' => 'Italian',
                                'es' => 'Spanish',
                                'nl' => 'Dutch',
                                'ar' => 'Arabic',
                            ])
                            ->multiple()
                            ->searchable(),
                    ])->columns(2),

                Forms\Components\Section::make('Sitemap & Crawling')
                    ->schema([
                        Forms\Components\TextInput::make('sitemap_url')
                            ->url()
                            ->prefix('https://')
                            ->helperText('Leave empty to auto-detect sitemap.xml'),

                        Forms\Components\Select::make('crawl_frequency')
                            ->options([
                                'hourly' => 'Every Hour',
                                'daily' => 'Daily',
                                'weekly' => 'Weekly',
                                'monthly' => 'Monthly',
                            ])
                            ->default('daily')
                            ->required(),

                        Forms\Components\Toggle::make('crawl_enabled')
                            ->default(true)
                            ->helperText('Enable automatic crawling'),
                    ])->columns(2),

                Forms\Components\Section::make('Integrations')
                    ->schema([
                        Forms\Components\TextInput::make('gsc_property_id')
                            ->label('Google Search Console Property ID')
                            ->helperText('Will be set after connecting GSC'),

                        Forms\Components\TextInput::make('ga4_property_id')
                            ->label('Google Analytics 4 Property ID')
                            ->helperText('Will be set after connecting GA4'),
                    ])
                    ->collapsed()
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('url')
                    ->searchable()
                    ->url(fn (Website $record) => $record->url, true)
                    ->color('primary')
                    ->icon('heroicon-m-arrow-top-right-on-square'),

                Tables\Columns\BadgeColumn::make('type')
                    ->colors([
                        'primary' => 'content',
                        'success' => 'ecommerce',
                    ])
                    ->icons([
                        'heroicon-o-document-text' => 'content',
                        'heroicon-o-shopping-cart' => 'ecommerce',
                    ]),

                Tables\Columns\TextColumn::make('seo_health_score')
                    ->label('SEO Score')
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state >= 80 => 'success',
                        $state >= 60 => 'warning',
                        default => 'danger',
                    })
                    ->formatStateUsing(fn (int $state) => $state . '%')
                    ->sortable(),

                Tables\Columns\TextColumn::make('pages_count')
                    ->counts('pages')
                    ->label('Pages')
                    ->sortable(),

                Tables\Columns\TextColumn::make('issues_count')
                    ->counts('issues')
                    ->label('Issues')
                    ->badge()
                    ->color('danger')
                    ->sortable(),

                Tables\Columns\IconColumn::make('gsc_connected')
                    ->label('GSC')
                    ->boolean()
                    ->getStateUsing(fn (Website $record) => !empty($record->gsc_property_id))
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),

                Tables\Columns\TextColumn::make('last_crawled_at')
                    ->dateTime()
                    ->sortable()
                    ->since(),

                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'success' => 'active',
                        'warning' => 'paused',
                        'danger' => 'archived',
                    ]),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'content' => 'Content',
                        'ecommerce' => 'E-commerce',
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'paused' => 'Paused',
                        'archived' => 'Archived',
                    ]),

                Tables\Filters\Filter::make('gsc_connected')
                    ->label('GSC Connected')
                    ->query(fn ($query) => $query->whereNotNull('gsc_property_id')),

                Tables\Filters\TernaryFilter::make('has_issues')
                    ->label('Has Issues')
                    ->queries(
                        true: fn ($query) => $query->has('issues'),
                        false: fn ($query) => $query->doesntHave('issues'),
                    ),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),

                    Tables\Actions\Action::make('crawl')
                        ->icon('heroicon-o-arrow-path')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(fn (Website $record) =>
                            dispatch(new \App\Jobs\CrawlWebsite($record))
                        )
                        ->successNotification(
                            Notification::make()
                                ->success()
                                ->title('Crawl started')
                                ->body('Website crawl has been queued.')
                        ),

                    Tables\Actions\Action::make('audit')
                        ->icon('heroicon-o-magnifying-glass')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->action(fn (Website $record) =>
                            dispatch(new \App\Jobs\RunAudit($record))
                        ),

                    Tables\Actions\DeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),

                    Tables\Actions\BulkAction::make('crawl_all')
                        ->label('Crawl Selected')
                        ->icon('heroicon-o-arrow-path')
                        ->requiresConfirmation()
                        ->action(function ($records) {
                            foreach ($records as $record) {
                                dispatch(new \App\Jobs\CrawlWebsite($record));
                            }
                        }),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Website Details')
                    ->schema([
                        Infolists\Components\TextEntry::make('name'),
                        Infolists\Components\TextEntry::make('url')
                            ->url(fn (Website $record) => $record->url, true),
                        Infolists\Components\TextEntry::make('type')
                            ->badge(),
                        Infolists\Components\TextEntry::make('seo_health_score')
                            ->badge()
                            ->formatStateUsing(fn ($state) => $state . '%'),
                    ])->columns(2),

                Infolists\Components\Section::make('Statistics')
                    ->schema([
                        Infolists\Components\TextEntry::make('pages_count')
                            ->label('Total Pages'),
                        Infolists\Components\TextEntry::make('issues_count')
                            ->label('Active Issues'),
                        Infolists\Components\TextEntry::make('last_crawled_at')
                            ->dateTime(),
                    ])->columns(3),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\PagesRelationManager::class,
            RelationManagers\AuditsRelationManager::class,
            RelationManagers\IntegrationsRelationManager::class,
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

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }
}
```

### 2. Page Resource

**app/Filament/Resources/PageResource.php:**
```php
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PageResource\Pages;
use App\Models\Page;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-duplicate';
    protected static ?string $navigationGroup = 'Websites';
    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('website.name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('url')
                    ->searchable()
                    ->limit(50)
                    ->url(fn (Page $record) => $record->url, true)
                    ->color('primary'),

                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->limit(40),

                Tables\Columns\TextColumn::make('page_type')
                    ->badge()
                    ->colors([
                        'primary' => 'homepage',
                        'success' => 'product',
                        'warning' => 'category',
                        'info' => 'blog',
                    ]),

                Tables\Columns\TextColumn::make('seo_score')
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state >= 80 => 'success',
                        $state >= 60 => 'warning',
                        default => 'danger',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('word_count')
                    ->sortable()
                    ->alignEnd(),

                Tables\Columns\TextColumn::make('status_code')
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state >= 200 && $state < 300 => 'success',
                        $state >= 300 && $state < 400 => 'warning',
                        default => 'danger',
                    }),

                Tables\Columns\TextColumn::make('last_crawled_at')
                    ->dateTime()
                    ->sortable()
                    ->since(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('website')
                    ->relationship('website', 'name'),

                Tables\Filters\SelectFilter::make('page_type')
                    ->options([
                        'homepage' => 'Homepage',
                        'product' => 'Product',
                        'category' => 'Category',
                        'blog' => 'Blog',
                        'other' => 'Other',
                    ]),

                Tables\Filters\Filter::make('low_score')
                    ->label('Low SEO Score (<60)')
                    ->query(fn ($query) => $query->where('seo_score', '<', 60)),

                Tables\Filters\Filter::make('missing_meta')
                    ->label('Missing Meta Description')
                    ->query(fn ($query) => $query->whereNull('meta_description')),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),

                Tables\Actions\Action::make('analyze')
                    ->icon('heroicon-o-sparkles')
                    ->color('warning')
                    ->action(fn (Page $record) =>
                        dispatch(new \App\Jobs\AnalyzePage($record))
                    ),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('last_crawled_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPages::route('/'),
            'view' => Pages\ViewPage::route('/{record}'),
        ];
    }
}
```

### 3. Action Items Resource

**app/Filament/Resources/ActionItemResource.php:**
```php
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ActionItemResource\Pages;
use App\Models\ActionItem;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ActionItemResource extends Resource
{
    protected static ?string $model = ActionItem::class;
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $navigationGroup = 'SEO Analysis';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('website_id')
                    ->relationship('website', 'name')
                    ->required()
                    ->live(),

                Forms\Components\Select::make('page_id')
                    ->relationship('page', 'url')
                    ->searchable()
                    ->preload(),

                Forms\Components\TextInput::make('title')
                    ->required()
                    ->maxLength(255),

                Forms\Components\Textarea::make('description')
                    ->required()
                    ->rows(3),

                Forms\Components\Select::make('category')
                    ->options([
                        'content' => 'Content',
                        'technical' => 'Technical SEO',
                        'schema' => 'Schema Markup',
                        'links' => 'Link Building',
                    ])
                    ->required(),

                Forms\Components\Select::make('priority')
                    ->options([
                        'high' => 'High',
                        'medium' => 'Medium',
                        'low' => 'Low',
                    ])
                    ->default('medium')
                    ->required(),

                Forms\Components\DatePicker::make('due_date'),

                Forms\Components\Select::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'in_progress' => 'In Progress',
                        'completed' => 'Completed',
                        'dismissed' => 'Dismissed',
                    ])
                    ->default('pending')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('website.name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('category')
                    ->colors([
                        'primary' => 'content',
                        'warning' => 'technical',
                        'success' => 'schema',
                        'info' => 'links',
                    ]),

                Tables\Columns\BadgeColumn::make('priority')
                    ->colors([
                        'danger' => 'high',
                        'warning' => 'medium',
                        'success' => 'low',
                    ])
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'gray' => 'pending',
                        'warning' => 'in_progress',
                        'success' => 'completed',
                        'danger' => 'dismissed',
                    ])
                    ->sortable(),

                Tables\Columns\TextColumn::make('due_date')
                    ->date()
                    ->sortable()
                    ->color(fn (ActionItem $record) =>
                        $record->due_date && $record->due_date->isPast() && $record->status !== 'completed'
                            ? 'danger'
                            : null
                    ),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->since()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('website')
                    ->relationship('website', 'name'),

                Tables\Filters\SelectFilter::make('category'),

                Tables\Filters\SelectFilter::make('priority'),

                Tables\Filters\SelectFilter::make('status')
                    ->default('pending'),

                Tables\Filters\Filter::make('overdue')
                    ->query(fn ($query) => $query
                        ->where('status', '!=', 'completed')
                        ->where('due_date', '<', now())
                    ),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),

                    Tables\Actions\Action::make('complete')
                        ->icon('heroicon-o-check')
                        ->color('success')
                        ->visible(fn (ActionItem $record) => $record->status !== 'completed')
                        ->requiresConfirmation()
                        ->action(function (ActionItem $record) {
                            $record->update([
                                'status' => 'completed',
                                'completed_at' => now(),
                            ]);
                        }),

                    Tables\Actions\DeleteAction::make(),
                ]),
            ])
            ->defaultSort('priority', 'desc')
            ->defaultSort('due_date', 'asc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActionItems::route('/'),
            'create' => Pages\CreateActionItem::route('/create'),
            'view' => Pages\ViewActionItem::route('/{record}'),
            'edit' => Pages\EditActionItem::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('status', 'pending')->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
```

---

## Custom Pages

### 1. Dashboard

**app/Filament/Pages/Dashboard.php:**
```php
<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';
    protected static string $view = 'filament.pages.dashboard';

    public function getWidgets(): array
    {
        return [
            \App\Filament\Widgets\SeoHealthScoreWidget::class,
            \App\Filament\Widgets\WebsitesOverviewWidget::class,
            \App\Filament\Widgets\RecentIssuesWidget::class,
            \App\Filament\Widgets\TrafficTrendsChart::class,
            \App\Filament\Widgets\ActionItemsStatsWidget::class,
            \App\Filament\Widgets\RankingChangesWidget::class,
        ];
    }

    public function getColumns(): int|string|array
    {
        return [
            'md' => 2,
            'xl' => 3,
        ];
    }
}
```

### 2. Website Overview Page

**app/Filament/Pages/WebsiteOverview.php:**
```php
<?php

namespace App\Filament\Pages;

use App\Models\Website;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Pages\Page;

class WebsiteOverview extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationGroup = 'SEO Analysis';
    protected static string $view = 'filament.pages.website-overview';

    public ?array $data = [];
    public ?Website $selectedWebsite = null;

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('website_id')
                    ->label('Select Website')
                    ->options(Website::pluck('name', 'id'))
                    ->live()
                    ->afterStateUpdated(function ($state) {
                        $this->selectedWebsite = Website::find($state);
                    }),
            ])
            ->statePath('data');
    }

    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Widgets\WebsiteSeoScoreWidget::class,
            \App\Filament\Widgets\WebsiteIssuesWidget::class,
            \App\Filament\Widgets\WebsitePagesWidget::class,
        ];
    }
}
```

---

## Widgets

### 1. SEO Health Score Widget

**app/Filament/Widgets/SeoHealthScoreWidget.php:**
```php
<?php

namespace App\Filament\Widgets;

use App\Models\Website;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SeoHealthScoreWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $websites = Website::all();

        $avgScore = $websites->avg('seo_health_score');
        $totalIssues = $websites->sum('issues_count');
        $totalPages = $websites->sum('pages_count');

        return [
            Stat::make('Average SEO Score', number_format($avgScore, 1) . '%')
                ->description($this->getScoreDescription($avgScore))
                ->descriptionIcon($avgScore >= 70 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($avgScore >= 80 ? 'success' : ($avgScore >= 60 ? 'warning' : 'danger'))
                ->chart([65, 70, 68, 72, 75, 78, $avgScore]),

            Stat::make('Active Issues', $totalIssues)
                ->description('Across all websites')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('danger')
                ->url(route('filament.admin.resources.issues.index')),

            Stat::make('Total Pages', number_format($totalPages))
                ->description('Being monitored')
                ->descriptionIcon('heroicon-m-document-duplicate')
                ->color('primary'),
        ];
    }

    protected function getScoreDescription(float $score): string
    {
        return match (true) {
            $score >= 80 => 'Excellent performance',
            $score >= 60 => 'Good, room for improvement',
            default => 'Needs attention',
        };
    }
}
```

### 2. Traffic Trends Chart

**app/Filament/Widgets/TrafficTrendsChart.php:**
```php
<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class TrafficTrendsChart extends ChartWidget
{
    protected static ?string $heading = 'Traffic Trends';
    protected static ?int $sort = 2;

    protected function getData(): array
    {
        // This would pull from Google Analytics API
        // For now, using sample data

        return [
            'datasets' => [
                [
                    'label' => 'Organic Traffic',
                    'data' => [1200, 1450, 1350, 1600, 1700, 1850, 2000],
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.1)',
                ],
                [
                    'label' => 'Total Traffic',
                    'data' => [2000, 2200, 2100, 2400, 2600, 2750, 2900],
                    'borderColor' => '#3b82f6',
                    'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
                ],
            ],
            'labels' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                ],
            ],
        ];
    }
}
```

---

## Advanced Features

### 1. Bulk Actions

**Custom Bulk Action Example:**
```php
Tables\Actions\BulkAction::make('generateReports')
    ->label('Generate SEO Reports')
    ->icon('heroicon-o-document-arrow-down')
    ->requiresConfirmation()
    ->form([
        Forms\Components\Select::make('report_type')
            ->options([
                'technical' => 'Technical SEO',
                'content' => 'Content Analysis',
                'full' => 'Full Report',
            ])
            ->required(),

        Forms\Components\Toggle::make('include_recommendations')
            ->label('Include Recommendations')
            ->default(true),
    ])
    ->action(function (Collection $records, array $data) {
        foreach ($records as $record) {
            dispatch(new GenerateReport($record, $data));
        }

        Notification::make()
            ->success()
            ->title('Reports queued')
            ->body(count($records) . ' reports are being generated.')
            ->send();
    })
    ->deselectRecordsAfterCompletion();
```

### 2. Global Search

**Make models globally searchable:**

**app/Models/Website.php:**
```php
use Filament\Facades\Filament;

public static function getGlobalSearchResultTitle(Model $record): string
{
    return $record->name;
}

public static function getGloballySearchableAttributes(): array
{
    return ['name', 'url'];
}

public static function getGlobalSearchResultDetails(Model $record): array
{
    return [
        'URL' => $record->url,
        'Score' => $record->seo_health_score . '%',
    ];
}

public static function getGlobalSearchResultUrl(Model $record): string
{
    return WebsiteResource::getUrl('view', ['record' => $record]);
}
```

### 3. Custom Actions

**app/Filament/Actions/RunAuditAction.php:**
```php
<?php

namespace App\Filament\Actions;

use App\Jobs\RunWebsiteAudit;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class RunAuditAction extends Action
{
    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'runAudit')
            ->label('Run SEO Audit')
            ->icon('heroicon-o-magnifying-glass-circle')
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading('Run SEO Audit')
            ->modalDescription('This will analyze your website for SEO issues and generate recommendations.')
            ->modalSubmitActionLabel('Start Audit')
            ->action(function (array $arguments) {
                $website = $arguments['website'];

                dispatch(new RunWebsiteAudit($website));

                Notification::make()
                    ->success()
                    ->title('Audit started')
                    ->body('The SEO audit has been queued and will complete shortly.')
                    ->send();
            });
    }
}
```

---

## Multi-language Support in Filament

### Translation Files

**lang/en/filament.php:**
```php
<?php

return [
    'resources' => [
        'website' => [
            'label' => 'Website',
            'plural' => 'Websites',
            'navigation' => 'Websites',
        ],
        // ... more translations
    ],
];
```

**Use in resources:**
```php
protected static ?string $label = null;

public static function getLabel(): string
{
    return __('filament.resources.website.label');
}

public static function getPluralLabel(): string
{
    return __('filament.resources.website.plural');
}
```

---

## Performance Optimization

### 1. Eager Loading

```php
public static function getEloquentQuery(): Builder
{
    return parent::getEloquentQuery()
        ->with(['website', 'issues', 'pages']);
}
```

### 2. Query Optimization

```php
public static function table(Table $table): Table
{
    return $table
        ->query(
            Website::query()
                ->withCount(['pages', 'issues'])
                ->latest()
        );
}
```

### 3. Caching

```php
protected function getStats(): array
{
    return Cache::remember('dashboard-stats', 300, function () {
        // Expensive queries here
    });
}
```

---

## Summary

Filament PHP provides:
- ✅ **80% faster development** compared to building admin from scratch
- ✅ **Beautiful, responsive UI** out of the box
- ✅ **Multi-tenancy ready** with built-in support
- ✅ **Extensible** for custom SearchPal features
- ✅ **Performance optimized** with Livewire
- ✅ **Easy to maintain** with clear structure

This implementation guide provides everything needed to build SearchPal's admin interface rapidly while maintaining flexibility for custom features.
