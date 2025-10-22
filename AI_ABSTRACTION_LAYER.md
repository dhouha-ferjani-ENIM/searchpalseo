# SearchPal AI Abstraction Layer - Future-Proof Architecture

## 🎯 Strategy: Start Fast, Scale Smart

### The Plan

```
Phase 1 (MVP - Week 1-11)
━━━━━━━━━━━━━━━━━━━━━
OpenAI API (GPT-4 Turbo)
• Fast to implement
• High quality
• Expensive but acceptable for MVP

Phase 2 (Month 4-6)
━━━━━━━━━━━━━━━━━━━━━
Hybrid: OpenAI + Self-Hosted
• Deploy local models for simple tasks
• Keep OpenAI for complex reasoning
• Reduce costs by 60-80%

Phase 3 (Month 7+)
━━━━━━━━━━━━━━━━━━━━━
Multi-Agent System + N8n
• Specialized agents for each task
• N8n orchestrates workflows
• Self-hosted models for everything
• OpenAI only as fallback
```

---

## 🏗 Abstraction Layer Architecture

### Core Principle: **Interface-Based Design**

All AI interactions go through **interfaces**, never direct API calls.

```php
// ❌ BAD: Direct coupling
$response = OpenAI::chat()->create([...]);

// ✅ GOOD: Through abstraction
$response = app(AIProvider::class)->complete($messages);
```

---

## 📐 The Abstraction Interfaces

### 1. Base AI Provider Interface

**app/Contracts/AI/AIProvider.php:**

```php
<?php

namespace App\Contracts\AI;

interface AIProvider
{
    /**
     * Send a chat completion request
     */
    public function complete(array $messages, array $options = []): AIResponse;

    /**
     * Stream a chat completion
     */
    public function stream(array $messages, callable $callback, array $options = []): void;

    /**
     * Check if provider is available
     */
    public function isAvailable(): bool;

    /**
     * Get provider name
     */
    public function getName(): string;

    /**
     * Get cost per 1K tokens (input/output)
     */
    public function getCostPer1KTokens(): array;
}
```

### 2. AI Response DTO

**app/DTOs/AIResponse.php:**

```php
<?php

namespace App\DTOs;

class AIResponse
{
    public function __construct(
        public string $content,
        public string $model,
        public int $promptTokens,
        public int $completionTokens,
        public int $totalTokens,
        public float $cost,
        public string $provider,
        public ?string $finishReason = null,
        public ?array $metadata = null,
    ) {}

    public function toArray(): array
    {
        return [
            'content' => $this->content,
            'model' => $this->model,
            'tokens' => [
                'prompt' => $this->promptTokens,
                'completion' => $this->completionTokens,
                'total' => $this->totalTokens,
            ],
            'cost' => $this->cost,
            'provider' => $this->provider,
            'finish_reason' => $this->finishReason,
            'metadata' => $this->metadata,
        ];
    }
}
```

### 3. Agent Interface

**app/Contracts/AI/Agent.php:**

```php
<?php

namespace App\Contracts\AI;

interface Agent
{
    /**
     * Execute the agent's task
     */
    public function execute(array $context): AgentResult;

    /**
     * Get agent name
     */
    public function getName(): string;

    /**
     * Get agent capabilities
     */
    public function getCapabilities(): array;

    /**
     * Validate if agent can handle this task
     */
    public function canHandle(array $context): bool;
}
```

**app/DTOs/AgentResult.php:**

```php
<?php

namespace App\DTOs;

class AgentResult
{
    public function __construct(
        public bool $success,
        public mixed $data,
        public ?string $error = null,
        public ?array $metadata = null,
    ) {}
}
```

---

## 🔌 Provider Implementations

### Phase 1: OpenAI Provider

**app/Services/AI/Providers/OpenAIProvider.php:**

