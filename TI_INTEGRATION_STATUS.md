# Topical Intelligence Integration - Implementation Status

## ✅ Completed Components

### 1. Database Migrations

#### Central Database
- **`tenant_monthly_quotas`** - Tracks monthly API usage and costs per tenant
  - $10/month default limit
  - 100 jobs/month default limit
  - Automatic status tracking (active/warning/exceeded)
  - Service-wise breakdown

#### Tenant Databases
- **`ti_jobs`** - Main job tracking table
  - UUID primary key
  - Links to websites and users
  - Cost tracking (estimated & actual)
  - Status workflow (QUEUED → RUNNING → COMPLETE/FAILED)

- **`ti_topic_clusters`** - Topic clustering results
  - pgvector support (768 dimensions)
  - Intent classification
  - Search volume & difficulty metrics
  - Content type recommendations (pillar/cluster/supporting)

- **`ti_page_briefs`** - Detailed content briefs
  - H1/H2/H3 suggestions
  - SEO metadata (title, description)
  - Entity & semantic keyword recommendations
  - Internal linking suggestions
  - Schema markup recommendations
  - Competitor analysis data

- **`ti_cost_metrics`** - Granular cost tracking
  - Per-service breakdown (DataForSEO, OpenAI, Storage, Compute)
  - Unit tracking (calls, tokens, MB, minutes)
  - Request/response logging
  - Duration tracking

### 2. Eloquent Models

All models created with comprehensive relationships and helper methods:

- **`TenantMonthlyQuota`** - Quota management
  - `hasExceeded()`, `isNearLimit()`, `getRemainingBudget()`
  - `incrementUsage()` - Automatic status updates

- **`TIJob`** - Job lifecycle management
  - Status helpers: `isComplete()`, `isFailed()`, `isRunning()`
  - State transitions: `markAsStarted()`, `markAsComplete()`, `markAsFailed()`
  - Duration calculations
  - Summary accessors

- **`TITopicCluster`** - Cluster analysis
  - `isPillar()`, `getPrimaryQuery()`, `getTotalSearchVolume()`
  - Scopes for filtering by content/intent type

- **`TIPageBrief`** - Content brief management
  - `isNew()`, `needsRewrite()`, `isReady()`
  - `toMarkdown()` - Export briefs as markdown
  - Scopes for page types and status

- **`TICostMetric`** - Cost analytics
  - `logCost()` - Static method for easy logging
  - `getTotalCostForJob()`, `getServiceBreakdown()` - Analytics methods

### 3. Services Layer

#### `TIClient` Service
Location: `app/Services/TopicalIntelligence/TIClient.php`

**Features:**
- Job creation with quota validation
- Job status polling
- Artifact retrieval and download
- Cost estimation algorithm
- Webhook signature validation (HMAC-SHA256)
- Health check methods

**Cost Estimation Logic:**
- Base SERP: $0.0006
- PAA (recursive): Estimated based on depth
- Related searches: 5 × $0.0006
- Autocomplete: 3 × $0.0006
- Embeddings: ~$0.005
- Brownfield additional: +$0.01
- 20% buffer for variations

#### `JobOrchestrator` Service
Location: `app/Services/TopicalIntelligence/JobOrchestrator.php`

**Features:**
- High-level job creation with pre-flight checks
- `createGreenfieldJob()` - Keyword research mode
- `createBrownfieldJob()` - Website audit mode
- `retryJob()` - Retry failed jobs
- `getStatistics()` - Tenant-wide analytics

**Quota Enforcement:**
- Pre-flight budget checks
- Automatic quota creation
- Job count limits
- Cost estimation validation

### 4. Webhook Handler

**`TIWebhookController`**
Location: `app/Http/Controllers/TIWebhookController.php`

**Security:**
- HMAC-SHA256 signature verification
- IP logging for failed verifications
- Payload validation

**Event Handling:**
- `job.started` - Update status to RUNNING
- `job.completed` - Store results, update costs, increment quota
- `job.failed` - Mark failed, optionally track partial costs

**Cost Tracking:**
- Automatic quota updates on completion
- Tenant-level cost aggregation
- Service breakdown updates

**Route:** `POST /webhooks/ti`

### 5. Configuration

#### `.env.example` additions:
```env
# Topical Intelligence Microservice
TI_BASE_URL=http://localhost:8000
TI_API_KEY=
TI_WEBHOOK_SECRET=

# DataForSEO API
DATAFORSEO_LOGIN=
DATAFORSEO_PASSWORD=
```

#### `config/services.php` additions:
- `ti` - TI microservice configuration
- `dataforseo` - DataForSEO API credentials

---

## 📋 Next Steps

### 1. Filament Resources (Pending)
- **TI Jobs Resource** - View, create, manage jobs
- **Topic Clusters Viewer** - Visual clustering interface
- **Page Briefs Manager** - Browse and export briefs
- **Cost Dashboard** - Per-tenant analytics

### 2. FastAPI Microservice (Pending)
- Project structure and dependencies
- FastAPI endpoints (`/v1/jobs`, `/v1/jobs/{id}`, `/v1/jobs/{id}/artifacts`)
- Celery workers for async processing
- pgvector integration for embeddings
- DataForSEO client wrapper
- Sentence-Transformers embeddings (paraphrase-multilingual-mpnet-base-v2, 768d)
- HDBSCAN clustering
- PageSpec generation
- S3 artifact storage
- Webhook sender with retry logic
- Docker Compose setup

