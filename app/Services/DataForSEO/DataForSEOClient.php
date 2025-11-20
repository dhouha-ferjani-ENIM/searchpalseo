<?php

namespace App\Services\DataForSEO;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class DataForSEOClient
{
    protected string $baseUrl = 'https://api.dataforseo.com/v3';
    protected string $login;
    protected string $password;
    protected int $timeout = 60;

    public function __construct()
    {
        $this->login = config('services.dataforseo.login');
        $this->password = config('services.dataforseo.password');

        if (empty($this->login) || empty($this->password)) {
            throw new \Exception('DataForSEO credentials not configured. Check DATAFORSEO_LOGIN and DATAFORSEO_PASSWORD in .env');
        }
    }

    /**
     * Get top 10 organic results for a keyword
     *
     * @param string $keyword The search keyword
     * @param string $locationName Location name (e.g., "United States")
     * @param string $languageCode Language code (e.g., "en")
     * @param int $depth Number of results to fetch (default 10)
     * @return array
     */
    public function getSerpResults(
        string $keyword,
        string $locationName = 'United States',
        string $languageCode = 'en',
        int $depth = 10
    ): array {
        // Get location code
        $locationCode = $this->getLocationCode($locationName, $languageCode);

        $endpoint = '/serp/google/organic/live/advanced';

        $payload = [[
            'keyword' => $keyword,
            'location_code' => $locationCode,
            'language_code' => $languageCode,
            'depth' => $depth,
            'device' => 'desktop',
            'os' => 'windows',
        ]];

        Log::info('DataForSEO SERP Request', [
            'keyword' => $keyword,
            'location' => $locationName,
            'location_code' => $locationCode,
        ]);

        $response = $this->post($endpoint, $payload);

        // Extract organic results
        return $this->extractOrganicResults($response);
    }

    /**
     * Extract organic results from SERP response
     */
    protected function extractOrganicResults(array $response): array
    {
        $results = [];

        if (!isset($response['tasks'][0]['result'][0]['items'])) {
            Log::warning('No SERP items found in DataForSEO response');
            return [];
        }

        $items = $response['tasks'][0]['result'][0]['items'];

        foreach ($items as $item) {
            // Only include organic results (not ads, people also ask, etc.)
            if ($item['type'] !== 'organic') {
                continue;
            }

            $results[] = [
                'position' => $item['rank_group'] ?? null,
                'url' => $item['url'] ?? null,
                'domain' => $item['domain'] ?? null,
                'title' => $item['title'] ?? null,
                'description' => $item['description'] ?? null,
                'breadcrumb' => $item['breadcrumb'] ?? null,
            ];

            // Stop at 10 results
            if (count($results) >= 10) {
                break;
            }
        }

        Log::info('DataForSEO extracted organic results', [
            'count' => count($results),
        ]);

        return $results;
    }

    /**
     * Get location code for a location name
     */
    public function getLocationCode(string $locationName, string $languageCode): int
    {
        // Common hardcoded location codes for fast lookup
        $commonLocations = [
            'United States' => 2840,
            'United Kingdom' => 2826,
            'Canada' => 2124,
            'Australia' => 2036,
            'Germany' => 2276,
            'France' => 2250,
            'Spain' => 2724,
            'Italy' => 2380,
            'Netherlands' => 2528,
            'India' => 2356,
        ];

        // Check if it's a common location
        if (isset($commonLocations[$locationName])) {
            return $commonLocations[$locationName];
        }

        // Cache location codes for 30 days
        $cacheKey = "dataforseo_location_{$locationName}_{$languageCode}";

        return Cache::remember($cacheKey, now()->addDays(30), function () use ($locationName, $languageCode) {
            $locations = $this->get('/serp/google/locations');

            $location = collect($locations['tasks'][0]['result'] ?? [])
                ->first(function ($loc) use ($locationName, $languageCode) {
                    return stripos($loc['location_name'], $locationName) !== false
                        && $loc['location_code'] !== null;
                });

            if (!$location) {
                Log::warning("Location not found, using default", [
                    'requested' => $locationName,
                ]);
                return 2840; // Default to United States
            }

            return $location['location_code'];
        });
    }

    /**
     * Get supported languages
     */
    public function getLanguages(): array
    {
        $cacheKey = 'dataforseo_languages';

        return Cache::remember($cacheKey, now()->addDays(30), function () {
            $response = $this->get('/serp/google/languages');
            return $response['tasks'][0]['result'] ?? [];
        });
    }

    /**
     * Get supported locations
     */
    public function getLocations(): array
    {
        $cacheKey = 'dataforseo_locations';

        return Cache::remember($cacheKey, now()->addDays(30), function () {
            $response = $this->get('/serp/google/locations');
            return $response['tasks'][0]['result'] ?? [];
        });
    }

    /**
     * Check account balance
     */
    public function checkBalance(): array
    {
        $response = $this->get('/appendix/user_data');

        $money = $response['tasks'][0]['result']['money'] ?? [];

        return [
            'balance' => $money['balance'] ?? 0,
            'currency' => $money['currency'] ?? 'USD',
            'limit' => $money['limit'] ?? 0,
        ];
    }

    /**
     * Make GET request to DataForSEO API
     */
    protected function get(string $endpoint): array
    {
        $url = $this->baseUrl . $endpoint;

        $response = Http::timeout($this->timeout)
            ->withOptions(['verify' => false]) // Accept self-signed certificates in dev
            ->withBasicAuth($this->login, $this->password)
            ->get($url);

        if (!$response->successful()) {
            Log::error('DataForSEO API Error', [
                'endpoint' => $endpoint,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new \Exception("DataForSEO API request failed: {$response->status()}");
        }

        $data = $response->json();

        // Check for API errors
        if (isset($data['status_code']) && $data['status_code'] !== 20000) {
            $errorMessage = $data['status_message'] ?? 'Unknown error';
            Log::error('DataForSEO API returned error', [
                'code' => $data['status_code'],
                'message' => $errorMessage,
            ]);

            throw new \Exception("DataForSEO error: {$errorMessage}");
        }

        return $data;
    }

    /**
     * Make POST request to DataForSEO API
     */
    protected function post(string $endpoint, array $data): array
    {
        $url = $this->baseUrl . $endpoint;

        $response = Http::timeout($this->timeout)
            ->withOptions(['verify' => false]) // Accept self-signed certificates in dev
            ->withBasicAuth($this->login, $this->password)
            ->post($url, $data);

        if (!$response->successful()) {
            Log::error('DataForSEO API Error', [
                'endpoint' => $endpoint,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new \Exception("DataForSEO API request failed: {$response->status()}");
        }

        $result = $response->json();

        // Check for API errors
        if (isset($result['status_code']) && $result['status_code'] !== 20000) {
            $errorMessage = $result['status_message'] ?? 'Unknown error';
            Log::error('DataForSEO API returned error', [
                'code' => $result['status_code'],
                'message' => $errorMessage,
            ]);

            throw new \Exception("DataForSEO error: {$errorMessage}");
        }

        // Log cost
        $cost = $result['tasks'][0]['cost'] ?? 0;
        if ($cost > 0) {
            Log::info('DataForSEO API cost', [
                'endpoint' => $endpoint,
                'cost' => $cost,
            ]);
        }

        return $result;
    }

    /**
     * Calculate cost for SERP request
     */
    public function calculateSerpCost(): float
    {
        // SERP Live Advanced typically costs $0.0006 per request
        // This may vary, check DataForSEO pricing
        return 0.0006;
    }
}
