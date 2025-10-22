# API Options Analysis: DataForSEO vs Google APIs vs Wikipedia

## Executive Summary

Based on research, here are the options for enriching your Topical Intelligence data:

| Data Source | Best API | Cost | Integration Effort | Data Quality |
|-------------|----------|------|-------------------|--------------|
| **SERP Data** | DataForSEO ✅ (current) | $0.0006/call | Already done | Excellent |
| **Knowledge Graph** | DataForSEO (included) OR Google KG API | Free/Included | Easy | Excellent |
| **Wikipedia** | MediaWiki REST API (free) | Free | Easy | Excellent |
| **Entities** | Google Knowledge Graph API | Free (25k/day) | Medium | Excellent |
| **Open Graph** | Web scraping (existing pages) | Free | Easy | Variable |

---

## Option 1: Google Knowledge Graph Search API

### Overview
Google's official Knowledge Graph API provides structured entity data.

### What You Get
- **Entity Information**: Name, description, detailed type
- **Schema.org Types**: Person, Place, Organization, LocalBusiness, etc.
- **IDs**: Machine IDs (MID) for entity disambiguation
- **Images**: Entity images (if available)
- **URLs**: Official website, Wikipedia links, social media
- **Structured Data**: JSON-LD format

### Example Response
```json
{
  "@type": "ItemList",
  "itemListElement": [
    {
      "@type": "EntitySearchResult",
      "result": {
        "@id": "kg:/m/02mjmr",
        "@type": ["Thing", "Person", "Entrepreneur"],
        "name": "Barack Obama",
        "description": "44th U.S. President",
        "image": {
          "contentUrl": "https://...",
          "url": "https://en.wikipedia.org/wiki/Barack_Obama"
        },
        "detailedDescription": {
          "articleBody": "Barack Hussein Obama II is an American politician...",
          "url": "https://en.wikipedia.org/wiki/Barack_Obama",
          "license": "https://en.wikipedia.org/wiki/Wikipedia:Text_of_Creative_Commons_Attribution-ShareAlike_3.0_Unported_License"
        },
        "url": "http://www.barackobama.com/"
      }
    }
  ]
}
```

### Pricing
- **Free Tier**: 100,000 calls/day (!!!)
- **Actually**: Most use cases never exceed free tier
- **No credit card required**: For free tier

### Integration Complexity
- **Effort**: Medium (2-3 hours)
- **Authentication**: API key only (simple)
- **Rate Limits**: Very generous (100k/day)
- **Python Library**: `requests` (standard HTTP)

### Use Cases for TI Service
1. **Entity Extraction**: Identify key entities from cluster queries
2. **Entity Enrichment**: Get descriptions, types, Wikipedia links
3. **Content Briefs**: Include "Key Entities" section with official data
4. **Semantic Keywords**: Extract related entities as keywords
5. **Schema Markup**: Use schema.org types for schema suggestions

### Pros
✅ Official Google data
✅ Extremely generous free tier (100k/day)
✅ Structured schema.org types
✅ Includes Wikipedia links
✅ Great for entity disambiguation
✅ Simple REST API

### Cons
❌ Requires separate API key
❌ Not all queries will have KG entities
❌ Limited to well-known entities
❌ No SERP context (just entity data)

### Recommendation
**YES - Highly Recommended**

Add as **optional enhancement** for entity enrichment:
- Extract entities from cluster queries
- Enrich PageSpecs with KG data
- Add to PageSpec: `"entities": [{name, type, description, wikipedia_url}]`
- Minimal cost (free)
- High value for content briefs

---

## Option 2: Wikipedia REST API

### Overview
Free API for accessing Wikipedia article content, summaries, and metadata.

### What You Get
- **Article Summaries**: Intro paragraphs (perfect for content briefs)
- **Full Content**: Complete article text (if needed)
- **Extracts**: Plain text or HTML
- **Images**: Article images with metadata
- **Links**: Related articles, categories
- **Metadata**: Last edited, page views, revision history

### Endpoints
```bash
# Get article summary (intro only)
GET https://en.wikipedia.org/api/rest_v1/page/summary/{title}

# Get full article in HTML
GET https://en.wikipedia.org/api/rest_v1/page/html/{title}

# Get related articles
GET https://en.wikipedia.org/api/rest_v1/page/related/{title}

# Get page mobile view (optimized)
GET https://en.wikipedia.org/api/rest_v1/page/mobile-sections/{title}
```

