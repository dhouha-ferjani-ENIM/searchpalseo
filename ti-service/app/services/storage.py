"""S3/MinIO storage service"""
import json
import logging
from typing import Dict, Any, List
from datetime import timedelta
from minio import Minio
from minio.error import S3Error
from io import BytesIO

logger = logging.getLogger(__name__)


class StorageService:
    """Service for storing artifacts in S3-compatible storage"""

    def __init__(
        self,
        endpoint: str,
        access_key: str,
        secret_key: str,
        bucket: str,
        secure: bool = False
    ):
        """
        Initialize storage service

        Args:
            endpoint: S3 endpoint (e.g., localhost:9000)
            access_key: Access key
            secret_key: Secret key
            bucket: Bucket name
            secure: Use HTTPS (False for local MinIO)
        """
        # Remove http:// or https:// prefix if present
        endpoint = endpoint.replace('http://', '').replace('https://', '')

        self.client = Minio(
            endpoint,
            access_key=access_key,
            secret_key=secret_key,
            secure=secure
        )
        self.bucket = bucket
        self._ensure_bucket()

    def _ensure_bucket(self):
        """Ensure bucket exists, create if not"""
        try:
            if not self.client.bucket_exists(self.bucket):
                self.client.make_bucket(self.bucket)
                logger.info(f"Created bucket: {self.bucket}")
        except S3Error as e:
            logger.error(f"Error ensuring bucket exists: {e}")

    def upload_json(self, job_id: str, filename: str, data: Dict[str, Any]) -> str:
        """
        Upload JSON data

        Args:
            job_id: Job ID (used as prefix)
            filename: Filename (e.g., 'ia.json')
            data: Dictionary to serialize as JSON

        Returns:
            Object key
        """
        object_key = f"{job_id}/{filename}"
        json_bytes = json.dumps(data, indent=2).encode('utf-8')

        try:
            self.client.put_object(
                self.bucket,
                object_key,
                BytesIO(json_bytes),
                length=len(json_bytes),
                content_type='application/json'
            )
            logger.info(f"Uploaded {object_key}")
            return object_key
        except S3Error as e:
            logger.error(f"Error uploading {object_key}: {e}")
            raise

    def upload_csv(self, job_id: str, filename: str, csv_content: str) -> str:
        """
        Upload CSV data

        Args:
            job_id: Job ID (used as prefix)
            filename: Filename (e.g., 'internallinks.csv')
            csv_content: CSV content as string

        Returns:
            Object key
        """
        object_key = f"{job_id}/{filename}"
        csv_bytes = csv_content.encode('utf-8')

        try:
            self.client.put_object(
                self.bucket,
                object_key,
                BytesIO(csv_bytes),
                length=len(csv_bytes),
                content_type='text/csv'
            )
            logger.info(f"Uploaded {object_key}")
            return object_key
        except S3Error as e:
            logger.error(f"Error uploading {object_key}: {e}")
            raise

    def get_presigned_url(self, object_key: str, expires_in: int = 3600) -> str:
        """
        Generate presigned URL for downloading

        Args:
            object_key: S3 object key
            expires_in: URL expiration in seconds (default 1 hour)

        Returns:
            Presigned URL
        """
        try:
            url = self.client.presigned_get_object(
                self.bucket,
                object_key,
                expires=timedelta(seconds=expires_in)
            )
            return url
        except S3Error as e:
            logger.error(f"Error generating presigned URL for {object_key}: {e}")
            raise

    def upload_artifacts(
        self,
        job_id: str,
        ia_data: Dict,
        pagespecs: List[Dict],
        clusters: List[Dict]
    ) -> Dict[str, str]:
        """
        Upload all job artifacts

        Args:
            job_id: Job ID
            ia_data: Information architecture data
            pagespecs: List of page specifications
            clusters: List of clusters

        Returns:
            Dictionary with presigned URLs for each artifact
        """
        # Upload IA JSON
        self.upload_json(job_id, 'ia.json', ia_data)

        # Upload pagespecs as JSONL
        pagespecs_jsonl = '\n'.join([json.dumps(spec) for spec in pagespecs])
        self.upload_csv(job_id, 'pagespecs.jsonl', pagespecs_jsonl)

        # Upload clusters JSON (for reference)
        self.upload_json(job_id, 'clusters.json', {'clusters': clusters})

        # Generate presigned URLs
        urls = {
            'iaJsonUrl': self.get_presigned_url(f"{job_id}/ia.json"),
            'pagespecsJsonlUrl': self.get_presigned_url(f"{job_id}/pagespecs.jsonl"),
            'clustersJsonUrl': self.get_presigned_url(f"{job_id}/clusters.json"),
        }

        logger.info(f"Uploaded all artifacts for job {job_id}")
        return urls
