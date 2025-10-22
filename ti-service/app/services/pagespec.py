"""PageSpec generation service"""
import logging
from typing import List, Dict, Any
import re

logger = logging.getLogger(__name__)


class PageSpecGenerator:
    """Generate content briefs (PageSpecs) from topic clusters"""

    def generate_specs(self, clusters: List[Dict]) -> List[Dict[str, Any]]:
        """
        Generate page specifications for each cluster

        Args:
            clusters: List of cluster dictionaries from clustering service

        Returns:
            List of PageSpec dictionaries
        """
        logger.info(f"Generating PageSpecs for {len(clusters)} clusters...")

        page_specs = []

        for cluster in clusters:
            spec = self._generate_spec_for_cluster(cluster)
            page_specs.append(spec)

        logger.info(f"Generated {len(page_specs)} PageSpecs")
        return page_specs

    def _generate_spec_for_cluster(self, cluster: Dict) -> Dict[str, Any]:
        """Generate a single PageSpec for a cluster"""
        queries = cluster['queries']
        primary_query = cluster['representative_query']
        cluster_size = cluster['size']

        # Generate H1
        h1 = self._generate_h1(primary_query)

        # Generate H2 suggestions (from top queries)
        h2_suggestions = self._generate_h2_suggestions(queries[:8])

        # Generate meta title and description
        meta_title = self._generate_meta_title(primary_query)
        meta_description = self._generate_meta_description(primary_query, queries)

        # Estimate word count based on cluster size and complexity
        word_count = self._estimate_word_count(cluster_size, cluster.get('intent_type', 'informational'))

        # Extract entities and semantic keywords
        entities = self._extract_entities(queries)
        semantic_keywords = queries[:20]  # Top 20 queries as semantic keywords

        # Generate questions to answer (questions from queries)
        questions = self._extract_questions(queries)

        return {
            'primary_keyword': primary_query,
            'secondary_keywords': queries[1:10] if len(queries) > 1 else [],
            'page_type': 'NEW',
            'h1_suggestion': h1,
            'h2_suggestions': h2_suggestions,
            'meta_title_suggestion': meta_title,
            'meta_description_suggestion': meta_description,
            'estimated_word_count': word_count,
            'min_word_count': int(word_count * 0.8),
            'max_word_count': int(word_count * 1.2),
            'content_angle': self._generate_content_angle(cluster),
            'entities_to_include': entities,
            'semantic_keywords': semantic_keywords,
            'questions_to_answer': questions,
            'recommended_internal_links': 3 + (cluster_size // 10),  # More links for larger clusters
            'schema_type': self._suggest_schema_type(cluster.get('intent_type')),
            'cluster_id': cluster['cluster_id'],
            'intent_type': cluster.get('intent_type', 'informational'),
            'content_type': cluster.get('content_type', 'supporting'),
        }

    def _generate_h1(self, primary_query: str) -> str:
        """Generate H1 from primary query"""
        # Capitalize first letter of each word
        h1 = primary_query.title()

        # Add context based on query type
        if '?' not in h1:
            # Not a question, make it more engaging
            if not h1.endswith(('.', '!', '?')):
                h1 = f"{h1}: Complete Guide"

        return h1

    def _generate_h2_suggestions(self, queries: List[str]) -> List[str]:
        """Generate H2 headings from top queries"""
        h2_list = []

        for query in queries:
            # Convert query to H2 format
            h2 = query.title()

            # Add context if not a question
            if '?' not in query and len(query.split()) < 5:
                h2 = f"Understanding {h2}"

            h2_list.append(h2)

        return h2_list

    def _generate_meta_title(self, primary_query: str) -> str:
        """Generate meta title (60 chars max)"""
        title = primary_query.title()

        # Add year if relevant
        title = f"{title} (2025 Guide)"

        # Truncate if too long
        if len(title) > 60:
            title = title[:57] + "..."

        return title

    def _generate_meta_description(self, primary_query: str, queries: List[str]) -> str:
        """Generate meta description (160 chars max)"""
        desc = f"Comprehensive guide to {primary_query}. "

        # Add related topics
        if len(queries) > 1:
            related = ", ".join(queries[1:4])
            desc += f"Learn about {related} and more."

        # Truncate if too long
        if len(desc) > 160:
            desc = desc[:157] + "..."

        return desc

    def _estimate_word_count(self, cluster_size: int, intent_type: str) -> int:
        """Estimate recommended word count"""
        # Base word count
        base = 1000

        # Adjust based on cluster size (more queries = more comprehensive content needed)
        size_multiplier = 1 + (cluster_size / 50)

        # Adjust based on intent
        intent_multipliers = {
            'informational': 1.2,  # Longer explanatory content
            'commercial': 1.0,     # Standard length
            'transactional': 0.8,  # Shorter, action-focused
            'navigational': 0.6,   # Very short
        }

        multiplier = intent_multipliers.get(intent_type, 1.0)

        word_count = int(base * size_multiplier * multiplier)

        # Cap at reasonable limits
        return min(max(word_count, 800), 3000)

    def _extract_entities(self, queries: List[str]) -> List[str]:
        """Extract named entities and important terms"""
        # Simple entity extraction based on capitalized words and common patterns
        entities = set()

        for query in queries:
            # Find capitalized words (potential entities)
            words = query.split()
            for word in words:
                if word[0].isupper() and len(word) > 2:
                    entities.add(word)

        # Sort by frequency
        entity_list = sorted(entities)[:15]  # Top 15 entities

        return entity_list

    def _extract_questions(self, queries: List[str]) -> List[str]:
        """Extract question queries"""
        questions = []

        question_words = ['what', 'why', 'how', 'when', 'where', 'who', 'which', 'can', 'should', 'is', 'are']

        for query in queries:
            query_lower = query.lower()
            if any(query_lower.startswith(qw) for qw in question_words) or '?' in query:
                questions.append(query)

        return questions[:10]  # Top 10 questions

    def _generate_content_angle(self, cluster: Dict) -> str:
        """Generate content angle/approach"""
        intent = cluster.get('intent_type', 'informational')
        content_type = cluster.get('content_type', 'supporting')

        angles = {
            ('informational', 'pillar'): "Comprehensive guide covering all aspects",
            ('informational', 'cluster'): "In-depth explanation with practical examples",
            ('informational', 'supporting'): "Clear, concise explanation",
            ('commercial', 'pillar'): "Complete comparison and buying guide",
            ('commercial', 'cluster'): "Product/service comparison and reviews",
            ('commercial', 'supporting'): "Quick product overview",
            ('transactional', 'pillar'): "Step-by-step guide with clear CTAs",
            ('transactional', 'cluster'): "Action-focused guide with clear steps",
            ('transactional', 'supporting'): "Quick how-to with immediate action",
        }

        return angles.get((intent, content_type), "Informative and actionable content")

    def _suggest_schema_type(self, intent_type: str) -> str:
        """Suggest schema markup type"""
        schema_map = {
            'informational': 'Article',
            'commercial': 'Product',
            'transactional': 'HowTo',
            'navigational': 'WebPage',
        }

        return schema_map.get(intent_type, 'Article')