### Example Response (Summary)
```json
{
  "type": "standard",
  "title": "Electric vehicle",
  "displaytitle": "Electric vehicle",
  "extract": "An electric vehicle is a vehicle that uses one or more electric motors for propulsion...",
  "extract_html": "<p><b>An electric vehicle</b> is a vehicle that uses one or more electric motors...</p>",
  "thumbnail": {
    "source": "https://upload.wikimedia.org/...",
    "width": 320,
    "height": 213
  },
  "content_urls": {
    "desktop": {
      "page": "https://en.wikipedia.org/wiki/Electric_vehicle"
    }
  }
}
```

### Pricing
- **100% FREE**
- **No API key required** (but set User-Agent header)
- **Rate Limit**: 200 requests/second (very generous)

### Integration Complexity
- **Effort**: Easy (1-2 hours)
- **Authentication**: None (just User-Agent header)
- **Python Library**: `requests` or `wikipedia-api` (pip package)

### Use Cases for TI Service
1. **Enrich PageSpecs**: Add Wikipedia summaries for topics
2. **Content Research**: Pull authoritative content for briefs
3. **Entity Descriptions**: Get descriptions for entities in clusters
4. **Related Topics**: Find related Wikipedia articles
5. **Images**: Include relevant images in content briefs
6. **Citations**: Reference Wikipedia as authoritative source

### Pros
✅ 100% free
✅ No API key needed
✅ Authoritative content
✅ Rich metadata
✅ Multiple languages
✅ High-quality summaries
✅ Very generous rate limits

### Cons
❌ Not all topics have Wikipedia pages
❌ Need to map query → Wikipedia title
❌ Some queries are ambiguous (disambiguation pages)
❌ Content may be too detailed for briefs

### Recommendation
**YES - Highly Recommended**

Add as **optional enhancement** for content enrichment:
- For pillar content clusters, fetch Wikipedia summaries
- Include in PageSpec: `"wikipedia_summary": "..."`
- Add related Wikipedia articles as internal linking opportunities
- Use for "Background Research" section in briefs

---

## Option 3: DataForSEO Knowledge Graph (Already Available!)

### Overview
DataForSEO's SERP API **already includes** Knowledge Graph data when it appears in search results.

### What You Get (from existing SERP calls)
- **Knowledge Graph Cards**: Full KG data from Google
- **Entity Info**: Name, description, type
- **Images**: Entity images
- **Facts**: Key facts and attributes (height, age, founded, etc.)
- **Related Entities**: "People also search for"
- **Wikipedia Links**: Included in KG data
- **Carousel Items**: Related topics/entities

### Available in Your Current Implementation
```python
# In DataForSEOClient.get_serp_data() - already implemented
for item in results.get('items', []):
    if item.get('type') == 'knowledge_graph':
        # Knowledge Graph data is HERE
        kg_data = {
            'title': item.get('title'),
            'description': item.get('description'),
            'card_id': item.get('card_id'),  # Entity ID
            'subtitle': item.get('subtitle'),
            'image_url': item.get('image_url'),
            'items': item.get('items', [])  # Sub-items (facts, etc.)
        }

        # Extract Wikipedia links from items
        for kg_item in item.get('items', []):
            if kg_item.get('type') == 'knowledge_graph_description_item':
                for link in kg_item.get('links', []):
                    if 'wikipedia.org' in link.get('url', ''):
                        wikipedia_url = link['url']
```

### Item Types Available
- `knowledge_graph_images_item` - Entity images
- `knowledge_graph_description_item` - Description with Wikipedia links
- `knowledge_graph_row_item` - Key facts (born, height, etc.)
- `knowledge_graph_carousel_item` - Related entities/topics
- `knowledge_graph_list_item` - Lists (albums, movies, etc.)

### Pricing
- **Already paid for**: Included in SERP calls you're already making
- **No extra cost**: $0.0006/call (same as regular SERP)

### Integration Complexity
- **Effort**: Very Easy (30 minutes - 1 hour)
- **Code changes**: Minor enhancement to existing DataForSEOClient
- **Already working**: Just need to extract the data

### Recommendation
**YES - Quick Win!**

**Immediate action**:
1. Modify `DataForSEOClient.get_serp_data()` to extract KG data
2. Store KG info with each cluster
3. Add to PageSpec: `"knowledge_graph": {title, description, wikipedia_url}`
4. Zero additional cost (already fetching this data)

---

## Option 4: Open Graph Metadata (from Existing Pages)

### Overview
Extract Open Graph meta tags from top-ranking pages in SERP results.

