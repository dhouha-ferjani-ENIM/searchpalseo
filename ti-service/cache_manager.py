"""Cache management CLI"""
import sys
from app.services.cache import CacheService

def show_stats():
    """Display cache statistics"""
    cache = CacheService()
    stats = cache.get_stats()

    print("=" * 60)
    print("CACHE STATISTICS")
    print("=" * 60)
    print(f"\nSession Stats:")
    print(f"  Hits:         {stats['hits']}")
    print(f"  Misses:       {stats['misses']}")
    print(f"  Total:        {stats['total_requests']}")
    print(f"  Hit Rate:     {stats['hit_rate_pct']}%")

    print(f"\nKeys by Type:")
    for key_type, count in stats['keys'].items():
        if key_type != 'total':
            print(f"  {key_type.ljust(15)}: {count} keys")
    print(f"  {'TOTAL'.ljust(15)}: {stats['keys']['total']} keys")

    print("=" * 60)

def clear_cache(prefix=None):
    """Clear cache keys"""
    cache = CacheService()

    if prefix:
        print(f"\nClearing cache for prefix: {prefix}")
        count = cache.clear(prefix)
        print(f"✅ Cleared {count} keys")
    else:
        print("\nClearing ALL cache keys...")
        count = cache.clear()
        print(f"✅ Cleared {count} keys")

def main():
    if len(sys.argv) < 2:
        print("Usage:")
        print("  python cache_manager.py stats          - Show cache statistics")
        print("  python cache_manager.py clear          - Clear all cache")
        print("  python cache_manager.py clear [prefix] - Clear cache for prefix")
        print("\nPrefixes: serp, paa, autocomplete, related")
        sys.exit(1)

    command = sys.argv[1]

    if command == "stats":
        show_stats()
    elif command == "clear":
        prefix = sys.argv[2] if len(sys.argv) > 2 else None
        clear_cache(prefix)
    else:
        print(f"Unknown command: {command}")
        sys.exit(1)

if __name__ == "__main__":
    main()
