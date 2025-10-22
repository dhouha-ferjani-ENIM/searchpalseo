# Complete End-to-End Testing Guide

## Goal
Test the entire Topical Intelligence system from Filament UI → TI Service → Results Display

## Prerequisites

- Docker and Docker Compose installed
- Laravel application running
- DataForSEO API credentials

---

## Step 1: Configure TI Service Environment (5 minutes)

### 1.1 Generate API Keys

```bash
cd ti-service

# Generate TI_API_KEY (32 characters)
TI_API_KEY=$(openssl rand -hex 16)
echo "Generated TI_API_KEY: $TI_API_KEY"

# Generate TI_WEBHOOK_SECRET (64 characters)
TI_WEBHOOK_SECRET=$(openssl rand -hex 32)
echo "Generated TI_WEBHOOK_SECRET: $TI_WEBHOOK_SECRET"

# Save these - you'll need them for Laravel too!
```

### 1.2 Create .env File

```bash
# Copy example
cp .env.example .env

# Edit with your credentials
nano .env
```

**Required changes in `.env`:**

```env
# Use the keys you just generated
TI_API_KEY=<paste_generated_key_here>
TI_WEBHOOK_SECRET=<paste_generated_secret_here>

# Add your DataForSEO credentials
DATAFORSEO_LOGIN=your_dataforseo_login
DATAFORSEO_PASSWORD=your_dataforseo_password

# Laravel webhook URL (use host.docker.internal for local)
LARAVEL_WEBHOOK_URL=http://host.docker.internal:8000/webhooks/ti
```

**Complete .env example:**
```env
# Database
DATABASE_URL=postgresql://tiuser:tipass@ti-db:5432/ti_db

# Redis
REDIS_URL=redis://ti-redis:6379/0

# S3 Storage
S3_ENDPOINT=http://ti-minio:9000
S3_ACCESS_KEY=minioadmin
S3_SECRET_KEY=minioadmin
S3_BUCKET=ti-artifacts

# API Security
TI_API_KEY=a1b2c3d4e5f6789012345678901234ab
TI_WEBHOOK_SECRET=1a2b3c4d5e6f7890abcdef1234567890abcdef1234567890abcdef1234567890

# DataForSEO
DATAFORSEO_LOGIN=your_login@email.com
DATAFORSEO_PASSWORD=your_password

# Laravel Webhook
LARAVEL_WEBHOOK_URL=http://host.docker.internal:8000/webhooks/ti

# Application
LOG_LEVEL=INFO
ENVIRONMENT=development
```

---

## Step 2: Configure Laravel Environment (3 minutes)

### 2.1 Edit Laravel .env

```bash
cd /Users/houssamr/Projects/SearchPal
nano .env
```

**Add these lines** (use the SAME keys from Step 1.1):

```env
# TI Service Configuration
TI_SERVICE_URL=http://localhost:8000
TI_API_KEY=a1b2c3d4e5f6789012345678901234ab
TI_WEBHOOK_SECRET=1a2b3c4d5e6f7890abcdef1234567890abcdef1234567890abcdef1234567890
```

### 2.2 Clear Laravel Cache

```bash
./php8.2 artisan config:clear
./php8.2 artisan cache:clear
```

---

## Step 3: Start TI Service (2 minutes)

### 3.1 Start Docker Services

```bash
cd ti-service
docker-compose up -d
```

**Expected output:**
```
✔ Network ti-service_default     Created
✔ Container ti-service-ti-db-1    Started
✔ Container ti-service-ti-redis-1 Started
✔ Container ti-service-ti-minio-1 Started
✔ Container ti-service-ti-api-1   Started
✔ Container ti-service-ti-worker-1 Started
```

### 3.2 Verify All Services Running

```bash
docker-compose ps
```

**Expected output:**
```
NAME                        STATUS              PORTS
ti-service-ti-api-1         Up                  0.0.0.0:8000->8000/tcp
ti-service-ti-db-1          Up                  0.0.0.0:5433->5432/tcp
ti-service-ti-minio-1       Up                  0.0.0.0:9000-9001->9000-9001/tcp
ti-service-ti-redis-1       Up                  0.0.0.0:6380->6379/tcp
ti-service-ti-worker-1      Up
```