```php
<?php

namespace App\Services\AI\Providers;

use App\Contracts\AI\AIProvider;
use App\DTOs\AIResponse;
use OpenAI\Laravel\Facades\OpenAI;

class OpenAIProvider implements AIProvider
{
    protected array $costs = [
        'gpt-4-turbo-preview' => ['input' => 0.01, 'output' => 0.03],
        'gpt-4' => ['input' => 0.03, 'output' => 0.06],
        'gpt-3.5-turbo' => ['input' => 0.0005, 'output' => 0.0015],
    ];

    public function __construct(
        protected string $model = 'gpt-4-turbo-preview'
    ) {}

    public function complete(array $messages, array $options = []): AIResponse
    {
        $startTime = microtime(true);

        $response = OpenAI::chat()->create([
            'model' => $options['model'] ?? $this->model,
            'messages' => $messages,
            'max_tokens' => $options['max_tokens'] ?? 4000,
            'temperature' => $options['temperature'] ?? 0.7,
        ]);

        $duration = (microtime(true) - $startTime) * 1000;

        return new AIResponse(
            content: $response->choices[0]->message->content,
            model: $response->model,
            promptTokens: $response->usage->promptTokens,
            completionTokens: $response->usage->completionTokens,
            totalTokens: $response->usage->totalTokens,
            cost: $this->calculateCost($response),
            provider: 'openai',
            finishReason: $response->choices[0]->finishReason,
            metadata: [
                'duration_ms' => $duration,
            ]
        );
    }

    public function stream(array $messages, callable $callback, array $options = []): void
    {
        $stream = OpenAI::chat()->createStreamed([
            'model' => $options['model'] ?? $this->model,
            'messages' => $messages,
            'max_tokens' => $options['max_tokens'] ?? 4000,
            'temperature' => $options['temperature'] ?? 0.7,
        ]);

        foreach ($stream as $response) {
            $content = $response->choices[0]->delta->content ?? '';
            if (!empty($content)) {
                $callback($content);
            }
        }
    }

    public function isAvailable(): bool
    {
        return config('services.openai.api_key') !== null;
    }

    public function getName(): string
    {
        return 'OpenAI';
    }

    public function getCostPer1KTokens(): array
    {
        return $this->costs[$this->model] ?? $this->costs['gpt-4-turbo-preview'];
    }

    protected function calculateCost($response): float
    {
        $costs = $this->costs[$response->model] ?? $this->costs['gpt-4-turbo-preview'];

        return ($response->usage->promptTokens / 1000 * $costs['input']) +
               ($response->usage->completionTokens / 1000 * $costs['output']);
    }
}
```

### Phase 2: Self-Hosted Provider (for future)

**app/Services/AI/Providers/LocalLLMProvider.php:**

```php
<?php

namespace App\Services\AI\Providers;

use App\Contracts\AI\AIProvider;
use App\DTOs\AIResponse;
use Illuminate\Support\Facades\Http;

class LocalLLMProvider implements AIProvider
{
    protected string $endpoint;
    protected string $model;

    public function __construct()
    {
        // Could be Ollama, vLLM, LocalAI, etc.
        $this->endpoint = config('services.local_llm.endpoint', 'http://localhost:11434');
        $this->model = config('services.local_llm.model', 'llama3');
    }

    public function complete(array $messages, array $options = []): AIResponse
    {
        $startTime = microtime(true);

        // OpenAI-compatible endpoint (Ollama, vLLM, etc.)
        $response = Http::timeout(120)
            ->post("{$this->endpoint}/v1/chat/completions", [
                'model' => $options['model'] ?? $this->model,
                'messages' => $messages,
                'max_tokens' => $options['max_tokens'] ?? 4000,
                'temperature' => $options['temperature'] ?? 0.7,
            ])
            ->json();

        $duration = (microtime(true) - $startTime) * 1000;

        return new AIResponse(
            content: $response['choices'][0]['message']['content'],
            model: $this->model,
            promptTokens: $response['usage']['prompt_tokens'] ?? 0,
            completionTokens: $response['usage']['completion_tokens'] ?? 0,
            totalTokens: $response['usage']['total_tokens'] ?? 0,
            cost: 0.0, // Self-hosted = free (after infrastructure)
            provider: 'local-llm',
            finishReason: $response['choices'][0]['finish_reason'] ?? null,
            metadata: [
                'duration_ms' => $duration,
                'endpoint' => $this->endpoint,
            ]
        );
    }

    public function stream(array $messages, callable $callback, array $options = []): void
    {
        // Stream support for local models
        $response = Http::timeout(120)
            ->withOptions(['stream' => true])
            ->post("{$this->endpoint}/v1/chat/completions", [
                'model' => $options['model'] ?? $this->model,
                'messages' => $messages,
                'stream' => true,
            ]);

        // Handle streaming response
        // Implementation depends on local LLM setup
    }

    public function isAvailable(): bool
    {
        try {
            $response = Http::timeout(5)->get("{$this->endpoint}/v1/models");
            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }

    public function getName(): string
    {
        return "Local LLM ({$this->model})";
    }

    public function getCostPer1KTokens(): array
    {
        return ['input' => 0.0, 'output' => 0.0];
    }
}
```

