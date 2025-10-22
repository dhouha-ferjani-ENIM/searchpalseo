<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default AI Provider
    |--------------------------------------------------------------------------
    |
    | This option controls the default AI provider that will be used by the
    | application. You may set this to any of the providers defined below.
    |
    | Supported: "openai", "local", "n8n"
    |
    */
    'default_provider' => env('AI_PROVIDER', 'openai'),

    /*
    |--------------------------------------------------------------------------
    | OpenAI Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for OpenAI GPT models (Phase 1)
    |
    */
    'openai' => [
        'model' => env('OPENAI_MODEL', 'gpt-4-turbo'),
        'temperature' => env('OPENAI_TEMPERATURE', 0.7),
        'max_tokens' => env('OPENAI_MAX_TOKENS', 2000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Local LLM Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for local LLM (Ollama) - Phase 2
    |
    */
    'local' => [
        'enabled' => env('LOCAL_LLM_ENABLED', false),
        'endpoint' => env('LOCAL_LLM_ENDPOINT', 'http://localhost:11434'),
        'model' => env('LOCAL_LLM_MODEL', 'llama3'),
        'temperature' => env('LOCAL_LLM_TEMPERATURE', 0.7),
        'max_tokens' => env('LOCAL_LLM_MAX_TOKENS', 2000),
    ],

    /*
    |--------------------------------------------------------------------------
    | N8n Workflow Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for N8n workflow orchestration - Phase 3
    |
    */
    'n8n' => [
        'enabled' => env('N8N_ENABLED', false),
        'endpoint' => env('N8N_ENDPOINT', 'http://localhost:5678'),
        'webhook_url' => env('N8N_WEBHOOK_URL', ''),
        'api_key' => env('N8N_API_KEY', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Task Routing Configuration
    |--------------------------------------------------------------------------
    |
    | Route different AI tasks to different providers (Phase 2+)
    | When null, uses default_provider for all tasks
    |
    */
    'routing' => [
        'market_analysis' => env('AI_ROUTE_MARKET_ANALYSIS', null), // Complex → OpenAI
        'content_generation' => env('AI_ROUTE_CONTENT_GEN', null),   // Simple → Local
        'meta_optimization' => env('AI_ROUTE_META_OPT', null),       // Simple → Local
        'strategic_planning' => env('AI_ROUTE_STRATEGIC', null),      // Complex → OpenAI
    ],
];
