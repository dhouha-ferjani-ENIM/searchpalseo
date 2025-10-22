"""Cost calculation utilities"""
from typing import Dict


class CostCalculator:
    """Calculate API costs for TI jobs"""

    # DataForSEO pricing (approximate)
    DATAFORSEO_SERP_COST = 0.0006  # Per SERP call
    DATAFORSEO_PAA_COST = 0.0006    # Per PAA call
    DATAFORSEO_RELATED_COST = 0.0006  # Per related search call
    DATAFORSEO_AUTOCOMPLETE_COST = 0.0006  # Per autocomplete call

    # OpenAI pricing (if used for embeddings - we use local model so cost=0)
    OPENAI_EMBEDDING_COST_PER_1K = 0.0001  # ada-002 pricing

    # Storage costs (negligible)
    STORAGE_COST_PER_MB = 0.001

    def __init__(self):
        self.dataforseo_calls = 0
        self.openai_tokens = 0
        self.storage_mb = 0

    def add_serp_call(self, count: int = 1):
        """Add SERP API calls"""
        self.dataforseo_calls += count

    def add_paa_calls(self, count: int):
        """Add PAA API calls"""
        self.dataforseo_calls += count

    def add_related_calls(self, count: int):
        """Add related searches calls"""
        self.dataforseo_calls += count

    def add_autocomplete_calls(self, count: int):
        """Add autocomplete calls"""
        self.dataforseo_calls += count

    def add_openai_tokens(self, tokens: int):
        """Add OpenAI tokens used (if applicable)"""
        self.openai_tokens += tokens

    def add_storage(self, size_mb: float):
        """Add storage size"""
        self.storage_mb += size_mb

    def calculate_total(self) -> float:
        """Calculate total cost"""
        dataforseo_cost = self.dataforseo_calls * self.DATAFORSEO_SERP_COST
        openai_cost = (self.openai_tokens / 1000) * self.OPENAI_EMBEDDING_COST_PER_1K
        storage_cost = self.storage_mb * self.STORAGE_COST_PER_MB

        total = dataforseo_cost + openai_cost + storage_cost

        return round(total, 4)

    def get_breakdown(self) -> Dict[str, float]:
        """Get cost breakdown by service"""
        dataforseo_cost = self.dataforseo_calls * self.DATAFORSEO_SERP_COST
        openai_cost = (self.openai_tokens / 1000) * self.OPENAI_EMBEDDING_COST_PER_1K
        storage_cost = self.storage_mb * self.STORAGE_COST_PER_MB

        return {
            'dataforseo': round(dataforseo_cost, 4),
            'openai': round(openai_cost, 4),
            'storage': round(storage_cost, 4),
            'total': self.calculate_total()
        }

    def get_dataforseo_credits(self) -> int:
        """Get DataForSEO credits used (calls = credits)"""
        return self.dataforseo_calls