All should show **"Up"** status.

### 3.3 Check Logs

```bash
# Check API logs
docker-compose logs ti-api

# Check worker logs
docker-compose logs ti-worker

# Follow logs in real-time (optional)
docker-compose logs -f ti-worker
```

---

## Step 4: Verify TI Service Health (1 minute)

### 4.1 Test Health Endpoint

```bash
curl http://localhost:8000/health
```

**Expected response:**
```json
{
  "status": "healthy",
  "version": "1.0.0"
}
```

### 4.2 Test API Authentication

```bash
# Get your API key from .env
API_KEY=$(grep TI_API_KEY ti-service/.env | cut -d '=' -f2)

# Test authenticated endpoint
curl -H "Authorization: Bearer $API_KEY" http://localhost:8000/version
```

**Expected response:**
```json
{
  "version": "1.0.0",
  "environment": "development"
}
```

---

## Step 5: Test Filament UI Access (1 minute)

### 5.1 Access Admin Panel

Open browser to: **http://your-laravel-app.test/admin**

(Or whatever your local Laravel URL is)

### 5.2 Navigate to TI Jobs

Look for **"TI Jobs"** in the sidebar navigation.

**If you don't see it**, check:
```bash
# Make sure Filament resource is registered
./php8.2 artisan filament:list-resources

# Should show:
# - TIJobResource
```

### 5.3 Check Quota Widget

At the top of the TI Jobs page, you should see:

```
┌─────────────────────────────┐
│ Monthly Budget              │
│ $0.00 / $10.00 (0%)         │
│ ▓░░░░░░░░░░░░░░░░░░░        │
└─────────────────────────────┘
```

---

## Step 6: Create Your First Job (2 minutes)

### 6.1 Click "New TI Job" Button

### 6.2 Fill the Form

**Required fields:**
- **Mode**: Select "Greenfield" (new content)
- **Seed Text**: Enter test keyword (e.g., "electric vehicle charging")
- **Locale**: Select "en-US"
- **Country**: Select "United States"

**Options (expand if collapsed):**
- **Sources**: Check "PAA" and "Related" (leave others unchecked for faster test)
- **PAA Depth**: Select "1" (faster for testing)
- **Min Cluster Size**: Leave default "6"

