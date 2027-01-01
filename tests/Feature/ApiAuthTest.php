<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    private function fakeTokenInfo(array $overrides = []): array
    {
        return array_merge([
            'iss' => 'https://accounts.google.com',
            'aud' => 'test-client-id.apps.googleusercontent.com',
            'sub' => 'google-sub-123',
            'email' => 'pengguna@gmail.com',
            'email_verified' => 'true',
            'name' => 'Pengguna Google',
            'picture' => 'https://example.com/avatar.png',
            'exp' => (string) (time() + 3600),
        ], $overrides);
    }

    public function test_user_can_login_with_username_and_password(): void
    {
        $user = User::factory()->create([
            'username' => 'budi',
            'password' => 'rahasia123',
        ]);

        $response = $this->postJson('/api/v1/login', [
            'username' => 'budi',
            'password' => 'rahasia123',
            'device_name' => 'Pixel 8',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.username', 'budi')
            ->assertJsonPath('data.user.id', $user->id);

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create(['username' => 'budi', 'password' => 'rahasia123']);

        $this->postJson('/api/v1/login', [
            'username' => 'budi',
            'password' => 'salah',
        ])->assertStatus(422)
            ->assertJsonValidationErrors('username');
    }

    public function test_google_login_creates_a_user_when_email_is_allowed(): void
    {
        config([
            'services.google.client_id' => 'test-client-id.apps.googleusercontent.com',
            'services.google.allowed_emails' => ['pengguna@gmail.com'],
        ]);

        Http::fake([
            'www.googleapis.com/oauth2/v3/tokeninfo*' => Http::response($this->fakeTokenInfo()),
        ]);

        $this->postJson('/api/v1/auth/google', [
            'id_token' => 'valid-id-token',
            'device_name' => 'Pixel 8',
        ])->assertOk()
            ->assertJsonPath('data.user.email', 'pengguna@gmail.com')
            ->assertJsonPath('data.user.google_connected', true);

        $this->assertDatabaseHas('users', [
            'email' => 'pengguna@gmail.com',
            'google_id' => 'google-sub-123',
        ]);
    }

    public function test_google_login_allows_every_email_even_when_an_allowlist_exists(): void
    {
        config([
            'services.google.client_id' => 'test-client-id.apps.googleusercontent.com',
            'services.google.allowed_emails' => ['lain@gmail.com'],
        ]);

        Http::fake([
            'www.googleapis.com/oauth2/v3/tokeninfo*' => Http::response($this->fakeTokenInfo()),
        ]);

        $this->postJson('/api/v1/auth/google', ['id_token' => 'valid-id-token'])
            ->assertOk()
            ->assertJsonPath('data.user.email', 'pengguna@gmail.com')
            ->assertJsonPath('data.user.role', User::ROLE_USER);

        $this->assertDatabaseHas('users', [
            'email' => 'pengguna@gmail.com',
            'role' => User::ROLE_USER,
        ]);
    }

    public function test_google_login_rejects_a_token_for_another_client(): void
    {
        config([
            'services.google.client_id' => 'test-client-id.apps.googleusercontent.com',
            'services.google.allowed_emails' => ['pengguna@gmail.com'],
        ]);

        Http::fake([
            'www.googleapis.com/oauth2/v3/tokeninfo*' => Http::response(
                $this->fakeTokenInfo(['aud' => 'other-client.apps.googleusercontent.com'])
            ),
        ]);

        $this->postJson('/api/v1/auth/google', ['id_token' => 'valid-id-token'])
            ->assertStatus(422);
    }

    public function test_google_login_rejects_an_unverified_email(): void
    {
        config([
            'services.google.client_id' => 'test-client-id.apps.googleusercontent.com',
            'services.google.allowed_emails' => ['pengguna@gmail.com'],
        ]);

        Http::fake([
            'www.googleapis.com/oauth2/v3/tokeninfo*' => Http::response(
                $this->fakeTokenInfo(['email_verified' => 'false'])
            ),
        ]);

        $this->postJson('/api/v1/auth/google', ['id_token' => 'valid-id-token'])
            ->assertStatus(422);
    }

    public function test_authenticated_user_can_read_profile_and_logout(): void
    {
        $user = User::factory()->create(['username' => 'budi']);

        $login = $this->postJson('/api/v1/login', [
            'username' => 'budi',
            'password' => 'password',
        ])->assertOk();

        $token = $login->json('data.token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.username', 'budi');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/me')
            ->assertUnauthorized();
    }

    public function test_api_requires_authentication(): void
    {
        $this->getJson('/api/v1/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/transactions')->assertUnauthorized();
    }

    public function test_google_login_rejects_an_expired_token(): void
    {
        config([
            'services.google.client_id' => 'test-client-id.apps.googleusercontent.com',
        ]);

        Http::fake([
            'www.googleapis.com/oauth2/v3/tokeninfo*' => Http::response(
                $this->fakeTokenInfo(['exp' => (string) (time() - 60)])
            ),
        ]);

        $this->postJson('/api/v1/auth/google', ['id_token' => 'valid-id-token'])
            ->assertStatus(422);
    }
}
