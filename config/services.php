<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'ti' => [
        'base_url' => env('TI_BASE_URL', 'http://localhost:8000'),
        'api_key' => env('TI_API_KEY'),
        'webhook_secret' => env('TI_WEBHOOK_SECRET'),
        'timeout' => env('TI_TIMEOUT', 300), // 5 minutes default
        'minio_endpoint' => env('TI_MINIO_ENDPOINT', 'http://ti-minio:9000'),
        'minio_bucket' => env('TI_MINIO_BUCKET', 'ti-artifacts'),
    ],

    'dataforseo' => [
        'login' => env('DATAFORSEO_LOGIN'),
        'password' => env('DATAFORSEO_PASSWORD'),
        'api_url' => 'https://api.dataforseo.com',
    ],

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-4-turbo-preview'),
        'max_tokens' => env('OPENAI_MAX_TOKENS', 4096),
        'temperature' => env('OPENAI_TEMPERATURE', 0.7),
    ],

    'anthropic' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-4-20250514'),
        'max_tokens' => env('ANTHROPIC_MAX_TOKENS', 4096),
    ],

    'ai' => [
        'provider' => env('AI_PROVIDER', 'claude'), // Options: claude, openai (default to claude for safety)
    ],

];
