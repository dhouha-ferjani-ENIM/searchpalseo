# SEARCHPAL DOMAIN-DRIVEN ARCHITECTURE
## Domain Mapping & Organization Report

**Date:** 2025-11-14
**Analysis:** Code structure mapped to 8 topical domains
**Purpose:** Identify completion gaps and quick wins

---

## TASK 1: CODE STRUCTURE ANALYSIS

### Complete File Inventory

**Services:** 12 files
```
app/Services/AI/OpenAIProvider.php
app/Services/AI/SeoRecommendationService.php
app/Services/Audit/WebsiteAuditor.php
app/Services/Platform/MockPlatformClient.php
app/Services/Platform/PlatformClientFactory.php
app/Services/Platform/PlatformConnectionValidator.php
app/Services/Platform/ShopifyClient.php
app/Services/Platform/WooCommerceClient.php
app/Services/Platform/WordPressClient.php
app/Services/SeoScoreCalculator.php
app/Services/TopicalIntelligence/JobOrchestrator.php
app/Services/TopicalIntelligence/TIClient.php
```

**Jobs:** 1 file
```
app/Jobs/AuditWebsiteJob.php
```

**Models:** 10 files
```
app/Models/SeoIssue.php
app/Models/SeoKnowledgeBase.php
app/Models/SeoRecommendation.php
app/Models/TenantMonthlyQuota.php
app/Models/TICostMetric.php
app/Models/TIJob.php
app/Models/TIPageBrief.php
app/Models/TITopicCluster.php
app/Models/User.php
app/Models/Website.php
```

**Widgets:** 3 files
```
app/Filament/Widgets/QuotaUsageWidget.php
app/Filament/Widgets/RecentTIJobsWidget.php
app/Filament/Widgets/SeoScoreOverviewWidget.php
```

**Resources:** 6 files
```
app/Filament/Resources/SeoIssueResource.php
app/Filament/Resources/SeoKnowledgeBaseResource.php
app/Filament/Resources/TenantResource.php
app/Filament/Resources/TIJobResource.php
app/Filament/Resources/UserResource.php
app/Filament/Resources/WebsiteResource.php
```

---

### Domain Mapping

#### **DOMAIN 1: LISTINGS MANAGEMENT** [40% Complete]

**Models:**
- ✅ `Website.php` (has GBP-ready fields: `business_context`, `target_audience`, `seo_goals`)

**Services:**
- ⚠️ `Platform/MockPlatformClient.php` - ACTIVE (generates synthetic data)
- ⚠️ `Platform/WordPressClient.php` - STUBBED (REST API skeleton exists)
- ⚠️ `Platform/ShopifyClient.php` - STUBBED (Admin API skeleton exists)
- ⚠️ `Platform/WooCommerceClient.php` - STUBBED (REST API skeleton exists)
- ⚠️ `Platform/PlatformClientFactory.php` - Returns mock only
- ⚠️ `Platform/PlatformConnectionValidator.php` - Not integrated

**Jobs:**
- ❌ None

**Filament Resources:**
- ✅ `WebsiteResource.php` - Can manage websites

**Database Records:**
- 9 websites

**Issues:**
- All platform integrations return mock data
- No Google Business Profile integration
- No listing sync functionality
- Connection fields exist but unused (connection_verified, last_connection_check)

**Completion:** 40% (structure ready, connections missing)

---

#### **DOMAIN 2: REVIEWS & REPUTATION** [0% Complete]

**Models:**
- ❌ None

**Services:**
- ❌ None

**Jobs:**
- ❌ None

**Filament Resources:**
- ❌ None

**Database Records:**
- None

**Issues:**
- Complete domain missing
- No review aggregation
- No sentiment analysis
- No response suggestions

**Completion:** 0%

---

#### **DOMAIN 3: SEO AUDIT** [80% Complete]

**Models:**
- ✅ `SeoIssue.php` - 1,286 records across 9 websites
- ⚠️ `SeoRecommendation.php` - EXISTS but 0 records (unused)
- ⚠️ `SeoKnowledgeBase.php` - EXISTS but 0 records (unused)

**Services:**
- ✅ `Audit/WebsiteAuditor.php` - FULLY FUNCTIONAL
  - Meta tag validation (title, description)
  - Content length analysis
  - Image alt text checking
  - H1 tag validation
  - Severity classification (critical/warning/info)
  - Category classification (meta/content/technical)
- ✅ `SeoScoreCalculator.php` - FULLY FUNCTIONAL
  - 3-component scoring (technical/content/optimization)
  - Grade calculation (A+ to F)
  - Issue-based deductions

**Jobs:**
- ✅ `AuditWebsiteJob.php` - Queue-based async auditing

**Filament Resources:**
- ✅ `SeoIssueResource.php` - Browse and filter issues
- ⚠️ `SeoKnowledgeBaseResource.php` - EXISTS but empty

**Widgets:**
- ✅ `SeoScoreOverviewWidget.php` - Dashboard display