### 3. Integration Documentation (Pending)
- Setup guide
- API examples
- Testing procedures
- Deployment instructions

---

## 🔑 Key Design Decisions

### 1. Embedding Model
**Choice:** `paraphrase-multilingual-mpnet-base-v2`
- **Dimensions:** 768
- **Languages:** 50+
- **Rationale:**
  - Optimal balance for semantic similarity
  - Excellent for paraphrase detection (clustering similar queries)
  - Multilingual support (critical for international SEO)
  - Self-hosted (no per-embedding API costs)

### 2. Deployment Architecture
**Choice:** Docker Compose (unified stack)
- **Components:** Laravel + FastAPI + PostgreSQL + Redis + MinIO
- **Rationale:**
  - Cost-effective (~$15-20/month single VPS vs $30-40+ split)
  - Simpler debugging (localhost communication)
  - Shared PostgreSQL with pgvector
  - Can migrate to Laravel Cloud later if needed

### 3. Cost Metering
**Approach:** Multi-level tracking
1. **Per-request tracking** - `ti_cost_metrics` table
2. **Per-job aggregation** - `ti_jobs.actual_cost`
3. **Tenant monthly quotas** - `tenant_monthly_quotas`
4. **Service breakdown** - JSON breakdown by service

**Limits:**
- $10/month per tenant (configurable)
- 100 jobs/month per tenant (configurable)
- 80% warning threshold
- Automatic status updates (active → warning → exceeded)

### 4. Job Workflow
```
User creates job →
  Check quota →
    Create TIJob (QUEUED) →
      Send to TI microservice →
        Celery processes (RUNNING) →
          Webhook: job.completed →
            Update TIJob (COMPLETE) →
              Increment quota →
                Store results in DB
```

---

## 📊 Data Flow

### Greenfield Mode (Keyword Research)
1. User provides seed keyword + locale
2. TI fetches: SERP → PAA (recursive) → Related → Autocomplete → Wiki/KG
3. Normalize & deduplicate queries (~200-500 queries)
4. Generate embeddings (paraphrase-multilingual-mpnet-base-v2)
5. Cluster with HDBSCAN
6. Classify intent (informational/commercial/transactional)
7. Generate PageSpecs for each cluster
8. Export artifacts (JSON, JSONL, CSV)
9. Store in Laravel DB for UI display

### Brownfield Mode (Website Audit)
1. User selects website + optional seed keyword
2. TI crawls existing site (sitemap + pages)
3. Extract existing keywords from content
4. Compare with ideal topical map (Greenfield process)
5. Identify gaps, cannibalization, rewrites needed
6. Generate PageSpecs for NEW pages and REWRITE pages
7. Internal linking recommendations
8. Redirect suggestions

---

## 🧪 Testing Strategy

### Unit Tests (TODO)
- Model methods (quota calculations, status transitions)
- Cost estimation algorithm
- Webhook signature validation

### Integration Tests (TODO)
- Job creation workflow
- Webhook handling (mocked)
- Quota enforcement

### End-to-End Tests (TODO)
- Full job lifecycle with local TI service
- Artifact download and parsing
- Multi-tenant isolation

---

## 📦 Dependencies Added

None yet - all using existing Laravel packages:
- `stancl/tenancy` (already installed)
- `illuminate/http` (core Laravel)
- PostgreSQL with pgvector extension (needs to be enabled)

---

## ⚙️ Required .env Variables

Before running migrations:

```bash
# Set PostgreSQL as default if using pgvector
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=searchpal
DB_USERNAME=your_user
DB_PASSWORD=your_password

# TI Service (set after deploying FastAPI)
TI_BASE_URL=http://localhost:8000
TI_API_KEY=generate_random_key_here
TI_WEBHOOK_SECRET=generate_random_secret_here

# DataForSEO
DATAFORSEO_LOGIN=your_dataforseo_login
DATAFORSEO_PASSWORD=your_dataforseo_password
```

---

## 🚀 How to Run Migrations

```bash
# Enable pgvector extension (run as postgres superuser)
psql -d searchpal -c "CREATE EXTENSION IF NOT EXISTS vector;"

# Run central migrations
php artisan migrate

# Run tenant migrations
php artisan tenants:migrate
```

---

## 💡 Usage Example (Once Filament resources are built)

```php
use App\Services\TopicalIntelligence\JobOrchestrator;

// Greenfield: Research a new topic
$job = app(JobOrchestrator::class)->createGreenfieldJob(
    seedKeyword: 'installation borne de recharge',
    locale: 'fr-FR',
    geo: 'FR',
    options: [
        'sources' => ['paa', 'related', 'autocomplete', 'wiki', 'kg'],
        'paaDepth' => 2,
    ],
    userId: auth()->id()
);

// Brownfield: Audit existing website
$job = app(JobOrchestrator::class)->createBrownfieldJob(
    websiteId: $website->id,
    seedKeyword: 'electric vehicle charging',
    userId: auth()->id()
);

// Check quota status
$stats = app(JobOrchestrator::class)->getStatistics();
// Returns: quota info, job counts, costs
```

---

**Last Updated:** 2025-10-13
**Status:** Laravel integration 80% complete, awaiting Filament UI and FastAPI microservice
