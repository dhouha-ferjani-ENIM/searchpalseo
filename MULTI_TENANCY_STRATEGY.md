# SearchPal Multi-Tenancy Strategy

## 🎯 Recommended Approach: Progressive Multi-Tenancy

Based on your requirements, here's the optimal strategy:

### **Phase 1 (MVP): Single Database + Spatie Laravel Multitenancy**
### **Phase 2 (Growth): Migrate to Stancl/Tenancy with Database-per-Tenant**

---

## Phase 1: MVP - Single Database Approach

### Why Start With Single Database?

✅ **Faster Development** - Simpler to implement and test
✅ **Lower Costs** - Single database, simpler infrastructure
✅ **Easier Debugging** - All data in one place
✅ **Simpler Backups** - One database to backup
✅ **Good for MVP** - Validate product-market fit first

### Package Choice: **Spatie Laravel Multitenancy**

Perfect for single-database multi-tenancy with easy migration path later.

---

## Implementation: Single Database Multi-Tenancy

### 1. Installation

```bash
composer require spatie/laravel-multitenancy
php artisan vendor:publish --tag=multitenancy-config
```

### 2. Database Schema

**Central Tables (not tenant-scoped):**
```sql
users
- id
- name
- email
- password
- current_tenant_id (which tenant they're currently viewing)
- created_at
- updated_at

tenants
- id
- name
- slug
- plan
- stripe_id
- trial_ends_at
- subscription_status
- settings (JSON)
- created_at
- updated_at

tenant_users (pivot)
- id
- tenant_id
- user_id
- role
- created_at
- updated_at
```

**Tenant-Scoped Tables (include tenant_id):**
```sql
websites
- id
- tenant_id  ← Added to every tenant table
- name
- url
- ... (rest of fields)

pages
- id
- tenant_id  ← Added
- website_id
- url
- ... (rest of fields)

audits, action_items, keywords, etc.
- All include tenant_id column
```

### 3. Tenant Model

**app/Models/Tenant.php:**
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Multitenancy\Models\Concerns\UsesTenantModel;
use Spatie\Multitenancy\Models\Tenant as SpatieTenant;

class Tenant extends SpatieTenant
{
    use UsesTenantModel;

    protected $fillable = [
        'name',
        'slug',
        'plan',
        'stripe_id',
        'trial_ends_at',
        'subscription_status',
        'settings',
    ];

    protected $casts = [
        'settings' => 'array',
        'trial_ends_at' => 'datetime',
    ];

    // Relationships
    public function users()
    {
        return $this->belongsToMany(User::class, 'tenant_users')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function websites()
    {
        return $this->hasMany(Website::class);
    }

    // Helper methods
    public function isOnTrial(): bool
    {
        return $this->trial_ends_at && $this->trial_ends_at->isFuture();
    }

    public function websiteLimit(): int
    {
        return match($this->plan) {
            'starter' => 3,
            'professional' => 10,
            'agency' => 50,
            'enterprise' => 999,
            default => 1,
        };
    }
}
```

### 4. Tenant-Aware Models

**Base Model with Tenant Scoping:**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Multitenancy\Models\Concerns\UsesTenantConnection;

abstract class TenantModel extends Model
{
    use UsesTenantConnection;

    protected static function booted()
    {
        static::addGlobalScope('tenant', function ($query) {
            if ($tenant = app()->make('currentTenant')) {
                $query->where('tenant_id', $tenant->id);
            }
        });

        static::creating(function ($model) {
            if ($tenant = app()->make('currentTenant')) {
                $model->tenant_id = $tenant->id;
            }
        });
    }
}
```

**Example: Website Model**

```php
<?php

namespace App\Models;

class Website extends TenantModel
{
    protected $fillable = [
        'tenant_id',
        'name',
        'url',
        'type',
        // ... other fields
    ];

    // Relationships automatically scoped to tenant
    public function pages()
    {
        return $this->hasMany(Page::class);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
```

### 5. Configuration

**config/multitenancy.php:**
```php
<?php

return [
    'tenant_model' => \App\Models\Tenant::class,

    'current_tenant_container_key' => 'currentTenant',

    'tenant_finder' => \Spatie\Multitenancy\TenantFinder\DomainTenantFinder::class,

    // For now, use session-based tenant switching
    // Later can switch to domain-based
    'switch_tenant_middleware' => \Spatie\Multitenancy\Http\Middleware\NeedsTenant::class,

    'queues_are_tenant_aware_by_default' => true,
];
```

### 6. Middleware Setup

**app/Http/Middleware/SetTenantFromUser.php:**
```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetTenantFromUser
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user) {
            return $next($request);
        }

        // Get current tenant from session or user's default
        $tenantId = session('current_tenant_id') ?? $user->current_tenant_id;

        if ($tenantId) {
            $tenant = \App\Models\Tenant::find($tenantId);

            if ($tenant && $user->tenants->contains($tenant)) {
                $tenant->makeCurrent();
            }
        }

        return $next($request);
    }
}
```

### 7. Tenant Switching

**Allow users to switch between their tenants:**

```php
// Controller method
public function switchTenant(Tenant $tenant)
{
    // Verify user has access
    if (!auth()->user()->tenants->contains($tenant)) {
        abort(403);
    }

    // Switch tenant
    $tenant->makeCurrent();
    session(['current_tenant_id' => $tenant->id]);

    // Update user's current tenant
    auth()->user()->update(['current_tenant_id' => $tenant->id]);

    return redirect()->route('dashboard');
}
```

### 8. Filament Integration

**app/Providers/Filament/AdminPanelProvider.php:**
```php
<?php

namespace App\Providers\Filament;

use App\Models\Tenant;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Support\Facades\Auth;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()

            // Tenant awareness
            ->middleware([
                \App\Http\Middleware\SetTenantFromUser::class,
            ])

            // Optional: Tenant switcher in navbar
            ->userMenuItems([
                'tenant-switcher' => MenuItem::make()
                    ->label(fn () => 'Workspace: ' . app('currentTenant')?->name)
                    ->url(fn () => route('tenant.switch'))
                    ->icon('heroicon-o-building-office-2'),
            ])

            // ... rest of config
            ;
    }
}
```

### 9. Migrations

**Example Migration with tenant_id:**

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
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('url');
            $table->enum('type', ['content', 'ecommerce']);
            // ... other fields
            $table->timestamps();

