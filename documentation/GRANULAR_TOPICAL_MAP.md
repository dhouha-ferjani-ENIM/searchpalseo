# SearchPal - Granular Topical Map (DDD Architecture)
**Date:** November 14, 2025
**Version:** 1.0
**Purpose:** Detailed domain-driven design mapping for SearchPal SaaS platform

---

## 1. BUSINESS SCOPE DEFINITION

### Target Users
- **Primary:** SEO agencies managing multiple client websites
- **Secondary:** In-house marketing teams (enterprise, e-commerce)
- **Tertiary:** Solo SEO consultants and freelancers

### Supported Platforms
**Current (MVP):**
- WordPress (REST API)
- Shopify (Admin API)
- WooCommerce (REST API)

**Planned (Phase 2):**
- Custom HTML/JS websites (crawler-based)
- Webflow, Wix (API integrations)
- Squarespace (read-only access)

**Future (Phase 3):**
- Headless CMS (Contentful, Strapi)
- JAMstack sites (Gatsby, Next.js)

### Multi-Tenancy Constraints
**Architecture:** Database per tenant (Stancl/Tenancy)
- **Data Isolation:** Hard isolation (separate SQLite/PostgreSQL databases per tenant)
- **Permissions:** Tenant-scoped (all queries automatically scoped)
- **Scaling:** Horizontal (can distribute tenants across multiple DB servers)
- **Billing:** Per-tenant quota tracking (API usage, TI jobs, storage)

### SaaS Constraints
- **Rate Limiting:** API calls throttled per tenant
- **Quotas:** Monthly limits on TI jobs, audits, API calls
- **Storage:** S3/MinIO for artifacts (per-tenant folders)
- **Security:** Row-level security, encrypted credentials, HMAC webhooks

---

## 2. DOMAIN KNOWLEDGE COLLECTED

### Local SEO Knowledge
- **On-Page Factors:** Title tags, meta descriptions, header structure, content quality
- **Technical SEO:** Site speed, mobile responsiveness, schema markup, XML sitemaps
- **Content Strategy:** Topical authority, keyword clustering, content gaps
- **Link Building:** Internal linking, backlink profiles (future)

### Review Sentiment Analysis (Future)
- **Sources:** Google My Business, Yelp, Facebook, Trustpilot
- **Sentiment Scoring:** Positive/Negative/Neutral classification
- **Response Generation:** AI-powered review responses

### Content Optimization
- **Keyword Research:** DataForSEO integration (Related Searches, PAA, Autocomplete)
- **Topical Intelligence:** ML-based clustering (HDBSCAN), embedding generation
- **Content Briefs:** H1/H2 suggestions, meta tags, word count recommendations

### Audit Processes
- **Automated Crawling:** Spatie Crawler (planned), sitemap parsing
- **Issue Detection:** 20+ SEO check types (title length, missing meta, thin content, etc.)
- **Scoring Algorithm:** Technical (40pts) + Content (30pts) + Optimization (30pts)

---

## 3. HIGH-LEVEL DOMAINS (DDD BOUNDED CONTEXTS)

### Domain 1: **Tenant Management** (Central)
**Responsibility:** Multi-tenant infrastructure, user management, subscriptions
**Bounded Context:** Central application (not tenant-scoped)

**Subdomains:**
- Tenant Provisioning (create, configure, delete tenants)
- User Authentication & Authorization
- Subscription & Billing (Stripe integration - planned)
- Quota Tracking & Enforcement
- Tenant Switching UI

---

### Domain 2: **Website Management** (Tenant)
**Responsibility:** Managing client websites, platform connections, status monitoring
**Bounded Context:** Tenant-scoped

**Subdomains:**
- Website Registration & Configuration
- Platform Credential Management (encrypted storage)
- Connection Validation & Health Checks
- Website Categorization (e-commerce, blog, corporate)
- Multi-Language Support (planned)

---

### Domain 3: **SEO Audit & Analysis** (Tenant)
**Responsibility:** Automated website auditing, issue detection, scoring
**Bounded Context:** Tenant-scoped

**Subdomains:**
- **Audit Orchestration**
  - Audit scheduling and triggers
  - Progress tracking
  - Result aggregation

- **Content Analysis**
  - Page crawling (via platform API or web scraper)
  - HTML parsing and extraction
  - Content quality assessment
  - Readability analysis (Flesch-Kincaid - planned)

- **Technical SEO Checks**
  - Title tag validation (length, uniqueness)
  - Meta description validation
  - Header structure analysis (H1-H6)
  - Image alt text verification
  - URL structure review
  - Internal linking analysis (planned)
  - Sitemap validation (planned)
  - Robots.txt validation (planned)

- **Performance Analysis** (Planned)
  - Core Web Vitals (LCP, FID, CLS)
  - Page load speed
  - Mobile responsiveness
  - Lighthouse integration

- **Schema Markup Analysis** (Planned)
  - Schema detection
  - Validation against schema.org
  - Recommendations for structured data

