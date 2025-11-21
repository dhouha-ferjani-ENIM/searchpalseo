# SearchPal Technical Workflow - Complete Data Flow

## System Architecture
```
Laravel (PHP) Backend + FastAPI (Python) Microservice + Celery Queue Workers
├── Database: MySQL (ti_jobs, ti_page_briefs, generated_contents)
├── Storage: MinIO (S3-compatible for assets)
├── Queue: Redis + Celery (async job processing)
└── UI: Filament Admin Panel
```

## Green Field Workflow (Generate New Content)
**User Input (keyword) → Topical Intelligence → Page Briefs → Content Generation → UI Display**

1. **Step 1:** User enters keyword="cosmetiques tunisie", language="fr", locale="TN"
2. **Step 2:** TI Service calls DataForSEO → Google Trends → PAA → Autocomplete
3. **Step 3:** ML Clustering groups keywords into semantic clusters
4. **Step 4:** Page briefs created with H1 suggestions, meta tags
5. **Step 5:** Claude AI generates SEO-optimized content from page brief
6. **Step 6:** Content saved to database with metrics (words, tokens, time)

## Brown Field Workflow (Optimize Existing Content)
**User Input (URL) → Content Analysis → Gap Identification → Content Optimization → UI Display**

1. **Step 1:** User enters URL + keyword for optimization
2. **Step 2:** Content fetched and analyzed for topical gaps
3. **Step 3:** TI Service compares existing vs optimal topical coverage
4. **Step 4:** AI generates optimized version preserving structure
5. **Step 5:** Before/after comparison saved to database

## Database Flow
- **ti_jobs:** Created when TI starts, tracks overall job status
- **ti_page_briefs:** Created by TI, contains content outlines and SEO suggestions
- **generated_contents:** Main table with mode (generate/optimize), content, metrics
