from app.services.query_normalization import normalize_queries_for_clustering
import json

# EXACT queries from our test (including the 4 duplicates found)
queries = [
    "digital market tunisie",
    "marketing digital salaire tunisie",
    "marketing digital tunisie faculté privée",
    "marketing digital Tunisie",  # Duplicate casing
    "marketing digital tunis",
    "Quel est le travail d'un marketing digital ?",
    "Quel est le salaire du marketing digital ?",
    "Quel est le salaire d'un marketing digital par mois ?",
    "Quel est le salaire d'un marketeur digital ?",
]

print(f"Input: {len(queries)} queries\n")

normalized, metadata = normalize_queries_for_clustering(queries)

print(f"Output: {len(normalized)} queries\n")
print(json.dumps(metadata['stats'], indent=2))
print("\nVariants found:")
for m in metadata['mapping']:
    if len(m['variants']) > 1:
        print(f"  {m['normalized']}: {m['variants']}")