- **Issue Management**
  - Issue categorization (severity, type)
  - Issue tracking (open, fixed, ignored)
  - Priority scoring
  - Automated re-checks

- **Score Calculation**
  - Multi-factor scoring algorithm
  - Historical score tracking (planned)
  - Competitive benchmarking (planned)
  - Grade assignment (A+ to F)

---

### Domain 4: **Topical Intelligence (TI)** (Tenant)
**Responsibility:** AI-powered content strategy, keyword research, topical mapping
**Bounded Context:** Tenant-scoped, Heavy ML/AI component (separate microservice)

**Subdomains:**
- **Keyword Research**
  - Seed keyword expansion
  - DataForSEO integration (Related Searches, PAA, Autocomplete, SERP)
  - Search volume & competition data
  - Long-tail keyword discovery

- **Topical Clustering**
  - Embedding generation (sentence-transformers)
  - ML clustering (HDBSCAN, K-Means fallback)
  - Cluster naming & categorization
  - Topic hierarchy generation

- **Content Brief Generation**
  - Page type classification (Pillar, Cluster, Supporting)
  - H1/H2 structure recommendations
  - Meta title/description generation (GPT-4)
  - Target query identification
  - Word count recommendations
  - Topics to cover suggestions

- **Information Architecture**
  - Site structure recommendations
  - Internal linking strategy
  - Content hub design
  - Topical authority mapping

- **Competitive Gap Analysis** (Brownfield Mode - Planned)
  - Existing content inventory
  - Competitor content mapping
  - Content gap identification
  - Cannibalization detection

- **Cost Management**
  - API usage tracking (DataForSEO, OpenAI)
  - Cost estimation pre-job
  - Per-job cost breakdown
  - Tenant quota enforcement

---

### Domain 5: **Content Generation** (Future - Phase 2)
**Responsibility:** AI-powered content creation, optimization, publishing
**Bounded Context:** Tenant-scoped

**Subdomains:**
- **Content Creation**
  - AI content drafting (GPT-4 integration)
  - Outline-to-article generation
  - Content templates library
  - Multi-language content generation

- **Content Optimization**
  - Keyword density analysis
  - Readability optimization
  - SEO score pre-check
  - Suggestion engine

- **Content Publishing**
  - Direct WordPress publishing (REST API)
  - Direct Shopify publishing (Admin API)
  - Scheduling & automation
  - Draft management

- **Content Tracking**
  - Published content inventory
  - Performance tracking (views, engagement)
  - Content freshness monitoring
  - Update recommendations

---

### Domain 6: **Media Optimization** (Future - Phase 2)
**Responsibility:** Image/video optimization for SEO
**Bounded Context:** Tenant-scoped

**Subdomains:**
- **Image Optimization**
  - Alt text generation (AI-powered)
  - Image compression
  - WebP conversion
  - Lazy loading recommendations

- **Video Optimization**
  - Video schema markup
  - Transcript generation
  - Thumbnail optimization
  - Hosting recommendations

---

### Domain 7: **Google Integrations** (Future - Phase 2)
**Responsibility:** Google Search Console, Analytics, Business Profile integrations
**Bounded Context:** Tenant-scoped

**Subdomains:**
- **Search Console Integration**
  - OAuth authentication
  - Keyword rankings tracking
  - Click/impression data
  - Index coverage monitoring
  - Search appearance analysis

- **Analytics Integration**
  - GA4 connection
  - Traffic analysis
  - Conversion tracking
  - User behavior insights

- **Google Business Profile** (Local SEO)
  - Profile management
  - Review monitoring
  - Post publishing
  - Q&A management

---

### Domain 8: **Reporting & Insights** (Tenant)
**Responsibility:** Dashboard, reports, data visualization, insights
**Bounded Context:** Tenant-scoped

**Subdomains:**
- **Dashboard**
  - Real-time SEO score overview
  - Issue summary widgets
  - TI job status tracking
  - Quota usage monitoring

- **Report Generation** (Planned)
  - Automated PDF reports
  - White-label reports
  - Scheduled report delivery
  - Custom report templates

- **Analytics & Insights**
  - Trend analysis (historical data)
  - Predictive insights (ML-based)
  - Competitive benchmarking
  - ROI tracking

- **Notifications & Alerts**
  - Critical issue alerts
  - Quota warnings
  - Job completion notifications
  - Email/Slack integration

---

### Domain 9: **API & Integrations** (Cross-Cutting)
**Responsibility:** External API integrations, webhooks, data sync
**Bounded Context:** Both Central & Tenant

**Subdomains:**
- **Platform APIs**
  - WordPress REST API client
  - Shopify Admin API client
  - WooCommerce REST API client
  - Mock client for testing

- **Third-Party APIs**
  - DataForSEO (keyword research, SERP data)
  - OpenAI GPT-4 (content generation)
  - Google APIs (Search Console, Analytics, GMB)
  - Stripe (billing)

- **Webhooks**
  - TI service callbacks
  - Platform webhooks (content updates)
  - Payment webhooks
  - HMAC signature verification

