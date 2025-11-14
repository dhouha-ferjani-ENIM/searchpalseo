"""DataForSEO API client"""
import httpx
import logging
import json
from typing import List, Dict, Any, Optional
from base64 import b64encode

logger = logging.getLogger(__name__)


# DataForSEO location codes mapping
LOCATION_CODES = {
    # North America
    'US': 2840,
    'CA': 2124,
    'MX': 2484,

    # Europe
    'GB': 2826,
    'FR': 2250,
    'DE': 2276,
    'ES': 2724,
    'IT': 2380,

    # MENA Region
    'TN': 2788,  # Tunisia
    'MA': 2504,  # Morocco
    'DZ': 2012,  # Algeria
    'EG': 2818,  # Egypt
    'SA': 2682,  # Saudi Arabia
    'AE': 2784,  # UAE

    # Other
    'AU': 2036,  # Australia
    'IN': 2356,  # India
    'BR': 2076,  # Brazil
}


def get_location_code(geo: str) -> int:
    """Convert 2-letter country code to DataForSEO location code"""
    if geo is None:
        logger.warning("No location code provided, defaulting to US")
        return 2840
    code = LOCATION_CODES.get(geo.upper())
    if code is None:
        logger.warning(f"Unknown location code '{geo}', defaulting to US")
        return 2840
    return code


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

                # === RAW RESPONSE DEBUG ===
                logger.info("=== RAW RESPONSE DEBUG ===")
                logger.info(f"Endpoint: {endpoint}")
                logger.info(f"Status: {response.status_code}")
                logger.info(f"Response length: {len(response.text)}")
                logger.info(f"First 500 chars: {response.text[:500]}")
                try:
                    result = response.json()
                    logger.info(f"JSON keys: {result.keys() if isinstance(result, dict) else 'not a dict'}")
                    logger.info(f"Full response: {json.dumps(result, indent=2)[:2000]}")
                except Exception as e:
                    logger.error(f"JSON parse error: {e}")
                    result = {}
                logger.info("=== END DEBUG ===")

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
        data = [{
            "keyword": keyword,
            "location_code": get_location_code(location),
            "language_code": language,
            "depth": depth
        }]

        result = await self._post("/v3/serp/google/organic/live/advanced", data)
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
                        logger.info(f"[DEBUG] PAA item found for '{keyword}'")
                        logger.info(f"[DEBUG] PAA items count: {len(item.get('items', []))}")
                        for paa_item in item.get('items', []):
                            question = paa_item.get('title')
                            if question:
                                paa_questions.append(question)
        except Exception as e:
            logger.error(f"Error extracting PAA: {e}", exc_info=True)

        logger.info(f"[DEBUG] Total PAA questions extracted: {len(paa_questions)}")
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
                        # DEBUG LOGGING: Capture actual structure
                        logger.info(f"[DEBUG] Related searches item found for '{keyword}'")
                        logger.info(f"[DEBUG] Item keys: {item.keys()}")
                        logger.info(f"[DEBUG] Items array type: {type(item.get('items'))}")
                        logger.info(f"[DEBUG] Items array length: {len(item.get('items', []))}")

                        for idx, related in enumerate(item.get('items', [])):
                            # DataForSEO API returns plain strings for related searches
                            # Verified with live API tests on 2025-11-12
                            if isinstance(related, str):
                                logger.debug(f"[DEBUG] Related item #{idx}: {related}")
                                related_searches.append(related)
                            else:
                                # Unexpected type - log warning for investigation
                                logger.warning(
                                    f"[DEBUG] Unexpected related_searches item type: {type(related).__name__}, "
                                    f"value: {related}. Expected string."
                                )
        except Exception as e:
            logger.error(f"Error extracting related searches: {e}", exc_info=True)

        logger.info(f"[DEBUG] Total related searches extracted: {len(related_searches)}")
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
        data = [{
            "keyword": keyword,
            "location_code": get_location_code(location),
            "language_code": language
        }]

        result = await self._post("/v3/serp/google/autocomplete/live/advanced", data)

        suggestions = []
        try:
            tasks = result.get('tasks', [])
            if tasks and tasks[0].get('result'):
                result_items = tasks[0]['result'][0].get('items', [])
                logger.info(f"[DEBUG] Autocomplete items count for '{keyword}': {len(result_items)}")
                for item in result_items:
                    if item.get('suggestion'):
                        suggestions.append(item['suggestion'])
        except Exception as e:
            logger.error(f"Error extracting autocomplete: {e}", exc_info=True)

        logger.info(f"[DEBUG] Total autocomplete suggestions extracted: {len(suggestions)}")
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
