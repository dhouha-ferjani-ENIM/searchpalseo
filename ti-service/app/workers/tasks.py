"""Celery tasks for processing TI jobs"""
import logging
import asyncio
from typing import Dict, Any
from celery import Task

from app.workers.celery_app import celery_app
from app.core.config import get_settings
from app.services.dataforseo import DataForSEOClient
from app.services.embeddings import EmbeddingService
from app.services.clustering import ClusteringService
from app.services.pagespec import PageSpecGenerator
from app.services.storage import StorageService
from app.utils.webhook import WebhookSender
from app.utils.cost import CostCalculator

logger = logging.getLogger(__name__)

settings = get_settings()


class CallbackTask(Task):
    """Base task class that sends webhooks"""

    def on_failure(self, exc, task_id, args, kwargs, einfo):
        """Send failure webhook"""
        logger.error(f"Task {task_id} failed: {exc}")

        # Send failure webhook
        job_request = args[1] if len(args) > 1 else {}

        webhook_payload = {
            'event': 'job.failed',
            'jobId': task_id,
            'mode': job_request.get('mode', 'GREENFIELD'),
            'status': 'FAILED',
            'error': str(exc),
            'metadata': job_request.get('metadata', {})
        }

        # Send webhook asynchronously
        loop = asyncio.new_event_loop()
        asyncio.set_event_loop(loop)
        try:
            loop.run_until_complete(self._send_webhook(webhook_payload))
        finally:
            loop.close()

    async def _send_webhook(self, payload: Dict[str, Any]):
        """Send webhook helper"""
        try:
            webhook_sender = WebhookSender(
                settings.laravel_webhook_url,
                settings.webhook_secret
            )
            await webhook_sender.send(payload)
        except Exception as e:
            logger.error(f"Failed to send webhook: {e}")