- **API Gateway** (Planned)
  - RESTful API for external integrations
  - API key management
  - Rate limiting
  - API documentation (OpenAPI/Swagger)

---

### Domain 10: **Storage & Artifacts** (Cross-Cutting)
**Responsibility:** File storage, artifact management, backups
**Bounded Context:** Both Central & Tenant

**Subdomains:**
- **Artifact Storage**
  - S3/MinIO integration
  - TI job artifacts (JSON files)
  - Report PDFs
  - Exported data

- **Database Management**
  - Multi-tenant database provisioning
  - Backup automation
  - Migration management
  - Data retention policies

---

## 4. SUBDOMAIN CLUSTERING (DETAILED BREAKDOWN)

### Domain 3 Example: **SEO Audit & Analysis**

#### Subdomain 3.1: Audit Orchestration
**Components:**
- `AuditWebsiteJob` (Laravel Queue Job)
- `WebsiteAuditor` Service
- Audit scheduling system (Celery Beat integration - planned)

**Workflows:**
1. User triggers audit manually (Filament UI)
2. Job dispatched to queue
3. WebsiteAuditor fetches pages from platform
4. Runs all checks in parallel
5. Creates SeoIssue records
6. Updates website audit status
7. Calculates SEO score
8. Sends notification

**Data Models:**
- `websites` (audit_status, last_audit_started_at, last_audit_completed_at)
- `seo_issues` (website_id, type, severity, title, description, url, status)

---

#### Subdomain 3.2: Content Analysis
**Components:**
- `MockPlatformClient` (MVP - generates fake data)
- `WordPressClient` (planned)
- `ShopifyClient` (planned)
- HTML parser (DOMDocument/Symfony DomCrawler)

**Workflows:**
1. Fetch posts/pages from platform API
2. Parse HTML content
3. Extract text, headers, images
4. Analyze readability metrics
5. Identify content quality issues
6. Generate recommendations

**Checks Implemented:**
- Title length (30-60 chars)
- Meta description presence (120-160 chars)
- Content length (min 300 words)
- Featured image alt text
- URL structure (SEO-friendly)

**Checks Planned:**
- Keyword density
- Readability score (Flesch-Kincaid)
- Content uniqueness (plagiarism check)
- Sentence structure analysis

---

#### Subdomain 3.3: Issue Management
**Components:**
- `SeoIssueResource` (Filament CRUD)
- `SeoIssue` Model
- Issue categorization logic

**Issue Types (Current):**
- `title_length` - Title too short/long
- `missing_meta_description` - No meta description
- `meta_description_length` - Meta too short/long
- `missing_image_alt` - Image missing alt text
- `thin_content` - Content under 300 words
- `url_structure` - Non-SEO-friendly URL

**Issue Types (Planned):**
- `broken_internal_link`
- `broken_external_link`
- `missing_h1`
- `multiple_h1_tags`
- `missing_schema_markup`
- `slow_page_load`
- `mobile_not_responsive`
- `duplicate_title_tags`
- `duplicate_meta_descriptions`

**Severity Levels:**
- `critical` - Major SEO impact (e.g., missing H1)
- `high` - Significant impact (e.g., missing meta)
- `medium` - Moderate impact (e.g., title length)
- `low` - Minor impact (e.g., URL structure)

**Status Workflow:**
```
open → fixed (user marks as fixed)
open → ignored (user dismisses)
fixed → open (re-audit finds issue still exists)
```

---

### Domain 4 Example: **Topical Intelligence (TI)**

#### Subdomain 4.1: Keyword Research
**Components:**
- `DataForSEOClient` (Python - ti-service)
- Related searches fetcher
- PAA (People Also Ask) expander
- Autocomplete suggester
- SERP analyzer

**Workflows:**
1. User provides seed keyword
2. Call DataForSEO APIs:
   - Related Searches API
   - PAA API (recursive depth 1-3)
   - Autocomplete API
   - SERP API (top 10 results)
3. Aggregate all queries (deduplication)
4. Fetch search volume & competition
5. Filter by volume threshold
6. Return expanded keyword list (50-500 queries)

**Cost Tracking:**
- Each API call costs $X
- Track per-job spending
- Enforce tenant quotas
- Estimate cost before execution

---

#### Subdomain 4.2: Topical Clustering
**Components:**
- `EmbeddingService` (sentence-transformers library)
- `ClusteringService` (HDBSCAN primary, K-Means fallback)
- `TopicNamingService` (planned - GPT-4)

**ML Pipeline:**
1. Generate embeddings for all queries
   - Model: `paraphrase-multilingual-mpnet-base-v2`
   - Dimension: 768D vectors

2. Perform clustering
   - Algorithm: HDBSCAN (density-based)
   - Parameters: `min_cluster_size=5`, `min_samples=3`
   - Fallback: K-Means if HDBSCAN finds too few clusters

3. Name clusters
   - Extract most central query as cluster name
   - Or use GPT-4 to generate semantic name (planned)

