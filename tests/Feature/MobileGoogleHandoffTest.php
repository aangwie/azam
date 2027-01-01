<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\GoogleController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class MobileGoogleHandoffTest extends TestCase
{
    use RefreshDatabase;

    private const VERIFIER = 'abc123_verifier-yang-cukup-panjang-untuk-pkce-1234567890';

    private function challenge(string $verifier = self::VERIFIER): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    }

    public function test_a_valid_code_is_exchanged_for_an_api_token(): void
    {
        $user = User::factory()->create(['email' => 'android@example.com']);

        Cache::put(
            GoogleController::cacheKey('kode-uji'),
            [
                'user_id' => $user->id,
                'device_name' => 'Pixel 8',
                'code_challenge' => $this->challenge(),
            ],
            now()->addMinutes(5),
        );

        $response = $this->postJson('/api/v1/auth/google/exchange', [
            'code' => 'kode-uji',
            'code_verifier' => self::VERIFIER,
            'device_name' => 'Pixel 8',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'android@example.com');

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_a_code_can_only_be_used_once(): void
    {
        $user = User::factory()->create();

        Cache::put(
            GoogleController::cacheKey('sekali-pakai'),
            [
                'user_id' => $user->id,
                'device_name' => 'android',
                'code_challenge' => $this->challenge(),
            ],
            now()->addMinutes(5),
        );

        $this->postJson('/api/v1/auth/google/exchange', [
            'code' => 'sekali-pakai',
            'code_verifier' => self::VERIFIER,
        ])->assertOk();

        $this->postJson('/api/v1/auth/google/exchange', [
            'code' => 'sekali-pakai',
            'code_verifier' => self::VERIFIER,
        ])->assertStatus(422);
    }

    public function test_an_unknown_code_is_rejected(): void
    {
        $this->postJson('/api/v1/auth/google/exchange', [
            'code' => 'tidak-ada',
            'code_verifier' => self::VERIFIER,
        ])->assertStatus(422)
            ->assertJsonStructure(['message']);
    }

    public function test_the_code_is_required(): void
    {
        $this->postJson('/api/v1/auth/google/exchange', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code', 'code_verifier']);
    }

    public function test_a_wrong_pkce_verifier_is_rejected(): void
    {
        $user = User::factory()->create();

        Cache::put(
            GoogleController::cacheKey('pkce-salah'),
            [
                'user_id' => $user->id,
                'device_name' => 'android',
                'code_challenge' => $this->challenge(),
            ],
            now()->addMinutes(5),
        );

        $this->postJson('/api/v1/auth/google/exchange', [
            'code' => 'pkce-salah',
            'code_verifier' => 'verifier-lain-yang-cukup-panjang-untuk-pkce-1234567890',
        ])->assertStatus(422);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_a_handoff_without_pkce_challenge_cannot_be_exchanged(): void
    {
        $user = User::factory()->create();

        Cache::put(
            GoogleController::cacheKey('tanpa-pkce'),
            [
                'user_id' => $user->id,
                'device_name' => 'android',
                'code_challenge' => null,
            ],
            now()->addMinutes(5),
        );

        $this->postJson('/api/v1/auth/google/exchange', [
            'code' => 'tanpa-pkce',
            'code_verifier' => self::VERIFIER,
        ])->assertStatus(422);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
