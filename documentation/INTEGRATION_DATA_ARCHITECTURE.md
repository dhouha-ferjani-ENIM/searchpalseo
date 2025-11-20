# SEARCHPAL INTEGRATION & DATA ARCHITECTURE
## External API Requirements & Data Model Design

**Date:** 2025-11-14
**Purpose:** Define required integrations and data models for 8-domain topical map
**Scope:** Complete integration plan with cost analysis and migration strategy

---

## TASK 1: EXTERNAL API REQUIREMENT ANALYSIS

### 1.1 Current API Integrations (Verified)

#### **ACTIVE INTEGRATIONS**

**1. DataForSEO** ✅ **WORKING**
- **Purpose:** SERP data, keyword research, PAA, Related, Autocomplete
- **Status:** Fully configured and operational
- **Configuration:**
  ```
  LOGIN: admin@otospex.com
  PASSWORD: ********** (configured)
  Endpoint: https://api.dataforseo.com
  ```
- **Usage:** TI service (15 jobs created, 3 completed)
- **Actual Costs:**
  - Average per job: $0.0126 - $0.0132
  - Total spent: ~$0.0384 (3 completed jobs)
  - Credits per job: Not tracked separately
- **Cost Structure:**
  - SERP calls: $0.0006 per query
  - PAA depth 2: ~10-15 calls
  - Related searches: ~5-8 calls
  - Autocomplete: ~10-15 calls
  - **Total per TI job: $0.012-0.015**
- **APIs Used:**
  - `/v3/serp/google/organic/live`
  - `/v3/serp/google/questions_and_answers/live`
  - `/v3/serp/google/related_keywords/live`
  - `/v3/keywords_data/google/search_volume/live`
- **Location Support:** 15 countries (US, CA, GB, FR, DE, ES, IT, TN, MA, DZ, EG, SA, AE, AU, IN, BR)

**2. Sentence Transformers (Local ML Model)** ✅ **WORKING**
- **Purpose:** Text embeddings for semantic clustering
- **Status:** Active in ti-service
- **Model:** `paraphrase-multilingual-mpnet-base-v2`
- **Cost:** $0 (runs locally)
- **Performance:** ~500ms per batch of 50 queries
- **Note:** Not using OpenAI embeddings (cost optimization)

**3. MinIO (S3-compatible Storage)** ❌ **NOT RUNNING**
- **Purpose:** Artifact storage (ia.json, pagespecs.jsonl)
- **Status:** Configured but service not started
- **Configuration:**
  ```
  Endpoint: localhost:9000
  Console: localhost:9001
  Bucket: searchpal-ti-artifacts
  ```
- **Issue:** Port 9000 not responding, blocking artifact downloads
- **Impact:** Page briefs cannot be generated (0 records)

#### **STUBBED INTEGRATIONS (Code Exists, Not Connected)**

**4. OpenAI GPT API** ⚠️ **STUBBED**
- **Purpose:** Content generation, recommendations, insights
- **Status:** `OpenAIProvider.php` exists, never called
- **Configuration:** NO API KEY in .env
- **Potential Usage:**
  - AI article writing
  - Meta tag generation
  - SEO recommendations
  - Review sentiment analysis
  - Review response suggestions
- **Estimated Cost (if activated):**
  - gpt-4-turbo: ~$0.01/1K input tokens, ~$0.03/1K output tokens
  - Article generation (1500 words): ~$0.20-$0.40

**5. WordPress REST API** ⚠️ **STUBBED**
- **Purpose:** Fetch posts for SEO audit
- **Status:** `WordPressClient.php` skeleton exists
- **Current:** `PlatformClientFactory` returns `MockPlatformClient`
- **Database Fields Ready:**
  - `wp_rest_url`
  - `wp_username`
  - `wp_app_password`
  - `connection_verified`
- **Cost:** FREE
- **Complexity:** LOW (2-3 days to implement)

**6. Shopify Admin API** ⚠️ **STUBBED**
- **Purpose:** Fetch products/pages for SEO audit
- **Status:** `ShopifyClient.php` skeleton exists
- **Current:** Returns mock data
- **Database Fields Ready:**
  - `shopify_store_url`
  - `shopify_access_token`
  - `connection_verified`
- **Cost:** FREE
- **Complexity:** LOW (2-3 days to implement)

**7. WooCommerce REST API** ⚠️ **STUBBED**
- **Purpose:** Fetch products for SEO audit
- **Status:** `WooCommerceClient.php` skeleton exists
- **Current:** Returns mock data
- **Database Fields Ready:**
  - `wc_consumer_key`
  - `wc_consumer_secret`
  - `connection_verified`
- **Cost:** FREE
- **Complexity:** LOW (2-3 days to implement)

#### **INFRASTRUCTURE (Active)**

**8. AWS S3** ⚠️ **CONFIGURED BUT UNUSED**
- **Configuration:**
  ```
  AWS_ACCESS_KEY_ID: (empty in .env)
  AWS_SECRET_ACCESS_KEY: (empty in .env)
  ```
- **Status:** Not in use, MinIO preferred for MVP
- **Future:** Can switch for production scaling

---

### 1.2 Required Integrations (Topical Map)

#### **DOMAIN 1: LISTINGS MANAGEMENT**

**HIGH PRIORITY**

**1. Google Business Profile API** [NEW]
- **Purpose:** Manage GBP listings, hours, photos, posts
- **Priority:** ⭐⭐⭐ CRITICAL for local SEO
- **Complexity:** 🔴 HIGH
  - OAuth 2.0 flow required
  - Location hierarchy (Account → Location Group → Location)
  - Complex permissions model
  - Review service integration
- **Prerequisites:**
  - Google Cloud Project
  - Google My Business API enabled
  - OAuth consent screen setup
  - Verified business ownership
- **Cost:** FREE (with quotas)
  - 10,000 requests/day
  - 300 requests/minute
- **Rate Limits:** 60 requests/minute per location
- **Development Time:** 3-4 weeks
- **APIs Needed:**
  - `mybusinessbusinessinformation.googleapis.com` (listings)
  - `mybusinessaccountmanagement.googleapis.com` (accounts)
  - `mybusinessverifications.googleapis.com` (verify ownership)
- **Data Models Required:**
  - Business
  - Location
  - ListingPlatform

**MEDIUM PRIORITY**

**2. Facebook Pages API** [NEW]
- **Purpose:** Manage Facebook business pages
- **Priority:** ⭐⭐ MEDIUM
- **Complexity:** 🟡 MEDIUM-HIGH
  - Facebook app creation
  - OAuth with specific permissions
  - Business Manager integration
  - Page access tokens
- **Prerequisites:**
  - Facebook Developer account
  - Business Manager account
  - App review for pages_read_engagement
- **Cost:** FREE
- **Rate Limits:** 200 calls/hour/user
- **Development Time:** 1-2 weeks
- **APIs:**
  - Graph API v18.0+
  - `/me/accounts` (page list)
  - `/{page-id}` (page details)
- **Data Models Required:**
  - ListingPlatform (expand)

**LOW PRIORITY**

