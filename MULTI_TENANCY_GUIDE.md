# Multi-Tenancy Implementation Guide for SearchPal

## Overview

SearchPal requires multi-tenancy to support team collaboration and white-label functionality. This guide compares available Laravel packages and provides implementation recommendations.

---

## Package Comparison

### 1. **Stancl/Tenancy (RECOMMENDED)**

**Repository:** https://github.com/archtechx/tenancy
**Documentation:** https://tenancyforlaravel.com/

**Type:** Database-per-tenant (can also do single-database)

**Pros:**
✅ Most mature and feature-rich Laravel tenancy package
✅ Automatic tenant identification (domain, subdomain, path)
✅ Excellent documentation and community
✅ Built-in support for multiple domains (perfect for white-label)
✅ Queue job scoping
✅ File storage scoping
✅ Database migrations per tenant
✅ Central domain management
✅ Filament PHP compatible
✅ Works with Livewire

**Cons:**
⚠️ More complex initial setup
⚠️ Database-per-tenant can be resource intensive at scale

**Best For:**
- White-label SaaS where agencies need custom domains
- Strong data isolation requirements
- Enterprise clients

### 2. **Spatie Laravel Multitenancy**

**Repository:** https://github.com/spatie/laravel-multitenancy
**Documentation:** https://spatie.be/docs/laravel-multitenancy/

**Type:** Flexible (supports multiple approaches)

**Pros:**
✅ From trusted Spatie (excellent Laravel packages)
✅ Simpler setup than Stancl
✅ Flexible architecture
✅ Good documentation
✅ Lightweight
✅ Works with Livewire and Filament

**Cons:**
⚠️ Less feature-rich than Stancl
⚠️ Requires more manual configuration for advanced features
⚠️ Smaller community

**Best For:**
- Simpler multi-tenant needs
- Single database with tenant_id column approach
- Faster initial development

### 3. **Manual Implementation (Single Database + tenant_id)**

**Type:** Single database with tenant scoping

**Pros:**
✅ Complete control
✅ Simplest database architecture
✅ Lower resource usage
✅ Easier backups

**Cons:**
⚠️ Manual implementation of all features
⚠️ Risk of data leakage if not careful
⚠️ No automatic domain management
⚠️ More development time

**Best For:**
- Very simple team features
- No white-label requirements
- Maximum simplicity

---

## Recommended Approach: **Stancl/Tenancy**

### Why Stancl?

For SearchPal's requirements, **Stancl/Tenancy** is the best choice because:

1. **White-label Support:** Agencies can have custom domains (agency.searchpal.com or their own domain)
2. **Data Isolation:** Each tenant's data in separate database
3. **Scalability:** Easy to move large tenants to dedicated servers
4. **Security:** Strong isolation between tenants
5. **Mature Package:** Battle-tested in production
6. **Filament Compatible:** Works seamlessly with Filament PHP

---

## Architecture Design

### Tenant Identification Strategy

```
Central Domain (app.searchpal.com):
- Main application
- User registration
- Tenant creation
- Billing management
- Central admin

Tenant Domains:
- Subdomain: agency-name.searchpal.com
- Custom Domain: seo.agency.com (white-label)
```

### Database Structure

```
Central Database (searchpal_central):
├── users
├── tenants
│   ├── id
│   ├── name (Agency Name)
│   ├── slug (URL-friendly identifier)
│   ├── domain (primary domain)
│   ├── custom_domain (white-label domain)
│   ├── plan (starter/professional/agency/enterprise)
│   ├── stripe_id
│   ├── trial_ends_at
│   ├── subscription_status
│   ├── white_label_enabled
│   ├── branding (JSON - logo, colors, etc.)
│   └── settings (JSON)
├── tenant_users (pivot table)
├── subscriptions (Stripe data)
└── domains

Tenant Databases (searchpal_tenant_{id}):
├── websites
├── pages
├── page_content
├── audits
├── audit_issues
├── action_items
├── keywords
├── keyword_rankings
├── integrations
├── sync_logs
├── content_suggestions
├── reports
├── team_members
└── activity_logs
```

---

## Implementation Steps

### Step 1: Install Stancl/Tenancy

```bash
composer require stancl/tenancy
php artisan tenancy:install
php artisan migrate
```

### Step 2: Configure Tenancy

**config/tenancy.php:**
```php
return [
    'tenant_model' => \App\Models\Tenant::class,
    'id_generator' => \Stancl\Tenancy\UUIDGenerator::class,

    'domain_model' => \App\Models\Domain::class,

    'central_domains' => [
        'app.searchpal.com',
        'localhost',
    ],

    'database' => [
        'prefix' => 'searchpal_tenant_',
        'suffix' => '',
    ],

    'redis' => [
        'prefix_base' => 'tenant',
        'prefixed_connections' => ['default'],
    ],

    'filesystem' => [
        'suffix_base' => 'tenant',
        'disks' => ['public', 's3'],
    ],

    'features' => [
        'tenant_routes' => true,
        'universal_routes' => false,
    ],
];
```

