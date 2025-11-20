<?php

namespace App\Services\Platform;

use App\Models\Website;
use Illuminate\Support\Facades\Http;

class WordPressClient
{
    protected Website $website;
    protected string $baseUrl;

    public function __construct(Website $website)
    {
        $this->website = $website;
        $this->baseUrl = rtrim($website->wp_rest_url ?? '', '/');
    }

    /**
     * Get all posts from WordPress
     */
    public function getAllPosts(): array
    {
        return $this->fetchAllPages('/posts');
    }

    /**
     * Get all pages from WordPress
     */
    public function getAllPages(): array
    {
        return $this->fetchAllPages('/pages');
    }

    /**
     * Create a new post in WordPress
     *
     * @param array $data Post data
     * @return array WordPress post response
     * @throws \Exception
     */
    public function createPost(array $data): array
    {
        $response = Http::withBasicAuth(
            $this->website->wp_username,
            $this->website->wp_app_password
        )
            ->post($this->baseUrl . '/posts', $data);

        if (!$response->successful()) {
            $error = $response->json('message') ?? 'Failed to create WordPress post';
            throw new \Exception("WordPress API Error: {$error}");
        }

        return $response->json();
    }

    /**
     * Update an existing post in WordPress
     *
     * @param int $postId WordPress post ID
     * @param array $data Post data to update
     * @return array WordPress post response
     * @throws \Exception
     */
    public function updatePost(int $postId, array $data): array
    {
        $response = Http::withBasicAuth(
            $this->website->wp_username,
            $this->website->wp_app_password
        )
            ->post($this->baseUrl . "/posts/{$postId}", $data);

        if (!$response->successful()) {
            $error = $response->json('message') ?? 'Failed to update WordPress post';
            throw new \Exception("WordPress API Error: {$error}");
        }

        return $response->json();
    }

    /**
     * Delete a post in WordPress
     *
     * @param int $postId WordPress post ID
     * @param bool $force Force delete (true) or move to trash (false)
     * @return array WordPress response
     * @throws \Exception
     */
    public function deletePost(int $postId, bool $force = false): array
    {
        $response = Http::withBasicAuth(
            $this->website->wp_username,
            $this->website->wp_app_password
        )
            ->delete($this->baseUrl . "/posts/{$postId}", [
                'force' => $force,
            ]);

        if (!$response->successful()) {
            $error = $response->json('message') ?? 'Failed to delete WordPress post';
            throw new \Exception("WordPress API Error: {$error}");
        }

        return $response->json();
    }

    /**
     * Get a single post by ID
     *
     * @param int $postId WordPress post ID
     * @return array|null WordPress post data
     */
    public function getPost(int $postId): ?array
    {
        $response = Http::withBasicAuth(
            $this->website->wp_username,
            $this->website->wp_app_password
        )
            ->get($this->baseUrl . "/posts/{$postId}");

        if (!$response->successful()) {
            return null;
        }

        return $response->json();
    }

    /**
     * Fetch all items from a paginated endpoint
     */
    protected function fetchAllPages(string $endpoint): array
    {
        $allItems = [];
        $page = 1;
        $perPage = 100;

        do {
            $response = Http::withBasicAuth(
                $this->website->wp_username,
                $this->website->wp_app_password
            )
                ->get($this->baseUrl . $endpoint, [
                    'page' => $page,
                    'per_page' => $perPage,
                    '_fields' => 'id,title,link,content,excerpt,featured_media,date',
                ]);

            if (!$response->successful()) {
                break;
            }

            $items = $response->json();

            if (empty($items)) {
                break;
            }

            $allItems = array_merge($allItems, $items);
            $page++;

            // Check if there are more pages
            $totalPages = $response->header('X-WP-TotalPages');
            if ($page > $totalPages) {
                break;
            }
        } while (true);

        return $allItems;
    }
}
