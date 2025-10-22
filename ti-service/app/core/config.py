"""Application configuration"""
from pydantic_settings import BaseSettings
from functools import lru_cache


class Settings(BaseSettings):
    """Application settings loaded from environment variables"""

    # Application
    app_name: str = "Topical Intelligence Service"
    version: str = "1.0.0"
    environment: str = "development"
    log_level: str = "INFO"

    # Database
    database_url: str

    # Redis
    redis_url: str

    # S3 Storage
    s3_endpoint: str
    s3_access_key: str
    s3_secret_key: str
    s3_bucket: str = "ti-artifacts"

    # API Security
    api_key: str
    webhook_secret: str

    # DataForSEO
    dataforseo_login: str
    dataforseo_password: str
    dataforseo_api_url: str = "https://api.dataforseo.com"

    # Laravel
    laravel_webhook_url: str

    # Model settings
    embedding_model: str = "sentence-transformers/paraphrase-multilingual-mpnet-base-v2"
    embedding_dimension: int = 768

    # Clustering settings
    hdbscan_min_cluster_size: int = 6
    hdbscan_min_samples: int = 3

    class Config:
        env_file = ".env"
        case_sensitive = False


@lru_cache()
def get_settings() -> Settings:
    """Get cached settings instance"""
    return Settings()
