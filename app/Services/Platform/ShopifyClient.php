<?php

namespace App\Services\Platform;

use App\Models\Website;
use Illuminate\Support\Facades\Http;

class ShopifyClient
{
    protected Website $website;
    protected string $baseUrl;

    public function __construct(Website $website)
    {
        $this->website = $website;
        $this->baseUrl = rtrim($website->shopify_store_url, '/') . '/admin/api/2024-01';
    }

    /**
     * Get all products from Shopify
     */
    public function getAllProducts(): array
    {
        return $this->fetchAllPages('/products.json');
    }

    /**
     * Get all pages from Shopify
     */
    public function getAllPages(): array
    {
        return $this->fetchAllPages('/pages.json');
    }

    /**
     * Fetch all items from a paginated endpoint
     */
    protected function fetchAllPages(string $endpoint): array
    {
        $allItems = [];
        $pageInfo = null;

        do {
            $url = $this->baseUrl . $endpoint;
            $params = ['limit' => 250];

            if ($pageInfo) {
                $params['page_info'] = $pageInfo;
            }

            $response = Http::withHeaders([
                'X-Shopify-Access-Token' => $this->website->shopify_access_token,
            ])->get($url, $params);

            if (!$response->successful()) {
                break;
            }

            $data = $response->json();
            $resourceKey = str_replace('.json', '', basename($endpoint)); // 'products' or 'pages'

            if (empty($data[$resourceKey])) {
                break;
            }

            $allItems = array_merge($allItems, $data[$resourceKey]);

            // Check for next page
            $linkHeader = $response->header('Link');
            $pageInfo = $this->extractNextPageInfo($linkHeader);
        } while ($pageInfo);

        return $allItems;
    }

    /**
     * Extract next page info from Link header
     */
    protected function extractNextPageInfo(?string $linkHeader): ?string
    {
        if (!$linkHeader) {
            return null;
        }

        // Parse Link header for rel="next"
        if (preg_match('/<[^>]*[?&]page_info=([^>&]+)>;\s*rel="next"/', $linkHeader, $matches)) {
            return $matches[1];
        }

        return null;
    }
}
