# TI Service Deployment Checklist

## Pre-Deployment Configuration

### 1. Generate Security Keys

```bash
# Generate TI_API_KEY (32 characters)
openssl rand -hex 16

# Generate TI_WEBHOOK_SECRET (64 characters)
openssl rand -hex 32
```

### 2. Configure Environment Variables

Copy `.env.example` to `.env`:
```bash
cd ti-service
cp .env.example .env
```

Edit `.env` and set:
- ✅ `TI_API_KEY` - Use generated key from step 1
- ✅ `TI_WEBHOOK_SECRET` - Use generated secret from step 1
- ✅ `DATAFORSEO_LOGIN` - Your DataForSEO account login
- ✅ `DATAFORSEO_PASSWORD` - Your DataForSEO account password
- ✅ `LARAVEL_WEBHOOK_URL` - Update to your Laravel domain

### 3. Update Laravel Configuration

In your Laravel `.env`:
```env
TI_SERVICE_URL=http://localhost:8000
TI_API_KEY=<same-as-ti-service>
TI_WEBHOOK_SECRET=<same-as-ti-service>
```

## Deployment Steps

### Option A: Local Development (Docker Compose)

```bash
# 1. Build and start all services
docker-compose up -d

# 2. Check all services are running
docker-compose ps

# Expected output:
# ti-api      running   0.0.0.0:8000->8000/tcp
# ti-worker   running
# ti-db       running   0.0.0.0:5433->5432/tcp
# ti-redis    running   0.0.0.0:6380->6379/tcp
# ti-minio    running   0.0.0.0:9000-9001->9000-9001/tcp

# 3. Check logs
docker-compose logs -f ti-api
docker-compose logs -f ti-worker

# 4. Test health endpoint
curl http://localhost:8000/health
# Expected: {"status":"healthy","version":"1.0.0"}
```

### Option B: Production Deployment

#### Prerequisites
- PostgreSQL 15+ with pgvector extension
- Redis 7+
- S3-compatible storage (AWS S3, DigitalOcean Spaces, or MinIO)

#### Steps

1. **Deploy PostgreSQL with pgvector**
```sql
CREATE DATABASE ti_db;
CREATE USER tiuser WITH PASSWORD 'your_secure_password';
GRANT ALL PRIVILEGES ON DATABASE ti_db TO tiuser;
\c ti_db
CREATE EXTENSION vector;
```

2. **Deploy Redis**
```bash
# Using managed service (recommended):
# - AWS ElastiCache
# - DigitalOcean Managed Redis
# - Redis Cloud
```

3. **Deploy S3 Storage**
- Create bucket: `ti-artifacts`
- Note credentials: access key, secret key, endpoint

4. **Deploy FastAPI Application**
```bash
# Using Docker
docker build -t ti-service:latest .
docker run -d \
  --name ti-api \
  -p 8000:8000 \
  --env-file .env \
  ti-service:latest

# Or using systemd service (see production guide)
```

5. **Deploy Celery Worker**
```bash
docker run -d \
  --name ti-worker \
  --env-file .env \
  ti-service:latest \
  celery -A app.workers.celery_app worker --loglevel=info
```

## Post-Deployment Verification

### 1. Health Check
```bash
curl https://your-domain.com/health
```

### 2. Test Job Creation
```bash
curl -X POST https://your-domain.com/v1/jobs \
  -H "Authorization: Bearer YOUR_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "mode": "GREENFIELD",
    "seed": {
      "text": "test query",
      "locale": "en-US",
      "geo": "US"
    },
    "options": {
      "sources": ["paa"],
      "paaDepth": 1
    },
    "callbackUrl": "https://your-laravel-app.com/webhooks/ti"
  }'
```

Expected response:
```json
{
  "jobId": "uuid-here",
  "status": "QUEUED"
}
```

### 3. Monitor Job Progress
```bash
# Watch worker logs
docker-compose logs -f ti-worker

# Or in production
tail -f /var/log/ti-worker.log
```

### 4. Verify Webhook Delivery

In Laravel:
```bash
tail -f storage/logs/laravel.log | grep "TI Webhook"
```

### 5. Check MinIO Storage

Open MinIO console:
- Local: http://localhost:9001
- Login: minioadmin/minioadmin
- Check bucket: `ti-artifacts`
- Verify job artifacts uploaded

## Laravel Integration Verification

### 1. Run Migrations
```bash
# Central migrations
./php8.2 artisan migrate

# Tenant migrations
./php8.2 artisan tenants:migrate
```

### 2. Create Test Job in Filament

1. Navigate to `Admin → TI Jobs`
2. Click "Create"
3. Fill form:
   - Mode: Greenfield
   - Seed Text: "electric vehicles"
   - Locale: en-US
   - Geo: United States
   - Sources: PAA, Related
   - PAA Depth: 1
4. Click "Create"
5. Watch status change: QUEUED → RUNNING → COMPLETE

### 3. Verify Quota Tracking

1. Check `Admin → TI Jobs` widget
2. Should show:
   - Monthly Budget: $X.XX / $10.00
   - Jobs This Month: 1 / 100
   - Success Rate: 100%

### 4. Download Artifacts

1. Click on completed job
2. Click "View Artifacts" tab
3. Download:
   - Information Architecture (JSON)
   - PageSpecs (JSONL)
   - Clusters (JSON)

## Troubleshooting

### Issue: Worker not processing jobs

**Check:**
```bash
docker-compose logs ti-worker
```

**Common causes:**
- Redis connection failed
- DataForSEO credentials invalid
- Model download failed

**Fix:**
```bash
docker-compose restart ti-worker
```

### Issue: Webhook not received in Laravel

**Check:**
1. Worker logs show "Sending webhook to..."
2. Laravel logs show "TI Webhook received"
3. Signature validation passes

