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
