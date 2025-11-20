# Competitor Content Analysis MVP - Implementation Guide

## Overview

This simplified MVP analyzes top-ranking competitor content and provides exact recommendations to clients.

**What it does:**
1. User enters target keyword
2. Fetches top 10 ranking URLs from DataForSEO
3. Scrapes each accessible URL
4. Extracts content metrics (title, headings, word count, etc.)
5. Uses AI to find patterns and generate recommendations
6. Shows client actionable content guidance

---

## Database Schema

### Tables Created

**1. `keyword_analyses`** - Main analysis tracking
- keyword, location, language
- status (pending → scraping → analyzing → completed)
- aggregated metrics (avg word count, H2 count, etc.)
- cost tracking
- AI recommendations (JSON)

**2. `competitor_pages`** - Individual SERP results
- URL, SERP position, domain
- scrape_status (pending/success/failed/blocked)
- Extracted content (title, meta, H1, H2s, H3s)
- Metrics (word count, keyword density, link counts)
- Schema detection (FAQ, HowTo, etc.)

**3. `content_recommendations`** - AI-generated advice
- type (title, h1, h2_structure, word_count, etc.)
- description, suggested_action
- priority (high/medium/low)
- impact_score (1-100)
- examples from competitors

---

## Service Architecture

### 1. DataForSEOClient (`app/Services/DataForSEO/DataForSEOClient.php`)

**Purpose**: Fetch SERP results

**Key Methods:**
```php
getSerpResults($keyword, $location, $language, $depth = 10)
// Returns: Array of top 10 organic results

checkBalance()
// Returns: Account balance info

calculateSerpCost()
// Returns: Estimated cost per request
```

**Features:**
- ✅ Location code caching (30 days)
- ✅ Automatic authentication
- ✅ Error handling & logging
- ✅ Cost tracking
- ✅ Filters only organic results (no ads)

**Usage:**
```php
$client = new DataForSEOClient();
$results = $client->getSerpResults('best hiking boots', 'United States', 'en');

// Returns:
[
    [
        'position' => 1,
        'url' => 'https://example.com/page',
        'domain' => 'example.com',
        'title' => 'SERP Title',
        'description' => 'SERP description',
        'breadcrumb' => 'example.com › hiking › boots',
    ],
    // ... 9 more results
]
```

---

### 2. ContentScraperService (`app/Services/ContentScraperService.php`) - TO BE CREATED

**Purpose**: Extract content from URLs

**Key Methods:**
```php
scrapeUrl($url)
// Returns: Extracted content data

extractMetaTags($html)
// Returns: Title, description, canonical

extractHeadings($html)
// Returns: H1, H2s, H3s

calculateMetrics($html, $keyword)
// Returns: Word count, keyword density, etc.
```

**Packages to Install:**
```bash
composer require symfony/panther  # For JavaScript-heavy sites
# OR simpler:
# Already have: symfony/dom-crawler, symfony/css-selector
```

**Features Needed:**
- User-agent rotation
- Timeout handling (5-10 seconds)
- Graceful failure (some sites will block)
- Respect robots.txt (optional for MVP)
- Extract schema.org markup

---

### 3. CompetitorAnalyzer (`app/Services/CompetitorAnalyzer.php`) - TO BE CREATED

**Purpose**: Coordinate the analysis workflow

**Key Methods:**
```php
runAnalysis($keywordAnalysisId)
// Orchestrates: SERP fetch → Scraping → AI analysis

fetchSerpResults($analysis)
// Uses DataForSEOClient

scrapeCompetitorPages($analysis)
// Uses ContentScraperService for each URL

generateRecommendations($analysis)
// Uses AIAnalyzerService
```

**Workflow:**
1. Update status to 'scraping'
2. Fetch SERP results from DataForSEO
3. Create CompetitorPage records
4. Scrape each page (with error handling)
5. Update status to 'analyzing'
6. Send data to AI
7. Store recommendations
8. Update status to 'completed'

---

### 4. AIAnalyzerService (`app/Services/AIAnalyzerService.php`) - TO BE CREATED