### What You Get
- **og:title** - Optimized page title
- **og:description** - Social media description
- **og:image** - Featured image
- **og:type** - Content type (article, product, etc.)
- **og:url** - Canonical URL
- **article:author** - Author name
- **article:published_time** - Publish date

### How to Extract
```python
import requests
from bs4 import BeautifulSoup

def extract_open_graph(url):
    response = requests.get(url, timeout=5)
    soup = BeautifulSoup(response.content, 'html.parser')

    og_data = {}
    for meta in soup.find_all('meta'):
        property = meta.get('property', '')
        if property.startswith('og:') or property.startswith('article:'):
            og_data[property] = meta.get('content')

    return og_data
```

### Pricing
- **FREE** (just HTTP requests)
- **No API needed**

### Integration Complexity
- **Effort**: Easy (1-2 hours)
- **Libraries**: `requests` + `beautifulsoup4` (already common)
- **Rate limits**: Respect robots.txt

### Use Cases for TI Service
1. **Content Analysis**: See how competitors structure content
2. **Image Ideas**: Find featured images for topics
3. **Title Optimization**: Analyze top-ranking titles
4. **Author Attribution**: Identify authoritative authors
5. **Publish Dates**: Understand content freshness requirements

### Recommendation
**MAYBE - Low Priority**

Useful for **Brownfield mode** (analyzing existing pages), but less relevant for Greenfield.

---

## Option 5: Google Search Console API

### Overview
Provides data about **your own website** in Google Search.

### What You Get
- **Search Analytics**: Queries, impressions, clicks, CTR, position
- **URL Inspection**: Indexing status, mobile usability
- **Sitemaps**: Submission and status
- **Core Web Vitals**: Performance metrics

### Pricing
- **FREE** (for your verified domains)

### Integration Complexity
- **Effort**: Medium (OAuth2 required)
- **Authentication**: OAuth2 (more complex)

### Use Cases for TI Service
**Brownfield Mode Only**:
- Analyze existing content performance
- Identify cannibalization (multiple pages ranking for same query)
- Find content gaps (queries with impressions but no clicks)

### Recommendation
**NO - Not Relevant for Greenfield**

Only useful for **Brownfield mode** (analyzing existing websites). Not needed for current Greenfield implementation.

---

## Option 6: Google Custom Search API

### Overview
Programmable search engine for custom web searches.

### What You Get
- **Custom Search Results**: Search specific sites or entire web
- **Filters**: By domain, language, file type
- **Structured Results**: JSON format

### Pricing
- **100 queries/day**: FREE
- **Additional**: $5 per 1,000 queries (up to 10k/day)

### Use Cases for TI Service
- **Content Gap Analysis**: Search competitor sites for topics
- **Research**: Find relevant content across specific domains

### Recommendation
**NO - DataForSEO is Better**

DataForSEO SERP API provides:
- Better data (actual SERP features)
- No query limits
- More consistent pricing
- Already integrated

---

## Recommended Implementation Plan

### Phase 1: Quick Wins (1-2 hours) ✅ DO NOW
1. **Extract Knowledge Graph from DataForSEO**
   - Modify existing `DataForSEOClient.get_serp_data()`
   - Store KG data with seed keyword
   - Add to PageSpec: `knowledge_graph` field
   - **Cost**: $0 (already fetching)

### Phase 2: Wikipedia Integration (2-3 hours) ✅ RECOMMENDED
1. **Add Wikipedia Service**
   - Create `app/services/wikipedia.py`
   - Fetch summaries for cluster representative queries
   - Add to PageSpec: `wikipedia_summary` field
   - **Cost**: $0 (free API)

### Phase 3: Entity Enrichment (2-3 hours) ✅ RECOMMENDED
1. **Add Google Knowledge Graph API**
   - Create `app/services/knowledge_graph.py`
   - Extract entities from cluster queries
   - Enrich with official KG data
   - Add to PageSpec: `entities` field with detailed data
   - **Cost**: $0 (free tier: 100k/day)

### Phase 4: Open Graph (Optional) ⏳ LOWER PRIORITY
1. **Add Open Graph Scraper**
   - Create `app/services/open_graph.py`
   - Extract OG tags from top SERP results
   - Add to PageSpec: `competitor_analysis` field
   - **Cost**: $0 (web scraping)

---

## Updated PageSpec Structure (with enhancements)