            // Important: Index on tenant_id for performance
            $table->index('tenant_id');
        });
    }
};
```

### 10. Testing Data Isolation

**tests/Feature/TenantIsolationTest.php:**
```php
<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Models\Website;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    public function test_users_can_only_see_their_tenant_data()
    {
        $tenant1 = Tenant::create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::create(['name' => 'Tenant 2']);

        $user1 = User::factory()->create();
        $user1->tenants()->attach($tenant1);

        $tenant1->makeCurrent();
        $website1 = Website::create([
            'name' => 'Website 1',
            'url' => 'https://example1.com',
            'type' => 'content',
        ]);

        $tenant2->makeCurrent();
        $website2 = Website::create([
            'name' => 'Website 2',
            'url' => 'https://example2.com',
            'type' => 'content',
        ]);

        // User 1 should only see tenant 1's websites
        $tenant1->makeCurrent();
        $this->actingAs($user1);

        $websites = Website::all();
        $this->assertCount(1, $websites);
        $this->assertEquals('Website 1', $websites->first()->name);
    }
}
```

---

## Phase 2: Migration to Database-per-Tenant

### When to Migrate?

Consider migrating when:
- ✅ You have 100+ tenants
- ✅ Some tenants have 10,000+ pages
- ✅ Custom domain requests increase
- ✅ Enterprise clients need data isolation
- ✅ Database queries are slowing down

### Migration Strategy

**Step 1: Install Stancl/Tenancy**
```bash
composer require stancl/tenancy
php artisan tenancy:install
```

**Step 2: Create Migration Script**
```php
// app/Console/Commands/MigrateTenantsToDatabases.php
class MigrateTenantsToDatabases extends Command
{
    public function handle()
    {
        $tenants = \App\Models\Tenant::all();

        foreach ($tenants as $tenant) {
            $this->info("Migrating tenant: {$tenant->name}");

            // Create new tenant database
            $newTenant = \Stancl\Tenancy\Models\Tenant::create([
                'id' => $tenant->id,
                'name' => $tenant->name,
                // ... copy other fields
            ]);

            // Run tenant migrations
            $newTenant->run(function () {
                Artisan::call('migrate', [
                    '--path' => 'database/migrations/tenant',
                    '--force' => true,
                ]);
            });

            // Copy data from main DB to tenant DB
            $this->copyTenantData($tenant, $newTenant);
        }
    }

    protected function copyTenantData($oldTenant, $newTenant)
    {
        $newTenant->run(function () use ($oldTenant) {
            // Copy websites
            $websites = DB::connection('mysql')
                ->table('websites')
                ->where('tenant_id', $oldTenant->id)
                ->get();

            foreach ($websites as $website) {
                DB::table('websites')->insert((array) $website);
            }

            // Copy pages, audits, keywords, etc.
            // ... repeat for each table
        });
    }
}
```

**Step 3: Gradual Migration**
- Migrate 10 tenants at a time
- Test each batch
- Keep single-database as fallback
- Monitor performance

**Step 4: Update Application Code**
- Change tenant identification from session to domain
- Update middleware
- Test thoroughly

---

## Current Implementation: No Subdomains Initially

### Simple Tenant Switching

Users access the app at `app.searchpal.com` and switch between workspaces:

**Tenant Switcher Component:**
```php
// Filament Custom Page
class TenantSwitcher extends \Filament\Pages\Page
{
    protected static string $view = 'filament.pages.tenant-switcher';

