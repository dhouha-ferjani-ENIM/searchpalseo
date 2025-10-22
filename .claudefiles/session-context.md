# SearchPal TI Service - Current Session Context

## Project Overview
SearchPal is a multi-tenant Laravel application with a Topical Intelligence (TI) microservice for SEO analysis and content brief generation. The TI service is a Python FastAPI microservice running in Docker that processes keyword research jobs.

## Architecture
- **Laravel Application**: Running locally on port 8001 (PHP 8.2)
- **TI Microservice**: FastAPI + Celery worker in Docker on port 8000
- **Database**: PostgreSQL with pgvector in Docker (port 5433)
- **Redis**: Celery queue backend in Docker (port 6380)
- **MinIO**: S3-compatible storage for job artifacts in Docker (ports 9000-9001)
- **Multi-tenancy**: Using Stancl/tenancy with database-per-tenant

## What We've Built

### Job Orchestration Flow
1. User creates TI job through Filament UI (tenant panel at /app)
2. Laravel creates job record with UUID
3. Laravel sends job request to TI API with the same UUID
4. TI API queues job to Celery with that UUID
5. Celery worker processes job:
   - Fetches SERP data from DataForSEO (PAA, Related Searches)
   - Generates embeddings using sentence-transformers
   - Performs clustering (KMeans in demo mode)
   - Generates information architecture and page specifications
   - Uploads artifacts to MinIO
6. Worker sends webhook callbacks to Laravel with job updates
7. Laravel updates job status in database

### Key Files Created/Modified

#### Laravel Side
- `app/Models/TIJob.php` - Job model with UUID primary key, artifacts as JSON cast
- `app/Services/TopicalIntelligence/JobOrchestrator.php` - Creates jobs, sends to TI API with jobId
- `app/Services/TopicalIntelligence/TIClient.php` - HTTP client for TI API
- `app/Http/Controllers/TIWebhookController.php` - Receives webhook updates from TI service
- `app/Http/Controllers/TIArtifactController.php` - **CURRENT ISSUE** - Proxies artifact downloads from MinIO
- `app/Filament/App/Resources/TIJobResource.php` - Filament UI for viewing/managing jobs
- `routes/web.php` - Added webhook route and artifact download route
- `config/services.php` - Added TI service configuration

#### TI Service Side (Docker)
- `ti-service/app/main.py` - FastAPI endpoints, modified to accept jobId from Laravel
- `ti-service/app/models/job.py` - Added jobId field to CreateJobRequest model
- `ti-service/app/workers/tasks.py` - Celery task for processing jobs
- `ti-service/app/services/clustering.py` - Fixed to handle single-query edge case
- `ti-service/app/services/storage.py` - Fixed timedelta issue for MinIO presigned URLs
- `ti-service/docker-compose.simple.yml` - Updated to install all required packages

## Fixes Applied

### 1. Job ID Synchronization ✅
**Problem**: Laravel and TI service were generating different UUIDs for the same job
**Solution**:
- Added `jobId` field to `CreateJobRequest` Pydantic model
- Modified `JobOrchestrator.php` to send Laravel's job ID to TI API
- Modified `main.py` to use provided jobId instead of generating new UUID

### 2. Single Query Clustering ✅
**Problem**: Jobs failed when DataForSEO returned no results (only seed keyword available)
**Solution**: Added edge case handling in `clustering.py` for n_samples < 2

### 3. MinIO Presigned URLs ✅
**Problem**: Storage service failing with "int has no attribute total_seconds"
**Solution**: Changed `expires` parameter from int to `timedelta(seconds=expires_in)`

### 4. Missing Python Dependencies ✅
**Problem**: TI API container missing numpy, scikit-learn, sentence-transformers
**Solution**: Updated `docker-compose.simple.yml` to install all ML packages in ti-api service

### 5. TI Worker Package Installation ✅
**Problem**: Worker needed restart after code changes
**Solution**: Restarted worker after each clustering.py and storage.py fix

## Current Issue: Artifact Download 500 Error ❌

### Problem
- Artifacts section now displays with clickable markdown links ✅
- Download links point to `/ti-artifacts/{jobId}/{filename}` ✅
- Clicking links returns HTTP 500 error ❌

### Context
The artifact download flow:
1. User clicks link in Filament UI
2. Request goes to `TIArtifactController@download`
3. Controller should fetch file from MinIO at `http://localhost:9000/ti-artifacts/{jobId}/{filename}`
4. Controller streams file back to browser

### Likely Causes
1. **MinIO authentication**: MinIO bucket might require credentials
2. **MinIO bucket not created**: `ti-artifacts` bucket might not exist
3. **Files not uploaded**: Worker might not have successfully uploaded files to MinIO
4. **Network issue**: Laravel on host can't reach MinIO in Docker
5. **Controller error**: Bug in `TIArtifactController.php`

### Files to Check
- `/Users/houssamr/Projects/SearchPal/app/Http/Controllers/TIArtifactController.php` - Download controller
- MinIO bucket existence: `http://localhost:9001` (MinIO Console)
- Laravel logs: `storage/logs/laravel.log`
- Check if files exist in MinIO: `docker exec ti-minio ls /data/ti-artifacts/`

### Test Commands
```bash
# Check if MinIO is accessible from host
curl -I http://localhost:9000

# Check if bucket exists
curl http://localhost:9000/ti-artifacts/

# Try to download file directly from MinIO (will fail without auth)
curl http://localhost:9000/ti-artifacts/0199e3b8-78a0-7252-9b85-2fd8f6019f9e/ia.json

# Check Laravel logs
tail -50 /Users/houssamr/Projects/SearchPal/storage/logs/laravel.log
```

## DataForSEO Configuration
- Login: admin@otospex.com
- Password: a4837a8fce96df09
- Active sources: PAA (People Also Ask), Related Searches
- Autocomplete NOT available in subscription

## Environment
- MacOS (Darwin 24.5.0)
- PHP 8.2.29 (Homebrew)
- Docker Compose
- Working Directory: `/Users/houssamr/Projects/SearchPal`
- Laravel server: `http://localhost:8001`
- TI API: `http://localhost:8000`
- MinIO: `http://localhost:9000` (API), `http://localhost:9001` (Console)

## Recent Successful Job
- Job ID: `0199e3b8-78a0-7252-9b85-2fd8f6019f9e`
- Status: COMPLETE
- Clusters: 1
- Cost: $0.0012
- Artifacts in DB: iaJsonUrl, pagespecsJsonlUrl, clustersJsonUrl

## Next Steps for Debugging
1. Install Playwright MCP for UI testing
2. Check Laravel error logs for the 500 error details
3. Verify MinIO bucket exists and files were uploaded
4. Test direct MinIO access from host
5. Add error logging to `TIArtifactController.php`
6. Verify MinIO credentials are correct