### Step 3: Create Tenant Model

**app/Models/Tenant.php:**
```php
<?php

namespace App\Models;

use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains;

    protected $casts = [
        'branding' => 'array',
        'settings' => 'array',
        'white_label_enabled' => 'boolean',
        'trial_ends_at' => 'datetime',
    ];

    public static function getCustomColumns(): array
    {
        return [
            'id',
            'name',
            'slug',
            'plan',
            'stripe_id',
            'trial_ends_at',
            'subscription_status',
            'white_label_enabled',
            'branding',
            'settings',
        ];
    }

    // Relationships
    public function users()
    {
        return $this->belongsToMany(User::class, 'tenant_users')
            ->withPivot('role')
            ->withTimestamps();
    }

    // Helper methods
    public function isOnTrial(): bool
    {
        return $this->trial_ends_at && $this->trial_ends_at->isFuture();
    }

    public function hasFeature(string $feature): bool
    {
        $planFeatures = config("plans.{$this->plan}.features", []);
        return in_array($feature, $planFeatures);
    }

    public function websiteLimit(): int
    {
        return config("plans.{$this->plan}.limits.websites", 1);
    }
}
```

### Step 4: Configure Routes

**routes/tenant.php:**
```php
<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
])->group(function () {
    // Filament Admin Panel (tenant-specific)
    Route::get('/', function () {
        return redirect('/admin');
    });

    // All tenant-specific routes here
    // Filament will automatically work within tenant context
});
```

**routes/web.php (Central App):**
```php
<?php

use Illuminate\Support\Facades\Route;

// Landing page, pricing, public pages
Route::get('/', function () {
    return view('welcome');
});

// Authentication routes
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create']);
    Route::post('/register', [RegisterController::class, 'store']);
    Route::get('/login', [LoginController::class, 'create']);
    Route::post('/login', [LoginController::class, 'store']);
});

// Central admin (for super admin)
Route::prefix('central')->middleware(['auth', 'superadmin'])->group(function () {
    // Manage all tenants
    // Billing overview
    // System monitoring
});
```

### Step 5: Tenant Creation Flow

**app/Actions/CreateTenant.php:**
```php
<?php

namespace App\Actions;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Str;

class CreateTenant
{
    public function execute(User $user, array $data): Tenant
    {
        // Create tenant
        $tenant = Tenant::create([
            'name' => $data['company_name'],
            'slug' => Str::slug($data['company_name']),
            'plan' => 'trial',
            'trial_ends_at' => now()->addDays(14),
            'subscription_status' => 'trialing',
            'white_label_enabled' => false,
            'branding' => [
                'logo' => null,
                'primary_color' => '#3B82F6',
                'secondary_color' => '#8B5CF6',
            ],
            'settings' => [
                'language' => $data['language'] ?? 'en',
                'timezone' => $data['timezone'] ?? 'UTC',
            ],
        ]);

        // Create default domain
        $tenant->domains()->create([
            'domain' => $tenant->slug . '.searchpal.com',
        ]);

        // Associate user with tenant
        $tenant->users()->attach($user->id, [
            'role' => 'owner',
        ]);

        // Run tenant migrations
        $tenant->run(function () {
            artisan()->call('migrate', [
                '--path' => 'database/migrations/tenant',
                '--force' => true,
            ]);
        });

        // Seed default data
        $this->seedTenantDefaults($tenant);

        return $tenant;
    }

    protected function seedTenantDefaults(Tenant $tenant): void
    {
        $tenant->run(function () {
            // Create default settings
            // Set up default notification preferences
            // Create sample data if needed
        });
    }
}
```

### Step 6: Tenant Switching Middleware

**app/Http/Middleware/EnsureTenantAccess.php:**
```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureTenantAccess
{
    public function handle(Request $request, Closure $next)
    {
        $tenant = tenant();

        if (!$tenant) {
            abort(404, 'Tenant not found');
        }

        // Check if user has access to this tenant
        if (!$request->user()->tenants->contains($tenant)) {
            abort(403, 'You do not have access to this workspace');
        }

        return $next($request);
    }
}
```

---

## Filament Integration

### Filament Admin Panel Configuration

