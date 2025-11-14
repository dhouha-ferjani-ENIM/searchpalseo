<?php

namespace Database\Seeders;

use App\Models\Website;
use Illuminate\Database\Seeder;
use Stancl\Tenancy\Database\Models\Tenant;

class MockWebsiteSeeder extends Seeder
{
    public function run(): void
    {
        // Get first tenant
        $tenant = Tenant::first();

        if (!$tenant) {
            $this->command->error('No tenant found. Create a tenant first.');
            return;
        }

        // Initialize tenancy
        tenancy()->initialize($tenant);

        // Create mock websites with rich RAG context
        $websites = [
            // 1. Digital Marketing Blog (WordPress)
            [
                'name' => 'Digital Marketing Blog',
                'slug' => 'digital-marketing-blog',
                'url' => 'https://digitalmarketingblog.example.com',
                'type' => 'content',
                'sitemap_url' => 'https://digitalmarketingblog.example.com/sitemap.xml',
                'robots_txt_url' => 'https://digitalmarketingblog.example.com/robots.txt',

                // WordPress credentials
                'wp_rest_url' => 'https://digitalmarketingblog.example.com/wp-json',
                'wp_username' => 'admin',
                'wp_app_password' => 'mock_app_password_dmb123',

                // Language settings
                'default_language' => 'en',
                'target_languages' => ['en', 'es', 'fr'],

                // Crawl settings
                'crawl_frequency' => 'daily',
                'crawl_enabled' => true,
                'max_pages_to_crawl' => 500,

                // Metrics
                'seo_health_score' => 78,
                'total_pages' => 200,
                'total_issues' => 15,

                // Status
                'status' => 'active',

                // RAG Context
                'business_context' => 'Digital Marketing Blog is a leading resource for digital marketing professionals, covering SEO, content marketing, social media strategies, and marketing automation. We provide actionable insights and industry trends.',
                'brand_voice' => 'Expert yet accessible. We use data-driven insights while maintaining practical, actionable advice. Professional tone with occasional humor to keep content engaging.',
                'target_audience' => 'Marketing professionals, business owners, and entrepreneurs aged 25-50 looking to improve their digital marketing skills. They are results-oriented and seek proven strategies.',
                'seo_goals' => 'Rank for high-volume digital marketing keywords and long-tail how-to queries. Target 100K organic visitors/month. Focus on featured snippets and establishing thought leadership.',

                // Connection status
                'connection_verified' => true,
                'last_connection_check' => now(),

                // Audit status
                'audit_status' => 'pending',
                'total_pages_audited' => 0,
            ],

            // 2. E-commerce Fashion Store (Shopify)
            [
                'name' => 'E-commerce Fashion Store',
                'slug' => 'ecommerce-fashion-store',
                'url' => 'https://fashionstore.example.com',
                'type' => 'ecommerce',
                'sitemap_url' => 'https://fashionstore.example.com/sitemap.xml',
                'robots_txt_url' => 'https://fashionstore.example.com/robots.txt',

                // Shopify credentials
                'shopify_store_url' => 'fashionstore.myshopify.com',
                'shopify_access_token' => 'shpat_mock_fashion789xyz',

                // Language settings
                'default_language' => 'en',
                'target_languages' => ['en', 'es', 'it'],

                // Crawl settings
                'crawl_frequency' => 'daily',
                'crawl_enabled' => true,
                'max_pages_to_crawl' => 1200,

                // Metrics
                'seo_health_score' => 72,
                'total_pages' => 650,
                'total_issues' => 28,

                // Status
                'status' => 'active',

                // RAG Context
                'business_context' => 'E-commerce Fashion Store offers trendy, affordable fashion for young professionals. We curate seasonal collections, focus on sustainable materials, and provide style guides to help customers build versatile wardrobes.',
                'brand_voice' => 'Trendy, confident, and inspiring. We celebrate individual style while providing guidance. Tone is upbeat, fashion-forward, and inclusive.',
                'target_audience' => 'Fashion-conscious millennials and Gen Z aged 20-35, predominantly female but expanding to all genders. They follow trends, shop online frequently, and value both style and sustainability.',
                'seo_goals' => 'Dominate product category pages for seasonal fashion trends. Rank for "affordable [style] fashion" and outfit inspiration queries. Target 150K monthly organic sessions with 4% conversion rate.',

                // Connection status
                'connection_verified' => true,
                'last_connection_check' => now(),

                // Audit status
                'audit_status' => 'pending',
                'total_pages_audited' => 0,
            ],

            // 3. Tech Review Site (WordPress)
            [
                'name' => 'Tech Review Site',
                'slug' => 'tech-review-site',
                'url' => 'https://techreviewsite.example.com',
                'type' => 'content',
                'sitemap_url' => 'https://techreviewsite.example.com/sitemap.xml',
                'robots_txt_url' => 'https://techreviewsite.example.com/robots.txt',

                // WordPress credentials
                'wp_rest_url' => 'https://techreviewsite.example.com/wp-json',
                'wp_username' => 'admin',
                'wp_app_password' => 'mock_app_password_trs456',

                // Language settings
                'default_language' => 'en',
                'target_languages' => ['en'],

                // Crawl settings
                'crawl_frequency' => 'weekly',
                'crawl_enabled' => true,
                'max_pages_to_crawl' => 800,

                // Metrics
                'seo_health_score' => 85,
                'total_pages' => 350,
                'total_issues' => 9,

                // Status
                'status' => 'active',

                // RAG Context
                'business_context' => 'Tech Review Site provides in-depth, unbiased reviews of consumer electronics, software, and emerging technologies. We conduct thorough testing and provide detailed comparisons to help readers make informed purchase decisions.',
                'brand_voice' => 'Authoritative, thorough, and objective. We maintain journalistic integrity while making complex tech accessible. Clear, analytical tone with focus on real-world testing.',
                'target_audience' => 'Tech enthusiasts, early adopters, and informed consumers aged 25-45 researching technology purchases. They value detailed analysis, testing methodology, and honest opinions.',
                'seo_goals' => 'Rank for product review keywords and "best [product category] 2025" queries. Build authority in tech reviews. Target 250K monthly organic visitors. Focus on review schema markup and featured snippets.',

                // Connection status
                'connection_verified' => true,
                'last_connection_check' => now(),

                // Audit status
                'audit_status' => 'pending',
                'total_pages_audited' => 0,
            ],
        ];

        foreach ($websites as $websiteData) {
            Website::create($websiteData);
            $this->command->info("Created: {$websiteData['name']}");
        }

        tenancy()->end();

        $this->command->info('Mock websites seeded successfully!');
    }
}
