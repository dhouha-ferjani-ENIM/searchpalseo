"""
Direct DataForSEO API Test - No Docker Required
Tests the actual API response structure for related_searches
"""
import asyncio
import httpx
import json
import logging
from base64 import b64encode
from typing import List, Dict, Any

# Setup logging
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(levelname)s - %(message)s'
)
logger = logging.getLogger(__name__)

# ===== CREDENTIALS - FROM .env =====
DATAFORSEO_LOGIN = "admin@otospex.com"
DATAFORSEO_PASSWORD = "a4837a8fce96df09"
# =====================================

class DataForSEOTester:
    def __init__(self, login: str, password: str):
        self.api_url = "https://api.dataforseo.com"
        self.auth_token = b64encode(f"{login}:{password}".encode()).decode()
        self.headers = {
            "Authorization": f"Basic {self.auth_token}",
            "Content-Type": "application/json"
        }

    async def test_related_searches(self, keyword: str = "camping tents"):
        """Test related searches endpoint and log full response"""
        logger.info(f"\n{'='*80}")
        logger.info(f"TESTING RELATED SEARCHES FOR: '{keyword}'")
        logger.info(f"{'='*80}\n")

        # Prepare request
        data = [{
            "keyword": keyword,
            "location_name": "United States",
            "language_code": "en",
            "depth": 10
        }]

        url = f"{self.api_url}/v3/serp/google/organic/live/advanced"

        async with httpx.AsyncClient() as client:
            try:
                logger.info(f"Sending request to: {url}")
                response = await client.post(
                    url,
                    json=data,
                    headers=self.headers,
                    timeout=120.0
                )
                response.raise_for_status()
                result = response.json()

                logger.info(f"\n✓ API call successful!")
                logger.info(f"Status code: {response.status_code}")

                # Save full response to file
                with open("dataforseo_response_full.json", "w", encoding="utf-8") as f:
                    json.dump(result, f, indent=2, ensure_ascii=False)
                logger.info(f"✓ Full response saved to: dataforseo_response_full.json")

                # Parse and analyze response
                self._analyze_response(result, keyword)

            except httpx.HTTPStatusError as e:
                logger.error(f"✗ HTTP Error: {e.response.status_code}")
                logger.error(f"Response: {e.response.text}")
            except Exception as e:
                logger.error(f"✗ Error: {e}", exc_info=True)

    def _analyze_response(self, result: Dict, keyword: str):
        """Analyze the API response structure"""
        logger.info(f"\n{'='*80}")
        logger.info(f"ANALYZING RESPONSE STRUCTURE")
        logger.info(f"{'='*80}\n")

        try:
            tasks = result.get('tasks', [])
            if not tasks:
                logger.warning("✗ No tasks in response")
                return

            task = tasks[0]
            logger.info(f"✓ Task status: {task.get('status_code')} - {task.get('status_message')}")

            if not task.get('result'):
                logger.warning("✗ No result in task")
                return

            result_data = task['result'][0]
            items = result_data.get('items', [])
            logger.info(f"✓ Total SERP items: {len(items)}")

            # Find related_searches item
            related_searches_found = False
            for idx, item in enumerate(items):
                item_type = item.get('type')
                if item_type == 'related_searches':
                    related_searches_found = True
                    logger.info(f"\n{'='*80}")
                    logger.info(f"RELATED SEARCHES ITEM FOUND!")
                    logger.info(f"{'='*80}\n")

                    logger.info(f"Item index: {idx}")
                    logger.info(f"Item keys: {list(item.keys())}")
                    logger.info(f"Item type: {item.get('type')}")

                    # Analyze the items array
                    related_items = item.get('items', [])
                    logger.info(f"\nRelated items array:")
                    logger.info(f"  - Type: {type(related_items).__name__}")
                    logger.info(f"  - Length: {len(related_items)}")

                    # Analyze first few items in detail
                    logger.info(f"\n--- DETAILED ANALYSIS OF RELATED ITEMS ---")
                    for i, related in enumerate(related_items[:5]):  # First 5 items
                        logger.info(f"\n  Item #{i}:")
                        logger.info(f"    Type: {type(related).__name__}")

                        if isinstance(related, str):
                            logger.info(f"    Value (STRING): '{related}'")
                        elif isinstance(related, dict):
                            logger.info(f"    Keys: {list(related.keys())}")
                            logger.info(f"    Full data: {json.dumps(related, indent=6)}")

                            # Check for common fields
                            if 'title' in related:
                                logger.info(f"    ✓ Has 'title': {related['title']}")
                            if 'url' in related:
                                logger.info(f"    ✓ Has 'url': {related['url'][:50]}...")
                            if 'xpath' in related:
                                logger.info(f"    ✓ Has 'xpath': {related['xpath']}")
                        else:
                            logger.info(f"    UNEXPECTED TYPE: {related}")

                    if len(related_items) > 5:
                        logger.info(f"\n  ... and {len(related_items) - 5} more items")

                    # Save related_searches to separate file
                    with open("dataforseo_related_searches.json", "w", encoding="utf-8") as f:
                        json.dump(item, f, indent=2, ensure_ascii=False)
                    logger.info(f"\n✓ Related searches data saved to: dataforseo_related_searches.json")

            if not related_searches_found:
                logger.warning("\n✗ No related_searches item found in SERP results")
                logger.info("\nAvailable item types:")
                for item in items:
                    logger.info(f"  - {item.get('type')}")

        except Exception as e:
            logger.error(f"✗ Error analyzing response: {e}", exc_info=True)


async def main():
    """Main test function"""
    logger.info("\n" + "="*80)
    logger.info("DataForSEO API Direct Test")
    logger.info("="*80 + "\n")

    # Check credentials
    if DATAFORSEO_LOGIN == "YOUR_LOGIN_HERE" or DATAFORSEO_PASSWORD == "YOUR_PASSWORD_HERE":
        logger.error("✗ ERROR: Please update DATAFORSEO_LOGIN and DATAFORSEO_PASSWORD in the script")
        logger.error("✗ Open test_dataforseo_direct.py and add your credentials")
        return

    tester = DataForSEOTester(DATAFORSEO_LOGIN, DATAFORSEO_PASSWORD)

    # Test with camping tents
    await tester.test_related_searches("camping tents")

    logger.info("\n" + "="*80)
    logger.info("TEST COMPLETE")
    logger.info("="*80)
    logger.info("\nFiles created:")
    logger.info("  1. dataforseo_response_full.json - Complete API response")
    logger.info("  2. dataforseo_related_searches.json - Related searches item only")
    logger.info("\nReview these files to see the actual API response structure.")


if __name__ == "__main__":
    asyncio.run(main())