### Phase 3: N8n Provider (Workflow Orchestration)

**app/Services/AI/Providers/N8nProvider.php:**

```php
<?php

namespace App\Services\AI\Providers;

use App\Contracts\AI\AIProvider;
use App\DTOs\AIResponse;
use Illuminate\Support\Facades\Http;

class N8nProvider implements AIProvider
{
    protected string $webhookUrl;

    public function __construct()
    {
        $this->webhookUrl = config('services.n8n.webhook_url');
    }

    public function complete(array $messages, array $options = []): AIResponse
    {
        $startTime = microtime(true);

        // Send to N8n workflow
        $response = Http::timeout(180) // N8n workflows can be longer
            ->post($this->webhookUrl, [
                'task' => $options['task'] ?? 'general',
                'messages' => $messages,
                'options' => $options,
            ])
            ->json();

        $duration = (microtime(true) - $startTime) * 1000;

        return new AIResponse(
            content: $response['content'],
            model: $response['model_used'] ?? 'n8n-workflow',
            promptTokens: $response['tokens']['prompt'] ?? 0,
            completionTokens: $response['tokens']['completion'] ?? 0,
            totalTokens: $response['tokens']['total'] ?? 0,
            cost: $response['cost'] ?? 0.0,
            provider: 'n8n',
            finishReason: 'stop',
            metadata: [
                'duration_ms' => $duration,
                'workflow_id' => $response['workflow_id'] ?? null,
                'execution_id' => $response['execution_id'] ?? null,
            ]
        );
    }

    public function stream(array $messages, callable $callback, array $options = []): void
    {
        // N8n doesn't support streaming by default
        // Could implement webhook-based updates
        throw new \Exception('Streaming not supported for N8n provider');
    }

    public function isAvailable(): bool
    {
        try {
            $response = Http::timeout(5)->get($this->webhookUrl . '/health');
            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }

    public function getName(): string
    {
        return 'N8n Workflow';
    }

    public function getCostPer1KTokens(): array
    {
        return ['input' => 0.0, 'output' => 0.0]; // Depends on what N8n uses internally
    }
}
```

---

## 🎛️ Provider Manager (Strategy Pattern)

**app/Services/AI/AIProviderManager.php:**

```php
<?php

namespace App\Services\AI;

use App\Contracts\AI\AIProvider;
use App\Services\AI\Providers\OpenAIProvider;
use App\Services\AI\Providers\LocalLLMProvider;
use App\Services\AI\Providers\N8nProvider;

class AIProviderManager
{
    protected array $providers = [];
    protected ?string $defaultProvider = null;

    public function __construct()
    {
        $this->registerProviders();
        $this->defaultProvider = config('ai.default_provider', 'openai');
    }

    protected function registerProviders(): void
    {
        $this->providers['openai'] = app(OpenAIProvider::class);
        $this->providers['local'] = app(LocalLLMProvider::class);
        $this->providers['n8n'] = app(N8nProvider::class);
    }

    /**
     * Get provider by name or use default
     */
    public function provider(?string $name = null): AIProvider
    {
        $name = $name ?? $this->defaultProvider;

        if (!isset($this->providers[$name])) {
            throw new \Exception("AI Provider '{$name}' not found");
        }

        return $this->providers[$name];
    }

    /**
     * Get best available provider
     * Falls back if primary is unavailable
     */
    public function bestAvailable(): AIProvider
    {
        // Try default first
        if ($this->provider($this->defaultProvider)->isAvailable()) {
            return $this->provider($this->defaultProvider);
        }

        // Fallback chain
        foreach (['local', 'openai', 'n8n'] as $fallback) {
            if ($this->provider($fallback)->isAvailable()) {
                return $this->provider($fallback);
            }
        }

        throw new \Exception('No AI providers available');
    }

    /**
     * Route task to best provider based on complexity
     */
    public function routeByComplexity(string $complexity): AIProvider
    {
        return match($complexity) {
            'simple' => $this->provider('local'),      // Use local for simple tasks
            'medium' => $this->provider('openai'),     // OpenAI for medium
            'complex' => $this->provider('openai'),    // OpenAI for complex
            'workflow' => $this->provider('n8n'),      // N8n for multi-step
            default => $this->bestAvailable(),
        };
    }

    /**
     * Get all available providers
     */
    public function available(): array
    {
        return collect($this->providers)
            ->filter(fn($provider) => $provider->isAvailable())
            ->toArray();
    }
}
```

