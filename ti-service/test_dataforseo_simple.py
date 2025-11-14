"""Simple test of DataForSEO API"""
import asyncio
import os
import sys
sys.path.insert(0, '.')

from dotenv import load_dotenv
load_dotenv()

from app.services.dataforseo import DataForSEOClient

async def test_api():
    login = os.getenv('DATAFORSEO_LOGIN')
    password = os.getenv('DATAFORSEO_PASSWORD')

    print(f"Login: {login}")
    print(f"Password: {password[:4]}...")
    print()

    client = DataForSEOClient(login, password)

    keyword = "digital marketing strategies"

    print("=" * 60)
    print(f"Testing DataForSEO API for: {keyword}")
    print("=" * 60)
    print()

    # Test collect_all_queries
    print("Calling collect_all_queries()...")
    all_queries = await client.collect_all_queries(
        seed_keyword=keyword,
        location="United States",
        language="en",
        paa_depth=1,
        sources=['paa', 'related', 'autocomplete']
    )

    print()
    print("RESULTS:")
    print(f"  Seed queries: {len(all_queries['seed'])}")
    print(f"  PAA queries: {len(all_queries['paa'])}")
    print(f"  Related queries: {len(all_queries['related'])}")
    print(f"  Autocomplete queries: {len(all_queries['autocomplete'])}")
    print()

    total = sum(len(v) for v in all_queries.values())
    print(f"TOTAL QUERIES: {total}")
    print()

    if all_queries['paa']:
        print("Sample PAA questions:")
        for q in all_queries['paa'][:3]:
            print(f"  - {q}")
        print()

    if all_queries['related']:
        print("Sample Related searches:")
        for q in all_queries['related'][:3]:
            print(f"  - {q}")
        print()

    if all_queries['autocomplete']:
        print("Sample Autocomplete:")
        for q in all_queries['autocomplete'][:3]:
            print(f"  - {q}")
        print()

    if total == 1:
        print("⚠️  CRITICAL FAILURE: Only seed query collected!")
        print("No query expansion happened - DataForSEO returning empty results")
        return False
    else:
        print(f"✓ SUCCESS: {total} queries collected")
        return True

if __name__ == "__main__":
    success = asyncio.run(test_api())
    sys.exit(0 if success else 1)
