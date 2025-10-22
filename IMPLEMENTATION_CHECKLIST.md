# SearchPal - Complete Implementation Checklist

## Overview

This comprehensive checklist will guide the development agent through implementing SearchPal from initial setup to production deployment.

---

## Phase 1: Foundation & Setup (Week 1-2)

### 1.1 Project Initialization

- [ ] Create new Laravel 11 project
  ```bash
  composer create-project laravel/laravel searchpal
  cd searchpal
  ```

- [ ] Initialize Git repository
  ```bash
  git init
  git add .
  git commit -m "Initial commit: Laravel 11 project"
  ```

- [ ] Set up Laravel Sail for local development
  ```bash
  php artisan sail:install
  # Select: mysql, redis, meilisearch
  sail up -d
  ```

- [ ] Configure environment variables
  - Database credentials
  - Redis connection
  - Mail settings (Mailpit for local)
  - App URL and timezone

### 1.2 Core Package Installation

- [ ] Install Filament PHP v3
  ```bash
  composer require filament/filament:"^3.0"
  php artisan filament:install --panels
  ```

- [ ] Install Stancl/Tenancy
  ```bash
  composer require stancl/tenancy
  php artisan tenancy:install
  ```

  Note: Using database-per-tenant with session-based routing (no subdomains initially).

- [ ] Install essential Spatie packages
  ```bash
  composer require spatie/laravel-permission
  composer require spatie/laravel-activitylog
  composer require spatie/crawler
  composer require spatie/laravel-translatable
  ```

- [ ] Install API clients
  ```bash
  composer require guzzlehttp/guzzle
  composer require openai-php/laravel
  ```

- [ ] Install Laravel Cashier for Stripe
  ```bash
  composer require laravel/cashier
  php artisan vendor:publish --tag="cashier-migrations"
  ```

- [ ] Install additional utilities
  ```bash
  composer require league/html-to-markdown
  composer require symfony/dom-crawler
  composer require symfony/css-selector
  ```

### 1.3 Frontend Setup

- [ ] Install and configure Tailwind CSS (if not already included)
  ```bash
  npm install -D tailwindcss postcss autoprefixer
  npx tailwindcss init -p
  ```

- [ ] Install Alpine.js (included with Filament)

- [ ] Configure Vite for asset compilation
  - Update `vite.config.js`
  - Set up hot reload

### 1.4 Database Configuration

- [ ] Configure PostgreSQL connection (recommended)
  - Update `.env` with PostgreSQL credentials
  - Or use MySQL if preferred

- [ ] Configure Redis for caching and queues
  - Set `CACHE_DRIVER=redis`
  - Set `QUEUE_CONNECTION=redis`

- [ ] Test database connection
  ```bash
  sail artisan migrate
  ```

---

## Phase 2: Multi-Tenancy Setup (Week 1-2)

### 2.1 Central Database Migrations

- [ ] Create central database migrations
  - `create_users_table` (update with current_tenant_id)
  - `create_tenants_table` (Stancl format)
  - `create_domains_table` (for future custom domains)
  - `create_tenant_users_table` (pivot)
  - `create_subscriptions_table` (Cashier)
  - `create_api_usage_logs_table`

- [ ] Run central migrations
  ```bash
  sail artisan migrate
  ```

### 2.2 Tenant Database Migrations

- [ ] Create tenant migrations in `database/migrations/tenant/`
  - `create_websites_table`
  - `create_pages_table`
  - `create_page_content_table`
  - `create_audits_table`
  - `create_audit_issues_table`
  - `create_action_items_table`
  - `create_keywords_table`
  - `create_keyword_rankings_table`
  - `create_integrations_table`
  - `create_sync_logs_table`
  - `create_content_suggestions_table`
  - `create_reports_table`
  - `create_backlinks_table`
  - `create_activity_logs_table`

  Note: These run automatically when tenant is created

### 2.3 Configure Stancl Tenancy

- [ ] Update `config/tenancy.php`
  - Set tenant model: `\App\Models\Tenant::class`
  - Configure database prefix: `searchpal_tenant_`
  - Set central domains: `['app.searchpal.com', 'localhost']`
  - Configure bootstrappers