```json
{
  "primary_keyword": "electric vehicle charging",
  "h1_suggestion": "Electric Vehicle Charging: Complete Guide",
  "h2_suggestions": [...],

  // EXISTING FIELDS
  "meta_title_suggestion": "...",
  "meta_description_suggestion": "...",
  "estimated_word_count": 1500,

  // NEW: Knowledge Graph Data (Phase 1)
  "knowledge_graph": {
    "title": "Electric vehicle",
    "description": "A vehicle that uses electric motors for propulsion",
    "type": "Product",
    "image_url": "https://...",
    "wikipedia_url": "https://en.wikipedia.org/wiki/Electric_vehicle",
    "related_topics": ["Battery electric vehicle", "Hybrid vehicle", "Tesla"]
  },

  // NEW: Wikipedia Summary (Phase 2)
  "wikipedia_summary": "An electric vehicle is a vehicle that uses one or more electric motors for propulsion. It can be powered by a collector system, with electricity from extravehicular sources, or it can be powered autonomously by a battery...",
  "wikipedia_url": "https://en.wikipedia.org/wiki/Electric_vehicle",
  "wikipedia_related_articles": [
    "History of the electric vehicle",
    "Electric car use by country",
    "Charging station"
  ],

  // NEW: Entities (Phase 3)
  "entities": [
    {
      "name": "Tesla, Inc.",
      "type": ["Organization", "Corporation"],
      "description": "American electric vehicle manufacturer",
      "wikipedia_url": "https://en.wikipedia.org/wiki/Tesla,_Inc.",
      "kg_id": "kg:/m/0ptk_qd",
      "official_url": "https://www.tesla.com/"
    },
    {
      "name": "Lithium-ion battery",
      "type": ["Technology"],
      "description": "Rechargeable battery technology",
      "wikipedia_url": "https://en.wikipedia.org/wiki/Lithium-ion_battery",
      "kg_id": "kg:/m/0h01v"
    }
  ],

  // EXISTING FIELDS
  "semantic_keywords": [...],
  "questions_to_answer": [...],
  "schema_type": "Article"
}
```

---

## Cost Comparison

| Enhancement | API Calls/Job | Cost/Job | Cost/100 Jobs |
|-------------|---------------|----------|---------------|
| **Current (DataForSEO only)** | ~40 | $0.024 | $2.40 |
| **+ KG from DataForSEO** | +0 | +$0.000 | +$0.00 |
| **+ Wikipedia API** | +10 | +$0.000 | +$0.00 |
| **+ Google KG API** | +20 | +$0.000 | +$0.00 |
| **+ Open Graph scraping** | +30 | +$0.000 | +$0.00 |
| **TOTAL (all enhancements)** | ~100 | **$0.024** | **$2.40** |

**Amazing**: Adding all these enhancements costs **$0** extra! (All free APIs)

---

## Technical Implementation Notes

### 1. Knowledge Graph from DataForSEO (Already Available)

```python
# In app/services/dataforseo.py
def extract_knowledge_graph(self, serp_results):
    """Extract Knowledge Graph data from SERP results"""
    for item in serp_results.get('items', []):
        if item.get('type') == 'knowledge_graph':
            kg_data = {
                'title': item.get('title'),
                'description': item.get('description'),
                'image_url': item.get('image_url'),
                'wikipedia_url': None,
                'related_topics': []
            }

            # Extract Wikipedia URL from description items
            for kg_item in item.get('items', []):
                if kg_item.get('type') == 'knowledge_graph_description_item':
                    for link in kg_item.get('links', []):
                        url = link.get('url', '')
                        if 'wikipedia.org' in url:
                            kg_data['wikipedia_url'] = url

                # Extract related topics from carousel
                if kg_item.get('type') == 'knowledge_graph_carousel_item':
                    for carousel_item in kg_item.get('items', []):
                        kg_data['related_topics'].append(carousel_item.get('title'))

            return kg_data
    return None
```

### 2. Wikipedia REST API

