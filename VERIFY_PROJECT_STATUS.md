# SearchPal - Project Status Verification Commands

Run these commands in your project directory to verify the current state and identify what's working vs what's missing.

---

## 1. Environment & Setup Verification

### Check Laravel Installation
```bash
# Check Laravel version (should be 12.33.0)
php artisan --version

# Check environment configuration
php artisan about

# List all configuration files
ls -la config/
```

**Expected Output**: Laravel Framework 12.33.0

---

## 2. Database Verification

### Central Database Status
```bash
# Check migration status
php artisan migrate:status

# List all tables in central database
php artisan db:table --connection=sqlite

# Check if tenants table exists and has data
php artisan tinker
>>> Tenant::count();
>>> exit
```

**Expected**: 9 migrations ran, tenant table exists

### Tenant Database Status
```bash
# List all tenant databases (if any tenants exist)
php artisan tenants:list

# Check tenant migrations (shows what WOULD run)
php artisan tenants:migrate --pretend

# Create a test tenant and verify database
php artisan tinker
>>> $tenant = Tenant::create(['id' => 'test-tenant-' . now()->timestamp]);
>>> $tenant->run(fn () => Schema::hasTable('websites'));
>>> $tenant->run(fn () => Schema::hasTable('pages')); # Should be FALSE
>>> exit
```

**Expected**: Tenant created, `websites` table exists, `pages` table missing

---

## 3. Package Verification

### Check Installed Composer Packages
```bash
# List all installed packages
composer show --installed

# Check for critical packages
composer show | grep -E "filament|tenancy|openai|spatie"

# Check for missing crawler package
composer show | grep crawler
```

**Expected**:
- filament/filament v3.3.43 ✅
- stancl/tenancy v3.9.1 ✅
- openai-php/laravel v0.17.1 ✅
- spatie/laravel-permission v6.21.0 ✅
- spatie/laravel-activitylog v4.10.2 ✅
- spatie/crawler **MISSING** ❌

### Install Missing Packages
```bash
# If crawler is missing, install it
composer require spatie/crawler

# Verify installation
composer show spatie/crawler
```

---

## 4. Routes & Resources Verification

### Check Available Routes
```bash
# List all routes
php artisan route:list

# Filter for admin routes
php artisan route:list | grep "/admin"

# Filter for app routes
php artisan route:list | grep "/app"

# Check for tenant middleware
php artisan route:list | grep "InitializeTenancyBySession"
```

**Expected**:
- `/admin` routes exist ✅
- `/app` routes exist ✅
- Tenant middleware on `/app` routes ✅

### Check Filament Resources
```bash
# List all Filament resources
find app/Filament -name "*Resource.php"

# Count resources
find app/Filament -name "*Resource.php" | wc -l
```

**Expected**: 8 resources found

---

## 5. Models Verification

### Check Model Files
```bash
# List all models
ls -la app/Models/

# Count models
ls app/Models/*.php | wc -l

# Check specific models exist
ls app/Models/Website.php
ls app/Models/Page.php  # Should NOT exist yet
```

**Expected**: Website model exists, Page model missing

### Test Model Relationships
```bash
php artisan tinker

# Create a test tenant
>>> $tenant = Tenant::firstOrCreate(['id' => 'test-001']);

# Test within tenant context
>>> $tenant->run(function() {
    # Try to create a website
    $website = \App\Models\Website::create([
        'name' => 'Test Site',
        'url' => 'https://example.com',
        'type' => 'content',
    ]);
    return $website->id;
});

>>> exit
```

**Expected**: Website created successfully in tenant database

---

## 6. Services & Jobs Verification

### Check Services Directory
```bash
# List services
ls -la app/Services/

# Check for specific services
ls app/Services/SitemapParser.php  # Should NOT exist
ls app/Services/WebsiteCrawler.php  # Should NOT exist
ls app/Services/DataForSEO/  # Should NOT exist
```

**Expected**: Services directory mostly empty

### Check Jobs Directory
```bash
# List jobs
ls -la app/Jobs/

# Check for specific jobs
ls app/Jobs/CrawlWebsiteJob.php  # Should NOT exist
ls app/Jobs/AuditWebsiteJob.php  # Should exist (stub)
```

**Expected**: Few or no jobs implemented

---

## 7. Configuration Verification