4. Classify cluster intent
   - `informational` - "how to", "what is"
   - `transactional` - "buy", "price", "discount"
   - `navigational` - brand names, product names
   - `commercial` - "best", "review", "comparison"

**Output:**
- `TITopicCluster` records (5-20 clusters per job)
- Each cluster contains 5-50 queries
- Cluster metadata: name, size, intent, content_type

---

#### Subdomain 4.3: Content Brief Generation
**Components:**
- `PageSpecService` (Python - generates briefs)
- `OpenAIClient` (GPT-4 Turbo for meta tags)
- Template engine for H1/H2 suggestions

**Brief Generation Workflow:**
1. For each cluster, determine page type:
   - **Pillar Page:** Largest cluster, broad topic
   - **Cluster Page:** Medium clusters, specific subtopics
   - **Supporting Page:** Small clusters, long-tail queries

2. Generate H1 suggestions (3-5 options)
   - Use GPT-4 prompt: "Generate 5 compelling H1 headlines for: {cluster_name}"

3. Generate H2 structure (5-10 sections)
   - Extract subtopics from cluster queries
   - Create logical content flow

4. Generate meta tags
   - Meta Title: 50-60 chars, keyword-optimized
   - Meta Description: 150-160 chars, compelling CTA

5. Recommend word count
   - Based on cluster size and competition
   - Typical: 1500-3000 words for pillar, 800-1500 for cluster

6. Identify topics to cover
   - Extract entities and concepts from queries
   - Prioritize by frequency

**Output:**
- `TIPageBrief` records (5-20 briefs per job)
- Each brief includes:
  - `page_type`
  - `target_queries`
  - `h1_suggestions` (array)
  - `h2_structure` (array)
  - `meta_title`
  - `meta_description`
  - `url_slug`
  - `recommended_word_count`
  - `topics_to_cover` (array)

---

## 5. AI AGENT WORKFLOWS & TASKS

### Agent 1: **Audit Agent**
**Trigger:** Manual (user clicks "Run Audit") or Scheduled (daily/weekly)
**Task:** Analyze website and identify SEO issues
**Autonomy:** Fully autonomous after trigger

**Workflow:**
1. Fetch all pages from website (via platform API)
2. Run 20+ SEO checks on each page
3. Create SeoIssue records for failures
4. Calculate SEO score
5. Generate recommendations
6. Send notification to user

**Tech Stack:**
- Laravel Queue Job
- PHP DOMDocument for HTML parsing
- SQLite/PostgreSQL for storage

---

### Agent 2: **TI Research Agent**
**Trigger:** User creates TI job
**Task:** Perform keyword research and generate content strategy
**Autonomy:** Fully autonomous after parameters set

**Workflow:**
1. Call DataForSEO APIs (Related, PAA, Autocomplete)
2. Aggregate and deduplicate queries
3. Generate embeddings (768D vectors)
4. Perform ML clustering (HDBSCAN)
5. Generate content briefs (GPT-4 for meta tags)
6. Save artifacts to S3/MinIO
7. Webhook callback to Laravel
8. Update job status to COMPLETE

**Tech Stack:**
- FastAPI (Python microservice)
- Celery for async processing
- sentence-transformers for embeddings
- HDBSCAN for clustering
- OpenAI GPT-4 for content generation
- PostgreSQL for job state
- S3/MinIO for artifact storage

---

### Agent 3: **Content Writer Agent** (Future - Phase 2)
**Trigger:** User selects page brief and clicks "Generate Content"
**Task:** Write full blog post/article based on brief
**Autonomy:** Semi-autonomous (user reviews draft)

**Workflow:**
1. Load page brief (H1, H2 structure, topics)
2. Call GPT-4 with detailed prompt
3. Generate full article (1500-3000 words)
4. Format with HTML (proper H1/H2 tags)
5. Add internal links (based on existing content)
6. Generate alt text for suggested images
7. Save as draft in platform
8. Notify user for review

**Tech Stack:**
- GPT-4 Turbo (gpt-4-turbo-2024-04-09)
- WordPress/Shopify REST APIs for publishing
- Laravel job queue

---

### Agent 4: **Link Builder Agent** (Future - Phase 3)
**Trigger:** Scheduled (weekly)
**Task:** Identify internal linking opportunities
**Autonomy:** Fully autonomous

**Workflow:**
1. Crawl all pages on website
2. Extract existing internal links
3. Analyze topical relevance (semantic similarity)
4. Identify orphan pages (no internal links)
5. Suggest internal links based on context
6. Auto-add links (if enabled) or recommend to user

---

### Agent 5: **Review Responder Agent** (Future - Phase 3)
**Trigger:** New review detected (webhook from GMB/Yelp)
**Task:** Generate and suggest review responses
**Autonomy:** Semi-autonomous (user approves response)

**Workflow:**
1. Fetch new review
2. Analyze sentiment (positive/negative/neutral)
3. Generate appropriate response (GPT-4)
4. Match brand voice (from website context)
5. Suggest response to user
6. Post after approval

---

## 6. REQUIRED INTEGRATIONS

