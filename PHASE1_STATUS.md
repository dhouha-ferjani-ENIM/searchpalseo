# Phase 1: Configuration Complete ✅

## What's Been Done

### 1. ✅ TI Service Configuration
**File:** `/Users/houssamr/Projects/SearchPal/ti-service/.env`

**Generated Keys:**
- `TI_API_KEY`: `5be641171b822a2c9ac27e4fe99f5938`
- `TI_WEBHOOK_SECRET`: `0a953034df69a369e3d00d2a66a4cbd62a4ff7bea59a0fa7efb92ca7f512c9fb`

**DataForSEO:**
- Login: (from your .env.example)
- Password: (from your .env.example)

**Webhook URL:**
- `http://host.docker.internal:8000/webhooks/ti`

### 2. ✅ Laravel Configuration
**File:** `/Users/houssamr/Projects/SearchPal/.env`

**Added:**
```env
TI_SERVICE_URL=http://localhost:8000
TI_API_KEY=5be641171b822a2c9ac27e4fe99f5938
TI_WEBHOOK_SECRET=0a953034df69a369e3d00d2a66a4cbd62a4ff7bea59a0fa7efb92ca7f512c9fb
```

### 3. 🔄 Docker Services Starting
**Command:** `docker-compose up -d`

**Services:**
- `ti-api` - FastAPI application (port 8000)
- `ti-worker` - Celery worker
- `ti-db` - PostgreSQL + pgvector (port 5433)
- `ti-redis` - Redis (port 6380)
- `ti-minio` - MinIO S3 (ports 9000, 9001)

**Status:** Downloading images (first time setup, ~5-10 minutes)

---

## Next Steps (Once Services Are Running)

### Step 1: Verify Services (2 minutes)

```bash
cd ti-service

# Check all services are running
docker-compose ps

# Should show all 5 services as "Up"

# Test health endpoint
curl http://localhost:8000/health

# Expected: {"status":"healthy","version":"1.0.0"}
```

### Step 2: Access Filament UI (1 minute)

Open browser to: **http://your-laravel-app.test/admin/ti-jobs**

You should see:
- "TI Jobs" in sidebar
- "New TI Job" button
- Quota widget (showing $0.00 / $10.00)

### Step 3: Create Test Job (2 minutes)

Click "New TI Job" and fill:

**Required:**
- Mode: Greenfield
- Seed Text: "electric vehicle charging"
- Locale: en-US
- Country: United States

**Options:**
- Sources: PAA, Related (uncheck others for faster test)
- PAA Depth: 1
- Min Cluster Size: 6

Click "Create"

### Step 4: Monitor Progress (3-5 minutes)

Watch the table - it auto-refreshes every 10 seconds:

1. **QUEUED** (yellow) - Job created
2. **RUNNING** (blue) - Worker processing
3. **COMPLETE** (green) - Finished!

Or watch logs in terminal:
```bash
docker-compose logs -f ti-worker
```

### Step 5: Download Results (1 minute)

Once COMPLETE:
1. Click on the completed job
2. Scroll to "Artifacts" section
3. You'll see URLs for:
   - Information Architecture (JSON)
   - PageSpecs (JSONL)
   - Clusters (JSON)
4. Copy the PageSpecs URL
5. Paste in browser to download

### Step 6: Inspect PageSpecs (5 minutes)

Open `pagespecs.jsonl` in text editor.

**Each line is a PageSpec.** Example:

```json
{
  "primary_keyword": "electric vehicle charging stations",
  "h1_suggestion": "Electric Vehicle Charging Stations: Complete Guide",
  "h2_suggestions": [
    "Types of EV Charging Stations",
    "How to Find Charging Stations Near You",
    "Cost of Installing a Home Charging Station"
  ],
  "meta_title_suggestion": "EV Charging Stations Guide (2025)",
  "meta_description_suggestion": "Comprehensive guide to...",
  "estimated_word_count": 1500,
  "intent_type": "informational",
  "content_type": "pillar",
  "questions_to_answer": [
    "How long does it take to charge an electric car?",
    "What is the cost of charging an EV?"
  ],
  "entities_to_include": ["Tesla", "ChargePoint", "EVgo"]
}
```