### Check Environment Variables
```bash
# Check if critical API keys are configured
grep -E "^(DATAFORSEO|OPENAI|GOOGLE)" .env | wc -l

# Show configured variables (without values)
grep -E "^(DATAFORSEO|OPENAI|GOOGLE|TI_)" .env | sed 's/=.*/=***/'

# Check Redis configuration
grep "REDIS_HOST" .env
grep "QUEUE_CONNECTION" .env
grep "CACHE_DRIVER" .env
```

**Expected**:
- OPENAI_API_KEY configured ❓
- DATAFORSEO credentials NOT configured ❌
- GOOGLE credentials NOT configured ❌
- TI_BASE_URL configured ✅

### Check Tenancy Configuration
```bash
# View tenancy config
cat config/tenancy.php | head -50

# Check bootstrappers
grep -A10 "bootstrappers" config/tenancy.php
```

**Expected**: Database, Cache, Filesystem, Queue, Redis bootstrappers enabled

---

## 8. Middleware Verification

### Check Custom Middleware
```bash
# List all middleware
ls app/Http/Middleware/

# Check for tenant middleware
ls app/Http/Middleware/InitializeTenancyBySession.php
```

**Expected**: InitializeTenancyBySession exists

### Test Middleware
```bash
php artisan tinker

# Check if middleware is registered
>>> app()->make(\Illuminate\Contracts\Http\Kernel::class)->getMiddleware();
>>> exit
```

---

## 9. Queue & Jobs Verification

### Check Queue Configuration
```bash
# Check queue connection
grep "QUEUE_CONNECTION" .env

# Create queue tables if missing
php artisan queue:table
php artisan queue:failed-table
php artisan migrate

# List failed jobs
php artisan queue:failed
```

### Test Queue Worker
```bash
# Start queue worker (in separate terminal)
php artisan queue:work --once

# OR if using Laravel Sail
sail artisan queue:work --once
```

**Expected**: Worker starts without errors

---

## 10. Filament Admin Access

### Check Admin Panel
```bash
# Check if admin user exists
php artisan tinker
>>> \App\Models\User::count();
>>> \App\Models\User::first()?->email;
>>> exit
```

### Create Admin User (if needed)
```bash
php artisan make:filament-user

# Follow prompts to create user
```

### Access Admin Panel
```bash
# Start development server
php artisan serve

# Then visit in browser:
# http://localhost:8000/admin
# http://localhost:8000/app
```

**Expected**: Both /admin and /app panels accessible

---

## 11. TI Service Verification

### Check TI Service Files
```bash
# Check if TI service directory exists
ls -la ti-service/

# Check Docker Compose
cat ti-service/docker-compose.yml

# Check if .env exists
ls ti-service/.env
```

### Start TI Service (if ready)
```bash
cd ti-service

# Check if services are running
docker-compose ps

# Start services
docker-compose up -d

# Check health
curl http://localhost:8000/health

# Return to project root
cd ..
```

**Expected**: TI service files exist, can start services

---

## 12. Missing Tables Check

### Generate Missing Migrations
```bash
# Create pages table migration
php artisan make:migration create_pages_table --path=database/migrations/tenant

# Create page_content table migration
php artisan make:migration create_page_content_table --path=database/migrations/tenant

# Create audits table migration
php artisan make:migration create_audits_table --path=database/migrations/tenant

# Create audit_issues table migration
php artisan make:migration create_audit_issues_table --path=database/migrations/tenant

# Create keywords table migration
php artisan make:migration create_keywords_table --path=database/migrations/tenant

# Create keyword_rankings table migration
php artisan make:migration create_keyword_rankings_table --path=database/migrations/tenant

# Create integrations table migration
php artisan make:migration create_integrations_table --path=database/migrations/tenant

# Create sync_logs table migration
php artisan make:migration create_sync_logs_table --path=database/migrations/tenant

# Create content_suggestions table migration
php artisan make:migration create_content_suggestions_table --path=database/migrations/tenant

# Create reports table migration
php artisan make:migration create_reports_table --path=database/migrations/tenant
```

### Run Tenant Migrations
```bash
# Run migrations for all tenants
php artisan tenants:migrate

# Check status
php artisan tenants:migrate-status
```

---

## 13. Performance Check

### Check Application Performance
```bash
# Clear all caches
php artisan optimize:clear

# Time route list (should be fast)
time php artisan route:list > /dev/null

# Check autoload optimization
composer dump-autoload -o
```

