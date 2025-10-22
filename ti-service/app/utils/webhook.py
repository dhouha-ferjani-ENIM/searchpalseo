"""Webhook sender with HMAC signature"""
import json
import hmac
import hashlib
import httpx
import logging
from typing import Dict, Any

logger = logging.getLogger(__name__)


class WebhookSender:
    """Send webhooks to Laravel with HMAC signature"""

    def __init__(self, webhook_url: str, secret: str):
        self.webhook_url = webhook_url
        self.secret = secret

    def _generate_signature(self, payload: bytes) -> str:
        """Generate HMAC-SHA256 signature for payload"""
        signature = hmac.new(
            self.secret.encode(),
            payload,
            hashlib.sha256
        ).hexdigest()
        return f"sha256={signature}"

    async def send(self, payload: Dict[str, Any], max_retries: int = 3) -> bool:
        """
        Send webhook with retries

        Args:
            payload: Dictionary to send as JSON
            max_retries: Maximum number of retry attempts

        Returns:
            bool: True if successful, False otherwise
        """
        payload_json = json.dumps(payload)
        payload_bytes = payload_json.encode('utf-8')
        signature = self._generate_signature(payload_bytes)

        headers = {
            'Content-Type': 'application/json',
            'X-TI-Signature': signature,
        }

        async with httpx.AsyncClient() as client:
            for attempt in range(max_retries):
                try:
                    response = await client.post(
                        self.webhook_url,
                        content=payload_bytes,
                        headers=headers,
                        timeout=30.0
                    )

                    if response.status_code == 200:
                        logger.info(f"Webhook sent successfully: {payload.get('jobId')}")
                        return True
                    else:
                        logger.warning(
                            f"Webhook failed (attempt {attempt + 1}/{max_retries}): "
                            f"status={response.status_code}, job={payload.get('jobId')}"
                        )

                except Exception as e:
                    logger.error(
                        f"Webhook error (attempt {attempt + 1}/{max_retries}): {e}, "
                        f"job={payload.get('jobId')}"
                    )

                # Exponential backoff
                if attempt < max_retries - 1:
                    await asyncio.sleep(2 ** attempt)

        logger.error(f"Webhook failed after {max_retries} attempts: {payload.get('jobId')}")
        return False


import asyncio  # Import at bottom to avoid circular import
