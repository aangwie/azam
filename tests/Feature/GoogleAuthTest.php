<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\GoogleController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    private function fakeGoogleUser(
        string $email,
        string $id = 'google-123',
        bool $emailVerified = true,
    ): SocialiteUser {
        $raw = [
            'sub' => $id,
            'name' => 'Google User',
            'email' => $email,
            'email_verified' => $emailVerified,
            'picture' => 'https://example.com/avatar.png',
        ];

        return (new SocialiteUser)->setRaw($raw)->map([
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

    public function test_redirect_step_remembers_the_android_handoff_in_the_session(): void
    {
        config([
            'services.google.client_id' => 'test-client-id.apps.googleusercontent.com',
            'services.google.client_secret' => 'test-secret',
        ]);

        Socialite::shouldReceive('driver->scopes->redirect')
            ->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));

        $this->get(route('auth.google', ['mobile' => 'android', 'device' => 'Pixel 8']))
            ->assertRedirectContains('accounts.google.com');

        $this->assertSame(
            ['device' => 'Pixel 8'],
            session(GoogleController::MOBILE_HANDOFF_SESSION_KEY),
        );
    }

    /**
     * Regresi: Google mengembalikan ke `redirect_uri` tanpa query string asli,
     * sehingga `?mobile=android` hilang. Niat handoff harus tetap terbaca dari
     * session agar aplikasi Android menerima kode dan tidak tertahan di browser.
     */
    public function test_handoff_still_works_when_google_drops_the_query_string(): void
    {
        config(['services.google.allowed_emails' => []]);

        Socialite::shouldReceive('driver->user')->andReturn($this->fakeGoogleUser('android@example.com'));

        $response = $this
            ->withSession([
                GoogleController::MOBILE_HANDOFF_SESSION_KEY => ['device' => 'Pixel 8'],
            ])
            ->get(route('auth.google.callback', ['state' => 'state-uji', 'code' => 'kode-google']));

        $response->assertOk();
        $response->assertViewIs('auth.bridge');
        $this->assertStringContainsString('code=', $response->viewData('deepLink'));
        $this->assertStringContainsString('intent://auth/callback', $response->viewData('intentLink'));
        $this->assertStringContainsString('package=com.billnesia.azam', $response->viewData('intentLink'));

        // Sekali pakai: tidak boleh tersisa untuk login web berikutnya.
        $this->assertNull(session(GoogleController::MOBILE_HANDOFF_SESSION_KEY));
    }

    public function test_plain_web_login_without_handoff_goes_to_the_dashboard(): void
    {
        config(['services.google.allowed_emails' => []]);

        Socialite::shouldReceive('driver->user')->andReturn($this->fakeGoogleUser('web@example.com'));

        $this->get(route('auth.google.callback', ['state' => 'state-uji', 'code' => 'kode-google']))
            ->assertRedirect(route('dashboard'));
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

    public function test_google_account_with_unverified_email_is_rejected(): void
    {
        Socialite::shouldReceive('driver->user')->andReturn(
            $this->fakeGoogleUser('belum@example.com', 'google-unverified', false)
        );

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'belum@example.com']);
    }

    public function test_account_linked_to_another_google_id_cannot_be_taken_over(): void
    {
        $user = User::factory()->create([
            'email' => 'korban@example.com',
            'google_id' => 'google-asli',
        ]);

        Socialite::shouldReceive('driver->user')->andReturn(
            $this->fakeGoogleUser('korban@example.com', 'google-penyusup')
        );

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
        $this->assertSame('google-asli', $user->refresh()->google_id);
    }
}
