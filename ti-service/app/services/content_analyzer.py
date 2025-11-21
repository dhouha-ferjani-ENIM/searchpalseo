"""Content analysis service for BROWNFIELD gap detection"""
import logging
from typing import Dict, Any, List, Tuple
import numpy as np

logger = logging.getLogger(__name__)


class ContentAnalyzerService:
    """Analyze existing content and identify gaps vs topic clusters"""

    def __init__(self, embedding_service):
        """
        Initialize content analyzer

        Args:
            embedding_service: EmbeddingService instance for semantic similarity
        """
        self.embedding_service = embedding_service

    def analyze_content(
        self,
        user_content: Dict[str, Any],
        clusters: List[Dict[str, Any]]
    ) -> Dict[str, Any]:
        """
        Analyze user's existing content against topic clusters

        Args:
            user_content: Scraped content with headings, paragraphs, etc.
            clusters: List of topic clusters from clustering service

        Returns:
            Dictionary with coverage analysis and gap identification
        """
        logger.info("Analyzing user content against clusters...")

        # Extract user's topics from content
        user_topics = self._extract_user_topics(user_content)

        if not user_topics:
            logger.warning("No topics extracted from user content")
            return {
                'topics_found': [],
                'clusters_present': [],
                'clusters_missing': list(range(len(clusters))),
                'coverage_percentage': 0.0,
                'topic_coverage': {},
                'recommendations_priority': []
            }

        # Encode user topics
        user_embeddings = self.embedding_service.encode(user_topics)

        # Calculate coverage for each cluster
        cluster_coverage = []
        for idx, cluster in enumerate(clusters):
            coverage = self._calculate_cluster_coverage(
                user_embeddings,
                user_topics,
                cluster
            )
            cluster_coverage.append({
                'cluster_id': idx,
                'coverage_score': coverage['score'],
                'matched_topics': coverage['matched_topics'],
                'is_covered': coverage['score'] > 0.3  # 30% threshold
            })

        # Identify present and missing clusters
        clusters_present = [
            c['cluster_id'] for c in cluster_coverage if c['is_covered']
        ]
        clusters_missing = [
            c['cluster_id'] for c in cluster_coverage if not c['is_covered']
        ]

        # Calculate overall coverage percentage
        coverage_percentage = (len(clusters_present) / len(clusters)) * 100

        # Prioritize missing clusters
        recommendations_priority = self._prioritize_recommendations(
            clusters_missing,
            clusters,
            cluster_coverage
        )

        logger.info(
            f"Analysis complete: {coverage_percentage:.1f}% coverage, "
            f"{len(clusters_present)} clusters present, {len(clusters_missing)} missing"
        )

        return {
            'topics_found': user_topics,
            'clusters_present': clusters_present,
            'clusters_missing': clusters_missing,
            'coverage_percentage': round(coverage_percentage, 1),
            'topic_coverage': {
                c['cluster_id']: {
                    'score': round(c['coverage_score'], 3),
                    'matched_topics': c['matched_topics']
                }
                for c in cluster_coverage
            },
            'recommendations_priority': recommendations_priority
        }

    def _extract_user_topics(self, user_content: Dict[str, Any]) -> List[str]:
        """
        Extract topics from user's content (H2s, H3s, key paragraphs)

        Args:
            user_content: Scraped content dictionary

        Returns:
            List of topic strings
        """
        topics = []

        # Add H1 as primary topic
        if user_content.get('h1'):
            topics.append(user_content['h1'])

        # Add all H2s (main sections)
        if user_content.get('h2s'):
            topics.extend(user_content['h2s'])

        # Add H3s (subtopics)
        if user_content.get('h3s'):
            # Limit H3s to avoid noise
            topics.extend(user_content['h3s'][:10])

        # Filter out very short topics (likely noise)
        topics = [t for t in topics if len(t) > 3]

        logger.info(f"Extracted {len(topics)} topics from user content")

        return topics

    def _calculate_cluster_coverage(
        self,
        user_embeddings: np.ndarray,
        user_topics: List[str],
        cluster: Dict[str, Any]
    ) -> Dict[str, Any]:
        """
        Calculate how well user's content covers a specific cluster

        Args:
            user_embeddings: Embeddings of user's topics
            user_topics: List of user topic strings
            cluster: Cluster dictionary

        Returns:
            Coverage score (0-1) and matched topics
        """
        # Get cluster centroid
        cluster_centroid = np.array(cluster['centroid'])

        # Calculate similarity between each user topic and cluster centroid
        similarities = []
        matched_topics = []

        for user_embedding, user_topic in zip(user_embeddings, user_topics):
            # Cosine similarity (embeddings are already normalized)
            similarity = float(np.dot(user_embedding, cluster_centroid))
            similarities.append(similarity)

            # Consider topic "matched" if similarity > 0.5
            if similarity > 0.5:
                matched_topics.append({
                    'topic': user_topic,
                    'similarity': round(similarity, 3)
                })

        # Coverage score: max similarity (best match)
        coverage_score = max(similarities) if similarities else 0.0

        return {
            'score': coverage_score,
            'matched_topics': matched_topics
        }

    def _prioritize_recommendations(
        self,
        missing_cluster_ids: List[int],
        clusters: List[Dict],
        cluster_coverage: List[Dict]
    ) -> List[int]:
        """
        Prioritize missing clusters by importance

        Args:
            missing_cluster_ids: IDs of clusters user is missing
            clusters: Full list of clusters
            cluster_coverage: Coverage analysis for each cluster

        Returns:
            List of cluster IDs sorted by priority (high to low)
        """
        priorities = []

        for cluster_id in missing_cluster_ids:
            cluster = clusters[cluster_id]
            coverage = cluster_coverage[cluster_id]

            # Priority factors:
            # 1. Cluster size (more queries = more important)
            # 2. Content type (pillar > cluster > supporting)
            # 3. Intent type (informational/commercial > others)

            size_score = cluster['size'] / 10  # Normalize
            content_type_scores = {
                'pillar': 3.0,
                'cluster': 2.0,
                'supporting': 1.0
            }
            intent_type_scores = {
                'informational': 2.0,
                'commercial': 1.8,
                'transactional': 1.5,
                'navigational': 1.0
            }

            content_score = content_type_scores.get(
                cluster.get('content_type', 'supporting'),
                1.0
            )
            intent_score = intent_type_scores.get(
                cluster.get('intent_type', 'informational'),
                1.0
            )

            # Calculate total priority score
            priority_score = size_score * content_score * intent_score

            priorities.append({
                'cluster_id': cluster_id,
                'priority_score': priority_score
            })

        # Sort by priority (descending)
        priorities.sort(key=lambda x: x['priority_score'], reverse=True)

        # Return just the IDs in priority order
        return [p['cluster_id'] for p in priorities]

    def calculate_semantic_gap(
        self,
        user_content: Dict[str, Any],
        competitor_keywords: List[str]
    ) -> Dict[str, Any]:
        """
        Calculate semantic gap between user content and competitors

        Args:
            user_content: User's scraped content
            competitor_keywords: Keywords from competitor analysis

        Returns:
            Gap analysis with missing topics
        """
        logger.info("Calculating semantic gap vs competitors...")

        user_topics = self._extract_user_topics(user_content)

        if not user_topics or not competitor_keywords:
            return {
                'gap_size': 0,
                'missing_keywords': [],
                'coverage_ratio': 0.0
            }

        # Encode both sets
        user_embeddings = self.embedding_service.encode(user_topics)
        competitor_embeddings = self.embedding_service.encode(competitor_keywords)

        # For each competitor keyword, find best match in user content
        missing_keywords = []

        for comp_keyword, comp_embedding in zip(competitor_keywords, competitor_embeddings):
            # Find similarity to all user topics
            similarities = [
                float(np.dot(user_emb, comp_embedding))
                for user_emb in user_embeddings
            ]

            max_similarity = max(similarities) if similarities else 0.0

            # If no good match found (< 0.4), consider it a gap
            if max_similarity < 0.4:
                missing_keywords.append({
                    'keyword': comp_keyword,
                    'max_similarity': round(max_similarity, 3)
                })

        gap_size = len(missing_keywords)
        coverage_ratio = 1.0 - (gap_size / len(competitor_keywords))

        logger.info(f"Gap analysis: {gap_size} missing topics, {coverage_ratio:.2%} coverage")

        return {
            'gap_size': gap_size,
            'missing_keywords': missing_keywords[:20],  # Top 20
            'coverage_ratio': round(coverage_ratio, 3),
            'total_competitor_keywords': len(competitor_keywords),
            'user_topic_count': len(user_topics)
        }