**app/Providers/Filament/AdminPanelProvider.php:**
```php
<?php

namespace App\Providers\Filament;

use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->colors([
                'primary' => Color::Blue,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
                Widgets\SeoHealthWidget::class,
            ])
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
                // Tenant middleware
                InitializeTenancyByDomain::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->tenant(Tenant::class)
            ->tenantMiddleware([
                EnsureTenantAccess::class,
            ]);
    }
}
```

### Tenant-Aware Filament Resources

**app/Filament/Resources/WebsiteResource.php:**
```php
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WebsiteResource\Pages;
use App\Models\Website;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class WebsiteResource extends Resource
{
    protected static ?string $model = Website::class;
    protected static ?string $navigationIcon = 'heroicon-o-globe-alt';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('url')
                    ->url()
                    ->required(),
                Forms\Components\Select::make('type')
                    ->options([
                        'content' => 'Content Website',
                        'ecommerce' => 'E-commerce',
                    ])
                    ->required(),
                Forms\Components\TextInput::make('sitemap_url')
                    ->url(),
                Forms\Components\TagsInput::make('target_languages')
                    ->suggestions(['en', 'de', 'fr', 'it', 'es', 'nl', 'ar']),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('url')
                    ->searchable(),
                Tables\Columns\TextColumn::make('seo_health_score')
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state >= 80 => 'success',
                        $state >= 60 => 'warning',
                        default => 'danger',
                    }),
                Tables\Columns\TextColumn::make('status')
                    ->badge(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'content' => 'Content',
                        'ecommerce' => 'E-commerce',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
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
```

---

## White-Label Implementation

### Custom Domain Setup

**app/Actions/AddCustomDomain.php:**
```php
<?php

namespace App\Actions;

use App\Models\Tenant;

class AddCustomDomain
{
    public function execute(Tenant $tenant, string $domain): void
    {
        // Validate domain ownership
        $this->validateDomainOwnership($domain, $tenant);

        // Add domain to tenant
        $tenant->domains()->create([
            'domain' => $domain,
        ]);

        // Update tenant settings
        $tenant->update([
            'custom_domain' => $domain,
            'white_label_enabled' => true,
        ]);

        // Request SSL certificate (via Forge API or Let's Encrypt)
        $this->requestSSLCertificate($domain);
    }

    protected function validateDomainOwnership(string $domain, Tenant $tenant): void
    {
        // Check for TXT record: searchpal-verify={tenant_id}
        $records = dns_get_record($domain, DNS_TXT);

        $verified = collect($records)->contains(function ($record) use ($tenant) {
            return isset($record['txt']) &&
                   $record['txt'] === "searchpal-verify={$tenant->id}";
        });

        if (!$verified) {
            throw new \Exception('Domain ownership not verified');
        }
    }

    protected function requestSSLCertificate(string $domain): void
    {
        // Via Laravel Forge API or Let's Encrypt
        // This would be implemented based on your hosting setup
    }
}
```

### Branding Customization

**app/Filament/Pages/Branding.php:**
```php
<?php

namespace App\Filament\Pages;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Pages\Page;

class Branding extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-paint-brush';
    protected static string $view = 'filament.pages.branding';

    public ?array $data = [];

    public function mount(): void
    {
        $tenant = tenant();
        $this->form->fill([
            'logo' => $tenant->branding['logo'] ?? null,
            'primary_color' => $tenant->branding['primary_color'] ?? '#3B82F6',
            'secondary_color' => $tenant->branding['secondary_color'] ?? '#8B5CF6',
            'custom_domain' => $tenant->custom_domain,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\FileUpload::make('logo')
                    ->image()
                    ->maxSize(1024),
                Forms\Components\ColorPicker::make('primary_color'),
                Forms\Components\ColorPicker::make('secondary_color'),
                Forms\Components\TextInput::make('custom_domain')
                    ->url()
                    ->helperText('Add TXT record: searchpal-verify=' . tenant()->id),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $tenant = tenant();

        $tenant->update([
            'branding' => [
                'logo' => $this->data['logo'],
                'primary_color' => $this->data['primary_color'],
                'secondary_color' => $this->data['secondary_color'],
            ],
        ]);

        if ($this->data['custom_domain'] && $this->data['custom_domain'] !== $tenant->custom_domain) {
            app(AddCustomDomain::class)->execute($tenant, $this->data['custom_domain']);
        }

        $this->notify('success', 'Branding updated successfully');
    }
}
```

---

## Team Management

### Team Members Model

**app/Models/TeamMember.php (Tenant Database):**
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamMember extends Model
{
    protected $fillable = [
        'user_id',
        'role',
        'permissions',
        'invited_by',
        'invited_at',
        'joined_at',
    ];

    protected $casts = [
        'permissions' => 'array',
        'invited_at' => 'datetime',
        'joined_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        // This references central database user
        return $this->belongsTo(\App\Models\User::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'invited_by');
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissions ?? []);
    }
}
```

### Role-Based Permissions

**config/permissions.php:**
```php
<?php