### Platform Integrations (Content Management)

#### WordPress REST API
**Status:** Planned (Mock client exists)
**Purpose:** Fetch posts, pages, publish content
**Authentication:** Application Password (HTTP Basic Auth)
**Endpoints:**
- `GET /wp-json/wp/v2/posts` - List posts
- `GET /wp-json/wp/v2/pages` - List pages
- `POST /wp-json/wp/v2/posts` - Create post
- `PUT /wp-json/wp/v2/posts/{id}` - Update post

**Challenges:**
- Self-hosted WordPress - varied URLs
- Plugin conflicts (some sites disable REST API)
- Rate limiting (WordPress throttles requests)

---

#### Shopify Admin API
**Status:** Planned (Mock client exists)
**Purpose:** Fetch products, collections, blog posts
**Authentication:** Access Token (OAuth or Private App)
**Endpoints:**
- `GET /admin/api/2024-01/products.json` - List products
- `GET /admin/api/2024-01/pages.json` - List pages
- `GET /admin/api/2024-01/blogs/{blog_id}/articles.json` - List blog posts
- `POST /admin/api/2024-01/blogs/{blog_id}/articles.json` - Create blog post

**Challenges:**
- API rate limits (2 req/sec for standard plans)
- OAuth flow complexity
- Store-specific credentials

---

### Third-Party API Integrations

#### DataForSEO
**Status:** ✅ Implemented
**Purpose:** Keyword research, SERP data, search volume
**Authentication:** API Key (HTTP Basic Auth)
**Endpoints:**
- `POST /v3/dataforseo_labs/google/related_keywords/live` - Related searches
- `POST /v3/dataforseo_labs/google/people_also_ask/live` - PAA expansion
- `POST /v3/dataforseo_labs/google/autocomplete/live` - Autocomplete suggestions
- `POST /v3/serp/google/organic/live/advanced` - SERP results

**Cost:** $0.10-0.50 per API call (varies by endpoint)
**Current Usage:** ~50-100 calls per TI job

---

#### OpenAI GPT-4
**Status:** Configured (not fully integrated in all areas)
**Purpose:** Content generation, meta tags, cluster naming
**Authentication:** API Key (Bearer token)
**Model:** `gpt-4-turbo-2024-04-09`
**Endpoints:**
- `POST /v1/chat/completions` - Generate text

**Cost:** $0.01 per 1K input tokens, $0.03 per 1K output tokens
**Current Usage:** ~5-10 calls per TI job (meta tags only)

---

#### Google Search Console API
**Status:** Planned (OAuth flow scaffolded)
**Purpose:** Keyword rankings, click data, index coverage
**Authentication:** OAuth 2.0 (user consent required)
**Endpoints:**
- `GET /v1/sites/{siteUrl}` - Get site info
- `POST /v1/urlInspection/index:inspect` - Inspect URL
- `POST /v1/searchanalytics/query` - Get search analytics

**Challenges:**
- OAuth consent screen approval (Google verification)
- Multi-user access (agency managing client sites)
- API quotas (25,000 requests/day)

---

#### Google Analytics 4 (GA4)
**Status:** Planned
**Purpose:** Traffic data, user behavior, conversions
**Authentication:** OAuth 2.0 or Service Account
**Endpoints:**
- `POST /v1beta/properties/{property}/runReport` - Run report

**Challenges:**
- Migration from UA to GA4 (different data structure)
- Complex query syntax
- Real-time data not available

---

#### Stripe
**Status:** Planned
**Purpose:** Subscription billing, payment processing
**Authentication:** API Key (Secret key)
**Endpoints:**
- `POST /v1/checkout/sessions` - Create checkout session
- `POST /v1/subscriptions` - Create subscription
- `GET /v1/subscriptions/{subscription_id}` - Get subscription

**Webhooks:**
- `invoice.payment_succeeded`
- `customer.subscription.deleted`
- `customer.subscription.updated`

---

### Internal Microservices

#### TI Service (FastAPI)
**Status:** ✅ Implemented and Running
**Purpose:** Heavy ML processing for topical intelligence
**Architecture:** Separate Python microservice
**Communication:** HTTP REST API + Webhooks
**Why Separate?**
- ML libraries (sentence-transformers, HDBSCAN) are Python-specific
- Computationally expensive (avoid blocking Laravel)
- Can scale independently (more workers for high load)

**Endpoints:**
- `POST /v1/jobs` - Create TI job
- `GET /v1/jobs/{job_id}` - Get job status
- `GET /v1/jobs/{job_id}/artifacts` - Get artifacts

**Callback:**
- Webhook to Laravel when job completes: `POST /api/webhooks/ti-job-update`
- HMAC signature verification for security

---

## 7. DATA MODEL ARCHITECTURE

### Central Database (Global Scope)

#### users
- `id` (int, PK)
- `name` (string)
- `email` (string, unique)
- `password` (hash)
- `email_verified_at` (timestamp, nullable)
- `created_at`, `updated_at`

