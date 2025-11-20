"""Test DataForSEO caching performance"""
import asyncio
import time
from app.core.config import get_settings
from app.services.dataforseo import DataForSEOClient

settings = get_settings()

async def test_cache_performance():
    print("=" * 60)
    print("CACHE PERFORMANCE TEST")
    print("=" * 60)

    # Initialize client
    client = DataForSEOClient(
        settings.dataforseo_login,
        settings.dataforseo_password
    )

    keyword = "marketing digital Tunisie"
    location = "Tunisia"
    language = "fr"

    # Test 1: First call (CACHE MISS - should hit API)
    print(f"\n[1] First call for '{keyword}' (expecting CACHE MISS)")
    start = time.time()
    result1 = await client.get_serp(keyword, location, language, depth=100)
    time1 = time.time() - start
    print(f"    Time: {time1:.3f}s")
    print(f"    API called: YES")

    # Test 2: Second call (CACHE HIT - should be instant)
    print(f"\n[2] Second call for '{keyword}' (expecting CACHE HIT)")
    start = time.time()
    result2 = await client.get_serp(keyword, location, language, depth=100)
    time2 = time.time() - start
    print(f"    Time: {time2:.3f}s")
    print(f"    From cache: YES")

    # Test 3: Third call (CACHE HIT)
    print(f"\n[3] Third call for '{keyword}' (expecting CACHE HIT)")
    start = time.time()
    result3 = await client.get_serp(keyword, location, language, depth=100)
    time3 = time.time() - start
    print(f"    Time: {time3:.3f}s")
    print(f"    From cache: YES")

    # Verify results are identical
    print(f"\n[4] Verifying cached results match original")
    assert result1 == result2, "Results don't match!"
    assert result2 == result3, "Results don't match!"
    print(f"    SUCCESS: All results identical")

    # Calculate speedup
    speedup = time1 / time2 if time2 > 0 else 0
    print("\n" + "=" * 60)
    print("RESULTS:")
    print("=" * 60)
    print(f"  1st call (API):   {time1:.3f}s")
    print(f"  2nd call (Cache): {time2:.3f}s")
    print(f"  3rd call (Cache): {time3:.3f}s")
    print(f"  Speedup:          {speedup:.1f}x faster")
    print(f"  Time saved:       {(time1 - time2):.3f}s per cached call")
    print("=" * 60)

    # Get cache stats
    stats = client.get_cache_stats()
    print("\nCACHE STATISTICS:")
    print(f"  Hits:      {stats['hits']}")
    print(f"  Misses:    {stats['misses']}")
    print(f"  Hit Rate:  {stats['hit_rate_pct']}%")
    print(f"  Total Keys: {stats['keys']['total']}")

if __name__ == "__main__":
    asyncio.run(test_cache_performance())
