<?php

namespace Tests\Feature;

use App\Models\Integration;
use App\Models\Website;
use App\Services\Google\GoogleOAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

class GoogleOAuthServiceTest extends TestCase
{
    use RefreshDatabase;

    protected GoogleOAuthService $service;
    protected Website $website;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new GoogleOAuthService();
        $this->website = Website::factory()->make(['id' => 1]);
    }

    /** @test */
    public function it_generates_valid_authorization_url()
    {
        $url = $this->service->getAuthorizationUrl($this->website);

        $this->assertStringContainsString('https://accounts.google.com/o/oauth2/v2/auth', $url);
        $this->assertStringContainsString('client_id=', $url);
        $this->assertStringContainsString('redirect_uri=', $url);
        $this->assertStringContainsString('response_type=code', $url);
        $this->assertStringContainsString('access_type=offline', $url);
        $this->assertStringContainsString('prompt=consent', $url);
    }

    /** @test */
    public function it_includes_correct_oauth_scope_for_search_console()
    {
        $url = $this->service->getAuthorizationUrl($this->website);

        // Should use readonly scope
        $this->assertStringContainsString(
            urlencode('https://www.googleapis.com/auth/webmasters.readonly'),
            $url
        );
    }

    /** @test */
    public function it_includes_state_parameter_for_csrf_protection()
    {
        $url = $this->service->getAuthorizationUrl($this->website);

        $this->assertStringContainsString('state=', $url);

        // State should be stored in session
        $this->assertNotNull(Session::get('google_oauth_state'));
    }

    /** @test */
    public function it_validates_state_parameter_during_callback()
    {
        // Set expected state in session
        Session::put('google_oauth_state', 'test-state-token');

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response([
                'access_token' => 'test-access-token',
                'refresh_token' => 'test-refresh-token',
                'expires_in' => 3600,
            ], 200),
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Invalid state parameter');

        // Call with different state (CSRF attack simulation)
        $this->service->handleCallback('test-auth-code', 'wrong-state-token');
    }

    /** @test */
    public function it_handles_callback_with_valid_code_and_exchanges_for_tokens()
    {
        Session::put('google_oauth_state', 'test-state-token');

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response([
                'access_token' => 'test-access-token',
                'refresh_token' => 'test-refresh-token',
                'expires_in' => 3600,
                'token_type' => 'Bearer',
            ], 200),
        ]);

        $tokens = $this->service->handleCallback('test-auth-code', 'test-state-token');

        $this->assertArrayHasKey('access_token', $tokens);
        $this->assertArrayHasKey('refresh_token', $tokens);
        $this->assertArrayHasKey('expires_at', $tokens);
        $this->assertEquals('test-access-token', $tokens['access_token']);
        $this->assertEquals('test-refresh-token', $tokens['refresh_token']);
    }

    /** @test */
    public function it_calculates_expiration_timestamp_from_expires_in()
    {
        Session::put('google_oauth_state', 'test-state-token');

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response([
                'access_token' => 'test-access-token',
                'refresh_token' => 'test-refresh-token',
                'expires_in' => 3600, // 1 hour
            ], 200),
        ]);

        $tokens = $this->service->handleCallback('test-auth-code', 'test-state-token');

        $this->assertArrayHasKey('expires_at', $tokens);

        // Should be approximately 1 hour from now
        $expiresAt = \Carbon\Carbon::parse($tokens['expires_at']);
        $expectedExpiry = now()->addSeconds(3600);

        // Use clone to avoid modifying the original date
        $this->assertTrue($expiresAt->between(
            $expectedExpiry->copy()->subMinute(),
            $expectedExpiry->copy()->addMinute()
        ));
    }

    /** @test */
    public function it_stores_encrypted_credentials_in_integration_model()
    {
        // This test verifies the method signature and data structure
        // Full database integration will be tested in E2E tests
        $this->markTestSkipped('This test requires tenant database - will be tested in E2E');

        // NOTE: When testing in E2E, verify:
        // 1. Integration record created with service='gsc'
        // 2. Credentials are encrypted
        // 3. Status is 'pending'
        // 4. site_url is stored correctly
    }

    /** @test */
    public function it_refreshes_expired_access_token_using_refresh_token()
    {
        // Mock integration model
        $integration = \Mockery::mock(Integration::class)->makePartial();
        $integration->credentials = [
            'access_token' => 'old-access-token',
            'refresh_token' => 'test-refresh-token',
            'expires_at' => now()->subHour()->toIso8601String(), // Expired
        ];

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response([
                'access_token' => 'new-access-token',
                'expires_in' => 3600,
            ], 200),
        ]);

        $integration->shouldReceive('update')
            ->once()
            ->with(\Mockery::on(function ($arg) {
                return $arg['credentials']['access_token'] === 'new-access-token' &&
                       $arg['credentials']['refresh_token'] === 'test-refresh-token';
            }))
            ->andReturn(true);

        $integration->shouldNotReceive('markAsError');

        $result = $this->service->refreshAccessToken($integration);

        $this->assertTrue($result);
    }

    /** @test */
    public function it_handles_oauth_errors_gracefully()
    {
        Session::put('google_oauth_state', 'test-state-token');

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response([
                'error' => 'invalid_grant',
                'error_description' => 'Token has been expired or revoked',
            ], 400),
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('OAuth error');

        $this->service->handleCallback('invalid-code', 'test-state-token');
    }

    /** @test */
    public function it_handles_network_failures_during_token_exchange()
    {
        Session::put('google_oauth_state', 'test-state-token');

        Http::fake(function () {
            throw new \Illuminate\Http\Client\ConnectionException('Connection timeout');
        });

        $this->expectException(\Exception::class);

        $this->service->handleCallback('test-auth-code', 'test-state-token');
    }

    /** @test */
    public function it_can_revoke_access_token()
    {
        Http::fake([
            'oauth2.googleapis.com/revoke*' => Http::response('', 200),
        ]);

        $result = $this->service->revokeToken('test-access-token');

        $this->assertTrue($result);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'oauth2.googleapis.com/revoke') &&
                   str_contains($request->url(), 'token=test-access-token');
        });
    }
}