- [ ] Create custom middleware: `InitializeTenancyBySession`
  - Based on STANCL_WITHOUT_SUBDOMAINS.md
  - Resolve tenant from session (not domain)
  - Initialize tenancy for request

- [ ] Create `SessionTenantResolver`
  - Get tenant from session or user's current_tenant_id
  - Cache for request lifecycle

### 2.4 Models & Relationships

- [ ] Update User model
  - Add `current_tenant_id` column
  - Add `tenants()` relationship (many-to-many)

- [ ] Create Tenant model (extends Stancl\Tenancy\Database\Models\Tenant)
  - Add custom columns
  - Add relationships to users
  - Add helper methods (websiteLimit, isOnTrial, etc.)

- [ ] Create all tenant models (NO tenant_id needed with Stancl):
  - Website, Page, PageContent
  - Audit, AuditIssue, ActionItem
  - Keyword, KeywordRanking
  - Integration, SyncLog
  - ContentSuggestion, Report, Backlink

  Note: Stancl handles database switching automatically, no global scopes needed

- [ ] Define all relationships according to schema

### 2.5 Workspace Switching

- [ ] Create TenantController
  - `select()` - Show workspace selector
  - `switch()` - Switch to selected workspace

- [ ] Create workspace selector view
  - Show all user's workspaces
  - Display plan, website count
  - Link to create new workspace

- [ ] Add workspace indicator to Filament navbar
  - Display current workspace name
  - Link to workspace selector

### 2.6 Tenant Creation Flow

- [ ] Create CreateTenant action
  - Create tenant record
  - Create tenant database
  - Run tenant migrations
  - Associate user with tenant
  - Seed default data

- [ ] Implement in registration/onboarding
  - User signs up
  - Create first workspace automatically
  - Switch to workspace

### 2.7 Testing Multi-Tenancy

- [ ] Create test tenants
  ```bash
  sail artisan tinker
  $tenant = Tenant::create(['id' => 'test-agency-1']);
  $tenant->run(fn () => Artisan::call('migrate', ['--path' => 'database/migrations/tenant']));
  ```

- [ ] Test database isolation
  - Create website in tenant 1
  - Switch to tenant 2
  - Verify website not visible
  - Check separate databases created

- [ ] Write automated tests for tenant isolation
  - See STANCL_WITHOUT_SUBDOMAINS.md for examples

---

## Phase 3: Authentication & User Management (Week 2)

### 3.1 Filament Authentication

- [ ] Configure Filament admin panel
  - Update `AdminPanelProvider.php`
  - Set up tenant middleware
  - Configure branding

- [ ] Create first admin user
  ```bash
  sail artisan make:filament-user
  ```

- [ ] Test admin login at `/admin`

### 3.2 User Registration & Onboarding

- [ ] Create tenant registration flow
  - Registration form
  - Tenant creation action
  - Default domain setup
  - Send welcome email

- [ ] Implement email verification

- [ ] Add password reset functionality

### 3.3 Team Management

- [ ] Create team invitation system
  - Invitation model
  - Email notifications
  - Acceptance flow

- [ ] Implement role-based permissions
  - Define roles: owner, admin, editor, viewer
  - Create permission middleware
  - Protect routes and actions

---

## Phase 4: Website Management (Week 3)

### 4.1 Website Resource

- [ ] Create Filament Website Resource
  ```bash
  sail artisan make:filament-resource Website --generate
  ```

- [ ] Implement form fields
  - Name, URL, type
  - Sitemap URL
  - Language settings
  - Crawl settings

- [ ] Create table columns
  - Name, URL, type, SEO score
  - Status, last crawled
  - Action buttons

- [ ] Add custom actions
  - Crawl website
  - Run audit
  - View details

### 4.2 Website Creation Flow

- [ ] Validate website URL
  - Check accessibility
  - Verify sitemap
  - Detect CMS if possible

- [ ] Auto-detect language

- [ ] Initialize default settings

---

## Phase 5: Crawling Engine (Week 3-4)

### 5.1 Sitemap Parser

- [ ] Create SitemapParser service
  - Fetch and parse XML
  - Extract URLs
  - Handle sitemap index
  - Support gzipped sitemaps

