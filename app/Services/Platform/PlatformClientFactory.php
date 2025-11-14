<?php

namespace App\Services\Platform;

use App\Models\Website;

class PlatformClientFactory
{
    public static function make(Website $website)
    {
        return match($website->type) {
            'WordPress' => new WordPressClient($website),
            // 'Shopify' => new ShopifyClient($website),
            // 'WooCommerce' => new WooCommerceClient($website),
            default => new MockPlatformClient($website), // Fallback to mock for unsupported platforms
        };
    }
}
