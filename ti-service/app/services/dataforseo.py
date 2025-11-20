"""DataForSEO API client"""
import httpx
import logging
from typing import List, Dict, Any, Optional
from base64 import b64encode
from app.services.cache import CacheService

logger = logging.getLogger(__name__)


class DataForSEOClient:
    """Client for DataForSEO API"""

    def __init__(self, login: str, password: str, api_url: str = "https://api.dataforseo.com"):
        self.api_url = api_url
        self.auth_token = b64encode(f"{login}:{password}".encode()).decode()
        self.headers = {
            "Authorization": f"Basic {self.auth_token}",
            "Content-Type": "application/json"
        }
        self.credits_used = 0

        # Initialize cache service
        try:
            self.cache = CacheService()
        except Exception as e:
            logger.warning(f"Cache initialization failed: {e}. Running without cache.")
            self.cache = None

    async def _post(self, endpoint: str, data: List[Dict]) -> Dict[str, Any]:
        """Make POST request to DataForSEO API"""
        url = f"{self.api_url}{endpoint}"

        async with httpx.AsyncClient() as client:
            try:
                response = await client.post(
                    url,
                    json=data,
                    headers=self.headers,
                    timeout=120.0
                )
                response.raise_for_status()
                result = response.json()

                # Track credits used
                if result.get('cost'):
                    self.credits_used += result['cost']

                return result

            except Exception as e:
                logger.error(f"DataForSEO API error: {e}")
                raise

    async def get_serp(
        self,
        keyword: str,
        location: str = "United States",
        language: str = "en",
        depth: int = 10
    ) -> Dict[str, Any]:
        """
        Get SERP results for a keyword

        Args:
            keyword: Search query
            location: Geographic location
            language: Language code
            depth: Number of results (default 10)

        Returns:
            SERP data with organic results, PAA, related searches
        """
        # Check cache first
        cache_params = {
            "keyword": keyword,
            "location": location,
            "language": language,
            "depth": depth
        }

        if self.cache:
            cached_result = self.cache.get('serp', cache_params)
            if cached_result:
                logger.info(f"CACHE HIT: SERP for '{keyword}'")
                return cached_result

        # Cache miss - call API
        logger.info(f"CACHE MISS: SERP for '{keyword}' - calling DataForSEO API")

        data = [{
            "keyword": keyword,
            "location_name": location,
            "language_code": language,
            "depth": depth
        }]

        result = await self._post("/v3/serp/google/organic/live/advanced", data)

        # Store in cache
        if self.cache:
            self.cache.set('serp', cache_params, result)

        return result

    async def get_people_also_ask(
        self,
        keyword: str,
        location: str = "United States",
        language: str = "en"
    ) -> List[str]:
        """
        Get People Also Ask questions for a keyword

        Args:
            keyword: Search query
            location: Geographic location
            language: Language code

        Returns:
            List of PAA questions
        """
        serp_data = await self.get_serp(keyword, location, language, depth=100)

        paa_questions = []
        try:
            tasks = serp_data.get('tasks', [])
            if tasks and tasks[0].get('result'):
                items = tasks[0]['result'][0].get('items', [])
                for item in items:
                    if item.get('type') == 'people_also_ask':
                        for paa_item in item.get('items', []):
                            question = paa_item.get('title')
                            if question:
                                paa_questions.append(question)
        except Exception as e:
            logger.warning(f"Error extracting PAA: {e}")

        return paa_questions

    async def get_related_searches(
        self,
        keyword: str,
        location: str = "United States",
        language: str = "en"
    ) -> List[str]:
        """
        Get related searches for a keyword

        Args:
            keyword: Search query
            location: Geographic location
            language: Language code

        Returns:
            List of related search queries
        """
        serp_data = await self.get_serp(keyword, location, language)

        related_searches = []
        try:
            tasks = serp_data.get('tasks', [])
            if tasks and tasks[0].get('result'):
                items = tasks[0]['result'][0].get('items', [])
                for item in items:
                    if item.get('type') == 'related_searches':
                        for related in item.get('items', []):
                            query = related.get('title')
                            if query:
                                related_searches.append(query)
        except Exception as e:
            logger.warning(f"Error extracting related searches: {e}")

        return related_searches

    async def get_autocomplete(
        self,
        keyword: str,
        location: str = "United States",
        language: str = "en"
    ) -> List[str]:
        """
        Get autocomplete suggestions

        Args:
            keyword: Seed keyword
            location: Geographic location
            language: Language code

        Returns:
            List of autocomplete suggestions
        """
        # Check cache first
        cache_params = {
            "keyword": keyword,
            "location": location,
            "language": language
        }

        if self.cache:
            cached_result = self.cache.get('autocomplete', cache_params)
            if cached_result:
                logger.info(f"CACHE HIT: Autocomplete for '{keyword}'")
                return cached_result

        # Cache miss - call API
        logger.info(f"CACHE MISS: Autocomplete for '{keyword}' - calling DataForSEO API")

        data = [{
            "keyword": keyword,
            "location_name": location,
            "language_code": language
        }]

        result = await self._post("/v3/serp/google/autocomplete/live/advanced", data)

        suggestions = []
        try:
            tasks = result.get('tasks', [])
            if tasks and tasks[0].get('result'):
                result_items = tasks[0]['result'][0].get('items', [])
                for item in result_items:
                    if item.get('suggestion'):
                        suggestions.append(item['suggestion'])
        except Exception as e:
            logger.warning(f"Error extracting autocomplete: {e}")

        # Store in cache
        if self.cache:
            self.cache.set('autocomplete', cache_params, suggestions)

        return suggestions

    async def collect_all_queries(
        self,
        seed_keyword: str,
        location: str = "United States",
        language: str = "en",
        paa_depth: int = 2,
        sources: List[str] = None
    ) -> Dict[str, List[str]]:
        """
        Collect queries from multiple sources

        Args:
            seed_keyword: Starting keyword
            location: Geographic location
            language: Language code
            paa_depth: How many levels deep to explore PAA
            sources: List of sources to use (paa, related, autocomplete)

        Returns:
            Dictionary with queries from each source
        """
        if sources is None:
            sources = ['paa', 'related', 'autocomplete']

        all_queries = {
            'seed': [seed_keyword],
            'paa': [],
            'related': [],
            'autocomplete': [],
        }

        # Get PAA with recursion
        if 'paa' in sources:
            paa_queries = set()
            queries_to_explore = [seed_keyword]
            explored = set()

            for depth in range(paa_depth):
                next_level = []
                for query in queries_to_explore:
                    if query in explored:
                        continue

                    explored.add(query)
                    questions = await self.get_people_also_ask(query, location, language)
                    paa_queries.update(questions)
                    next_level.extend(questions[:5])  # Take top 5 for next level

                queries_to_explore = next_level
                logger.info(f"PAA depth {depth + 1}: {len(paa_queries)} total questions")

            all_queries['paa'] = list(paa_queries)

        # Get related searches
        if 'related' in sources:
            related = await self.get_related_searches(seed_keyword, location, language)
            all_queries['related'] = related

        # Get autocomplete
        if 'autocomplete' in sources:
            autocomplete = await self.get_autocomplete(seed_keyword, location, language)
            all_queries['autocomplete'] = autocomplete

        logger.info(
            f"Collected queries - PAA: {len(all_queries['paa'])}, "
            f"Related: {len(all_queries['related'])}, "
            f"Autocomplete: {len(all_queries['autocomplete'])}"
        )

        return all_queries

    def get_credits_used(self) -> float:
        """Get total credits used in this session"""
        return self.credits_used

    def get_cache_stats(self) -> Dict[str, Any]:
        """Get cache statistics"""
        if self.cache:
            return self.cache.get_stats()
        return {'error': 'Cache not available'}
