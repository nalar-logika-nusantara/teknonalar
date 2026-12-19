<?php

namespace Tests\Feature;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Tests\TestCase;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;

final class GoogleLoginTest extends TestCase
{
    private function beginLogin(array $googleResponses): string
    {
        config([
            'services.google.client_id' => 'test-client',
            'services.google.client_secret' => 'test-secret',
            'services.google.redirect' => 'http://localhost/auth-google-callback',
        ]);
        $client = new Client(['handler' => HandlerStack::create(new MockHandler($googleResponses))]);
        Socialite::extend('google', fn () => Socialite::buildProvider(GoogleProvider::class, config('services.google'))
            ->setHttpClient($client));

        $response = $this->getJson('/api/auth/google')->assertOk();
        parse_str(parse_url($response->json('url'), PHP_URL_QUERY), $query);
        self::assertNotEmpty($query['state']);

        $cookieName = config('session.cookie');
        $this->withCookie($cookieName, $response->getCookie($cookieName)->getValue());
        Socialite::forgetDrivers();

        return $query['state'];
    }

    public function test_verified_google_callback_creates_an_account_and_returns_a_token(): void
    {
        config(['jwt.secret' => Str::random(64)]);
        $this->artisan('migrate')->assertSuccessful();

        $state = $this->beginLogin([
            new Response(200, [], '{"access_token":"google-token","scope":"openid email"}'),
            new Response(200, [], '{"sub":"google-user","email":"reader@example.com","email_verified":true,"name":"Pembaca"}'),
        ]);

        $response = $this->postJson('/api/auth/google/callback', ['code' => 'test-code', 'state' => $state]);
        $response->assertOk()->assertJsonPath('user.email', 'reader@example.com');
        self::assertNotEmpty($response->json('access_token'));
        $this->assertDatabaseHas('users', ['email' => 'reader@example.com', 'google_id' => 'google-user', 'email_verified' => true]);
    }

    public function test_google_rejecting_the_code_returns_a_gateway_error(): void
    {
        $state = $this->beginLogin([new Response(400, [], '{"error":"invalid_grant"}')]);
        $this->postJson('/api/auth/google/callback', ['code' => 'invalid', 'state' => $state])
            ->assertStatus(502);
    }

    public function test_google_connection_failure_is_reported_and_the_same_callback_cannot_be_reused(): void
    {
        $state = $this->beginLogin([
            new ConnectException('Connection failed', new Request('POST', 'https://www.googleapis.com/oauth2/v4/token')),
        ]);
        $payload = ['code' => 'test-code', 'state' => $state];

        $this->postJson('/api/auth/google/callback', $payload)->assertStatus(503);
        Socialite::forgetDrivers();
        $this->postJson('/api/auth/google/callback', $payload)->assertStatus(419);
    }
}