**config/ai.php:**

```php
<?php

return [
    'default_provider' => env('AI_DEFAULT_PROVIDER', 'openai'),

    'routing' => [
        // Route tasks by type to specific providers
        'market_analysis' => env('AI_MARKET_ANALYSIS_PROVIDER', 'openai'),
        'content_generation' => env('AI_CONTENT_PROVIDER', 'local'),
        'meta_optimization' => env('AI_META_PROVIDER', 'local'),
        'strategic_planning' => env('AI_STRATEGY_PROVIDER', 'openai'),
        'workflow_orchestration' => env('AI_WORKFLOW_PROVIDER', 'n8n'),
    ],

    'fallback_chain' => [
        'openai', // Try OpenAI first (most capable)
        'local',  // Fall back to local
        'n8n',    // Last resort
    ],
];
```

---

## 🤖 Multi-Agent System Architecture

### Specialized Agents (Phase 3+)

**app/Services/AI/Agents/BaseAgent.php:**

```php
<?php

namespace App\Services\AI\Agents;

use App\Contracts\AI\Agent;
use App\Contracts\AI\AIProvider;
use App\DTOs\AgentResult;
use App\Services\AI\AIProviderManager;

abstract class BaseAgent implements Agent
{
    protected AIProvider $provider;

    public function __construct(protected AIProviderManager $aiManager)
    {
        $this->provider = $this->getProvider();
    }

    /**
     * Get the AI provider for this agent
     */
    abstract protected function getProvider(): AIProvider;

    /**
     * Get system prompt for this agent
     */
    abstract protected function getSystemPrompt(): string;

    /**
     * Build user prompt from context
     */
    abstract protected function buildUserPrompt(array $context): string;

    /**
     * Parse AI response into structured data
     */
    abstract protected function parseResponse(string $response): mixed;

    /**
     * Execute the agent
     */
    public function execute(array $context): AgentResult
    {
        try {
            $messages = [
                ['role' => 'system', 'content' => $this->getSystemPrompt()],
                ['role' => 'user', 'content' => $this->buildUserPrompt($context)],
            ];

            $response = $this->provider->complete($messages, $this->getOptions());

            $data = $this->parseResponse($response->content);

            return new AgentResult(
                success: true,
                data: $data,
                metadata: [
                    'tokens' => $response->totalTokens,
                    'cost' => $response->cost,
                    'provider' => $response->provider,
                ]
            );
        } catch (\Exception $e) {
            return new AgentResult(
                success: false,
                data: null,
                error: $e->getMessage()
            );
        }
    }

    protected function getOptions(): array
    {
        return [
            'temperature' => 0.7,
            'max_tokens' => 4000,
        ];
    }
}
```

### Example: Market Analysis Agent

**app/Services/AI/Agents/MarketAnalysisAgent.php:**

```php
<?php

namespace App\Services\AI\Agents;

use App\Contracts\AI\AIProvider;

class MarketAnalysisAgent extends BaseAgent
{
    public function getName(): string
    {
        return 'Market Analysis Agent';
    }

    public function getCapabilities(): array
    {
        return [
            'identify_niche',
            'analyze_target_audience',
            'detect_business_model',
            'assess_positioning',
        ];
    }

    public function canHandle(array $context): bool
    {
        return isset($context['website']) && isset($context['pages']);
    }

    protected function getProvider(): AIProvider
    {
        // Use OpenAI for complex market analysis
        return $this->aiManager->provider('openai');
    }

    protected function getSystemPrompt(): string
    {
        return <<<PROMPT
You are an expert business and market analyst specializing in e-commerce.
Analyze websites and identify their market positioning, niche, target audience, and competitive landscape.

Return analysis in JSON format with this structure:
{
  "niche": "specific market niche",
  "target_audience": "detailed audience description",
  "business_model": "B2C/B2B/D2C/etc",
  "price_point": "budget/mid-range/premium/luxury",
  "unique_selling_points": ["USP 1", "USP 2"],
  "main_categories": ["category 1", "category 2"],
  "brand_positioning": "description"
}
PROMPT;
    }

    protected function buildUserPrompt(array $context): string
    {
        $website = $context['website'];
        $pages = collect($context['pages'])->take(20);

        $pagesSummary = $pages->map(fn($page) =>
            "URL: {$page->url}\nTitle: {$page->title}\nType: {$page->page_type}"
        )->join("\n\n");

        return <<<PROMPT
Analyze this e-commerce website:

Website URL: {$website->url}
Type: {$website->type}

Sample Pages:
{$pagesSummary}

Provide a comprehensive market analysis in JSON format.
PROMPT;
    }

    protected function parseResponse(string $response): mixed
    {
        // Remove markdown code blocks if present
        $response = preg_replace('/```json\s*|\s*```/', '', $response);

        return json_decode($response, true);
    }

    protected function getOptions(): array
    {
        return [
            'temperature' => 0.3, // Lower for analytical tasks
            'max_tokens' => 2000,
        ];
    }
}
```