return [
    'roles' => [
        'owner' => [
            'label' => 'Owner',
            'permissions' => ['*'], // All permissions
        ],
        'admin' => [
            'label' => 'Administrator',
            'permissions' => [
                'websites.view',
                'websites.create',
                'websites.edit',
                'websites.delete',
                'pages.view',
                'audits.view',
                'audits.run',
                'actions.view',
                'actions.complete',
                'reports.view',
                'reports.generate',
                'team.view',
                'team.invite',
            ],
        ],
        'editor' => [
            'label' => 'Editor',
            'permissions' => [
                'websites.view',
                'pages.view',
                'audits.view',
                'actions.view',
                'actions.complete',
                'reports.view',
            ],
        ],
        'viewer' => [
            'label' => 'Viewer',
            'permissions' => [
                'websites.view',
                'pages.view',
                'audits.view',
                'actions.view',
                'reports.view',
            ],
        ],
    ],
];
```

---

## Database Migrations

### Central Database Migration

**database/migrations/create_tenants_table.php:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('plan')->default('trial');
            $table->string('stripe_id')->nullable()->index();
            $table->timestamp('trial_ends_at')->nullable();
            $table->string('subscription_status')->default('trialing');
            $table->boolean('white_label_enabled')->default(false);
            $table->string('custom_domain')->nullable();
            $table->json('branding')->nullable();
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('domains', function (Blueprint $table) {
            $table->id();
            $table->string('domain')->unique();
            $table->string('tenant_id');
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
        });

        Schema::create('tenant_users', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('role')->default('member');
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->unique(['tenant_id', 'user_id']);
        });
    }
};
```

### Tenant Database Migrations

**database/migrations/tenant/create_websites_table.php:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('websites', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('url');
            $table->enum('type', ['content', 'ecommerce']);
            $table->string('sitemap_url')->nullable();
            $table->string('gsc_property_id')->nullable();
            $table->string('ga4_property_id')->nullable();
            $table->string('default_language')->default('en');
            $table->json('target_languages')->nullable();
            $table->string('crawl_frequency')->default('daily');
            $table->timestamp('last_crawled_at')->nullable();
            $table->integer('seo_health_score')->default(0);
            $table->enum('status', ['active', 'paused', 'archived'])->default('active');
            $table->timestamps();
            $table->softDeletes();
        });
    }
};
```

---

## Scaling Considerations

### When to Use Database-per-Tenant

**Use database-per-tenant when:**
- Strong data isolation required
- White-label with custom domains
- Large enterprise clients
- Compliance requirements (GDPR, HIPAA)

### When to Consider Single Database

**Consider single database when:**
- Smaller tenants (< 1000 each)
- Simple data structure
- Lower resource requirements
- Easier backups and maintenance

### Hybrid Approach

For SearchPal, consider hybrid:
- Small tenants: Single database with tenant_id
- Large agencies: Separate database
- Enterprise: Dedicated server + database

---

## Performance Optimization

### Connection Pooling

```php
// config/database.php
'connections' => [
    'tenant' => [
        'driver' => 'pgsql',
        'pool' => true,
        'pool_size' => 10,
    ],
],
```

### Caching Strategy

```php
// Tenant-specific cache
Cache::tags(["tenant:{$tenant->id}"])->remember('websites', 3600, function () {
    return Website::all();
});
```

### Queue Management

```php
// Tenant-aware jobs
class CrawlWebsite implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use \Stancl\Tenancy\Concerns\TenantAwareJob;

    public function __construct(
        public Website $website,
        public string $tenantId,
    ) {
        //
    }
}
```

---

## Testing

### Tenant Testing Helper

**tests/TenantTestCase.php:**
```php
<?php

namespace Tests;

use App\Models\Tenant;

abstract class TenantTestCase extends TestCase
{
    protected Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Test Tenant',
            'slug' => 'test-tenant',
        ]);

        $this->tenant->domains()->create([
            'domain' => 'test.searchpal.local',
        ]);

        $this->tenant->run(function () {
            $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);
        });
    }

    protected function tearDown(): void
    {
        $this->tenant->delete();
        parent::tearDown();
    }
}
```

---

## Summary

**Recommended Implementation:**
- **Package:** Stancl/Tenancy
- **Identification:** Domain-based (subdomain + custom domains)
- **Database:** Separate database per tenant
- **Admin:** Filament PHP with tenant scoping
- **White-label:** Custom domains + branding customization
- **Teams:** Role-based permissions with team management

This approach provides the best balance of features, security, and scalability for SearchPal's requirements.
