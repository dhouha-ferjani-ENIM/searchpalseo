# SearchPal Deployment Guide

This guide covers deploying the complete SearchPal stack using Docker Compose.

## Architecture

The application consists of the following services:

- **Laravel App**: Main web application (PHP 8.2 + Laravel)
- **TI Service**: FastAPI microservice for text intelligence
- **PostgreSQL**: Database with pgvector extension
- **Redis**: Cache and queue backend
- **MinIO**: S3-compatible object storage
- **Celery Worker**: Background task processor
- **Celery Beat**: Task scheduler
- **Nginx**: Web server
- **Supervisor**: Process manager

## Prerequisites

- Docker 20.10+
- Docker Compose 2.0+
- At least 4GB RAM
- 20GB disk space

## Quick Start

### 1. Clone the repository

```bash
git clone <your-repo-url>
cd SearchPal
```

### 2. Set up environment variables

```bash
cp .env.production.example .env
```

Edit `.env` and update the following:

- `APP_KEY`: Generate with `php artisan key:generate` or use a random 32-character string
- `APP_URL`: Your domain (e.g., https://searchpal.yourdomain.com)
- `DB_PASSWORD`: Strong database password
- `REDIS_PASSWORD`: Strong Redis password
- `MINIO_ROOT_USER`: MinIO admin username
- `MINIO_ROOT_PASSWORD`: Strong MinIO password
- `DATAFORSEO_LOGIN`: Your DataForSEO login
- `DATAFORSEO_PASSWORD`: Your DataForSEO password
- `OPENAI_API_KEY`: Your OpenAI API key

### 3. Build and start the services

```bash
docker-compose up -d --build
```

This will:
- Build the Laravel app and TI service Docker images
- Download and start all required services
- Set up the network and volumes

### 4. Initialize the application

```bash
# Run Laravel migrations
docker-compose exec app php artisan migrate --force

# Create MinIO bucket
docker-compose exec app php artisan storage:link

# (Optional) Seed the database
docker-compose exec app php artisan db:seed --force
```

### 5. Verify deployment

Check that all services are running:

```bash
docker-compose ps
```

All services should show status "Up" or "Up (healthy)".

Access the application:
- Web App: http://localhost (or your configured domain)
- TI Service: http://localhost:8000/docs
- MinIO Console: http://localhost:9001

## Service Ports

By default, the following ports are exposed:

- `80`: Laravel application (nginx)
- `8000`: TI Service API
- `5432`: PostgreSQL
- `6379`: Redis
- `9000`: MinIO API
- `9001`: MinIO Console

You can customize these in your `.env` file.

## Updating the Application

To update to a new version:

```bash
# Pull latest changes
git pull

# Rebuild and restart services
docker-compose up -d --build

# Run migrations if needed
docker-compose exec app php artisan migrate --force

# Clear caches
docker-compose exec app php artisan optimize:clear
docker-compose exec app php artisan optimize
```

## Monitoring

### View logs

```bash
# All services
docker-compose logs -f

# Specific service
docker-compose logs -f app
docker-compose logs -f ti-service
docker-compose logs -f celery-worker
```

### Check service health

```bash
# Laravel app
curl http://localhost/api/health

# TI Service
curl http://localhost:8000/health
```

## Backup and Restore

### Database Backup

```bash
# Create backup
docker-compose exec postgres pg_dump -U searchpal searchpal > backup_$(date +%Y%m%d).sql

# Restore backup
docker-compose exec -T postgres psql -U searchpal searchpal < backup_20240101.sql
```

### Volume Backup

```bash
# Stop services
docker-compose down

# Backup volumes
docker run --rm -v searchpal_postgres_data:/data -v $(pwd):/backup ubuntu tar czf /backup/postgres_data.tar.gz /data
docker run --rm -v searchpal_minio_data:/data -v $(pwd):/backup ubuntu tar czf /backup/minio_data.tar.gz /data

# Start services
docker-compose up -d
```

## Scaling

### Scale Celery Workers

```bash
docker-compose up -d --scale celery-worker=4
```

### Scale Laravel Queue Workers

Edit `docker/supervisor/supervisord.conf` and change `numprocs` for the `laravel-queue` program, then rebuild:

```bash
docker-compose up -d --build app
```

## Troubleshooting

### Services won't start

Check logs:
```bash
docker-compose logs
```

### Database connection issues

Ensure PostgreSQL is healthy:
```bash
docker-compose exec postgres pg_isready -U searchpal
```

### Permission issues

Fix storage permissions:
```bash
docker-compose exec app chown -R www-data:www-data /var/www/html/storage
docker-compose exec app chmod -R 755 /var/www/html/storage
```

### Out of memory

Increase Docker memory allocation in Docker Desktop settings or add swap space on Linux.

### Clear all data and restart

```bash
docker-compose down -v
docker-compose up -d --build
# Re-run initialization steps
```

## Production Recommendations

1. **Use environment-specific configs**: Don't use default passwords
2. **Enable HTTPS**: Use a reverse proxy (Traefik, nginx) with SSL certificates
3. **Set up monitoring**: Use tools like Prometheus, Grafana, or cloud monitoring
4. **Regular backups**: Automate database and volume backups
5. **Resource limits**: Set CPU and memory limits in docker-compose.yml
6. **Log aggregation**: Use a centralized logging solution
7. **Security scanning**: Regularly scan images for vulnerabilities

## Deploying to Coolify

If you're using Coolify for deployment:

1. Push your code to a Git repository
2. In Coolify, create a new "Docker Compose" service
3. Point it to your repository
4. Coolify will automatically detect `docker-compose.yml`
5. Set environment variables in Coolify's UI
6. Deploy!

Coolify will handle:
- Building images
- Managing services
- SSL certificates
- Zero-downtime deployments

## Support

For issues or questions:
- Check logs: `docker-compose logs`
- Review this documentation
- Check the main README.md
- Open an issue on the repository
