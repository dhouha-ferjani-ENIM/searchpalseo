# Stancl Multi-Database WITHOUT Subdomains (Then Adding Later)

## 🎯 The Strategy: Database Isolation + Session-Based Routing

This approach gives you:
- ✅ **Strong data isolation** from day 1 (separate databases)
- ✅ **No subdomain complexity** initially
- ✅ **Easy migration** to custom domains later
- ✅ **Enterprise-ready architecture** from the start

---

## How It Works

### Phase 1: Multi-Database with Session-Based Tenant Identification

Users access: `app.searchpal.com` → Switch workspaces → Stancl routes to correct database

**Tenant Identification Flow:**
```
1. User logs in → app.searchpal.com
2. User selects workspace from dropdown
3. Session stores: current_tenant_id
4. Middleware identifies tenant from session
5. Stancl switches to tenant's database
6. User sees only their tenant's data
```

### Phase 2: Add Custom Domains (Later)

Same tenants, just add domain routing:
```
1. Tenant requests custom domain: agency.com
2. They verify DNS ownership
3. Point domain to your server
4. Stancl automatically routes by domain
5. agency.com → Tenant's database
```

---

## Implementation

### 1. Install Stancl with Custom Tenant Identification

```bash
composer require stancl/tenancy
php artisan tenancy:install
```

### 2. Create Custom Tenant Identifier

**app/TenantIdentification/SessionTenantResolver.php:**
```php
<?php

namespace App\TenantIdentification;

use Stancl\Tenancy\Contracts\TenantResolver;
use Stancl\Tenancy\Contracts\Tenant;
use Stancl\Tenancy\Resolvers\Contracts\CachedTenantResolver;

class SessionTenantResolver implements TenantResolver, CachedTenantResolver
{
    public static $cache = [];
    public static $cacheKey = 'tenant_id';

    public function resolve(...$args): Tenant
    {
        // First check if tenant is already resolved in this request
        if (isset(static::$cache[static::$cacheKey])) {
            return static::$cache[static::$cacheKey];
        }

        // Get tenant ID from session
        $tenantId = session('current_tenant_id');

        if (!$tenantId) {
            // Fallback to user's current_tenant_id
            $tenantId = auth()->user()?->current_tenant_id;
        }

        if (!$tenantId) {
            throw new \Exception('No tenant selected');
        }

        $tenant = tenancy()->find($tenantId);

        if (!$tenant) {
            throw new \Exception('Tenant not found');
        }

        // Cache for this request
        static::$cache[static::$cacheKey] = $tenant;

        return $tenant;
    }

    public function __invoke(...$args): Tenant
    {
        return $this->resolve(...$args);
    }
}
```

### 3. Configure Tenancy to Use Session Resolver

**config/tenancy.php:**
```php
<?php

return [
    'tenant_model' => \App\Models\Tenant::class,

    'id_generator' => \Stancl\Tenancy\UUIDGenerator::class,

    // Start with session-based identification
    'bootstrappers' => [
        Stancl\Tenancy\Bootstrappers\DatabaseTenancyBootstrapper::class,
        Stancl\Tenancy\Bootstrappers\CacheTenancyBootstrapper::class,
        Stancl\Tenancy\Bootstrappers\FilesystemTenancyBootstrapper::class,
        Stancl\Tenancy\Bootstrappers\QueueTenancyBootstrapper::class,
    ],

    'database' => [
        'prefix' => 'searchpal_tenant_',
        'suffix' => '',
        'template_tenant_connection' => null,
    ],

    // We'll handle tenant identification in middleware
    // Not using domain-based routing yet
    'domain_model' => \App\Models\Domain::class,

    'central_domains' => [
        'app.searchpal.com',
        'localhost',
    ],
];
```

### 4. Create Middleware for Session-Based Routing

