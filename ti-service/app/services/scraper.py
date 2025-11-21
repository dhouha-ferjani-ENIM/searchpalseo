"""Web content scraping service for BROWNFIELD analysis"""
import httpx
import logging
from typing import Dict, Any, List, Optional
from bs4 import BeautifulSoup
from urllib.parse import urlparse

logger = logging.getLogger(__name__)


class ContentScraperService:
    """Scrape and extract content from web pages"""

    def __init__(self, timeout: int = 30):
        """
        Initialize scraper service

        Args:
            timeout: Request timeout in seconds (default 30)
        """
        self.timeout = timeout
        self.headers = {
            'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Accept': 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Accept-Language': 'en-US,en;q=0.9',
            'Accept-Encoding': 'gzip, deflate',
            'Connection': 'keep-alive',
        }

    async def scrape_url(self, url: str) -> Dict[str, Any]:
        """
        Scrape content from a URL

        Args:
            url: Target URL to scrape

        Returns:
            Dictionary with extracted content and metadata

        Raises:
            Exception: If scraping fails
        """
        logger.info(f"Scraping URL: {url}")

        try:
            # Validate URL
            parsed = urlparse(url)
            if not parsed.scheme or not parsed.netloc:
                raise ValueError(f"Invalid URL format: {url}")

            # Fetch HTML
            async with httpx.AsyncClient() as client:
                response = await client.get(
                    url,
                    headers=self.headers,
                    timeout=self.timeout,
                    follow_redirects=True
                )
                response.raise_for_status()

                html = response.text
                content_type = response.headers.get('content-type', '')

                # Check if HTML
                if 'text/html' not in content_type:
                    logger.warning(f"Non-HTML content type: {content_type}")

            # Extract content
            extracted = self.extract_content(html)
            extracted['url'] = url
            extracted['status_code'] = response.status_code
            extracted['content_type'] = content_type

            logger.info(f"Successfully scraped {url}: {extracted['word_count']} words, {len(extracted['h2s'])} H2s")

            return extracted

        except httpx.HTTPError as e:
            logger.error(f"HTTP error scraping {url}: {e}")
            raise Exception(f"Failed to fetch URL: {str(e)}")
        except Exception as e:
            logger.error(f"Error scraping {url}: {e}")
            raise

    def extract_content(self, html: str) -> Dict[str, Any]:
        """
        Extract structured content from HTML

        Args:
            html: Raw HTML string

        Returns:
            Dictionary with title, headings, paragraphs, word count, etc.
        """
        soup = BeautifulSoup(html, 'lxml')

        # Remove script and style tags
        for tag in soup(['script', 'style', 'nav', 'footer', 'header', 'aside']):
            tag.decompose()

        # Extract title
        title = self._extract_title(soup)

        # Extract H1
        h1 = self._extract_h1(soup)

        # Extract headings
        h2s = self._extract_headings(soup, 'h2')
        h3s = self._extract_headings(soup, 'h3')

        # Extract paragraphs
        paragraphs = self._extract_paragraphs(soup)

        # Extract links
        internal_links, external_links = self._extract_links(soup)

        # Calculate word count
        word_count = self._calculate_word_count(soup)

        # Check for schema markup
        has_schema = self._has_schema(soup)

        return {
            'title': title,
            'h1': h1,
            'h2s': h2s,
            'h3s': h3s,
            'h2_count': len(h2s),
            'h3_count': len(h3s),
            'paragraphs': paragraphs,
            'paragraph_count': len(paragraphs),
            'word_count': word_count,
            'internal_links_count': len(internal_links),
            'external_links_count': len(external_links),
            'has_schema': has_schema,
            'html': html  # Store original HTML for reference
        }

    def _extract_title(self, soup: BeautifulSoup) -> str:
        """Extract page title"""
        if soup.title:
            return soup.title.string.strip() if soup.title.string else ''

        # Fallback to og:title
        og_title = soup.find('meta', property='og:title')
        if og_title and og_title.get('content'):
            return og_title['content'].strip()

        return ''

    def _extract_h1(self, soup: BeautifulSoup) -> str:
        """Extract H1 heading"""
        h1_tag = soup.find('h1')
        if h1_tag:
            return h1_tag.get_text(strip=True)
        return ''

    def _extract_headings(self, soup: BeautifulSoup, tag: str) -> List[str]:
        """Extract all headings of a specific level"""
        headings = []
        for heading in soup.find_all(tag):
            text = heading.get_text(strip=True)
            if text:
                headings.append(text)
        return headings

    def _extract_paragraphs(self, soup: BeautifulSoup) -> List[str]:
        """Extract paragraph text"""
        paragraphs = []
        for p in soup.find_all('p'):
            text = p.get_text(strip=True)
            # Only include paragraphs with meaningful content (>20 chars)
            if text and len(text) > 20:
                paragraphs.append(text)
        return paragraphs

    def _extract_links(self, soup: BeautifulSoup) -> tuple:
        """Extract internal and external links"""
        internal_links = []
        external_links = []

        for link in soup.find_all('a', href=True):
            href = link['href']

            # Skip anchors and javascript
            if href.startswith('#') or href.startswith('javascript:'):
                continue

            # Check if external
            if href.startswith('http://') or href.startswith('https://'):
                external_links.append(href)
            else:
                internal_links.append(href)

        return internal_links, external_links

    def _calculate_word_count(self, soup: BeautifulSoup) -> int:
        """Calculate word count from body text"""
        # Get main content
        main_content = soup.find('main') or soup.find('article') or soup.find('body')

        if not main_content:
            return 0

        # Get all text
        text = main_content.get_text(separator=' ', strip=True)

        # Count words (split by whitespace)
        words = text.split()

        # Filter out very short "words" (likely artifacts)
        meaningful_words = [w for w in words if len(w) > 1]

        return len(meaningful_words)

    def _has_schema(self, soup: BeautifulSoup) -> bool:
        """Check if page has schema.org markup"""
        # Check for JSON-LD
        if soup.find('script', type='application/ld+json'):
            return True

        # Check for microdata
        if soup.find(attrs={'itemtype': True}):
            return True

        # Check for RDFa
        if soup.find(attrs={'typeof': True}):
            return True

        return False
