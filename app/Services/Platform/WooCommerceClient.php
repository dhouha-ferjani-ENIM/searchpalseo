<?php

namespace App\Services\Platform;

use App\Models\Website;
use Illuminate\Support\Facades\Http;

class WooCommerceClient
{
    protected Website $website;
    protected string $baseUrl;

    public function __construct(Website $website)
    {
        $this->website = $website;
        $this->baseUrl = rtrim($website->url, '/') . '/wp-json/wc/v3';
    }

    /**
     * Get all products from WooCommerce
     */
    public function getAllProducts(): array
    {
        $allProducts = [];
        $page = 1;
        $perPage = 100;

        do {
            $response = Http::withBasicAuth(
                $this->website->wc_consumer_key,
                $this->website->wc_consumer_secret
            )
                ->get($this->baseUrl . '/products', [
                    'page' => $page,
                    'per_page' => $perPage,
                ]);

            if (!$response->successful()) {
                break;
            }

            $products = $response->json();

            if (empty($products)) {
                break;
            }

            $allProducts = array_merge($allProducts, $products);
            $page++;

            // Check if there are more pages
            $totalPages = $response->header('X-WP-TotalPages');
            if ($page > $totalPages) {
                break;
            }
        } while (true);

        return $allProducts;
    }
}