**app/Http/Middleware/InitializeTenancyBySession.php:**
```php
<?php

namespace App\Http\Middleware;

use App\TenantIdentification\SessionTenantResolver;
use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Tenancy;

class InitializeTenancyBySession
{
    protected $tenancy;
    protected $resolver;

    public function __construct(Tenancy $tenancy, SessionTenantResolver $resolver)
    {
        $this->tenancy = $tenancy;
        $this->resolver = $resolver;
    }

    public function handle(Request $request, Closure $next)
    {
        // Skip if already initialized
        if ($this->tenancy->initialized) {
            return $next($request);
        }

        try {
            // Resolve tenant from session
            $tenant = $this->resolver->resolve();

            // Initialize tenancy (switches database connection)
            $this->tenancy->initialize($tenant);
        } catch (\Exception $e) {
            // If no tenant selected, redirect to workspace selector
            if ($request->user() && !$request->is('select-workspace')) {
                return redirect()->route('tenant.select');
            }
        }

        return $next($request);
    }
}
```

### 5. Set Up Routes

**routes/web.php:**
```php
<?php

use Illuminate\Support\Facades\Route;

// Public routes (no tenant)
Route::get('/', function () {
    return view('welcome');
});

// Auth routes (no tenant required)
Route::middleware('guest')->group(function () {
    // Login, register, etc.
});

// Workspace selection (authenticated but no tenant yet)
Route::middleware('auth')->group(function () {
    Route::get('/select-workspace', [TenantController::class, 'select'])
        ->name('tenant.select');

    Route::post('/switch-workspace/{tenant}', [TenantController::class, 'switch'])
        ->name('tenant.switch');
});

// Tenant-scoped routes
Route::middleware([
    'web',
    'auth',
    \App\Http\Middleware\InitializeTenancyBySession::class,
])->group(function () {
    // All your app routes here
    // Filament admin panel
    // API routes
    // Everything that needs tenant context
});
```

### 6. Workspace Switcher

**app/Http/Controllers/TenantController.php:**
```php
<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\Request;

class TenantController extends Controller
{
    public function select()
    {
        $tenants = auth()->user()->tenants;

        // If user has only one tenant, auto-select it
        if ($tenants->count() === 1) {
            return $this->switch($tenants->first());
        }

        return view('tenant.select', compact('tenants'));
    }

    public function switch(Tenant $tenant)
    {
        // Verify user has access
        if (!auth()->user()->tenants->contains($tenant)) {
            abort(403, 'You do not have access to this workspace');
        }

        // Store in session
        session(['current_tenant_id' => $tenant->id]);

        // Update user's default tenant
        auth()->user()->update(['current_tenant_id' => $tenant->id]);

        // Initialize tenancy for this request
        tenancy()->initialize($tenant);

        return redirect()->route('filament.admin.pages.dashboard');
    }
}
```

**resources/views/tenant/select.blade.php:**
```blade
<div class="min-h-screen bg-gray-100 flex items-center justify-center">
    <div class="max-w-4xl w-full px-4">
        <h1 class="text-3xl font-bold text-center mb-8">Select Workspace</h1>

        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach($tenants as $tenant)
                <a href="{{ route('tenant.switch', $tenant) }}"
                   class="block p-6 bg-white rounded-lg shadow hover:shadow-lg transition">
                    <h2 class="text-xl font-semibold mb-2">{{ $tenant->name }}</h2>
                    <p class="text-gray-600 text-sm">{{ ucfirst($tenant->plan) }} Plan</p>
                    <p class="text-gray-500 text-xs mt-2">
                        {{ $tenant->websites()->count() }} websites
                    </p>
                </a>
            @endforeach
        </div>

        <div class="text-center mt-8">
            <a href="{{ route('tenant.create') }}" class="text-blue-600 hover:underline">
                + Create New Workspace
            </a>
        </div>
    </div>
</div>
```

### 7. Current Workspace Indicator in Filament

**app/Providers/Filament/AdminPanelProvider.php:**
```php
<?php

namespace App\Providers\Filament;

use Filament\Navigation\MenuItem;
use Filament\Panel;
use Filament\PanelProvider;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->middleware([
                \App\Http\Middleware\InitializeTenancyBySession::class,
            ])

            // Show current workspace in user menu
            ->userMenuItems([
                'workspace' => MenuItem::make()
                    ->label(fn () => 'Workspace: ' . tenant('name'))
                    ->icon('heroicon-o-building-office-2')
                    ->url(fn () => route('tenant.select'))
                    ->sort(-1),
            ])

            // ... rest of config
            ;
    }
}
```

---

