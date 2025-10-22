# TI Service - Quick Start Guide

Get the Topical Intelligence service running in **5 minutes**.

## Prerequisites

- Docker and Docker Compose installed
- DataForSEO account credentials
- Laravel application configured

## Step 1: Configure Environment (2 minutes)

```bash
cd ti-service

# Copy environment template
cp .env.example .env

# Generate API keys
echo "TI_API_KEY=$(openssl rand -hex 16)" >> .env
echo "TI_WEBHOOK_SECRET=$(openssl rand -hex 32)" >> .env

# Edit .env and add your DataForSEO credentials
nano .env
```

**Required changes in `.env`:**
```env
DATAFORSEO_LOGIN=your_dataforseo_login
DATAFORSEO_PASSWORD=your_dataforseo_password
```

## Step 2: Start Services (1 minute)

```bash
# Build and start all containers
docker-compose up -d

# Verify all services are running
docker-compose ps
```

You should see 5 services running:
- ✅ `ti-api` (port 8000)
- ✅ `ti-worker`
- ✅ `ti-db` (port 5433)
- ✅ `ti-redis` (port 6380)
- ✅ `ti-minio` (ports 9000, 9001)

## Step 3: Test API (1 minute)

```bash
# Get your API key from .env
API_KEY=$(grep TI_API_KEY .env | cut -d '=' -f2)

# Test health endpoint
curl http://localhost:8000/health

# Expected response:
# {"status":"healthy","version":"1.0.0"}

# Test version endpoint
curl http://localhost:8000/version
```

## Step 4: Create Test Job (1 minute)

```bash
# Create a test job
curl -X POST http://localhost:8000/v1/jobs \
  -H "Authorization: Bearer $API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "mode": "GREENFIELD",
    "seed": {
      "text": "electric vehicles",
      "locale": "en-US",
      "geo": "United States"
    },
    "options": {
      "sources": ["paa", "related"],
      "paaDepth": 1
    },
    "callbackUrl": "http://host.docker.internal:8000/webhooks/ti"
  }'
```

**Expected response:**
```json
{
  "jobId": "550e8400-e29b-41d4-a716-446655440000",
  "status": "QUEUED",
  "estimatedCost": 0.0234
}
```

Save the `jobId` - you'll need it next!

## Step 5: Monitor Job Progress (<1 minute to check)

```bash
# Replace JOB_ID with the jobId from previous step
JOB_ID="550e8400-e29b-41d4-a716-446655440000"

# Check job status
curl http://localhost:8000/v1/jobs/$JOB_ID \
  -H "Authorization: Bearer $API_KEY"

# Watch worker logs in real-time
docker-compose logs -f ti-worker
```

**Expected log output:**
```
[INFO] Processing TI job 550e8400-e29b-41d4-a716-446655440000
[INFO] Step 1: Collecting queries for 'electric vehicles'
[INFO] Collected 247 unique queries
[INFO] Step 2: Generating embeddings
[INFO] Step 3: Clustering queries
[INFO] Created 8 topic clusters
[INFO] Step 4: Generating PageSpecs
[INFO] Generated 8 PageSpecs
[INFO] Step 5: Uploading artifacts
[INFO] Step 6: Sending completion webhook
[INFO] Job 550e8400-e29b-41d4-a716-446655440000 completed successfully. Cost: $0.0234
```

Job typically completes in **2-5 minutes**.

## Step 6: Retrieve Artifacts

```bash
# Get artifact URLs
curl http://localhost:8000/v1/jobs/$JOB_ID/artifacts \
  -H "Authorization: Bearer $API_KEY"
```

**Response:**
```json
{
  "artifacts": {
    "iaJsonUrl": "http://localhost:9000/ti-artifacts/550e8400.../ia.json?...",
    "pagespecsJsonlUrl": "http://localhost:9000/ti-artifacts/550e8400.../pagespecs.jsonl?...",
    "clustersJsonUrl": "http://localhost:9000/ti-artifacts/550e8400.../clusters.json?..."
  }
}
```

Download artifacts:
```bash
# Download Information Architecture
curl -o ia.json "PASTE_iaJsonUrl_HERE"

# Download PageSpecs
curl -o pagespecs.jsonl "PASTE_pagespecsJsonlUrl_HERE"

# Download Clusters
curl -o clusters.json "PASTE_clustersJsonUrl_HERE"
```

## View Artifacts in MinIO Console

1. Open: http://localhost:9001
2. Login: `minioadmin` / `minioadmin`
3. Navigate to: `ti-artifacts` bucket
4. Browse job folders
5. Download files directly

## Laravel Integration Test

### 1. Configure Laravel

In your Laravel `.env`:
```env
TI_SERVICE_URL=http://localhost:8000
TI_API_KEY=your_generated_api_key_from_ti_service_env
TI_WEBHOOK_SECRET=your_generated_secret_from_ti_service_env
```

### 2. Access Filament UI

1. Navigate to: `http://your-app.test/admin/ti-jobs`
2. Click **"New TI Job"**
3. Fill the form:
   - **Mode**: Greenfield
   - **Seed Text**: electric vehicles
   - **Locale**: en-US
   - **Country**: United States
   - **Sources**: PAA, Related
   - **PAA Depth**: 1
4. Click **"Create"**

### 3. Watch Real-Time Progress

The job table refreshes every 10 seconds automatically.

Status progression:
- 🟡 **QUEUED** (immediate)
- 🔵 **RUNNING** (within seconds)
- 🟢 **COMPLETE** (2-5 minutes)

### 4. View Results

