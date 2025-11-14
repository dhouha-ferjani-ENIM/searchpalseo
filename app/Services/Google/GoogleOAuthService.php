<?php

namespace App\Services\Google;

use App\Models\Integration;
use App\Models\Website;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class GoogleOAuthService
{
    protected string $clientId;
    protected string $clientSecret;
    protected string $redirectUri;
    protected string $authUrl = 'https://accounts.google.com/o/oauth2/v2/auth';
    protected string $tokenUrl = 'https://oauth2.googleapis.com/token';
    protected string $revokeUrl = 'https://oauth2.googleapis.com/revoke';

    // Google Search Console readonly scope
    protected string $scope = 'https://www.googleapis.com/auth/webmasters.readonly';

    public function __construct()
    {
        $this->clientId = config('services.google.client_id');
        $this->clientSecret = config('services.google.client_secret');
        $this->redirectUri = config('services.google.redirect_uri');
    }

    /**
     * Generate OAuth authorization URL
     */
    public function getAuthorizationUrl(Website $website): string
    {
        // Generate state token for CSRF protection
        $state = Str::random(40);
        Session::put('google_oauth_state', $state);
        Session::put('google_oauth_website_id', $website->id);

        $params = [
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'response_type' => 'code',
            'scope' => $this->scope,
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
        ];

        return $this->authUrl . '?' . http_build_query($params);
    }

    /**
     * Handle OAuth callback and exchange code for tokens
     */
    public function handleCallback(string $code, string $state): array
    {
        // Validate state parameter (CSRF protection)
        $expectedState = Session::get('google_oauth_state');

        if ($state !== $expectedState) {
            throw new \Exception('Invalid state parameter - possible CSRF attack');
        }

        // Clear state from session
        Session::forget('google_oauth_state');

        try {
            $response = Http::asForm()->post($this->tokenUrl, [
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'code' => $code,
                'grant_type' => 'authorization_code',
                'redirect_uri' => $this->redirectUri,
            ]);

            if ($response->failed()) {
                $error = $response->json('error', 'Unknown error');
                $errorDescription = $response->json('error_description', '');
                throw new \Exception("OAuth error: {$error} - {$errorDescription}");
            }

            $data = $response->json();

            // Calculate expiration timestamp
            $expiresIn = $data['expires_in'] ?? 3600;
            $expiresAt = now()->addSeconds($expiresIn);

            return [
                'access_token' => $data['access_token'],
                'refresh_token' => $data['refresh_token'] ?? null,
                'expires_at' => $expiresAt->toIso8601String(),
                'token_type' => $data['token_type'] ?? 'Bearer',
            ];

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            throw new \Exception('Network error during token exchange: ' . $e->getMessage());
        }
    }

    /**
     * Store credentials in Integration model
     */
    public function storeCredentials(Website $website, array $tokens, string $siteUrl): Integration
    {
        return Integration::updateOrCreate(
            [
                'website_id' => $website->id,
                'service' => 'gsc',
            ],
            [
                'credentials' => [
                    'access_token' => $tokens['access_token'],
                    'refresh_token' => $tokens['refresh_token'],
                    'expires_at' => $tokens['expires_at'],
                ],
                'site_url' => $siteUrl,
                'status' => 'pending', // Will be set to 'active' after first successful sync
            ]
        );
    }

    /**
     * Refresh expired access token using refresh token
     */
    public function refreshAccessToken(Integration $integration): bool
    {
        $refreshToken = $integration->credentials['refresh_token'] ?? null;

        if (!$refreshToken) {
            throw new \Exception('No refresh token available');
        }

        try {
            $response = Http::asForm()->post($this->tokenUrl, [
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'refresh_token' => $refreshToken,
                'grant_type' => 'refresh_token',
            ]);

            if ($response->failed()) {
                $error = $response->json('error', 'Unknown error');
                throw new \Exception("Token refresh failed: {$error}");
            }

            $data = $response->json();

            // Update credentials with new access token
            $credentials = $integration->credentials;
            $credentials['access_token'] = $data['access_token'];
            $credentials['expires_at'] = now()->addSeconds($data['expires_in'] ?? 3600)->toIso8601String();

            $integration->update(['credentials' => $credentials]);

            return true;

        } catch (\Exception $e) {
            $integration->markAsError();
            throw $e;
        }
    }

    /**
     * Revoke access token
     */
    public function revokeToken(string $token): bool
    {
        // Google revoke endpoint expects token as query parameter
        $response = Http::post($this->revokeUrl . '?token=' . $token);

        return $response->successful();
    }

    /**
     * Get access token, refreshing if needed
     */
    public function getValidAccessToken(Integration $integration): string
    {
        // Check if token is expired
        if ($integration->isTokenExpired()) {
            $this->refreshAccessToken($integration);
            $integration->refresh();
        }

        return $integration->credentials['access_token'];
    }
}