**Purpose**: Find patterns and generate recommendations

**Key Methods:**
```php
analyzeCompetitorPages($competitorPages)
// Returns: Patterns + Recommendations

findTitlePatterns($pages)
findHeadingStructure($pages)
findWordCountRange($pages)
findKeywordUsage($pages)
```

**AI Prompt Structure:**
```
You are an SEO content strategist analyzing the top 10 ranking pages for: "{keyword}"

Here is the data from each page:
[JSON array of competitor data]

Analyze patterns and provide:
1. Title tag recommendations (length, format, keyword placement)
2. H1 recommendations
3. H2 structure (how many, topics to cover)
4. Word count target (min-max range)
5. Keyword density sweet spot
6. Content structure insights

Format response as JSON with this structure:
{
    "title": { "pattern": "...", "recommendation": "..." },
    "h1": { ... },
    "h2_structure": { ... },
    ...
}
```

**OpenAI Integration:**
```php
use OpenAI\Laravel\Facades\OpenAI;

$response = OpenAI::chat()->create([
    'model' => 'gpt-4-turbo',
    'messages' => [
        ['role' => 'system', 'content' => $systemPrompt],
        ['role' => 'user', 'content' => json_encode($data)],
    ],
    'temperature' => 0.3, // Lower = more consistent
]);

$analysis = json_decode($response->choices[0]->message->content, true);
```

---

## Models

### KeywordAnalysis Model

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class KeywordAnalysis extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'keyword',
        'target_location',
        'language_code',
        'location_code',
        'total_results_scraped',
        'successful_scrapes',
        'failed_scrapes',
        'status',
        'error_message',
        'patterns',
        'recommendations',
        'avg_word_count',
        'min_word_count',
        'max_word_count',
        'avg_h2_count',
        'avg_h3_count',
        'avg_keyword_density',
        'started_at',
        'completed_at',
        'dataforseo_cost',
        'scraping_cost',
        'ai_cost',
        'total_cost',
    ];

    protected $casts = [
        'patterns' => 'array',
        'recommendations' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'dataforseo_cost' => 'decimal:4',
        'scraping_cost' => 'decimal:4',
        'ai_cost' => 'decimal:4',
        'total_cost' => 'decimal:4',
    ];

    public function competitorPages(): HasMany
    {
        return $this->hasMany(CompetitorPage::class);
    }

    public function contentRecommendations(): HasMany
    {
        return $this->hasMany(ContentRecommendation::class);
    }

    public function successfulPages(): HasMany
    {
        return $this->competitorPages()
            ->where('scrape_status', 'success');
    }
}
```

### CompetitorPage Model

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitorPage extends Model
{
    protected $fillable = [
        'keyword_analysis_id',
        'url',
        'serp_position',
        'domain',
        'serp_title',
        'serp_description',
        'scrape_status',
        'http_status_code',
        'scrape_error',
        'scraped_at',
        'title',
        'meta_description',
        'canonical_url',
        'h1',
        'h2_headings',
        'h3_headings',
        'h2_count',
        'h3_count',
        'word_count',
        'keyword_mentions',
        'keyword_density',
        'excerpt',
        'images',
        'image_count',
        'internal_links_count',
        'external_links_count',
        'schema_types',
        'has_faq',
        'has_howto',
        'is_https',
        'content_length',
        'scrape_duration',
    ];

    protected $casts = [
        'h2_headings' => 'array',
        'h3_headings' => 'array',
        'images' => 'array',
        'schema_types' => 'array',
        'has_faq' => 'boolean',
        'has_howto' => 'boolean',
        'is_https' => 'boolean',
        'scraped_at' => 'datetime',
        'keyword_density' => 'decimal:2',
    ];

    public function keywordAnalysis(): BelongsTo
    {
        return $this->belongsTo(KeywordAnalysis::class);
    }
}
```