1. Click on completed job
2. See summary:
   - **Clusters**: 8
   - **New Pages**: 18
   - **Cost**: $0.0234
3. Click **"View Artifacts"** tab
4. Download:
   - Information Architecture (JSON)
   - PageSpecs (JSONL)
   - Clusters (JSON)

### 5. Check Quota Widget

At the top of the TI Jobs page:
- **Monthly Budget**: $0.02 / $10.00 (0.2%)
- **Jobs This Month**: 1 / 100
- **Success Rate**: 100%

## Troubleshooting

### Services won't start

```bash
# Check logs
docker-compose logs

# Common issues:
# - Port conflicts (8000, 5433, 6380, 9000 already in use)
# - Docker not running

# Fix: Stop conflicting services or change ports in docker-compose.yml
```

### Job fails immediately

```bash
# Check worker logs
docker-compose logs ti-worker

# Common causes:
# - DataForSEO credentials invalid
# - Account has insufficient credits
# - Network connectivity issues

# Fix: Verify credentials at https://dataforseo.com/apis/test
```

### Webhook not received in Laravel

```bash
# Test Laravel is reachable from Docker
docker-compose exec ti-worker ping host.docker.internal

# Check Laravel logs
tail -f storage/logs/laravel.log | grep "TI Webhook"

# Common issues:
# - Laravel not running
# - Wrong webhook URL in .env
# - Webhook signature mismatch

# Fix: Ensure both .env files have matching TI_WEBHOOK_SECRET
```

### Model download takes forever

```bash
# First job downloads the ML model (~420MB)
# Subsequent jobs reuse cached model

# Monitor download:
docker-compose logs -f ti-worker

# Expected:
# "Downloading sentence-transformers/paraphrase-multilingual-mpnet-base-v2"
# Takes 1-3 minutes on first run
```

## Sample Output

### PageSpec Example

```json
{
  "primary_keyword": "electric vehicle charging stations",
  "secondary_keywords": [
    "types of ev charging",
    "home charging installation",
    "public charging networks"
  ],
  "page_type": "NEW",
  "h1_suggestion": "Electric Vehicle Charging Stations: Complete Guide",
  "h2_suggestions": [
    "Types of EV Charging Stations",
    "How to Find Charging Stations Near You",
    "Cost of Installing a Home Charging Station",
    "Level 1 vs Level 2 vs DC Fast Charging"
  ],
  "meta_title_suggestion": "EV Charging Stations Guide (2025)",
  "meta_description_suggestion": "Comprehensive guide to electric vehicle charging stations. Learn about types of ev charging, home charging installation, and more.",
  "estimated_word_count": 1500,
  "min_word_count": 1200,
  "max_word_count": 1800,
  "content_angle": "In-depth explanation with practical examples",
  "entities_to_include": [
    "Tesla",
    "ChargePoint",
    "EVgo",
    "Level 2"
  ],
  "semantic_keywords": [
    "electric vehicle charging",
    "ev charging stations",
    "home charging",
    "fast charging",
    "charging network"
  ],
  "questions_to_answer": [
    "How long does it take to charge an electric car?",
    "What is the cost of charging an EV?",
    "Can I install a charging station at home?",
    "What is Level 2 charging?"
  ],
  "recommended_internal_links": 5,
  "schema_type": "Article",
  "intent_type": "informational",
  "content_type": "pillar"
}
```

### Information Architecture Example

```json
{
  "job_id": "550e8400-e29b-41d4-a716-446655440000",
  "mode": "GREENFIELD",
  "seed_keyword": "electric vehicles",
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

## Next Steps

Now that everything works:

1. **Review PageSpec Quality**
   - Check if H1/H2/H3 suggestions make sense
   - Verify meta descriptions are SEO-friendly
   - Ensure word counts are appropriate

2. **Test Different Keywords**
   - Try commercial keywords: "buy electric cars"
   - Try question keywords: "how do electric cars work"
   - Try location keywords: "electric cars in california"

3. **Adjust Clustering**
   - Default `minClusterSize`: 6
   - Increase for fewer, larger clusters
   - Decrease for more, smaller clusters
   - Edit in job options: `"minClusterSize": 8`

4. **Monitor Costs**
   - Check DataForSEO account balance
   - Review quota widget in Filament
   - Typical cost: $0.02-0.05 per job
   - 100 jobs ≈ $2-5/month

5. **Optional Enhancements**
   - Increase PAA depth for more queries (costs more)
   - Add more sources: `"sources": ["paa", "related", "autocomplete"]`
   - Enable Wikipedia integration (future)
   - Set up Brownfield mode for existing websites

## Useful Commands

```bash
# View all logs
docker-compose logs -f

# Restart a service
docker-compose restart ti-worker

# Stop all services
docker-compose down

# Stop and remove volumes (clean slate)
docker-compose down -v

# Check service status
docker-compose ps

# Access MinIO console
open http://localhost:9001

# View API documentation
open http://localhost:8000/docs

# Execute command in worker
docker-compose exec ti-worker python -c "import sys; print(sys.version)"

# Check database
docker-compose exec ti-db psql -U tiuser -d ti_db -c "\dt"

# Check Redis
docker-compose exec ti-redis redis-cli ping
```

## Production Deployment

Once you're ready for production, see:
- `DEPLOYMENT_CHECKLIST.md` - Complete deployment guide
- `README.md` - Architecture and configuration details
- `IMPLEMENTATION_COMPLETE.md` - Full technical documentation

---

**You're all set!** 🎉

The TI service is now running and ready to generate topical intelligence for your SEO content strategy.

If you encounter any issues, check the troubleshooting section or review the logs.