### 5.2 Website Crawler

- [ ] Implement crawler using Spatie Crawler
  - Configure max pages per plan
  - Set crawl depth
  - Handle robots.txt
  - Respect crawl delay

- [ ] Create CrawlWebsite job
  - Queue configuration
  - Progress tracking
  - Error handling
  - Retry logic

### 5.3 Page Content Extraction

- [ ] Extract meta tags
  - Title, description
  - Canonical URL
  - OG tags, Twitter cards

- [ ] Extract headings (H1-H6)

- [ ] Extract images with alt text

- [ ] Extract links (internal/external)

- [ ] Detect schema markup

- [ ] Calculate word count

- [ ] Store raw HTML and extracted text

### 5.4 Technical SEO Analysis

- [ ] Check HTTP status codes

- [ ] Detect redirect chains

- [ ] Validate canonical tags

- [ ] Check for duplicate content

- [ ] Analyze page speed metrics

---

## Phase 6: DataForSEO Integration (Week 4-5)

### 6.1 API Client Setup

- [ ] Create DataForSEO Client service
  - Implement from DATAFORSEO_INTEGRATION.md
  - Configure credentials
  - Add error handling
  - Implement rate limiting

- [ ] Test API connection
  ```bash
  $client->checkBalance();
  ```

### 6.2 Keywords Service

- [ ] Implement KeywordsService
  - Keyword suggestions
  - Keyword metrics
  - Opportunity finder
  - Rankings tracker

- [ ] Create SyncKeywords job

- [ ] Test keyword research

### 6.3 SERP Service

- [ ] Implement SerpService
  - SERP search
  - Featured snippets
  - Competitor analysis
  - Ranking tracking

- [ ] Create TrackRankings job

- [ ] Schedule daily ranking checks

### 6.4 On-Page Service

- [ ] Implement OnPageService
  - Crawl task creation
  - Task status checking
  - Page data retrieval
  - Issue detection

- [ ] Integrate with existing crawler

### 6.5 Backlinks Service

- [ ] Implement BacklinksService
  - Backlink summary
  - Backlink details
  - Referring domains
  - Lost backlinks

- [ ] Create SyncBacklinks job

---

## Phase 7: OpenAI Integration (Week 5-6)

### 7.1 OpenAI Client Setup

- [ ] Create OpenAI Client service
  - Implement from OPENAI_INTEGRATION.md
  - Configure API key
  - Add cost tracking
  - Implement caching

- [ ] Test API connection

### 7.2 Content Analyzer

- [ ] Implement ContentAnalyzer service
  - Page analysis
  - Content scoring
  - Improvement suggestions
  - Content gap analysis

- [ ] Create AnalyzePageContent job

### 7.3 Meta Tag Optimizer

- [ ] Implement MetaTagOptimizer service
  - Title generation
  - Description generation
  - Meta optimization

### 7.4 Content Suggestions

- [ ] Implement ContentSuggestionService
  - Content ideas
  - Content briefs
  - Topic clusters

- [ ] Create GenerateContentIdeas job

### 7.5 Cost Management

- [ ] Implement budget monitoring
  - Track API costs
  - Set budget limits
  - Pause when limit reached
  - Send budget alerts

---

## Phase 8: Audits & Issues (Week 6-7)

### 8.1 Audit System

- [ ] Create Audit Resource
  - Form for manual audits
  - Table with filters
  - Actions to re-run

- [ ] Implement RunAudit job
  - Technical SEO checks
  - Content analysis
  - Performance checks
  - Schema validation

### 8.2 Issue Detection

- [ ] Create issue detection rules
  - Missing meta tags
  - Duplicate content
  - Broken links
  - Low word count
  - Missing alt text
  - Schema errors

- [ ] Create AuditIssue Resource

- [ ] Implement severity scoring

### 8.3 Action Items

- [ ] Create ActionItem Resource
  - CRUD operations
  - Assignment to users
  - Priority sorting
  - Due date tracking

- [ ] Create action item workflow
  - Pending → In Progress → Completed
  - Dismissal option
  - Implementation notes

---

## Phase 9: Dashboard & Reporting (Week 7-8)

### 9.1 Dashboard Widgets