## Migration to Custom Domains (Later)

### How Simple Is It?

**Complexity: 🟢 VERY SIMPLE** (1-2 days of work)

### Step 1: Add Domain Model (Already exists in Stancl)

Stancl already has a `domains` table. You just need to:

```php
// When tenant requests custom domain
$tenant->domains()->create([
    'domain' => 'agency.com',
]);
```

### Step 2: Update Middleware

**Switch from session to domain-based routing:**

```php
// config/tenancy.php - Just change one line!

// BEFORE (Session-based):
'bootstrappers' => [
    // ... your bootstrappers
],

// AFTER (Domain-based):
'bootstrappers' => [
    // ... same bootstrappers
],

// Just update routes to use InitializeTenancyByDomain instead
```

**routes/web.php:**
```php
// BEFORE:
Route::middleware([
    'web',
    'auth',
    \App\Http\Middleware\InitializeTenancyBySession::class, // ← Old
])->group(function () {
    // ...
});

// AFTER:
Route::middleware([
    'web',
    \Stancl\Tenancy\Middleware\InitializeTenancyByDomain::class, // ← New
    \Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains::class,
])->group(function () {
    // ...
});
```

### Step 3: DNS & SSL Setup

This is the only "infrastructure" work:

1. **Wildcard DNS** (if using subdomains):
   ```
   *.searchpal.com → Your server IP
   ```

