<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Website>
 */
class WebsiteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $domain = fake()->domainName();

        return [
            'name' => fake()->company(),
            'slug' => fake()->slug(),
            'url' => 'https://' . $domain,
            'type' => 'WordPress',
            'sitemap_url' => 'https://' . $domain . '/sitemap.xml',
            'robots_txt_url' => 'https://' . $domain . '/robots.txt',
            'default_language' => 'en',
            'target_languages' => ['en'],
            'crawl_enabled' => true,
            'max_pages_to_crawl' => 1000,
            'crawl_frequency' => 'daily',
            'seo_health_score' => fake()->numberBetween(1, 100),
            'total_pages' => 0,
            'total_issues' => 0,
            'status' => 'active',
            'connection_verified' => false,
            'audit_status' => 'pending',
            'total_pages_audited' => 0,
        ];
    }

    /**
     * Indicate that the website uses WordPress with credentials
     */
    public function wordpress(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'WordPress',
            'wp_rest_url' => $attributes['url'] . '/wp-json/wp/v2',
            'wp_username' => fake()->userName(),
            'wp_app_password' => fake()->password(24),
        ]);
    }

    /**
     * Indicate that the website uses platform_credentials format
     */
    public function withPlatformCredentials(): static
    {
        return $this->state(fn (array $attributes) => [
            'platform_credentials' => [
                'username' => fake()->userName(),
                'app_password' => fake()->password(24),
            ],
        ]);
    }
}