### Example: Content Optimizer Agent

**app/Services/AI/Agents/ContentOptimizerAgent.php:**

```php
<?php

namespace App\Services\AI\Agents;

use App\Contracts\AI\AIProvider;

class ContentOptimizerAgent extends BaseAgent
{
    public function getName(): string
    {
        return 'Content Optimizer Agent';
    }

    public function getCapabilities(): array
    {
        return [
            'optimize_title',
            'optimize_meta_description',
            'optimize_headings',
            'optimize_content',
        ];
    }

    public function canHandle(array $context): bool
    {
        return isset($context['page']) && isset($context['optimization_type']);
    }

    protected function getProvider(): AIProvider
    {
        // Can use local model for simpler optimization tasks
        return $this->aiManager->provider(
            config('ai.routing.content_generation', 'local')
        );
    }

    protected function getSystemPrompt(): string
    {
        return <<<PROMPT
You are an expert SEO copywriter.
Optimize content for search engines while maintaining quality and readability.

Return optimized content in JSON format:
{
  "optimized_title": "...",
  "optimized_meta": "...",
  "character_counts": {"title": 0, "meta": 0},
  "keywords_included": ["keyword1", "keyword2"],
  "reasoning": "why these changes improve SEO"
}
PROMPT;
    }

    protected function buildUserPrompt(array $context): string
    {
        $page = $context['page'];
        $keywords = $context['target_keywords'] ?? [];

        return <<<PROMPT
Optimize this page:

Current Title: {$page->title}
Current Meta: {$page->meta_description}
URL: {$page->url}
Target Keywords: {implode(', ', $keywords)}

Requirements:
- Title: 50-60 characters
- Meta: 150-160 characters
- Include primary keyword naturally
- Make it compelling for clicks

Provide optimized versions.
PROMPT;
    }

    protected function parseResponse(string $response): mixed
    {
        $response = preg_replace('/```json\s*|\s*```/', '', $response);
        return json_decode($response, true);
    }
}
```

---

## 🔄 N8n Workflow Integration

### N8n Workflow Architecture

**Typical N8n SEO Analysis Workflow:**

```
┌────────────────────────────────────────────┐
│ 1. Webhook Trigger                         │
│    (Receives: website_id, analysis_type)   │
└─────────────┬──────────────────────────────┘
              ↓
┌────────────────────────────────────────────┐
│ 2. Fetch Website Data (HTTP Request)       │
│    GET /api/websites/{id}                  │
└─────────────┬──────────────────────────────┘
              ↓
┌────────────────────────────────────────────┐
│ 3. Branch by Analysis Type                 │
│    • Market Analysis → Agent 1             │
│    • Competitor Analysis → Agent 2         │
│    • Content Audit → Agent 3               │
└─────────────┬──────────────────────────────┘
              ↓
┌────────────────────────────────────────────┐
│ 4. Run Multiple Agents in Parallel         │
│    ┌──────────┐  ┌──────────┐  ┌────────┐ │
│    │ Agent 1  │  │ Agent 2  │  │Agent 3 │ │
│    │ (Local)  │  │ (OpenAI) │  │(Local) │ │
│    └──────────┘  └──────────┘  └────────┘ │
└─────────────┬──────────────────────────────┘
              ↓
┌────────────────────────────────────────────┐
│ 5. Aggregate Results                       │
│    (Combine all agent outputs)             │
└─────────────┬──────────────────────────────┘
              ↓
┌────────────────────────────────────────────┐
│ 6. Strategic Orchestrator (OpenAI GPT-4)   │
│    Synthesizes all data into final plan    │
└─────────────┬──────────────────────────────┘
              ↓
┌────────────────────────────────────────────┐
│ 7. Store Results (HTTP Request)            │
│    POST /api/websites/{id}/analysis        │
└─────────────┬──────────────────────────────┘
              ↓
┌────────────────────────────────────────────┐
│ 8. Notify User (Email/Webhook)             │
└────────────────────────────────────────────┘
```