### ContentRecommendation Model

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentRecommendation extends Model
{
    protected $fillable = [
        'keyword_analysis_id',
        'type',
        'title',
        'description',
        'current_pattern',
        'suggested_action',
        'examples',
        'priority',
        'impact_score',
        'reasoning',
        'supporting_data',
        'based_on_pages',
        'is_implemented',
        'implemented_at',
        'implementation_notes',
    ];

    protected $casts = [
        'examples' => 'array',
        'supporting_data' => 'array',
        'is_implemented' => 'boolean',
        'implemented_at' => 'datetime',
    ];

    public function keywordAnalysis(): BelongsTo
    {
        return $this->belongsTo(KeywordAnalysis::class);
    }
}
```

---

## Job Queue

### AnalyzeKeywordJob

```php
<?php

namespace App\Jobs;

use App\Models\KeywordAnalysis;
use App\Services\CompetitorAnalyzer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class AnalyzeKeywordJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600; // 10 minutes
    public int $tries = 2;

    public function __construct(
        public KeywordAnalysis $analysis
    ) {}

    public function handle(CompetitorAnalyzer $analyzer): void
    {
        Log::info('Starting keyword analysis', [
            'id' => $this->analysis->id,
            'keyword' => $this->analysis->keyword,
        ]);

        try {
            $analyzer->runAnalysis($this->analysis->id);
        } catch (\Exception $e) {
            Log::error('Keyword analysis failed', [
                'id' => $this->analysis->id,
                'error' => $e->getMessage(),
            ]);

            $this->analysis->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
```

---

## Filament Resource

### KeywordAnalysisResource

```php
<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\KeywordAnalysisResource\Pages;
use App\Models\KeywordAnalysis;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use App\Jobs\AnalyzeKeywordJob;

class KeywordAnalysisResource extends Resource
{
    protected static ?string $model = KeywordAnalysis::class;
    protected static ?string $navigationIcon = 'heroicon-o-magnifying-glass';
    protected static ?string $navigationLabel = 'Competitor Analysis';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('keyword')
                    ->required()
                    ->maxLength(255)
                    ->label('Target Keyword')
                    ->placeholder('e.g., best hiking boots')
                    ->columnSpanFull(),

                Forms\Components\Select::make('target_location')
                    ->options([
                        'United States' => 'United States',
                        'United Kingdom' => 'United Kingdom',
                        'Canada' => 'Canada',
                        'Australia' => 'Australia',
                        'Germany' => 'Germany',
                        'France' => 'France',
                    ])
                    ->default('United States')
                    ->required(),

                Forms\Components\Select::make('language_code')
                    ->options([
                        'en' => 'English',
                        'de' => 'German',
                        'fr' => 'French',
                        'es' => 'Spanish',
                    ])
                    ->default('en')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('keyword')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'gray' => 'pending',
                        'warning' => 'scraping',
                        'info' => 'analyzing',
                        'success' => 'completed',
                        'danger' => 'failed',
                    ]),

                Tables\Columns\TextColumn::make('successful_scrapes')
                    ->label('Pages')
                    ->formatStateUsing(fn ($record) =>
                        "{$record->successful_scrapes}/{$record->total_results_scraped}"
                    ),

                Tables\Columns\TextColumn::make('avg_word_count')
                    ->label('Avg Words')
                    ->numeric(),

                Tables\Columns\TextColumn::make('total_cost')
                    ->money('usd')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'scraping' => 'Scraping',
                        'analyzing' => 'Analyzing',
                        'completed' => 'Completed',
                        'failed' => 'Failed',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('rerun')
                    ->icon('heroicon-o-arrow-path')
                    ->action(fn (KeywordAnalysis $record) =>
                        AnalyzeKeywordJob::dispatch($record)
                    )
                    ->requiresConfirmation()
                    ->visible(fn (KeywordAnalysis $record) =>
                        in_array($record->status, ['failed', 'completed'])
                    ),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListKeywordAnalyses::route('/'),
            'create' => Pages\CreateKeywordAnalysis::route('/create'),
            'view' => Pages\ViewKeywordAnalysis::route('/{record}'),
        ];
    }
}
```

---

## Implementation Steps

### Phase 1: Setup (1-2 hours)

1. **Run migrations**
   ```bash
   php artisan migrate
   php artisan tenants:migrate
   ```

2. **Add DataForSEO credentials to .env**
   ```env
   DATAFORSEO_LOGIN=your_login
   DATAFORSEO_PASSWORD=your_password
   ```

3. **Test DataForSEO connection**
   ```php
   php artisan tinker
   >>> $client = new \App\Services\DataForSEO\DataForSEOClient();
   >>> $client->checkBalance();
   >>> $results = $client->getSerpResults('test keyword');
   ```

### Phase 2: Create Services (4-6 hours)

4. **Create ContentScraperService**
   - Use Symfony DomCrawler (already installed)
   - Extract title, meta, headings
   - Calculate word count
   - Handle timeouts and errors

5. **Create CompetitorAnalyzer**
   - Orchestrate the workflow
   - Error handling for each step
   - Update status throughout

6. **Create AIAnalyzerService**
   - Build prompts for pattern detection
   - Parse AI responses
   - Generate ContentRecommendation records

### Phase 3: Models & Jobs (2-3 hours)

7. **Create Models**
   ```bash
   php artisan make:model KeywordAnalysis
   php artisan make:model CompetitorPage
   php artisan make:model ContentRecommendation
   ```

8. **Create Job**
   ```bash
   php artisan make:job AnalyzeKeywordJob
   ```

### Phase 4: Filament UI (3-4 hours)

9. **Create Filament Resource**
   ```bash
   php artisan make:filament-resource KeywordAnalysis --generate
   ```

10. **Add View page with results display**
    - Show competitor pages table
    - Show recommendations grouped by type
    - Show aggregated metrics

### Phase 5: Testing (2-3 hours)

11. **Test complete workflow**
    - Create analysis from Filament
    - Job processes successfully
    - Results displayed correctly
    - Recommendations are actionable

12. **Test edge cases**
    - Sites that block scraping
    - Invalid keywords
    - API failures
    - Timeout handling

---

## Expected Results

When user enters "best running shoes":

**Competitor Pages Table** shows:
- 10 top-ranking URLs
- Their titles, word counts, H2 counts
- Scrape status for each

**Recommendations** include:
1. **Title Tag**: "Use 50-60 characters, include year (2025), format: '[Brand] Best Running Shoes for [Use Case]'"
2. **H1**: "Include target keyword + benefit, e.g., 'Best Running Shoes for Marathon Training (2025)'"
3. **H2 Structure**: "Use 6-8 H2s covering: Types, Buying Guide, Top Picks, Features, FAQs, Conclusion"
4. **Word Count**: "Target 2,500-3,200 words (average of competitors: 2,847)"
5. **Keyword Density**: "Maintain 1.2-1.8% (avoid over-optimization)"

---

## Cost Estimates

**Per Analysis:**
- DataForSEO SERP: $0.0006
- OpenAI GPT-4 Turbo: ~$0.02-0.05 (depends on response length)
- **Total: ~$0.02-0.06 per keyword**

**At Scale:**
- 100 analyses/month: $2-6
- 1,000 analyses/month: $20-60

Very affordable MVP!

---

## Next Steps

1. Start with DataForSEO service (✅ DONE)
2. Create ContentScraperService
3. Create models
4. Create CompetitorAnalyzer
5. Create AIAnalyzerService
6. Build Filament resource
7. Test end-to-end

**Estimated Total Time**: 12-18 hours for complete MVP

---

## Quick Start Commands

```bash
# 1. Run migrations
php artisan migrate
php artisan tenants:migrate

# 2. Create models
php artisan make:model KeywordAnalysis
php artisan make:model CompetitorPage
php artisan make:model ContentRecommendation

# 3. Create job
php artisan make:job AnalyzeKeywordJob

# 4. Create Filament resource
php artisan make:filament-resource KeywordAnalysis --generate

# 5. Start queue worker
php artisan queue:work

# 6. Test in browser
# Visit: /app/keyword-analyses
```

Ready to continue with ContentScraperService?