**Evaluate:**
- ✅ Are H1/H2 suggestions useful for writers?
- ✅ Are clusters semantically coherent?
- ✅ Are entities relevant to the topic?
- ✅ Are questions valuable for content?
- ✅ Is intent classification accurate?

---

## Troubleshooting

### Services Not Starting

```bash
# Check logs
docker-compose logs

# Common issues:
# - Port conflicts (8000, 5433, 6380, 9000 already in use)
# - Docker not enough resources

# Fix: Stop conflicting services or adjust docker-compose.yml ports
```

### Health Check Fails

```bash
# Check API logs
docker-compose logs ti-api

# Common issues:
# - Database not ready
# - Redis not connected

# Fix: Wait 30 seconds and try again, or restart
docker-compose restart ti-api
```

### Job Stays QUEUED

```bash
# Check worker is running
docker-compose ps ti-worker

# Check worker logs
docker-compose logs ti-worker

# Fix: Restart worker
docker-compose restart ti-worker
```

### DataForSEO Auth Fails

```bash
# Test credentials directly
curl -u "your_login:your_password" https://api.dataforseo.com/v3/test

# If fails: Update .env with correct credentials
# Then restart
docker-compose restart
```

---

## What to Look For (Quality Evaluation)

### Good Signs ✅
- H1 suggestions are clear and actionable
- H2s cover different aspects of the topic
- Clusters group semantically related queries
- Entities are recognizable brands/concepts
- Questions are answerable in content
- Intent classification makes sense
- Word counts are reasonable (800-3000)

### Red Flags ❌
- H1/H2 suggestions are gibberish
- Clusters mix unrelated topics
- Entities are random words
- Questions are not real questions
- All queries in one giant cluster
- Word counts are extreme (<500 or >5000)

### Typical Results
- **Clusters:** 6-15 topic groups
- **Pages:** 15-30 content briefs
- **Cost:** $0.02-0.05 per job
- **Duration:** 2-5 minutes

---

## Phase 2 Preview

**Once you approve quality, I'll implement:**

1. **Modify TI Service Webhook** (15 min)
   - Send full PageSpecs + Clusters in webhook payload

2. **Update Laravel Webhook Handler** (30 min)
   - Parse and store PageSpecs in `ti_page_briefs` table
   - Parse and store Clusters in `ti_topic_clusters` table

3. **Create PageBriefs Table in Filament** (30 min)
   - Visual table showing all PageSpecs
   - Columns: Keyword, H1, Intent, Type, Word Count
   - Click to expand full details
   - Export to CSV button

4. **Add Download Buttons** (15 min)
   - Replace text with clickable download buttons
   - Direct download from Filament UI

**Total Time:** ~1.5 hours

**Result:** Full visual experience in Filament UI

---

## Current Status Summary

| Task | Status | Time |
|------|--------|------|
| Generate API keys | ✅ Done | 1 min |
| Configure TI .env | ✅ Done | 1 min |
| Configure Laravel .env | ✅ Done | 1 min |
| Start Docker services | 🔄 In Progress | 5-10 min |
| Verify health | ⏳ Pending | 2 min |
| Create test job | ⏳ Pending | 2 min |
| Monitor processing | ⏳ Pending | 3-5 min |
| Evaluate quality | ⏳ Pending | 5 min |
| **Total Phase 1** | **~25 min** | |

---

## Quick Commands

```bash
# Check service status
cd ti-service && docker-compose ps

# View worker logs (real-time)
docker-compose logs -f ti-worker

# Test API health
curl http://localhost:8000/health

# Stop all services
docker-compose down

# Restart services
docker-compose restart

# View all logs
docker-compose logs
```

---

**Next:** Wait for Docker images to finish downloading, then proceed with testing!