### Check Database Query Performance
```bash
php artisan tinker

# Time a simple query
>>> $start = microtime(true);
>>> \App\Models\Website::count();
>>> echo (microtime(true) - $start) * 1000 . ' ms';
>>> exit
```

**Expected**: < 100ms for simple queries

---

## 14. Security Check

### Check for Security Issues
```bash
# Run Composer security audit
composer audit

# Check for outdated packages
composer outdated --direct

# Check npm packages (if using)
npm audit
```

### Check Environment Security
```bash
# Ensure .env is not in git
git check-ignore .env

# Check APP_DEBUG is false in production
grep "APP_DEBUG" .env

# Check APP_ENV
grep "APP_ENV" .env
```

---

## 15. Generate Status Report

### Create Comprehensive Report
```bash
# Run all checks and save to file
{
    echo "=== SearchPal Status Report ==="
    echo "Date: $(date)"
    echo ""
    echo "=== Laravel Version ==="
    php artisan --version
    echo ""
    echo "=== Migration Status ==="
    php artisan migrate:status
    echo ""
    echo "=== Installed Packages ==="
    composer show --installed | grep -E "filament|tenancy|openai|spatie"
    echo ""
    echo "=== Models ==="
    ls app/Models/
    echo ""
    echo "=== Routes Count ==="
    php artisan route:list | wc -l
    echo ""
    echo "=== Tenants ==="
    php artisan tenants:list
    echo ""
} > project_status_report.txt

# View report
cat project_status_report.txt
```

---

## 16. Next Steps Commands

### Install Missing Dependencies
```bash
# Install Spatie Crawler
composer require spatie/crawler

# Verify installation
composer show spatie/crawler
```

### Create Test Data
```bash
php artisan tinker

# Create a tenant
>>> $tenant = Tenant::create(['id' => 'demo-tenant']);

# Create a website in tenant context
>>> $tenant->run(function() {
    $website = \App\Models\Website::create([
        'name' => 'Demo Website',
        'url' => 'https://example.com',
        'type' => 'content',
        'sitemap_url' => 'https://example.com/sitemap.xml',
        'default_language' => 'en',
        'status' => 'active',
    ]);
    echo "Website created with ID: " . $website->id;
});

>>> exit
```

### Run Development Server
```bash
# Start Laravel server
php artisan serve

# In separate terminal, start queue worker
php artisan queue:work

# In separate terminal, start scheduler (if needed)
php artisan schedule:work
```

---

## Quick Health Check Script

Save this as `check_health.sh` and run with `bash check_health.sh`:

```bash
#!/bin/bash

echo "🔍 SearchPal Health Check"
echo "=========================="
echo ""

echo "✅ Laravel Version:"
php artisan --version
echo ""

echo "✅ Database Status:"
php artisan migrate:status | tail -5
echo ""

echo "✅ Tenancy:"
php artisan tenants:list 2>&1 | head -5 || echo "No tenants yet"
echo ""

echo "✅ Filament Resources:"
find app/Filament -name "*Resource.php" | wc -l
echo " resources found"
echo ""

echo "✅ Models:"
ls app/Models/*.php | wc -l
echo " models found"
echo ""

echo "✅ Routes:"
php artisan route:list | wc -l
echo " routes registered"
echo ""

echo "✅ Key Packages:"
composer show | grep -E "filament|tenancy|openai" | cut -d' ' -f1
echo ""

echo "⚠️  Missing Core Features:"
[ ! -f "app/Services/SitemapParser.php" ] && echo "- SitemapParser"
[ ! -f "app/Services/WebsiteCrawler.php" ] && echo "- WebsiteCrawler"
[ ! -d "app/Services/DataForSEO" ] && echo "- DataForSEO integration"
[ ! -d "app/Services/Google" ] && echo "- Google API integration"
echo ""

echo "=========================="
echo "Health check complete!"
```

---

## Summary

After running these commands, you should have a clear picture of:

1. ✅ **What's working**: Laravel, Filament, Multi-tenancy, Models
2. ❌ **What's missing**: Crawling, Integrations, AI logic, Many DB tables
3. 📊 **Current progress**: ~35% of MVP complete
4. 🎯 **Next priority**: Create missing DB migrations, build crawler

**Recommendation**: Run sections 1-5 first to verify foundation, then section 12 to create missing tables.
