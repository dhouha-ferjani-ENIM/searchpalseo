#!/usr/bin/env python3
"""Quick test for autocomplete fix"""
import asyncio
import sys
import os

sys.path.insert(0, os.path.join(os.path.dirname(__file__), 'app'))

from services.dataforseo import DataForSEOClient

async def test():
    client = DataForSEOClient(
        login="admin@otospex.com",
        password="a4837a8fce96df09"
    )

    print("Testing autocomplete...")
    suggestions = await client.get_autocomplete("pos systems", location="United States", language="en")
    print(f"Autocomplete suggestions: {len(suggestions)}")
    if suggestions:
        print(f"Samples: {suggestions[:5]}")
    else:
        print("ERROR: No suggestions returned!")

    return len(suggestions) > 0

if __name__ == "__main__":
    result = asyncio.run(test())
    sys.exit(0 if result else 1)