- [ ] Create SEO Health Score Widget
  - Overall score calculation
  - Trend chart
  - Comparison

- [ ] Create Websites Overview Widget
  - Total websites
  - Active/paused
  - Average score

- [ ] Create Recent Issues Widget
  - Critical issues
  - New issues
  - Resolved count

- [ ] Create Traffic Trends Chart
  - Connect to GA4
  - Show organic traffic
  - Week/month comparison

- [ ] Create Action Items Stats Widget
  - Pending/in progress
  - Overdue items
  - Completion rate

### 9.2 Reports

- [ ] Create Report generation system
  - Weekly reports
  - Monthly reports
  - Custom date ranges

- [ ] PDF Report generation
  - Use DomPDF or Browsershot
  - Include charts and tables
  - White-label branding

- [ ] Schedule automated reports
  - Send via email
  - Store in database
  - Download option

---

## Phase 10: Integrations (Week 8-9)

### 10.1 Google Search Console

- [ ] Implement OAuth 2.0 flow
  - Google API credentials
  - Authorization
  - Token storage (encrypted)

- [ ] Fetch Search Console data
  - Search performance
  - Index coverage
  - Mobile usability
  - Core Web Vitals

- [ ] Create SyncSearchConsole job

### 10.2 Google Analytics 4

- [ ] Implement GA4 OAuth flow

- [ ] Fetch Analytics data
  - Traffic metrics
  - User behavior
  - Conversions
  - Page performance

- [ ] Create SyncAnalytics job

### 10.3 Integration Management

- [ ] Create Integration Resource
  - Connect/disconnect
  - View sync logs
  - Error handling

- [ ] Implement sync scheduling
  - Daily syncs
  - Manual refresh option
  - Error notifications

---

## Phase 11: Multi-Language Support (Week 9)

### 11.1 Translation Setup

- [ ] Create translation files
  - English (default)
  - German
  - French
  - Italian
  - Spanish
  - Dutch
  - Arabic

- [ ] Translate UI strings
  - Navigation
  - Forms
  - Buttons
  - Messages

### 11.2 RTL Support

- [ ] Add RTL CSS for Arabic
  - Mirror layout
  - Adjust Filament theme
  - Test all pages

### 11.3 Language Detection

- [ ] Implement language detection for pages
  - Auto-detect from content
  - Use declared language
  - Validate hreflang tags

---

## Phase 12: Billing & Subscriptions (Week 10)

### 12.1 Stripe Setup

- [ ] Configure Stripe credentials
  - API keys (test & live)
  - Webhook URL
  - Product & price IDs

- [ ] Create subscription plans
  - Trial (14 days free)
  - Starter ($29/mo)
  - Professional ($79/mo)
  - Agency ($199/mo)
  - Enterprise (custom)

### 12.2 Checkout Flow

- [ ] Create pricing page

- [ ] Implement Cashier checkout
  - Plan selection
  - Payment method
  - Trial handling

- [ ] Handle subscription events
  - created
  - updated
  - cancelled
  - payment_failed

### 12.3 Billing Portal

- [ ] Create subscription management page
  - Current plan
  - Usage metrics
  - Change plan
  - Cancel subscription

- [ ] Implement invoicing
  - Invoice history
  - Download invoices
  - Payment method update

---

## Phase 13: White-Label Features (Week 10-11)

### 13.1 Custom Domains

- [ ] Implement custom domain system
  - Domain verification
  - DNS check (TXT record)
  - SSL certificate
  - Route configuration

- [ ] Create domain management page

### 13.2 Branding Customization

- [ ] Create Branding page in Filament
  - Logo upload
  - Color picker (primary/secondary)
  - Font selection

- [ ] Apply tenant branding dynamically
  - Filament panel colors
  - Logo in navbar
  - Email templates

### 13.3 White-Label Limits

- [ ] Restrict white-label to Agency+ plans

- [ ] Implement branding removal
  - Hide "Powered by SearchPal"
  - Custom email domains
  - Custom report headers

---

## Phase 14: Performance Optimization (Week 11)

### 14.1 Database Optimization

- [ ] Add indexes to all tables
  - Foreign keys
  - Search fields
  - Filter fields