    public function mount(): void
    {
        $this->tenants = auth()->user()->tenants;
    }

    public function switchTo(int $tenantId): void
    {
        $tenant = Tenant::findOrFail($tenantId);

        // Verify access
        if (!auth()->user()->tenants->contains($tenant)) {
            abort(403);
        }

        // Switch
        $tenant->makeCurrent();
        session(['current_tenant_id' => $tenant->id]);
        auth()->user()->update(['current_tenant_id' => $tenant->id]);

        // Redirect to dashboard
        $this->redirect(route('filament.admin.pages.dashboard'));
    }
}
```

**View (resources/views/filament/pages/tenant-switcher.blade.php):**
```blade
<x-filament-panels::page>
    <div class="space-y-4">
        <h2 class="text-xl font-semibold">Switch Workspace</h2>

        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach($tenants as $tenant)
                <div class="border rounded-lg p-4 hover:bg-gray-50 cursor-pointer"
                     wire:click="switchTo({{ $tenant->id }})">
                    <h3 class="font-semibold">{{ $tenant->name }}</h3>
                    <p class="text-sm text-gray-500">{{ $tenant->plan }} Plan</p>
                    <p class="text-xs text-gray-400 mt-2">
                        {{ $tenant->websites()->count() }} websites
                    </p>
                </div>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
```

### Future: Add Custom Domains

When ready to add custom domains:

1. **Update Tenant Model:**
```php
class Tenant extends SpatieTenant
{
    protected $fillable = [
        // ... existing fields
        'custom_domain',
        'domain_verified_at',
    ];
}
```

2. **Add Domain Verification:**
```php
class AddCustomDomain
{
    public function execute(Tenant $tenant, string $domain): void
    {
        // Check DNS TXT record
        $records = dns_get_record($domain, DNS_TXT);
        $verified = collect($records)->contains(fn($r) =>
            $r['txt'] === "searchpal-verify={$tenant->id}"
        );

        if ($verified) {
            $tenant->update([
                'custom_domain' => $domain,
                'domain_verified_at' => now(),
            ]);
        }
    }
}
```

3. **Update Tenant Finder:**
```php
// config/multitenancy.php
'tenant_finder' => \Spatie\Multitenancy\TenantFinder\DomainTenantFinder::class,
```

---

## Comparison: Single DB vs Database-per-Tenant

| Aspect | Single Database | Database-per-Tenant |
|--------|-----------------|---------------------|
| **Setup Complexity** | ⭐ Simple | ⭐⭐⭐ Complex |
| **Development Speed** | ⭐⭐⭐ Fast | ⭐⭐ Moderate |
| **Performance (small scale)** | ⭐⭐⭐ Excellent | ⭐⭐ Good |
| **Performance (large scale)** | ⭐ Poor | ⭐⭐⭐ Excellent |
| **Data Isolation** | ⭐⭐ Good | ⭐⭐⭐ Perfect |
| **Backup Complexity** | ⭐⭐⭐ Simple | ⭐ Complex |
| **Cost (initial)** | ⭐⭐⭐ Low | ⭐⭐ Medium |
| **Scalability** | ⭐⭐ Limited | ⭐⭐⭐ Unlimited |
| **Custom Domains** | ⭐⭐ Possible | ⭐⭐⭐ Easy |
| **White-Label** | ⭐⭐ Limited | ⭐⭐⭐ Full |

---

## Recommended Timeline

### Phase 1: MVP (Months 1-3)
- ✅ Single database with Spatie Multitenancy
- ✅ Session-based tenant switching
- ✅ All features working
- ✅ Launch to first customers

### Phase 2: Growth (Months 4-6)
- 📋 Monitor performance and growth
- 📋 If needed, start database-per-tenant migration
- 📋 Add custom domain support
- 📋 Migrate largest tenants first

### Phase 3: Scale (Months 7+)
- 📋 Full database-per-tenant
- 📋 Enterprise features
- 📋 Dedicated servers for large clients

---

## Final Recommendation

**Start with:**
- ✅ **Single Database** + Spatie Laravel Multitenancy
- ✅ No subdomains - use tenant switcher
- ✅ Simple, fast to market
- ✅ Lower costs initially

**Migrate to (when needed):**
- 📋 Stancl/Tenancy with database-per-tenant
- 📋 Custom domains for white-label
- 📋 Better isolation and scalability

This approach gives you:
1. **Fast MVP development** ⚡
2. **Lower initial costs** 💰
3. **Validate product-market fit** 📊
4. **Clear upgrade path** 🚀
5. **No technical debt** ✅

The migration from single-database to database-per-tenant is well-documented and achievable when your growth justifies it!