### Laravel ↔ N8n Communication

**app/Services/N8n/N8nWorkflowService.php:**

```php
<?php

namespace App\Services\N8n;

use Illuminate\Support\Facades\Http;

class N8nWorkflowService
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.n8n.base_url');
    }

    /**
     * Trigger SEO analysis workflow
     */
    public function triggerSeoAnalysis(int $websiteId, string $analysisType = 'full'): array
    {
        $response = Http::timeout(5) // Just trigger, don't wait
            ->post("{$this->baseUrl}/webhook/seo-analysis", [
                'website_id' => $websiteId,
                'analysis_type' => $analysisType,
                'callback_url' => route('api.n8n.callback'),
            ]);

        return $response->json();
    }

    /**
     * Trigger content optimization workflow
     */
    public function triggerContentOptimization(int $pageId, array $options = []): array
    {
        $response = Http::timeout(5)
            ->post("{$this->baseUrl}/webhook/content-optimization", [
                'page_id' => $pageId,
                'options' => $options,
                'callback_url' => route('api.n8n.callback'),
            ]);

        return $response->json();
    }

    /**
     * Handle callback from N8n workflow
     */
    public function handleCallback(array $data): void
    {
        // Process results from N8n workflow
        $websiteId = $data['website_id'];
        $results = $data['results'];

        // Store results
        // Trigger next steps
        // Notify user
    }
}
```

**routes/api.php:**

```php
Route::post('/n8n/callback', [N8nCallbackController::class, 'handle'])
    ->name('api.n8n.callback')
    ->middleware('verify-n8n-signature'); // Add security
```

---

## 📊 Migration Strategy

### Phase 1 → 2: Add Local Models

**What Changes:**
```php
// config/ai.php
'default_provider' => 'openai', // ← Stay the same

'routing' => [
    'market_analysis' => 'openai',        // Keep complex on OpenAI
    'content_generation' => 'local',      // ← Move to local
    'meta_optimization' => 'local',       // ← Move to local
    'strategic_planning' => 'openai',     // Keep on OpenAI
],
```

**Infrastructure Needed:**
- Deploy Ollama (or vLLM, LocalAI)
- Choose model (Llama 3, Mistral, etc.)
- Configure endpoint in .env

**Code Changes:** ZERO ✅ (abstraction layer handles it)

**Cost Savings:** 60-80% (simple tasks on local models)

---

### Phase 2 → 3: Add Multi-Agent System

**What Changes:**
```php
// Instead of single AI call
$analysis = $aiManager->provider()->complete($messages);

// Use specialized agents
$marketAgent = app(MarketAnalysisAgent::class);
$contentAgent = app(ContentOptimizerAgent::class);
$competitorAgent = app(CompetitorAnalysisAgent::class);

$results = [
    'market' => $marketAgent->execute($context),
    'content' => $contentAgent->execute($context),
    'competitors' => $competitorAgent->execute($context),
];
```

**Code Changes:** Incremental (agents are additive)

**Benefits:**
- Each agent specialized
- Can run in parallel
- Better results
- Easier to test/improve

---

### Phase 3 → 4: Add N8n Orchestration

**What Changes:**
```php
// Instead of orchestrating in Laravel
$results = $orchestrator->analyzeAndRecommend($website);

// Trigger N8n workflow
$n8n = app(N8nWorkflowService::class);
$n8n->triggerSeoAnalysis($website->id);

// N8n handles orchestration
// Calls back when done
```

**Code Changes:** Minimal (N8n becomes orchestrator)

**Benefits:**
- Visual workflow editor
- Non-developers can modify workflows
- Complex multi-step processes
- Better monitoring
- Can integrate with anything

---

## 🗂️ Directory Structure

