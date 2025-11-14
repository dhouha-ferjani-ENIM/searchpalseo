<?php

namespace App\Services\Platform;

use App\Models\Website;

class MockPlatformClient
{
    protected Website $website;

    public function __construct(Website $website)
    {
        $this->website = $website;
    }

    public function testConnection(): bool
    {
        // Always return true for mock
        return true;
    }

    public function getPosts(int $limit = 50): array
    {
        $posts = [];

        for ($i = 1; $i <= $limit; $i++) {
            $hasIssues = rand(1, 100) > 70; // 30% have issues

            $posts[] = (object) [
                'id' => $i,
                'title' => $this->generateMockTitle($hasIssues),
                'url' => $this->website->url . '/post-' . $i,
                'meta_description' => $hasIssues && rand(1, 2) === 1 ? '' : $this->generateMockMetaDescription(),
                'featured_image' => 'https://picsum.photos/800/600?random=' . $i,
                'featured_image_alt' => $hasIssues && rand(1, 2) === 1 ? '' : 'Natural cosmetics product image ' . $i,
                'content' => $this->generateMockContent(),
                'published_at' => now()->subDays(rand(1, 365))->toDateTimeString(),
            ];
        }

        return $posts;
    }

    protected function generateMockTitle(bool $hasIssues = false): string
    {
        $titles = [
            'Best Natural Face Creams for Sensitive Skin',
            'Organic Skincare Routine for Glowing Skin',
            'Top 10 Natural Ingredients in Clean Beauty Products',
            'How to Choose Vegan Cosmetics',
            'Natural Anti-Aging Serums That Actually Work',
            'Eco-Friendly Makeup Brands You Need to Try',
            'DIY Natural Face Masks for All Skin Types',
            'Benefits of Plant-Based Skincare',
            'Natural Sunscreen Guide for Summer',
            'Cruelty-Free Beauty Products Worth Buying',
            'Essential Oils in Natural Cosmetics',
            'Organic Lip Balm Recipe with Beeswax',
            'Natural Alternatives to Chemical Exfoliants',
            'Best Clean Beauty Brands for Acne-Prone Skin',
            'Sustainable Packaging in Natural Cosmetics',
            'Hyaluronic Acid from Natural Sources',
            'Natural Hair Care for Damaged Hair',
            'Vegan vs Organic Cosmetics Explained',
            'Natural Makeup Removers That Work',
            'Plant-Based Retinol Alternatives',
        ];

        $title = $titles[array_rand($titles)];

        if ($hasIssues) {
            // Make title too short or too long
            if (rand(1, 2) === 1) {
                $title = substr($title, 0, 20); // Too short
            } else {
                $title = $title . ' - Complete Guide with Reviews, Comparisons, and Expert Recommendations for Every Budget'; // Too long
            }
        }

        return $title;
    }

    protected function generateMockMetaDescription(): string
    {
        $descriptions = [
            'Discover natural and organic skincare products that are gentle, effective, and eco-friendly.',
            'Learn about clean beauty ingredients and sustainable cosmetics for healthy, radiant skin.',
            'Expert-tested natural cosmetics with honest reviews and ingredient breakdowns.',
            'Your complete guide to switching to natural, cruelty-free, and vegan beauty products.',
            'Find the best natural alternatives to conventional cosmetics for all skin types.',
            'Explore plant-based skincare solutions backed by science and customer reviews.',
        ];

        return $descriptions[array_rand($descriptions)];
    }

    protected function generateMockContent(): string
    {
        $contentVariations = [
            "Natural cosmetics are made with plant-based ingredients that nourish and protect your skin. " .
            "Unlike conventional products with harsh chemicals, natural skincare uses botanical extracts, essential oils, and organic compounds. " .
            "These gentle formulations are ideal for sensitive skin and provide long-term benefits.",

            "Organic beauty products prioritize sustainability and skin health. " .
            "Key ingredients include aloe vera, shea butter, coconut oil, and vitamin E. " .
            "These natural components hydrate, repair, and rejuvenate without synthetic fragrances or parabens.",

            "Clean beauty is more than a trend—it's a commitment to transparency and wellness. " .
            "Natural cosmetics avoid toxic ingredients like sulfates, phthalates, and synthetic dyes. " .
            "By choosing eco-friendly brands, you support both your skin and the environment.",
        ];

        return $contentVariations[array_rand($contentVariations)];
    }

    public function getAnalytics(string $startDate, string $endDate): array
    {
        return [
            'pageviews' => rand(1000, 10000),
            'unique_visitors' => rand(500, 5000),
            'bounce_rate' => rand(30, 70),
            'avg_session_duration' => rand(60, 300),
        ];
    }
}
