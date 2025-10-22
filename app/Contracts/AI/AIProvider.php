<?php

namespace App\Contracts\AI;

interface AIProvider
{
    /**
     * Complete a chat conversation with messages
     *
     * @param array $messages Array of messages with 'role' and 'content'
     * @param array $options Additional options like temperature, max_tokens, etc.
     * @return string The AI's response content
     */
    public function complete(array $messages, array $options = []): string;

    /**
     * Stream a chat conversation response
     *
     * @param array $messages Array of messages with 'role' and 'content'
     * @param array $options Additional options
     * @return \Generator
     */
    public function stream(array $messages, array $options = []): \Generator;

    /**
     * Check if the AI provider is available and configured
     *
     * @return bool
     */
    public function isAvailable(): bool;

    /**
     * Get the provider name (e.g., 'openai', 'local', 'n8n')
     *
     * @return string
     */
    public function getName(): string;

    /**
     * Get the model being used
     *
     * @return string
     */
    public function getModel(): string;
}
