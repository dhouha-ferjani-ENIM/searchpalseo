"""Test script for ContentScraperService"""
import asyncio
import sys
from pathlib import Path

# Add app to path
sys.path.insert(0, str(Path(__file__).parent))

from app.services.scraper import ContentScraperService


async def test_scraper():
    """Test scraper with a real URL"""
    print("=== TESTING CONTENT SCRAPER SERVICE ===\n")

    scraper = ContentScraperService(timeout=30)

    # Test URL - using a simple, publicly accessible page
    test_url = "https://example.com"

    print(f"Testing URL: {test_url}\n")

    try:
        result = await scraper.scrape_url(test_url)

        print("✅ SCRAPING SUCCESSFUL\n")
        print("Results:")
        print(f"  - Title: {result['title']}")
        print(f"  - H1: {result['h1']}")
        print(f"  - H2 count: {result['h2_count']}")
        print(f"  - H2s: {result['h2s'][:5]}")  # First 5
        print(f"  - H3 count: {result['h3_count']}")
        print(f"  - Word count: {result['word_count']}")
        print(f"  - Paragraphs: {result['paragraph_count']}")
        print(f"  - Internal links: {result['internal_links_count']}")
        print(f"  - External links: {result['external_links_count']}")
        print(f"  - Has schema: {result['has_schema']}")
        print(f"  - Status code: {result['status_code']}")
        print(f"  - Content type: {result['content_type']}")

        # Show first paragraph as sample
        if result['paragraphs']:
            print(f"\n  Sample paragraph:\n    {result['paragraphs'][0][:200]}...")

        print("\n✅ TEST PASSED - Scraper is working correctly!")
        return True

    except Exception as e:
        print(f"❌ TEST FAILED: {e}")
        import traceback
        traceback.print_exc()
        return False


if __name__ == "__main__":
    success = asyncio.run(test_scraper())
    sys.exit(0 if success else 1)
