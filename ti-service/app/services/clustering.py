"""Demo clustering service using KMeans (no compilation required)"""
import logging
import numpy as np
from typing import List, Dict
from sklearn.cluster import KMeans
from sklearn.metrics import silhouette_score
from collections import Counter

logger = logging.getLogger(__name__)


class ClusteringService:
    """Service for clustering text embeddings using KMeans"""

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
            min_samples: Minimum samples in neighborhood for core point (not used in KMeans)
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
        Perform KMeans clustering on embeddings

        Args:
            embeddings: numpy array of embeddings (n_samples, n_features)
            queries: List of query strings corresponding to embeddings

        Returns:
            Dictionary containing:
                - labels: Cluster labels for each query
                - n_clusters: Number of clusters found
                - noise_count: Number of noise points (always 0 for KMeans)
                - clusters: List of cluster dictionaries
        """
        logger.info(f"Clustering {len(queries)} queries using KMeans (demo mode)")

        n_samples = len(queries)

        # Handle edge case: single query
        if n_samples < 2:
            logger.warning(f"Only {n_samples} sample(s) - creating single cluster")
            return {
                'labels': np.array([0]),
                'n_clusters': 1,
                'noise_count': 0,
                'clusters': [{
                    'cluster_id': 0,
                    'cluster_name': f"Cluster 0: {queries[0][:50]}",
                    'size': 1,
                    'representative_query': queries[0],
                    'queries': queries,
                    'centroid': embeddings[0].tolist(),
                    'avg_distance_to_centroid': 0.0
                }],
                'silhouette_score': 0.0
            }

        # Determine optimal number of clusters
        n_clusters = self._estimate_n_clusters(n_samples)

        logger.info(f"Using {n_clusters} clusters for {n_samples} samples")

        # Perform KMeans clustering
        kmeans = KMeans(
            n_clusters=n_clusters,
            random_state=42,
            n_init=10,
            max_iter=300
        )

        labels = kmeans.fit_predict(embeddings)

        # Calculate cluster quality score
        if n_clusters > 1 and n_samples > n_clusters:
            try:
                silhouette_avg = silhouette_score(embeddings, labels)
                logger.info(f"Silhouette score: {silhouette_avg:.3f}")
            except:
                silhouette_avg = 0.0
        else:
            silhouette_avg = 0.0

        # Group into clusters
        clusters = self._group_clusters(labels, queries, embeddings, kmeans)

        return {
            'labels': labels,
            'n_clusters': n_clusters,
            'noise_count': 0,  # KMeans doesn't have noise
            'clusters': clusters,
            'silhouette_score': silhouette_avg
        }

    def _estimate_n_clusters(self, n_samples: int) -> int:
        """
        Estimate optimal number of clusters based on sample size

        Args:
            n_samples: Number of samples to cluster

        Returns:
            Estimated number of clusters
        """
        if n_samples < 2:
            return 1  # Can't cluster less than 2 samples
        elif n_samples < 20:
            return min(2, n_samples)
        elif n_samples < 50:
            return 3
        elif n_samples < 100:
            return max(3, n_samples // 20)
        elif n_samples < 200:
            return max(5, n_samples // 25)
        else:
            return max(8, min(15, n_samples // 30))

    def _group_clusters(
        self,
        labels: np.ndarray,
        queries: List[str],
        embeddings: np.ndarray,
        kmeans: KMeans
    ) -> List[Dict]:
        """
        Group queries into cluster dictionaries

        Args:
            labels: Cluster labels
            queries: List of queries
            embeddings: Embedding vectors
            kmeans: Fitted KMeans model

        Returns:
            List of cluster dictionaries
        """
        clusters = []
        unique_labels = sorted(set(labels))

        for cluster_id in unique_labels:
            # Get queries in this cluster
            cluster_mask = labels == cluster_id
            cluster_queries = [q for q, m in zip(queries, cluster_mask) if m]
            cluster_embeddings = embeddings[cluster_mask]

            if len(cluster_queries) == 0:
                continue

            # Get centroid
            centroid = kmeans.cluster_centers_[cluster_id]

            # Find representative query (closest to centroid)
            distances = np.linalg.norm(cluster_embeddings - centroid, axis=1)
            representative_idx = np.argmin(distances)
            representative_query = cluster_queries[representative_idx]

            clusters.append({
                'cluster_id': int(cluster_id),
                'cluster_name': f"Cluster {cluster_id}: {representative_query[:50]}",
                'size': len(cluster_queries),
                'representative_query': representative_query,
                'queries': cluster_queries,
                'centroid': centroid.tolist(),
                'avg_distance_to_centroid': float(np.mean(distances))
            })

        # Sort by size (largest first)
        clusters.sort(key=lambda x: x['size'], reverse=True)

        logger.info(f"Created {len(clusters)} clusters")
        for cluster in clusters:
            logger.info(f"  Cluster {cluster['cluster_id']}: {cluster['size']} queries - {cluster['representative_query']}")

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
            cluster['intent_type'] = self._classify_intent(cluster['queries'])

        return clusters

    def _classify_intent(self, queries: List[str]) -> str:
        """
        Classify intent type based on query keywords

        Args:
            queries: List of queries in cluster

        Returns:
            Intent type: informational, commercial, transactional, or navigational
        """
        commercial_keywords = ['buy', 'price', 'cost', 'cheap', 'discount', 'best', 'top', 'review']
        transactional_keywords = ['download', 'sign up', 'register', 'subscribe', 'order', 'purchase']
        navigational_keywords = ['login', 'official', 'website', 'page', 'site']

        commercial_count = 0
        transactional_count = 0
        navigational_count = 0

        for query in queries:
            query_lower = query.lower()

            if any(kw in query_lower for kw in commercial_keywords):
                commercial_count += 1
            if any(kw in query_lower for kw in transactional_keywords):
                transactional_count += 1
            if any(kw in query_lower for kw in navigational_keywords):
                navigational_count += 1

        # Determine dominant intent
        total = len(queries)
        commercial_pct = commercial_count / total
        transactional_pct = transactional_count / total
        navigational_pct = navigational_count / total

        if transactional_pct > 0.3:
            return 'transactional'
        elif commercial_pct > 0.3:
            return 'commercial'
        elif navigational_pct > 0.3:
            return 'navigational'
        else:
            return 'informational'

    def determine_content_types(self, clusters: List[Dict]) -> List[Dict]:
        """
        Determine content type (pillar/cluster/supporting) based on cluster size

        Args:
            clusters: List of cluster dictionaries

        Returns:
            Clusters with content_type field added
        """
        if not clusters:
            return clusters

        # Sort by size to determine hierarchy
        sorted_clusters = sorted(clusters, key=lambda x: x['size'], reverse=True)

        # Largest cluster(s) are pillar content
        max_size = sorted_clusters[0]['size']

        for cluster in clusters:
            size = cluster['size']

            if size >= max_size * 0.7:  # Within 70% of largest
                cluster['content_type'] = 'pillar'
            elif size >= max_size * 0.3:  # Medium sized
                cluster['content_type'] = 'cluster'
            else:  # Smaller clusters
                cluster['content_type'] = 'supporting'

        return clusters