#### tenants
- `id` (string, PK) - UUID or slug
- `name` (string) - Company name
- `data` (json) - Additional tenant config
- `created_at`, `updated_at`

#### domains
- `id` (int, PK)
- `domain` (string) - Custom domain (e.g., client.searchpal.com)
- `tenant_id` (string, FK to tenants)
- `created_at`, `updated_at`

#### tenant_users (pivot)
- `tenant_id` (string, FK)
- `user_id` (int, FK)
- `role` (enum: owner, admin, member, viewer)
- `created_at`

#### tenant_monthly_quotas
- `id` (int, PK)
- `tenant_id` (string, FK)
- `month` (string) - YYYY-MM
- `jobs_count` (int) - TI jobs used
- `jobs_limit` (int) - TI jobs allowed
- `total_spent` (decimal) - Total API costs
- `limit` (decimal) - Spending limit
- `status` (enum: active, exceeded, suspended)
- `created_at`, `updated_at`

#### api_usage_logs
- `id` (int, PK)
- `tenant_id` (string, FK)
- `service` (string) - dataforseo, openai, etc.
- `endpoint` (string)
- `cost` (decimal)
- `response_time` (int, ms)
- `status` (int, HTTP code)
- `created_at`

#### seo_knowledge_base (global knowledge)
- `id` (int, PK)
- `category` (string) - technical, content, links, etc.
- `title` (string)
- `description` (text)
- `recommendations` (text)
- `created_at`, `updated_at`

---

### Tenant Database (Per-Tenant Scope)

#### websites
- `id` (int, PK)
- `name` (string)
- `slug` (string, unique per tenant)
- `url` (string)
- `type` (enum: content, ecommerce, corporate)
- `sitemap_url` (string, nullable)
- `robots_txt_url` (string, nullable)
- `platform` (enum: wordpress, shopify, woocommerce, custom)
- Platform-specific fields:
  - `wp_rest_url`, `wp_username`, `wp_app_password`
  - `shopify_store_url`, `shopify_access_token`
  - `woocommerce_consumer_key`, `woocommerce_consumer_secret`
- Language settings:
  - `default_language` (string)
  - `target_languages` (json array)
- Crawl settings:
  - `crawl_frequency` (enum: daily, weekly, monthly)
  - `crawl_enabled` (boolean)
  - `max_pages_to_crawl` (int)
- Metrics:
  - `seo_health_score` (int, 0-100)
  - `total_pages` (int)
  - `total_issues` (int)
- RAG Context (for AI):
  - `business_context` (text)
  - `brand_voice` (text)
  - `target_audience` (text)
  - `seo_goals` (text)
- Connection status:
  - `connection_verified` (boolean)
  - `last_connection_check` (timestamp)
- Audit status:
  - `audit_status` (enum: pending, running, completed, failed)
  - `last_audit_started_at` (timestamp)
  - `last_audit_completed_at` (timestamp)
  - `total_pages_audited` (int)
- `status` (enum: active, inactive, deleted)
- `created_at`, `updated_at`

#### seo_issues
- `id` (int, PK)
- `website_id` (int, FK)
- `type` (enum) - See issue types above
- `severity` (enum: critical, high, medium, low)
- `title` (string)
- `description` (text)
- `url` (string) - Affected page URL
- `recommendation` (text, nullable)
- `status` (enum: open, fixed, ignored)
- `fixed_at` (timestamp, nullable)
- `created_at`, `updated_at`
- `deleted_at` (soft delete)

#### seo_recommendations
- `id` (int, PK)
- `website_id` (int, FK)
- `category` (string) - technical, content, links
- `priority` (enum: high, medium, low)
- `title` (string)
- `description` (text)
- `expected_impact` (string)
- `effort` (enum: low, medium, high)
- `status` (enum: pending, in_progress, completed, rejected)
- `created_at`, `updated_at`

#### action_items
- `id` (int, PK)
- `website_id` (int, FK)
- `seo_issue_id` (int, FK, nullable)
- `title` (string)
- `description` (text)
- `assigned_to` (int, FK to users, nullable)
- `priority` (enum: urgent, high, medium, low)
- `status` (enum: todo, in_progress, blocked, done)
- `due_date` (date, nullable)
- `created_at`, `updated_at`

#### ti_jobs
- `id` (uuid, PK)
- `website_id` (int, FK)
- `user_id` (int, FK)
- `mode` (enum: GREENFIELD, BROWNFIELD)
- `seed_text` (string)
- `locale` (string) - en-US, de-DE, etc.
- `geo` (string) - United States, Germany, etc.
- `max_queries` (int, nullable)
- `min_cluster_size` (int, nullable)
- `status` (enum: QUEUED, RUNNING, COMPLETE, FAILED)
- `progress` (int, 0-100%)
- `estimated_cost` (decimal)
- `actual_cost` (decimal)
- `error_message` (text, nullable)
- `started_at` (timestamp, nullable)
- `completed_at` (timestamp, nullable)
- `artifacts` (json) - URLs to S3/MinIO files
- `created_at`, `updated_at`