- [ ] Implement query optimization
  - Eager loading
  - Select only needed columns
  - Avoid N+1 queries

### 14.2 Caching

- [ ] Implement Redis caching
  - Page content (24h)
  - API responses (varies)
  - Dashboard stats (5 min)
  - Rankings (12h)

- [ ] Cache busting strategy
  - On content change
  - On manual refresh

### 14.3 Queue Optimization

- [ ] Configure queue workers
  - Multiple queues (crawl, analysis, api, default)
  - Horizon for monitoring
  - Failed job handling

- [ ] Optimize job batching
  - Batch page analysis
  - Batch API calls

### 14.4 Asset Optimization

- [ ] Optimize images
  - Compress logos
  - Use WebP format
  - Lazy loading

- [ ] Minify CSS/JS with Vite

---

## Phase 15: Testing (Week 12)

### 15.1 Feature Tests

- [ ] Write tests for core features
  - Website creation
  - Page crawling
  - Audit generation
  - Action items

- [ ] Write tests for integrations
  - DataForSEO
  - OpenAI
  - Google APIs

### 15.2 Multi-Tenancy Tests

- [ ] Test tenant isolation
  - Data separation
  - Domain routing
  - Permission boundaries

### 15.3 API Tests

- [ ] Test all API endpoints
  - Authentication
  - Rate limiting
  - Error handling

### 15.4 Browser Tests

- [ ] Test critical user flows
  - Registration → Tenant setup
  - Website addition → Crawl
  - Audit → Action items
  - Report generation

---

## Phase 16: Security (Week 12)

### 16.1 Security Hardening

- [ ] Enable HTTPS only (production)

- [ ] Implement CSRF protection (Laravel default)

- [ ] Add rate limiting
  - Login attempts
  - API calls
  - Crawl requests

- [ ] Encrypt sensitive data
  - API credentials
  - OAuth tokens
  - Payment methods

### 16.2 Data Protection

- [ ] Implement GDPR compliance
  - Data export
  - Account deletion
  - Privacy policy
  - Cookie consent

- [ ] Add audit logging
  - User actions
  - Data changes
  - Login history

### 16.3 Vulnerability Checks

- [ ] Run security audit
  ```bash
  composer audit
  npm audit
  ```

- [ ] Update dependencies

- [ ] Configure security headers
  - CSP
  - HSTS
  - X-Frame-Options

---

## Phase 17: Deployment Preparation (Week 13)

### 17.1 Server Setup

- [ ] Create Laravel Forge account

- [ ] Provision production server
  - DigitalOcean/AWS/Hetzner
  - 4GB RAM minimum
  - PHP 8.2+
  - PostgreSQL 15+
  - Redis 7+

### 17.2 Domain & SSL

- [ ] Purchase domain

- [ ] Point DNS to server