2. **Wildcard SSL** (Let's Encrypt via Forge):
   - Laravel Forge handles this automatically
   - Or use Cloudflare for free wildcard SSL

3. **Custom Domains** (per tenant):
   - Tenant adds CNAME: `agency.com → app.searchpal.com`
   - Tenant adds TXT record for verification
   - Your app verifies ownership
   - Issue SSL cert (Forge or Let's Encrypt)

### Step 4: Domain Verification Flow

**app/Actions/AddCustomDomain.php:**
```php
<?php

namespace App\Actions;

use App\Models\Tenant;

class AddCustomDomain
{
    public function execute(Tenant $tenant, string $domain): void
    {
        // 1. Generate verification token
        $verificationToken = "searchpal-verify-{$tenant->id}";

        // Store expected token
        $tenant->update([
            'domain_verification_token' => $verificationToken,
        ]);

        // 2. Instruct user to add TXT record
        // (via UI, show instructions)

        // 3. Verify DNS record exists
        if ($this->verifyDNS($domain, $verificationToken)) {
            // 4. Add domain to tenant
            $tenant->domains()->create([
                'domain' => $domain,
            ]);

            // 5. Request SSL certificate (via Forge API)
            $this->requestSSL($domain);

            // 6. Mark as verified
            $tenant->update([
                'custom_domain' => $domain,
                'domain_verified_at' => now(),
            ]);
        }
    }

    protected function verifyDNS(string $domain, string $expectedToken): bool
    {
        $records = dns_get_record($domain, DNS_TXT);

        return collect($records)->contains(fn($record) =>
            isset($record['txt']) && $record['txt'] === $expectedToken
        );
    }

    protected function requestSSL(string $domain): void
    {
        // If using Laravel Forge:
        // Use Forge API to add domain and request SSL

        // If using Certbot directly:
        // ssh into server and run certbot
    }
}
```

---

## Comparison: Session vs Domain Routing

| Aspect | Session-Based (Phase 1) | Domain-Based (Phase 2) |
|--------|------------------------|------------------------|
| **User Experience** | Click to switch workspace | Visit their custom domain |
| **URL** | `app.searchpal.com` | `agency.searchpal.com` or `agency.com` |
| **Code Change** | None | ~10 lines (middleware swap) |
| **Infrastructure** | 1 domain | Wildcard DNS + SSL |
| **Complexity** | 🟢 Simple | 🟡 Moderate |
| **White-Label** | ❌ Not possible | ✅ Full white-label |
| **Development Time** | 0 days (built-in) | 1-2 days |

---

## Migration Checklist (When Adding Domains)

### Preparation (1 day)

- [ ] Set up wildcard DNS: `*.searchpal.com`
- [ ] Configure wildcard SSL on Forge
- [ ] Test subdomain routing locally

### Code Changes (1 day)

- [ ] Keep `InitializeTenancyBySession` for fallback
- [ ] Add `InitializeTenancyByDomain` to routes
- [ ] Create domain verification UI in Filament
- [ ] Implement `AddCustomDomain` action
- [ ] Add SSL certificate automation
- [ ] Test domain routing

### Rollout (Gradual)

- [ ] Enable for test tenant first
- [ ] Verify everything works
- [ ] Offer to existing customers (optional)
- [ ] Make available for new sign-ups
- [ ] Keep session-based as fallback

---

## The Beauty of This Approach

### 1. **No Breaking Changes**

You can support BOTH simultaneously:
- Session-based: `app.searchpal.com` (always works)
- Domain-based: `agency.searchpal.com` or `agency.com` (when configured)

```php
// routes/web.php
Route::middleware([
    'web',
    \App\Http\Middleware\InitializeTenancyByDomainOrSession::class, // ← Both!
])->group(function () {
    // Works with both methods
});
```

**InitializeTenancyByDomainOrSession.php:**
```php
public function handle(Request $request, Closure $next)
{
    // Try domain first
    if ($this->isCustomDomain($request->getHost())) {
        return app(InitializeTenancyByDomain::class)->handle($request, $next);
    }

    // Fallback to session
    return app(InitializeTenancyBySession::class)->handle($request, $next);
}
```

### 2. **Database Structure Never Changes**

Whether you use session or domain routing, the database structure is identical:
- Separate databases per tenant ✅
- Data isolation ✅
- Performance ✅

### 3. **Gradual Rollout**

- Month 1-6: Everyone uses `app.searchpal.com`
- Month 6: Offer subdomains as "Pro" feature
- Month 12: Offer custom domains as "Agency" feature

---

## Cost Analysis

### Infrastructure Costs

**Session-Based Only:**
- Domain: $15/year (searchpal.com)
- SSL: Free (Let's Encrypt)
- **Total: $15/year**

**Adding Wildcard Subdomains:**
- Wildcard DNS: Free (included)
- Wildcard SSL: Free (Let's Encrypt)
- **Additional: $0**

**Adding Custom Domains:**
- SSL per domain: Free (Let's Encrypt)
- Laravel Forge: Handles automatically
- **Additional: $0**

### Development Costs

- Session-based setup: Included in Stancl
- Migration to domain-based: 1-2 days
- Domain verification system: 1 day
- SSL automation: 1 day (if manual, 0 if using Forge)

**Total migration effort: 2-4 days**

---

## Recommendation: Use Stancl from Day 1

### Why?

✅ **Strong data isolation** - Each tenant = separate database
✅ **Enterprise-ready** - Can handle large tenants easily
✅ **Scalable** - Move large tenants to dedicated servers
✅ **No migration needed** - Database structure stays the same
✅ **Easy domain addition** - Just swap middleware
✅ **Security** - Better isolation than single database
✅ **Backup strategy** - Can backup tenants individually
✅ **Compliance** - Easier to prove data isolation (GDPR, etc.)

### Downsides?

⚠️ **More databases** - But PostgreSQL handles this easily (1000+ DBs no problem)
⚠️ **Slightly more setup** - But well worth it for the benefits

---

## Final Answer to Your Question

### "How complicated would migrating to domains be?"

**Answer: 🟢 Very Easy (1-2 days)**

**What changes:**
- Swap middleware (10 lines of code)
- Add domain verification UI (1 day)
- Configure wildcard DNS (5 minutes)
- Configure wildcard SSL (automatic with Forge)

**What stays the same:**
- Database structure (zero changes)
- All your application code (zero changes)
- Models, jobs, services (zero changes)
- Filament resources (zero changes)

### My Recommendation

**Go with Stancl + Session-based routing from Day 1**

Why?
1. Database isolation benefits from the start
2. Only ~10% more work than Spatie
3. When you add domains, it's trivial
4. No migration headaches
5. Enterprise-ready architecture
6. You can offer subdomains/custom domains as premium features

**Timeline:**
- Day 1: Setup with session-based routing ✅
- Month 6: Add subdomain support (2 days) 📋
- Month 12: Add custom domain support (2 days) 📋

This gives you maximum flexibility with minimal migration pain! 🚀