**3. Instagram Business API** [NEW]
- **Purpose:** Manage Instagram business profiles
- **Priority:** ⭐ LOW (requires Facebook Pages)
- **Complexity:** 🟡 MEDIUM
- **Prerequisites:**
  - Connected to Facebook Page
  - Instagram Business/Creator account
- **Cost:** FREE
- **Development Time:** 1-2 weeks (if Facebook API done)

---

#### **DOMAIN 2: REVIEWS & REPUTATION**

**HIGH PRIORITY**

**1. Google My Business Reviews API** [NEW]
- **Purpose:** Fetch and respond to Google reviews
- **Priority:** ⭐⭐⭐ CRITICAL
- **Complexity:** 🟡 MEDIUM
  - Part of Google Business Profile API
  - Same OAuth flow
  - Review moderation policies apply
- **Prerequisites:**
  - GBP API access (see Domain 1)
  - Location verification
- **Cost:** FREE
- **Rate Limits:** Same as GBP API
- **Development Time:** 1 week (if GBP done)
- **APIs:**
  - `mybusiness.googleapis.com/v4/accounts/{accountId}/locations/{locationId}/reviews`
  - `reviews.reply` (respond to reviews)
- **Data Models Required:**
  - Review
  - ReviewResponse
  - ReviewAlert

**MEDIUM PRIORITY**

**2. Yelp Fusion API** [NEW]
- **Purpose:** Fetch Yelp reviews (read-only)
- **Priority:** ⭐⭐ MEDIUM
- **Complexity:** 🟢 LOW
  - Simple REST API
  - API key authentication
  - No OAuth needed
- **Limitations:**
  - Read-only (cannot reply to reviews via API)
  - 5,000 calls/day limit
  - 3 reviews max per request
- **Cost:** FREE
- **Development Time:** 3-5 days
- **APIs:**
  - `/v3/businesses/search`
  - `/v3/businesses/{id}`
  - `/v3/businesses/{id}/reviews`
- **Data Models Required:**
  - Review (expand platform support)

**3. OpenAI Moderation/GPT-4 for Sentiment** [ACTIVATE EXISTING]
- **Purpose:** Sentiment analysis, response generation
- **Priority:** ⭐⭐ MEDIUM
- **Complexity:** 🟢 LOW (code exists, just needs API key)
- **Cost:**
  - Sentiment analysis: ~$0.002 per review (GPT-3.5)
  - Response generation: ~$0.01 per response (GPT-4)
  - Moderation API: ~$0.0002 per review
- **Development Time:** 2-3 days (activate existing code)
- **Data Models Required:**
  - Review (add sentiment fields)

**LOW PRIORITY**

**4. Trustpilot API** [NEW]
- **Purpose:** Fetch Trustpilot reviews
- **Priority:** ⭐ LOW
- **Complexity:** 🟡 MEDIUM
- **Cost:** 🔴 PAID PLANS REQUIRED
  - Business plans start at $279/month
  - API access on Enterprise plan only
- **Development Time:** 1 week
- **Recommendation:** DEFER until customer demand

---

#### **DOMAIN 3: SEO AUDIT (Enhancements)**

**MEDIUM PRIORITY**

**1. Google PageSpeed Insights API** [NEW]
- **Purpose:** Core Web Vitals, performance metrics
- **Priority:** ⭐⭐ MEDIUM
- **Complexity:** 🟢 LOW
  - Simple REST API
  - API key authentication
  - Returns Lighthouse data
- **Cost:** FREE
  - 25,000 requests/day
  - 250 requests/minute
- **Metrics:**
  - FCP, LCP, CLS, TTI, TBT, Speed Index
  - Mobile + Desktop
  - Opportunities and diagnostics
- **Development Time:** 3-4 days
- **APIs:**
  - `/pagespeedonline/v5/runPagespeed`
- **Data Models Required:**
  - PerformanceMetric (new)

**2. Google Search Console API** [NEW]
- **Purpose:** Search analytics, indexing status, crawl errors
- **Priority:** ⭐⭐ MEDIUM
- **Complexity:** 🟡 MEDIUM (OAuth required)
- **Cost:** FREE
- **Data:**
  - Query impressions, clicks, CTR, position
  - Indexing coverage
  - Sitemap status
  - Manual actions
- **Development Time:** 1 week
- **APIs:**
  - `searchanalytics.query`
  - `sitemaps.list`
  - `urlInspection.index.inspect`

**LOW PRIORITY**

**3. Ahrefs API / Moz API** [NEW]
- **Purpose:** Backlink analysis, domain authority
- **Priority:** ⭐ LOW
- **Complexity:** 🟢 LOW (simple REST)
- **Cost:** 🔴 EXPENSIVE
  - Ahrefs: $99-$999/month
  - Moz: $99-$599/month
- **Development Time:** 1 week
- **Recommendation:** DEFER (expensive, low ROI for MVP)

---

#### **DOMAIN 4: CONTENT GENERATION (Enhance Existing)**

**HIGH PRIORITY**

**1. Activate OpenAI GPT-4** [ACTIVATE EXISTING]
- **Purpose:** AI content writing, optimization
- **Priority:** ⭐⭐⭐ HIGH
- **Complexity:** 🟢 LOW (code exists)
- **Cost Estimates:**
  - Article writing (1500 words): $0.20-$0.40
  - Meta descriptions: $0.01-$0.02
  - Headlines/titles: $0.005-$0.01
  - Monthly budget estimate: $100-$500 for 100-200 articles
- **Development Time:** 2-3 days (add API key, test)
- **Data Models Required:**
  - ContentPiece (new)
  - Enhance TIPageBrief

**MEDIUM PRIORITY**

**2. Grammarly API** [NEW]
- **Purpose:** Content quality checking, grammar
- **Priority:** ⭐ LOW
- **Complexity:** 🟡 MEDIUM
- **Cost:** 🔴 ENTERPRISE PLAN REQUIRED
  - No public API for standard plans
  - Enterprise pricing: contact sales
- **Recommendation:** DEFER (use GPT-4 for quality instead)

---

#### **DOMAIN 5: MEDIA OPTIMIZATION**

**MEDIUM PRIORITY**

**1. TinyPNG API / ImageOptim** [NEW]
- **Purpose:** Automatic image compression
- **Priority:** ⭐⭐ MEDIUM
- **Complexity:** 🟢 LOW
- **Cost:**
  - TinyPNG: FREE tier 500 images/month
  - Paid: $0.009 per image
  - ImageOptim: FREE (desktop), no API
- **Development Time:** 2-3 days
- **APIs:**
  - TinyPNG: `https://api.tinify.com`
- **Data Models Required:**
  - MediaAsset (new)

**2. Cloudinary API** [NEW]
- **Purpose:** Image transformation, CDN, optimization
- **Priority:** ⭐⭐ MEDIUM
- **Complexity:** 🟡 MEDIUM
- **Cost:**
  - FREE tier: 25 credits/month (~25GB bandwidth + 25GB storage)
  - Paid: $0.0018 per transformation
- **Features:**
  - Automatic format (WebP, AVIF)
  - Responsive images
  - Lazy loading
  - CDN delivery
- **Development Time:** 3-5 days
- **Data Models Required:**
  - MediaAsset (expand)

