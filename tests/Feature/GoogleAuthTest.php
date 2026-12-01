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

    public function test_new_google_accounts_are_rejected_when_allowlist_is_empty(): void
    {
        config(['services.google.allowed_emails' => []]);

        Socialite::shouldReceive('driver->user')->andReturn($this->fakeGoogleUser('baru@example.com'));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'baru@example.com']);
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