**Debug:**
```bash
# Check Laravel can be reached from Docker
docker-compose exec ti-worker ping host.docker.internal

# Test webhook endpoint directly
curl -X POST http://host.docker.internal:8000/webhooks/ti \
  -H "Content-Type: application/json" \
  -d '{"test": "data"}'
```

**Fix:**
- Ensure `LARAVEL_WEBHOOK_URL` uses `host.docker.internal` for local dev
- Check Laravel route exists: `Route::post('/webhooks/ti', ...)`
- Verify webhook secret matches in both `.env` files

### Issue: DataForSEO authentication failed

**Check:**
```bash
# Test credentials
curl -u "your_login:your_password" \
  https://api.dataforseo.com/v3/test
```

**Fix:**
- Verify credentials in DataForSEO dashboard
- Check account has sufficient credits
- Update `.env` with correct credentials

### Issue: Model download fails

**Symptoms:**
```
Error loading model: sentence-transformers/paraphrase-multilingual-mpnet-base-v2
```

**Fix:**
```bash
# Pre-download model
docker-compose exec ti-worker python -c "
from sentence_transformers import SentenceTransformer
model = SentenceTransformer('sentence-transformers/paraphrase-multilingual-mpnet-base-v2')
print('Model downloaded successfully')
"
```

### Issue: MinIO connection refused

**Check:**
```bash
docker-compose ps ti-minio
```

**Fix:**
```bash
docker-compose restart ti-minio
docker-compose restart ti-api
docker-compose restart ti-worker
```

## Performance Optimization

### 1. Model Caching

The embedding model is cached in memory. For production:
- Ensure worker has at least 2GB RAM
- Model size: ~420MB
- First request takes ~30s (model load)
- Subsequent requests: instant

### 2. Redis Connection Pooling

Default Celery configuration uses connection pooling. For high load:
```python
# In celery_app.py
app.conf.broker_pool_limit = 10
```

### 3. Celery Concurrency

Adjust worker concurrency:
```bash
# Default: 1 worker
celery -A app.workers.celery_app worker --concurrency=4

# Or in docker-compose.yml
command: celery -A app.workers.celery_app worker --concurrency=4 --loglevel=info
```

### 4. Database Indexing

Ensure migrations created these indexes:
- `ti_jobs.status`
- `ti_jobs.created_at`
- `ti_topic_clusters.ti_job_id`
- `tenant_monthly_quotas(tenant_id, month)`

## Monitoring

### Key Metrics to Track

1. **Job Success Rate**
   - Target: >95%
   - Alert if: <90%

2. **Average Job Duration**
   - Expected: 2-5 minutes
   - Alert if: >10 minutes

3. **Cost Per Job**
   - Expected: $0.02-0.05
   - Alert if: >$0.10

4. **Queue Length**
   - Expected: 0-5 jobs
   - Alert if: >20 jobs

### Logging

**Application logs:**
```bash
docker-compose logs -f ti-api
docker-compose logs -f ti-worker
```

**Laravel logs:**
```bash
tail -f storage/logs/laravel.log | grep "TI"
```

**Celery flower (optional monitoring UI):**
```bash
pip install flower
celery -A app.workers.celery_app flower
# Visit http://localhost:5555
```

## Security Checklist

- [ ] Generated strong `TI_API_KEY` (32+ characters)
- [ ] Generated strong `TI_WEBHOOK_SECRET` (64+ characters)
- [ ] API key stored securely in both services
- [ ] Webhook signature validation enabled
- [ ] HTTPS enabled in production
- [ ] Database credentials secured
- [ ] S3 bucket access restricted
- [ ] DataForSEO credentials not exposed in logs
- [ ] Rate limiting configured (optional)
- [ ] CORS configured for API (if needed)

## Backup Strategy

### Database Backups
```bash
# PostgreSQL
pg_dump -U tiuser ti_db > ti_db_backup_$(date +%Y%m%d).sql

# Restore
psql -U tiuser ti_db < ti_db_backup_20251013.sql
```

### S3 Artifacts Backup
- Enable versioning on S3 bucket
- Set lifecycle policy: Delete after 90 days
- Or sync to backup bucket weekly

### Job Metadata Backup
- Tenant databases backed up daily
- Retain for 30 days minimum

## Cost Monitoring

### Expected Costs (per 100 jobs/month)

| Service | Cost |
|---------|------|
| DataForSEO | $2-5 |
| Embeddings | $0 (local) |
| Storage (S3) | $0.10 |
| Compute (Docker) | $5-10 |
| **Total** | **$7-15** |

### Cost Alerts

Set up alerts in Laravel:
```php
// In TenantMonthlyQuota model
protected static function boot() {
    parent::boot();

    static::updated(function ($quota) {
        if ($quota->status === 'warning') {
            // Send email to tenant admin
            Mail::to($quota->tenant->admin_email)
                ->send(new QuotaWarningMail($quota));
        }
    });
}
```

## Next Steps

Once deployment is verified:

1. **Run first production job** - Test with real keyword
2. **Review PageSpec quality** - Ensure H1/H2/H3 make sense
3. **Monitor costs** - Track first week spending
4. **Adjust clustering** - Tune `minClusterSize` if needed
5. **Optional enhancements:**
   - Wikipedia integration
   - Brownfield mode
   - Cannibalization detection
   - Internal linking automation

## Support Resources

- **Documentation**: `README.md`, `IMPLEMENTATION_COMPLETE.md`
- **FastAPI docs**: http://localhost:8000/docs
- **MinIO console**: http://localhost:9001
- **DataForSEO docs**: https://docs.dataforseo.com/
- **Filament docs**: https://filamentphp.com/docs

---

**Status**: ✅ Ready for Deployment

**Last Updated**: 2025-10-13
