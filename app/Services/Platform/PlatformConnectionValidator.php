<?php

namespace App\Services\Platform;

use App\Models\Website;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PlatformConnectionValidator
{
    /**
     * Validate platform connection for a website
     */
    public function validate(Website $website): array
    {
        return match ($website->type) {
            'wordpress' => $this->validateWordPress($website),
            'woocommerce' => $this->validateWooCommerce($website),
            'shopify' => $this->validateShopify($website),
            default => [
                'success' => false,
                'message' => 'Unknown platform type',
            ],
        };
    }

    /**
     * Validate WordPress REST API connection
     */
    protected function validateWordPress(Website $website): array
    {
        if (!$website->wp_rest_url || !$website->wp_username || !$website->wp_app_password) {
            return [
                'success' => true,
                'message' => 'No credentials provided - connection skipped',
                'skipped' => true,
            ];
        }

        try {
            // Test authentication by fetching current user
            $response = Http::withBasicAuth($website->wp_username, $website->wp_app_password)
                ->timeout(10)
                ->get($website->wp_rest_url . '/users/me');

            if ($response->successful()) {
                $user = $response->json();
                return [
                    'success' => true,
                    'message' => 'Successfully connected to WordPress',
                    'data' => [
                        'user_name' => $user['name'] ?? 'Unknown',
                        'user_email' => $user['email'] ?? null,
                        'capabilities' => $user['capabilities'] ?? [],
                    ],
                ];
            }

            return [
                'success' => false,
                'message' => 'WordPress connection failed: ' . $response->status() . ' - ' . $response->body(),
                'error_code' => $response->status(),
            ];
        } catch (\Exception $e) {
            Log::error('WordPress connection validation failed', [
                'website_id' => $website->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Connection error: ' . $e->getMessage(),
                'exception' => get_class($e),
            ];
        }
    }

    /**
     * Validate WooCommerce API connection
     */
    protected function validateWooCommerce(Website $website): array
    {
        // First validate WordPress connection
        $wpResult = $this->validateWordPress($website);
        if (!$wpResult['success'] && !($wpResult['skipped'] ?? false)) {
            return $wpResult;
        }

        if (!$website->wc_consumer_key || !$website->wc_consumer_secret) {
            return [
                'success' => true,
                'message' => 'WordPress connected, WooCommerce credentials not provided',
                'skipped' => true,
            ];
        }

        try {
            // Test WooCommerce REST API
            $wcApiUrl = rtrim($website->url, '/') . '/wp-json/wc/v3';

            $response = Http::withBasicAuth($website->wc_consumer_key, $website->wc_consumer_secret)
                ->timeout(10)
                ->get($wcApiUrl . '/system_status');

            if ($response->successful()) {
                $systemStatus = $response->json();
                return [
                    'success' => true,
                    'message' => 'Successfully connected to WooCommerce',
                    'data' => [
                        'wc_version' => $systemStatus['environment']['version'] ?? 'Unknown',
                        'wordpress_version' => $systemStatus['environment']['wp_version'] ?? 'Unknown',
                    ],
                ];
            }

            return [
                'success' => false,
                'message' => 'WooCommerce connection failed: ' . $response->status() . ' - ' . $response->body(),
                'error_code' => $response->status(),
            ];
        } catch (\Exception $e) {
            Log::error('WooCommerce connection validation failed', [
                'website_id' => $website->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'WooCommerce connection error: ' . $e->getMessage(),
                'exception' => get_class($e),
            ];
        }
    }

    /**
     * Validate Shopify API connection
     */
    protected function validateShopify(Website $website): array
    {
        if (!$website->shopify_store_url || !$website->shopify_access_token) {
            return [
                'success' => true,
                'message' => 'No Shopify credentials provided - connection skipped',
                'skipped' => true,
            ];
        }

        try {
            // Test Shopify Admin API
            $shopifyApiUrl = rtrim($website->shopify_store_url, '/') . '/admin/api/2024-01';

            $response = Http::withHeaders([
                'X-Shopify-Access-Token' => $website->shopify_access_token,
            ])
                ->timeout(10)
                ->get($shopifyApiUrl . '/shop.json');

            if ($response->successful()) {
                $shop = $response->json('shop');
                return [
                    'success' => true,
                    'message' => 'Successfully connected to Shopify',
                    'data' => [
                        'shop_name' => $shop['name'] ?? 'Unknown',
                        'domain' => $shop['domain'] ?? null,
                        'email' => $shop['email'] ?? null,
                        'plan_name' => $shop['plan_name'] ?? null,
                    ],
                ];
            }

            return [
                'success' => false,
                'message' => 'Shopify connection failed: ' . $response->status() . ' - ' . $response->body(),
                'error_code' => $response->status(),
            ];
        } catch (\Exception $e) {
            Log::error('Shopify connection validation failed', [
                'website_id' => $website->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Shopify connection error: ' . $e->getMessage(),
                'exception' => get_class($e),
            ];
        }
    }
}