- [ ] Install SSL certificate (Let's Encrypt)

### 17.3 Environment Configuration

- [ ] Set production environment variables
  - APP_ENV=production
  - APP_DEBUG=false
  - Database credentials
  - API keys (production)
  - Stripe live keys

### 17.4 Queue Workers

- [ ] Configure Supervisor for queues
  - Multiple workers
  - Auto-restart
  - Log rotation

### 17.5 Scheduled Tasks

- [ ] Configure cron for scheduler
  ```
  * * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
  ```

- [ ] Verify scheduled tasks
  - Daily: Rank tracking
  - Hourly: New opportunities
  - Weekly: Full audits
  - Monthly: Reports

---

## Phase 18: Monitoring & Logging (Week 13)

### 18.1 Application Monitoring

- [ ] Install Laravel Pulse
  ```bash
  composer require laravel/pulse
  php artisan vendor:publish --tag=pulse-config
  ```

- [ ] Configure Pulse dashboard

### 18.2 Error Tracking

- [ ] Set up Sentry or Flare
  - Install package
  - Configure DSN
  - Test error reporting

### 18.3 Uptime Monitoring

- [ ] Set up Oh Dear or similar
  - Uptime checks
  - SSL expiry
  - Broken links

### 18.4 Log Management

- [ ] Configure log channels
  - Daily rotation
  - Slack notifications for errors
  - Email for critical issues

---

## Phase 19: Final Testing & Launch (Week 14)

### 19.1 Production Testing

- [ ] Test on staging environment
  - All user flows
  - Payment processing
  - Email delivery
  - API integrations

### 19.2 Load Testing

- [ ] Test with realistic load
  - Multiple concurrent users
  - Large websites (1000+ pages)
  - API rate limits

### 19.3 Data Migration

- [ ] If migrating from another system
  - Import existing data
  - Verify data integrity
  - Test tenant access

### 19.4 Documentation

- [ ] Create user documentation
  - Getting started guide
  - Feature documentation
  - FAQ

- [ ] Create admin documentation
  - Deployment guide
  - Troubleshooting
  - API documentation

### 19.5 Launch Checklist

- [ ] Verify all integrations working

- [ ] Test payment processing

- [ ] Verify email delivery

- [ ] Check analytics tracking

- [ ] Verify SSL certificate

- [ ] Test on multiple browsers/devices

- [ ] Final security review

---

## Phase 20: Post-Launch (Ongoing)

### 20.1 Monitoring

- [ ] Daily checks of error logs

- [ ] Monitor server resources

- [ ] Track API costs

- [ ] Review user feedback

### 20.2 Marketing Site

- [ ] Create landing page
  - Hero section
  - Features
  - Pricing
  - Testimonials
  - CTA buttons

- [ ] Add blog for SEO

- [ ] Create demo account

### 20.3 Customer Support

- [ ] Set up support system
  - In-app chat (Crisp/Intercom)
  - Email support
  - Knowledge base

### 20.4 Continuous Improvement

- [ ] Collect user feedback

- [ ] Prioritize feature requests

- [ ] Fix bugs quickly

- [ ] Regular dependency updates

---

## Essential Commands Reference

### Development

```bash
# Start local environment
sail up -d

# Run migrations (central)
sail artisan migrate

# Run tenant migrations
sail artisan tenants:migrate

# Create Filament resource
sail artisan make:filament-resource ResourceName

# Run queue workers
sail artisan queue:work

# Run scheduler (testing)
sail artisan schedule:run

# Clear caches
sail artisan cache:clear
sail artisan config:clear
sail artisan view:clear

# Run tests
sail artisan test
```

### Deployment

```bash
# Deploy via Forge
git push origin main

# SSH to server
ssh forge@your-server-ip

# Manual deployment
php artisan down
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
php artisan up
```

---

## Success Criteria

### MVP Launch Ready When:

- ✅ Users can register and create tenants
- ✅ Websites can be added and crawled
- ✅ Technical SEO audits generate issues
- ✅ Action items can be created and managed
- ✅ DataForSEO integration provides keyword data
- ✅ OpenAI generates content recommendations
- ✅ Google Search Console connected
- ✅ Basic reports can be generated
- ✅ Billing and subscriptions work
- ✅ All critical bugs fixed
- ✅ Performance is acceptable (< 3s page load)
- ✅ Security audit passed

---

## Notes for Development Agent

1. **Follow the order** - Each phase builds on the previous
2. **Test frequently** - Don't wait until the end
3. **Commit often** - Small, focused commits with clear messages
4. **Reference documentation** - Use the detailed guides created
5. **Ask for clarification** - If requirements are unclear
6. **Monitor costs** - Track API usage during development
7. **Document decisions** - Keep notes on architecture choices
8. **Performance first** - Optimize as you build, not after
9. **Security always** - Never skip security best practices
10. **User experience matters** - Test UI/UX frequently

---

## Estimated Timeline Summary

- **Week 1-2:** Foundation, multi-tenancy, authentication
- **Week 3-4:** Website management, crawling engine
- **Week 4-5:** DataForSEO integration
- **Week 5-6:** OpenAI integration
- **Week 6-7:** Audits & issues system
- **Week 7-8:** Dashboard & reporting
- **Week 8-9:** Google integrations, multi-language
- **Week 10:** Billing & subscriptions
- **Week 10-11:** White-label features
- **Week 11:** Performance optimization
- **Week 12:** Testing & security
- **Week 13:** Deployment preparation
- **Week 14:** Final testing & launch

**Total: ~14 weeks to MVP**

---

Good luck! 🚀
