<?php

namespace App\Services\AI;

use App\Contracts\AI\AIProvider;
use OpenAI\Laravel\Facades\OpenAI;

class OpenAIProvider implements AIProvider
{
    protected string $model;
    protected float $temperature;
    protected int $maxTokens;

    public function __construct()
    {
        $this->model = config('ai.openai.model', 'gpt-4-turbo');
        $this->temperature = config('ai.openai.temperature', 0.7);
        $this->maxTokens = config('ai.openai.max_tokens', 2000);
    }

    /**
     * Complete a chat conversation with messages
     */
    public function complete(array $messages, array $options = []): string
    {
        $response = OpenAI::chat()->create([
            'model' => $options['model'] ?? $this->model,
            'messages' => $messages,
            'temperature' => $options['temperature'] ?? $this->temperature,
            'max_tokens' => $options['max_tokens'] ?? $this->maxTokens,
        ]);

        return $response->choices[0]->message->content;
    }

    /**
     * Stream a chat conversation response
     */
    public function stream(array $messages, array $options = []): \Generator
    {
        $stream = OpenAI::chat()->createStreamed([
            'model' => $options['model'] ?? $this->model,
            'messages' => $messages,
            'temperature' => $options['temperature'] ?? $this->temperature,
            'max_tokens' => $options['max_tokens'] ?? $this->maxTokens,
        ]);

        foreach ($stream as $response) {
            $content = $response->choices[0]->delta->content ?? '';
            if ($content !== '') {
                yield $content;
            }
        }
    }

    /**
     * Check if the AI provider is available and configured
     */
    public function isAvailable(): bool
    {
        return !empty(config('openai.api_key'));
    }

    /**
     * Get the provider name
     */
    public function getName(): string
    {
        return 'openai';
    }

    /**
     * Get the model being used
     */
    public function getModel(): string
    {
        return $this->model;
    }
}
