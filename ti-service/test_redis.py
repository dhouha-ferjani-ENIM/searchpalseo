"""Test Redis connection and basic operations"""
import redis
import json
import time

print("=" * 60)
print("REDIS CONNECTION TEST")
print("=" * 60)

try:
    # Connect to Redis
    r = redis.Redis(host='localhost', port=6379, db=0, decode_responses=True)

    # Test 1: Ping
    print("\n[1] Testing connection...")
    r.ping()
    print("    SUCCESS: Redis is connected")

    # Test 2: Set/Get string
    print("\n[2] Testing set/get...")
    r.set('test_key', 'test_value')
    value = r.get('test_key')
    assert value == 'test_value'
    print(f"    SUCCESS: Set and retrieved '{value}'")

    # Test 3: JSON storage
    print("\n[3] Testing JSON storage...")
    test_data = {
        'keyword': 'marketing digital',
        'results': ['query1', 'query2', 'query3'],
        'timestamp': time.time()
    }
    r.set('test_json', json.dumps(test_data))
    retrieved = json.loads(r.get('test_json'))
    assert retrieved['keyword'] == 'marketing digital'
    assert len(retrieved['results']) == 3
    print(f"    SUCCESS: Stored and retrieved JSON with {len(retrieved['results'])} items")

    # Test 4: Expiration
    print("\n[4] Testing TTL...")
    r.setex('test_ttl', 10, 'expires in 10 seconds')
    ttl = r.ttl('test_ttl')
    print(f"    SUCCESS: Key expires in {ttl} seconds")

    # Test 5: Key count
    print("\n[5] Testing key operations...")
    r.set('test_1', 'value1')
    r.set('test_2', 'value2')
    keys = r.keys('test_*')
    print(f"    SUCCESS: Found {len(keys)} test keys")

    # Cleanup
    print("\n[6] Cleaning up test keys...")
    for key in keys:
        r.delete(key)
    print(f"    SUCCESS: Deleted {len(keys)} test keys")

    print("\n" + "=" * 60)
    print("ALL TESTS PASSED - Redis is ready for caching")
    print("=" * 60)

except redis.ConnectionError as e:
    print(f"\nFAILED: Cannot connect to Redis - {e}")
    print("Make sure Redis is running: redis-server")
    exit(1)

except Exception as e:
    print(f"\nFAILED: {e}")
    exit(1)