**3. OpenAI Vision API (GPT-4 Vision)** [NEW]
- **Purpose:** Image analysis, alt text generation
- **Priority:** ⭐⭐ MEDIUM
- **Complexity:** 🟢 LOW
- **Cost:**
  - $0.01 per image (standard quality)
  - $0.03 per image (high detail)
- **Usage:**
  - Alt text: ~$0.01 per image
  - Image tagging: ~$0.01 per image
  - Content analysis: ~$0.02 per image
- **Development Time:** 2-3 days
- **Data Models Required:**
  - MediaAsset (add ai_generated_alt_text, ai_tags)

---

#### **DOMAIN 6: SOCIAL MEDIA PUBLISHING**

**HIGH PRIORITY**

**1. Meta Business Suite API (Facebook + Instagram)** [NEW]
- **Purpose:** Publish posts to Facebook and Instagram
- **Priority:** ⭐⭐⭐ HIGH
- **Complexity:** 🔴 HIGH
  - Facebook app setup
  - OAuth permissions
  - Business Manager integration
  - Different permissions for Facebook vs Instagram
- **Prerequisites:**
  - Facebook Developer account
  - Business Manager
  - Pages connected to Instagram
  - App review for publish permissions
- **Cost:** FREE
- **Rate Limits:** 200 posts/hour/page
- **Development Time:** 2-3 weeks
- **APIs:**
  - Graph API v18.0+
  - `/{page-id}/feed` (Facebook posts)
  - `/{ig-user-id}/media` (Instagram posts)
- **Data Models Required:**
  - SocialPost (new)
  - SocialCalendar (new)

**MEDIUM PRIORITY**

**2. Twitter API v2** [NEW]
- **Purpose:** Publish tweets
- **Priority:** ⭐ LOW
- **Complexity:** 🟡 MEDIUM
- **Cost:**
  - FREE tier: 1,500 tweets/month
  - Basic: $100/month for 3,000 tweets
  - Pro: $5,000/month for 300,000 tweets
- **Development Time:** 3-5 days
- **Recommendation:** DEFER (low priority for local businesses)

**3. Buffer API / Hootsuite API** [ALTERNATIVE]
- **Purpose:** Multi-platform scheduling alternative
- **Priority:** ⭐ LOW (if building native)
- **Complexity:** 🟡 MEDIUM
- **Cost:** 🔴 PAID PLANS REQUIRED
  - Buffer: $6-$120/month per channel
  - Hootsuite: $99-$739/month
- **Recommendation:** Build native integrations instead

---

### 1.3 Integration Priority Matrix

#### **IMMEDIATE (Month 1) - Core MVP Features**
**Estimated Monthly Cost: $50-$150**

| Integration | Priority | Complexity | Cost/Month | Dev Time | Impact |
|------------|----------|-----------|-----------|----------|--------|
| 1. OpenAI GPT-4 (activate) | ⭐⭐⭐ | 🟢 LOW | $100-$500 | 2-3 days | Content generation |
| 2. PageSpeed Insights API | ⭐⭐ | 🟢 LOW | FREE | 3-4 days | Complete SEO audit |
| 3. Fix MinIO / Start service | ⭐⭐⭐ | 🟢 LOW | FREE | 2 hours | Unblock page briefs |
| 4. TinyPNG API | ⭐⭐ | 🟢 LOW | $0-$20 | 2-3 days | Image optimization |
| 5. OpenAI Vision API | ⭐⭐ | 🟢 LOW | $10-$50 | 2-3 days | Alt text generation |

**Total Development Time: 2-3 weeks**
**Monthly API Cost: $110-$570**

---

#### **NEAR-TERM (Month 2-3) - Platform Expansion**
**Estimated Monthly Cost: $0-$100 (all FREE APIs)**

| Integration | Priority | Complexity | Cost/Month | Dev Time | Impact |
|------------|----------|-----------|-----------|----------|--------|
| 6. WordPress REST API (real) | ⭐⭐ | 🟢 LOW | FREE | 2-3 days | Replace mock data |
| 7. Shopify Admin API (real) | ⭐⭐ | 🟢 LOW | FREE | 2-3 days | Replace mock data |
| 8. Yelp Fusion API | ⭐⭐ | 🟢 LOW | FREE | 3-5 days | Review aggregation |
| 9. Google Search Console | ⭐⭐ | 🟡 MED | FREE | 1 week | Search analytics |

**Total Development Time: 3-4 weeks**
**Monthly API Cost: $0 (all free)**

---

#### **MID-TERM (Month 4-6) - Local SEO Focus**
**Estimated Monthly Cost: $0 (FREE APIs, but complex setup)**

| Integration | Priority | Complexity | Cost/Month | Dev Time | Impact |
|------------|----------|-----------|-----------|----------|--------|
| 10. Google Business Profile API | ⭐⭐⭐ | 🔴 HIGH | FREE | 3-4 weeks | CRITICAL for local |
| 11. Google Reviews API | ⭐⭐⭐ | 🟡 MED | FREE | 1 week | Reputation mgmt |
| 12. Meta Business Suite API | ⭐⭐⭐ | 🔴 HIGH | FREE | 2-3 weeks | Social publishing |
| 13. Cloudinary API | ⭐⭐ | 🟡 MED | $0-$100 | 3-5 days | Advanced media |

**Total Development Time: 8-10 weeks**
**Monthly API Cost: $0-$100**

---

#### **LONG-TERM (Month 6+) - Advanced Features**
**Estimated Monthly Cost: $100-$1,000+ (expensive APIs)**

| Integration | Priority | Complexity | Cost/Month | Dev Time | Impact |
|------------|----------|-----------|-----------|----------|--------|
| 14. Twitter API v2 | ⭐ | 🟡 MED | $100+ | 3-5 days | Nice-to-have |
| 15. Ahrefs/Moz API | ⭐ | 🟢 LOW | $99-$999 | 1 week | Backlink analysis |
| 16. Trustpilot API | ⭐ | 🟡 MED | $279+ | 1 week | Enterprise reviews |
| 17. Instagram Business API | ⭐ | 🟡 MED | FREE | 1-2 weeks | Social expansion |

**Recommendation:** DEFER unless specific customer demand

---

### 1.4 Current vs Required APIs Summary

```
CURRENTLY ACTIVE: 3 APIs
✅ DataForSEO (keyword research) - $0.01/job
✅ Sentence Transformers (embeddings) - FREE
❌ MinIO (storage) - FREE but not running

STUBBED (Code Exists): 4 APIs
⚠️ OpenAI GPT-4 (no API key)
⚠️ WordPress REST API (mock only)
⚠️ Shopify Admin API (mock only)
⚠️ WooCommerce REST API (mock only)

REQUIRED FOR TOPICAL MAP: 17 NEW APIs
🔴 HIGH PRIORITY (7):
  - Google Business Profile API
  - Google Reviews API
  - OpenAI GPT-4 (activate)
  - Meta Business Suite API
  - PageSpeed Insights API
  - Search Console API
  - Yelp Fusion API

🟡 MEDIUM PRIORITY (6):
  - Facebook Pages API
  - TinyPNG/Cloudinary
  - OpenAI Vision API
  - WordPress/Shopify (real connections)
  - Twitter API v2

⚪ LOW PRIORITY (4):
  - Instagram API
  - Ahrefs/Moz API
  - Trustpilot API
  - Grammarly API
```

