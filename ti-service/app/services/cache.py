"""Redis caching service for DataForSEO API calls"""
import redis
import json
import hashlib
from typing import Optional, Dict, Any
from datetime import datetime, timedelta
import logging

logger = logging.getLogger(__name__)


class CacheService:
    """Redis-based cache for DataForSEO API responses"""

    # TTL configurations (in days)
    TTL_SERP = 7
    TTL_PAA = 30
    TTL_AUTOCOMPLETE = 30
    TTL_RELATED = 30

    def __init__(self, host='localhost', port=6379, db=0):
        """Initialize Redis connection"""
        self.redis = redis.Redis(
            host=host,
            port=port,
            db=db,
            decode_responses=True
        )
        self.hits = 0
        self.misses = 0

        # Test connection
        try:
            self.redis.ping()
            logger.info("CacheService initialized - Redis connected")
        except redis.ConnectionError as e:
            logger.error(f"CacheService initialization failed - Redis connection error: {e}")
            raise

    def get(self, prefix: str, params: Dict[str, Any]) -> Optional[Any]:
        """
        Get cached data for given prefix and parameters

        Args:
            prefix: Cache key prefix (e.g., 'serp', 'paa', 'autocomplete')
            params: Parameters to hash (e.g., {'keyword': 'foo', 'location': 'US'})

        Returns:
            Cached data if found, None otherwise
        """
        cache_key = self._make_key(prefix, params)

        try:
            cached_data = self.redis.get(cache_key)

            if cached_data:
                self.hits += 1
                logger.debug(f"CACHE HIT: {prefix} - {cache_key}")
                return json.loads(cached_data)
            else:
                self.misses += 1
                logger.debug(f"CACHE MISS: {prefix} - {cache_key}")
                return None

        except Exception as e:
            logger.error(f"Cache get error: {e}")
            self.misses += 1
            return None

    def set(self, prefix: str, params: Dict[str, Any], data: Any, ttl_days: Optional[int] = None):
        """
        Store data in cache with TTL

        Args:
            prefix: Cache key prefix (e.g., 'serp', 'paa', 'autocomplete')
            params: Parameters to hash
            data: Data to cache (must be JSON serializable)
            ttl_days: TTL in days (if None, uses prefix default)
        """
        cache_key = self._make_key(prefix, params)

        # Determine TTL
        if ttl_days is None:
            ttl_map = {
                'serp': self.TTL_SERP,
                'paa': self.TTL_PAA,
                'autocomplete': self.TTL_AUTOCOMPLETE,
                'related': self.TTL_RELATED
            }
            ttl_days = ttl_map.get(prefix, 7)

        ttl_seconds = ttl_days * 24 * 60 * 60

        try:
            serialized = json.dumps(data)
            self.redis.setex(cache_key, ttl_seconds, serialized)
            logger.debug(f"CACHE SET: {prefix} - {cache_key} (TTL: {ttl_days} days)")

        except Exception as e:
            logger.error(f"Cache set error: {e}")

    def _make_key(self, prefix: str, params: Dict[str, Any]) -> str:
        """
        Generate cache key from prefix and parameters

        Uses MD5 hash of sorted JSON params + current date for daily refresh

        Args:
            prefix: Key prefix
            params: Parameters to hash

        Returns:
            Cache key string (e.g., 'serp:2025-11-17:a3f2b1c9')
        """
        # Sort params for consistent hashing
        sorted_params = json.dumps(params, sort_keys=True)

        # Hash parameters
        param_hash = hashlib.md5(sorted_params.encode()).hexdigest()[:8]

        # Add date for daily cache rotation
        date_str = datetime.now().strftime('%Y-%m-%d')

        return f"{prefix}:{date_str}:{param_hash}"

    def get_stats(self) -> Dict[str, Any]:
        """
        Get cache statistics

        Returns:
            Dict with hit rate, total requests, key count
        """
        total_requests = self.hits + self.misses
        hit_rate = (self.hits / total_requests * 100) if total_requests > 0 else 0

        try:
            # Count keys by prefix
            serp_keys = len(self.redis.keys('serp:*'))
            paa_keys = len(self.redis.keys('paa:*'))
            autocomplete_keys = len(self.redis.keys('autocomplete:*'))
            related_keys = len(self.redis.keys('related:*'))
            total_keys = serp_keys + paa_keys + autocomplete_keys + related_keys

            return {
                'hits': self.hits,
                'misses': self.misses,
                'total_requests': total_requests,
                'hit_rate_pct': round(hit_rate, 2),
                'keys': {
                    'serp': serp_keys,
                    'paa': paa_keys,
                    'autocomplete': autocomplete_keys,
                    'related': related_keys,
                    'total': total_keys
                }
            }

        except Exception as e:
            logger.error(f"Error getting cache stats: {e}")
            return {
                'hits': self.hits,
                'misses': self.misses,
                'total_requests': total_requests,
                'hit_rate_pct': round(hit_rate, 2),
                'keys': {'error': str(e)}
            }

    def clear(self, prefix: Optional[str] = None):
        """
        Clear cache keys

        Args:
            prefix: Clear only keys with this prefix (if None, clears all cache keys)
        """
        try:
            if prefix:
                pattern = f"{prefix}:*"
                keys = self.redis.keys(pattern)
                if keys:
                    self.redis.delete(*keys)
                    logger.info(f"Cleared {len(keys)} keys with prefix '{prefix}'")
                    return len(keys)
            else:
                # Clear all DataForSEO cache keys
                prefixes = ['serp', 'paa', 'autocomplete', 'related']
                total_cleared = 0
                for p in prefixes:
                    keys = self.redis.keys(f"{p}:*")
                    if keys:
                        self.redis.delete(*keys)
                        total_cleared += len(keys)
                logger.info(f"Cleared {total_cleared} total cache keys")
                return total_cleared

            return 0

        except Exception as e:
            logger.error(f"Error clearing cache: {e}")
            return 0

    def reset_stats(self):
        """Reset hit/miss counters"""
        self.hits = 0
        self.misses = 0