```
app/
├── Contracts/
│   └── AI/
│       ├── AIProvider.php          ← Interface
│       └── Agent.php               ← Interface
│
├── DTOs/
│   ├── AIResponse.php              ← Data transfer objects
│   └── AgentResult.php
│
├── Services/
│   ├── AI/
│   │   ├── AIProviderManager.php   ← Strategy pattern
│   │   ├── Providers/
│   │   │   ├── OpenAIProvider.php  ← Phase 1
│   │   │   ├── LocalLLMProvider.php← Phase 2
│   │   │   └── N8nProvider.php     ← Phase 3
│   │   └── Agents/
│   │       ├── BaseAgent.php
│   │       ├── MarketAnalysisAgent.php
│   │       ├── ContentOptimizerAgent.php
│   │       ├── CompetitorAnalysisAgent.php
│   │       └── ... (more specialized agents)
│   │
│   ├── N8n/
│   │   └── N8nWorkflowService.php
│   │
│   └── OpenAI/
│       └── (existing OpenAI services)
│
config/
└── ai.php                          ← AI configuration
```

---

## 🧪 Testing Strategy

**tests/Unit/AI/AIProviderTest.php:**

```php
<?php

namespace Tests\Unit\AI;

use App\Services\AI\AIProviderManager;
use Tests\TestCase;

class AIProviderTest extends TestCase
{
    public function test_can_switch_providers_transparently()
    {
        $manager = app(AIProviderManager::class);

        // Same interface, different providers
        $openai = $manager->provider('openai');
        $local = $manager->provider('local');

        $messages = [
            ['role' => 'user', 'content' => 'Hello']
        ];

        $response1 = $openai->complete($messages);
        $response2 = $local->complete($messages);

        // Both return AIResponse objects
        $this->assertInstanceOf(AIResponse::class, $response1);
        $this->assertInstanceOf(AIResponse::class, $response2);

        // Different providers
        $this->assertEquals('openai', $response1->provider);
        $this->assertEquals('local-llm', $response2->provider);
    }

    public function test_fallback_chain_works()
    {
        config(['ai.default_provider' => 'non-existent']);

        $manager = app(AIProviderManager::class);
        $provider = $manager->bestAvailable();

        // Should fallback to first available
        $this->assertNotNull($provider);
    }
}
```

---

## 📝 Configuration Examples

**.env for Phase 1 (MVP):**
```env
AI_DEFAULT_PROVIDER=openai
OPENAI_API_KEY=sk-...
```

**.env for Phase 2 (Hybrid):**
```env
AI_DEFAULT_PROVIDER=openai
AI_CONTENT_PROVIDER=local
AI_META_PROVIDER=local

OPENAI_API_KEY=sk-...
LOCAL_LLM_ENDPOINT=http://localhost:11434
LOCAL_LLM_MODEL=llama3
```

**.env for Phase 3 (Multi-Agent + N8n):**
```env
AI_DEFAULT_PROVIDER=openai
AI_CONTENT_PROVIDER=local
AI_WORKFLOW_PROVIDER=n8n

OPENAI_API_KEY=sk-...
LOCAL_LLM_ENDPOINT=http://localhost:11434
N8N_BASE_URL=https://n8n.searchpal.com
N8N_WEBHOOK_SECRET=...
```

---

## 🎯 Summary: Why This Architecture?

### ✅ Benefits

1. **Start Fast**
   - Use OpenAI immediately
   - No complex setup
   - High quality results

2. **Scale Smart**
   - Transition seamlessly to local models
   - Reduce costs by 60-80%
   - No code rewrites

3. **Future-Proof**
   - Can add any provider
   - Can use multiple providers
   - Can migrate to N8n orchestration

4. **Flexibility**
   - Route by complexity
   - Route by cost
   - Route by availability

5. **Testability**
   - Easy to mock providers
   - Easy to test agents
   - Easy to benchmark

---

## 🚀 Next Steps

1. **Implement abstraction layer** (Week 1-2)
2. **Start with OpenAI** (Week 3-8)
3. **Add local models** (Month 4-6)
4. **Build multi-agent system** (Month 6-8)
5. **Integrate N8n** (Month 8+)

**The beauty:** Each step is **additive**, not **replacement**!

---

Would you like me to:
1. Create the complete provider implementations?
2. Design specific agent architectures?
3. Create N8n workflow templates?
4. Build the migration scripts for each phase?

This abstraction layer gives you **maximum flexibility** with **zero lock-in**! 🎯
