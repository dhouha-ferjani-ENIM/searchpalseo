# Simplified Docker Setup (No ML Compilation Required)

## What's Different

This simplified setup uses:
- ✅ Pre-built official Docker images (no compilation)
- ✅ All infrastructure services (PostgreSQL, Redis, MinIO)
- ✅ FastAPI application
- ⚠️ **Simplified worker** (installs packages at runtime)
- ⚠️ **ML libraries** will be installed when first job runs (takes 2-3 minutes)

## Quick Start

### Step 1: Stop Previous Containers (if any)

```bash
cd /Users/houssamr/Projects/SearchPal/ti-service
docker-compose down
```

### Step 2: Start Simplified Stack

```bash
docker-compose -f docker-compose.simple.yml up -d
```

**This will:**
- Pull official images (much faster, no compilation)
- Start all 5 services
- Install minimal Python packages
- Ready in ~2 minutes

### Step 3: Check Services

```bash
docker-compose -f docker-compose.simple.yml ps
```

**Expected output:**
```
NAME        STATUS       PORTS
ti-api      Up           0.0.0.0:8000->8000/tcp
ti-db       Up (healthy) 0.0.0.0:5433->5432/tcp
ti-minio    Up (healthy) 0.0.0.0:9000-9001->9000-9001/tcp
ti-redis    Up (healthy) 0.0.0.0:6380->6379/tcp
ti-worker   Up
```

### Step 4: Test API

```bash
curl http://localhost:8000/health
```

**Expected:** `{"status":"healthy","version":"1.0.0"}`

### Step 5: Install ML Libraries (First Time Only)

The first job will trigger installation of ML libraries. To pre-install them:

```bash
docker-compose -f docker-compose.simple.yml exec ti-worker pip install --no-cache-dir \
  sentence-transformers==2.3.1 \
  scikit-learn==1.4.0 \
  hdbscan \
  numpy \
  scipy
```

**This takes 2-3 minutes** but only needs to be done once.

## What Works

- ✅ Full FastAPI application
- ✅ Job creation through Filament
- ✅ Real-time status updates
- ✅ DataForSEO integration
- ✅ Webhook delivery
- ✅ Cost tracking
- ✅ Artifact storage

## What's Different

- ⚠️ ML libraries installed at runtime (not baked into image)
- ⚠️ First job will be slower (installing dependencies)
- ⚠️ Subsequent jobs run at full speed

## Commands

```bash
# Start services
docker-compose -f docker-compose.simple.yml up -d

# Stop services
docker-compose -f docker-compose.simple.yml down

# View logs
docker-compose -f docker-compose.simple.yml logs -f ti-worker

# Restart worker
docker-compose -f docker-compose.simple.yml restart ti-worker

# Check status
docker-compose -f docker-compose.simple.yml ps
```

## Troubleshooting

### Issue: Worker keeps restarting

**Check logs:**
```bash
docker-compose -f docker-compose.simple.yml logs ti-worker
```

**Fix:** Worker is installing packages. Wait 30 seconds and check again.

### Issue: ImportError when running job

**Install ML packages:**
```bash
docker-compose -f docker-compose.simple.yml exec ti-worker pip install sentence-transformers scikit-learn hdbscan numpy scipy
```

## Ready to Test!

Once services show "Up" status, proceed to:
1. Open Filament: `http://your-app.test/admin/ti-jobs`
2. Create new job
3. Monitor progress
4. Download results

---

**Advantage:** No compilation issues, fast startup, ready to test!
