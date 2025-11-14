"""Test DataForSEO API directly to debug response parsing"""
import asyncio
import sys
sys.path.insert(0, '.')

from app.services.dataforseo import DataForSEOClient
from app.core.config import get_settings
import json

async def test_api():
    settings = get_settings()

    client = DataForSEOClient(
        settings.dataforseo_login,
        settings.dataforseo_password
    )

    keyword = "digital marketing strategies"
    location = "United States"
    language = "en"

    print("=" * 60)
    print("TESTING DATAFORSEO API")
    print("=" * 60)
    print(f"Keyword: {keyword}")
    print(f"Location: {location}")
    print(f"Language: {language}")
    print()

    # Test 1: Get SERP data
    print("Test 1: Getting SERP data...")
    serp_data = await client.get_serp(keyword, location, language, depth=100)

    print(f"✓ SERP API call succeeded")
    print(f"Response keys: {serp_data.keys()}")

    if 'tasks' in serp_data:
        tasks = serp_data['tasks']
        print(f"Tasks count: {len(tasks)}")

        if tasks and len(tasks) > 0:
            task = tasks[0]
            print(f"Task keys: {task.keys()}")
            print(f"Task status: {task.get('status_code')}")

            if 'result' in task and task['result']:
                result = task['result'][0]
                print(f"Result keys: {result.keys()}")
                print(f"Items count: {len(result.get('items', []))}")

                # Show item types
                items = result.get('items', [])
                item_types = [item.get('type') for item in items]
                print(f"Item types found: {set(item_types)}")

                # Check for PAA
                for item in items:
                    if item.get('type') == 'people_also_ask':
                        print(f"\n✓ Found PAA item")
                        print(f"  PAA item keys: {item.keys()}")
                        print(f"  PAA items count: {len(item.get('items', []))}")
                        if item.get('items'):
                            print(f"  First PAA question: {item['items'][0]}")

                # Check for related searches
                for item in items:
                    if item.get('type') == 'related_searches':
                        print(f"\n✓ Found related_searches item")
                        print(f"  Related item keys: {item.keys()}")
                        print(f"  Related items count: {len(item.get('items', []))}")
                        if item.get('items'):
                            print(f"  First related search: {item['items'][0]}")

    print()

    # Test 2: Get autocomplete
    print("Test 2: Getting autocomplete...")
    autocomplete = await client.get_autocomplete(keyword, location, language)
    print(f"✓ Autocomplete extracted: {len(autocomplete)} suggestions")
    if autocomplete:
        print(f"  First 3: {autocomplete[:3]}")

    print()

    # Test 3: Use collect_all_queries
    print("Test 3: Using collect_all_queries()...")
    all_queries = await client.collect_all_queries(
        keyword, location, language,
        paa_depth=1,
        sources=['paa', 'related', 'autocomplete']
    )

    print(f"Results:")
    print(f"  Seed: {len(all_queries['seed'])} queries")
    print(f"  PAA: {len(all_queries['paa'])} queries")
    print(f"  Related: {len(all_queries['related'])} queries")
    print(f"  Autocomplete: {len(all_queries['autocomplete'])} queries")
    print()

    total = (len(all_queries['seed']) + len(all_queries['paa']) +
             len(all_queries['related']) + len(all_queries['autocomplete']))

    print(f"TOTAL QUERIES: {total}")

    if total == 1:
        print("\n⚠️  CRITICAL: Only seed query collected! No expansion happened.")
    else:
        print(f"\n✓ SUCCESS: {total} queries collected")

if __name__ == "__main__":
    asyncio.run(test_api())