#### ti_topic_clusters
- `id` (int, PK)
- `ti_job_id` (uuid, FK)
- `name` (string)
- `cluster_size` (int) - Number of queries
- `intent_type` (enum: informational, transactional, navigational, commercial)
- `content_type` (enum: blog, product, guide, comparison)
- `queries` (json) - Array of query objects
- `centroid_embedding` (vector, nullable) - 768D vector
- `created_at`, `updated_at`

#### ti_page_briefs
- `id` (int, PK)
- `ti_job_id` (uuid, FK)
- `cluster_id` (int, FK, nullable)
- `page_type` (enum: pillar, cluster, supporting)
- `target_queries` (text)
- `h1_suggestions` (json array)
- `h2_structure` (json array)
- `meta_title` (string)
- `meta_description` (string)
- `url_slug` (string)
- `recommended_word_count` (int)
- `topics_to_cover` (json array)
- `created_at`, `updated_at`

#### ti_cost_metrics
- `id` (int, PK)
- `ti_job_id` (uuid, FK)
- `service` (string) - dataforseo, openai
- `operation` (string) - related_searches, paa, meta_generation
- `quantity` (int) - Number of API calls
- `unit_cost` (decimal)
- `total_cost` (decimal)
- `created_at`

---

### Future Tables (Phase 2)

#### pages
- `id` (int, PK)
- `website_id` (int, FK)
- `url` (string, unique per website)
- `title` (string)
- `meta_description` (string, nullable)
- `content` (longtext)
- `word_count` (int)
- `last_crawled_at` (timestamp)
- `status` (enum: published, draft, deleted)
- `created_at`, `updated_at`

#### keywords
- `id` (int, PK)
- `website_id` (int, FK)
- `keyword` (string)
- `search_volume` (int, nullable)
- `competition` (enum: low, medium, high, nullable)
- `target_page_id` (int, FK to pages, nullable)
- `created_at`, `updated_at`

#### keyword_rankings
- `id` (int, PK)
- `keyword_id` (int, FK)
- `position` (int)
- `url` (string) - Ranking URL
- `checked_at` (timestamp)

#### integrations
- `id` (int, PK)
- `website_id` (int, FK)
- `service` (enum: google_search_console, google_analytics, google_my_business)
- `credentials` (encrypted json)
- `status` (enum: active, inactive, expired)
- `last_sync_at` (timestamp, nullable)
- `created_at`, `updated_at`

---

## 8. PRIORITIZED IMPLEMENTATION ROADMAP

### ✅ MVP Complete (Current State)
1. Multi-tenancy infrastructure (Stancl)
2. Tenant/user management
3. Website CRUD
4. MockPlatformClient (test data generator)
5. SEO audit engine (5 check types)
6. SEO issue tracking & management
7. SEO score calculator (3-component)
8. TI job infrastructure (end-to-end)
9. DataForSEO integration (Related, PAA, Autocomplete)
10. ML clustering (HDBSCAN + sentence-transformers)
11. Content brief generation
12. Filament admin UI (polished)
13. Dashboard widgets
14. Quota tracking
15. Cost tracking per job

---

### 🚧 Phase 2: Production Readiness (Q1 2025)
**Duration:** 6-8 weeks
**Goal:** Deploy to production with paying customers

#### Week 1-2: Platform Integration
- [ ] Implement real WordPressClient (REST API)
- [ ] Implement real ShopifyClient (Admin API)
- [ ] Platform connection validator
- [ ] OAuth flow for Shopify
- [ ] Error handling & retry logic
- [ ] Rate limiting compliance

#### Week 3-4: Enhanced Audit Engine
- [ ] Add 15+ additional SEO checks
- [ ] Schema markup validation
- [ ] Internal link analysis
- [ ] Broken link detection
- [ ] Duplicate content detection
- [ ] Page speed integration (Lighthouse)
- [ ] Mobile responsiveness check

#### Week 5-6: Google Search Console
- [ ] OAuth 2.0 integration
- [ ] Keyword ranking tracking
- [ ] Index coverage monitoring
- [ ] Click/impression data import
- [ ] Search appearance analysis
- [ ] Automated sync (daily)

#### Week 7-8: Reporting & Notifications
- [ ] PDF report generation (DomPDF/Snappy)
- [ ] White-label report templates
- [ ] Scheduled report delivery (email)
- [ ] Email notifications (critical issues, job completion)
- [ ] Slack integration (webhooks)
- [ ] In-app notification system

#### Week 9-10: Billing & Subscriptions
- [ ] Stripe integration
- [ ] Subscription plans (Starter, Pro, Agency)
- [ ] Quota enforcement per plan
- [ ] Usage-based billing (overage charges)
- [ ] Billing portal (Stripe Customer Portal)
- [ ] Invoice generation

#### Week 11-12: Testing & Deployment
- [ ] Comprehensive test suite (PHPUnit, Pest)
- [ ] Browser tests (Laravel Dusk)
- [ ] Load testing (Apache JMeter)
- [ ] Security audit (penetration testing)
- [ ] CI/CD pipeline (GitHub Actions)
- [ ] Production deployment (AWS/DigitalOcean)

