"""Clustering service using HDBSCAN"""
import logging
import numpy as np
from typing import List, Dict, Tuple
import hdbscan
from sklearn.preprocessing import StandardScaler
from collections import Counter

logger = logging.getLogger(__name__)


class ClusteringService:
    """Service for clustering text embeddings"""

    def __init__(
        self,
        min_cluster_size: int = 6,
        min_samples: int = 3,
        metric: str = 'euclidean'
    ):
        """
        Initialize clustering service

        Args:
            min_cluster_size: Minimum size for a cluster
            min_samples: Minimum samples in neighborhood for core point
            metric: Distance metric to use
        """
        self.min_cluster_size = min_cluster_size
        self.min_samples = min_samples
        self.metric = metric

    def cluster(
        self,
        embeddings: np.ndarray,
        queries: List[str]
    ) -> Dict[str, any]:
        """
        Perform HDBSCAN clustering on embeddings

        Args:
            embeddings: numpy array of embeddings (n_samples, n_features)
            queries: List of query strings corresponding to embeddings

        Returns:
            Dictionary containing:
                - labels: Cluster labels for each query
                - n_clusters: Number of clusters found
                - noise_count: Number of noise points (label=-1)
                - clusters: List of cluster dictionaries
        """
        logger.info(f"Clustering {len(queries)} queries with HDBSCAN...")

        # Perform clustering
        clusterer = hdbscan.HDBSCAN(
            min_cluster_size=self.min_cluster_size,
            min_samples=self.min_samples,
            metric=self.metric,
            cluster_selection_method='eom'  # Excess of mass
        )

        labels = clusterer.fit_predict(embeddings)

        # Count clusters (excluding noise with label=-1)
        n_clusters = len(set(labels)) - (1 if -1 in labels else 0)
        noise_count = list(labels).count(-1)

        logger.info(
            f"Clustering complete: {n_clusters} clusters, "
            f"{noise_count} noise points ({noise_count/len(labels)*100:.1f}%)"
        )

        # Group queries by cluster
        clusters = self._group_clusters(labels, queries, embeddings, clusterer)

        return {
            'labels': labels.tolist(),
            'n_clusters': n_clusters,
            'noise_count': noise_count,
            'clusters': clusters,
            'probabilities': clusterer.probabilities_.tolist() if hasattr(clusterer, 'probabilities_') else []
        }

    def _group_clusters(
        self,
        labels: np.ndarray,
        queries: List[str],
        embeddings: np.ndarray,
        clusterer: hdbscan.HDBSCAN
    ) -> List[Dict]:
        """
        Group queries into cluster dictionaries

        Args:
            labels: Cluster labels
            queries: Query strings
            embeddings: Query embeddings
            clusterer: Fitted HDBSCAN object

        Returns:
            List of cluster dictionaries
        """
        clusters = []

        # Get unique cluster labels (excluding noise)
        unique_labels = sorted(set(labels))
        if -1 in unique_labels:
            unique_labels.remove(-1)

        for cluster_id in unique_labels:
            # Get indices for this cluster
            indices = np.where(labels == cluster_id)[0]

            # Get queries and embeddings for this cluster
            cluster_queries = [queries[i] for i in indices]
            cluster_embeddings = embeddings[indices]

            # Calculate cluster centroid
            centroid = cluster_embeddings.mean(axis=0)

            # Find most central query (closest to centroid)
            distances = np.linalg.norm(cluster_embeddings - centroid, axis=1)
            central_idx = indices[np.argmin(distances)]
            representative_query = queries[central_idx]

            # Sort queries by distance to centroid
            sorted_indices = np.argsort(distances)
            sorted_queries = [cluster_queries[i] for i in sorted_indices]

            clusters.append({
                'cluster_id': int(cluster_id),
                'size': len(indices),
                'queries': sorted_queries,
                'representative_query': representative_query,
                'centroid': centroid.tolist(),
            })

        # Sort clusters by size (largest first)
        clusters.sort(key=lambda x: x['size'], reverse=True)

        return clusters

    def assign_intent_types(self, clusters: List[Dict]) -> List[Dict]:
        """
        Assign intent types to clusters based on query patterns

        Args:
            clusters: List of cluster dictionaries

        Returns:
            Clusters with intent_type field added
        """
        for cluster in clusters:
            intent = self._classify_intent(cluster['queries'])
            cluster['intent_type'] = intent

        return clusters

    def _classify_intent(self, queries: List[str]) -> str:
        """
        Classify cluster intent based on query patterns

        Args:
            queries: List of queries in cluster

        Returns:
            Intent type: informational, commercial, transactional, navigational
        """
        # Simple heuristic-based classification
        commercial_keywords = ['buy', 'price', 'cost', 'cheap', 'discount', 'deal', 'sale']
        transactional_keywords = ['download', 'sign up', 'register', 'free', 'trial', 'order']
        navigational_keywords = ['login', 'sign in', 'official', 'website']
        question_words = ['what', 'why', 'how', 'when', 'where', 'who', 'which']

        queries_lower = [q.lower() for q in queries]
        text = ' '.join(queries_lower)

        commercial_score = sum(1 for kw in commercial_keywords if kw in text)
        transactional_score = sum(1 for kw in transactional_keywords if kw in text)
        navigational_score = sum(1 for kw in navigational_keywords if kw in text)
        informational_score = sum(1 for qw in question_words if any(qw in q for q in queries_lower))

        scores = {
            'commercial': commercial_score,
            'transactional': transactional_score,
            'navigational': navigational_score,
            'informational': informational_score
        }

        # Return intent with highest score, default to informational
        max_intent = max(scores.items(), key=lambda x: x[1])

        if max_intent[1] == 0:
            return 'informational'

        return max_intent[0]

    def determine_content_types(self, clusters: List[Dict]) -> List[Dict]:
        """
        Determine content type (pillar/cluster/supporting) for each cluster

        Args:
            clusters: List of cluster dictionaries

        Returns:
            Clusters with content_type field added
        """
        if not clusters:
            return clusters

        # Largest cluster is usually pillar content
        clusters[0]['content_type'] = 'pillar'

        # Medium clusters are cluster content
        for cluster in clusters[1:]:
            if cluster['size'] >= self.min_cluster_size * 2:
                cluster['content_type'] = 'cluster'
            else:
                cluster['content_type'] = 'supporting'

        return clusters
