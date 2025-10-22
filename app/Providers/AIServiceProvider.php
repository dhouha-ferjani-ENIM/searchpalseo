<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AIServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Bind the AIProvider interface to the configured implementation
        $this->app->singleton(\App\Contracts\AI\AIProvider::class, function ($app) {
            $provider = config('ai.default_provider', 'openai');

            return match ($provider) {
                'openai' => new \App\Services\AI\OpenAIProvider(),
                // 'local' => new \App\Services\AI\LocalLLMProvider(), // Phase 2
                // 'n8n' => new \App\Services\AI\N8nProvider(),         // Phase 3
                default => new \App\Services\AI\OpenAIProvider(),
            };
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