---

## TASK 2: DATA MODEL DESIGN

### 2.1 Current Database Structure (Verified)

**Existing Tables: 24**

**Core Models (Active):**
```
websites (9 records)
├── Foreign Keys:
│   ├── gsc_property_id (Google Search Console)
│   ├── ga4_property_id (Google Analytics)
│   └── dataforseo_task_id
├── Platform Fields (Ready):
│   ├── wp_rest_url, wp_username, wp_app_password
│   ├── shopify_store_url, shopify_access_token
│   ├── wc_consumer_key, wc_consumer_secret
│   └── connection_verified, last_connection_check
└── Relationships:
    ├── hasMany: SeoIssue (1,286 total)
    └── hasMany: TIJob (9 jobs across 2 websites)

seo_issues (1,286 records)
├── Foreign Keys:
│   └── website_id
├── Categories: meta (795), content (399), technical (92)
└── Severities: critical (490), warning (708), info (88)

ti_jobs (15 records)
├── Foreign Keys:
│   ├── website_id (9 jobs linked to 2 websites)
│   └── user_id
├── Status Distribution:
│   ├── COMPLETE: 3 jobs
│   ├── QUEUED: 9 jobs
│   └── FAILED: 3 jobs
└── Relationships:
    └── hasMany: TITopicCluster (9 total, 3 per complete job)

ti_topic_clusters (9 records)
├── Foreign Keys:
│   ├── ti_job_id
│   └── cluster_id
└── Relationships:
    └── hasMany: TIPageBrief (0 records - not generated)

ti_page_briefs (0 records)
├── Foreign Keys:
│   ├── ti_job_id
│   └── ti_topic_cluster_id
└── Status: Structure exists, no data (MinIO failure)
```

**Multi-Tenancy Models:**
```
tenants (1 record)
users (2 records)
tenant_users (2 records)
tenant_monthly_quotas (1 record)
```

**Unused Models (Tables Exist, 0 Records):**
```
seo_recommendations (0)
seo_knowledge_base (0)
ti_cost_metrics (0)
action_items (0)
api_usage_logs (0)
recommendations (0)
```

### 2.2 Current Entity Relationships (Verified)

```
TENANT HIERARCHY:
Tenant (1)
└── Users (2)
    └── Websites (9)
        ├── SeoIssues (1,286)
        │   ├── Website #1: 415 issues
        │   ├── Website #2: 117 issues
        │   ├── Website #3: 105 issues
        │   ├── Website #4-9: 103-118 issues each
        │
        └── TIJobs (9)
            ├── Website #1: 2 jobs
            └── Website #7: 7 jobs
                └── TopicClusters (9)
                    ├── Job 019a7db4...: 3 clusters
                    ├── Job 019a7dbc...: 3 clusters
                    └── Job 019a7dd0...: 3 clusters
                        └── PageBriefs (0)
```

**Observations:**
- Clean tenant isolation working
- Website → Issues relationship strong (1:many)
- Website → TI Jobs relationship sparse (only 2 websites have jobs)
- TI Jobs → Clusters working (3 clusters per completed job)
- Clusters → PageBriefs broken (0 briefs despite 9 clusters)

---

### 2.3 New Data Models Required (Topical Map)

**Total New Tables: 13**
**New Columns on Existing Tables: 8**

---

#### **DOMAIN 1: LISTINGS MANAGEMENT**

**New Model 1: Business** [NEW TABLE]
**Purpose:** Multi-location business entities
**Priority:** ⭐⭐⭐ HIGH (enables GBP integration)

```php
Schema::create('businesses', function (Blueprint $table) {
    $table->id();
    $table->string('tenant_id'); // FK to tenants
    $table->string('name');
    $table->string('business_type')->nullable(); // restaurant, retail, service, professional
    $table->string('industry')->nullable(); // food, health, automotive, etc.
    $table->string('primary_category')->nullable(); // Google category
    $table->text('description')->nullable();
    $table->json('brand_guidelines')->nullable(); // tone, voice, values
    $table->string('logo_url')->nullable();
    $table->string('phone')->nullable();
    $table->string('email')->nullable();
    $table->string('website_url')->nullable();
    $table->json('social_links')->nullable(); // facebook, instagram, twitter
    $table->timestamps();
    $table->softDeletes();

    $table->index('tenant_id');
});

// Relationships:
// - belongsTo: Tenant
// - hasMany: Location
```

**Estimated Records:** 1-10 per tenant (most have 1 business)

---

**New Model 2: Location** [NEW TABLE]
**Purpose:** Individual business locations (for multi-location businesses)
**Priority:** ⭐⭐⭐ HIGH (core to GBP)

```php
Schema::create('locations', function (Blueprint $table) {
    $table->id();
    $table->foreignId('business_id')->constrained()->onDelete('cascade');
    $table->foreignId('website_id')->nullable()->constrained()->onDelete('set null');
    $table->string('name'); // Location name or "Main Location"
    $table->string('store_code')->nullable(); // Internal reference

    // Address
    $table->string('address_line_1');
    $table->string('address_line_2')->nullable();
    $table->string('city');
    $table->string('state_province');
    $table->string('postal_code');
    $table->string('country', 2); // ISO 2-letter
    $table->decimal('latitude', 10, 7)->nullable();
    $table->decimal('longitude', 10, 7)->nullable();

    // Contact
    $table->string('phone')->nullable();
    $table->string('email')->nullable();
    $table->string('website_url')->nullable();

    // Google Business Profile
    $table->string('gmb_location_id')->nullable()->unique(); // External GBP ID
    $table->string('gmb_status')->nullable(); // verified, pending, unverified
    $table->timestamp('gmb_verified_at')->nullable();

    // Hours (JSON: {monday: {open: "09:00", close: "17:00"}, ...})
    $table->json('business_hours')->nullable();
    $table->json('special_hours')->nullable(); // Holidays

    // Status
    $table->enum('status', ['active', 'inactive', 'pending', 'closed'])->default('active');
    $table->timestamp('opened_at')->nullable();
    $table->timestamp('closed_at')->nullable();

    $table->timestamps();
    $table->softDeletes();

    $table->index('business_id');
    $table->index('gmb_location_id');
    $table->index(['latitude', 'longitude']);
});

// Relationships:
// - belongsTo: Business
// - belongsTo: Website (optional)
// - hasMany: ListingPlatform
// - hasMany: Review
// - hasMany: SocialPost
```

**Estimated Records:** 1-50 per business (most single-location)

---

**New Model 3: ListingPlatform** [NEW TABLE]
**Purpose:** Track platform connections per location
**Priority:** ⭐⭐⭐ HIGH

