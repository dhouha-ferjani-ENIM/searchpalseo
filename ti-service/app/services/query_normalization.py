"""Query Normalization Service"""
import re
import unicodedata
from typing import List, Dict, Tuple
from dataclasses import dataclass
from collections import defaultdict

@dataclass
class NormalizedQuery:
    normalized: str
    original: str
    variants: List[str]
    confidence: float

class QueryNormalizer:
    def __init__(self, lowercase=True, remove_punctuation=True, min_length=3):
        self.lowercase = lowercase
        self.remove_punctuation = remove_punctuation
        self.min_length = min_length

    def normalize_single(self, query: str) -> str:
        if not query or not isinstance(query, str):
            return ""

        # Unicode normalization
        normalized = unicodedata.normalize('NFKC', query)

        # Whitespace
        normalized = ' '.join(normalized.split())

        # Lowercase
        if self.lowercase:
            normalized = normalized.lower()

        # Remove trailing punctuation
        if self.remove_punctuation:
            normalized = normalized.strip('?.!,;:')

        return normalized.strip()

    def normalize_batch(self, queries: List[str]) -> List[NormalizedQuery]:
        normalized_map = defaultdict(list)

        for original in queries:
            normalized = self.normalize_single(original)

            if len(normalized) >= self.min_length:
                normalized_map[normalized].append(original)

        results = []
        for normalized, originals in normalized_map.items():
            confidence = 1.0 / len(originals) if len(originals) > 1 else 1.0
            results.append(NormalizedQuery(
                normalized=normalized,
                original=originals[0],
                variants=originals,
                confidence=confidence
            ))

        return results

    def get_stats(self, queries: List[str]) -> Dict:
        normalized = self.normalize_batch(queries)
        total_orig = len(queries)
        total_norm = len(normalized)
        removed = total_orig - total_norm
        redundancy = (removed / total_orig * 100) if total_orig > 0 else 0

        multi = [nq for nq in normalized if len(nq.variants) > 1]
        multi.sort(key=lambda x: len(x.variants), reverse=True)

        return {
            'total_original': total_orig,
            'total_normalized': total_norm,
            'duplicates_removed': removed,
            'redundancy_pct': round(redundancy, 2),
            'top_variants': [
                {'normalized': nq.normalized, 'variants': nq.variants}
                for nq in multi[:5]
            ]
        }

def normalize_queries_for_clustering(queries: List[str]) -> Tuple[List[str], Dict]:
    normalizer = QueryNormalizer()
    normalized_objs = normalizer.normalize_batch(queries)
    normalized_queries = [nq.normalized for nq in normalized_objs]
    stats = normalizer.get_stats(queries)

    mapping = [
        {
            'normalized': nq.normalized,
            'original': nq.original,
            'variants': nq.variants
        }
        for nq in normalized_objs
    ]

    return normalized_queries, {'stats': stats, 'mapping': mapping}