**Optional:**
- **Website**: Leave blank (Greenfield doesn't need this)
- **Metadata**: Leave blank

### 6.3 Review Estimated Cost

Before saving, you should see:
```
Estimated Cost: $0.0234
```

### 6.4 Click "Create"

The form will submit and redirect to the job list.

---

## Step 7: Monitor Job Processing (3-5 minutes)

### 7.1 Watch Real-Time Status

The table **auto-refreshes every 10 seconds** (no need to manually refresh).

**Status progression:**
1. **QUEUED** (yellow badge) - Job created, waiting for worker
2. **RUNNING** (blue badge) - Worker is processing
3. **COMPLETE** (green badge) - Job finished successfully
4. **FAILED** (red badge) - Something went wrong

### 7.2 Monitor Logs (in Terminal)

In another terminal window:
```bash
cd ti-service
docker-compose logs -f ti-worker
```

**Expected log sequence:**
```
[INFO] Processing TI job abc-123-def...
[INFO] Step 1: Collecting queries for 'electric vehicle charging'
[INFO] Collected 247 unique queries
[INFO] Step 2: Generating embeddings
[INFO] Step 3: Clustering queries
[INFO] Created 8 topic clusters
[INFO] Step 4: Generating PageSpecs
[INFO] Generated 8 PageSpecs
[INFO] Step 5: Uploading artifacts
[INFO] Step 6: Sending completion webhook
[INFO] Job abc-123-def completed successfully. Cost: $0.0234
```

### 7.3 Typical Timeline

- **QUEUED**: Immediate
- **RUNNING**: Starts within 5-10 seconds
- **Processing**: 2-5 minutes total
  - Query collection: 30-90 seconds
  - Embeddings: 10-30 seconds (first run slower - model download)
  - Clustering: 2-5 seconds
  - PageSpec generation: 5-10 seconds
  - Upload & webhook: 2-5 seconds

---

## Step 8: View Results in UI (This is what you want!)

### 8.1 Job List View

Once status is **COMPLETE**, you'll see in the table:

| Status | Seed Keyword | Clusters | Pages | Cost | Duration |
|--------|--------------|----------|-------|------|----------|
| ✅ COMPLETE | electric vehicle charging | 8 | 18 | $0.02 | 3m 42s |

### 8.2 Click on the Job

Click the row to open the detail view.

### 8.3 View Tabs

**Tab 1: Overview**
```
Mode: GREENFIELD
Seed Keyword: electric vehicle charging
Status: COMPLETE ✅
Created: 2025-10-13 22:30:15
Completed: 2025-10-13 22:33:57
Duration: 3m 42s
```

**Tab 2: Summary**
```
┌─────────────────────────────┐
│ Job Summary                 │
├─────────────────────────────┤
│ Clusters: 8                 │
│ New Pages: 18               │
│ Rewrites: 0                 │
│ Cannibalized Queries: 0     │
└─────────────────────────────┘
```

**Tab 3: Cost Breakdown**
```
DataForSEO:    $0.0228
Embeddings:    $0.0000
Storage:       $0.0006
─────────────────────
Total:         $0.0234

Credits Used: 37
```

**Tab 4: Artifacts**
```
📄 Information Architecture (JSON)
   [Download] [Preview]

📄 PageSpecs (JSONL)
   [Download] [Preview]

📄 Clusters (JSON)
   [Download] [Preview]
```

### 8.4 View PageSpecs (The Visual Display!)

**If implemented**, you should see a **PageSpecs table** showing:

| Primary Keyword | H1 | Intent | Type | Word Count | Actions |
|-----------------|----|---------|----|------------|---------|
| electric vehicle charging stations | EV Charging Stations: Complete Guide | informational | pillar | 1500 | [View] |
| types of ev charging | Types of EV Charging | informational | cluster | 1200 | [View] |
| home charging installation | Installing Home EV Charger | commercial | cluster | 1000 | [View] |

**Click [View]** to see full PageSpec details:
- H1 suggestion
- H2/H3 suggestions (list)
- Meta title
- Meta description
- Estimated word count
- Intent type
- Content type
- Questions to answer (list)
- Entities to include (list)
- Semantic keywords (list)
- Schema type
- Internal links recommendation count

---

## Step 9: Download and Inspect Artifacts

### 9.1 Download PageSpecs JSONL

Click **"Download"** button next to PageSpecs.

File: `pagespecs.jsonl`

**Each line is a complete PageSpec:**
```json
{"primary_keyword":"electric vehicle charging stations","secondary_keywords":["types of ev charging","home charging installation","public charging networks"],"page_type":"NEW","h1_suggestion":"Electric Vehicle Charging Stations: Complete Guide","h2_suggestions":["Types of EV Charging Stations","How to Find Charging Stations Near You","Cost of Installing a Home Charging Station"],"meta_title_suggestion":"EV Charging Stations Guide (2025)","meta_description_suggestion":"Comprehensive guide to electric vehicle charging stations. Learn about types of ev charging, home charging installation, and more.","estimated_word_count":1500,"min_word_count":1200,"max_word_count":1800,"content_angle":"In-depth explanation with practical examples","entities_to_include":["Tesla","ChargePoint","EVgo"],"semantic_keywords":["electric vehicle charging","ev charging stations","home charging"],"questions_to_answer":["How long does it take to charge an electric car?","What is the cost of charging an EV?"],"recommended_internal_links":5,"schema_type":"Article","cluster_id":0,"intent_type":"informational","content_type":"pillar"}
```

**You can:**
- Import into Excel/Google Sheets
- Parse with Python/PHP
- Feed to content writers
- Use in your content pipeline

### 9.2 Download Information Architecture

Click **"Download"** next to IA JSON.

File: `ia.json`

**Complete topical map:**
```json
{
  "job_id": "abc-123-def",
  "mode": "GREENFIELD",
  "seed_keyword": "electric vehicle charging",
  "total_queries": 247,
  "n_clusters": 8,
  "clusters": [
    {
      "cluster_id": 0,
      "cluster_name": "EV Charging Infrastructure",
      "representative_query": "electric vehicle charging stations",
      "size": 42,
      "intent_type": "informational",
      "content_type": "pillar",
      "queries": [
        "electric vehicle charging stations",
        "types of ev charging",
        "home charging installation",
        "..."
      ]
    }
  ]
}
```

**This is your complete topical map!**

---

## Step 10: Check Quota Tracking

### 10.1 View Updated Quota Widget

After job completes, the widget should update:

```
┌─────────────────────────────┐
│ Monthly Budget              │
│ $0.02 / $10.00 (0.2%)       │
│ ▓░░░░░░░░░░░░░░░░░░░        │
└─────────────────────────────┘

┌─────────────────────────────┐
│ Jobs This Month             │
│ 1 / 100 (1%)                │
│ ▓░░░░░░░░░░░░░░░░░░░        │
└─────────────────────────────┘

┌─────────────────────────────┐
│ Success Rate                │
│ 100%                        │
│ ▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓        │
└─────────────────────────────┘
```

---

## Troubleshooting

### Issue: "TI Jobs" not visible in Filament sidebar

**Fix:**
```bash
./php8.2 artisan filament:clear-cached-components
./php8.2 artisan optimize:clear
```

### Issue: Job stays in QUEUED status

**Check:**
```bash
# Is worker running?
docker-compose ps ti-worker

# Check worker logs
docker-compose logs ti-worker

# Restart worker if needed
docker-compose restart ti-worker
```

### Issue: Job fails with "DataForSEO authentication failed"

**Fix:**
```bash
# Test credentials directly
curl -u "your_login:your_password" https://api.dataforseo.com/v3/test

# If fails, update ti-service/.env with correct credentials
# Then restart services
docker-compose restart
```

### Issue: Webhook not received

**Check:**
```bash
# Is Laravel running?
curl http://localhost:8000/health

# Check Laravel logs
tail -f storage/logs/laravel.log | grep "TI Webhook"

# Verify webhook URL in ti-service/.env
grep LARAVEL_WEBHOOK_URL ti-service/.env
# Should be: http://host.docker.internal:8000/webhooks/ti
```

### Issue: Can't see PageSpecs in UI

**This is expected** - The current Filament implementation shows:
- Job status
- Summary stats
- Downloadable artifacts

**To see visual PageSpecs**, you need to download the JSONL file.

**Enhancement needed**: Create a `TIPageBriefResource` in Filament to display PageSpecs visually.

---

## What You'll Get

After completing this test, you'll have:

✅ **Working TI Service** (5 Docker containers running)
✅ **Functional Filament UI** (create jobs, monitor status)
✅ **Real-time Updates** (10-second polling)
✅ **Complete Topical Maps** (8 clusters from ~250 queries)
✅ **Detailed PageSpecs** (18 content briefs with H1/H2/H3)
✅ **Cost Tracking** (quota widget, cost breakdown)
✅ **Downloadable Artifacts** (JSON, JSONL files)

---

## Next Steps After Testing

1. **Test with different keywords** - Try commercial, informational, transactional
2. **Adjust clustering** - Change `minClusterSize` (6, 8, 10)
3. **Increase PAA depth** - Try depth 2 for more queries (costs more)
4. **Add visual PageSpec display** - Create dedicated Filament resource
5. **Export to Google Sheets** - Automate content brief distribution

---

## Summary Checklist

- [ ] TI service .env configured
- [ ] Laravel .env configured
- [ ] Docker services running
- [ ] Health check passes
- [ ] Filament UI accessible
- [ ] First job created
- [ ] Job completes successfully
- [ ] Results visible in UI
- [ ] Artifacts downloadable
- [ ] Quota tracking works

---

**Time to complete**: ~20 minutes (plus 3-5 min job processing)

**Ready to start?** Let's begin with Step 1!