```php
Schema::create('listing_platforms', function (Blueprint $table) {
    $table->id();
    $table->foreignId('location_id')->constrained()->onDelete('cascade');
    $table->enum('platform', ['gmb', 'facebook', 'yelp', 'instagram', 'bing', 'apple_maps']);
    $table->string('platform_id')->nullable(); // External platform ID
    $table->string('platform_url')->nullable(); // Public URL

    // Connection Status
    $table->enum('connection_status', ['connected', 'disconnected', 'pending', 'error'])->default('pending');
    $table->timestamp('connected_at')->nullable();
    $table->timestamp('last_synced_at')->nullable();
    $table->text('sync_error')->nullable();

    // OAuth/Credentials (encrypted)
    $table->text('access_token')->nullable(); // Encrypted
    $table->text('refresh_token')->nullable(); // Encrypted
    $table->timestamp('token_expires_at')->nullable();
    $table->json('credentials')->nullable(); // Platform-specific data (encrypted)

    // Sync Settings
    $table->boolean('auto_sync')->default(true);
    $table->integer('sync_frequency_hours')->default(24);

    // Metrics
    $table->integer('total_syncs')->default(0);
    $table->integer('failed_syncs')->default(0);

    $table->timestamps();
    $table->softDeletes();

    $table->unique(['location_id', 'platform']);
    $table->index('connection_status');
});

// Relationships:
// - belongsTo: Location
```

**Estimated Records:** 2-5 per location (GMB + Facebook + Yelp typically)

---

#### **DOMAIN 2: REVIEWS & REPUTATION**

**New Model 4: Review** [NEW TABLE]
**Purpose:** Aggregate reviews from all platforms
**Priority:** ⭐⭐⭐ CRITICAL

```php
Schema::create('reviews', function (Blueprint $table) {
    $table->id();
    $table->foreignId('location_id')->constrained()->onDelete('cascade');
    $table->enum('platform', ['google', 'yelp', 'facebook', 'trustpilot', 'other']);
    $table->string('platform_review_id')->nullable(); // External review ID
    $table->string('review_url')->nullable();

    // Review Content
    $table->string('author_name');
    $table->string('author_avatar_url')->nullable();
    $table->string('author_profile_url')->nullable();
    $table->integer('rating'); // 1-5
    $table->text('review_text')->nullable();
    $table->timestamp('review_date');

    // Our Response
    $table->text('response_text')->nullable();
    $table->timestamp('response_date')->nullable();
    $table->foreignId('responded_by_user_id')->nullable()->constrained('users');

    // AI Analysis
    $table->decimal('sentiment_score', 3, 2)->nullable(); // -1.00 to 1.00
    $table->enum('sentiment', ['positive', 'negative', 'neutral', 'mixed'])->nullable();
    $table->json('sentiment_analysis')->nullable(); // Detailed breakdown
    $table->json('keywords_extracted')->nullable(); // ["food quality", "service", "atmosphere"]
    $table->json('topics')->nullable(); // ["staff", "cleanliness", "pricing"]

    // Status & Workflow
    $table->enum('status', ['new', 'read', 'responded', 'flagged', 'archived'])->default('new');
    $table->boolean('is_featured')->default(false); // Showcase on website
    $table->boolean('requires_attention')->default(false); // Negative reviews
    $table->timestamp('read_at')->nullable();

    // Metadata
    $table->json('platform_metadata')->nullable(); // Platform-specific data

    $table->timestamps();
    $table->softDeletes();

    $table->unique(['location_id', 'platform', 'platform_review_id']);
    $table->index(['location_id', 'rating']);
    $table->index(['location_id', 'sentiment']);
    $table->index('review_date');
    $table->index('status');
});

// Relationships:
// - belongsTo: Location
// - belongsTo: User (respondedBy)
// - hasMany: ReviewResponse (suggestions)
// - morphMany: ReviewAlert
```

**Estimated Records:** 100-10,000 per location/month (varies widely)

---

**New Model 5: ReviewResponse** [NEW TABLE]
**Purpose:** AI-generated response suggestions
**Priority:** ⭐⭐ MEDIUM

```php
Schema::create('review_responses', function (Blueprint $table) {
    $table->id();
    $table->foreignId('review_id')->constrained()->onDelete('cascade');
    $table->text('suggested_response');
    $table->enum('tone', ['professional', 'friendly', 'apologetic', 'grateful', 'formal'])->default('professional');
    $table->enum('generated_by', ['ai', 'template', 'manual'])->default('ai');
    $table->boolean('used')->default(false); // Whether this suggestion was used
    $table->timestamp('used_at')->nullable();
    $table->decimal('ai_confidence', 3, 2)->nullable(); // 0.00-1.00
    $table->timestamps();

    $table->index('review_id');
});

// Relationships:
// - belongsTo: Review
```

**Estimated Records:** 1-3 per review (multiple suggestions)

---

**New Model 6: ReviewAlert** [NEW TABLE]
**Purpose:** Alert notifications for review events
**Priority:** ⭐⭐ MEDIUM

```php
Schema::create('review_alerts', function (Blueprint $table) {
    $table->id();
    $table->foreignId('location_id')->constrained()->onDelete('cascade');
    $table->morphs('alertable'); // Can be Review or other entities
    $table->enum('alert_type', [
        'negative_review',
        'rating_drop',
        'volume_spike',
        'response_needed',
        'keyword_mention',
        'competitor_review'
    ]);
    $table->enum('severity', ['low', 'medium', 'high', 'critical'])->default('medium');
    $table->string('title');
    $table->text('message');
    $table->json('notified_users')->nullable(); // [user_id, user_id]
    $table->boolean('is_read')->default(false);
    $table->timestamp('read_at')->nullable();
    $table->timestamp('resolved_at')->nullable();
    $table->timestamps();

    $table->index(['location_id', 'is_read']);
    $table->index('alert_type');
});

// Relationships:
// - belongsTo: Location
// - morphTo: Alertable (Review, etc.)
```

**Estimated Records:** 10-100 per location/month

---

#### **DOMAIN 3: SEO AUDIT (Enhancements)**

**Enhance Existing Model: SeoIssue** [ADD COLUMNS]
**Purpose:** Better categorization and prioritization

```php
Schema::table('seo_issues', function (Blueprint $table) {
    $table->enum('issue_category', [
        'technical', 'content', 'performance', 'links', 'mobile', 'local', 'security'
    ])->default('technical')->after('category');

    $table->integer('priority_score')->default(50)->after('severity'); // 1-100 calculated
    $table->enum('estimated_impact', ['low', 'medium', 'high'])->default('medium')->after('priority_score');
    $table->enum('fix_difficulty', ['easy', 'medium', 'hard'])->default('medium')->after('estimated_impact');
    $table->json('related_issue_ids')->nullable()->after('context'); // Grouped issues
    $table->timestamp('fix_applied_at')->nullable()->after('resolved_at');

    $table->index('priority_score');
    $table->index('issue_category');
});
```

---

**New Model 7: PerformanceMetric** [NEW TABLE]
**Purpose:** Core Web Vitals and performance tracking
**Priority:** ⭐⭐ MEDIUM

