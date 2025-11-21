<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class AIServiceFactory
{
    /**
     * Create AI service instance based on configured provider
     *
     * @return ClaudeService|OpenAIService
     */
    public static function make(): ClaudeService|OpenAIService
    {
        $provider = config('services.ai.provider', 'claude');

        Log::info("AI Provider selected: {$provider}");

        return match($provider) {
            'openai' => app(OpenAIService::class),
            'claude' => app(ClaudeService::class),
            default => app(ClaudeService::class), // Always safe fallback to Claude
        };
    }
}
