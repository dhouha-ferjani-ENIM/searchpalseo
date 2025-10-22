# Topical Intelligence Microservice

FastAPI-based microservice for SEO topical analysis and content brief generation.

## 🚀 Quick Start

### Prerequisites
- Docker & Docker Compose
- Python 3.11+ (for local development)
- DataForSEO API credentials

### Setup

1. **Copy environment file**
```bash
cp .env.example .env
```

2. **Configure .env**
```env
TI_API_KEY=your_generated_32_char_key
TI_WEBHOOK_SECRET=your_generated_64_char_secret
DATAFORSEO_LOGIN=your_dataforseo_login
DATAFORSEO_PASSWORD=your_dataforseo_password
LARAVEL_WEBHOOK_URL=http://host.docker.internal:8000/webhooks/ti
```

3. **Start services**
```bash
docker-compose up -d
```

4. **Check health**
```bash
curl http://localhost:8000/health
```

## 📁 Project Structure

```
ti-service/
├── app/
│   ├── api/            # API endpoints (future modules)
│   ├── core/           # Configuration and settings
│   ├── models/         # Pydantic models
│   ├── services/       # Business logic (DataForSEO, embeddings, etc.)
│   ├── workers/        # Celery tasks
│   ├── utils/          # Utility functions
│   └── main.py         # FastAPI application
├── tests/              # Unit and integration tests
├── data/               # Data storage (models, cache)
├── docker-compose.yml  # Docker services configuration
├── Dockerfile          # Container image
├── requirements.txt    # Python dependencies
└── README.md          # This file
```

## 🔧 Services

### FastAPI (Port 8000)
- REST API for job management
- Authentication via API key
- Swagger docs at `/docs`

### Celery Worker
- Asynchronous job processing
- SERP data collection
- NLP analysis and clustering
- PageSpec generation

### PostgreSQL + pgvector (Port 5433)
- Job metadata storage
- Vector embeddings storage
- Query: `psql -h localhost -p 5433 -U tiuser -d ti_db`

### Redis (Port 6380)
- Celery task queue
- Result backend

### MinIO (Ports 9000, 9001)
- S3-compatible object storage
- Artifact storage (JSON, CSV files)
- Console: http://localhost:9001
- Credentials: minioadmin/minioadmin

## 📡 API Endpoints

### `POST /v1/jobs`
Create a new TI job

**Request:**
```json
{
  "mode": "GREENFIELD",
  "seed": {
    "text": "electric vehicle charging",
    "locale": "en-US",
    "geo": "US"
  },
  "options": {
    "sources": ["paa", "related", "autocomplete"],
    "paaDepth": 2
  },
  "callbackUrl": "http://your-app.com/webhooks/ti"
}
```

**Response:**
```json
{
  "jobId": "550e8400-e29b-41d4-a716-446655440000",
  "status": "QUEUED"
}
```

### `GET /v1/jobs/{job_id}`
Get job status

**Response:**
```json
{
  "jobId": "550e8400-e29b-41d4-a716-446655440000",
  "mode": "GREENFIELD",
  "status": "COMPLETE",
  "summary": {
    "clusters": 7,
    "pagesNew": 18,
    "pagesRewrite": 0,
    "cannibalizedQueries": 0
  },
  "cost": 0.023
}
```

### `GET /v1/jobs/{job_id}/artifacts`
Get signed URLs for downloading artifacts

## 🔔 Webhook

When a job completes, the service sends a POST request to the `callbackUrl`:

**Payload:**
```json
{
  "event": "job.completed",
  "jobId": "550e8400-e29b-41d4-a716-446655440000",
  "mode": "GREENFIELD",
  "status": "COMPLETE",
  "summary": {
    "clusters": 7,
    "pagesNew": 18
  },
  "artifacts": {
    "iaJsonUrl": "https://s3.../ia.json",
    "pagespecsJsonlUrl": "https://s3.../pagespecs.jsonl"
  },
  "cost": 0.023
}
```

**Signature:** `X-TI-Signature: sha256=<hmac>`

## 🧪 Development

### Local Development (without Docker)

1. **Install dependencies**
```bash
pip install -r requirements.txt
```

2. **Start PostgreSQL and Redis**
```bash
docker-compose up -d ti-db ti-redis ti-minio
```

3. **Run FastAPI**
```bash
uvicorn app.main:app --reload
```

4. **Run Celery worker**
```bash
celery -A app.workers.celery_app worker --loglevel=info
```

### Testing
```bash
pytest tests/
```

## 📊 Workflow

1. **Job Creation** → API receives request, generates UUID
2. **Enqueue** → Job sent to Celery queue
3. **Data Collection** → Worker fetches SERP, PAA, related searches via DataForSEO
4. **NLP Processing** → Generate embeddings with sentence-transformers
5. **Clustering** → HDBSCAN groups semantically similar queries
6. **PageSpec Generation** → AI creates content briefs with H1/H2/H3 structure
7. **Artifact Export** → Save JSON/CSV to S3
8. **Webhook** → Send completion notification to Laravel

## 🔐 Security

- API key authentication (Bearer token)
- HMAC-SHA256 webhook signatures
- Environment variable configuration
- No sensitive data in logs

## 📈 Monitoring

### Celery Task Monitor
```bash
celery -A app.workers.celery_app flower
```

### Logs
```bash
docker-compose logs -f ti-worker
```

## 🛠️ Configuration

All configuration via environment variables (see `.env.example`).

Key settings:
- `TI_API_KEY`: API authentication
- `TI_WEBHOOK_SECRET`: Webhook signing
- `DATAFORSEO_LOGIN/PASSWORD`: DataForSEO credentials
- `EMBEDDING_MODEL`: Sentence transformer model
- `HDBSCAN_MIN_CLUSTER_SIZE`: Minimum queries per cluster

## 📚 Dependencies

- **FastAPI**: Web framework
- **Celery**: Task queue
- **Sentence-Transformers**: Embeddings
- **HDBSCAN**: Clustering
- **Trafilatura**: Web scraping
- **SQLAlchemy + pgvector**: Database
- **MinIO**: Object storage

## 🚢 Deployment

### Production Checklist
- [ ] Set strong API keys
- [ ] Configure HTTPS/TLS
- [ ] Set up monitoring (Sentry, DataDog)
- [ ] Enable log aggregation
- [ ] Configure backup for PostgreSQL
- [ ] Set resource limits in Docker Compose
- [ ] Use production-grade S3 (AWS/Wasabi)

### Docker Compose Production
```bash
docker-compose -f docker-compose.yml -f docker-compose.prod.yml up -d
```

## 📝 Status

**Current:** Core structure complete
**Pending:**
- Celery task implementation
- DataForSEO client
- Embeddings service
- Clustering service
- PageSpec generation
- S3 artifact upload
- Webhook sender

## 🤝 Integration with Laravel

1. Laravel sends job creation request
2. TI service processes asynchronously
3. On completion, webhook sent to Laravel
4. Laravel verifies HMAC signature
5. Laravel updates job status and stores results

See Laravel integration docs in `../TI_LARAVEL_COMPLETE.md`

## 📧 Support

For issues or questions, see project documentation.

---

**Version:** 1.0.0
**Last Updated:** 2025-10-13