**Database Records:**
- 1,286 SEO issues (415 on site #1, 117-118 on others)

**Current Checks:**
- ✅ Title length (30-60 chars)
- ✅ Meta description (120-160 chars)
- ✅ Missing meta description
- ✅ Image alt text
- ✅ Thin content (<300 chars)
- ✅ H1 tags
- ✅ HTTP errors

**Missing Checks:**
- ❌ Page speed / Core Web Vitals
- ❌ Mobile-friendliness
- ❌ Schema markup validation
- ❌ Robots.txt / Sitemap validation
- ❌ Internal/external link analysis
- ❌ Keyword density
- ❌ Competitor comparison
- ❌ Historical trend tracking
- ❌ HTTPS / Security headers
- ❌ Structured data errors

**Issues:**
- SeoScoreCalculator NOT called automatically after audits
- Website.seo_health_score field not updated
- No scheduled recurring audits

**Completion:** 80% (foundation solid, depth missing)

---

#### **DOMAIN 4: CONTENT GENERATION** [70% Complete]

**Models:**
- ✅ `TIJob.php` - 15 jobs (3 complete, 9 queued, 3 failed)
- ✅ `TITopicCluster.php` - 9 clusters across 3 complete jobs
- ✅ `TIPageBrief.php` - 0 records (structure exists, not populated)
- ⚠️ `TICostMetric.php` - EXISTS but 0 records (unused)

**Services:**
- ✅ `TopicalIntelligence/TIClient.php` - FULLY FUNCTIONAL
  - Job creation with quota checking
  - Status polling
  - Artifact retrieval
  - Cost estimation
- ✅ `TopicalIntelligence/JobOrchestrator.php` - Job lifecycle management
- ⚠️ `AI/OpenAIProvider.php` - EXISTS but not integrated
- ⚠️ `AI/SeoRecommendationService.php` - EXISTS but not integrated

**Jobs:**
- ✅ TI jobs handled by Python microservice (ti-service)
  - FastAPI REST API
  - Celery workers
  - DataForSEO integration
  - Semantic clustering (KMeans + sentence transformers)

**Filament Resources:**
- ✅ `TIJobResource.php` - Create jobs, view clusters
- ✅ `TIJobResource/RelationManagers/TopicClustersRelationManager.php`
- ✅ `TIJobResource/RelationManagers/PageBriefsRelationManager.php`

**Widgets:**
- ✅ `RecentTIJobsWidget.php` - Dashboard display

**Database Records:**
- 15 TI jobs
- 9 topic clusters (3 clusters per complete job)
- 0 page briefs (generation failing due to MinIO)

**Ti-Service Pipeline:**
1. ✅ Query collection (PAA, Related, Autocomplete) - 28 queries avg
2. ✅ Embedding generation (sentence-transformers)
3. ✅ Clustering (KMeans with n_samples // 20 formula)
4. ✅ Cluster storage in Laravel DB
5. ❌ Page brief generation - 0 records created
6. ❌ Artifact storage - MinIO not running

**Quality Issues (from 2025-11-13_Topical_Map_Analysis.md):**
- ❌ Silhouette score: 0.198 (poor clustering quality)
- ❌ No keyword weighting (volume, difficulty, CPC)
- ❌ No query normalization (duplicates, lemmatization)
- ❌ No SERP similarity integration
- ❌ No cluster labeling/summaries
- ❌ No caching layer (paying full API cost)
- ❌ Rigid cluster count formula

**Missing Features:**
- ❌ Actual AI content writing
- ❌ Content publishing to WordPress/Shopify
- ❌ Content calendar
- ❌ Content optimization suggestions
- ❌ Local SEO angle integration

**Completion:** 70% (strategy framework works, execution incomplete)

---

#### **DOMAIN 5: MEDIA OPTIMIZATION** [5% Complete]

**Models:**
- ❌ None

**Services:**
- ⚠️ `Audit/WebsiteAuditor.php` - Only DETECTS missing alt text

**Jobs:**
- ❌ None

**Filament Resources:**
- ❌ None

**Current Capabilities:**
- ✅ Detect missing image alt text
- ✅ Detect missing featured images

**Missing Features:**
- ❌ Image compression
- ❌ Image resizing
- ❌ Alt text generation (AI)
- ❌ Local image geo-tagging
- ❌ Media library management
- ❌ Lazy loading optimization
- ❌ Image format conversion (WebP)
- ❌ Background removal

**Completion:** 5% (detection only, no optimization)

---

#### **DOMAIN 6: SOCIAL MEDIA PUBLISHING** [0% Complete]

**Models:**
- ❌ None

**Services:**
- ❌ None

**Jobs:**
- ❌ None

**Filament Resources:**
- ❌ None

**Missing Features:**
- ❌ Cross-platform posting (Facebook, Instagram, Twitter, LinkedIn)
- ❌ Post scheduling
- ❌ Social media calendar
- ❌ Local content templates
- ❌ Performance tracking
- ❌ Hashtag suggestions

**Completion:** 0%

---

#### **DOMAIN 7: REPORTING & INSIGHTS** [50% Complete]

**Models:**
- ✅ `TenantMonthlyQuota.php` - 1 record (tracks usage)

**Services:**
- ⚠️ None dedicated to reporting

**Widgets:**
- ✅ `SeoScoreOverviewWidget.php` - SEO score display
- ✅ `RecentTIJobsWidget.php` - Recent TI jobs
- ✅ `QuotaUsageWidget.php` - Monthly quota tracking
- ⚠️ `SeoScoreWidget.php` - Website-specific score (in ViewWebsite page)

**Filament Resources:**
- ✅ `Dashboard.php` - Registers 3 widgets

**Current Capabilities:**
- ✅ SEO score visualization (total, grade, breakdown)
- ✅ Issue browsing and filtering
- ✅ TI job monitoring
- ✅ Quota usage tracking
- ✅ Basic website overview

**Missing Features:**
- ❌ Analytics dashboard (traffic, rankings, conversions)
- ❌ Local search ranking tracking
- ❌ Competitor analysis
- ❌ Performance trends (historical data)
- ❌ Exportable reports (PDF/CSV)
- ❌ Goal tracking
- ❌ Custom report builder
- ❌ Scheduled report delivery
- ❌ Data visualization (charts, graphs)

**Issues:**
- QuotaUsageWidget may crash if tenant() is null (non-tenant context)
- No historical tracking of scores/issues over time

**Completion:** 50% (basic visibility, advanced analytics missing)

---

#### **DOMAIN 8: USER & TENANT MANAGEMENT** [60% Complete]

**Models:**
- ✅ `User.php` - 2 users
- ✅ `Tenant` (via Stancl package) - 1 tenant
- ✅ `TenantMonthlyQuota.php` - Usage tracking

**Services:**
- ⚠️ Multi-tenancy handled by Stancl middleware

**Filament Resources:**
- ✅ `UserResource.php` - User CRUD
- ✅ `TenantResource.php` - Tenant CRUD

**Database Tables:**
- ✅ `tenants` - 1 record
- ✅ `users` - 2 records
- ✅ `tenant_users` - 2 records (pivot)
- ✅ `tenant_monthly_quotas` - 1 record
- ❌ `domains` - 0 records (custom domain mapping unused)

**Current Capabilities:**
- ✅ Multi-tenant data isolation (row-level via tenant_id)
- ✅ Automatic tenant scoping in queries
- ✅ Tenant context via middleware
- ✅ Usage quota tracking (cost limit, jobs limit)
- ✅ User authentication
- ✅ User-tenant relationships

**Missing Features:**
- ❌ Role-based access control (RBAC)
- ❌ Permissions system (no roles on User model)
- ❌ Team collaboration features
- ❌ User invitations
- ❌ Activity logs / audit trail
- ❌ White-label branding per tenant
- ❌ Custom domain mapping (domains table empty)
- ❌ Multi-location support (for agencies managing client locations)
- ❌ Hierarchical permissions (tenant → client → location)
- ❌ Granular per-resource permissions

**Issues:**
- No role field on User model
- No permission checks in controllers
- Domain mapping not configured
- No concept of "teams" or "workspaces"

**Completion:** 60% (foundation solid, collaboration layer missing)

---

## DOMAIN MATURITY MATRIX

| Domain | Completion | Models | Services | Jobs | Widgets | Resources | Priority |
|--------|-----------|--------|----------|------|---------|-----------|----------|
| 1. Listings Management | 40% | 1 | 6 | 0 | 0 | 1 | HIGH |
| 2. Reviews & Reputation | 0% | 0 | 0 | 0 | 0 | 0 | HIGH |
| 3. SEO Audit | 80% | 3 | 2 | 1 | 1 | 2 | MEDIUM |
| 4. Content Generation | 70% | 4 | 4 | 1* | 1 | 1 | MEDIUM |
| 5. Media Optimization | 5% | 0 | 1 | 0 | 0 | 0 | LOW |
| 6. Social Media | 0% | 0 | 0 | 0 | 0 | 0 | LOW |
| 7. Reporting & Insights | 50% | 1 | 0 | 0 | 4 | 1 | HIGH |
| 8. User Management | 60% | 3 | 0 | 0 | 0 | 2 | MEDIUM |

**Overall Completion:** 38% across all 8 domains

*Job handled by Python microservice

---

## TASK 2: SUB-DOMAIN OPPORTUNITIES

### High-Value Domain Expansions

#### **DOMAIN 3: SEO AUDIT → 6 Sub-Domains**

Current implementation covers only basic technical SEO. Break into:

```
SEO Audit (Current: 80% of basics)
├── Technical SEO (80% complete)
│   ├── ✅ Meta tags
│   ├── ✅ Title tags
│   ├── ✅ H1 tags
│   ├── ❌ Schema markup
│   ├── ❌ Robots.txt
│   └── ❌ Sitemap validation
│
├── Content Quality (0% complete) [NEW SUB-DOMAIN]
│   ├── ❌ Readability scoring
│   ├── ❌ Keyword density
│   ├── ❌ Content uniqueness
│   ├── ❌ Topic coverage
│   └── ❌ Content freshness
│
├── Performance (0% complete) [NEW SUB-DOMAIN]
│   ├── ❌ Page speed (Core Web Vitals)
│   ├── ❌ Server response time
│   ├── ❌ Resource optimization
│   ├── ❌ Caching analysis
│   └── ❌ Bundle size
│
├── Link Profile (0% complete) [NEW SUB-DOMAIN]
│   ├── ❌ Internal linking
│   ├── ❌ External links
│   ├── ❌ Broken links
│   ├── ❌ Anchor text analysis
│   └── ❌ Link depth
│
├── Mobile Experience (0% complete) [NEW SUB-DOMAIN]
│   ├── ❌ Mobile-friendliness
│   ├── ❌ Responsive design
│   ├── ❌ Touch targets
│   ├── ❌ Viewport configuration
│   └── ❌ Mobile page speed
│
└── Local Signals (0% complete) [NEW SUB-DOMAIN]
    ├── ❌ NAP consistency
    ├── ❌ Local schema markup
    ├── ❌ Local citations
    ├── ❌ Google Business Profile optimization
    └── ❌ Location-specific content
```

**Recommendation:** Implement sub-domains in order: Performance → Content Quality → Mobile → Link Profile → Local Signals

---

#### **DOMAIN 4: CONTENT GENERATION → 5 Sub-Domains**

Current implementation covers only research/strategy. Break into:

```
Content Generation (Current: 70% of strategy)
├── Topical Research (70% complete)
│   ├── ✅ Query collection (PAA, Related, Autocomplete)
│   ├── ✅ Semantic clustering
│   ├── ✅ Topic cluster creation
│   ├── ⚠️ Page brief structure (0 generated)
│   └── ❌ Cluster labeling/summaries
│
├── Content Writing (0% complete) [NEW SUB-DOMAIN]
│   ├── ❌ AI article generation
│   ├── ❌ Outline expansion
│   ├── ❌ Section writing
│   ├── ❌ Tone/voice customization
│   └── ❌ Multi-language support
│
├── Content Optimization (20% complete) [NEW SUB-DOMAIN]
│   ├── ✅ Meta tag suggestions (in briefs)
│   ├── ❌ Keyword placement optimization
│   ├── ❌ Readability improvements
│   ├── ❌ Internal linking suggestions
│   └── ❌ Content scoring
│
├── Publishing Workflow (10% complete) [NEW SUB-DOMAIN]
│   ├── ⚠️ WordPress client (stubbed)
│   ├── ⚠️ Shopify client (stubbed)
│   ├── ❌ Draft management
│   ├── ❌ Approval workflow
│   └── ❌ Scheduled publishing
│
└── Content Calendar (0% complete) [NEW SUB-DOMAIN]
    ├── ❌ Editorial calendar
    ├── ❌ Topic scheduling
    ├── ❌ Content pipeline tracking
    ├── ❌ Deadline management
    └── ❌ Team assignment
```

**Recommendation:** Implement sub-domains in order: Content Writing → Publishing Workflow → Content Optimization → Calendar Management

---

#### **DOMAIN 7: REPORTING & INSIGHTS → 4 Sub-Domains**

Current implementation shows basic metrics. Break into:

```
Reporting & Insights (Current: 50% of basics)
├── Dashboard Widgets (70% complete)
│   ├── ✅ SEO score overview
│   ├── ✅ Recent TI jobs
│   ├── ✅ Quota usage
│   └── ❌ Traffic trends
│
├── Analytics (0% complete) [NEW SUB-DOMAIN]
│   ├── ❌ Traffic analysis
│   ├── ❌ Ranking tracking
│   ├── ❌ Conversion tracking
│   ├── ❌ User behavior
│   └── ❌ Goal completion
│
├── Competitor Analysis (0% complete) [NEW SUB-DOMAIN]
│   ├── ❌ Competitor tracking
│   ├── ❌ SERP position comparison
│   ├── ❌ Content gap analysis
│   ├── ❌ Backlink comparison
│   └── ❌ Keyword overlap
│
└── Report Generation (0% complete) [NEW SUB-DOMAIN]
    ├── ❌ PDF export
    ├── ❌ CSV export
    ├── ❌ Scheduled reports
    ├── ❌ Custom report builder
    └── ❌ White-label reports
```

**Recommendation:** Implement sub-domains in order: Analytics → Report Generation → Competitor Analysis

---

## TASK 3: WORKFLOW & AI AGENT IDENTIFICATION

### Current Automated Workflows

#### **WORKFLOW 1: SEO Audit** [90% Automated]

**Trigger:** User clicks "Run Audit" button in WebsiteResource

**Steps:**
1. ✅ `AuditWebsiteJob` dispatched to queue
2. ✅ `WebsiteAuditor->audit()` executes
3. ✅ `PlatformClientFactory::make()` returns MockPlatformClient
4. ✅ Fetches 50 mock posts
5. ✅ `analyzePost()` runs for each post
6. ✅ Creates `SeoIssue` records in database
7. ✅ Updates `Website->total_issues` count
8. ❌ **MISSING:** Call `SeoScoreCalculator->calculateScore()`
9. ❌ **MISSING:** Update `Website->seo_health_score`

**Status:** 90% automated (missing score update step)

**Fix Required:** Add 2 lines in app/Jobs/AuditWebsiteJob.php:118
```php
$calculator = new \App\Services\SeoScoreCalculator();
$score = $calculator->calculateScore($website);
$website->update(['seo_health_score' => $score['total']]);
```

---

#### **WORKFLOW 2: TI Job Processing** [70% Automated]

**Trigger:** User creates TI job in TIJobResource

**Steps:**
1. ✅ Job created in Laravel DB (status: QUEUED)
2. ✅ Sent to ti-service via HTTP POST /v1/jobs
3. ✅ Celery worker picks up task
4. ✅ **Step 1:** Query collection (DataForSEO PAA, Related, Autocomplete)
5. ✅ **Step 2:** Embedding generation (sentence-transformers)
6. ✅ **Step 3:** Clustering (KMeans with n_samples // 20)
7. ✅ **Step 4:** Save clusters to Laravel DB via webhook
8. ❌ **Step 5 FAILS:** Upload artifacts to MinIO (MinIO not running)
9. ❌ **MISSING:** Generate page briefs (0 records created)
10. ✅ **Step 6:** Update job status in Laravel DB

**Status:** 70% automated (MinIO failure blocks completion)

**Issues:**
- MinIO S3 service not running (port 9000)
- Page briefs not generated despite structure existing
- No webhook retry logic
- Clustering quality poor (Silhouette: 0.198)

**Fixes Required:**
1. Start MinIO service OR use local filesystem storage
2. Implement page brief generation in ti-service
3. Apply 2025-11-13_Topical_Map_Analysis.md recommendations

---

#### **WORKFLOW 3: Dashboard Load** [60% Working]

**Trigger:** User visits Filament dashboard

**Steps:**
1. ✅ Load `Dashboard.php`
2. ✅ Render `SeoScoreOverviewWidget` - WORKS
3. ✅ Render `RecentTIJobsWidget` - WORKS
4. ⚠️ Render `QuotaUsageWidget` - MAY CRASH if tenant() is null
5. ✅ Display data

**Status:** 60-100% working (depends on tenant context)

**Issue:** QuotaUsageWidget:17 calls `tenant()->id` which crashes in non-tenant context

**Fix Required:** Add null check in app/Filament/Widgets/QuotaUsageWidget.php:17
```php
if (!tenant()) {
    return [];
}
```

---

### Potential AI Agent Tasks

#### **DOMAIN 2: REVIEWS & REPUTATION** [AI-Ready]

**Agent Opportunities:**
- ✅ **Review Sentiment Analysis** (OpenAI API)
  - Input: Review text
  - Output: Sentiment score (1-5), category (positive/negative/neutral)
  - Model: GPT-4 or fine-tuned classifier
  - Cost: ~$0.002 per review
  - Time to implement: 4-6 hours

- ✅ **Review Response Suggestions** (GPT-4)
  - Input: Review text, business context, brand voice
  - Output: Personalized response draft
  - Model: GPT-4
  - Cost: ~$0.01 per response
  - Time to implement: 6-8 hours

- ✅ **Review Summarization** (GPT-4)
  - Input: Multiple reviews
  - Output: Summary of common themes, sentiment trends
  - Model: GPT-4
  - Cost: ~$0.05 per 100 reviews
  - Time to implement: 4-6 hours

- ✅ **Alert Generation** (Rule-based + AI)
  - Trigger: New negative review (sentiment < 2)
  - Action: Notify user, suggest response
  - Time to implement: 3-4 hours

---

#### **DOMAIN 3: SEO AUDIT** [Partial AI Use]

**Agent Opportunities:**
- ✅ **Fix Suggestions** (Already doing - rule-based)
  - Current: Hardcoded recommendations per issue type
  - Upgrade: GPT-4 context-aware suggestions
  - Time to implement: 4-6 hours

- ⚠️ **Priority Ranking** (AI Enhancement)
  - Current: Severity-based (critical > warning > info)
  - Upgrade: ML-based ranking considering business goals, traffic, conversion impact
  - Model: Custom scoring model
  - Time to implement: 8-12 hours

- ✅ **Content Improvement Suggestions** (GPT-4)
  - Input: Thin content page, target keyword
  - Output: Outline expansion suggestions, topics to cover
  - Model: GPT-4
  - Cost: ~$0.02 per page
  - Time to implement: 6-8 hours

- ✅ **Keyword Optimization Hints** (Already doing via TI)
  - Current: TI provides semantic keywords in clusters
  - Already implemented: 70%

---

#### **DOMAIN 4: CONTENT GENERATION** [High AI Potential]

**Agent Opportunities:**
- ✅ **Full Article Writing** (GPT-4)
  - Input: Page brief, outline, target keywords
  - Output: Complete article (500-2000 words)
  - Model: GPT-4 (gpt-4-turbo for cost efficiency)
  - Cost: ~$0.10-$0.30 per article
  - Time to implement: 10-15 hours

- ✅ **Meta Tag Generation** (Already in briefs - partially)
  - Current: Brief structure includes meta suggestions
  - Issue: Not actually generated (0 page briefs created)
  - Time to fix: 2-4 hours (fix MinIO + brief generation)

- ✅ **Image Alt Text Generation** (Vision AI)
  - Input: Image URL
  - Output: Descriptive alt text with keywords
  - Model: GPT-4 Vision
  - Cost: ~$0.01 per image
  - Time to implement: 6-8 hours

- ✅ **Content Repurposing** (GPT-4)
  - Input: Long article
  - Output: Social posts, meta descriptions, email snippets
  - Model: GPT-4
  - Cost: ~$0.05 per repurposing
  - Time to implement: 8-10 hours

---

#### **DOMAIN 5: MEDIA OPTIMIZATION** [Mixed AI/Tools]

**Agent Opportunities:**
- ✅ **Image Tagging** (Vision AI)
  - Input: Image URL
  - Output: Tags, categories, objects detected
  - Model: GPT-4 Vision or Google Cloud Vision
  - Cost: ~$0.005 per image
  - Time to implement: 6-8 hours

- ⚠️ **Background Removal** (External service, not pure AI)
  - Service: remove.bg API or Cloudinary
  - Cost: ~$0.02 per image
  - Time to implement: 4-6 hours

- ❌ **Image Compression** (Tool-based, NOT AI)
  - Tool: ImageOptim, TinyPNG API, Sharp.js
  - Not an AI task
  - Time to implement: 4-6 hours

- ✅ **Video Thumbnail Selection** (Vision AI)
  - Input: Video file
  - Output: Best frame for thumbnail
  - Model: Custom ML model or GPT-4 Vision
  - Time to implement: 12-16 hours (complex)

---

#### **DOMAIN 6: SOCIAL MEDIA PUBLISHING** [High AI Potential]

**Agent Opportunities:**
- ✅ **Post Generation** (GPT-4)
  - Input: Article content, platform, brand voice
  - Output: Platform-optimized post (Twitter: 280 chars, LinkedIn: longer)
  - Model: GPT-4
  - Cost: ~$0.01 per post
  - Time to implement: 8-10 hours

- ✅ **Hashtag Suggestions** (GPT-4 + Trending Data)
  - Input: Post content, industry
  - Output: Relevant hashtags (trending + evergreen)
  - Model: GPT-4 + external trending API
  - Cost: ~$0.005 per suggestion set
  - Time to implement: 6-8 hours

- ⚠️ **Best Time to Post** (Analytics-based, not pure AI)
  - Requires: Historical engagement data
  - Algorithm: ML-based pattern detection
  - Time to implement: 12-16 hours (needs data collection first)

- ❌ **Post Scheduling** (Automation, NOT AI)
  - Tool: Queue system (Laravel queue or Cron)
  - Not an AI task
  - Time to implement: 4-6 hours

---

#### **DOMAIN 7: REPORTING & INSIGHTS** [AI Enhancement]

**Agent Opportunities:**
- ✅ **Insight Generation** (GPT-4)
  - Input: Metrics data (traffic, rankings, issues)
  - Output: Natural language insights, trends, recommendations
  - Model: GPT-4
  - Cost: ~$0.02 per insight generation
  - Time to implement: 8-10 hours

- ✅ **Trend Detection** (GPT-4 + Analysis)
  - Input: Historical data time series
  - Output: Detected trends, anomalies, predictions
  - Model: GPT-4 for interpretation + statistical analysis
  - Time to implement: 10-12 hours

- ✅ **Recommendation Engine** (Already doing in SEO)
  - Current: Rule-based recommendations per issue
  - Upgrade: GPT-4 context-aware, personalized recommendations
  - Time to implement: 6-8 hours

- ✅ **Report Narration** (GPT-4)
  - Input: Report data (scores, issues, metrics)
  - Output: Executive summary in natural language
  - Model: GPT-4
  - Cost: ~$0.05 per report
  - Time to implement: 6-8 hours

---

### AI Implementation Summary

**Already Using AI:**
- ⚠️ TI clustering (ML-based: sentence transformers + KMeans) - 70% complete
- ❌ OpenAIProvider exists but NOT integrated

**Easy to Add (<1 week):**
1. Review sentiment analysis (4-6 hours)
2. Review response suggestions (6-8 hours)
3. Fix suggestions upgrade (4-6 hours)
4. Meta tag generation (fix MinIO: 2-4 hours)
5. Social post generation (8-10 hours)
6. Report insights (8-10 hours)

**Medium Complexity (1-2 weeks):**
1. Full article writing (10-15 hours)
2. Content improvement suggestions (6-8 hours)
3. Image alt text generation (6-8 hours)
4. Hashtag suggestions (6-8 hours)
5. Content repurposing (8-10 hours)
6. Image tagging (6-8 hours)

**Complex (2-4 weeks):**
1. Priority ranking ML (8-12 hours)
2. Trend detection (10-12 hours)
3. Video thumbnail selection (12-16 hours)
4. Best time to post (12-16 hours + data collection)

---

## QUICK WINS (< 4 hours each)

### Priority Order for Immediate Impact

#### **1. Fix SEO Score Update After Audit** [1 hour]
**Domain:** SEO Audit
**Issue:** SeoScoreCalculator not called after audits
**Impact:** Website.seo_health_score always 0 or stale

**Fix:**
```php
// File: app/Jobs/AuditWebsiteJob.php
// After line 45 (audit complete), add:

$calculator = new \App\Services\SeoScoreCalculator();
$score = $calculator->calculateScore($website);
$website->update(['seo_health_score' => $score['total']]);

Log::info('SEO score updated', [
    'website_id' => $website->id,
    'score' => $score['total'],
    'grade' => $score['grade']
]);
```

**Testing:** Run audit on website #1, verify seo_health_score updates

---

#### **2. Fix QuotaUsageWidget Crash** [30 minutes]
**Domain:** Reporting & Insights
**Issue:** tenant()->id crashes in non-tenant context
**Impact:** Dashboard unusable in central admin panel

**Fix:**
```php
// File: app/Filament/Widgets/QuotaUsageWidget.php
// Replace getViewData() method:

protected function getViewData(): array
{
    if (!tenant()) {
        return [
            'quota' => null,
            'spendPercentage' => 0,
            'jobsPercentage' => 0,
            'daysRemaining' => 0,
            'spendColor' => 'gray',
            'jobsColor' => 'gray',
        ];
    }

    // ... rest of existing code
}
```

**Testing:** Visit dashboard in tenant and non-tenant context

---

#### **3. Add User Role Field** [2 hours]
**Domain:** User & Tenant Management
**Issue:** No role-based permissions
**Impact:** Prepare for future RBAC

**Fix:**
1. Create migration: `php artisan make:migration add_role_to_users_table`
```php
Schema::table('users', function (Blueprint $table) {
    $table->string('role')->default('viewer')->after('email');
    // Roles: admin, manager, editor, viewer
});
```

2. Update User model:
```php
protected $fillable = [..., 'role'];

public function isAdmin(): bool {
    return $this->role === 'admin';
}
```

3. Update UserResource form to include role select

**Testing:** Create user with role, verify database

---

#### **4. Add Website Sync Status Fields** [2 hours]
**Domain:** Listings Management
**Issue:** No tracking of platform connection health
**Impact:** Users can't see if WordPress/Shopify sync is working

**Fix:**
1. Fields already exist: connection_verified, last_connection_check, connection_error
2. Add method to Website model:
```php
public function checkConnection(): bool
{
    try {
        $client = PlatformClientFactory::make($this);
        $posts = $client->getPosts(limit: 1);

        $this->update([
            'connection_verified' => true,
            'last_connection_check' => now(),
            'connection_error' => null,
        ]);

        return true;
    } catch (\Exception $e) {
        $this->update([
            'connection_verified' => false,
            'last_connection_check' => now(),
            'connection_error' => $e->getMessage(),
        ]);

        return false;
    }
}
```

3. Add "Test Connection" button to WebsiteResource

**Testing:** Click "Test Connection" on website

---

#### **5. Create Review Model** [3 hours]
**Domain:** Reviews & Reputation
**Issue:** No structure for future review features
**Impact:** Foundation for review aggregation

**Fix:**
1. Create migration:
```bash
php artisan make:model Review -m
```

```php
Schema::create('reviews', function (Blueprint $table) {
    $table->id();
    $table->foreignId('website_id')->constrained()->onDelete('cascade');
    $table->string('platform'); // google, yelp, facebook
    $table->string('external_id')->nullable();
    $table->string('reviewer_name');
    $table->integer('rating'); // 1-5
    $table->text('review_text')->nullable();
    $table->text('reply_text')->nullable();
    $table->timestamp('reviewed_at');
    $table->timestamp('replied_at')->nullable();
    $table->string('sentiment')->nullable(); // positive, negative, neutral
    $table->float('sentiment_score')->nullable();
    $table->json('metadata')->nullable();
    $table->timestamps();
});
```

2. Create ReviewResource

**Testing:** Manually create review record, view in admin

---

#### **6. Fix MinIO Issue / Use Local Storage** [2 hours]
**Domain:** Content Generation
**Issue:** TI job artifacts fail to upload
**Impact:** Can't download IA/PageSpecs, page briefs not generated

**Option A: Start MinIO**
```bash
# If minio.exe exists in root
./minio.exe server minio-data --console-address ":9001"
```

**Option B: Switch to Local Filesystem** (Recommended for MVP)
```python
# File: ti-service/app/config.py
# Change S3_ENABLED = False

# File: ti-service/app/services/storage.py
# Implement local file storage fallback
```

**Testing:** Run TI job, verify artifacts created

---

### Quick Wins Summary

| # | Task | Domain | Time | Impact | Difficulty |
|---|------|--------|------|--------|----------|
| 1 | Fix SEO score update | SEO Audit | 1h | HIGH | Easy |
| 2 | Fix quota widget crash | Reporting | 30m | HIGH | Easy |
| 3 | Add user roles | User Mgmt | 2h | MEDIUM | Easy |
| 4 | Add sync status | Listings | 2h | MEDIUM | Easy |
| 5 | Create Review model | Reviews | 3h | MEDIUM | Easy |
| 6 | Fix MinIO/storage | Content | 2h | HIGH | Medium |

**Total:** 10.5 hours to improve 5/8 domains significantly

---

## RECOMMENDED ARCHITECTURE

### Option 1: Keep Current Structure [Recommended for Now]

**Pros:**
- No disruption
- Team familiar with current layout
- Focus on features, not refactoring

**Cons:**
- Services not organized by domain
- Harder to scale to full DDD

**Keep as-is until:** Domain count reaches 15+ services per domain

---

### Option 2: Reorganize to Domain-Driven Structure

**Proposed:**
```
app/
├── Domains/
│   ├── Listings/
│   │   ├── Models/
│   │   │   └── Website.php
│   │   ├── Services/
│   │   │   ├── PlatformClientFactory.php
│   │   │   ├── WordPressClient.php
│   │   │   ├── ShopifyClient.php
│   │   │   └── MockPlatformClient.php
│   │   ├── Jobs/
│   │   └── Resources/
│   │       └── WebsiteResource.php
│   │
│   ├── Reviews/
│   │   ├── Models/
│   │   │   └── Review.php [NEW]
│   │   ├── Services/
│   │   │   ├── ReviewAggregator.php [NEW]
│   │   │   └── SentimentAnalyzer.php [NEW]
│   │   └── Resources/
│   │
│   ├── SeoAudit/
│   │   ├── Models/
│   │   │   ├── SeoIssue.php
│   │   │   └── SeoRecommendation.php
│   │   ├── Services/
│   │   │   ├── WebsiteAuditor.php
│   │   │   ├── SeoScoreCalculator.php
│   │   │   ├── PerformanceAuditor.php [NEW]
│   │   │   └── ContentQualityAuditor.php [NEW]
│   │   ├── Jobs/
│   │   │   └── AuditWebsiteJob.php
│   │   └── Resources/
│   │
│   ├── Content/
│   │   ├── Models/
│   │   │   ├── TIJob.php
│   │   │   ├── TITopicCluster.php
│   │   │   └── TIPageBrief.php
│   │   ├── Services/
│   │   │   ├── TIClient.php
│   │   │   ├── ContentWriter.php [NEW]
│   │   │   └── ContentOptimizer.php [NEW]
│   │   └── Resources/
│   │
│   ├── Media/
│   │   └── [to be created]
│   │
│   ├── Social/
│   │   └── [to be created]
│   │
│   ├── Reporting/
│   │   ├── Models/
│   │   │   └── TenantMonthlyQuota.php
│   │   ├── Widgets/
│   │   │   ├── SeoScoreOverviewWidget.php
│   │   │   ├── RecentTIJobsWidget.php
│   │   │   └── QuotaUsageWidget.php
│   │   └── Services/
│   │       └── ReportGenerator.php [NEW]
│   │
│   └── UserManagement/
│       ├── Models/
│       │   ├── User.php
│       │   └── Tenant.php
│       └── Resources/
```

**Time to Refactor:** 6-8 hours
**Benefits:** Clear domain boundaries, easier to find code
**Risks:** Breaking changes, namespace updates, team learning curve

**Decision:** **NO, not yet.** Wait until we have 3+ services per domain to justify reorganization.

---

## QUESTIONS FOR NEXT STEPS

### 1. Which domains should we prioritize?

**Based on business goals:**

If goal is **local SEO platform** (topical map):
- Priority 1: Reviews & Reputation (0% → critical gap)
- Priority 2: Listings Management (40% → complete platform integrations)
- Priority 3: Reporting & Insights (50% → add analytics)

If goal is **content SEO platform** (current direction):
- Priority 1: Content Generation (70% → finish page briefs + AI writing)
- Priority 2: SEO Audit (80% → add performance + content quality)
- Priority 3: Reporting & Insights (50% → add analytics + exports)

**Recommendation:** Clarify business direction first (see STRATEGIC_ANALYSIS.md Option A vs B vs C)

---

### 2. Should we fix existing domains or add new ones first?

**Option A: Fix Existing** (Recommended)
- Complete Content Generation to 90% (AI writing + publishing)
- Complete SEO Audit to 95% (performance + mobile sub-domains)
- Fix all quick wins (10.5 hours)

**Option B: Add New Domains**
- Build Reviews & Reputation from 0% to 60%
- Build Social Media from 0% to 40%

**Recommendation:** **Fix existing domains first.** Higher ROI, less risk, faster time-to-value.

---

### 3. Is the topical map structure final or can we adjust?

**Current Misalignment:**
- Topical map assumes **local SEO platform** (GBP, reviews, citations)
- SearchPal is **content SEO platform** (audits, content strategy, CMS)

**Adjustment Options:**
1. Modify topical map to match content SEO domains
2. Pivot SearchPal to match local SEO topical map
3. Keep both and build hybrid

**Recommendation:** See STRATEGIC_ANALYSIS.md for detailed options analysis.

---

### 4. What's the timeline for completing all 8 domains?

**Current State:** 38% complete across 8 domains

**To reach 80% completion:**

**Fast Track (Option B from strategic analysis):**
- Weeks 1-2: Quick wins + TI quality fixes (10.5 hours + 4-6 hours)
- Weeks 3-10: AI content generation + publishing (8 weeks)
- Weeks 11-18: Technical SEO depth + analytics (8 weeks)
- Weeks 19-28: Team features + advanced reporting (10 weeks)
- **Total: 28 weeks (7 months)** to 80% across content-focused domains

**Full Local SEO Pivot (Option A):**
- **Total: 34 weeks (8.5 months)** to 80% across all 8 local SEO domains

---

### 5. Do we need to hire specialists for certain domains?

**Current Team Capabilities (Inferred):**
- ✅ Laravel backend development
- ✅ Python/FastAPI microservices
- ✅ Filament admin panels
- ✅ Basic ML (clustering, embeddings)

**Needed Specialists:**

**For Local SEO Pivot:**
- Google Business Profile API specialist (3-4 weeks consulting)
- Review platform integration specialist (2-3 weeks)
- Local SEO domain expert (ongoing advisor)

**For Content SEO Enhancement:**
- OpenAI/GPT-4 integration specialist (1-2 weeks consulting)
- Technical SEO auditor (define performance checks) (1 week consulting)
- DevOps for MinIO/infrastructure (1 week)

**Recommendation:** Hire 1-2 week consultants for specific gaps, not full-time specialists yet.

---

## SUMMARY & NEXT STEPS

### Current State
- 38% complete across 8 domains
- 2 domains strong (SEO Audit 80%, Content 70%)
- 2 domains missing (Reviews 0%, Social 0%)
- 4 domains partial (Listings 40%, Media 5%, Reporting 50%, Users 60%)

### Immediate Actions (This Week)
1. ✅ Complete 6 quick wins (10.5 hours total)
2. ✅ Decide business direction (local vs content SEO)
3. ✅ Fix TI quality issues (4-6 hours)

### Short-term (Next 4 Weeks)
1. Implement 3-5 easy AI agents (review sentiment, content writing, report insights)
2. Complete Content Generation domain to 90%
3. Add Performance and Content Quality sub-domains to SEO Audit

### Long-term (6-12 Months)
1. Reach 80% completion on prioritized domains
2. Build 2-3 missing domains (Reviews, Social, or Analytics)
3. Consider domain-driven architecture refactor if team grows

**Decision Point:** Review STRATEGIC_ANALYSIS.md and choose Option A, B, or C before proceeding.
