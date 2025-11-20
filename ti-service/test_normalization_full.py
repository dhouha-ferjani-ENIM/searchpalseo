from app.services.query_normalization import normalize_queries_for_clustering
import json

# ALL 33 EXACT queries from our test output
queries = [
    "digital market tunisie",
    "marketing digital salaire tunisie",
    "marketing digital tunisie faculté privée",
    "marketing digital tunisie formation",
    "communication digitale tunisie",
    "recrutement marketing digital tunisie",
    "marketing digital tunisie faculté",
    "marketing digital tunisie en arabe",
    "marketing digital tunis",
    "agence marketing digital tunisie",
    "Quel est le métier le plus payé en Tunisie ?",
    "digital marketing tunisie job",
    "marketing digital Tunisie",  # Duplicate: casing difference with seed
    "stage marketing digital tunisie",
    "master marketing digital tunisie",
    "formation marketing digital tunisie gratuit",
    "marketing digital tunisie prix",
    "Quels sont les métiers possibles dans le digital marketing ?",
    "Quel type de marketing paye le plus ?",
    "Quels sont les différents domaines du marketing digital ?",
    "Quel est le rôle d'un marketing digital ?",
    "En quoi consiste le travail dans le marketing digital ?",
    "Quel est le meilleur domaine du marketing digital ?",
    "Quels sont les 5 métiers du marketing digital ?",
    "Quel métier dans le marketing digital ?",
    "Est-ce que le marketing digital est rentable ?",
    "Comment s'appelle celui qui fait le marketing digital ?",
    "Quel est le travail d'un marketing digital ?",
    "Quel est le métier le mieux payé en marketing digital ?",
    "Quel est le salaire du marketing digital ?",
    "Quel est le salaire d'un marketing digital par mois ?",
    "Quel métier du digital paye le mieux ?",
    "Quel est le salaire d'un marketeur digital ?",
]

print("="*60)
print(f"Testing normalization with {len(queries)} ACTUAL queries")
print("="*60)

normalized, metadata = normalize_queries_for_clustering(queries)

print("\nNORMALIZATION RESULTS:\n")
print(json.dumps(metadata['stats'], indent=2))

print("\nDUPLICATES FOUND:\n")
duplicates_found = False
for m in metadata['mapping']:
    if len(m['variants']) > 1:
        duplicates_found = True
        print(f"[+] Normalized: {m['normalized']}")
        print(f"    Variants ({len(m['variants'])}):")
        for v in m['variants']:
            print(f"      - {v}")
        print()

if not duplicates_found:
    print("  No duplicates found (all queries unique after normalization)")

print("\nSUMMARY:")
print(f"  Input:  {metadata['stats']['total_original']} queries")
print(f"  Output: {metadata['stats']['total_normalized']} queries")
print(f"  Removed: {metadata['stats']['duplicates_removed']} duplicates")
print(f"  Redundancy: {metadata['stats']['redundancy_pct']}%")