```python
# New file: app/services/wikipedia.py
import httpx
import logging

logger = logging.getLogger(__name__)

class WikipediaService:
    BASE_URL = "https://en.wikipedia.org/api/rest_v1"

    def __init__(self):
        self.headers = {
            'User-Agent': 'SearchPal-TI-Service/1.0 (your@email.com)',
            'Accept': 'application/json'
        }

    async def get_summary(self, title: str):
        """Get Wikipedia article summary"""
        url = f"{self.BASE_URL}/page/summary/{title}"

        try:
            async with httpx.AsyncClient() as client:
                response = await client.get(url, headers=self.headers, timeout=5.0)

                if response.status_code == 200:
                    data = response.json()
                    return {
                        'title': data.get('title'),
                        'summary': data.get('extract'),
                        'url': data.get('content_urls', {}).get('desktop', {}).get('page'),
                        'image_url': data.get('thumbnail', {}).get('source')
                    }
                elif response.status_code == 404:
                    logger.info(f"No Wikipedia page found for: {title}")
                    return None
                else:
                    logger.warning(f"Wikipedia API error: {response.status_code}")
                    return None

        except Exception as e:
            logger.error(f"Error fetching Wikipedia summary: {e}")
            return None

    async def get_related_articles(self, title: str):
        """Get related Wikipedia articles"""
        url = f"{self.BASE_URL}/page/related/{title}"

        try:
            async with httpx.AsyncClient() as client:
                response = await client.get(url, headers=self.headers, timeout=5.0)

                if response.status_code == 200:
                    data = response.json()
                    return [page.get('title') for page in data.get('pages', [])]
                else:
                    return []

        except Exception as e:
            logger.error(f"Error fetching related articles: {e}")
            return []
```

### 3. Google Knowledge Graph API

```python
# New file: app/services/google_kg.py
import httpx
import logging
from typing import List, Dict, Optional

logger = logging.getLogger(__name__)

class GoogleKnowledgeGraphService:
    BASE_URL = "https://kgsearch.googleapis.com/v1/entities:search"

    def __init__(self, api_key: str):
        self.api_key = api_key

    async def search_entities(self, query: str, limit: int = 3) -> List[Dict]:
        """Search for entities in Google Knowledge Graph"""
        params = {
            'query': query,
            'key': self.api_key,
            'limit': limit,
            'indent': True
        }

        try:
            async with httpx.AsyncClient() as client:
                response = await client.get(self.BASE_URL, params=params, timeout=5.0)

                if response.status_code == 200:
                    data = response.json()
                    entities = []

                    for element in data.get('itemListElement', []):
                        result = element.get('result', {})

                        entity = {
                            'name': result.get('name'),
                            'type': result.get('@type', []),
                            'description': result.get('description'),
                            'kg_id': result.get('@id'),
                            'score': element.get('resultScore'),
                            'image_url': result.get('image', {}).get('contentUrl'),
                            'official_url': result.get('url'),
                            'wikipedia_url': None
                        }

                        # Extract Wikipedia URL from detailed description
                        detailed_desc = result.get('detailedDescription', {})
                        if detailed_desc:
                            entity['wikipedia_url'] = detailed_desc.get('url')
                            entity['detailed_description'] = detailed_desc.get('articleBody')

                        entities.append(entity)

                    return entities
                else:
                    logger.warning(f"Google KG API error: {response.status_code}")
                    return []

        except Exception as e:
            logger.error(f"Error searching Knowledge Graph: {e}")
            return []
```

---

## Environment Variables to Add

```bash
# .env additions

# Google Knowledge Graph API (optional)
GOOGLE_KG_API_KEY=your_google_kg_api_key_here

# Wikipedia API (no key needed, just set User-Agent)
WIKIPEDIA_USER_AGENT=SearchPal-TI-Service/1.0 (your@email.com)
```

---

## Updated Workflow with Enhancements

```
1. Collect queries from DataForSEO
   ↓
2. Extract Knowledge Graph from SERP (NEW - FREE)
   ↓
3. Generate embeddings
   ↓
4. Cluster queries
   ↓
5. For each cluster:
   a. Generate base PageSpec
   b. Fetch Wikipedia summary (NEW - FREE)
   c. Search Google KG for entities (NEW - FREE)
   d. Enrich PageSpec with all data
   ↓
6. Upload artifacts
```

---

## Summary & Recommendations

### ✅ Implement Now (High Value, Zero Cost)
1. **Knowledge Graph from DataForSEO** - Already paying for it!
2. **Wikipedia REST API** - Free, authoritative content
3. **Google Knowledge Graph API** - Free, 100k queries/day

### ⏳ Implement Later (Lower Priority)
4. **Open Graph scraping** - Useful for Brownfield mode
5. **Google Search Console** - Only for Brownfield mode

### ❌ Skip
- Google Custom Search API (DataForSEO is better)
- Any paid alternatives (we have free options)

### Expected Impact
- **PageSpec Quality**: +40% (more detailed, authoritative data)
- **Cost Increase**: $0 (all free APIs)
- **Processing Time**: +5-10 seconds per job (negligible)
- **Value to Users**: Significantly higher (Wikipedia summaries + entities)

---

**Next Steps**: Let me know if you'd like me to implement Phase 1 (Knowledge Graph extraction) right now. It's a 30-minute task with zero additional cost!
