<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Microsoft Phi-3/Phi-3.5 Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for Microsoft Phi-3/Phi-3.5 chat completions API
    | Uses Azure OpenAI compatible endpoint format
    |
    */

    'resource_name' => env('PHI_RESOURCE_NAME'),

    'deployment' => env('PHI_DEPLOYMENT', 'phi-3.5-mini-instruct'),

    'api_key' => env('PHI_API_KEY'),

    'api_version' => env('PHI_API_VERSION', '2024-05-01-preview'),

    'endpoint' => env('PHI_ENDPOINT'),

    // Model parameters
    'max_tokens' => env('PHI_MAX_TOKENS', 2048),

    'temperature' => env('PHI_TEMPERATURE', 0.0),

    'top_p' => env('PHI_TOP_P', 1.0),

    'timeout' => env('PHI_TIMEOUT', 60),

];
