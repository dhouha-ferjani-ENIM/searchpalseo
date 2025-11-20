<?php

namespace App\Services;

use App\Models\GeneratedContent;
use App\Models\Website;
use App\Services\Platform\WordPressClient;
use Illuminate\Support\Facades\Log;

class WordPressPublisher
{
    /**
     * Publish generated content to WordPress
     *
     * @param GeneratedContent $content
     * @param Website $website
     * @param array $options Additional publishing options
     * @return array WordPress post data
     * @throws \Exception
     */
    public function publish(GeneratedContent $content, Website $website, array $options = []): array
    {
        // Validate WordPress connection
        if (!$website->wp_rest_url || !$website->wp_username || !$website->wp_app_password) {
            throw new \Exception('WordPress connection not configured for this website');
        }

        $client = new WordPressClient($website);

        // Prepare post data
        $postData = $this->preparePostData($content, $options);

        Log::info('Publishing content to WordPress', [
            'content_id' => $content->id,
            'website_id' => $website->id,
            'slug' => $content->slug,
        ]);

        try {
            // Create the post
            $wpPost = $client->createPost($postData);

            Log::info('Content published successfully', [
                'content_id' => $content->id,
                'wp_post_id' => $wpPost['id'],
                'wp_post_url' => $wpPost['link'] ?? null,
            ]);

            return $wpPost;
        } catch (\Exception $e) {
            Log::error('Failed to publish content to WordPress', [
                'content_id' => $content->id,
                'website_id' => $website->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Update an existing WordPress post with generated content
     *
     * @param GeneratedContent $content
     * @param Website $website
     * @param int $wpPostId
     * @param array $options
     * @return array WordPress post data
     * @throws \Exception
     */
    public function update(GeneratedContent $content, Website $website, int $wpPostId, array $options = []): array
    {
        if (!$website->wp_rest_url || !$website->wp_username || !$website->wp_app_password) {
            throw new \Exception('WordPress connection not configured for this website');
        }

        $client = new WordPressClient($website);

        // Prepare post data
        $postData = $this->preparePostData($content, $options);

        Log::info('Updating WordPress post', [
            'content_id' => $content->id,
            'website_id' => $website->id,
            'wp_post_id' => $wpPostId,
        ]);

        try {
            $wpPost = $client->updatePost($wpPostId, $postData);

            Log::info('WordPress post updated successfully', [
                'content_id' => $content->id,
                'wp_post_id' => $wpPost['id'],
            ]);

            return $wpPost;
        } catch (\Exception $e) {
            Log::error('Failed to update WordPress post', [
                'content_id' => $content->id,
                'website_id' => $website->id,
                'wp_post_id' => $wpPostId,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Prepare post data for WordPress API
     *
     * @param GeneratedContent $content
     * @param array $options
     * @return array
     */
    protected function preparePostData(GeneratedContent $content, array $options): array
    {
        $postData = [
            'title' => $content->meta_title ?? $content->title,
            'content' => $content->content,
            'slug' => $content->slug,
            'excerpt' => $content->meta_description ?? '',
            'status' => $options['status'] ?? 'draft', // draft, publish, pending, private
        ];

        // Add meta description as excerpt if available
        if ($content->meta_description) {
            $postData['excerpt'] = $content->meta_description;
        }

        // Add categories if provided
        if (isset($options['categories']) && is_array($options['categories'])) {
            $postData['categories'] = $options['categories'];
        }

        // Add tags if provided
        if (isset($options['tags']) && is_array($options['tags'])) {
            $postData['tags'] = $options['tags'];
        }

        // Add featured image if provided
        if (isset($options['featured_media'])) {
            $postData['featured_media'] = $options['featured_media'];
        }

        // Add author if provided
        if (isset($options['author'])) {
            $postData['author'] = $options['author'];
        }

        // Add custom fields/meta data if provided
        if (isset($options['meta']) && is_array($options['meta'])) {
            $postData['meta'] = $options['meta'];
        }

        // Add publish date if provided
        if (isset($options['date'])) {
            $postData['date'] = $options['date'];
        }

        return $postData;
    }

    /**
     * Publish multiple contents to WordPress
     *
     * @param array $contents Array of GeneratedContent models
     * @param Website $website
     * @param array $options
     * @return array Results with success/failure for each content
     */
    public function publishBulk(array $contents, Website $website, array $options = []): array
    {
        $results = [
            'success' => [],
            'failed' => [],
        ];

        foreach ($contents as $content) {
            try {
                $wpPost = $this->publish($content, $website, $options);
                $results['success'][] = [
                    'content_id' => $content->id,
                    'wp_post_id' => $wpPost['id'],
                    'wp_post_url' => $wpPost['link'] ?? null,
                ];
            } catch (\Exception $e) {
                $results['failed'][] = [
                    'content_id' => $content->id,
                    'slug' => $content->slug,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }
}