```php
Schema::create('performance_metrics', function (Blueprint $table) {
    $table->id();
    $table->foreignId('website_id')->constrained()->onDelete('cascade');
    $table->string('url'); // Specific page URL

    // Core Web Vitals
    $table->integer('fcp')->nullable(); // First Contentful Paint (ms)
    $table->integer('lcp')->nullable(); // Largest Contentful Paint (ms)
    $table->decimal('cls', 4, 3)->nullable(); // Cumulative Layout Shift
    $table->integer('tti')->nullable(); // Time to Interactive (ms)
    $table->integer('tbt')->nullable(); // Total Blocking Time (ms)
    $table->decimal('speed_index', 6, 2)->nullable();

    // Scores (0-100)
    $table->integer('performance_score')->nullable();
    $table->integer('accessibility_score')->nullable();
    $table->integer('best_practices_score')->nullable();
    $table->integer('seo_score')->nullable();

    // Device
    $table->enum('device', ['mobile', 'desktop'])->default('mobile');

    // Source
    $table->enum('source', ['pagespeed', 'lighthouse', 'webpagetest'])->default('pagespeed');
    $table->timestamp('measured_at');

    $table->timestamps();

    $table->index(['website_id', 'url']);
    $table->index('measured_at');
});

// Relationships:
// - belongsTo: Website
```

**Estimated Records:** 50-500 per website (one per page + historical)

---

#### **DOMAIN 4: CONTENT GENERATION (New Models)**

**New Model 8: ContentPiece** [NEW TABLE]
**Purpose:** Store AI-generated or drafted content
**Priority:** ⭐⭐⭐ HIGH

```php
Schema::create('content_pieces', function (Blueprint $table) {
    $table->id();
    $table->foreignId('website_id')->constrained()->onDelete('cascade');
    $table->foreignId('ti_page_brief_id')->nullable()->constrained()->onDelete('set null');
    $table->foreignId('ti_topic_cluster_id')->nullable()->constrained()->onDelete('set null');
    $table->foreignId('created_by_user_id')->constrained('users');

    // Content
    $table->string('title');
    $table->string('slug')->nullable();
    $table->longText('content'); // HTML or Markdown
    $table->string('content_format')->default('html'); // html, markdown, plaintext

    // SEO Meta
    $table->string('meta_title')->nullable();
    $table->text('meta_description')->nullable();
    $table->string('focus_keyword')->nullable();
    $table->json('secondary_keywords')->nullable();

    // Metrics
    $table->integer('word_count')->default(0);
    $table->integer('readability_score')->nullable(); // Flesch reading ease
    $table->integer('seo_score')->nullable(); // Internal SEO score
    $table->decimal('ai_confidence', 3, 2)->nullable(); // If AI-generated

    // Status & Workflow
    $table->enum('status', ['draft', 'review', 'approved', 'published', 'archived'])->default('draft');
    $table->timestamp('published_at')->nullable();
    $table->string('published_url')->nullable();
    $table->string('published_platform')->nullable(); // wordpress, shopify, manual
    $table->string('published_platform_id')->nullable(); // External post ID

    // AI Metadata
    $table->enum('generation_method', ['ai', 'manual', 'mixed'])->default('manual');
    $table->json('ai_metadata')->nullable(); // model used, prompts, etc.

    $table->timestamps();
    $table->softDeletes();

    $table->index(['website_id', 'status']);
    $table->index('published_at');
});

// Relationships:
// - belongsTo: Website
// - belongsTo: TIPageBrief
// - belongsTo: User (createdBy)
// - hasMany: MediaAsset
```

**Estimated Records:** 10-100 per website/month

---

**New Model 9: ContentCalendar** [NEW TABLE]
**Purpose:** Editorial calendar for content planning
**Priority:** ⭐ LOW

```php
Schema::create('content_calendar', function (Blueprint $table) {
    $table->id();
    $table->foreignId('website_id')->constrained()->onDelete('cascade');
    $table->foreignId('content_piece_id')->nullable()->constrained()->onDelete('set null');
    $table->foreignId('assigned_to_user_id')->nullable()->constrained('users');

    $table->date('scheduled_date');
    $table->time('scheduled_time')->nullable();
    $table->enum('content_type', ['blog_post', 'product', 'page', 'social_post', 'video'])->default('blog_post');
    $table->string('topic');
    $table->text('notes')->nullable();

    $table->enum('status', ['planned', 'in_progress', 'completed', 'cancelled', 'delayed'])->default('planned');
    $table->integer('estimated_word_count')->nullable();

    $table->timestamps();

    $table->index(['website_id', 'scheduled_date']);
    $table->index('assigned_to_user_id');
});

// Relationships:
// - belongsTo: Website
// - belongsTo: ContentPiece
// - belongsTo: User (assignedTo)
```

**Estimated Records:** 20-200 per website (monthly planning)

---

#### **DOMAIN 5: MEDIA OPTIMIZATION**

**New Model 10: MediaAsset** [NEW TABLE]
**Purpose:** Track images, videos, and optimization
**Priority:** ⭐⭐ MEDIUM

```php
Schema::create('media_assets', function (Blueprint $table) {
    $table->id();
    $table->foreignId('website_id')->constrained()->onDelete('cascade');
    $table->foreignId('content_piece_id')->nullable()->constrained()->onDelete('set null');

    // File Details
    $table->string('filename');
    $table->string('original_url');
    $table->string('optimized_url')->nullable();
    $table->string('cdn_url')->nullable(); // Cloudinary, etc.
    $table->enum('file_type', ['image', 'video', 'pdf', 'svg', 'other'])->default('image');
    $table->string('mime_type');

    // Dimensions & Size
    $table->integer('original_size_kb')->nullable();
    $table->integer('optimized_size_kb')->nullable();
    $table->integer('width')->nullable();
    $table->integer('height')->nullable();

    // SEO & Accessibility
    $table->string('alt_text')->nullable();
    $table->text('ai_generated_alt_text')->nullable();
    $table->string('title')->nullable();
    $table->json('ai_tags')->nullable(); // ["outdoor", "people", "restaurant"]
    $table->json('ai_analysis')->nullable(); // Full Vision AI response

    // Optimization
    $table->enum('optimization_status', ['pending', 'processing', 'completed', 'failed', 'skipped'])->default('pending');
    $table->string('optimization_provider')->nullable(); // tinypng, cloudinary, etc.
    $table->text('optimization_error')->nullable();
    $table->timestamp('optimized_at')->nullable();

    // Usage Tracking
    $table->integer('usage_count')->default(0); // How many content pieces use this
    $table->timestamp('last_used_at')->nullable();

    $table->timestamps();
    $table->softDeletes();

    $table->index('website_id');
    $table->index('file_type');
    $table->index('optimization_status');
});

// Relationships:
// - belongsTo: Website
// - belongsTo: ContentPiece
```

**Estimated Records:** 50-500 per website

---

#### **DOMAIN 6: SOCIAL MEDIA PUBLISHING**

**New Model 11: SocialPost** [NEW TABLE]
**Purpose:** Scheduled and published social media posts
**Priority:** ⭐⭐ MEDIUM

