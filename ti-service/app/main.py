"""FastAPI application entry point"""
from fastapi import FastAPI, Depends, HTTPException, Security, status
from fastapi.security.api_key import APIKeyHeader
from fastapi.middleware.cors import CORSMiddleware
import uuid

from app.core.config import get_settings, Settings
from app.models.job import (
    CreateJobRequest,
    CreateJobResponse,
    JobStatusResponse,
    JobStatus,
)
from app.workers.celery_app import celery_app
from app.workers.tasks import process_ti_job

# Initialize FastAPI app
app = FastAPI(
    title="Topical Intelligence Service",
    description="Microservice for SEO topical analysis and content brief generation",
    version="1.0.0",
)

# CORS middleware
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],  # Configure appropriately for production
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# API Key security
api_key_header = APIKeyHeader(name="Authorization", auto_error=False)


async def verify_api_key(
    api_key: str = Security(api_key_header),
    settings: Settings = Depends(get_settings)
):
    """Verify API key from Authorization header"""
    if not api_key:
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="Missing API key"
        )

    # Remove "Bearer " prefix if present
    token = api_key.replace("Bearer ", "")

    if token != settings.api_key:
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="Invalid API key"
        )

    return token


@app.get("/")
async def root():
    """Health check endpoint"""
    return {
        "status": "healthy",
        "service": "Topical Intelligence",
        "version": "1.0.0"
    }


@app.get("/health")
async def health():
    """Detailed health check"""
    return {
        "status": "healthy",
        "celery": celery_app.control.inspect().active() is not None,
    }


@app.get("/version")
async def version():
    """Get service version"""
    return {
        "version": "1.0.0",
        "embedding_model": "paraphrase-multilingual-mpnet-base-v2",
        "embedding_dimension": 768,
    }


@app.post("/v1/jobs", response_model=CreateJobResponse)
async def create_job(
    job_request: CreateJobRequest,
    api_key: str = Depends(verify_api_key)
):
    """
    Create a new topical intelligence job

    - **mode**: GREENFIELD (keyword research) or BROWNFIELD (website audit)
    - **seed**: Seed keyword and locale configuration
    - **domain**: Target domain (required for BROWNFIELD)
    - **options**: Job execution options (data sources, PAA depth, etc.)
    - **callbackUrl**: Webhook URL to receive job completion notification
    """
    # Use provided job ID or generate a new one
    job_data = job_request.dict()
    job_id = job_data.get('jobId') or str(uuid.uuid4())

    # Enqueue job to Celery
    task = process_ti_job.apply_async(
        args=[job_id, job_data],
        task_id=job_id
    )

    return CreateJobResponse(
        jobId=job_id,
        status=JobStatus.QUEUED
    )


@app.get("/v1/jobs/{job_id}", response_model=JobStatusResponse)
async def get_job_status(
    job_id: str,
    api_key: str = Depends(verify_api_key)
):
    """
    Get job status and results

    Returns the current status of the job along with results if completed.
    """
    # Get task result from Celery
    task = celery_app.AsyncResult(job_id)

    # Map Celery state to our JobStatus
    status_map = {
        "PENDING": JobStatus.QUEUED,
        "STARTED": JobStatus.RUNNING,
        "SUCCESS": JobStatus.COMPLETE,
        "FAILURE": JobStatus.FAILED,
    }

    job_status = status_map.get(task.state, JobStatus.QUEUED)

    response_data = {
        "jobId": job_id,
        "mode": "GREENFIELD",  # TODO: Store this in task metadata
        "status": job_status,
        "created_at": "2025-01-01T00:00:00Z",  # TODO: Get from database
    }

    # Add result data if available
    if task.state == "SUCCESS" and task.result:
        response_data.update(task.result)
    elif task.state == "FAILURE":
        response_data["error"] = str(task.info)

    return JobStatusResponse(**response_data)


@app.get("/v1/jobs/{job_id}/artifacts")
async def get_job_artifacts(
    job_id: str,
    api_key: str = Depends(verify_api_key)
):
    """
    Get signed URLs for job artifacts

    Returns pre-signed S3 URLs for downloading job output files:
    - ia.json: Information architecture
    - pagespecs.jsonl: Page specifications
    - internallinks.csv: Internal linking recommendations
    - redirects.csv: Redirect suggestions
    """
    # TODO: Implement S3 presigned URL generation
    return {
        "jobId": job_id,
        "artifacts": {
            "iaJsonUrl": f"https://s3.example.com/{job_id}/ia.json",
            "pagespecsJsonlUrl": f"https://s3.example.com/{job_id}/pagespecs.jsonl",
            "internallinksCsvUrl": f"https://s3.example.com/{job_id}/internallinks.csv",
            "redirectsCsvUrl": f"https://s3.example.com/{job_id}/redirects.csv",
        }
    }


if __name__ == "__main__":
    import uvicorn
    uvicorn.run(app, host="0.0.0.0", port=8000)
