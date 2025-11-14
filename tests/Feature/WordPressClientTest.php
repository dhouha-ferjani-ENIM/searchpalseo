<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Services\Platform\WordPressClient;
use App\Models\Website;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Testing\RefreshDatabase;

class WordPressClientTest extends TestCase
{
    use RefreshDatabase;

    private WordPressClient $client;
    private Website $website;

    protected function setUp(): void
    {
        parent::setUp();

        // Create Website instance without persisting to database
        // (since websites table is tenant-specific)
        $this->website = Website::factory()->make([
            'id' => 1,
            'url' => 'https://example.com',
            'platform' => 'WordPress',
            'platform_credentials' => [
                'username' => 'testuser',
                'app_password' => 'test1234password',
            ],
        ]);

        $this->client = new WordPressClient($this->website);
    }

    /** @test */
    public function it_can_authenticate_with_application_passwords()
    {
        Http::fake([
            'example.com/wp-json/wp/v2/posts*' => Http::response([
                ['id' => 1, 'title' => ['rendered' => 'Test Post']],
            ], 200),
        ]);

        $result = $this->client->fetchPosts();

        $this->assertNotEmpty($result);
        Http::assertSent(function ($request) {
            return $request->hasHeader('Authorization') &&
                   str_contains($request->header('Authorization')[0], 'Basic');
        });
    }

    /** @test */
    public function it_fetches_posts_from_wordpress_rest_api()
    {
        Http::fake([
            'example.com/wp-json/wp/v2/posts*' => Http::response([
                [
                    'id' => 1,
                    'title' => ['rendered' => 'Test Post'],
                    'content' => ['rendered' => '<p>Test content</p>'],
                    'excerpt' => ['rendered' => 'Test excerpt'],
                    'link' => 'https://example.com/test-post',
                    'date' => '2025-11-14T10:00:00',
                    'modified' => '2025-11-14T11:00:00',
                    'status' => 'publish',
                ],
            ], 200),
        ]);

        $posts = $this->client->fetchPosts();

        $this->assertCount(1, $posts);
        $this->assertEquals('Test Post', $posts[0]['title']['rendered']);
        $this->assertEquals('https://example.com/test-post', $posts[0]['link']);
    }

    /** @test */
    public function it_supports_pagination_parameters()
    {
        Http::fake([
            'example.com/wp-json/wp/v2/posts*' => Http::response([
                ['id' => 1, 'title' => ['rendered' => 'Post 1']],
                ['id' => 2, 'title' => ['rendered' => 'Post 2']],
            ], 200),
        ]);

        $this->client->fetchPosts(page: 2, perPage: 20);

        Http::assertSent(function ($request) {
            $url = $request->url();
            return str_contains($url, 'page=2') &&
                   str_contains($url, 'per_page=20');
        });
    }

    /** @test */
    public function it_handles_authentication_errors()
    {
        Http::fake([
            'example.com/wp-json/wp/v2/posts*' => Http::response([
                'code' => 'rest_forbidden',
                'message' => 'Sorry, you are not allowed to do that.',
            ], 401),
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Authentication failed');

        $this->client->fetchPosts();
    }

    /** @test */
    public function it_handles_network_errors_gracefully()
    {
        Http::fake([
            'example.com/wp-json/wp/v2/posts*' => Http::response('', 500),
        ]);

        $this->expectException(\Exception::class);

        $this->client->fetchPosts();
    }

    /** @test */
    public function it_transforms_wordpress_posts_to_page_data()
    {
        Http::fake([
            'example.com/wp-json/wp/v2/posts*' => Http::response([
                [
                    'id' => 1,
                    'title' => ['rendered' => 'SEO Best Practices'],
                    'content' => ['rendered' => '<h1>SEO Guide</h1><p>Content here...</p>'],
                    'excerpt' => ['rendered' => 'Learn SEO'],
                    'link' => 'https://example.com/seo-guide',
                    'date' => '2025-11-14T10:00:00',
                    'modified' => '2025-11-14T11:00:00',
                    'status' => 'publish',
                ],
            ], 200),
        ]);

        $pages = $this->client->fetchAsPages();

        $this->assertCount(1, $pages);
        $this->assertArrayHasKey('url', $pages[0]);
        $this->assertArrayHasKey('title', $pages[0]);
        $this->assertArrayHasKey('content', $pages[0]);
        $this->assertEquals('https://example.com/seo-guide', $pages[0]['url']);
    }

    /** @test */
    public function it_extracts_h1_from_post_content()
    {
        Http::fake([
            'example.com/wp-json/wp/v2/posts*' => Http::response([
                [
                    'id' => 1,
                    'title' => ['rendered' => 'Test Post'],
                    'content' => ['rendered' => '<h1>Main Heading</h1><p>Content</p>'],
                    'link' => 'https://example.com/test',
                    'date' => '2025-11-14T10:00:00',
                    'modified' => '2025-11-14T11:00:00',
                    'status' => 'publish',
                ],
            ], 200),
        ]);

        $pages = $this->client->fetchAsPages();

        $this->assertEquals('Main Heading', $pages[0]['h1']);
    }

    /** @test */
    public function it_counts_words_in_content()
    {
        Http::fake([
            'example.com/wp-json/wp/v2/posts*' => Http::response([
                [
                    'id' => 1,
                    'title' => ['rendered' => 'Test Post'],
                    'content' => ['rendered' => '<p>This is a test post with exactly ten words here.</p>'],
                    'link' => 'https://example.com/test',
                    'date' => '2025-11-14T10:00:00',
                    'modified' => '2025-11-14T11:00:00',
                    'status' => 'publish',
                ],
            ], 200),
        ]);

        $pages = $this->client->fetchAsPages();

        $this->assertEquals(10, $pages[0]['word_count']);
    }

    /** @test */
    public function it_fetches_pages_endpoint_separately()
    {
        Http::fake([
            'example.com/wp-json/wp/v2/pages*' => Http::response([
                [
                    'id' => 5,
                    'title' => ['rendered' => 'About Page'],
                    'content' => ['rendered' => '<p>About us content</p>'],
                    'link' => 'https://example.com/about',
                    'date' => '2025-11-14T10:00:00',
                    'modified' => '2025-11-14T11:00:00',
                    'status' => 'publish',
                ],
            ], 200),
        ]);

        $pages = $this->client->fetchPages();

        $this->assertCount(1, $pages);
        $this->assertEquals('About Page', $pages[0]['title']['rendered']);
    }

    /** @test */
    public function it_can_fetch_all_content_types_together()
    {
        Http::fake([
            'example.com/wp-json/wp/v2/posts*' => Http::response([
                ['id' => 1, 'title' => ['rendered' => 'Post 1'], 'link' => 'https://example.com/post-1', 'content' => ['rendered' => 'Content'], 'date' => '2025-11-14T10:00:00', 'modified' => '2025-11-14T11:00:00', 'status' => 'publish'],
            ], 200),
            'example.com/wp-json/wp/v2/pages*' => Http::response([
                ['id' => 2, 'title' => ['rendered' => 'Page 1'], 'link' => 'https://example.com/page-1', 'content' => ['rendered' => 'Content'], 'date' => '2025-11-14T10:00:00', 'modified' => '2025-11-14T11:00:00', 'status' => 'publish'],
            ], 200),
        ]);

        $allContent = $this->client->fetchAllContent();

        $this->assertCount(2, $allContent);
    }
}