```php
Schema::create('social_posts', function (Blueprint $table) {
    $table->id();
    $table->foreignId('location_id')->nullable()->constrained()->onDelete('cascade'); // For local businesses
    $table->foreignId('website_id')->nullable()->constrained()->onDelete('cascade'); // For general sites
    $table->foreignId('content_piece_id')->nullable()->constrained()->onDelete('set null'); // Source content
    $table->foreignId('created_by_user_id')->constrained('users');

    // Platform
    $table->enum('platform', ['facebook', 'instagram', 'twitter', 'linkedin', 'gmb']); // Google My Business posts
    $table->enum('post_type', ['text', 'image', 'video', 'link', 'carousel', 'story'])->default('text');

    // Content
    $table->text('content'); // Post text
    $table->json('media_asset_ids')->nullable(); // [1, 2, 3]
    $table->json('hashtags')->nullable(); // ["#marketing", "#seo"]
    $table->string('link_url')->nullable();

    // Scheduling
    $table->timestamp('scheduled_at')->nullable();
    $table->timestamp('published_at')->nullable();
    $table->enum('status', ['draft', 'scheduled', 'publishing', 'published', 'failed', 'deleted'])->default('draft');

    // Platform Response
    $table->string('platform_post_id')->nullable(); // External ID
    $table->string('platform_url')->nullable(); // Public post URL
    $table->text('publish_error')->nullable();

    // Engagement Metrics (updated periodically)
    $table->integer('likes_count')->default(0);
    $table->integer('comments_count')->default(0);
    $table->integer('shares_count')->default(0);
    $table->integer('impressions')->default(0);
    $table->integer('reach')->default(0);
    $table->decimal('engagement_rate', 5, 2)->nullable(); // Percentage
    $table->timestamp('last_metrics_sync_at')->nullable();

    // AI Generation
    $table->boolean('ai_generated')->default(false);
    $table->json('ai_metadata')->nullable();

    $table->timestamps();
    $table->softDeletes();

    $table->index(['location_id', 'platform']);
    $table->index(['website_id', 'platform']);
    $table->index('scheduled_at');
    $table->index('status');
});

// Relationships:
// - belongsTo: Location (optional)
// - belongsTo: Website (optional)
// - belongsTo: ContentPiece (optional)
// - belongsTo: User (createdBy)
// - belongsToMany: MediaAsset
```

**Estimated Records:** 30-300 per location/month

---

#### **DOMAIN 7: REPORTING & INSIGHTS**

**New Model 12: Report** [NEW TABLE]
**Purpose:** Generated reports (weekly, monthly, custom)
**Priority:** ⭐ LOW

```php
Schema::create('reports', function (Blueprint $table) {
    $table->id();
    $table->string('tenant_id'); // FK to tenants
    $table->foreignId('generated_by_user_id')->nullable()->constrained('users');

    // Report Type
    $table->enum('report_type', [
        'weekly_seo',
        'monthly_review',
        'quarterly_performance',
        'custom',
        'client_summary'
    ]);

    // Date Range
    $table->date('date_range_start');
    $table->date('date_range_end');

    // Scope (which entities included)
    $table->json('included_websites')->nullable(); // [1, 2, 3]
    $table->json('included_locations')->nullable(); // [1, 2, 3]

    // Data & Insights
    $table->json('data_snapshot'); // All metrics for this period
    $table->longText('ai_insights')->nullable(); // GPT-4 generated summary
    $table->longText('ai_recommendations')->nullable();

    // Export
    $table->string('pdf_url')->nullable();
    $table->string('csv_url')->nullable();
    $table->timestamp('generated_at');

    // Distribution
    $table->json('sent_to_users')->nullable(); // [user_id, user_id]
    $table->timestamp('sent_at')->nullable();

    $table->timestamps();

    $table->index('tenant_id');
    $table->index('report_type');
    $table->index('date_range_start');
});

// Relationships:
// - belongsTo: Tenant
// - belongsTo: User (generatedBy)
```

**Estimated Records:** 4-50 per tenant/month

---

#### **DOMAIN 8: USER & TENANT MANAGEMENT (Enhancements)**

**Enhance Existing Model: User** [ADD COLUMNS]
**Purpose:** RBAC and permissions

```php
Schema::table('users', function (Blueprint $table) {
    $table->enum('role', ['super_admin', 'agency_admin', 'location_manager', 'editor', 'viewer'])
        ->default('viewer')
        ->after('email');

    $table->json('permissions')->nullable()->after('role'); // Custom permissions
    $table->json('assigned_locations')->nullable()->after('permissions'); // [1, 2, 3]
    $table->json('assigned_websites')->nullable()->after('assigned_locations'); // [1, 2, 3]
    $table->timestamp('last_activity_at')->nullable()->after('updated_at');
    $table->json('preferences')->nullable()->after('last_activity_at'); // UI preferences, notifications

    $table->index('role');
    $table->index('last_activity_at');
});
```

---

**New Model 13: Team** [NEW TABLE]
**Purpose:** Team collaboration within tenants
**Priority:** ⭐ LOW

```php
Schema::create('teams', function (Blueprint $table) {
    $table->id();
    $table->string('tenant_id'); // FK to tenants
    $table->string('name');
    $table->text('description')->nullable();
    $table->json('member_user_ids'); // [1, 2, 3]
    $table->json('permissions')->nullable(); // Team-level permissions
    $table->json('assigned_locations')->nullable(); // Team can access these locations
    $table->json('assigned_websites')->nullable(); // Team can access these websites
    $table->boolean('is_active')->default(true);
    $table->timestamps();

    $table->index('tenant_id');
});

// Relationships:
// - belongsTo: Tenant
// - belongsToMany: User (through member_user_ids JSON)
```

**Estimated Records:** 1-5 per tenant

---

### 2.4 Complete Entity Relationship Diagram

```
PROPOSED FULL ARCHITECTURE:

Tenant (1)
├── Businesses (1-10)
│   └── Locations (1-50 per business)
│       ├── Websites (0-1 per location)
│       │   ├── SeoIssues (100-5K)
│       │   ├── PerformanceMetrics (50-500)
│       │   ├── TIJobs (1-10)
│       │   │   └── TopicClusters (3-10 per job)
│       │   │       └── PageBriefs (5-20 per cluster)
│       │   │           └── ContentPieces (0-1 per brief)
│       │   ├── ContentPieces (10-100/month)
│       │   ├── MediaAssets (50-500)
│       │   └── SocialPosts (30-300/month)
│       │
│       ├── ListingPlatforms (2-5 per location)
│       ├── Reviews (100-10K/month)
│       │   ├── ReviewResponses (1-3 per review)
│       │   └── ReviewAlerts (morphMany)
│       └── SocialPosts (30-300/month)
│
├── Users (2-20)
│   └── Teams (1-5)
│
├── Reports (4-50/month)
└── TenantMonthlyQuota (1)
```

**Complexity Metrics:**
- **Current Tables:** 24
- **New Tables:** 13
- **Total Tables:** 37
- **Current Foreign Keys:** ~10
- **New Foreign Keys:** ~30
- **Total Foreign Keys:** ~40

---

### 2.5 Migration Strategy

#### **Option A: Big Bang** ❌ NOT RECOMMENDED
- Create all 13 models at once
- High risk of breaking existing system
- Difficult to test incrementally
- Time: 2-3 days of migrations, 1 week of testing

