#!/bin/bash

echo "========================================"
echo "SearchPal Infrastructure Health Check"
echo "========================================"
echo ""

all_healthy=true

# 1. Laravel SQLite
echo "[1/8] Laravel Database (SQLite)..."
if [ -f "database/database.sqlite" ]; then
    echo "  ✓ SQLite database exists"
else
    echo "  ✗ SQLite database NOT found"
    all_healthy=false
fi

# 2. Laravel HTTP
echo ""
echo "[2/8] Laravel HTTP Server..."
if curl -s -o /dev/null -w "%{http_code}" http://localhost:8001 | grep -q "^[2-3]"; then
    echo "  ✓ Laravel responding on http://localhost:8001"
else
    echo "  ✗ Laravel NOT responding on port 8001"
    all_healthy=false
fi

# 3. Redis
echo ""
echo "[3/8] Redis Cache/Queue..."
if redis-cli -h 127.0.0.1 -p 6379 ping 2>/dev/null | grep -q "PONG"; then
    keys=$(redis-cli -h 127.0.0.1 -p 6379 DBSIZE 2>/dev/null | grep -oP '\d+')
    echo "  ✓ Redis responding ($keys keys)"
else
    echo "  ✗ Redis NOT responding on port 6379"
    all_healthy=false
fi

# 4. Laravel Queue Worker
echo ""
echo "[4/8] Laravel Queue Worker..."
if ps aux | grep -v grep | grep -q "queue:work"; then
    echo "  ✓ Laravel queue worker running"
else
    echo "  ✗ Laravel queue worker NOT running"
    all_healthy=false
fi

# 5. TI Service FastAPI
echo ""
echo "[5/8] TI Service API..."
if curl -s http://localhost:8000/health 2>/dev/null | grep -q "ok"; then
    echo "  ✓ TI Service responding on http://localhost:8000"
else
    echo "  ✗ TI Service NOT responding on port 8000"
    all_healthy=false
fi

# 6. Celery Worker
echo ""
echo "[6/8] Celery Worker..."
if ps aux | grep -v grep | grep -q "celery.*worker"; then
    echo "  ✓ Celery worker running"
else
    echo "  ✗ Celery worker NOT running"
    all_healthy=false
fi

# 7. MinIO Storage
echo ""
echo "[7/8] MinIO Object Storage..."
if curl -s -o /dev/null -w "%{http_code}" http://localhost:9000/minio/health/live 2>/dev/null | grep -q "200"; then
    echo "  ✓ MinIO running on http://localhost:9000"
    echo "  ✓ MinIO Console: http://localhost:9001"
else
    echo "  ✗ MinIO NOT running on port 9000"
    all_healthy=false
fi

# 8. External APIs
echo ""
echo "[8/8] External API Configuration..."
if grep -q "DATAFORSEO_LOGIN=" .env 2>/dev/null; then
    echo "  ✓ DataForSEO credentials configured"
else
    echo "  ⚠ DataForSEO not configured"
fi

if grep -q "OPENAI_API_KEY=" .env 2>/dev/null; then
    echo "  ✓ OpenAI API key configured"
else
    echo "  ⚠ OpenAI API key not configured"
fi

# Summary
echo ""
echo "========================================"
echo "SUMMARY"
echo "========================================"

if [ "$all_healthy" = true ]; then
    echo ""
    echo "✓ ALL CRITICAL SERVICES ARE HEALTHY"
    echo "✓ System is ready for testing"
    echo ""
    exit 0
else
    echo ""
    echo "✗ SOME CRITICAL SERVICES ARE DOWN"
    echo "✗ Please start missing services before testing"
    echo ""
    exit 1
fi