---

### 🚀 Phase 3: Advanced Features (Q2 2025)
**Duration:** 8-10 weeks
**Goal:** Differentiate with AI-powered features

#### Content Generation
- [ ] AI content writer (GPT-4 full articles)
- [ ] Content templates library
- [ ] Direct publishing to WordPress/Shopify
- [ ] Content calendar & scheduling
- [ ] Multi-language content generation

#### Link Building
- [ ] Internal linking automation
- [ ] Orphan page detection
- [ ] Link opportunity identification
- [ ] Anchor text optimization

#### Competitive Analysis
- [ ] Competitor content mapping
- [ ] Content gap analysis
- [ ] Backlink comparison (DataForSEO Backlink API)
- [ ] Keyword gap analysis

#### Google Business Profile (Local SEO)
- [ ] GMB integration (OAuth)
- [ ] Review monitoring
- [ ] Review response suggestions (AI)
- [ ] Post publishing
- [ ] Q&A management

---

### 🎯 Phase 4: Scale & Optimize (Q3 2025)
**Duration:** 6-8 weeks
**Goal:** Scale to 1,000+ tenants

#### Performance Optimization
- [ ] Redis caching layer
- [ ] CDN integration (CloudFlare)
- [ ] Database query optimization
- [ ] Asset optimization (images, CSS, JS)
- [ ] Lazy loading & code splitting

#### Scalability
- [ ] Horizontal scaling (load balancer)
- [ ] Database sharding (tenant distribution)
- [ ] Celery worker auto-scaling
- [ ] S3 CDN for artifact delivery
- [ ] Multi-region deployment

#### Analytics & ML
- [ ] Predictive insights (ML models)
- [ ] Trend analysis (historical data)
- [ ] Anomaly detection (sudden ranking drops)
- [ ] Recommendation engine (AI-powered)

---

## 9. STAKEHOLDER VALIDATION

### Questions for Product Manager:
1. **Target Market:** Are we focusing on agencies first or also targeting in-house teams?
2. **Pricing Strategy:** Freemium model or paid-only? Price points per tier?
3. **White-Label:** Do we need white-label features in Phase 2 or Phase 3?
4. **Priority Features:** Which Phase 2 features are must-have vs nice-to-have?
5. **Platform Priority:** WordPress first, then Shopify? Or support both simultaneously?
6. **Google APIs:** How critical is Search Console for MVP? Can it be Phase 2?
7. **Content Generation:** Is AI content writer a core differentiator or can it wait for Phase 3?
8. **Competitive Landscape:** Who are our main competitors? What features must we match?

### Questions for Technical Lead:
1. **Infrastructure:** AWS or DigitalOcean for production? Cost considerations?
2. **Database:** Stick with SQLite (dev) + PostgreSQL (prod) or migrate to MySQL?
3. **Caching:** Redis for cache + queue or separate services?
4. **ML Model Hosting:** Host embeddings model ourselves or use API (e.g., OpenAI Embeddings)?
5. **Real-time Updates:** WebSockets for live job progress or polling is sufficient?
6. **API Design:** RESTful or GraphQL for external API?
7. **Testing Strategy:** What's minimum acceptable code coverage? (80%+?)
8. **Monitoring:** Sentry for errors? New Relic for performance? Budget?

---

## 10. NEXT IMMEDIATE ACTIONS

### Critical Path (Next 2 Weeks):

1. **Document Current Architecture** ✅ (this document)
2. **Implement WordPressClient** (3-4 days)
   - REST API integration
   - Authentication (Application Password)
   - Fetch posts endpoint
   - Error handling
   - Unit tests

3. **Implement ShopifyClient** (3-4 days)
   - Admin API integration
   - OAuth flow (or Private App tokens)
   - Fetch products/pages/blog posts
   - Rate limiting compliance
   - Unit tests

4. **Enhanced Audit Checks** (2-3 days)
   - Broken link detection
   - Duplicate title/meta detection
   - Schema markup validation
   - Add 10+ new check types

5. **Testing Infrastructure** (2-3 days)
   - Setup PHPUnit/Pest
   - Write tests for existing code
   - Achieve 60%+ coverage
   - CI/CD pipeline (GitHub Actions)

6. **Production Deployment Prep** (2 days)
   - Environment configuration
   - Database migration strategy
   - Backup automation
   - Monitoring setup (Sentry)

---

## Summary

This granular topical map provides:
- ✅ Clear domain boundaries (DDD approach)
- ✅ Detailed subdomain breakdown
- ✅ AI agent workflow definitions
- ✅ Complete integration requirements
- ✅ Comprehensive data model architecture
- ✅ Prioritized implementation roadmap
- ✅ Stakeholder validation questions

**Next Step:** Review with team and prioritize Phase 2 features.

---

**Document Version:** 1.0
**Last Updated:** November 14, 2025
**Owner:** Development Team
**Status:** Draft for Review