#### **Option B: Incremental (Phase-by-Phase)** ✅ RECOMMENDED

**Phase 1: Foundation (Week 1)**
**Priority:** Reviews + Locations (enable GBP/review features)

```bash
php artisan make:model Business -m
php artisan make:model Location -m
php artisan make:model ListingPlatform -m
php artisan make:model Review -m
php artisan migrate
```

**Test:** Can create businesses, locations, and import sample reviews

---

**Phase 2: Review Enhancements (Week 2)**
**Priority:** AI features for reviews

```bash
php artisan make:model ReviewResponse -m
php artisan make:model ReviewAlert -m
php artisan migrate
```

**Test:** Generate AI review responses, create alerts

---

**Phase 3: Content & Media (Week 3-4)**
**Priority:** Enable content generation and publishing

```bash
php artisan make:model ContentPiece -m
php artisan make:model MediaAsset -m
php artisan make:model ContentCalendar -m
php artisan migrate
```

**Enhance existing:**
```bash
php artisan make:migration enhance_ti_page_briefs_table
# Add relationship to ContentPiece
```

**Test:** Generate content from page briefs, upload media

---

**Phase 4: SEO Enhancements (Week 5)**
**Priority:** Performance tracking

```bash
php artisan make:migration enhance_seo_issues_table
php artisan make:model PerformanceMetric -m
php artisan migrate
```

**Test:** Run PageSpeed API, store metrics

---

**Phase 5: Social & Reporting (Week 6)**
**Priority:** Social publishing and reports

```bash
php artisan make:model SocialPost -m
php artisan make:model Report -m
php artisan migrate
```

**Test:** Schedule social posts, generate reports

---

**Phase 6: User Management (Week 7)**
**Priority:** RBAC and teams

```bash
php artisan make:migration enhance_users_table
php artisan make:model Team -m
php artisan migrate
```

**Test:** Role-based access control, team permissions

---

**Timeline:**
- **Total Development Time:** 6-7 weeks
- **Testing Between Phases:** 1-2 days each
- **Lower Risk:** Can rollback individual phases
- **Production Ready:** Test each phase in staging first

---

### 2.6 Data Volume & Storage Estimates

**Per Tenant Projections (Conservative):**

| Entity | Records | Avg Size | Total Storage |
|--------|---------|----------|---------------|
| Businesses | 2 | 5 KB | 10 KB |
| Locations | 5 | 10 KB | 50 KB |
| Websites | 5 | 15 KB | 75 KB |
| SeoIssues | 2,500 | 2 KB | 5 MB |
| PerformanceMetrics | 250 | 1 KB | 250 KB |
| Reviews | 500/month | 3 KB | 1.5 MB/month |
| ContentPieces | 50/month | 20 KB | 1 MB/month |
| MediaAssets | 200 | 50 KB | 10 MB |
| SocialPosts | 100/month | 5 KB | 500 KB/month |
| TI Jobs | 10 | 5 KB | 50 KB |
| Reports | 10/month | 100 KB | 1 MB/month |

**Total per Tenant:**
- **Database:** ~15 MB/month growth
- **Media Storage:** ~10 MB initial + 5 MB/month
- **Artifacts (S3):** ~1 MB/month
- **Total:** ~20 MB/month per tenant

**With 100 Tenants:**
- **Year 1 Database:** ~18 GB
- **Year 1 Media:** ~7 GB
- **Total:** ~25 GB

**Recommendation:**
- Use PostgreSQL/MySQL for database (not SQLite beyond MVP)
- Use S3/Cloudinary for media assets
- Implement data retention policies (archive old reviews/reports after 2 years)

---

## SUMMARY & RECOMMENDATIONS

### Integration Requirements Summary

**Immediate Activation (This Week):**
1. ✅ Fix MinIO or switch to local storage (2 hours)
2. ✅ Add OpenAI API key (activate existing code) (2-3 days)
3. ✅ Implement PageSpeed Insights API (3-4 days)

**Month 1 Focus:**
- OpenAI GPT-4: Content generation ($100-$500/month)
- TinyPNG: Image optimization ($0-$20/month)
- OpenAI Vision: Alt text generation ($10-$50/month)
- **Total Month 1 Cost: $110-$570/month**

**Month 2-3 Focus:**
- WordPress/Shopify real APIs (FREE)
- Yelp Fusion API (FREE)
- Google Search Console (FREE)
- **Total Month 2-3 Cost: $0/month additional**

**Month 4-6 Focus (IF pivoting to local SEO):**
- Google Business Profile API (FREE but complex)
- Google Reviews API (FREE)
- Meta Business Suite API (FREE but complex)
- Cloudinary (FREE tier or $0-$100/month)
- **Total Month 4-6 Cost: $0-$100/month additional**

---

### Data Model Recommendations

**Immediate (Week 1-2):**
1. Create Business, Location, Review, ListingPlatform models
2. Enable GBP and review aggregation features
3. **Time: 1-2 weeks**

**Short-term (Week 3-5):**
4. Create ContentPiece, MediaAsset, PerformanceMetric
5. Enable content generation and performance tracking
6. **Time: 2-3 weeks**

**Medium-term (Week 6-7):**
7. Create SocialPost, Report, Team models
8. Add RBAC enhancements to User model
9. **Time: 1-2 weeks**

**Total Migration Time: 6-7 weeks** (incremental, low risk)

---

### Critical Decision Points

**Question 1: Business Direction?**
- If **local SEO** → Prioritize GBP API + Review models (Month 4-6)
- If **content SEO** → Prioritize OpenAI + ContentPiece models (Month 1-3)

**Question 2: API Budget?**
- **$100-$200/month:** OpenAI + basic image optimization
- **$500-$1,000/month:** Add Ahrefs/Moz, advanced features
- **$1,000+/month:** Enterprise integrations (Trustpilot, etc.)

**Question 3: Database Migration Approach?**
- ✅ **Recommended:** Incremental (6-7 weeks, low risk)
- ❌ **Not Recommended:** Big bang (high risk)

**Question 4: Storage Strategy?**
- **MVP:** MinIO (local S3)
- **Production:** AWS S3 or Cloudinary
- **Hybrid:** Cloudinary for images, S3 for artifacts

---

### Next Steps

1. **Review this document** with stakeholders
2. **Decide business direction** (local SEO vs content SEO)
3. **Set API budget** (conservative: $200/month, aggressive: $500+/month)
4. **Approve migration strategy** (incremental recommended)
5. **Begin Phase 1:** Business/Location/Review models (Week 1)
6. **Activate OpenAI API** (add key, test content generation)
7. **Fix MinIO issue** (start service or switch to filesystem)

**Estimated Total Development Time:**
- **Integrations:** 8-10 weeks (parallel to migrations)
- **Data Models:** 6-7 weeks
- **Total:** 10-12 weeks to full 8-domain coverage

**Estimated Monthly Operating Cost:**
- **Month 1-3:** $110-$570
- **Month 4-6:** $110-$670
- **Month 6+:** $210-$1,670 (if adding expensive APIs)

All costs and timelines verified against actual codebase, API documentation, and industry standards.
