"""Embeddings generation service using Sentence Transformers"""
import logging
import numpy as np
from typing import List
from sentence_transformers import SentenceTransformer
from functools import lru_cache

logger = logging.getLogger(__name__)


@lru_cache(maxsize=1)
def get_embedding_model(model_name: str = "sentence-transformers/paraphrase-multilingual-mpnet-base-v2"):
    """
    Get cached embedding model

    Using lru_cache ensures model is loaded only once and reused across tasks
    """
    logger.info(f"Loading embedding model: {model_name}")
    model = SentenceTransformer(model_name)
    logger.info(f"Model loaded successfully. Dimension: {model.get_sentence_embedding_dimension()}")
    return model


class EmbeddingService:
    """Service for generating text embeddings"""

    def __init__(self, model_name: str = "sentence-transformers/paraphrase-multilingual-mpnet-base-v2"):
        self.model_name = model_name
        self.model = get_embedding_model(model_name)
        self.dimension = self.model.get_sentence_embedding_dimension()

    def encode(
        self,
        texts: List[str],
        batch_size: int = 32,
        show_progress: bool = False
    ) -> np.ndarray:
        """
        Generate embeddings for a list of texts

        Args:
            texts: List of text strings to embed
            batch_size: Batch size for encoding
            show_progress: Show progress bar

        Returns:
            numpy array of shape (len(texts), dimension)
        """
        logger.info(f"Encoding {len(texts)} texts...")

        embeddings = self.model.encode(
            texts,
            batch_size=batch_size,
            show_progress_bar=show_progress,
            convert_to_numpy=True,
            normalize_embeddings=True  # L2 normalization for cosine similarity
        )

        logger.info(f"Generated embeddings: shape={embeddings.shape}")
        return embeddings

    def encode_query(self, query: str) -> np.ndarray:
        """
        Encode a single query

        Args:
            query: Text query to embed

        Returns:
            numpy array of shape (dimension,)
        """
        embedding = self.model.encode(query, convert_to_numpy=True, normalize_embeddings=True)
        return embedding

    def compute_similarity(self, embedding1: np.ndarray, embedding2: np.ndarray) -> float:
        """
        Compute cosine similarity between two embeddings

        Args:
            embedding1: First embedding vector
            embedding2: Second embedding vector

        Returns:
            Cosine similarity score (0 to 1)
        """
        # Since embeddings are normalized, dot product = cosine similarity
        similarity = np.dot(embedding1, embedding2)
        return float(similarity)

    def find_similar(
        self,
        query_embedding: np.ndarray,
        embeddings: np.ndarray,
        top_k: int = 10
    ) -> List[tuple]:
        """
        Find most similar embeddings to a query

        Args:
            query_embedding: Query embedding vector
            embeddings: Matrix of embeddings to search
            top_k: Number of results to return

        Returns:
            List of (index, similarity_score) tuples
        """
        # Compute similarities
        similarities = np.dot(embeddings, query_embedding)

        # Get top-k indices
        top_indices = np.argsort(similarities)[::-1][:top_k]

        # Return (index, score) pairs
        results = [(int(idx), float(similarities[idx])) for idx in top_indices]

        return results
