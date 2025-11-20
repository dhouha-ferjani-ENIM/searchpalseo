<?php

namespace App\Services\AI;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;
use Exception;

class Phi3Client
{
    protected GuzzleClient $client;
    protected string $endpoint;
    protected string $apiKey;
    protected int $maxTokens;
    protected float $temperature;
    protected float $topP;

    public function __construct()
    {
        $resourceName = config('phi.resource_name');
        $deployment = config('phi.deployment');
        $apiVersion = config('phi.api_version');

        // Support both full endpoint or resource name
        if (config('phi.endpoint')) {
            $this->endpoint = config('phi.endpoint');
        } else {
            if (empty($resourceName) || empty($deployment)) {
                throw new Exception('Phi-3 configuration missing. Set PHI_ENDPOINT or (PHI_RESOURCE_NAME + PHI_DEPLOYMENT) in .env');
            }
            $this->endpoint = "https://{$resourceName}.openai.azure.com/openai/deployments/{$deployment}/chat/completions?api-version={$apiVersion}";
        }

        $this->apiKey = config('phi.api_key');

        if (empty($this->apiKey)) {
            throw new Exception('Phi-3 API key not configured. Set PHI_API_KEY in .env');
        }

        $this->maxTokens = config('phi.max_tokens', 2048);
        $this->temperature = config('phi.temperature', 0.0);
        $this->topP = config('phi.top_p', 1.0);

        $this->client = new GuzzleClient([
            'timeout' => config('phi.timeout', 60),
            'verify' => false, // Disable SSL verification for dev
        ]);
    }

    /**
     * Send a chat completion request to Phi-3 API
     *
     * @param array $messages
     * @param array $options
     * @return array
     * @throws Exception
     */
    public function chatCompletion(array $messages, array $options = []): array
    {
        $payload = [
            'messages' => $messages,
            'max_tokens' => $options['max_tokens'] ?? $this->maxTokens,
            'temperature' => $options['temperature'] ?? $this->temperature,
            'top_p' => $options['top_p'] ?? $this->topP,
        ];

        Log::info('Phi-3 API request', [
            'endpoint' => $this->endpoint,
            'message_count' => count($messages),
            'max_tokens' => $payload['max_tokens'],
        ]);

        try {
            $response = $this->client->post($this->endpoint, [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'api-key' => $this->apiKey,
                ],
                'json' => $payload,
            ]);

            $statusCode = $response->getStatusCode();
            $body = $response->getBody()->getContents();

            if ($statusCode !== 200) {
                throw new Exception("Phi-3 API returned status {$statusCode}: {$body}");
            }

            $data = json_decode($body, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Invalid JSON response from Phi-3 API: ' . json_last_error_msg());
            }

            Log::info('Phi-3 API response received', [
                'usage' => $data['usage'] ?? [],
                'finish_reason' => $data['choices'][0]['finish_reason'] ?? null,
            ]);

            return $data;

        } catch (GuzzleException $e) {
            Log::error('Phi-3 API request failed', [
                'endpoint' => $this->endpoint,
                'error' => $e->getMessage(),
            ]);

            throw new Exception('Phi-3 API request failed: ' . $e->getMessage());
        }
    }

    /**
     * Get the content from the first choice in the response
     *
     * @param array $response
     * @return string
     * @throws Exception
     */
    public function getContent(array $response): string
    {
        if (!isset($response['choices'][0]['message']['content'])) {
            throw new Exception('No content in Phi-3 response');
        }

        return $response['choices'][0]['message']['content'];
    }

    /**
     * Get token usage from response
     *
     * @param array $response
     * @return array
     */
    public function getUsage(array $response): array
    {
        return [
            'prompt_tokens' => $response['usage']['prompt_tokens'] ?? 0,
            'completion_tokens' => $response['usage']['completion_tokens'] ?? 0,
            'total_tokens' => $response['usage']['total_tokens'] ?? 0,
        ];
    }
}
