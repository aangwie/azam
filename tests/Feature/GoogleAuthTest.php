<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    private function fakeGoogleUser(string $email, string $id = 'google-123'): SocialiteUser
    {
        return (new SocialiteUser)->map([
            'id' => $id,
            'name' => 'Google User',
            'email' => $email,
            'avatar' => 'https://example.com/avatar.png',
        ]);
    }

    public function test_all_google_accounts_are_allowed_and_created_as_user(): void
    {
        config(['services.google.allowed_emails' => []]);

        Socialite::shouldReceive('driver->user')->andReturn($this->fakeGoogleUser('baru@example.com'));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'baru@example.com',
            'google_id' => 'google-123',
            'role' => User::ROLE_USER,
        ]);
    }

    public function test_google_accounts_outside_the_allowlist_are_still_allowed(): void
    {
        config(['services.google.allowed_emails' => ['lain@example.com']]);

        Socialite::shouldReceive('driver->user')->andReturn($this->fakeGoogleUser('bebas@example.com'));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'bebas@example.com',
            'role' => User::ROLE_USER,
        ]);
    }

    public function test_android_login_receives_a_handoff_code_instead_of_a_session(): void
    {
        config(['services.google.allowed_emails' => []]);

        Socialite::shouldReceive('driver->user')->andReturn($this->fakeGoogleUser('android@example.com'));

        $response = $this->get(route('auth.google.callback', [
            'mobile' => 'android',
            'device' => 'Pixel 8',
        ]));

        $response->assertOk();
        $response->assertViewIs('auth.bridge');

        $deepLink = $response->viewData('deepLink');

        $this->assertStringStartsWith('azam://auth/callback?', $deepLink);
        $this->assertStringContainsString('code=', $deepLink);
    }

    public function test_already_signed_in_browser_skips_google_for_android(): void
    {
        $user = User::factory()->create([
            'email' => 'sudah@example.com',
            'role' => User::ROLE_USER,
        ]);

        $this->actingAs($user);

        $response = $this->get(route('auth.google', ['mobile' => 'android']));

        $response->assertOk();
        $response->assertViewIs('auth.bridge');
        $this->assertStringContainsString('code=', $response->viewData('deepLink'));
    }

    public function test_google_accounts_in_the_allowlist_can_login_and_are_created(): void
    {
        config(['services.google.allowed_emails' => ['diizinkan@example.com']]);

        Socialite::shouldReceive('driver->user')->andReturn($this->fakeGoogleUser('diizinkan@example.com'));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'diizinkan@example.com',
            'google_id' => 'google-123',
        ]);
    }

    public function test_existing_accounts_are_linked_by_email_without_an_allowlist(): void
    {
        config(['services.google.allowed_emails' => []]);

        $user = User::factory()->create([
            'username' => null,
            'email' => 'terdaftar@example.com',
        ]);

        Socialite::shouldReceive('driver->user')->andReturn($this->fakeGoogleUser('terdaftar@example.com'));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user->refresh());
        $this->assertSame('google-123', $user->google_id);
    }
}
