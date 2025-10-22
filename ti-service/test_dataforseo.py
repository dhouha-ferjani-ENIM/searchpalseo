#!/usr/bin/env python3
"""Test DataForSEO API credentials and response"""
import asyncio
import json
import sys
import os

# Add app to path
sys.path.insert(0, os.path.join(os.path.dirname(__file__), 'app'))

from services.dataforseo import DataForSEOClient

async def test_dataforseo():
    """Test DataForSEO API"""

    # Initialize client
    client = DataForSEOClient(
        login="admin@otospex.com",
        password="a4837a8fce96df09"
    )

    print("=" * 80)
    print("Testing DataForSEO API")
    print("=" * 80)

    keyword = "pos systems"

    # Test 1: Basic SERP
    print(f"\n1. Testing SERP for '{keyword}'...")
    try:
        serp_result = await client.get_serp(keyword, location="United States", language="en", depth=10)
        print(f"   Status: {serp_result.get('status_code')}")
        print(f"   Tasks: {len(serp_result.get('tasks', []))}")

        if serp_result.get('tasks'):
            task = serp_result['tasks'][0]
            print(f"   Task status: {task.get('status_code')} - {task.get('status_message')}")

            if task.get('result'):
                items = task['result'][0].get('items', [])
                print(f"   Items returned: {len(items)}")

                # Count item types
                item_types = {}
                for item in items:
                    item_type = item.get('type', 'unknown')
                    item_types[item_type] = item_types.get(item_type, 0) + 1

                print(f"   Item types: {json.dumps(item_types, indent=6)}")

                # Show sample PAA
                for item in items:
                    if item.get('type') == 'people_also_ask':
                        paa_items = item.get('items', [])
                        print(f"   PAA questions found: {len(paa_items)}")
                        if paa_items:
                            print(f"   Sample: {paa_items[0].get('title', 'N/A')}")
                        break

                # Show sample related
                for item in items:
                    if item.get('type') == 'related_searches':
                        related_items = item.get('items', [])
                        print(f"   Related searches found: {len(related_items)}")
                        if related_items:
                            print(f"   Sample: {related_items[0].get('title', 'N/A')}")
                        break
            else:
                print(f"   ERROR: No result in task")
                print(f"   Raw task: {json.dumps(task, indent=6)}")

    except Exception as e:
        print(f"   ERROR: {e}")
        import traceback
        traceback.print_exc()

    # Test 2: Autocomplete
    print(f"\n2. Testing Autocomplete for '{keyword}'...")
    try:
        suggestions = await client.get_autocomplete(keyword, location="United States", language="en")
        print(f"   Suggestions: {len(suggestions)}")
        if suggestions:
            print(f"   Samples: {suggestions[:5]}")
    except Exception as e:
        print(f"   ERROR: {e}")

    # Test 3: collect_all_queries
    print(f"\n3. Testing collect_all_queries for '{keyword}'...")
    try:
        all_queries = await client.collect_all_queries(
            seed_keyword=keyword,
            location="United States",
            language="en",
            paa_depth=2,
            sources=['paa', 'related', 'autocomplete']
        )

        print(f"   Seed: {len(all_queries['seed'])}")
        print(f"   PAA: {len(all_queries['paa'])}")
        print(f"   Related: {len(all_queries['related'])}")
        print(f"   Autocomplete: {len(all_queries['autocomplete'])}")
        print(f"   Total unique: {len(set(all_queries['seed'] + all_queries['paa'] + all_queries['related'] + all_queries['autocomplete']))}")

    except Exception as e:
        print(f"   ERROR: {e}")
        import traceback
        traceback.print_exc()

    print(f"\n{'=' * 80}")
    print(f"Credits used: {client.get_credits_used()}")
    print(f"={'=' * 80}\n")

if __name__ == "__main__":
    asyncio.run(test_dataforseo())
