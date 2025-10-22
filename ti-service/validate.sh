#!/bin/bash

# TI Service Validation Script
# Checks that all required files are present and properly configured

set -e

echo "🔍 Validating TI Service Installation..."
echo ""

# Color codes
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Track validation status
ERRORS=0
WARNINGS=0

# Function to check file exists
check_file() {
    if [ -f "$1" ]; then
        echo -e "${GREEN}✓${NC} $1"
    else
        echo -e "${RED}✗${NC} $1 - MISSING"
        ((ERRORS++))
    fi
}

# Function to check directory exists
check_dir() {
    if [ -d "$1" ]; then
        echo -e "${GREEN}✓${NC} $1/"
    else
        echo -e "${RED}✗${NC} $1/ - MISSING"
        ((ERRORS++))
    fi
}

# Function to check .env variable
check_env_var() {
    if [ -f ".env" ]; then
        if grep -q "^$1=" .env && ! grep -q "^$1=your_" .env && ! grep -q "^$1=generate_" .env; then
            echo -e "${GREEN}✓${NC} $1 is configured"
        else
            echo -e "${YELLOW}⚠${NC} $1 needs configuration"
            ((WARNINGS++))
        fi
    fi
}

echo "📁 Checking Core Files..."
check_file "docker-compose.yml"
check_file "Dockerfile"
check_file "requirements.txt"
check_file ".env.example"
check_file "README.md"
check_file "IMPLEMENTATION_COMPLETE.md"
check_file "DEPLOYMENT_CHECKLIST.md"
check_file "QUICKSTART.md"
echo ""

echo "📁 Checking Application Structure..."
check_dir "app"
check_dir "app/core"
check_dir "app/models"
check_dir "app/services"
check_dir "app/workers"
check_dir "app/utils"
echo ""

echo "📄 Checking Core Application Files..."
check_file "app/__init__.py"
check_file "app/main.py"
check_file "app/core/__init__.py"
check_file "app/core/config.py"
check_file "app/models/__init__.py"
check_file "app/models/job.py"
echo ""

echo "📄 Checking Service Files..."
check_file "app/services/__init__.py"
check_file "app/services/dataforseo.py"
check_file "app/services/embeddings.py"
check_file "app/services/clustering.py"
check_file "app/services/pagespec.py"
check_file "app/services/storage.py"
echo ""

echo "📄 Checking Worker Files..."
check_file "app/workers/__init__.py"
check_file "app/workers/celery_app.py"
check_file "app/workers/tasks.py"
echo ""

echo "📄 Checking Utility Files..."
check_file "app/utils/__init__.py"
check_file "app/utils/webhook.py"
check_file "app/utils/cost.py"
echo ""

# Check .env configuration
if [ -f ".env" ]; then
    echo "⚙️  Checking Environment Configuration..."
    check_env_var "TI_API_KEY"
    check_env_var "TI_WEBHOOK_SECRET"
    check_env_var "DATAFORSEO_LOGIN"
    check_env_var "DATAFORSEO_PASSWORD"
    check_env_var "DATABASE_URL"
    check_env_var "REDIS_URL"
    check_env_var "S3_ENDPOINT"
    check_env_var "LARAVEL_WEBHOOK_URL"
    echo ""
else
    echo -e "${YELLOW}⚠${NC} .env file not found - copy from .env.example"
    ((WARNINGS++))
    echo ""
fi

# Check Python syntax
echo "🐍 Validating Python Syntax..."
if command -v python3 &> /dev/null; then
    for file in app/**/*.py; do
        if [ -f "$file" ]; then
            if python3 -m py_compile "$file" 2>/dev/null; then
                echo -e "${GREEN}✓${NC} $file"
            else
                echo -e "${RED}✗${NC} $file - SYNTAX ERROR"
                ((ERRORS++))
            fi
        fi
    done
else
    echo -e "${YELLOW}⚠${NC} Python3 not found - skipping syntax check"
    ((WARNINGS++))
fi
echo ""

# Check Docker
echo "🐳 Checking Docker..."
if command -v docker &> /dev/null; then
    echo -e "${GREEN}✓${NC} Docker is installed"

    if docker compose version &> /dev/null || docker-compose --version &> /dev/null; then
        echo -e "${GREEN}✓${NC} Docker Compose is installed"
    else
        echo -e "${RED}✗${NC} Docker Compose not found"
        ((ERRORS++))
    fi
else
    echo -e "${RED}✗${NC} Docker not found"
    ((ERRORS++))
fi
echo ""

# Summary
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
if [ $ERRORS -eq 0 ] && [ $WARNINGS -eq 0 ]; then
    echo -e "${GREEN}✅ All checks passed!${NC}"
    echo ""
    echo "Next steps:"
    echo "  1. Configure .env (if not done)"
    echo "  2. Run: docker-compose up -d"
    echo "  3. Test: curl http://localhost:8000/health"
    echo ""
    echo "See QUICKSTART.md for detailed instructions."
elif [ $ERRORS -eq 0 ]; then
    echo -e "${YELLOW}⚠ Validation passed with $WARNINGS warning(s)${NC}"
    echo ""
    echo "Please address the warnings above before deployment."
else
    echo -e "${RED}❌ Validation failed with $ERRORS error(s) and $WARNINGS warning(s)${NC}"
    echo ""
    echo "Please fix the errors above before proceeding."
    exit 1
fi