@celery_app.task(base=CallbackTask, bind=True, name='process_ti_job')
def process_ti_job(self, job_id: str, job_request: Dict[str, Any]):
    """
    Main task for processing Topical Intelligence jobs

    Args:
        job_id: Unique job identifier
        job_request: Job configuration from API request

    Returns:
        Dictionary with job results
    """
    logger.info(f"Processing TI job {job_id}")

    # Initialize cost calculator
    cost_calc = CostCalculator()

    try:
        # Send job.started webhook
        loop = asyncio.new_event_loop()
        asyncio.set_event_loop(loop)
        try:
            loop.run_until_complete(_send_started_webhook(job_id, job_request))
        finally:
            loop.close()

        # Extract job configuration
        mode = job_request['mode']
        seed = job_request['seed']
        options = job_request.get('options', {})

        seed_keyword = seed['text']
        locale_parts = seed.get('locale', 'en-US').split('-')
        language = locale_parts[0]
        location = seed.get('geo', 'United States')

        # Step 1: Collect queries from DataForSEO
        logger.info(f"Step 1: Collecting queries for '{seed_keyword}'")
        dataforseo_client = DataForSEOClient(
            settings.dataforseo_login,
            settings.dataforseo_password
        )

        # Fix for Windows/Celery: Create new event loop instead of asyncio.run()
        loop = asyncio.new_event_loop()
        asyncio.set_event_loop(loop)
        try:
            all_queries = loop.run_until_complete(
                dataforseo_client.collect_all_queries(
                    seed_keyword=seed_keyword,
                    location=location,
                    language=language,
                    paa_depth=options.get('paaDepth', 2),
                    sources=options.get('sources', ['paa', 'related', 'autocomplete'])
                )
            )
        finally:
            loop.close()

        # Track DataForSEO costs
        cost_calc.add_serp_call(1)  # Initial SERP
        cost_calc.add_paa_calls(len(all_queries['paa']))
        cost_calc.add_related_calls(len(all_queries['related']) // 5)  # Estimate
        cost_calc.add_autocomplete_calls(1)

        # Flatten all queries
        all_query_list = (
            all_queries['seed'] +
            all_queries['paa'] +
            all_queries['related'] +
            all_queries['autocomplete']
        )

        # Deduplicate
        unique_queries = list(set(all_query_list))
        logger.info(f"Collected {len(unique_queries)} unique queries")

        # Step 2: Generate embeddings
        logger.info("Step 2: Generating embeddings")
        embedding_service = EmbeddingService(settings.embedding_model)
        embeddings = embedding_service.encode(unique_queries, show_progress=False)

        # Step 3: Cluster queries
        logger.info("Step 3: Clustering queries")
        clustering_service = ClusteringService(
            min_cluster_size=options.get('cluster', {}).get('minClusterSize', 6)
        )

        clustering_result = clustering_service.cluster(embeddings, unique_queries)
        clusters = clustering_result['clusters']

        # Assign intent types and content types
        clusters = clustering_service.assign_intent_types(clusters)
        clusters = clustering_service.determine_content_types(clusters)

        logger.info(f"Created {len(clusters)} topic clusters")

        # Step 4: Generate PageSpecs
        logger.info("Step 4: Generating PageSpecs")
        pagespec_generator = PageSpecGenerator()
        pagespecs = pagespec_generator.generate_specs(clusters)

        # Step 5: Upload artifacts to S3
        logger.info("Step 5: Uploading artifacts")
        storage_service = StorageService(
            endpoint=settings.s3_endpoint,
            access_key=settings.s3_access_key,
            secret_key=settings.s3_secret_key,
            bucket=settings.s3_bucket
        )

        # Prepare IA data
        ia_data = {
            'job_id': job_id,
            'mode': mode,
            'seed_keyword': seed_keyword,
            'clusters': clusters,
            'total_queries': len(unique_queries),
            'n_clusters': len(clusters)
        }

        # Upload artifacts
        artifact_urls = storage_service.upload_artifacts(
            job_id,
            ia_data,
            pagespecs,
            clusters
        )

        # Calculate costs
        cost_breakdown = cost_calc.get_breakdown()
        total_cost = cost_calc.calculate_total()

        # Prepare summary
        summary = {
            'clusters': len(clusters),
            'pagesNew': len([p for p in pagespecs if p['page_type'] == 'NEW']),
            'pagesRewrite': len([p for p in pagespecs if p['page_type'] == 'REWRITE']),
            'cannibalizedQueries': 0,  # TODO: Implement cannibalization detection
        }

        # Step 6: Send completion webhook
        logger.info("Step 6: Sending completion webhook")
        webhook_payload = {
            'event': 'job.completed',
            'jobId': job_id,
            'mode': mode,
            'status': 'COMPLETE',
            'summary': summary,
            'artifacts': artifact_urls,
            'cost': total_cost,
            'tokens_used': 0,  # Using local model
            'dataforseo_credits_used': cost_calc.get_dataforseo_credits(),
            'metadata': job_request.get('metadata', {})
        }

        loop = asyncio.new_event_loop()
        asyncio.set_event_loop(loop)
        try:
            loop.run_until_complete(_send_webhook(webhook_payload))
        finally:
            loop.close()

        logger.info(f"Job {job_id} completed successfully. Cost: ${total_cost}")

        return {
            'status': 'COMPLETE',
            'summary': summary,
            'artifacts': artifact_urls,
            'cost': total_cost
        }

    except Exception as e:
        logger.error(f"Error processing job {job_id}: {e}", exc_info=True)
        raise


async def _send_started_webhook(job_id: str, job_request: Dict[str, Any]):
    """Send job.started webhook"""
    webhook_sender = WebhookSender(
        settings.laravel_webhook_url,
        settings.webhook_secret
    )

    payload = {
        'event': 'job.started',
        'jobId': job_id,
        'mode': job_request['mode'],
        'status': 'RUNNING',
        'metadata': job_request.get('metadata', {})
    }

    await webhook_sender.send(payload)


async def _send_webhook(payload: Dict[str, Any]):
    """Send webhook helper"""
    webhook_sender = WebhookSender(
        settings.laravel_webhook_url,
        settings.webhook_secret
    )
    await webhook_sender.send(payload)
